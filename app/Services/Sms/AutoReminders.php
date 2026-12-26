<?php

namespace App\Services\Sms;

use App\Models\House;
use App\Models\Setting;
use App\Models\SmsMessage;
use App\Models\SmsTemplate;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * The automatic SMS, run once a day at the time set on SMS > Reminders (Tanzania time).
 *
 * Every message carries a reference (e.g. "house:123:soon:2027-02-28"), and SmsSender never
 * sends the same reference twice, so running this more than once a day is harmless. The due date
 * is part of it so that the next rent period gets its own reminders.
 */
class AutoReminders
{
    public const TZ = 'Africa/Dar_es_Salaam';

    /** Setting name => default value */
    public const SETTINGS = [
        'sms_auto' => '1',
        'sms_days_before' => '3',
        'sms_days_after' => '1',
        'sms_unpaid_every' => '7',
        'sms_send_time' => '08:00',
    ];

    /** Cache key holding the Tanzania date of the last scheduled run. */
    public const LAST_RUN_KEY = 'sms_reminders_last_run';

    /**
     * For the scheduler (which checks every few minutes): true once today's send time has
     * passed in Tanzania and today's reminders haven't run yet.
     */
    public static function isDue(?CarbonImmutable $now = null): bool
    {
        $now ??= CarbonImmutable::now(self::TZ);
        $time = self::settings()['sms_send_time'];

        return $now->format('H:i') >= $time
            && Cache::get(self::LAST_RUN_KEY) !== $now->toDateString();
    }

    public static function markRun(?CarbonImmutable $now = null): void
    {
        $now ??= CarbonImmutable::now(self::TZ);
        Cache::put(self::LAST_RUN_KEY, $now->toDateString(), now()->addDays(2));
    }

    private array $templates = [];

    private string $group = 'Kikundi';

    /** @var array<int, array{sent: int, test: int, failed: int, skipped: int}> */
    private array $counts = [];

    private bool $dryRun = false;

    /** @var array<int, string> lines describing what would be sent, for --dry-run */
    private array $preview = [];

    public function __construct(private SmsSender $sender) {}

    /** @return array<string, string> */
    public static function settings(): array
    {
        $saved = Setting::whereIn('name', array_keys(self::SETTINGS))->pluck('value', 'name')->all();

        return array_merge(self::SETTINGS, array_filter($saved, fn ($v) => $v !== null && $v !== ''));
    }

    /**
     * @return array{counts: array, preview: array<int, string>, skipped_reason: ?string}
     */
    public function run(?CarbonImmutable $today = null, bool $dryRun = false): array
    {
        $today = ($today ?? CarbonImmutable::now(self::TZ))->startOfDay();
        $settings = self::settings();
        $this->dryRun = $dryRun;

        if ($settings['sms_auto'] !== '1') {
            return ['counts' => [], 'preview' => [], 'skipped_reason' => 'Automatic SMS are switched off'];
        }

        $before = max(0, (int) $settings['sms_days_before']);
        $after = max(1, (int) $settings['sms_days_after']);

        $this->group = Setting::where('name', 'group_name')->value('value') ?: 'Kikundi';
        // for() creates any template added since the database was set up, so a new reminder runs without visiting its page first.
        $this->templates = collect(array_keys(SmsTemplate::DEFAULTS))->mapWithKeys(fn ($key) => [$key => SmsTemplate::for($key)])->all();

        $this->rentDues($today->addDays($before), 'rent_due_soon', 'soon');
        $this->rentDues($today, 'rent_due_today', 'today');
        $this->rentDues($today->subDays($after), 'rent_overdue', 'late');
        $this->rentStillOverdue($today, min(30, max(1, (int) $settings['sms_unpaid_every'])));

        return ['counts' => $this->counts, 'preview' => $this->preview, 'skipped_reason' => null];
    }

    private function rentDues(CarbonImmutable $dueDate, string $key, string $tag): void
    {
        if (! $this->enabled($key)) {
            return;
        }

        $houses = House::with('tenant')
            ->whereNotNull('tenant_id')
            ->whereDate('rent_paid_until', $dueDate->toDateString())
            ->get();

        foreach ($houses as $house) {
            $this->deliver($key, $house->tenant, "house:{$house->id}:{$tag}:{$dueDate->toDateString()}", [
                'house' => $house->name,
                'amount' => formatAmount($house->monthly_rent),
                'due_date' => $house->rent_paid_until->format('d/m/Y'),
            ]);
        }
    }

    /**
     * Every $every days rent stays overdue (with 7: day 8, 15, 22... since day 1 is already
     * covered by "rent_overdue"), counted from the day rent ran out.
     */
    private function rentStillOverdue(CarbonImmutable $today, int $every): void
    {
        if (! $this->enabled('rent_still_overdue')) {
            return;
        }

        $todayStr = $today->toDateString();
        $houses = House::with('tenant')
            ->whereNotNull('tenant_id')
            ->whereNotNull('rent_paid_until')
            ->where('rent_paid_until', '<', $todayStr)
            ->get();

        foreach ($houses as $house) {
            $days = (int) CarbonImmutable::parse($house->rent_paid_until->toDateString(), self::TZ)->diffInDays($today);
            if ($days <= 1 || $days % $every !== 0) {
                continue;
            }

            $this->deliver('rent_still_overdue', $house->tenant, "house:{$house->id}:unpaid:{$todayStr}", [
                'house' => $house->name,
                'amount' => formatAmount($house->monthly_rent),
                'due_date' => $house->rent_paid_until->format('d/m/Y'),
                'days' => $days,
            ]);
        }
    }

    private function deliver(string $key, ?Tenant $tenant, string $reference, array $values): void
    {
        $this->counts[$key] ??= ['sent' => 0, 'test' => 0, 'failed' => 0, 'skipped' => 0];

        $numbers = $tenant ? $tenant->smsNumbers() : [];
        if ($numbers === []) {
            $this->counts[$key]['skipped']++;

            return;
        }

        $values = array_merge(['name' => $tenant->name, 'group' => $this->group], $values);
        $text = $this->templates[$key]->render($values);

        if ($this->dryRun) {
            $main = Tenant::normalizePhone($tenant->phone);
            foreach ($numbers as $number) {
                $ref = $number === $main ? $reference : $reference.'#2';
                $already = SmsMessage::where('reference', $ref)->whereIn('status', [SmsMessage::STATUS_SENT, SmsMessage::STATUS_TEST])->exists();
                $this->preview[] = ($already ? '[already sent] ' : '').$tenant->name.' ('.$number.'): '.$text;
                $this->counts[$key][$already ? 'skipped' : 'test']++;
            }

            return;
        }

        foreach ($this->sender->sendToTenant($tenant, $text, $key, $reference) as $sms) {
            $status = $sms->wasRecentlyCreated ? $sms->status : 'skipped';
            $this->counts[$key][$status === SmsMessage::STATUS_FAILED ? 'failed' : $status]++;
        }
    }

    private function enabled(string $key): bool
    {
        return isset($this->templates[$key]) && $this->templates[$key]->enabled;
    }
}
