<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\House;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ContractTest extends TestCase
{
    use RefreshDatabase;

    private function staff(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'Manage Houses', 'guard_name' => 'web']));

        return $user;
    }

    public function test_assigning_a_tenant_opens_a_contract_with_the_given_start_date_and_rent(): void
    {
        $house = House::factory()->create(['monthly_rent' => 100000]);
        $tenant = Tenant::factory()->create();

        $this->actingAs($this->staff())->post(route('houses.assign-tenant', $house), [
            'tenant_id' => $tenant->id,
            'start_date' => '2026-02-01',
            'monthly_rent' => 120000,
        ])->assertRedirect();

        $house->refresh();

        $this->assertSame($tenant->id, $house->tenant_id);
        $this->assertSame('2026-02-01', $house->rent_paid_until->toDateString());
        $this->assertSame('2026-02-01', $house->currentContract->start_date->toDateString());
        $this->assertSame('120000.00', $house->currentContract->monthly_rent);
        $this->assertSame('120000.00', $house->effectiveMonthlyRent());
    }

    public function test_a_tenant_already_renting_one_house_can_be_assigned_a_second(): void
    {
        $tenant = Tenant::factory()->create();
        $firstHouse = House::factory()->create(['tenant_id' => $tenant->id]);
        $secondHouse = House::factory()->create(['monthly_rent' => 90000]);

        $this->actingAs($this->staff())->post(route('houses.assign-tenant', $secondHouse), [
            'tenant_id' => $tenant->id,
            'start_date' => '2026-03-01',
            'monthly_rent' => 90000,
        ])->assertRedirect();

        $tenant->refresh();

        $this->assertSame($tenant->id, $firstHouse->refresh()->tenant_id);
        $this->assertSame($tenant->id, $secondHouse->refresh()->tenant_id);
        $this->assertCount(2, $tenant->houses);
    }

    public function test_renewing_a_contract_changes_the_rent_and_restarts_the_paid_until_clock(): void
    {
        $tenant = Tenant::factory()->create();
        $house = House::factory()->create(['tenant_id' => $tenant->id]);
        $oldContract = Contract::factory()->create([
            'house_id' => $house->id,
            'tenant_id' => $tenant->id,
            'start_date' => '2026-01-01',
            'monthly_rent' => 100000,
        ]);
        Payment::create([
            'tenant_id' => $tenant->id,
            'house_id' => $house->id,
            'contract_id' => $oldContract->id,
            'amount' => 100000,
            'months_covered' => 6,
            'paid_on' => '2026-01-01',
        ]);
        $house->recalculatePaidUntil();

        $this->actingAs($this->staff())->post(route('houses.renew-contract', $house), [
            'start_date' => '2026-07-01',
            'monthly_rent' => 150000,
        ])->assertRedirect();

        $house->refresh();
        $oldContract->refresh();

        $this->assertSame('2026-07-01', $oldContract->end_date->toDateString());
        $this->assertSame('2026-07-01', $house->currentContract->start_date->toDateString());
        $this->assertSame('150000.00', $house->currentContract->monthly_rent);
        // The clock restarts from the new contract's start date: the old contract's advance
        // payments don't carry over since they were settled under the old rent.
        $this->assertSame('2026-07-01', $house->rent_paid_until->toDateString());
    }

    public function test_vacating_closes_the_current_contract(): void
    {
        $tenant = Tenant::factory()->create();
        $house = House::factory()->create(['tenant_id' => $tenant->id]);
        $contract = Contract::factory()->create([
            'house_id' => $house->id,
            'tenant_id' => $tenant->id,
            'start_date' => '2026-01-01',
        ]);

        $this->actingAs($this->staff())->post(route('houses.vacate'), ['id' => $house->id])->assertRedirect();

        $house->refresh();

        $this->assertNull($house->tenant_id);
        $this->assertNull($house->rent_paid_until);
        $this->assertNotNull($contract->fresh()->end_date);
        // The closed contract is kept as a record of the last tenancy, not wiped from view.
        $this->assertSame($contract->id, $house->currentContract->id);
    }

    public function test_a_payment_closes_its_contract_at_the_months_it_covers(): void
    {
        $tenant = Tenant::factory()->create();
        $house = House::factory()->create(['tenant_id' => $tenant->id]);
        $contract = Contract::factory()->create([
            'house_id' => $house->id,
            'tenant_id' => $tenant->id,
            'start_date' => '2026-01-01',
        ]);

        $this->actingAs($this->staff()->givePermissionTo(Permission::firstOrCreate(['name' => 'Record Payments', 'guard_name' => 'web'])))
            ->post(route('payments.store'), [
                'house_id' => $house->id,
                'amount' => 300000,
                'months_covered' => 3,
                'paid_on' => '2026-01-01',
            ]);

        $house->refresh();

        $this->assertSame('2026-01-01', $contract->fresh()->start_date->toDateString());
        $this->assertSame('2026-04-01', $contract->fresh()->end_date->toDateString());
        $this->assertSame($contract->id, $house->currentContract->id);
    }

    public function test_paying_again_opens_a_new_contract_from_where_the_last_one_ended(): void
    {
        $tenant = Tenant::factory()->create();
        $house = House::factory()->create(['tenant_id' => $tenant->id]);
        $firstContract = Contract::factory()->create([
            'house_id' => $house->id,
            'tenant_id' => $tenant->id,
            'start_date' => '2026-01-01',
        ]);

        $staff = $this->staff()->givePermissionTo(Permission::firstOrCreate(['name' => 'Record Payments', 'guard_name' => 'web']));
        $this->actingAs($staff)->post(route('payments.store'), [
            'house_id' => $house->id, 'amount' => 300000, 'months_covered' => 3, 'paid_on' => '2026-01-01',
        ]);
        $this->actingAs($staff)->post(route('payments.store'), [
            'house_id' => $house->id, 'amount' => 200000, 'months_covered' => 2, 'paid_on' => '2026-04-01',
        ]);

        $house->refresh();
        $secondContract = $house->currentContract;

        $this->assertNotSame($firstContract->id, $secondContract->id);
        $this->assertSame('2026-04-01', $secondContract->start_date->toDateString());
        $this->assertSame('2026-06-01', $secondContract->end_date->toDateString());
        $this->assertSame('2026-04-01', $firstContract->fresh()->end_date->toDateString());
        $this->assertCount(2, Contract::where('house_id', $house->id)->get());
    }
}
