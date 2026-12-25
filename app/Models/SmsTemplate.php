<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Wording of one automatic SMS, edited on the SMS > Message templates page.
 * Placeholders such as {name} are filled in when the message is sent.
 */
class SmsTemplate extends Model
{
    /**
     * key => [name, when it is sent, placeholders it may use, default text]
     */
    public const DEFAULTS = [
        'rent_due_soon' => [
            'Rent due soon',
            'A few days before rent runs out',
            ['name', 'house', 'amount', 'due_date'],
            'Habari {name}, kodi ya {house} (TZS {amount}/mwezi) imelipwa hadi {due_date}. Tafadhali lipa kabla ya tarehe hiyo ili kuendelea kutumia nyumba.',
        ],
        'rent_due_today' => [
            'Rent due today',
            'On the day rent runs out, if not yet renewed',
            ['name', 'house', 'amount', 'due_date'],
            'Habari {name}, leo ni siku ya mwisho ambayo kodi ya {house} imelipiwa. Tafadhali lipa TZS {amount}/mwezi ili kuendelea.',
        ],
        'rent_overdue' => [
            'Rent overdue',
            'The day after rent runs out, if still not paid',
            ['name', 'house', 'amount', 'due_date'],
            'Habari {name}, kodi ya {house} ilimalizika tarehe {due_date}. Tafadhali lipa haraka iwezekanavyo ili kuepuka kupoteza nyumba.',
        ],
        'rent_still_overdue' => [
            'Rent still overdue',
            'Again and again while rent stays unpaid. How often is set under "When they go out" (7 = once a week)',
            ['name', 'house', 'amount', 'due_date', 'days'],
            'Habari {name}, kodi ya {house} bado haijalipwa (siku {days} zimepita, ililipiwa hadi {due_date}). Tafadhali lipa TZS {amount}/mwezi haraka.',
        ],
        'rent_receipt' => [
            'Rent receipt',
            'Straight away, after a payment is recorded',
            ['name', 'house', 'amount', 'months', 'paid_until'],
            'Habari {name}, tumepokea malipo yako ya TZS {amount} kwa {house} (miezi {months}). Kodi sasa imelipwa hadi {paid_until}. Asante.',
        ],
    ];

    /** Section on the Reminders page => its templates, in order */
    public const GROUPS = [
        'Rent' => ['rent_due_soon', 'rent_due_today', 'rent_overdue', 'rent_still_overdue', 'rent_receipt'],
    ];

    /** Placeholder => [what it is, sample value for the preview, short label for its button] */
    public const PLACEHOLDERS = [
        'name' => ['Tenant name', 'Eudora', 'Name'],
        'group' => ['Group name', 'Family Friends', 'Group'],
        'house' => ['House name', 'House 3', 'House'],
        'amount' => ['Monthly rent / amount paid', '150,000', 'Amount'],
        'due_date' => ['Date rent runs out', '10/12/2026', 'Due date'],
        'days' => ['Days overdue', '14', 'Days late'],
        'months' => ['Months this payment covers', '3', 'Months'],
        'paid_until' => ['New date rent is paid up to', '10/03/2027', 'Paid until'],
    ];

    protected $table = 'sms_templates';

    protected $fillable = ['key', 'body', 'enabled', 'updated_by'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }

    public function name(): string
    {
        return __(self::DEFAULTS[$this->key][0] ?? $this->key);
    }

    public function when(): string
    {
        return __(self::DEFAULTS[$this->key][1] ?? '');
    }

    /**
     * When it goes out, with the days now set on the Reminders page.
     *
     * @param  array<string, string>  $settings  see AutoReminders::settings()
     */
    public function schedule(array $settings): string
    {
        $days = fn (string $text, string $setting) => trans_choice($text, (int) $settings[$setting], ['count' => (int) $settings[$setting]]);

        return match ($this->key) {
            'rent_due_soon' => $days(':count day before rent runs out|:count days before rent runs out', 'sms_days_before'),
            'rent_due_today' => __('On the day rent runs out, if not paid'),
            'rent_overdue' => $days(':count day after rent runs out|:count days after rent runs out', 'sms_days_after'),
            'rent_still_overdue' => $days('Every day while it stays unpaid|Every :count days while it stays unpaid', 'sms_unpaid_every'),
            'rent_receipt' => __('Straight away, when a payment is recorded'),
            default => $this->when(),
        };
    }

    /** @return array<int, string> */
    public function placeholders(): array
    {
        return self::DEFAULTS[$this->key][2] ?? [];
    }

    public function defaultBody(): string
    {
        return self::DEFAULTS[$this->key][3] ?? '';
    }

    /**
     * The text with its placeholders filled in. Unknown placeholders are left as they are.
     *
     * @param  array<string, string|int|float>  $values
     */
    public function render(array $values): string
    {
        $pairs = [];
        foreach ($values as $key => $value) {
            $pairs['{'.$key.'}'] = (string) $value;
        }

        return trim(preg_replace('/[ \t]+/', ' ', strtr($this->body, $pairs)));
    }

    /**
     * The template for a key, created with the default wording if it is missing.
     */
    public static function for(string $key): ?self
    {
        if (! isset(self::DEFAULTS[$key])) {
            return null;
        }

        return static::firstOrCreate(['key' => $key], ['body' => self::DEFAULTS[$key][3], 'enabled' => true]);
    }
}
