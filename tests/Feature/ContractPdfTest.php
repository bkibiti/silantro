<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\House;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ContractPdfTest extends TestCase
{
    use RefreshDatabase;

    private function staff(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'View Houses', 'guard_name' => 'web']));

        return $user;
    }

    public function test_contract_number_is_derived_from_its_id(): void
    {
        $contract = Contract::factory()->create();

        $this->assertSame('CT-'.str_pad((string) $contract->id, 5, '0', STR_PAD_LEFT), $contract->contractNumber());
    }

    public function test_contracts_index_lists_each_contract_with_its_number(): void
    {
        $tenant = Tenant::factory()->create(['name' => 'Jane Doe']);
        $house = House::factory()->create(['tenant_id' => $tenant->id]);
        $contract = Contract::factory()->create(['house_id' => $house->id, 'tenant_id' => $tenant->id]);

        $this->actingAs($this->staff())->get(route('contracts.index'))
            ->assertOk()
            ->assertSee($contract->contractNumber())
            ->assertSee('Jane Doe');
    }

    public function test_the_pdf_shows_the_period_actually_paid_not_the_move_in_date(): void
    {
        $tenant = Tenant::factory()->create();
        $house = House::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Godown']);
        Contract::factory()->create([
            'house_id' => $house->id, 'tenant_id' => $tenant->id, 'start_date' => '2025-01-01',
        ]);

        $payer = User::factory()->create();
        $payer->givePermissionTo(Permission::firstOrCreate(['name' => 'Record Payments', 'guard_name' => 'web']));
        $this->actingAs($payer)->post(route('payments.store'), [
            'house_id' => $house->id, 'amount' => 300000, 'months_covered' => 3, 'paid_on' => '2025-01-01',
        ]);
        $this->actingAs($payer)->post(route('payments.store'), [
            'house_id' => $house->id, 'amount' => 200000, 'months_covered' => 2, 'paid_on' => '2025-04-01',
        ]);

        $latestContract = $house->fresh()->currentContract;

        $html = '';
        View::composer('contracts.pdf', function ($view) use (&$html) {
            $html = view()->file($view->getPath(), $view->getData())->render();
        });

        $this->actingAs($this->staff())->get(route('contracts.pdf', $latestContract))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');

        // The current period runs 1 Apr - 1 Jun 2025, not from the original 1 Jan 2025 move-in.
        $this->assertStringContainsString('1 Apr 2025', $html);
        $this->assertStringContainsString('1 Jun 2025', $html);
        $this->assertStringNotContainsString('1 Jan 2025', $html);
    }

    public function test_the_index_hides_ended_contracts_unless_filtered_for(): void
    {
        $current = Contract::factory()->create();
        $ended = Contract::factory()->create(['end_date' => now()->subDay()]);

        $this->actingAs($this->staff())->get(route('contracts.index'))
            ->assertOk()
            ->assertSee($current->contractNumber())
            ->assertDontSee($ended->contractNumber());

        $this->actingAs($this->staff())->get(route('contracts.index', ['status' => 'ended']))
            ->assertOk()
            ->assertSee($ended->contractNumber())
            ->assertDontSee($current->contractNumber());

        $this->actingAs($this->staff())->get(route('contracts.index', ['status' => 'all']))
            ->assertOk()
            ->assertSee($current->contractNumber())
            ->assertSee($ended->contractNumber());
    }

    public function test_the_index_lists_the_latest_contract_first(): void
    {
        $older = Contract::factory()->create(['start_date' => now()->subYear()]);
        $newer = Contract::factory()->create(['start_date' => now()]);

        $response = $this->actingAs($this->staff())->get(route('contracts.index'))->assertOk();

        $content = $response->getContent();
        $this->assertTrue(strpos($content, $newer->contractNumber()) < strpos($content, $older->contractNumber()));
    }

    public function test_a_contract_pdf_can_be_downloaded(): void
    {
        $contract = Contract::factory()->create();

        $response = $this->actingAs($this->staff())->get(route('contracts.pdf', $contract));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
    }

    public function test_guests_cannot_view_contracts(): void
    {
        $contract = Contract::factory()->create();

        $this->get(route('contracts.index'))->assertRedirect(route('login'));
        $this->get(route('contracts.pdf', $contract))->assertRedirect(route('login'));
    }

    public function test_the_template_is_picked_by_how_the_house_name_starts(): void
    {
        $keyFor = fn (string $houseName): ?string => Contract::factory()
            ->for(House::factory()->create(['name' => $houseName]))
            ->create()
            ->templateKey();

        $this->assertSame('frame', $keyFor('Frame 1'));
        $this->assertSame('frame', $keyFor('FRAME B'));
        $this->assertSame('house', $keyFor('House 1'));
        $this->assertNull($keyFor('Godown'));
    }

    public function test_a_frame_contract_shows_what_was_paid_first_under_it(): void
    {
        $contract = $this->contractFor('Frame 1', 100000);
        $this->pay($contract, 600000, 6, '2026-01-01');
        $this->pay($contract, 300000, 3, '2026-07-01');

        $text = $this->renderedText($contract);

        $this->assertStringContainsString('MKATABA WA UPANGISHAJI WA FRAME YA BIASHARA', $text);
        $this->assertStringContainsString('Shilingi 100,000 tu kwa mwezi kwa mkataba wa miezi 6.', $text);
        $this->assertStringContainsString('amelipa kiasi cha 600,000 tu', $text);
        $this->assertStringContainsString('kuanzia tarehe 1 Januari 2026 mpaka 1 Julai 2026.', $text);
    }

    public function test_a_house_contract_splits_the_total_into_cleaning_water_and_rent(): void
    {
        $contract = $this->contractFor('House 1', 200000);
        $this->pay($contract, 1200000, 6, '2026-01-01');

        $text = $this->renderedText($contract);

        $this->assertStringContainsString('MKATABA WA UPANGISHAJI NYUMBA', $text);
        $this->assertStringContainsString('amelipa kiasi cha 1,290,000 tu', $text);
        $this->assertStringContainsString('Usafi 5,000 kwa Mwezi, kwa miezi 6. Jumla 30,000', $text);
        $this->assertStringContainsString('Maji 10,000 kwa mwezi, kwa miezi 6. Jumla 60,000', $text);
        $this->assertStringContainsString('Kodi ya nyumba kwa miezi 6. Jumla 1,200,000', $text);
    }

    public function test_a_contract_with_no_payment_leaves_blanks(): void
    {
        foreach (['Frame 1', 'House 1'] as $houseName) {
            $text = $this->renderedText($this->contractFor($houseName, 100000));

            $this->assertMatchesRegularExpression('/amelipa kiasi cha _+ tu/', $text);
            $this->assertMatchesRegularExpression('/mpaka _+\./', $text);
        }
    }

    private function contractFor(string $houseName, int $monthlyRent): Contract
    {
        return Contract::factory()
            ->for(House::factory()->create(['name' => $houseName]))
            ->create(['start_date' => '2026-01-01', 'monthly_rent' => $monthlyRent]);
    }

    private function pay(Contract $contract, int $amount, int $months, string $paidOn): void
    {
        Payment::create([
            'tenant_id' => $contract->tenant_id,
            'house_id' => $contract->house_id,
            'contract_id' => $contract->id,
            'amount' => $amount,
            'months_covered' => $months,
            'paid_on' => $paidOn,
        ]);
    }

    /** Requests the PDF and returns the plain text of the view it was made from. */
    private function renderedText(Contract $contract): string
    {
        $html = '';
        View::composer('contracts.pdf_template', function ($view) use (&$html) {
            $html = view()->file($view->getPath(), $view->getData())->render();
        });

        $this->actingAs($this->staff())->get(route('contracts.pdf', $contract))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        return preg_replace('/\s+/', ' ', strip_tags($html));
    }
}
