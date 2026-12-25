<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Payments stop being tied to a payment type / loan / share count (those modules are gone) and
 * start being tied to a house and the number of months of rent they cover.
 *
 * `house_id` is nullable: existing rows predate houses and recorded a different kind of payment
 * (monthly contribution, shares, loan repayment) that has no house to point at. New rent
 * payments are required to set it (enforced in PaymentController, not here), so old history is
 * kept instead of discarded or backfilled with a made-up house.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['payment_type_id']);
            $table->dropForeign(['loan_id']);
            $table->dropColumn(['payment_type_id', 'loan_id', 'shares']);

            $table->foreignId('house_id')->nullable()->after('tenant_id')->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('months_covered')->nullable()->after('amount');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('house_id');
            $table->dropColumn('months_covered');

            $table->foreignId('payment_type_id')->nullable()->constrained();
            $table->foreignId('loan_id')->nullable()->constrained();
            $table->unsignedInteger('shares')->nullable();
        });
    }
};
