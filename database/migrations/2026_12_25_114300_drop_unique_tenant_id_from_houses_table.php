<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            // The foreign key needs some index on tenant_id, so add a plain one before
            // dropping the unique one, or MySQL refuses to drop it.
            $table->index('tenant_id');
            $table->dropUnique('houses_tenant_id_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->unique('tenant_id');
            $table->dropIndex(['tenant_id']);
        });
    }
};
