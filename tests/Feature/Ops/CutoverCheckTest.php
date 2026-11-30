<?php

namespace Tests\Feature\Ops;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Borrowing\BorrowingFixtures;
use Tests\TestCase;

/** dms:cutover-check: read-only; fails only on what blocks the cutover, lists test data for the owner. */
class CutoverCheckTest extends TestCase
{
    use BorrowingFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpBorrowingFixtures();
    }

    public function test_l7_test_data_is_listed_without_failing_or_changing_anything(): void
    {
        $id = $this->storedBox($this->hcs, 'Dokumen Realtime Test UAT');
        DB::table('archives')->where('id', $id)->update(['box_number' => 'BOX-TEST-123']);
        $before = DB::table('archives')->count();

        $this->artisan('dms:cutover-check')
            ->expectsOutputToContain("#{$id} Dokumen Realtime Test UAT")
            ->expectsOutputToContain('Tidak ada penghalang')
            ->assertSuccessful();

        $this->assertSame($before, DB::table('archives')->count());
    }

    public function test_duplicate_emails_and_loadtest_leftovers_fail(): void
    {
        DB::statement('DROP INDEX IF EXISTS "users_email_unique"');
        $email = DB::table('users')->value('email');
        DB::table('users')->insert(DB::table('users')->where('email', $email)->get()->map(fn ($u) => ['email' => ' '.strtoupper($email)] + array_diff_key((array) $u, ['id' => 1, 'email' => 1]))->all());
        $this->storedBox($this->hcs, 'LOADTEST-run1-a');

        $this->artisan('dms:cutover-check')
            ->expectsOutputToContain(strtolower($email).' (2x)')
            ->expectsOutputToContain('LOADTEST-run1-a')
            ->expectsOutputToContain('WAJIB dibereskan')
            ->assertFailed();
    }
}
