<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Marks which expense categories are a cost of running the houses, so the dashboard can show
 * the profit of the property on its own. School fees are personal; everything else starts as
 * a property cost and can be changed under Masters > Expense Categories.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('expense_categories', function (Blueprint $table) {
            $table->boolean('is_property_cost')->default(true);
        });

        DB::table('expense_categories')->where('name', 'School Fees')->update(['is_property_cost' => false]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expense_categories', function (Blueprint $table) {
            $table->dropColumn('is_property_cost');
        });
    }
};
