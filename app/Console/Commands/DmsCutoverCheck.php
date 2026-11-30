<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Read-only check of the Laravel 7 database copied in at cutover (cutover-plan.md), run before and
 * after `migrate`. Changes nothing. Exit 1 only for what blocks the cutover: duplicate emails or
 * setting keys (the R4 migration refuses them) and load-test leftovers. Test data from L7 (ASK 11 /
 * B1, R9) and archives holding more than one rack slot (W1 / R11) are listed for the owner to decide.
 */
#[Signature('dms:cutover-check')]
#[Description('Cek database sebelum/sesudah cutover (baca saja): data ganda, data uji, slot rak ganda')]
class DmsCutoverCheck extends Command
{
    public function handle(): int
    {
        $this->components->twoColumnDetail('Database', (string) config('database.connections.sqlite.database'));
        foreach (['archives', 'archive_items', 'users', 'departments', 'borrowing_logs', 'destruction_logs'] as $table) {
            $this->components->twoColumnDetail($table, (string) DB::table($table)->count());
        }

        $blocking = $this->section('WAJIB BERES (menghalangi cutover)', [
            'Email user ganda (huruf besar/kecil, spasi)' => DB::table('users')->selectRaw('lower(trim(email)) AS v, COUNT(*) AS n')->groupByRaw('lower(trim(email))')->havingRaw('COUNT(*) > 1')->get()->map(fn ($r) => "{$r->v} ({$r->n}x)"),
            'Kunci pengaturan ganda' => DB::table('app_settings')->selectRaw('"key" AS v, COUNT(*) AS n')->groupBy('key')->havingRaw('COUNT(*) > 1')->get()->map(fn ($r) => "{$r->v} ({$r->n}x)"),
            'Data uji beban LOADTEST-*' => DB::table('archives')->where('title', 'like', 'LOADTEST-%')->pluck('title')->map(fn ($t) => (string) $t),
        ]);

        $this->section('KEPUTUSAN PEMILIK (hapus lewat aplikasi sesudah backup)', [
            'Box uji L7 (BOX-TEST-*)' => DB::table('archives')->where('box_number', 'like', 'BOX-TEST-%')->get(['id', 'title', 'status'])->map(fn ($a) => "#{$a->id} {$a->title} [{$a->status}]"),
            'Departemen uji (TEST_DEPT)' => DB::table('departments')->where('code', 'TEST_DEPT')->get(['id', 'name'])
                ->map(fn ($d) => "#{$d->id} {$d->name}, arsip: ".DB::table('archives')->where('department_id', $d->id)->count()),
            'User uji (pic_test_scope_check)' => DB::table('users')->where('email', 'like', 'pic_test_scope_check%')->get(['id', 'name', 'email'])->map(fn ($u) => "#{$u->id} {$u->name} <{$u->email}>"),
            'Judul berisi "test" (periksa, mungkin arsip asli)' => DB::table('archives')->where('title', 'like', '%test%')->where('title', 'not like', 'LOADTEST-%')
                ->where(fn ($q) => $q->whereNull('box_number')->orWhere('box_number', 'not like', 'BOX-TEST-%'))->get(['id', 'title', 'status'])->map(fn ($a) => "#{$a->id} {$a->title} [{$a->status}]"),
            'Arsip memegang lebih dari 1 slot rak' => DB::table('warehouse_rack_slots as s')->join('archives as a', 'a.id', '=', 's.archive_id')
                ->selectRaw("a.id, a.title, a.warehouse_rack_slot_id AS main, GROUP_CONCAT(s.id || ':' || s.slot_code, ', ') AS slots")
                ->groupBy('a.id', 'a.title', 'a.warehouse_rack_slot_id')->havingRaw('COUNT(*) > 1')->get()
                ->map(fn ($r) => "#{$r->id} {$r->title}: slot {$r->slots} (archives.warehouse_rack_slot_id = {$r->main})"),
        ]);

        $this->newLine();
        $blocking
            ? $this->components->error('Ada yang WAJIB dibereskan sebelum cutover (lihat di atas).')
            : $this->components->info('Tidak ada penghalang. Bagian "KEPUTUSAN PEMILIK" diselesaikan sesuai checklist.');

        return $blocking ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Print each check with its rows (max 20 shown); true when any check has rows.
     *
     * @param  array<string, iterable<string>>  $checks
     */
    private function section(string $title, array $checks): bool
    {
        $this->newLine();
        $this->line("<options=bold>{$title}</>");
        $found = false;
        foreach ($checks as $label => $items) {
            $rows = collect($items);
            $this->components->twoColumnDetail($label, $rows->isEmpty() ? '<fg=green>0</>' : '<fg=yellow>'.$rows->count().'</>');
            foreach ($rows->take(20) as $row) {
                $this->line("    - {$row}");
            }
            $found = $found || $rows->isNotEmpty();
        }

        return $found;
    }
}
