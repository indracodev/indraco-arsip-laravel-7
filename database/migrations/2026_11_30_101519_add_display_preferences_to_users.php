<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Display preferences per account (owner request 2026-11-30): theme and notification sound join
 * users.font_size, so one user's choice never changes another user's screen on a shared PC (they
 * were kept in the browser's localStorage). NULL = not chosen yet (light theme, sound on). Nullable
 * columns are added in place (no table rebuild); Laravel 7 ignores them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'theme')) {
                $table->string('theme', 10)->nullable();
            }
            if (! Schema::hasColumn('users', 'notification_sound')) {
                $table->boolean('notification_sound')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['theme', 'notification_sound']);
        });
    }
};
