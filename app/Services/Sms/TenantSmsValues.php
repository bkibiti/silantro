<?php

namespace App\Services\Sms;

use App\Models\House;
use App\Models\Setting;
use App\Models\Tenant;
use Carbon\CarbonImmutable;

/**
 * Placeholder values for every tenant, for sending a template by hand (SMS > Send message):
 * {name}, {group}, {house}, {amount} (monthly rent), {due_date} (rent paid up to) and {days}
 * (days overdue, 0 if not overdue). A tenant with no house gets blank house/amount/due_date.
 * A tenant with more than one house gets every house's name in {house}, but {amount},
 * {due_date} and {days} come from whichever of their houses is most overdue (or, if none are
 * overdue, their first house) - one message can't carry two different due dates.
 */
class TenantSmsValues
{
    /**
     * @return array<int, array<string, string>>
     */
    public function all(): array
    {
        $today = CarbonImmutable::now('Africa/Dar_es_Salaam')->startOfDay();
        $group = Setting::where('name', 'group_name')->value('value') ?: 'Kikundi';

        $houses = House::query()->whereNotNull('tenant_id')->get()->groupBy('tenant_id');

        $values = [];
        foreach (Tenant::query()->get(['id', 'name']) as $tenant) {
            $tenantHouses = $houses->get($tenant->id, collect());
            $house = $tenantHouses->sortBy('rent_paid_until')->first();
            $overdueDays = $house && $house->rent_paid_until && $house->rent_paid_until->toDateString() < $today->toDateString()
                ? (int) CarbonImmutable::parse($house->rent_paid_until->toDateString())->diffInDays($today)
                : 0;

            $values[$tenant->id] = [
                'name' => $tenant->name,
                'group' => $group,
                'house' => $tenantHouses->pluck('name')->implode(', '),
                'amount' => $house ? formatAmount($house->monthly_rent) : '',
                'due_date' => $house?->rent_paid_until?->format('d/m/Y') ?? '',
                'days' => (string) $overdueDays,
            ];
        }

        return $values;
    }

    /** Tenant ids whose house is currently overdue on rent. */
    public function overdueTenantIds(): array
    {
        $today = CarbonImmutable::now('Africa/Dar_es_Salaam')->startOfDay()->toDateString();

        return House::query()
            ->whereNotNull('tenant_id')
            ->whereNotNull('rent_paid_until')
            ->where('rent_paid_until', '<', $today)
            ->pluck('tenant_id')
            ->all();
    }

    /**
     * Fill a text's {placeholders}; unknown ones are left as they are.
     *
     * @param  array<string, string>  $values
     */
    public static function render(string $text, array $values): string
    {
        $pairs = [];
        foreach ($values as $key => $value) {
            $pairs['{'.$key.'}'] = (string) $value;
        }

        return trim(preg_replace('/[ \t]+/', ' ', strtr($text, $pairs)));
    }
}
