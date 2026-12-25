<?php

namespace Tests\Feature;

use App\Models\AccExpenseCategory;
use App\Models\Expense;
use App\Models\House;
use App\Models\Payment;
use App\Models\Reminder;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Spec (b): a user with no permissions gets 403 on the tenants list, register, payments,
 * masters, users, settings and reports. Spec (a): only a user holding the "Manage ..."
 * permissions can add/edit/delete data; everyone else is read-only or refused entirely.
 */
class StaffAreaAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public static function staffScreensProvider(): array
    {
        return [
            'tenants list' => ['tenants.index'],
            'houses list' => ['houses.index'],
            'payments register' => ['payments.register'],
            'payments history' => ['payments.index'],
            'masters: expense categories' => ['expense-categories.index'],
            'masters: reminders' => ['reminders.index'],
            'users' => ['users.index'],
            'roles' => ['roles.index'],
            'settings' => ['configurations.index'],
            'reports' => ['reports.index'],
        ];
    }

    #[DataProvider('staffScreensProvider')]
    public function test_b_a_user_with_no_permissions_is_forbidden_from_staff_screens(string $routeName): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route($routeName));

        $response->assertForbidden();
    }

    public function test_a_a_user_without_manage_tenants_cannot_create_a_tenant(): void
    {
        $response = $this->actingAs(User::factory()->create())->post(route('tenants.store'), [
            'name' => 'New Tenant',
            'phone' => '255712345678',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('tenants', ['name' => 'New Tenant']);
    }

    public function test_a_a_user_with_manage_tenants_can_create_a_tenant(): void
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo(Permission::firstOrCreate(['name' => 'Manage Tenants', 'guard_name' => 'web']));

        $response = $this->actingAs($admin)->post(route('tenants.store'), [
            'name' => 'New Tenant',
            'phone' => '255712345678',
            'sms_to' => 'main',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('tenants', ['name' => 'New Tenant']);
    }

    public function test_a_a_user_without_manage_payments_cannot_delete_a_payment(): void
    {
        $tenant = Tenant::factory()->create();
        $house = House::factory()->create(['tenant_id' => $tenant->id]);
        $payment = Payment::create([
            'tenant_id' => $tenant->id,
            'house_id' => $house->id,
            'amount' => 1000,
            'months_covered' => 1,
            'paid_on' => now()->toDateString(),
        ]);

        $response = $this->actingAs(User::factory()->create())->delete(route('payments.destroy', $payment));

        $response->assertForbidden();
        $this->assertModelExists($payment);
    }

    public function test_a_a_user_without_any_expense_permission_cannot_open_expense_history(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('expense.index'));

        $response->assertForbidden();
    }

    public function test_a_a_user_with_view_expenses_cannot_record_an_expense(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'View Expenses', 'guard_name' => 'web']));

        $response = $this->actingAs($user)->get(route('expense.create'));

        $response->assertForbidden();
    }

    public function test_a_a_user_with_add_expenses_can_record_an_expense(): void
    {
        $category = new AccExpenseCategory;
        $category->name = 'Office Supplies';
        $category->save();

        $user = User::factory()->create();
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'Add Expenses', 'guard_name' => 'web']));

        $response = $this->actingAs($user)->post(route('expense.store'), [
            'amount' => '1000',
            'expense_category_id' => $category->id,
            'expense_description' => 'Pens and paper',
            'date' => now()->toDateString(),
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('expenses', ['expense_description' => 'Pens and paper']);
    }

    public function test_a_a_user_with_add_expenses_but_not_edit_expenses_cannot_update_one(): void
    {
        $category = new AccExpenseCategory;
        $category->name = 'Office Supplies';
        $category->save();

        $expense = new Expense;
        $expense->amount = 1000;
        $expense->expense_category_id = $category->id;
        $expense->expense_description = 'Pens and paper';
        $expense->created_at = now();
        $expense->updated_at = now();
        $expense->updated_by = User::factory()->create()->id;
        $expense->save();

        $user = User::factory()->create();
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'Add Expenses', 'guard_name' => 'web']));

        $response = $this->actingAs($user)->post(route('expense.update'), [
            'id' => $expense->id,
            'expense_date' => now()->toDateString(),
            'expense_amount' => 2000,
            'expense_category' => $category->id,
            'expense_description' => 'Changed',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('expenses', ['expense_description' => 'Changed']);
    }

    public function test_a_a_user_with_only_view_reminders_cannot_add_a_reminder(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'View Reminders', 'guard_name' => 'web']));

        $response = $this->actingAs($user)->post(route('reminders.store'), [
            'name' => 'Pay dues',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'days' => 3,
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('reminders', ['name' => 'Pay dues']);
    }

    public function test_a_a_user_with_add_reminders_can_add_a_reminder(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo([
            Permission::firstOrCreate(['name' => 'View Reminders', 'guard_name' => 'web']),
            Permission::firstOrCreate(['name' => 'Add Reminders', 'guard_name' => 'web']),
        ]);

        $response = $this->actingAs($user)->post(route('reminders.store'), [
            'name' => 'Pay dues',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'days' => 3,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('reminders', ['name' => 'Pay dues']);
    }

    public function test_a_a_user_with_only_view_reminders_cannot_edit_or_delete_a_reminder(): void
    {
        $reminder = new Reminder;
        $reminder->name = 'Pay dues';
        $reminder->start_date = now()->toDateString();
        $reminder->end_date = now()->addDays(5)->toDateString();
        $reminder->days_to_remind = 3;
        $reminder->created_by = User::factory()->create()->id;
        $reminder->save();

        $user = User::factory()->create();
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'View Reminders', 'guard_name' => 'web']));

        $updateResponse = $this->actingAs($user)->put(route('reminders.update', $reminder), [
            'name' => 'Changed',
            'start_date' => $reminder->start_date,
            'end_date' => $reminder->end_date,
            'days' => 3,
            'status' => 'active',
        ]);
        $updateResponse->assertForbidden();

        $deleteResponse = $this->actingAs($user)->delete(route('reminders.destroy', $reminder));
        $deleteResponse->assertForbidden();

        $this->assertModelExists($reminder);
        $this->assertDatabaseMissing('reminders', ['name' => 'Changed']);
    }

    public function test_a_a_user_with_only_view_expense_categories_cannot_manage_them(): void
    {
        $category = new AccExpenseCategory;
        $category->name = 'Office Supplies';
        $category->save();

        $user = User::factory()->create();
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'View Expense Categories', 'guard_name' => 'web']));

        $storeResponse = $this->actingAs($user)->post(route('expense-categories.store'), ['name' => 'New Category']);
        $storeResponse->assertForbidden();

        $updateResponse = $this->actingAs($user)->put(route('expense-categories.update', $category), ['id' => $category->id, 'name' => 'Changed']);
        $updateResponse->assertForbidden();

        $this->assertDatabaseMissing('expense_categories', ['name' => 'New Category']);
        $this->assertDatabaseMissing('expense_categories', ['name' => 'Changed']);
    }

    public function test_a_a_user_with_manage_expense_categories_can_add_one(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo([
            Permission::firstOrCreate(['name' => 'View Expense Categories', 'guard_name' => 'web']),
            Permission::firstOrCreate(['name' => 'Manage Expense Categories', 'guard_name' => 'web']),
        ]);

        $response = $this->actingAs($user)->post(route('expense-categories.store'), ['name' => 'New Category']);

        $response->assertRedirect();
        $this->assertDatabaseHas('expense_categories', ['name' => 'New Category']);
    }
}
