<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\ContractTemplate;
use App\Models\House;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ContractTemplateTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'View Settings', 'guard_name' => 'web']));

        return $user;
    }

    /** @return array<string, mixed> */
    private function form(array $changes = []): array
    {
        return [
            'title' => 'MKATABA MPYA',
            'body' => '<p>Mpangaji ni {tenant_name}.</p>',
            'cleaning_per_month' => 6000,
            'water_per_month' => 12000,
            ...$changes,
        ];
    }

    public function test_an_admin_can_change_the_wording_and_contracts_use_it(): void
    {
        $this->actingAs($this->admin())
            ->put(route('contract-templates.update', 'house'), $this->form())
            ->assertRedirect()->assertSessionHasNoErrors();

        $template = ContractTemplate::for('house');
        $contract = Contract::factory()
            ->for(House::factory()->create(['name' => 'House 1']))
            ->for(Tenant::factory()->create(['name' => 'Asha <b>Juma</b>']))
            ->create();

        $this->assertSame('MKATABA MPYA', $template->title);
        $this->assertSame(12000, $template->water_per_month);
        $this->assertSame('<p>Mpangaji ni Asha &lt;b&gt;Juma&lt;/b&gt;.</p>', $template->render($contract, null));
        $this->assertStringNotContainsString('MKATABA MPYA', ContractTemplate::for('frame')->title);
    }

    public function test_unsafe_html_is_removed_and_formatting_is_kept(): void
    {
        $body = '<p style="text-align: center; background: url(http://x.test)" onclick="x()">Kodi <strong>é</strong></p>'
            .'<script type="text/php">echo 1;</script><img src="file:///etc/passwd"><a href="http://x.test">kiungo</a>'
            .'<ol type="a"><li>Moja</li></ol>';

        $this->assertSame(
            '<p style="text-align: center">Kodi <strong>é</strong></p>kiungo<ol type="a"><li>Moja</li></ol>',
            ContractTemplate::cleanBody($body)
        );
    }

    public function test_a_misspelt_or_broken_placeholder_is_rejected(): void
    {
        foreach (['<p>{tenant_nam}</p>', '<p>{tenant<strong>_name}</strong></p>'] as $body) {
            $this->actingAs($this->admin())
                ->put(route('contract-templates.update', 'frame'), $this->form(['body' => $body]))
                ->assertSessionHasErrors('body');
        }
    }

    public function test_resetting_puts_back_the_original_wording_and_charges(): void
    {
        $this->actingAs($this->admin());
        $this->put(route('contract-templates.update', 'house'), $this->form());
        $this->put(route('contract-templates.update', 'house'), ['reset' => 1])->assertSessionHasNoErrors();

        $template = ContractTemplate::for('house');

        $this->assertSame('MKATABA WA UPANGISHAJI NYUMBA', $template->title);
        $this->assertStringContainsString('MAKUBALIANO HAYA YANASHUHUDIA YAFUATAYO', $template->body);
        $this->assertSame(5000, $template->cleaning_per_month);
    }

    public function test_the_original_wordings_pass_their_own_checks(): void
    {
        foreach (array_keys(ContractTemplate::DEFAULTS) as $key) {
            $body = ContractTemplate::original($key)['body'];

            $this->assertSame([], ContractTemplate::unknownPlaceholders(ContractTemplate::cleanBody($body)));
            $this->assertSame(strip_tags($body), html_entity_decode(strip_tags(ContractTemplate::cleanBody($body))));
        }
    }

    public function test_a_preview_is_a_pdf_and_saves_nothing(): void
    {
        $this->actingAs($this->admin())
            ->put(route('contract-templates.preview', 'frame'), $this->form())
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $this->assertNotSame('MKATABA MPYA', ContractTemplate::for('frame')->title);
    }

    public function test_staff_without_the_settings_permission_cannot_open_or_change_templates(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('contract-templates.index'))->assertForbidden();
        $this->put(route('contract-templates.update', 'frame'), $this->form())->assertForbidden();
    }

    public function test_the_landlord_block_is_signed_and_dated_with_the_contract_start(): void
    {
        foreach (['frame', 'house'] as $key) {
            $contract = Contract::factory()->create(['start_date' => '2026-12-01']);
            $html = ContractTemplate::for($key)->render($contract, null);
            [, $landlord, $tenant] = explode('Jina:', $html);

            $this->assertStringContainsString('Tarehe:</td><td>1 Desemba 2026</td>', $landlord);
            $this->assertStringContainsString('landlord-signature.png', $landlord);
            $this->assertStringNotContainsString('landlord-signature.png', $tenant);
            $this->assertMatchesRegularExpression('/Tarehe:<\/td><td>_+</', $tenant);
        }
    }

    public function test_templates_saved_before_the_signature_existed_are_signed_by_the_migration(): void
    {
        $line = str_repeat('_', 38);
        $block = fn (string $name): string => '<table><tbody><tr><td>Jina:</td><td><strong><u>'.$name.'</u></strong></td></tr>'
            ."\n<tr><td>Tarehe:</td><td>{$line}</td></tr>\n<tr><td>Sahihi:</td><td>{$line}</td></tr></tbody></table>";
        $template = ContractTemplate::for('frame');
        $template->update(['body' => '<p>Maneno yangu, Beatus K. Kibiti</p>'.$block('Beatus K. Kibiti').$block('{tenant_name}')]);

        (require database_path('migrations/2026_12_25_180000_sign_landlord_block_in_contract_templates.php'))->up();

        $body = $template->fresh()->body;
        [, $landlord, $tenant] = explode('Jina:', $body);

        $this->assertStringContainsString('Maneno yangu', $body);
        $this->assertStringContainsString('<td>{start_date}</td>', $landlord);
        $this->assertStringContainsString('<td>{landlord_signature}</td>', $landlord);
        $this->assertSame(2, substr_count($tenant, $line));
    }

    public function test_the_contract_number_line_is_part_of_the_editable_body(): void
    {
        $contract = Contract::factory()
            ->for(House::factory()->create(['name' => 'House 1']))
            ->create();

        $html = ContractTemplate::for('house')->render($contract, null);

        $this->assertStringContainsString('class="contract-number"', $html);
        $this->assertStringContainsString('Na. '.$contract->contractNumber().' | House 1', $html);
    }

    public function test_templates_saved_before_the_contract_number_line_existed_get_it_from_the_migration(): void
    {
        $template = ContractTemplate::for('house');
        $template->update(['body' => '<p>Maneno yangu, {tenant_name}</p>']);

        (require database_path('migrations/2026_12_26_074405_add_contract_number_line_to_contract_templates.php'))->up();

        $body = $template->fresh()->body;

        $this->assertStringContainsString('class="contract-number"', $body);
        $this->assertStringContainsString('Na. {contract_number} | {house_name}', $body);
        $this->assertStringContainsString('Maneno yangu', $body);
    }

    public function test_the_migration_does_not_duplicate_an_already_present_contract_number_line(): void
    {
        $template = ContractTemplate::for('house');
        $bodyBefore = $template->body;

        (require database_path('migrations/2026_12_26_074405_add_contract_number_line_to_contract_templates.php'))->up();

        $this->assertSame($bodyBefore, $template->fresh()->body);
    }
}
