<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Contracts used to stay open indefinitely, with every payment just stacking on top of the same
 * start date. Each contract now covers exactly one payment's period, chained end-to-end, so this
 * splits every existing contract that has more than one payment into one contract per payment.
 *
 * A contract's last segment keeps its original end_date if it already had one (it was closed by a
 * later renewal or by vacating), even where that doesn't land exactly where the payment months add
 * up to - that date was the admin's own record of when the term ended. An open contract's (end_date
 * null) last segment gets the date its payments actually add up to.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $contracts = DB::table('contracts')->orderBy('id')->get();

            foreach ($contracts as $contract) {
                $payments = DB::table('payments')
                    ->whereNull('deleted_at')
                    ->where('contract_id', $contract->id)
                    ->orderBy('paid_on')->orderBy('id')
                    ->get();

                if ($payments->count() <= 1) {
                    if ($payments->count() === 1 && $contract->end_date === null) {
                        $end = Carbon::parse($contract->start_date)->addMonths((int) $payments->first()->months_covered);
                        DB::table('contracts')->where('id', $contract->id)->update(['end_date' => $end->toDateString(), 'updated_at' => now()]);
                    }

                    continue;
                }

                $currentId = $contract->id;
                $currentStart = Carbon::parse($contract->start_date);
                $lastIndex = $payments->count() - 1;

                foreach ($payments->values() as $index => $payment) {
                    $computedEnd = $currentStart->copy()->addMonths((int) $payment->months_covered);
                    $isLast = $index === $lastIndex;
                    $segmentEnd = ($isLast && $contract->end_date !== null) ? Carbon::parse($contract->end_date) : $computedEnd;

                    if ($index === 0) {
                        $currentId = $contract->id;
                        DB::table('contracts')->where('id', $currentId)
                            ->update(['end_date' => $segmentEnd->toDateString(), 'updated_at' => now()]);
                    } else {
                        $currentId = DB::table('contracts')->insertGetId([
                            'house_id' => $contract->house_id,
                            'tenant_id' => $contract->tenant_id,
                            'start_date' => $currentStart->toDateString(),
                            'end_date' => $segmentEnd->toDateString(),
                            'monthly_rent' => $contract->monthly_rent,
                            'created_by' => $contract->created_by,
                            'updated_by' => $contract->updated_by,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    DB::table('payments')->where('id', $payment->id)->update(['contract_id' => $currentId]);

                    $currentStart = $computedEnd;
                }
            }
        });
    }

    public function down(): void
    {
        // A one-off historical backfill: splitting a contract into its payment periods isn't
        // meant to be undone. Fix any mistake by hand under Houses, or in the contracts table.
    }
};
