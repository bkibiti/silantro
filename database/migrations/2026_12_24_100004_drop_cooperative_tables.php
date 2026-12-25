<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Drops every table that only existed for the cooperative features this app no longer has:
 * shares, loans (+ their masters), fines, the global contribution scheme, and other income.
 * Dropped in child-to-parent order so foreign keys never block a drop.
 *
 * Not reversible: this is a deliberate, permanent restructuring (confirmed with the app owner),
 * not a toggle. Restore from a database backup taken before this migration if it's ever needed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('payment_allocations');
        Schema::dropIfExists('member_penalties');
        Schema::dropIfExists('member_fines');
        Schema::dropIfExists('member_dues');
        Schema::dropIfExists('loan_guarantors');
        Schema::dropIfExists('loan_installments');
        Schema::dropIfExists('loan_penalties');
        Schema::dropIfExists('loan_status_histories');
        Schema::dropIfExists('loans');
        Schema::dropIfExists('loan_types');
        Schema::dropIfExists('fine_types');
        Schema::dropIfExists('contribution_settings');
        Schema::dropIfExists('other_incomes');
        Schema::dropIfExists('share_profit_rates');
        Schema::dropIfExists('shares');
        Schema::dropIfExists('payment_types');
    }

    public function down(): void
    {
        // Intentionally not reversible — see class docblock.
    }
};
