<?php

namespace Tests\Feature;

use App\Models\House;
use App\Models\SmsMessage;
use App\Models\Tenant;
use App\Services\Sms\AutoReminders;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutoRemindersRentTest extends TestCase
{
    use RefreshDatabase;

    private function house(string $rentPaidUntil): House
    {
        $tenant = Tenant::factory()->create(['phone' => '255712345678']);

        return House::factory()->create([
            'tenant_id' => $tenant->id,
            'rent_paid_until' => $rentPaidUntil,
        ]);
    }

    public function test_rent_due_soon_fires_the_configured_number_of_days_before(): void
    {
        $today = CarbonImmutable::parse('2026-12-24', AutoReminders::TZ);
        $house = $this->house($today->addDays(3)->toDateString());

        app(AutoReminders::class)->run($today);

        $this->assertDatabaseHas('sms_messages', ['tenant_id' => $house->tenant_id, 'type' => 'rent_due_soon']);
    }

    public function test_rent_due_today_fires_on_the_day(): void
    {
        $today = CarbonImmutable::parse('2026-12-24', AutoReminders::TZ);
        $house = $this->house($today->toDateString());

        app(AutoReminders::class)->run($today);

        $this->assertDatabaseHas('sms_messages', ['tenant_id' => $house->tenant_id, 'type' => 'rent_due_today']);
    }

    public function test_rent_overdue_fires_the_day_after(): void
    {
        $today = CarbonImmutable::parse('2026-12-24', AutoReminders::TZ);
        $house = $this->house($today->subDay()->toDateString());

        app(AutoReminders::class)->run($today);

        $this->assertDatabaseHas('sms_messages', ['tenant_id' => $house->tenant_id, 'type' => 'rent_overdue']);
    }

    public function test_rent_still_overdue_repeats_every_configured_number_of_days(): void
    {
        $today = CarbonImmutable::parse('2026-12-24', AutoReminders::TZ);
        // 7 days overdue, with the default "every 7 days" setting: day 1 is "rent_overdue",
        // and every multiple of 7 after that (7, 14, 21...) repeats.
        $house = $this->house($today->subDays(7)->toDateString());

        app(AutoReminders::class)->run($today);

        $this->assertDatabaseHas('sms_messages', ['tenant_id' => $house->tenant_id, 'type' => 'rent_still_overdue']);
    }

    public function test_a_reminder_is_not_sent_twice_for_the_same_house_on_the_same_run(): void
    {
        $today = CarbonImmutable::parse('2026-12-24', AutoReminders::TZ);
        $house = $this->house($today->toDateString());

        app(AutoReminders::class)->run($today);
        app(AutoReminders::class)->run($today);

        $this->assertSame(1, SmsMessage::where('tenant_id', $house->tenant_id)->where('type', 'rent_due_today')->count());
    }

    public function test_reminders_are_sent_again_for_the_next_due_date(): void
    {
        $today = CarbonImmutable::parse('2026-12-24', AutoReminders::TZ);
        $house = $this->house($today->toDateString());

        foreach ([$today, $today->addMonth()] as $dueDate) {
            $house->update(['rent_paid_until' => $dueDate->toDateString()]);

            app(AutoReminders::class)->run($dueDate->subDays(3));
            app(AutoReminders::class)->run($dueDate);
            app(AutoReminders::class)->run($dueDate->addDay());
        }

        foreach (['rent_due_soon', 'rent_due_today', 'rent_overdue'] as $type) {
            $this->assertSame(2, SmsMessage::where('tenant_id', $house->tenant_id)->where('type', $type)->count(), $type);
        }
    }

    public function test_a_vacant_house_gets_no_reminders(): void
    {
        $today = CarbonImmutable::parse('2026-12-24', AutoReminders::TZ);
        House::factory()->create(['rent_paid_until' => $today->toDateString()]);

        app(AutoReminders::class)->run($today);

        $this->assertDatabaseCount('sms_messages', 0);
    }
}
