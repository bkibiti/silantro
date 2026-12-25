<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * This app has admins only now (no member self-service logins), so every user except the
 * superuser (bkibit@gmail.com) is removed, along with their role/permission assignments. Also
 * drops the settings that only backed removed modules (share price, loan guarantor threshold).
 *
 * Not reversible: deleted users and their role assignments are not restorable from here.
 */
return new class extends Migration
{
    private const KEEP_EMAIL = 'bkibit@gmail.com';

    public function up(): void
    {
        if (DB::table('users')->doesntExist()) {
            // Fresh install (migrate:fresh, tests): nothing to clean up yet.
            return;
        }

        $keepId = DB::table('users')->where('email', self::KEEP_EMAIL)->value('id');

        if ($keepId === null) {
            throw new RuntimeException('Superuser account not found; aborting user cleanup.');
        }

        $removedIds = DB::table('users')->where('id', '!=', $keepId)->pluck('id');

        if ($removedIds->isNotEmpty()) {
            DB::table('model_has_roles')->whereIn('model_id', $removedIds)->where('model_type', 'App\\Models\\User')->delete();
            DB::table('model_has_permissions')->whereIn('model_id', $removedIds)->where('model_type', 'App\\Models\\User')->delete();
            DB::table('users')->whereIn('id', $removedIds)->delete();
        }

        // Clear out orphaned assignments left over from users deleted before this migration existed.
        $validUserIds = DB::table('users')->pluck('id');
        DB::table('model_has_roles')->where('model_type', 'App\\Models\\User')->whereNotIn('model_id', $validUserIds)->delete();
        DB::table('model_has_permissions')->where('model_type', 'App\\Models\\User')->whereNotIn('model_id', $validUserIds)->delete();

        DB::table('settings')->whereIn('name', ['share_price', 'loan_guarantor_threshold_percent', 'sms_summary_day'])->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Intentionally not reversible — see class docblock.
    }
};
