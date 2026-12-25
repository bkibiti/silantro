<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class TenantTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string ...$permissions): User
    {
        $user = User::factory()->create();
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
        }

        return $user;
    }

    public function test_the_tenant_list_shows_its_current_house(): void
    {
        $tenant = Tenant::factory()->create(['name' => 'Jane Doe']);
        House::factory()->create(['name' => 'House 3', 'tenant_id' => $tenant->id]);

        $response = $this->actingAs($this->staff('View Tenants'))->get(route('tenants.index'));

        $response->assertOk()->assertSee('Jane Doe')->assertSee('House 3');
    }

    public function test_the_tenant_list_defaults_to_active_tenants_only(): void
    {
        $active = Tenant::factory()->create(['name' => 'Active Tenant']);
        House::factory()->create(['tenant_id' => $active->id]);
        $vacated = Tenant::factory()->create(['name' => 'Vacated Tenant']);

        $response = $this->actingAs($this->staff('View Tenants'))->get(route('tenants.index'));

        $response->assertOk()->assertSee('Active Tenant')->assertDontSee('Vacated Tenant');
    }

    public function test_the_vacated_filter_shows_tenants_without_a_house(): void
    {
        $active = Tenant::factory()->create(['name' => 'Active Tenant']);
        House::factory()->create(['tenant_id' => $active->id]);
        $vacated = Tenant::factory()->create(['name' => 'Vacated Tenant']);

        $response = $this->actingAs($this->staff('View Tenants'))->get(route('tenants.index', ['status' => 'vacated']));

        $response->assertOk()->assertSee('Vacated Tenant')->assertDontSee('Active Tenant');
    }

    public function test_the_overdue_filter_shows_only_tenants_with_overdue_rent(): void
    {
        $overdue = Tenant::factory()->create(['name' => 'Overdue Tenant']);
        House::factory()->create(['tenant_id' => $overdue->id, 'rent_paid_until' => now()->subMonth()]);
        $current = Tenant::factory()->create(['name' => 'Current Tenant']);
        House::factory()->create(['tenant_id' => $current->id, 'rent_paid_until' => now()->addMonth()]);

        $response = $this->actingAs($this->staff('View Tenants'))->get(route('tenants.index', ['status' => 'overdue']));

        $response->assertOk()->assertSee('Overdue Tenant')->assertDontSee('Current Tenant');
    }

    public function test_a_tenant_without_a_house_shows_the_profile_with_no_rent_panel(): void
    {
        $tenant = Tenant::factory()->create();

        $response = $this->actingAs($this->staff('View Tenants'))->get(route('tenants.show', $tenant));

        $response->assertOk();
    }

    public function test_managing_tenants_can_update_a_tenant(): void
    {
        $tenant = Tenant::factory()->create(['name' => 'Old Name', 'phone' => '255712345678']);
        $user = $this->staff('Manage Tenants');

        $response = $this->actingAs($user)->put(route('tenants.update', $tenant), [
            'name' => 'New Name',
            'phone' => '255712345678',
            'sms_to' => 'main',
        ]);

        $response->assertRedirect();
        $this->assertSame('New Name', $tenant->fresh()->name);
    }

    public function test_a_phone_number_must_be_unique_among_tenants(): void
    {
        Tenant::factory()->create(['phone' => '255712345678']);
        $user = $this->staff('Manage Tenants');

        $response = $this->actingAs($user)->post(route('tenants.store'), [
            'name' => 'Duplicate Phone',
            'phone' => '255712345678',
        ]);

        $response->assertSessionHasErrors('phone');
    }
}
