<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    use HasFactory;

    protected $table = 'tenants';

    protected $fillable = ['name', 'phone', 'phone2', 'sms_to', 'email', 'created_by', 'updated_by'];

    /** Which number(s) SMS go to => label */
    public const SMS_TO = [
        'main' => 'Main number only',
        'second' => 'Second number only',
        'both' => 'Both numbers',
    ];

    /**
     * The house(s) this tenant currently rents. Empty when between houses; a tenant may rent
     * more than one house at once.
     */
    public function houses(): HasMany
    {
        return $this->hasMany(House::class);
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
     * Accepts 0712345678, 712345678, 255712345678 or +255712345678 and returns the
     * canonical 255712345678 form stored in `phone`, or null if it isn't a 9-digit TZ number.
     */
    public static function normalizePhone(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $raw);

        if (str_starts_with($digits, '255') && strlen($digits) === 12) {
            return $digits;
        }

        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            return '255'.substr($digits, 1);
        }

        if (strlen($digits) === 9) {
            return '255'.$digits;
        }

        return null;
    }

    /**
     * The number(s) SMS should go to, in 255... form. If the chosen number is missing or
     * invalid, the other one is used, so a tenant with any valid number still gets messages.
     *
     * @return array<int, string>
     */
    public function smsNumbers(): array
    {
        $main = self::normalizePhone($this->phone);
        $second = self::normalizePhone($this->phone2);

        $numbers = match ($this->sms_to) {
            'second' => [$second ?? $main],
            'both' => [$main, $second],
            default => [$main ?? $second],
        };

        return array_values(array_unique(array_filter($numbers)));
    }
}
