<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Editable wording of the contract PDFs (Masters > Contract Templates). Rows are created with
 * the original wording the first time a template is used; see ContractTemplate::for().
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contract_templates', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->string('title', 150);
            $table->mediumText('body');
            $table->unsignedInteger('cleaning_per_month')->default(0);
            $table->unsignedInteger('water_per_month')->default(0);
            $table->foreignId('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_templates');
    }
};
