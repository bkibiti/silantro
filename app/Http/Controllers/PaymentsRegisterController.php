<?php

namespace App\Http\Controllers;

use App\Models\House;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Payments > Register: every house, its tenant, monthly rent and how far ahead rent is paid,
 * so staff can see at a glance who is up to date and who is overdue.
 */
class PaymentsRegisterController extends Controller
{
    public function register(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $today = now('Africa/Dar_es_Salaam')->startOfDay()->toDateString();

        $houses = House::query()
            ->with(['tenant', 'currentContract'])
            ->when($search, fn ($q) => $q->where(fn ($qq) => $qq
                ->where('name', 'like', "%{$search}%")
                ->orWhereHas('tenant', fn ($t) => $t->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
            ))
            ->orderBy('name')
            ->get();

        $rows = $houses->map(fn (House $house) => [
            'house' => $house,
            'days' => $house->daysUntilDue(),
            'overdue' => $house->rent_paid_until !== null && $house->rent_paid_until->toDateString() < $today,
        ]);

        $summary = [
            'occupied' => $houses->whereNotNull('tenant_id')->count(),
            'vacant' => $houses->whereNull('tenant_id')->count(),
            'overdue' => $rows->where('overdue', true)->count(),
        ];

        return view('payments.register', compact('rows', 'search', 'summary'));
    }
}
