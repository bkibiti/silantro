<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ties each rent payment to the contract that was active when it was recorded, so
 * House::recalculatePaidUntil() can replay only the payments made under the current contract
 * instead of a house's whole payment history across past tenancies and rent changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('contract_id')->nullable()->after('house_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('contract_id');
        });
    }
};
