<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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
     * The tenancy term presently in force: the contract whose rent is being paid and whose
     * `start_date` the rent-paid-until clock counts from. Null when the house is vacant.
     */
    public function currentContract(): HasOne
    {
        return $this->hasOne(Contract::class)->whereNull('end_date');
    }

    /**
     * The rent actually owed right now: the current contract's rent if occupied, otherwise the
     * house's listed asking rent.
     */
    public function effectiveMonthlyRent(): string
    {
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
     * Recomputes `rent_paid_until` from scratch as the current contract's `start_date` plus every
     * non-deleted payment's `months_covered`, under that contract. This is the single source of
     * truth for the paid-until date, so creating, editing or deleting a payment just calls this
     * instead of needing separate "add months" / "undo" math.
     *
     * The rent cycle runs strictly from the contract's start date, not from when a payment
     * happens to be made: a tenant paying a few days early or late still only ever adds
     * `months_covered` months on top of what was already paid, never resets the clock to their
     * payment date.
     */
    public function recalculatePaidUntil(): void
    {
        $this->refresh();

        $contract = $this->currentContract;

        if ($contract === null) {
            $this->rent_paid_until = null;
            $this->save();

            return;
        }

        $paidUntil = $contract->start_date;

        foreach ($contract->payments()->get() as $payment) {
            $paidUntil = $paidUntil->copy()->addMonths((int) $payment->months_covered);
        }

        $this->rent_paid_until = $paidUntil;
        $this->save();
    }
}
