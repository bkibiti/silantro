<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Contract extends Model
{
    use HasFactory;

    protected $fillable = [
        'house_id', 'tenant_id', 'start_date', 'monthly_rent', 'end_date', 'notes', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'monthly_rent' => 'decimal:2',
        ];
    }

    public function house(): BelongsTo
    {
        return $this->belongsTo(House::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('paid_on')->orderBy('id');
    }

    /** Whether this contract's own period covers today (or has no end yet). */
    public function isCurrent(): bool
    {
        return $this->end_date === null || $this->end_date->greaterThanOrEqualTo(now()->startOfDay());
    }

    /** Human-facing identifier for this contract, derived from its id, e.g. "CT-00012". */
    public function contractNumber(): string
    {
        return 'CT-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Which contract template (see ContractTemplate) this contract is printed with, picked by how
     * the house's name starts. Null for any other name: it gets the general agreement.
     */
    public function templateKey(): ?string
    {
        $houseName = Str::lower(trim((string) $this->house?->name));

        return collect(array_keys(ContractTemplate::DEFAULTS))
            ->first(fn (string $key) => str_starts_with($houseName, $key));
    }
}
