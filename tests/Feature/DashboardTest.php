<?php

namespace Tests\Feature;

use App\Models\AccExpenseCategory;
use App\Models\Contract;
use App\Models\Expense;
use App\Models\House;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\GroupStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-25 12:00:00');
    }

    public function test_the_dashboard_renders_with_no_data(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Everyone is up to date')
            ->assertSee('No expenses recorded in 2026.');
    }

    public function test_it_opens_on_property_costs_and_can_show_all_expenses(): void
    {
        $this->recordPayment('2026-02-10', 1000000);
        $this->recordExpense('Maintenance', true, '2026-02-11', 300000);
        $this->recordExpense('School Fees', false, '2026-05-01', 900000);

        $this->actingAs(User::factory()->create());

        $this->get(route('home'))
            ->assertSee('Net profit')
            ->assertSee('+700,000')
            ->assertSee('Not counted: School Fees 900,000');

        $this->get(route('home', ['scope' => 'all']))
            ->assertSee('Net loss')
            ->assertSee('−200,000')
            ->assertDontSee('Not counted');
    }

    public function test_money_is_split_by_quarter_and_other_years_are_left_out(): void
    {
        $this->recordPayment('2026-03-31', 500000);
        $this->recordPayment('2026-04-01', 200000);
        $this->recordPayment('2025-04-01', 999000);
        $this->recordExpense('Bills', true, '2026-04-30 23:30:00', 250000);

        $quarters = app(GroupStatusService::class)->build(2026)['quarters'];

        $this->assertSame([500000.0, -50000.0, 0.0, 0.0], array_column($quarters, 'net'));
        $this->assertSame([null, null, null, null], array_column(app(GroupStatusService::class)->build(2027)['quarters'], 'net'));
    }

    public function test_it_lists_debts_largest_first_with_the_total_and_the_next_rent_due(): void
    {
        $this->rentedHouse('Small Debtor', 100000, '2026-12-05');
        $this->rentedHouse('Large Debtor', 500000, '2026-03-01');
        $this->rentedHouse('Paid Up', 200000, '2027-01-31');

        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertSee('2 tenants behind on rent')
            ->assertSee('5,100,000')
            ->assertSeeInOrder(['Large Debtor', '299 days', '10 months', '5,000,000', 'Small Debtor', '20 days', '1 month', '100,000', 'Rent due next', 'Paid Up', '31 Jan 2027']);
    }

    public function test_the_sms_button_opens_a_message_to_overdue_tenants(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'Send SMS', 'guard_name' => 'web']));
        $this->rentedHouse('Large Debtor', 500000, '2026-03-01');

        $url = route('sms.send', ['audience' => 'overdue', 'template' => 'rent_overdue']);

        $this->actingAs($user)->get(route('home'))->assertSee($url);
        $this->assertMatchesRegularExpression('/value="overdue"[^>]*\schecked/', $this->get($url)->assertOk()->getContent());
    }

    public function test_a_category_can_be_marked_as_personal(): void
    {
        $user = User::factory()->create();
        foreach (['View Expense Categories', 'Manage Expense Categories'] as $permission) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
        }
        $this->actingAs($user);

        $this->post(route('expense-categories.store'), ['name' => 'Travel', 'is_property_cost' => '0']);
        $this->assertDatabaseHas('expense_categories', ['name' => 'Travel', 'is_property_cost' => false]);

        $category = AccExpenseCategory::where('name', 'Travel')->first();
        $this->put(route('expense-categories.update', 'id'), ['id' => $category->id, 'name' => 'Travel', 'is_property_cost' => '1']);
        $this->assertTrue($category->fresh()->is_property_cost);

        $this->get(route('expense-categories.index'))->assertOk()->assertSee('Property cost');
    }

    private function rentedHouse(string $tenantName, int $rent, string $paidUntil): House
    {
        $tenant = Tenant::factory()->create(['name' => $tenantName]);
        $house = House::factory()->create(['tenant_id' => $tenant->id, 'monthly_rent' => $rent, 'rent_paid_until' => $paidUntil]);
        Contract::factory()->create(['house_id' => $house->id, 'tenant_id' => $tenant->id, 'start_date' => '2025-01-01', 'monthly_rent' => $rent]);

        return $house;
    }

    private function recordPayment(string $paidOn, int $amount): void
    {
        $house = House::factory()->create();
        Payment::create([
            'tenant_id' => Tenant::factory()->create()->id,
            'house_id' => $house->id,
            'amount' => $amount,
            'months_covered' => 1,
            'paid_on' => $paidOn,
            'recorded_by' => User::factory()->create()->id,
        ]);
    }

    private function recordExpense(string $categoryName, bool $isPropertyCost, string $date, int $amount): void
    {
        $category = new AccExpenseCategory;
        $category->name = $categoryName;
        $category->is_property_cost = $isPropertyCost;
        $category->save();

        $expense = new Expense;
        $expense->amount = $amount;
        $expense->expense_category_id = $category->id;
        $expense->expense_description = $categoryName;
        $expense->created_at = $date;
        $expense->updated_at = $date;
        $expense->updated_by = 1;
        $expense->save();
    }
}
