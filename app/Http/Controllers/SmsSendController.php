<?php

namespace App\Http\Controllers;

use App\Models\SmsMessage;
use App\Models\SmsTemplate;
use App\Models\Tenant;
use App\Services\Sms\MshastraGateway;
use App\Services\Sms\SmsSender;
use App\Services\Sms\TenantSmsValues;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * SMS > Send message: staff write a message, or start from one of the reminder templates,
 * and choose who gets it (all tenants, tenants overdue on rent, or chosen tenants). Each
 * tenant's {placeholders} are filled in with their own figures.
 */
class SmsSendController extends Controller
{
    /** Placeholders a blank message may use. */
    public const PLACEHOLDERS = ['name', 'group', 'house', 'amount', 'due_date', 'days'];

    public function create(MshastraGateway $sms, TenantSmsValues $values): View
    {
        $vals = $values->all();
        $overdueIds = $values->overdueTenantIds();

        $tenants = Tenant::query()->orderBy('name')->get(['id', 'name', 'phone', 'phone2', 'sms_to'])
            ->map(fn (Tenant $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'phone' => $t->smsNumbers()[0] ?? null,
                'numbers' => count($t->smsNumbers()),
                'overdue' => in_array($t->id, $overdueIds, true),
                'values' => $vals[$t->id] ?? [],
            ]);

        $reachable = $tenants->whereNotNull('phone');
        $counts = [
            'all' => $reachable->count(),
            'overdue' => $reachable->filter(fn ($t) => $t['overdue'])->count(),
            'no_phone' => $tenants->whereNull('phone')->count(),
        ];

        $templates = collect(array_keys(SmsTemplate::DEFAULTS))->map(fn ($key) => SmsTemplate::for($key))
            ->map(fn (SmsTemplate $t) => [
                'key' => $t->key,
                'name' => $t->name(),
                'body' => $t->body,
                'tags' => $t->placeholders(),
            ])->values();

        $live = $sms->isLive();

        return view('sms.send', compact('tenants', 'counts', 'live', 'templates'));
    }

    public function store(Request $request, SmsSender $sender, TenantSmsValues $values): RedirectResponse
    {
        $data = $request->validate([
            'audience' => ['required', Rule::in(['all', 'overdue', 'chosen'])],
            'tenant_ids' => ['required_if:audience,chosen', 'array'],
            'tenant_ids.*' => ['integer'],
            'message' => ['required', 'string', 'max:459'],
            'template' => ['nullable', Rule::in(array_keys(SmsTemplate::DEFAULTS))],
        ], [
            'tenant_ids.required_if' => __('Choose at least one tenant.'),
        ]);

        $vals = $values->all();
        $overdueIds = $values->overdueTenantIds();

        $tenants = Tenant::query()->orderBy('name')
            ->when($data['audience'] === 'chosen', fn ($q) => $q->whereIn('id', $data['tenant_ids']))
            ->when($data['audience'] === 'overdue', fn ($q) => $q->whereIn('id', $overdueIds))
            ->get();

        if ($tenants->isEmpty()) {
            return back()->withInput()->withErrors(['audience' => __('Nobody to send to.')]);
        }

        @set_time_limit(0);

        $counts = ['sent' => 0, 'test' => 0, 'failed' => 0, 'no_phone' => 0];
        foreach ($tenants as $tenant) {
            if ($tenant->smsNumbers() === []) {
                $counts['no_phone']++;

                continue;
            }

            $text = TenantSmsValues::render($data['message'], $vals[$tenant->id] ?? []);
            $type = $data['template'] ?? 'custom';

            foreach ($sender->sendToTenant($tenant, $text, $type) as $sms) {
                $counts[$sms->status === SmsMessage::STATUS_FAILED ? 'failed' : $sms->status]++;
            }
        }

        $parts = [];
        if ($counts['sent']) {
            $parts[] = __(':count sent', ['count' => $counts['sent']]);
        }
        if ($counts['test']) {
            $parts[] = __(':count logged in test mode', ['count' => $counts['test']]);
        }
        if ($counts['failed']) {
            $parts[] = __(':count failed', ['count' => $counts['failed']]);
        }
        if ($counts['no_phone']) {
            $parts[] = __(':count skipped (no valid phone)', ['count' => $counts['no_phone']]);
        }

        session()->flash($counts['failed'] && ! $counts['sent'] && ! $counts['test'] ? 'alert-danger' : 'alert-success', __('Message: :result.', ['result' => implode(', ', $parts) ?: __('nothing sent')]));

        return redirect()->route('sms.index', $counts['failed'] ? ['status' => 'failed'] : []);
    }
}
