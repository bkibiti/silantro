<?php

namespace App\Http\Controllers;

use App\Models\House;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function index(Request $request): View
    {
        $allTenants = Tenant::query()->with('houses')->orderBy('name')->get();

        $active = $allTenants->filter(fn (Tenant $t) => $t->houses->isNotEmpty())->values();
        $vacated = $allTenants->filter(fn (Tenant $t) => $t->houses->isEmpty())->values();
        $overdue = $allTenants->filter(fn (Tenant $t) => $t->houses->contains(fn (House $h) => $h->monthsOverdue() > 0))->values();

        $status = $request->query('status', 'active');

        $tenants = match ($status) {
            'vacated' => $vacated,
            'overdue' => $overdue,
            'all' => $allTenants,
            default => $active,
        };

        $counts = [
            'active' => $active->count(),
            'vacated' => $vacated->count(),
            'overdue' => $overdue->count(),
            'all' => $allTenants->count(),
        ];

        return view('tenants.index', compact('tenants', 'status', 'counts'));
    }

    public function show(Request $request, Tenant $tenant): View
    {
        $tenant->load('houses.currentContract');
        $payments = $tenant->payments()->with(['recorder', 'house'])
            ->reorder()->orderByDesc('paid_on')->orderByDesc('id')->get(); // newest first (the relation itself sorts oldest first)

        // Tenant switcher: every tenant A-Z, plus the previous / next tenant in that order.
        $allTenants = Tenant::query()->orderBy('name')->orderBy('id')->get(['id', 'name', 'phone']);
        $position = $allTenants->search(fn (Tenant $t) => $t->id === $tenant->id);
        $previousTenant = $position > 0 ? $allTenants[$position - 1] : null;
        $nextTenant = $position !== false && $position < $allTenants->count() - 1 ? $allTenants[$position + 1] : null;
        $tenantPosition = $position === false ? null : $position + 1;

        return view('tenants.show', compact(
            'tenant', 'payments', 'allTenants', 'previousTenant', 'nextTenant', 'tenantPosition'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $tenant = Tenant::create([
            ...$data,
            'created_by' => auth()->id(),
            'updated_by' => auth()->id(),
        ]);

        session()->flash('alert-success', 'Tenant added successfully!');

        return redirect()->route('tenants.show', $tenant);
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $this->validated($request, $tenant);

        $tenant->update([...$data, 'updated_by' => auth()->id()]);

        session()->flash('alert-success', 'Tenant updated successfully!');

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Tenant $tenant = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:150',
            'phone' => ['nullable', 'regex:/^255[0-9]{9}$/', Rule::unique('tenants', 'phone')->ignore($tenant?->id)],
            'phone2' => ['nullable', 'regex:/^255[0-9]{9}$/', 'different:phone', 'required_if:sms_to,second,both'],
            'sms_to' => ['required', Rule::in(array_keys(Tenant::SMS_TO))],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('tenants', 'email')->ignore($tenant?->id)],
        ], [
            'phone2.regex' => 'Second mobile must be 12 digits starting with 255, e.g. 255745777602.',
            'phone2.different' => 'The second mobile must be different from the main one.',
            'phone2.required_if' => 'Add the second mobile number, or send SMS to the main number only.',
            'phone.regex' => 'Mobile must be 12 digits starting with 255, e.g. 255745777602.',
            'phone.unique' => 'This mobile number is already registered to another tenant.',
            'email.unique' => 'This email is already registered to another tenant.',
        ]);
    }
}
