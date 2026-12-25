<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per tenancy term for a house: who, from when, and at what rent. A house's current
 * contract is the one with a null `end_date` (see House::currentContract()). Renewing a lease
 * or changing the rent closes the current contract (sets its `end_date`) and opens a new one,
 * so past rent amounts and terms stay on record instead of being overwritten.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('house_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->date('start_date');
            $table->decimal('monthly_rent', 12, 2);
            $table->date('end_date')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contracts');
    }
};
