<?php

namespace Database\Seeders;

use App\Models\Contract;
use App\Models\House;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo data: a few houses covering every rent status (just paid, due soon, overdue, long
 * overdue, vacant), each with a tenant paying several months up front.
 */
class RentDemoSeeder extends Seeder
{
    public function run(): void
    {
        $recordedBy = User::first()?->id;

        // Paid 3 months up front, comfortably in the future.
        $this->moveIn('House 1', 150000, 'Asha Mwalimu', '255700000001', '2026-10-01', 3, $recordedBy);

        // Due in a few days.
        $this->moveIn('House 2', 120000, 'Baraka Juma', '255700000002', '2026-09-24', 3, $recordedBy);

        // Just went overdue.
        $this->moveIn('House 3', 100000, 'Chiku Said', '255700000003', '2026-09-23', 3, $recordedBy);

        // Overdue for a while, to show the "still overdue" reminder and the dashboard's
        // overdue list.
        $this->moveIn('House 4', 200000, 'Dickson Mushi', '255700000004', '2026-08-01', 2, $recordedBy);

        // Vacant: no tenant yet.
        House::create(['name' => 'House 5', 'monthly_rent' => 130000]);
    }

    private function moveIn(string $houseName, float $rent, string $tenantName, string $phone, string $paidOn, int $months, ?int $recordedBy): void
    {
        $tenant = Tenant::create(['name' => $tenantName, 'phone' => $phone]);

        $house = House::create([
            'name' => $houseName,
            'monthly_rent' => $rent,
            'tenant_id' => $tenant->id,
        ]);

        $contract = Contract::create([
            'house_id' => $house->id,
            'tenant_id' => $tenant->id,
            'start_date' => $paidOn,
            'monthly_rent' => $rent,
        ]);

        Payment::create([
            'tenant_id' => $tenant->id,
            'house_id' => $house->id,
            'contract_id' => $contract->id,
            'amount' => $rent * $months,
            'months_covered' => $months,
            'paid_on' => $paidOn,
            'recorded_by' => $recordedBy,
        ]);

        $house->recalculatePaidUntil();
    }
}
