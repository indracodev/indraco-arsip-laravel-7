<?php

namespace Tests\Feature\Archive;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Borrowing\BorrowingFixtures;
use Tests\TestCase;

/**
 * Catalog / layout quick modals (QuickActionController + public/js/quick-modal.js) and the top bar search
 * suggestions (QuickSearchController): Laravel 7 in-place modals, so the desktop client never leaves the page.
 */
class QuickActionTest extends TestCase
{
    use BorrowingFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBorrowingFixtures();
    }

    public function test_warehouse_panel_fragment_is_for_warehouse_users_and_returns_to_the_page(): void
    {
        $id = $this->storedBox($this->hcs, 'BOX-Q', 'pending_verification');

        $this->actingAs($this->picHcs)->get("/archives/{$id}/quick")->assertForbidden();
        $this->actingAs($this->gudang)->get("/archives/{$id}/quick")->assertOk()
            ->assertSee('data-quick-open="quick-archive"', false)
            ->assertSee('Setujui & Generate Box', false)
            ->assertSee('name="redirect_to" value="back"', false)
            ->assertDontSee('<html', false);

        $this->actingAs($this->gudang)->from('/archives?search=BOX')->post("/archives/{$id}/verify", ['action' => 'approve', 'redirect_to' => 'back'])
            ->assertRedirect('/archives?search=BOX');
        $this->assertSame('approved_booked', DB::table('archives')->where('id', $id)->value('status'));
    }

    public function test_verification_modal_shows_the_attachments_before_the_decision(): void
    {
        $id = $this->storedBox($this->hcs, 'BOX-F', 'pending_verification');
        $this->actingAs($this->gudang)->get("/archives/{$id}/quick")->assertOk()->assertSee('Belum ada scan formulir')->assertDontSee('id="file-viewer"', false);

        DB::table('archives')->where('id', $id)->update(['scan_input_form' => 'archives/form.pdf', 'file_path' => 'archives/lampiran.jpg']);
        $html = (string) $this->get("/archives/{$id}/quick")->assertOk()
            ->assertSeeInOrder(['Scan Formulir Input', 'Lampiran Digital', 'Setujui & Generate Box'], false)->getContent();
        $this->assertSame(1, substr_count($html, 'id="file-viewer"'));
    }

    public function test_catalog_files_button_opens_the_viewer_for_those_who_may_see_the_box(): void
    {
        $id = $this->storedBox($this->fat, 'BOX-FAT');
        $this->actingAs($this->gudang)->get("/archives/{$id}/files-quick")->assertNotFound();

        DB::table('archives')->where('id', $id)->update(['file_path' => 'archives/lampiran.jpg']);
        $this->actingAs($this->gudang)->get('/archives')->assertSee("/archives/{$id}/files-quick", false);
        $this->actingAs($this->gudang)->get("/archives/{$id}/files-quick")->assertOk()->assertSee('data-file-autoshow', false)->assertSee('Lampiran Digital');
        $this->actingAs($this->picHcs)->get("/archives/{$id}/files-quick")->assertForbidden();
    }

    public function test_catalog_rows_open_quick_modals_for_warehouse_users_only(): void
    {
        $this->storedBox($this->hcs, 'BOX-V', 'pending_verification');

        $this->actingAs($this->gudang)->get('/archives')->assertOk()->assertSee('data-quick="', false);
        $this->actingAs($this->picHcs)->get('/archives')->assertOk()->assertDontSee('data-quick="', false);
    }

    public function test_search_suggestions_respect_the_department_of_a_pic(): void
    {
        $this->storedBox($this->hcs, 'Kontrak HCS Cari');
        $this->storedBox($this->fat, 'Kontrak FAT Cari');

        $titles = fn ($user) => collect($this->actingAs($user)->getJson('/api/search-archives?q=Cari')->assertOk()->json('results'))
            ->where('type', 'box')->pluck('text')->sort()->values()->all();

        $this->assertSame(['Kontrak HCS Cari'], $titles($this->picHcs));
        $this->assertSame(['Kontrak FAT Cari', 'Kontrak HCS Cari'], $titles($this->gudang));
        $this->actingAs($this->gudang)->getJson('/api/search-archives?q=R0')->assertOk()->assertJsonFragment(['type' => 'rack', 'label' => 'Rak R01']);
        $this->actingAs($this->picHcs)->getJson('/api/search-archives?q=R0')->assertOk()->assertJsonMissing(['type' => 'rack']);
        $this->actingAs($this->picHcs)->getJson('/api/search-archives?q=a')->assertOk()->assertExactJson(['results' => []]);
    }
}
