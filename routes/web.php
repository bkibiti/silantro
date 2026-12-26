<?php

use App\Http\Controllers\ConfigurationsController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\ContractTemplateController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HouseController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentsRegisterController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SmsController;
use App\Http\Controllers\SmsSendController;
use App\Http\Controllers\SmsTemplateController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Root URL goes to the dashboard. Guests are sent to /login by the auth
// middleware, and after login Laravel returns them to /home (not back to the form).
Route::redirect('/', '/home');

Auth::routes(['register' => false]);

Route::middleware(['auth'])->group(function () {

    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::get('/more', [HomeController::class, 'more'])->name('more');

    // Tenants
    Route::get('tenants', [TenantController::class, 'index'])->name('tenants.index')->middleware('can:View Tenants');
    Route::get('tenants/{tenant}', [TenantController::class, 'show'])->name('tenants.show')->middleware('can:View Tenants');
    Route::post('tenants', [TenantController::class, 'store'])->name('tenants.store')->middleware('can:Manage Tenants');
    Route::put('tenants/{tenant}', [TenantController::class, 'update'])->name('tenants.update')->middleware('can:Manage Tenants');

    // Houses
    Route::get('houses', [HouseController::class, 'index'])->name('houses.index')->middleware('can:View Houses');
    Route::post('houses', [HouseController::class, 'store'])->name('houses.store')->middleware('can:Manage Houses');
    Route::put('houses/{house}', [HouseController::class, 'update'])->name('houses.update')->middleware('can:Manage Houses');
    Route::delete('houses/delete', [HouseController::class, 'destroy'])->name('houses.destroy')->middleware('can:Manage Houses');
    Route::post('houses/{house}/assign-tenant', [HouseController::class, 'assignTenant'])->name('houses.assign-tenant')->middleware('can:Manage Houses');
    Route::post('houses/{house}/renew-contract', [HouseController::class, 'renewContract'])->name('houses.renew-contract')->middleware('can:Manage Houses');
    Route::post('houses/vacate', [HouseController::class, 'vacate'])->name('houses.vacate')->middleware('can:Manage Houses');

    // Contracts
    Route::get('contracts', [ContractController::class, 'index'])->name('contracts.index')->middleware('can:View Houses');
    Route::get('contracts/{contract}/pdf', [ContractController::class, 'pdf'])->name('contracts.pdf')->middleware('can:View Houses');

    // Payments: register (per-house rent status) + payments history
    Route::get('payments/register', [PaymentsRegisterController::class, 'register'])->name('payments.register')->middleware('can:View Payments');

    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index')->middleware('can:View Payments');
    Route::get('payments/record', [PaymentController::class, 'create'])->name('payments.create')->middleware('can:Record Payments');
    Route::get('payments/preview', [PaymentController::class, 'preview'])->name('payments.preview')->middleware('can:Record Payments');
    Route::post('payments', [PaymentController::class, 'store'])->name('payments.store')->middleware('can:Record Payments');
    Route::put('payments/{payment}', [PaymentController::class, 'update'])->name('payments.update')->middleware('can:Manage Payments');
    Route::delete('payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy')->middleware('can:Manage Payments');

    // Expense Categories routes
    Route::resource('masters/expense-categories', ExpenseCategoryController::class)->only([
        'index', 'store', 'update', 'destroy',
    ])
        ->middleware('can:View Expense Categories')
        ->middlewareFor(['store', 'update', 'destroy'], 'can:Manage Expense Categories');

    // Contract templates (wording of the contract PDFs)
    Route::get('masters/contract-templates', [ContractTemplateController::class, 'index'])->name('contract-templates.index')->middleware('can:View Settings');
    Route::get('masters/contract-templates/{key}', [ContractTemplateController::class, 'edit'])->name('contract-templates.edit')->middleware('can:View Settings');
    Route::put('masters/contract-templates/{key}', [ContractTemplateController::class, 'update'])->name('contract-templates.update')->middleware('can:View Settings');
    Route::put('masters/contract-templates/{key}/preview', [ContractTemplateController::class, 'preview'])->name('contract-templates.preview')->middleware('can:View Settings');

    // reminder routes
    Route::resource('reminders', ReminderController::class)
        ->middleware('can:View Reminders')
        ->middlewareFor('store', 'can:Add Reminders')
        ->middlewareFor('update', 'can:Edit Reminders')
        ->middlewareFor('destroy', 'can:Delete Reminders');

    // SMS
    Route::get('/sms', [SmsController::class, 'index'])->name('sms.index')->middleware('can:View SMS');
    Route::get('/sms/setup', [SmsController::class, 'setup'])->name('sms.setup')->middleware('can:View SMS');
    Route::get('/sms/purchases', [SmsController::class, 'purchases'])->name('sms.purchases')->middleware('can:View SMS');
    Route::post('/sms/purchases', [SmsController::class, 'storePurchase'])->name('sms.purchases.store')->middleware('can:Send SMS');
    Route::delete('/sms/log/cleanup', [SmsController::class, 'cleanup'])->name('sms.log.cleanup')->middleware('can:Send SMS');
    Route::delete('/sms/{sms}', [SmsController::class, 'destroy'])->name('sms.destroy')->middleware('can:Send SMS');
    Route::get('/sms/send', [SmsSendController::class, 'create'])->name('sms.send')->middleware('can:Send SMS');
    Route::post('/sms/send', [SmsSendController::class, 'store'])->name('sms.send.store')->middleware('can:Send SMS');
    Route::post('/sms/test', [SmsController::class, 'sendTest'])->name('sms.test')->middleware('can:Send SMS');
    Route::get('/sms/templates', [SmsTemplateController::class, 'index'])->name('sms.templates')->middleware('can:View SMS');
    Route::put('/sms/templates/{key}', [SmsTemplateController::class, 'update'])->name('sms.templates.update')->middleware('can:Send SMS');
    Route::put('/sms/templates/{key}/switch', [SmsTemplateController::class, 'toggle'])->name('sms.templates.switch')->middleware('can:Send SMS');
    Route::put('/sms/reminders/settings', [SmsTemplateController::class, 'settings'])->name('sms.reminders.settings')->middleware('can:Send SMS');
    Route::post('/sms/reminders/run', [SmsTemplateController::class, 'run'])->name('sms.reminders.run')->middleware('can:Send SMS');
    // Addresses of the old separate pages, kept for bookmarks
    Route::get('/sms/log', fn (Request $request) => redirect()->route('sms.index', $request->query()))->middleware('can:View SMS');
    Route::get('/sms/history', fn () => redirect()->route('sms.setup'))->middleware('can:View SMS');
    Route::get('/sms/test', fn () => redirect()->route('sms.setup'))->middleware('can:View SMS');

    // Configurations Routes
    Route::get('/configurations', [ConfigurationsController::class, 'index'])->name('configurations.index')->middleware('can:View Settings');
    Route::post('/configurations', [ConfigurationsController::class, 'update'])->name('configurations.update')->middleware('can:View Settings');

    // Reports
    Route::get('reports/index', [ReportController::class, 'index'])->name('reports.index')->middleware('can:View Reports');
    Route::get('reports/report', [ReportController::class, 'getReport'])->name('reports.getreport')->middleware('can:View Reports');

    /* expense routes */
    Route::get('expense-management/expenses', [ExpenseController::class, 'index'])->name('expense.index')->middleware('can:View Expenses');
    Route::get('expense-management/record', [ExpenseController::class, 'create'])->name('expense.create')->middleware('can:Add Expenses');
    Route::post('expense-management/expenses', [ExpenseController::class, 'store'])->name('expense.store')->middleware('can:Add Expenses');
    Route::post('expense-management/expense-update', [ExpenseController::class, 'update'])->name('expense.update')->middleware('can:Edit Expenses');
    Route::delete('expense-management/expense-delete', [ExpenseController::class, 'destroy'])->name('expense.destroy')->middleware('can:Edit Expenses');
    Route::get('expense-management/expense-search', [ExpenseController::class, 'search'])->name('expense.search')->middleware('can:View Expenses');

    // user roles
    Route::get('user-roles', [RoleController::class, 'index'])->name('roles.index')->middleware('can:View Roles');
    Route::get('user-roles/create', [RoleController::class, 'create'])->name('roles.create')->middleware('can:Manage Roles');
    Route::post('user-roles', [RoleController::class, 'store'])->name('roles.store')->middleware('can:Manage Roles');
    Route::get('user-roles/{id}/edit', [RoleController::class, 'edit'])->name('roles.edit')->middleware('can:Manage Roles');
    Route::post('user-roles/update', [RoleController::class, 'update'])->name('roles.update')->middleware('can:Manage Roles');
    Route::delete('user-roles/delete', [RoleController::class, 'destroy'])->name('roles.destroy')->middleware('can:Manage Roles');

    // users routes
    Route::get('users', [UserController::class, 'index'])->name('users.index')->middleware('can:View Users');
    Route::post('users/register', [UserController::class, 'store'])->name('users.register')->middleware('can:Manage Users');
    Route::post('users/update', [UserController::class, 'update'])->name('users.update')->middleware('can:Manage Users');
    Route::put('users/delete', [UserController::class, 'delete'])->name('users.delete')->middleware('can:Manage Users');
    Route::post('users/de-actiavate', [UserController::class, 'deActivate'])->name('users.deactivate')->middleware('can:Manage Users');
    // Self-service (any authenticated user, their own password/profile only): no permission gate.
    Route::post('users/change-password', [UserController::class, 'changePassword'])->name('change-password');
    Route::get('users/change-password', [UserController::class, 'changePasswordForm'])->name('change-pass-form');
    Route::post('user-profile/update', [UserController::class, 'updateProfile'])->name('update-profile');
    Route::get('users/search', [UserController::class, 'search'])->name('users.search')->middleware('can:View Users');

});
