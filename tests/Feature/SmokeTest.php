<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\House;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Every staff screen renders without a server error, for a user holding every relevant
 * permission. Catches the sort of mistake narrower tests miss: a stray reference to a
 * deleted class or route surfacing only when the page actually renders.
 */
class SmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_rewritten_screen_renders(): void
    {
        $user = User::factory()->create();
        foreach ([
            'View Tenants', 'Manage Tenants', 'View Houses', 'Manage Houses',
            'View Payments', 'Record Payments', 'Manage Payments',
            'View SMS', 'Send SMS', 'View Settings',
        ] as $permission) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
        }

        $tenant = Tenant::factory()->create();
        $house = House::factory()->create(['tenant_id' => $tenant->id]);
        Contract::factory()->create([
            'house_id' => $house->id,
            'tenant_id' => $tenant->id,
            'start_date' => now()->toDateString(),
        ]);
        // A second house for the same tenant, to exercise the multi-house render paths too.
        House::factory()->create(['tenant_id' => $tenant->id]);
        House::factory()->create();

        $this->actingAs($user);

        foreach ([
            route('home'),
            route('more'),
            route('tenants.index'),
            route('tenants.show', $tenant),
            route('houses.index'),
            route('payments.index'),
            route('payments.create'),
            route('payments.register'),
            route('sms.index'),
            route('sms.setup'),
            route('sms.templates'),
            route('sms.send'),
            route('configurations.index'),
            route('contract-templates.index'),
            route('contract-templates.edit', 'frame'),
            route('contract-templates.edit', 'house'),
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $this->assertNotNull($house);
    }
}
