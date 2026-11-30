<?php

namespace Tests\Feature\System;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Borrowing\BorrowingFixtures;
use Tests\TestCase;

/**
 * Pengaturan Sistem > Reset Data Terpilih: kept departments untouched, history-only resets keep
 * the boxes, master rows still in use are skipped (cascading foreign keys), orphan uploads moved.
 * DatabaseMigrations: the automatic VACUUM INTO backup cannot run inside a transaction.
 */
class ResetDataTest extends TestCase
{
    use BorrowingFixtures;
    use DatabaseMigrations;

    private string $temp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->temp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'dms-reset-test-'.uniqid();
        File::ensureDirectoryExists($this->temp.'/storage/logs');
        $this->app->useStoragePath($this->temp.'/storage');
        config(['filesystems.disks.local.root' => $this->temp.'/storage/app/private', 'filesystems.disks.public.root' => $this->temp.'/storage/app/public',
            'filesystems.disks.legacy_public.root' => $this->temp.'/storage/app/legacy-public']);
        Storage::forgetDisk(['local', 'public', 'legacy_public']);
        $this->setUpBorrowingFixtures();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->temp);
        parent::tearDown();
    }

    /** @param list<string> $targets @param list<int> $keep */
    private function reset(array $targets, array $keep = []): TestResponse
    {
        return $this->actingAs($this->admin)->post('/master/settings/reset-data', ['targets' => $targets, 'keep_departments' => $keep, 'confirmation_text' => 'RESET']);
    }

    public function test_archives_of_kept_departments_stay_and_the_rest_goes_with_their_slots(): void
    {
        $kept = $this->storedBox($this->fat, 'FAT-1');
        $gone = $this->storedBox($this->hcs, 'HCS-1');
        DB::table('activity_logs')->insert([['action' => 'X', 'module' => 'M', 'description' => 'fat', 'department_id' => $this->fat], ['action' => 'X', 'module' => 'M', 'description' => 'hcs', 'department_id' => $this->hcs]]);

        $this->reset(['archives', 'logs'], [$this->fat])->assertSessionHas('success');

        $this->assertSame([$kept], DB::table('archives')->pluck('id')->all());
        $this->assertSame(1, DB::table('archive_items')->where('archive_id', $kept)->count());
        $this->assertSame([$kept], DB::table('warehouse_rack_slots')->whereNotNull('archive_id')->pluck('archive_id')->all());
        $this->assertSame('empty', DB::table('warehouse_rack_slots')->where('slot_code', 'S'.$gone)->value('status'));
        $this->assertSame(1, DB::table('warehouse_locations')->where('id', $this->location)->value('current_box_count'));
        $this->assertSame(['fat'], DB::table('activity_logs')->where('action', 'X')->pluck('description')->all());
        $this->assertSame(1, DB::table('activity_logs')->where('action', 'SYSTEM_DATA_RESET')->count());
        $this->assertCount(1, glob($this->temp.'/storage/app/backups/*sebelum_reset_data*.sqlite') ?: []);
    }

    public function test_history_reset_keeps_boxes_and_returns_only_waiting_ones_to_the_warehouse(): void
    {
        $waiting = $this->storedBox($this->hcs, 'WAIT', 'pending_destruction');
        $destroyed = $this->storedBox($this->hcs, 'DONE', 'destroyed');
        foreach ([$waiting => 'approved', $destroyed => 'completed'] as $archive => $status) {
            DB::table('destruction_logs')->insert(['archive_id' => $archive, 'proposed_by_user_id' => $this->admin->id, 'bap_number' => 'BAP-'.$archive, 'destruction_date' => '2026-11-01', 'approval_status' => $status]);
        }

        $this->reset(['destructions'])->assertSessionHas('success');

        $this->assertSame(0, DB::table('destruction_logs')->count());
        $this->assertSame(['in_warehouse', 'destroyed'], [DB::table('archives')->where('id', $waiting)->value('status'), DB::table('archives')->where('id', $destroyed)->value('status')]);
    }

    public function test_master_rows_still_in_use_are_skipped_and_admin_accounts_stay(): void
    {
        DB::table('archives')->where('id', $this->storedBox($this->fat, 'FAT-1'))->update(['created_by_user_id' => $this->picFat->id]);
        DB::table('numbering_formats')->insert(['name' => 'Default', 'pattern' => '{COMPANY}/{COUNTER}', 'current_counter' => 14, 'padding' => 4, 'is_active' => 1]);

        $this->reset(['departments', 'users', 'warehouse', 'numbering'])
            ->assertSessionHas('success', fn (string $message): bool => str_contains($message, 'Dilewati karena masih dipakai data lain'));

        $this->assertSame(['FAT'], DB::table('departments')->pluck('code')->all(), 'HCS (unused) deleted, FAT (has an archive) kept');
        $this->assertTrue(DB::table('users')->where('id', $this->picFat->id)->exists(), 'creator of a remaining archive kept');
        $this->assertFalse(DB::table('users')->where('id', $this->picHcs->id)->exists());
        $this->assertTrue(DB::table('users')->where('id', $this->admin->id)->exists());
        $this->assertSame(1, DB::table('archives')->count(), 'no archive lost through ON DELETE CASCADE');
        $this->assertSame(1, DB::table('warehouses')->count(), 'layout kept while a box is in it');
        $this->assertSame(0, (int) DB::table('numbering_formats')->value('current_counter'));
    }

    public function test_orphan_uploads_are_moved_to_the_backup_folder_and_referenced_ones_stay(): void
    {
        $box = $this->storedBox($this->hcs, 'HCS-1');
        DB::table('archives')->where('id', $box)->update(['scan_input_form' => 'archive_scan_inputs/kept.pdf']);
        $private = $this->temp.'/storage/app/private';
        File::ensureDirectoryExists($private.'/archive_scan_inputs');
        File::put($private.'/archive_scan_inputs/kept.pdf', '%PDF');
        File::put($private.'/archive_scan_inputs/orphan.pdf', '%PDF');

        $this->reset(['orphan_files'])->assertSessionHas('success');

        $this->assertFileExists($private.'/archive_scan_inputs/kept.pdf');
        $this->assertFileDoesNotExist($private.'/archive_scan_inputs/orphan.pdf');
        $this->assertCount(1, glob($this->temp.'/storage/app/backups/*_files/local/archive_scan_inputs/orphan.pdf') ?: []);
    }

    public function test_reset_needs_the_typed_confirmation_and_an_admin(): void
    {
        $box = $this->storedBox($this->hcs, 'HCS-1');
        $this->actingAs($this->admin)->post('/master/settings/reset-data', ['targets' => ['archives'], 'confirmation_text' => 'reset'])->assertSessionHasErrors('confirmation_text');
        $this->actingAs($this->picHcs)->post('/master/settings/reset-data', ['targets' => ['archives'], 'confirmation_text' => 'RESET'])->assertForbidden();

        $this->assertTrue(DB::table('archives')->where('id', $box)->exists());
    }
}
