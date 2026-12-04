<?php

namespace Tests\Feature\Shell;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Feature\Borrowing\BorrowingFixtures;
use Tests\TestCase;

/**
 * Typed form data survives a lost connection (Laravel 7 create autosave + head_assets watchdog): the browser
 * autosave of the new submission / penarikan form is removed only after the server saved it (flash
 * clear_draft -> <meta name="dms-clear-draft"> -> public/js/app.js), never when the button is clicked.
 */
class FormDraftTest extends TestCase
{
    use BorrowingFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBorrowingFixtures();
    }

    public function test_saved_new_submission_tells_the_browser_to_drop_its_autosave(): void
    {
        $this->actingAs($this->picHcs)->post('/archives', $this->submission(['submit_action' => 'draft']))
            ->assertRedirect('/archives')->assertSessionHas('clear_draft', 'dms_draft_archive_create');
        $this->get('/archives')->assertOk()->assertSee('<meta name="dms-clear-draft" content="dms_draft_archive_create">', false);
        $this->get('/archives')->assertOk()->assertDontSee('dms-clear-draft', false);
    }

    public function test_saving_an_edit_keeps_the_autosave_of_a_new_form(): void
    {
        $id = $this->draftId($this->picHcs);

        $this->actingAs($this->picHcs)->put("/archives/{$id}", $this->submission(['submit_action' => 'draft', 'original_updated_at' => $this->updatedAt($id)]))
            ->assertRedirect('/archives')->assertSessionMissing('clear_draft');
    }

    public function test_saved_penarikan_tells_the_browser_to_drop_its_autosave(): void
    {
        $this->requested([$this->storedBox($this->hcs, 'BOX-1')]);

        $this->assertSame('dms_draft_borrowing_create', session('clear_draft'));
    }

    public function test_the_click_never_drops_the_autosave_and_unsent_input_is_guarded(): void
    {
        $submit = File::get(public_path('js/pages/archive-form-submit.js'));
        $borrow = File::get(public_path('js/pages/borrowing-create.js'));
        $app = File::get(public_path('js/app.js'));

        $this->assertSame(1, substr_count($submit, "store('remove')"), 'only "Kosongkan Form" removes it');
        $this->assertStringNotContainsString('localStorage.removeItem(DRAFT_KEY)', $borrow);
        $this->assertStringContainsString('meta[name="dms-clear-draft"]', $app);
        $this->assertStringContainsString('window.dmsUnsaved', $app);
        $this->assertStringContainsString('window.dmsUnsaved =', $submit);
        $this->assertStringContainsString('window.dmsUnsaved =', $borrow);
    }
}
