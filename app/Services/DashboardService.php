<?php

namespace App\Services;

use App\Models\House;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Read-only lists for the admin dashboard. Nothing here writes anything.
 */
class DashboardService
{
    private const TIMEZONE = 'Africa/Dar_es_Salaam';

    private function today(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE)->startOfDay();
    }

    /**
     * Years that have at least one payment, plus the current year.
     *
     * @return array<int, int>
     */
    public function availableYears(): array
    {
        // No raw YEAR()/strftime() here: it needs to run the same on MySQL (production) and
        // SQLite (tests), so the year is pulled out in PHP from a deduped list of dates.
        $paymentYears = Payment::query()->select('paid_on')->distinct()->pluck('paid_on')
            ->map(fn ($d) => CarbonImmutable::parse($d)->year);

        return $paymentYears
            ->push($this->today()->year)
            ->map(fn ($y) => (int) $y)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Every house overdue on rent, largest debt first.
     *
     * @return Collection<int, House>
     */
    public function overdueHouses(): Collection
    {
        return House::query()
            ->whereNotNull('tenant_id')
            ->where('rent_paid_until', '<', $this->today()->toDateString())
            ->with(['tenant', 'currentContract'])
            ->get()
            ->sortByDesc(fn (House $house) => $house->amountOwed())
            ->values();
    }

    /**
     * Occupied, paid-up houses whose rent runs out soonest.
     *
     * @return Collection<int, House>
     */
    public function rentDueNext(int $limit = 5): Collection
    {
        return House::query()
            ->whereNotNull('tenant_id')
            ->where('rent_paid_until', '>=', $this->today()->toDateString())
            ->with('tenant')
            ->orderBy('rent_paid_until')
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }
}
