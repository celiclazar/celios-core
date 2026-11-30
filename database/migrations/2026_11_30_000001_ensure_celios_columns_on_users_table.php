<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ensure Celios-specific columns exist on `users` even when a fresh Laravel host app's
     * own `0001_01_01_000000_create_users_table.php` migration shadowed the package migration.
     */
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $missingUsername = ! Schema::hasColumn('users', 'username');
        $missingAvatar = ! Schema::hasColumn('users', 'avatar');
        $missingPhone = ! Schema::hasColumn('users', 'phone');
        $missingStatus = ! Schema::hasColumn('users', 'status');
        $missingSettings = ! Schema::hasColumn('users', 'settings');
        $missingLastLoginAt = ! Schema::hasColumn('users', 'last_login_at');
        $missingLastLoginIp = ! Schema::hasColumn('users', 'last_login_ip');
        $missingDeletedAt = ! Schema::hasColumn('users', 'deleted_at');

        if (
            ! $missingUsername
            && ! $missingAvatar
            && ! $missingPhone
            && ! $missingStatus
            && ! $missingSettings
            && ! $missingLastLoginAt
            && ! $missingLastLoginIp
            && ! $missingDeletedAt
        ) {
            return;
        }

        Schema::table('users', function (Blueprint $table) use (
            $missingUsername,
            $missingAvatar,
            $missingPhone,
            $missingStatus,
            $missingSettings,
            $missingLastLoginAt,
            $missingLastLoginIp,
            $missingDeletedAt,
        ) {
            if ($missingUsername) {
                $table->string('username')->unique()->nullable()->after('name');
            }
            if ($missingAvatar) {
                $table->text('avatar')->nullable()->after('password');
            }
            if ($missingPhone) {
                $table->string('phone')->nullable()->after('avatar');
            }
            if ($missingStatus) {
                $table->string('status')->default('active')->index()->after('phone');
            }
            if ($missingSettings) {
                $table->json('settings')->nullable()->after('status');
            }
            if ($missingLastLoginAt) {
                $table->timestamp('last_login_at')->nullable()->after('settings');
            }
            if ($missingLastLoginIp) {
                $table->string('last_login_ip')->nullable()->after('last_login_at');
            }
            if ($missingDeletedAt) {
                $table->softDeletes();
            }
        });
    }

    public function down(): void
    {
        // Additive compatibility migration: columns may be owned by the initial users table migration.
    }
};
