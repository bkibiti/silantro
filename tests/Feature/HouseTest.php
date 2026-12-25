<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\House;
use App\Models\Payment;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HouseTest extends TestCase
{
    use RefreshDatabase;

    private function house(): House
    {
        $tenant = Tenant::factory()->create();

        $house = House::factory()->create(['tenant_id' => $tenant->id]);

        Contract::factory()->create([
            'house_id' => $house->id,
            'tenant_id' => $tenant->id,
            'start_date' => '2026-01-01',
        ]);

        return $house;
    }

    private function pay(House $house, string $paidOn, int $months): Payment
    {
        return Payment::create([
            'tenant_id' => $house->tenant_id,
            'house_id' => $house->id,
            'contract_id' => $house->currentContract->id,
            'amount' => 1000,
            'months_covered' => $months,
            'paid_on' => $paidOn,
        ]);
    }

    public function test_a_payment_advances_rent_paid_until_from_the_contract_start_date(): void
    {
        $house = $this->house();

        $this->pay($house, '2026-01-01', 3);
        $house->recalculatePaidUntil();

        $this->assertSame('2026-04-01', $house->fresh()->rent_paid_until->toDateString());
    }

    public function test_a_late_payment_still_counts_from_the_contract_start_date_not_the_payment_date(): void
    {
        // Contract started 2025-09-01; first payment isn't made until months later, on 2026-01-06.
        $house = House::factory()->create();
        $tenant = Tenant::factory()->create(['phone' => '255712345678']);
        $house->update(['tenant_id' => $tenant->id]);
        Contract::factory()->create([
            'house_id' => $house->id,
            'tenant_id' => $tenant->id,
            'start_date' => '2025-09-01',
        ]);

        $this->pay($house, '2026-01-06', 6);
        $house->recalculatePaidUntil();

        // 2025-09-01 + 6 months, not 2026-01-06 + 6 months.
        $this->assertSame('2026-03-01', $house->fresh()->rent_paid_until->toDateString());
    }

    public function test_a_second_payment_stacks_on_top_of_the_first(): void
    {
        $house = $this->house();

        $this->pay($house, '2026-01-01', 3);
        $house->recalculatePaidUntil();
        $this->pay($house, '2026-03-15', 2);
        $house->recalculatePaidUntil();

        $this->assertSame('2026-06-01', $house->fresh()->rent_paid_until->toDateString());
    }

    public function test_deleting_a_payment_rolls_rent_paid_until_back(): void
    {
        $house = $this->house();

        $this->pay($house, '2026-01-01', 3);
        $house->recalculatePaidUntil();
        $second = $this->pay($house, '2026-03-15', 2);
        $house->recalculatePaidUntil();

        $second->delete();
        $house->recalculatePaidUntil();

        $this->assertSame('2026-04-01', $house->fresh()->rent_paid_until->toDateString());
    }

    public function test_days_until_due_is_negative_once_rent_has_run_out(): void
    {
        $house = $this->house();
        $house->update(['rent_paid_until' => now()->subDays(5)->toDateString()]);

        $this->assertSame(-5, $house->daysUntilDue());
    }

    public function test_a_vacant_house_has_no_days_until_due(): void
    {
        $house = House::factory()->create();

        $this->assertNull($house->daysUntilDue());
        $this->assertTrue($house->isVacant());
    }

    public function test_a_house_with_no_payments_owes_from_the_contract_start_date(): void
    {
        $house = $this->house(); // contract starts 2026-01-01, no payments, monthly_rent 100000 by factory default
        $house->update(['rent_paid_until' => '2026-01-01']);

        Carbon::setTestNow('2026-03-15');

        $this->assertSame(3, $house->fresh()->monthsOverdue());
        $this->assertSame(3 * (float) $house->effectiveMonthlyRent(), $house->fresh()->amountOwed());

        Carbon::setTestNow();
    }

    public function test_a_house_that_is_still_current_owes_nothing(): void
    {
        $house = $this->house();
        $house->update(['rent_paid_until' => now()->addDays(10)->toDateString()]);

        $this->assertSame(0, $house->monthsOverdue());
        $this->assertSame(0.0, $house->amountOwed());
    }

    public function test_months_overdue_counts_the_current_partial_month_as_owed(): void
    {
        $house = $this->house();
        $house->update(['rent_paid_until' => now()->subDay()->toDateString()]);

        $this->assertSame(1, $house->monthsOverdue());
    }
}
