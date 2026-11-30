<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * "Reset Data" (Pengaturan Sistem), master data. Runs inside the caller's transaction, after
 * InputDataReset. Departments in $keep are never touched. A row still in use is SKIPPED, never
 * deleted: several foreign keys are ON DELETE CASCADE (archives.department_id,
 * archives.created_by_user_id, borrowing/destruction/extension proposer, entry log PIC), so
 * deleting a used department or user would silently delete the archives that remain.
 * Admin accounts and the user running the reset are always kept.
 */
final class MasterDataReset
{
    public const TARGETS = ['doc_types', 'sub_departments', 'users', 'departments', 'warehouse', 'numbering'];

    /** @var array<string, int> */
    private array $skipped = [];

    /**
     * @param  list<string>  $targets
     * @param  list<int>  $keep  department ids left untouched
     * @return array{done: array<string, int>, skipped: array<string, int>}
     */
    public function run(array $targets, array $keep, int $actorId): array
    {
        $this->skipped = [];
        $done = [];
        $wants = fn (string $target): bool => in_array($target, $targets, true);
        if ($wants('doc_types')) {
            $done['jenis berkas'] = DB::table('master_archives')->whereNotIn('department_id', $keep)->delete();
        }
        if ($wants('sub_departments')) {
            $done['sub departemen'] = $this->deleteUnused('sub departemen', DB::table('sub_departments')->whereNotIn('department_id', $keep),
                fn (Builder $q) => $q->whereNotExists(fn (Builder $e) => $e->select(DB::raw(1))->from('archives')->whereColumn('archives.sub_department_id', 'sub_departments.id'))
                    ->whereNotExists(fn (Builder $e) => $e->select(DB::raw(1))->from('master_archives')->whereColumn('master_archives.sub_department_id', 'sub_departments.id')));
        }
        if ($wants('users')) {
            $users = DB::table('users')->where('role', '!=', 'admin')->where('id', '!=', $actorId)
                ->where(fn (Builder $q) => $q->whereNull('department_id')->orWhereNotIn('department_id', $keep));
            $done['akun pengguna'] = $this->deleteUnused('akun pengguna', $users, fn (Builder $q) => $this->notReferenced($q, 'users', [
                'archives' => 'created_by_user_id', 'borrowing_logs' => 'borrower_user_id', 'destruction_logs' => 'proposed_by_user_id',
                'archive_extension_logs' => 'proposed_by_user_id', 'warehouse_entry_logs' => 'pic_gudang_id',
            ]));
        }
        if ($wants('departments')) {
            $departments = DB::table('departments')->whereNotIn('id', $keep);
            $done['departemen'] = $this->deleteUnused('departemen', $departments,
                fn (Builder $q) => $this->notReferenced($q, 'departments', ['archives' => 'department_id', 'users' => 'department_id']),
                fn () => DB::table('warehouse_locations')->whereNotIn('assigned_department_id', DB::table('departments')->select('id'))->update(['assigned_department_id' => null]));
        }
        if ($wants('warehouse')) {
            $done += $this->warehouse();
        }
        if ($wants('numbering')) {
            // NumberingService::generate() skips numbers still held by a box, so 0 is safe with kept boxes.
            $done['format nomor box direset ke 0001'] = DB::table('numbering_formats')->update(['current_counter' => 0, 'updated_at' => now()]);
        }

        return ['done' => $done, 'skipped' => $this->skipped];
    }

    /** Delete the candidates that pass $unused, count the rest as skipped, then run $after. */
    private function deleteUnused(string $label, Builder $candidates, callable $unused, ?callable $after = null): int
    {
        $total = (clone $candidates)->count();
        $deleted = (clone $candidates)->where(fn (Builder $q) => $unused($q))->delete();
        if ($total > $deleted) {
            $this->skipped[$label] = $total - $deleted;
        }
        if ($after !== null) {
            $after();
        }

        return $deleted;
    }

    /** @param  array<string, string>  $references  table => column pointing at $table.id */
    private function notReferenced(Builder $q, string $table, array $references): Builder
    {
        foreach ($references as $other => $column) {
            $q->whereNotExists(fn (Builder $e) => $e->select(DB::raw(1))->from($other)->whereColumn("{$other}.{$column}", "{$table}.id"));
        }

        return $q;
    }

    /**
     * The whole layout (warehouses, locations, rack slots) goes only when no box remains in it and no
     * entry log points at it (those would be deleted by cascade).
     *
     * @return array<string, int>
     */
    private function warehouse(): array
    {
        $inUse = DB::table('archives')->whereNotNull('warehouse_location_id')->orWhereNotNull('warehouse_rack_slot_id')->count()
            + DB::table('warehouse_entry_logs')->count();
        if ($inUse > 0) {
            $this->skipped['layout gudang (masih dipakai box/log gudang)'] = $inUse;

            return ['layout gudang' => 0];
        }
        $slots = DB::table('warehouse_rack_slots')->delete();
        $locations = DB::table('warehouse_locations')->delete();

        return ['gudang' => DB::table('warehouses')->delete(), 'lokasi rak' => $locations, 'slot rak' => $slots];
    }
}
