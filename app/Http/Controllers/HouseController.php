<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\House;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HouseController extends Controller
{
    public function index(): View
    {
        $houses = House::query()->with(['tenant', 'currentContract'])->orderBy('name')->get();
        $tenants = Tenant::query()->orderBy('name')->get();

        return view('houses.index', compact('houses', 'tenants'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        House::create([
            ...$data,
            'created_by' => auth()->id(),
            'updated_by' => auth()->id(),
        ]);

        session()->flash('alert-success', 'House added successfully!');

        return back();
    }

    public function update(Request $request, House $house): RedirectResponse
    {
        $data = $this->validated($request, $house);

        $house->update([...$data, 'updated_by' => auth()->id()]);

        session()->flash('alert-success', 'House updated successfully!');

        return back();
    }

    public function destroy(Request $request): RedirectResponse
    {
        $house = House::findOrFail($request->id);
        $house->delete();

        session()->flash('alert-success', 'House deleted successfully!');

        return back();
    }

    /**
     * Moves a tenant into a vacant house: opens a new contract starting from the given contract
     * start date, at the given rent, and starts the rent-paid-until clock from that same date.
     */
    public function assignTenant(Request $request, House $house): RedirectResponse
    {
        $data = $request->validate([
            'tenant_id' => ['required', 'exists:tenants,id'],
            'start_date' => 'required|date|before_or_equal:today',
            'monthly_rent' => 'required|numeric|min:0.01',
        ]);

        DB::transaction(function () use ($data, $house) {
            Contract::create([
                'house_id' => $house->id,
                'tenant_id' => $data['tenant_id'],
                'start_date' => $data['start_date'],
                'monthly_rent' => $data['monthly_rent'],
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);

            $house->update([
                'tenant_id' => $data['tenant_id'],
                'rent_paid_until' => $data['start_date'],
                'updated_by' => auth()->id(),
            ]);
        });

        session()->flash('alert-success', 'Tenant moved in.');

        return back();
    }

    /**
     * Renews the current tenant's contract: closes the current contract and opens a new one from
     * the given start date, at the (possibly changed) rent, restarting the rent-paid-until clock
     * from that date.
     */
    public function renewContract(Request $request, House $house): RedirectResponse
    {
        abort_unless($house->tenant_id, 422, 'House is vacant.');

        $data = $request->validate([
            'start_date' => 'required|date|before_or_equal:today',
            'monthly_rent' => 'required|numeric|min:0.01',
        ]);

        DB::transaction(function () use ($data, $house) {
            $house->currentContract?->update(['end_date' => $data['start_date'], 'updated_by' => auth()->id()]);

            Contract::create([
                'house_id' => $house->id,
                'tenant_id' => $house->tenant_id,
                'start_date' => $data['start_date'],
                'monthly_rent' => $data['monthly_rent'],
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);

            $house->update([
                'rent_paid_until' => $data['start_date'],
                'updated_by' => auth()->id(),
            ]);
        });

        session()->flash('alert-success', 'Contract renewed.');

        return back();
    }

    /** Moves the current tenant out: the house becomes vacant, its contract closes, and its rent clock is cleared. */
    public function vacate(Request $request): RedirectResponse
    {
        $house = House::findOrFail($request->id);

        DB::transaction(function () use ($house) {
            $house->currentContract?->update(['end_date' => now()->toDateString(), 'updated_by' => auth()->id()]);

            $house->update([
                'tenant_id' => null,
                'rent_paid_until' => null,
                'updated_by' => auth()->id(),
            ]);
        });

        session()->flash('alert-success', 'House marked vacant.');

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?House $house = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('houses', 'name')->ignore($house?->id)],
            'monthly_rent' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string|max:1000',
        ]);
    }
}
