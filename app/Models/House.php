<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class House extends Model
{
    use HasFactory;

    protected $table = 'houses';

    protected $fillable = ['name', 'monthly_rent', 'tenant_id', 'rent_paid_until', 'notes', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return [
            'monthly_rent' => 'decimal:2',
            'rent_paid_until' => 'date',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('paid_on')->orderBy('id');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class)->orderByDesc('start_date');
    }

    /**
     * The tenancy term presently in force: the house's most recent contract, whichever payment
     * period it covers. Each contract now covers one payment period rather than staying open
     * forever, so this is the latest one by start date, not "whichever has no end_date yet".
     */
    public function currentContract(): HasOne
    {
        return $this->hasOne(Contract::class)->latestOfMany(['start_date', 'id']);
    }

    /**
     * The rent actually owed right now: the current contract's rent if occupied, otherwise the
     * house's listed asking rent. Vacant houses fall back to the listed rent even though their
     * last contract is still their `currentContract`, kept around as a record of the last tenancy.
     */
    public function effectiveMonthlyRent(): string
    {
        if ($this->tenant_id === null) {
            return $this->monthly_rent;
        }

        return $this->currentContract?->monthly_rent ?? $this->monthly_rent;
    }

    public function isVacant(): bool
    {
        return $this->tenant_id === null;
    }

    /**
     * Days left before (negative = days overdue since) rent runs out, or null if there's
     * nothing to count from yet (vacant, or no payment recorded since move-in).
     */
    public function daysUntilDue(): ?int
    {
        if ($this->rent_paid_until === null) {
            return null;
        }

        return now()->startOfDay()->diffInDays($this->rent_paid_until, false);
    }

    /**
     * Whole months of rent owed right now: 0 while current (or vacant), otherwise every month
     * since `rent_paid_until` - including the one just started, since rent is due in advance -
     * through today. This is what's actually owed, whether no payment has ever been made under
     * the current contract (`rent_paid_until` still sitting at its `start_date`) or payments
     * were made but have since run out.
     */
    public function monthsOverdue(): int
    {
        $today = now()->startOfDay();

        if ($this->rent_paid_until === null || ! $this->rent_paid_until->lessThan($today)) {
            return 0;
        }

        return (int) $this->rent_paid_until->diffInMonths($today) + 1;
    }

    /** Rent owed right now, in money: monthsOverdue() at the effective monthly rent. */
    public function amountOwed(): float
    {
        return (float) $this->effectiveMonthlyRent() * $this->monthsOverdue();
    }

    /**
     * Rebuilds the house's current contract chain from scratch: every payment since the chain's
     * root (the contract last opened by hand, via assignTenant or renewContract) gets its own
     * contract, each covering exactly the months it paid for and chained end-to-end from the
     * last. `rent_paid_until` becomes the last one's `end_date`. This is the single source of
     * truth for both, so creating, editing or deleting a payment just calls this instead of
     * patching the chain and the paid-until date by hand.
     *
     * The rent cycle runs strictly from where the chain already is, not from when a payment
     * happens to be made: a tenant paying a few days early or late still only ever adds
     * `months_covered` months on top of what the chain already covers.
     *
     * Vacant houses are left alone (`rent_paid_until` just goes back to null): their last
     * contract is kept as a record, but there is no one paying to rebuild a chain for.
     */
    public function recalculatePaidUntil(): void
    {
        $this->refresh();

        if ($this->tenant_id === null) {
            $this->rent_paid_until = null;
            $this->save();

            return;
        }

        $latest = $this->currentContract;

        if ($latest === null) {
            $this->rent_paid_until = null;
            $this->save();

            return;
        }

        DB::transaction(function () use ($latest) {
            $chain = $this->chainFrom($latest);
            $root = $chain[0];

            Contract::whereIn('id', collect($chain)->skip(1)->pluck('id'))->delete();
            $root->update(['end_date' => null]);

            $payments = Payment::query()
                ->where('house_id', $this->id)
                ->where('tenant_id', $this->tenant_id)
                ->whereDate('paid_on', '>=', $root->start_date->toDateString())
                ->orderBy('paid_on')->orderBy('id')
                ->get();

            $contract = $root;

            foreach ($payments as $payment) {
                if ($contract->end_date !== null) {
                    $contract = Contract::create([
                        'house_id' => $this->id,
                        'tenant_id' => $this->tenant_id,
                        'start_date' => $contract->end_date,
                        'monthly_rent' => $contract->monthly_rent,
                        'created_by' => $contract->created_by,
                        'updated_by' => $contract->updated_by,
                    ]);
                }

                $contract->update(['end_date' => $contract->start_date->copy()->addMonths((int) $payment->months_covered)]);

                if ((int) $payment->contract_id !== $contract->id) {
                    $payment->update(['contract_id' => $contract->id]);
                }
            }

            // No payments at all: nothing extends the chain, so rent is paid up to the root's
            // own start date, same as a contract that has just opened.
            $this->rent_paid_until = $contract->end_date ?? $root->start_date;
            $this->save();
        });
    }

    /**
     * Walks a contract chain backward from its latest link to its root: the contract last opened
     * by hand, found by following "ends exactly where the next one starts, at the same rent"
     * links until there is no earlier one left.
     *
     * @return array<int, Contract> root first, latest last
     */
    private function chainFrom(Contract $latest): array
    {
        $chain = [$latest];
        $current = $latest;

        while (true) {
            $previous = Contract::query()
                ->where('house_id', $current->house_id)
                ->where('tenant_id', $current->tenant_id)
                ->where('monthly_rent', $current->monthly_rent)
                ->whereDate('end_date', $current->start_date->toDateString())
                ->first();

            if ($previous === null) {
                return array_reverse($chain);
            }

            $chain[] = $previous;
            $current = $previous;
        }
    }
}
