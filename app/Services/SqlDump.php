<?php

namespace App\Services;

use PDO;

/**
 * Plain-text SQL dump of a SQLite file (Laravel 7 "Backup Database .SQL"): DROP/CREATE of every table, its
 * rows as INSERTs in chunks of 100, then the indexes. Values are quoted by the SQLite PDO driver (Laravel 7
 * used addslashes, which is MySQL escaping and broke quotes / backslashes on restore). Written to a stream,
 * so a large database never sits in memory; run it on a VACUUM INTO copy (DatabaseBackup) for consistency.
 */
final class SqlDump
{
    /** @param resource $out */
    public function write(string $sqlitePath, $out, string $exportedBy): void
    {
        $pdo = new PDO('sqlite:'.$sqlitePath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        fwrite($out, "-- DMS PT INDRACO - DATABASE BACKUP DUMP (SQLite)\n-- Generated At: ".now()->format('Y-m-d H:i:s')."\n-- Exported By: {$exportedBy}\n\nPRAGMA foreign_keys = OFF;\nBEGIN TRANSACTION;\n\n");

        $tables = $pdo->query("SELECT name, sql FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($tables as $table) {
            $name = $table['name'];
            $quoted = '"'.str_replace('"', '""', $name).'"';
            fwrite($out, "-- Table {$name}\nDROP TABLE IF EXISTS {$quoted};\n{$table['sql']};\n");
            $rows = $pdo->query("SELECT * FROM {$quoted}");
            $batch = [];
            $columns = null;
            while (($row = $rows->fetch(PDO::FETCH_ASSOC)) !== false) {
                $columns ??= implode(', ', array_map(fn (string $c): string => '"'.str_replace('"', '""', $c).'"', array_keys($row)));
                $batch[] = '('.implode(', ', array_map(fn ($v): string => match (true) {
                    $v === null => 'NULL',
                    is_int($v), is_float($v) => (string) $v,
                    default => (string) $pdo->quote((string) $v),
                }, $row)).')';
                if (count($batch) === 100) {
                    fwrite($out, "INSERT INTO {$quoted} ({$columns}) VALUES\n".implode(",\n", $batch).";\n");
                    $batch = [];
                }
            }
            if ($batch !== []) {
                fwrite($out, "INSERT INTO {$quoted} ({$columns}) VALUES\n".implode(",\n", $batch).";\n");
            }
            fwrite($out, "\n");
        }

        foreach ($pdo->query("SELECT sql FROM sqlite_master WHERE type = 'index' AND sql IS NOT NULL ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $index) {
            fwrite($out, "{$index};\n");
        }
        fwrite($out, "\nCOMMIT;\nPRAGMA foreign_keys = ON;\n");
    }
}
