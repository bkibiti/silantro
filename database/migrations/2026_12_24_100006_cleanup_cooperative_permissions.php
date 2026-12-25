<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Removes permissions for every module dropped in drop_cooperative_tables, and renames the
 * ones that carry over under new names (Members -> Tenants, Contributions -> Payments). An
 * in-place `name` update on the `permissions` row keeps every existing role/user assignment,
 * since those reference `permission_id`, not the name.
 */
return new class extends Migration
{
    private const REMOVED = [
        'View Contribution Settings', 'Manage Contribution Settings',
        'View Fine Types', 'Manage Fine Types', 'Manage Fines',
        'View Loan Types', 'Manage Loan Types',
        'View Loans', 'Manage Loans', 'Record Loan Repayments',
        'View Other Income', 'Manage Other Income',
        'View Payment Types', 'Manage Payment Types',
        'View Shares', 'Manage Shares',
    ];

    private const RENAMES = [
        'View Members' => 'View Tenants',
        'Manage Members' => 'Manage Tenants',
        'View Contributions' => 'View Payments',
    ];

    public function up(): void
    {
        $ids = DB::table('permissions')->whereIn('name', self::REMOVED)->pluck('id');

        if ($ids->isNotEmpty()) {
            DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('model_has_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }

        foreach (self::RENAMES as $from => $to) {
            DB::table('permissions')->where('name', $from)->update(['name' => $to]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        foreach (self::RENAMES as $from => $to) {
            DB::table('permissions')->where('name', $to)->update(['name' => $from]);
        }

        foreach (self::REMOVED as $name) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $name, 'guard_name' => 'web'],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
