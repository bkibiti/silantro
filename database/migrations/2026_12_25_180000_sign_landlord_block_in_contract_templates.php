<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Puts the landlord's signature and the contract start date in templates saved before those were
 * part of the original wording. Only the blank lines right after "Beatus K. Kibiti" in the
 * signature section are replaced; all other wording stays as the admin left it.
 */
return new class extends Migration
{
    private const GAP = '(?:\s|&nbsp;|<[^>]*>)*';

    public function up(): void
    {
        $pattern = '/(Beatus K\. Kibiti'.self::GAP.'Tarehe:'.self::GAP.')_{5,}('.self::GAP.'Sahihi:'.self::GAP.')_{5,}/u';

        foreach (DB::table('contract_templates')->get(['id', 'body']) as $template) {
            $body = preg_replace($pattern, '${1}{start_date}${2}{landlord_signature}', $template->body);

            if ($body !== null && $body !== $template->body) {
                DB::table('contract_templates')->where('id', $template->id)->update(['body' => $body]);
            }
        }
    }

    public function down(): void
    {
        // Wording only: edit it under Masters > Contract Templates.
    }
};
