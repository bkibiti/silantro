<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\House;
use App\Models\SmsMessage;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private function staff(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'Record Payments', 'guard_name' => 'web']));

        return $user;
    }

    private function houseWithContract(int $tenantId, string $startDate = '2026-01-01'): House
    {
        $house = House::factory()->create(['tenant_id' => $tenantId]);

        Contract::factory()->create([
            'house_id' => $house->id,
            'tenant_id' => $tenantId,
            'start_date' => $startDate,
        ]);

        return $house;
    }

    public function test_recording_a_payment_advances_the_houses_rent_paid_until(): void
    {
        $tenant = Tenant::factory()->create(['phone' => '255712345678']);
        $house = $this->houseWithContract($tenant->id);

        $response = $this->actingAs($this->staff())->post(route('payments.store'), [
            'house_id' => $house->id,
            'amount' => 150000,
            'months_covered' => 3,
            'paid_on' => '2026-01-01',
        ]);

        $response->assertRedirect();
        $this->assertSame('2026-04-01', $house->fresh()->rent_paid_until->toDateString());
        $this->assertDatabaseHas('payments', ['house_id' => $house->id, 'tenant_id' => $tenant->id, 'months_covered' => 3]);
    }

    public function test_a_late_payment_still_counts_from_the_contract_start_date_not_the_payment_date(): void
    {
        $tenant = Tenant::factory()->create(['phone' => '255712345678']);
        $house = $this->houseWithContract($tenant->id, '2025-09-01');

        $response = $this->actingAs($this->staff())->post(route('payments.store'), [
            'house_id' => $house->id,
            'amount' => 3000000,
            'months_covered' => 6,
            'paid_on' => '2026-01-06',
        ]);

        $response->assertRedirect();
        // 2025-09-01 + 6 months, not 2026-01-06 + 6 months (which the bug produced: 2026-07-06).
        $this->assertSame('2026-03-01', $house->fresh()->rent_paid_until->toDateString());
    }

    public function test_the_preview_endpoint_also_counts_from_the_contract_start_date(): void
    {
        $tenant = Tenant::factory()->create();
        $house = $this->houseWithContract($tenant->id, '2025-09-01');

        $response = $this->actingAs($this->staff())->getJson(route('payments.preview', [
            'house_id' => $house->id,
            'amount' => 3000000,
            'months_covered' => 6,
            'paid_on' => '2026-01-06',
        ]));

        $response->assertOk()->assertJson(['new_paid_until' => '2026-03-01']);
    }

    public function test_recording_a_payment_sends_exactly_one_receipt_sms(): void
    {
        $tenant = Tenant::factory()->create(['phone' => '255712345678']);
        $house = $this->houseWithContract($tenant->id);

        $this->actingAs($this->staff())->post(route('payments.store'), [
            'house_id' => $house->id,
            'amount' => 50000,
            'months_covered' => 1,
            'paid_on' => '2026-01-01',
        ]);

        $this->assertSame(1, SmsMessage::where('type', 'rent_receipt')->where('tenant_id', $tenant->id)->count());
    }

    public function test_deleting_a_payment_rolls_the_houses_rent_paid_until_back(): void
    {
        $tenant = Tenant::factory()->create();
        $house = $this->houseWithContract($tenant->id);
        $user = $this->staff();
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'Manage Payments', 'guard_name' => 'web']));

        $this->actingAs($user)->post(route('payments.store'), [
            'house_id' => $house->id,
            'amount' => 150000,
            'months_covered' => 3,
            'paid_on' => '2026-01-01',
        ]);
        $payment = $house->payments()->sole();

        $this->actingAs($user)->delete(route('payments.destroy', $payment));

        $this->assertSame('2026-01-01', $house->fresh()->rent_paid_until->toDateString());
    }
}
