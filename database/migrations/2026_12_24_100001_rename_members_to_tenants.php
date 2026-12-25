<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * This app no longer has member self-service logins (see
 * drop_member_login_and_locale_columns), so `user_id` goes with the rename.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropUnique(['user_id']);
            $table->dropColumn('user_id');
        });

        Schema::rename('members', 'tenants');

        DB::statement('ALTER TABLE payments RENAME COLUMN member_id TO tenant_id');
        DB::statement('ALTER TABLE sms_messages RENAME COLUMN member_id TO tenant_id');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE sms_messages RENAME COLUMN tenant_id TO member_id');
        DB::statement('ALTER TABLE payments RENAME COLUMN tenant_id TO member_id');

        Schema::rename('tenants', 'members');

        Schema::table('members', function (Blueprint $table) {
            $table->unsignedInteger('user_id')->nullable()->unique()->after('id');
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }
};
