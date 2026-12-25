<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per rental house. `tenant_id` null means vacant. `rent_paid_until` is the single
 * source of truth for how far ahead a tenant has paid; see House::recalculatePaidUntil().
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('houses', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->decimal('monthly_rent', 12, 2);
            $table->unsignedInteger('tenant_id')->nullable()->unique();
            $table->foreign('tenant_id')->references('id')->on('tenants')->nullOnDelete();
            $table->date('move_in_date')->nullable();
            $table->date('rent_paid_until')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('houses');
    }
};
