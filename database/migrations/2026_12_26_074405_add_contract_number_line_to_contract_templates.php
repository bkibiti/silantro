<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The "Na. {contract_number} | {house_name}" line used to be printed above every template's body,
 * fixed and uneditable. It now lives inside the body itself, so puts it at the top of any template
 * saved before that change; all other wording stays as the admin left it.
 */
return new class extends Migration
{
    private const LINE = '<p class="contract-number">Na. {contract_number} | {house_name}</p>';

    public function up(): void
    {
        foreach (DB::table('contract_templates')->get(['id', 'body']) as $template) {
            if (! str_contains($template->body, 'contract-number')) {
                DB::table('contract_templates')->where('id', $template->id)
                    ->update(['body' => self::LINE."\n\n".$template->body]);
            }
        }
    }

    public function down(): void
    {
        // Wording only: edit it under Masters > Contract Templates.
    }
};
