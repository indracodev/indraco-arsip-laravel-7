<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Actor names kept on the history rows (owner request 2026-12-07: "log adalah yang terpenting").
 * When a person is replaced the admin renames the shared account (e.g. gudang@...); the history
 * must keep the name of whoever really did it, so each actor id column gets a name column filled
 * when the row is written (App\Models\Concerns\RecordsActorNames). Existing rows are filled with
 * today's account names. Nullable columns are added in place; Laravel 7 ignores them.
 */
return new class extends Migration
{
    /** @var array<string, array<string, string>> table => [id column => name column] */
    public const COLUMNS = [
        'warehouse_entry_logs' => ['pic_gudang_id' => 'pic_gudang_name'],
        'borrowing_logs' => [
            'borrower_user_id' => 'borrower_name',
            'department_approval_by' => 'department_approval_by_name',
            'pic_gudang_id' => 'pic_gudang_name',
        ],
        'destruction_logs' => [
            'proposed_by_user_id' => 'proposed_by_name',
            'department_approval_by' => 'department_approval_by_name',
            'approved_by_dept_pic_id' => 'approved_by_dept_pic_name',
        ],
        'archive_extension_logs' => [
            'proposed_by_user_id' => 'proposed_by_name',
            'approved_by_user_id' => 'approved_by_name',
        ],
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($table, $columns): void {
                foreach ($columns as $name) {
                    if (! Schema::hasColumn($table, $name)) {
                        $blueprint->string($name)->nullable();
                    }
                }
            });
            foreach ($columns as $id => $name) {
                DB::table($table)->whereNotNull($id)->whereNull($name)
                    ->update([$name => DB::raw("(SELECT users.name FROM users WHERE users.id = {$table}.{$id})")]);
            }
        }
    }

    public function down(): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns): void {
                $blueprint->dropColumn(array_values($columns));
            });
        }
    }
};
