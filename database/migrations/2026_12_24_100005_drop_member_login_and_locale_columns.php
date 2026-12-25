<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `must_change_password` existed only for temporary passwords issued by the member self-service
 * login flow (now removed). `locale` existed only for the English/Swahili switcher (now removed,
 * the app is English-only).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['must_change_password', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false);
            $table->string('locale', 5)->nullable();
        });
    }
};
