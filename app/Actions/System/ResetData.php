<?php

namespace App\Actions\System;

use App\Services\ActivityLogger;
use App\Services\DatabaseBackup;
use App\Services\InputDataReset;
use App\Services\MasterDataReset;
use App\Services\OrphanUploads;
use DomainException;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * "Reset Data" of Pengaturan Sistem (owner request 2026-11-27): the admin ticks what to reset
 * (department input data and/or master data) and which departments to keep untouched. Same
 * safety as ClearSystemData (ASK 7): a kept VACUUM INTO backup first, nothing deleted when it
 * fails. Rows are changed in one transaction; orphaned upload files are moved (not deleted) to
 * a folder next to that backup after the commit, so a rollback never loses a file.
 */
final class ResetData
{
    public const FILES = 'orphan_files';

    public function __construct(
        private DatabaseBackup $backup,
        private InputDataReset $input,
        private MasterDataReset $master,
        private OrphanUploads $uploads,
    ) {}

    /**
     * @param  list<string>  $targets  InputDataReset::TARGETS, MasterDataReset::TARGETS, self::FILES
     * @param  list<int>  $keep  department ids left untouched
     * @return string success message
     */
    public function handle(array $targets, array $keep, int $actorId): string
    {
        try {
            $backupFile = $this->backup->keep('sebelum_reset_data');
        } catch (Throwable $e) {
            report($e);
            throw new DomainException('Backup otomatis gagal dibuat, data tidak direset. Coba lagi atau cek ruang disk server.');
        }

        // Input first: the master locks then see only the archives that really remain.
        $result = DB::transaction(function () use ($targets, $keep, $actorId): array {
            $input = $this->input->run($targets, $keep);
            $master = $this->master->run($targets, $keep, $actorId);

            return ['done' => $input + $master['done'], 'skipped' => $master['skipped']];
        });
        if (in_array(self::FILES, $targets, true)) {
            $result['done']['file yatim dipindah'] = $this->uploads->moveTo(dirname($backupFile).'/'.pathinfo($backupFile, PATHINFO_FILENAME).'_files');
        }

        $done = array_filter($result['done']);
        $summary = $done === [] ? 'tidak ada data yang cocok' : implode(', ', array_map(fn (string $label, int $n): string => "{$label}: {$n}", array_keys($done), $done));
        $skipped = implode(', ', array_map(fn (string $label, int $n): string => "{$label}: {$n}", array_keys($result['skipped']), $result['skipped']));
        ActivityLogger::log('SYSTEM_DATA_RESET', "Reset data ({$summary}).", 'SETTINGS', [
            'targets' => $targets, 'kept_departments' => $keep, 'done' => $result['done'], 'skipped' => $result['skipped'], 'backup_file' => basename($backupFile),
        ]);

        return "Reset data selesai ({$summary})."
            .($skipped !== '' ? " Dilewati karena masih dipakai data lain: {$skipped}." : '')
            .' Backup otomatis: storage/app/backups/'.basename($backupFile);
    }
}
