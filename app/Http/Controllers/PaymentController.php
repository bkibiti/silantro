<?php

namespace App\Http\Controllers;

use App\Models\House;
use App\Models\Payment;
use App\Models\SmsTemplate;
use App\Models\Tenant;
use App\Services\Sms\SmsSender;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $from = $request->query('from_date');
        $to = $request->query('to_date');

        // Opened without any filter: only the latest payments. Filtering shows all that match.
        $isDefaultView = ! $request->hasAny(['from_date', 'to_date', 'tenant_id', 'house_id']);
        $latestLimit = 20;
        $tenantId = $request->query('tenant_id');
        $houseId = $request->query('house_id');

        $payments = Payment::query()
            ->with(['tenant', 'house', 'recorder'])
            ->when($from, fn ($q) => $q->whereDate('paid_on', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('paid_on', '<=', $to))
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->when($houseId, fn ($q) => $q->where('house_id', $houseId))
            ->latest('paid_on')
            ->latest('id')
            ->when($isDefaultView, fn ($q) => $q->limit($latestLimit))
            ->get();

        $houses = House::query()->whereNotNull('tenant_id')->with(['tenant', 'currentContract'])->orderBy('name')->get();

        return view('payments.index', compact(
            'payments', 'houses', 'from', 'to', 'tenantId', 'houseId', 'isDefaultView', 'latestLimit'
        ));
    }

    /**
     * Live preview: for a house, what its new rent-paid-until date would be after this
     * payment. Used by the record-payment form before saving.
     *
     * The rent cycle runs from the contract's start date, not from `paid_on`: a tenant paying
     * early or late still only adds `months_covered` months on top of the current paid-until
     * date (see House::recalculatePaidUntil(), the actual source of truth applied on save).
     */
    public function preview(Request $request): JsonResponse
    {
        $data = $request->validate([
            'house_id' => 'required|exists:houses,id',
            'amount' => 'required|numeric|min:0.01',
            'months_covered' => 'required|integer|min:1|max:36',
            'paid_on' => 'required|date',
        ]);

        $house = House::findOrFail($data['house_id']);
        $from = $house->rent_paid_until ?? $house->currentContract?->start_date ?? Carbon::parse($data['paid_on']);

        $newPaidUntil = $from->copy()->addMonths((int) $data['months_covered']);

        return response()->json([
            'current_paid_until' => optional($house->rent_paid_until)->toDateString(),
            'new_paid_until' => $newPaidUntil->toDateString(),
        ]);
    }

    /**
     * "Record payment" page: a phone-friendly form (big buttons, house/tenant search,
     * Today/Yesterday), like "Record expense".
     */
    public function create(Request $request): View
    {
        $tz = 'Africa/Dar_es_Salaam';
        $houses = House::query()->whereNotNull('tenant_id')->with(['tenant', 'currentContract'])->orderBy('name')->get();

        $today = now($tz)->toDateString();
        $todayPayments = Payment::query()
            ->where('recorded_by', $request->user()->id)
            ->where('created_at', '>=', now($tz)->startOfDay()->setTimezone(config('app.timezone')));

        return view('payments.create', [
            'houses' => $houses,
            'todayDate' => $today,
            'todayCount' => (clone $todayPayments)->count(),
            'todayTotal' => (float) (clone $todayPayments)->sum('amount'),
            'lastPayment' => session('last_payment'),
        ]);
    }

    public function store(Request $request, SmsSender $sender): RedirectResponse
    {
        $data = $this->validated($request);
        $house = House::findOrFail($data['house_id']);
        $saved = null;

        DB::transaction(function () use ($data, $house, &$saved) {
            $saved = Payment::create([
                ...$data,
                'tenant_id' => $house->tenant_id,
                'contract_id' => $house->currentContract?->id,
                'recorded_by' => auth()->id(),
            ]);

            $house->recalculatePaidUntil();
        });

        $this->sendReceipt($saved->fresh(['tenant', 'house']), $sender);

        session()->flash('alert-success', 'Payment recorded.');

        // From the "Record payment" page: back to it, showing what was just saved.
        if ($request->boolean('pos')) {
            $saved->load(['tenant', 'house']);

            return redirect()->route('payments.create')->with('last_payment', [
                'tenant' => $saved->tenant?->name,
                'house' => $saved->house?->name,
                'amount' => (float) $saved->amount,
                'months_covered' => $saved->months_covered,
                'paid_on' => $saved->paid_on->toDateString(),
                'reference' => $saved->reference,
                'paid_until' => optional($saved->house?->rent_paid_until)->toDateString(),
            ]);
        }

        // Return to the page the payment was recorded from (tenant/house profile or the
        // payments list), not always the payments list.
        return back();
    }

    public function update(Request $request, Payment $payment): RedirectResponse
    {
        $data = $this->validated($request, $payment);
        $previousHouseId = $payment->house_id;

        DB::transaction(function () use ($data, $payment) {
            $newHouse = House::findOrFail($data['house_id']);

            $payment->update([
                ...$data,
                'tenant_id' => $newHouse->tenant_id,
                'contract_id' => $newHouse->currentContract?->id,
            ]);
        });

        House::find($previousHouseId)?->recalculatePaidUntil();
        if ($previousHouseId !== $payment->house_id) {
            $payment->house->recalculatePaidUntil();
        }

        session()->flash('alert-success', 'Payment updated.');

        return back();
    }

    public function destroy(Payment $payment): RedirectResponse
    {
        $house = $payment->house;
        $payment->delete();
        $house?->recalculatePaidUntil();

        session()->flash('alert-success', 'Payment deleted.');

        return back();
    }

    /**
     * Sends the "rent receipt" SMS right after a payment is saved. The reference keys off the
     * payment id, so even if this is called twice (e.g. a retried request) only one receipt
     * SMS actually goes out — see SmsSender::send().
     */
    private function sendReceipt(Payment $payment, SmsSender $sender): void
    {
        $tenant = $payment->tenant;
        $template = SmsTemplate::for('rent_receipt');

        if (! $tenant || ! $template || ! $template->enabled) {
            return;
        }

        $text = $template->render([
            'name' => $tenant->name,
            'house' => $payment->house?->name ?? '',
            'amount' => formatAmount($payment->amount),
            'months' => (string) $payment->months_covered,
            'paid_until' => optional($payment->house?->rent_paid_until)->format('d/m/Y') ?? '',
            'group' => groupName(),
        ]);

        $sender->sendToTenant($tenant, $text, 'rent_receipt', "receipt:{$payment->id}");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Payment $payment = null): array
    {
        return $request->validate([
            'house_id' => 'required|exists:houses,id',
            'amount' => 'required|numeric|min:0.01',
            'months_covered' => 'required|integer|min:1|max:36',
            'paid_on' => 'required|date|before_or_equal:today',
            'reference' => 'nullable|string|max:150',
            'notes' => 'nullable|string|max:1000',
        ]);
    }
}
