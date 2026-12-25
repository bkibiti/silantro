<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * The "Member" role existed only for member self-service logins (viewing their own
 * statement/shares on the dashboard). That portal is removed, so the role goes with it. The
 * permissions it held (View Dashboard, View Advanced Dashboard) are shared with staff roles and
 * stay; only the role and its assignments are removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        $roleId = DB::table('roles')->where('name', 'Member')->value('id');

        if ($roleId) {
            DB::table('role_has_permissions')->where('role_id', $roleId)->delete();
            DB::table('model_has_roles')->where('role_id', $roleId)->delete();
            DB::table('roles')->where('id', $roleId)->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('roles')->updateOrInsert(
            ['name' => 'Member', 'guard_name' => 'web'],
            ['description' => 'Member self-service login', 'created_at' => now(), 'updated_at' => now()]
        );

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
