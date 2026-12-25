<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\House;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Read-only figures for the dashboard.
 *
 * Money rule (cash basis): net for a year = rent received that year - expenses recorded that year.
 * With $propertyOnly, expenses in categories not marked as a property cost are left out.
 */
class GroupStatusService
{
    private const TIMEZONE = 'Africa/Dar_es_Salaam';

    private function today(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE)->startOfDay();
    }

    /** @return array<string, mixed> */
    public function build(int $year, bool $propertyOnly = false): array
    {
        $payments = Payment::query()->whereYear('paid_on', $year)->get(['paid_on', 'amount']);
        $allExpenses = Expense::query()->with('category')->whereYear('created_at', $year)->get();

        // An expense whose category was deleted still counts as a property cost.
        [$propertyExpenses, $personalExpenses] = $allExpenses
            ->partition(fn (Expense $e) => (bool) ($e->category?->is_property_cost ?? true));

        $expenses = $propertyOnly ? $propertyExpenses : $allExpenses;
        $rent = (float) $payments->sum('amount');
        $spent = (float) $expenses->sum('amount');

        return [
            'houses' => $this->houses(),
            'year_money' => ['rent' => $rent, 'expenses' => $spent, 'net' => $rent - $spent],
            'quarters' => $this->quarters($year, $payments, $expenses),
            'categories' => $this->byCategory($expenses),
            'left_out' => $propertyOnly ? $this->byCategory($personalExpenses) : collect(),
        ];
    }

    /** @return array{total: int, occupied: int, vacant: Collection<int, House>} */
    private function houses(): array
    {
        $houses = House::query()->orderBy('name')->get(['id', 'name', 'tenant_id', 'monthly_rent']);
        $vacant = $houses->whereNull('tenant_id')->values();

        return [
            'total' => $houses->count(),
            'occupied' => $houses->count() - $vacant->count(),
            'vacant' => $vacant,
        ];
    }

    /**
     * Rent received, expenses and net for each quarter of the year. `net` is null for a quarter
     * that has not started and has nothing recorded in it.
     *
     * @param  Collection<int, Payment>  $payments
     * @param  Collection<int, Expense>  $expenses
     * @return array<int, array{label: string, rent: float, expenses: float, net: float|null}>
     */
    private function quarters(int $year, Collection $payments, Collection $expenses): array
    {
        // Grouped in PHP so it runs the same on MySQL (production) and SQLite (tests).
        $rent = $payments->groupBy(fn (Payment $p) => $p->paid_on->quarter)->map->sum('amount');
        $spent = $expenses->groupBy(fn (Expense $e) => CarbonImmutable::parse($e->created_at)->quarter)->map->sum('amount');

        return collect([1 => __('Jan–Mar'), 2 => __('Apr–Jun'), 3 => __('Jul–Sep'), 4 => __('Oct–Dec')])
            ->map(function (string $label, int $quarter) use ($year, $rent, $spent): array {
                $in = (float) ($rent[$quarter] ?? 0);
                $out = (float) ($spent[$quarter] ?? 0);
                $started = CarbonImmutable::create($year, $quarter * 3 - 2, 1, 0, 0, 0, self::TIMEZONE)->lessThanOrEqualTo($this->today());

                return [
                    'label' => $label,
                    'rent' => $in,
                    'expenses' => $out,
                    'net' => $started || $in > 0 || $out > 0 ? $in - $out : null,
                ];
            })->values()->all();
    }

    /**
     * Total per category, largest first, with its share of all the given expenses.
     *
     * @param  Collection<int, Expense>  $expenses
     * @return Collection<int, array{name: string, total: float, percent: int}>
     */
    private function byCategory(Collection $expenses): Collection
    {
        $total = (float) $expenses->sum('amount');

        return $expenses->toBase()
            ->groupBy(fn (Expense $e) => $e->category?->name ?? __('Uncategorised'))
            ->map(fn (Collection $group, string $name) => [
                'name' => $name,
                'total' => (float) $group->sum('amount'),
                'percent' => $total > 0 ? (int) round($group->sum('amount') / $total * 100) : 0,
            ])
            ->sortByDesc('total')
            ->values();
    }
}
