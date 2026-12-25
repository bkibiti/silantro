<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Every currently-occupied house only ever had one implicit "contract": its `move_in_date` and
 * `monthly_rent`. This turns that into a real (still open, `end_date` null) contract row and
 * points its existing payments at it, before `houses.move_in_date` goes away in favour of
 * `contracts.start_date`.
 */
return new class extends Migration
{
    public function up(): void
    {
        $houses = DB::table('houses')->whereNotNull('tenant_id')->whereNotNull('move_in_date')->get();

        foreach ($houses as $house) {
            $contractId = DB::table('contracts')->insertGetId([
                'house_id' => $house->id,
                'tenant_id' => $house->tenant_id,
                'start_date' => $house->move_in_date,
                'monthly_rent' => $house->monthly_rent,
                'created_by' => $house->created_by,
                'updated_by' => $house->updated_by,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('payments')->where('house_id', $house->id)->update(['contract_id' => $contractId]);
        }

        Schema::table('houses', function (Blueprint $table) {
            $table->dropColumn('move_in_date');
        });
    }

    public function down(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->date('move_in_date')->nullable()->after('tenant_id');
        });

        $openContracts = DB::table('contracts')->whereNull('end_date')->get();

        foreach ($openContracts as $contract) {
            DB::table('houses')->where('id', $contract->house_id)->update(['move_in_date' => $contract->start_date]);
        }

        DB::table('payments')->update(['contract_id' => null]);
        DB::table('contracts')->delete();
    }
};
