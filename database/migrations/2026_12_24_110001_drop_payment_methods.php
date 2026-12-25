<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Drops the Payment Methods master and the "how it was paid" tag on each payment. The app
 * does not need to distinguish M-Koba from a bank deposit from cash; it only cares that rent
 * was paid.
 */
return new class extends Migration
{
    private const REMOVED_PERMISSIONS = ['View Payment Methods', 'Manage Payment Methods'];

    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['payment_method_id']);
            $table->dropColumn('payment_method_id');
        });

        Schema::dropIfExists('payment_methods');

        $ids = DB::table('permissions')->whereIn('name', self::REMOVED_PERMISSIONS)->pluck('id');

        if ($ids->isNotEmpty()) {
            DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('model_has_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('payments', function (Blueprint $table) {
            // Nullable: which payment method each existing row used is gone for good, so it
            // cannot be restored as the NOT NULL column it originally was.
            $table->foreignId('payment_method_id')->nullable()->after('house_id')->constrained()->restrictOnDelete();
        });
    }
};
