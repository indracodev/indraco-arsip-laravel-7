<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Upload files no database row points at any more ("Reset Data" > file yatim). Referenced paths
 * are collected from EVERY text column of every table, not from a list of file columns: a column
 * missed by a list would get its files moved. Orphans are MOVED to $target (under
 * storage/app/backups), never deleted, keeping disk/folder/name so they can be put back.
 */
final class OrphanUploads
{
    /** @return int number of files moved */
    public function moveTo(string $target): int
    {
        $referenced = $this->referencedPaths();
        $moved = 0;
        foreach (array_keys(FileStorage::SEARCH_DISKS) as $disk) {
            $storage = Storage::disk($disk);
            foreach (FileStorage::FOLDERS as $folder) {
                foreach ($storage->allFiles($folder) as $path) {
                    if (isset($referenced[$path])) {
                        continue;
                    }
                    $destination = "{$target}/{$disk}/{$path}";
                    File::ensureDirectoryExists(dirname($destination));
                    File::move($storage->path($path), $destination);
                    $moved++;
                }
            }
        }

        return $moved;
    }

    /** @return array<string, true> every "<upload folder>/<name>" found in any text column */
    private function referencedPaths(): array
    {
        $folders = implode('|', array_map('preg_quote', FileStorage::FOLDERS));
        $paths = [];
        $tables = DB::table('sqlite_master')->where('type', 'table')->where('name', 'not like', 'sqlite_%')->pluck('name');
        foreach ($tables as $table) {
            foreach (DB::select("PRAGMA table_info(\"{$table}\")") as $column) {
                if (! preg_match('/char|text|clob/i', (string) $column->type)) {
                    continue;
                }
                $values = DB::table($table)->where(fn ($q) => array_map(fn (string $f) => $q->orWhere($column->name, 'like', "%{$f}/%"), FileStorage::FOLDERS))->pluck($column->name);
                foreach ($values as $value) {
                    // JSON snapshots escape "/" as "\/".
                    preg_match_all("#(?:{$folders})/[^\"'\\s,;\\\\]+#", str_replace('\\/', '/', (string) $value), $found);
                    foreach ($found[0] as $path) {
                        $paths[$path] = true;
                    }
                }
            }
        }

        return $paths;
    }
}
