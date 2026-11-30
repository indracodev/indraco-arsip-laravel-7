<?php

namespace App\Services;

use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * "Reset Data" (Pengaturan Sistem), data entered by departments. Runs inside the caller's
 * transaction. Departments in $keep are never touched. Owner decisions (2026-11-27):
 * - archives: the boxes with everything that hangs off them (items, withdrawal, extension,
 *   destruction, warehouse entry logs); their rack slots become empty;
 * - borrowings / extensions / destructions: history only, the boxes stay. A box still waiting in
 *   that process (pending_extension / pending_destruction) goes back to in_warehouse; a finished
 *   one (taken / destroyed) keeps its status because it has left the warehouse for real.
 * - logs: activity log (department in scope or none) and warehouse entry log.
 */
final class InputDataReset
{
    public const TARGETS = ['archives', 'borrowings', 'extensions', 'destructions', 'logs'];

    /**
     * @param  list<string>  $targets
     * @param  list<int>  $keep  department ids left untouched
     * @return array<string, int> deleted / changed rows per label
     */
    public function run(array $targets, array $keep): array
    {
        $scope = fn (Builder $q) => $q->select('id')->from('archives')->whereNotIn('department_id', $keep);
        $done = in_array('archives', $targets, true) ? $this->archives($scope, $keep) : [];
        // The archives step already removed their history: add, so a 0 later never hides its count.
        $add = function (string $label, int $rows) use (&$done): void {
            $done[$label] = ($done[$label] ?? 0) + $rows;
        };
        if (in_array('borrowings', $targets, true)) {
            $add('riwayat penarikan', DB::table('borrowing_logs')->whereIn('archive_id', $scope)->delete());
        }
        if (in_array('extensions', $targets, true)) {
            $add('riwayat perpanjangan', DB::table('archive_extension_logs')->whereIn('archive_id', $scope)->delete());
            $add('box kembali dari menunggu perpanjangan', DB::table('archives')->whereIn('id', $scope)->where('status', 'pending_extension')
                ->update(['status' => 'in_warehouse', 'extension_reason' => null, 'scan_extension_form' => null, 'updated_at' => now()]));
        }
        if (in_array('destructions', $targets, true)) {
            $add('riwayat pemusnahan', DB::table('destruction_logs')->whereIn('archive_id', $scope)->delete());
            $add('box kembali dari menunggu pemusnahan', DB::table('archives')->whereIn('id', $scope)->where('status', 'pending_destruction')
                ->update(['status' => 'in_warehouse', 'updated_at' => now()]));
        }
        if (in_array('logs', $targets, true)) {
            $add('log aktivitas', DB::table('activity_logs')->where(fn (Builder $q) => $q->whereNull('department_id')->orWhereNotIn('department_id', $keep))->delete());
            $add('log gudang', DB::table('warehouse_entry_logs')->whereIn('archive_id', $scope)->delete());
        }

        // A re-stored box (also a kept one) may point at a withdrawal that is gone now.
        DB::table('archives')->whereNotNull('origin_borrowing_log_id')
            ->whereNotExists(fn (Builder $q) => $q->select(DB::raw(1))->from('borrowing_logs')->whereColumn('borrowing_logs.id', 'archives.origin_borrowing_log_id'))
            ->update(['origin_borrowing_log_id' => null]);

        return $done;
    }

    /**
     * @param  Closure(Builder): Builder  $scope
     * @param  list<int>  $keep
     * @return array<string, int>
     */
    private function archives(Closure $scope, array $keep): array
    {
        $done = ['slot rak dikosongkan' => DB::table('warehouse_rack_slots')->whereIn('archive_id', $scope)->update(['archive_id' => null, 'status' => 'empty', 'updated_at' => now()])];
        foreach (['borrowing_logs' => 'riwayat penarikan', 'archive_extension_logs' => 'riwayat perpanjangan', 'destruction_logs' => 'riwayat pemusnahan', 'warehouse_entry_logs' => 'log gudang', 'archive_items' => 'butir dokumen'] as $table => $label) {
            $done[$label] = DB::table($table)->whereIn('archive_id', $scope)->delete();
        }
        $done['arsip / box'] = DB::table('archives')->whereNotIn('department_id', $keep)->delete();
        // Boxes still physically in a location (not withdrawn or destroyed) decide its count.
        DB::table('warehouse_locations')->update(['current_box_count' => DB::raw(
            "(SELECT COUNT(*) FROM archives a WHERE a.warehouse_location_id = warehouse_locations.id AND a.status NOT IN ('taken', 'destroyed'))"
        )]);

        return $done;
    }
}
