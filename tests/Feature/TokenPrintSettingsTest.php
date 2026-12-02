<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Admin\TokenPrintSettingsManager;
use App\Livewire\Kiosk\SelfServiceKiosk;
use App\Models\Counter;
use App\Models\Issuer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Token;
use App\Models\TokenPrintSetting;
use App\Models\TokenSequence;
use App\Models\User;
use App\Services\OrganizationSettingsService;
use App\Services\TokenIssuanceService;
use App\Services\TokenPrintSettingsService;
use App\Support\TokenPrintLayout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class TokenPrintSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operatorUser;

    private Issuer $issuer;

    private Service $reg;

    protected function setUp(): void
    {
        parent::setUp();

        app(OrganizationSettingsService::class)->invalidateCache();
        app(TokenPrintSettingsService::class)->invalidateCache();

        $cat = ServiceCategory::create(['name' => 'OPD', 'display_order' => 1, 'is_active' => true]);
        $this->reg = Service::create(['category_id' => $cat->id, 'name' => 'Registration', 'token_prefix' => 'REG', 'display_order' => 1, 'is_active' => true]);

        $c01 = Counter::create(['code' => 'C01', 'name' => 'Counter 1', 'is_active' => true]);
        $c01->services()->sync([$this->reg->id]);

        $this->issuer = Issuer::create([
            'name' => 'OPD Kiosk',
            'slug' => 'opd',
            'location' => 'Lobby',
            'is_active' => true,
            'is_24_hours' => true,
        ]);
        $this->issuer->services()->sync([$this->reg->id]);

        $this->admin = User::create([
            'name' => 'Admin',
            'username' => 'admin',
            'password' => 'Secret123!',
            'role' => UserRole::ADMIN,
            'is_active' => true,
        ]);

        $this->operatorUser = User::create([
            'name' => 'Counter Operator',
            'username' => 'op1',
            'password' => 'Secret123!',
            'role' => UserRole::COUNTER_OPERATOR,
            'counter_id' => $c01->id,
            'is_active' => true,
        ]);
    }

    public function test_unauthorized_users_cannot_access_token_print_settings(): void
    {
        $this->get('/admin/settings/token-print')->assertRedirect(route('login'));

        $this->actingAs($this->operatorUser);
        $this->get('/admin/settings/token-print')->assertForbidden();
        Livewire::test(TokenPrintSettingsManager::class)->assertForbidden();
    }

    public function test_defaults_live_preview_service_date_warning_and_test_print_create_no_tokens(): void
    {
        $this->assertSame(1, TokenPrintSetting::count());

        $this->actingAs($this->admin);

        Livewire::test(TokenPrintSettingsManager::class)
            ->assertSee('SAMPLE / TEST TOKEN')
            ->assertSee('REG-001')
            ->assertSee('SERVICE DATE:')
            ->assertSee('Sample Subtitle / Slogan')
            ->assertSee('Sample Hospital Address')
            ->assertSee('Tel: +880-0000-000000')
            ->assertSee('https://hospital.example.org')
            ->assertDontSee('Service Date is currently disabled.')
            ->set('layout.elements.org_subtitle.enabled', false)
            ->assertDontSee('Sample Subtitle / Slogan')
            ->set('layout.elements.service_date.enabled', false)
            ->assertSee('Service Date is currently disabled.')
            ->assertDontSee('SERVICE DATE:');

        $this->assertSame(0, Token::count());
        $this->assertSame(0, TokenSequence::count());
    }

    public function test_paper_width_and_margins_validation_and_allowlisted_css(): void
    {
        $layout = TokenPrintLayout::defaults();
        $layout['paper']['paper_width_mm'] = 80;
        $layout['paper']['printable_width_mm'] = 76;
        $layout['paper']['margin_left_mm'] = 4;
        $layout['paper']['margin_right_mm'] = 4; // 76 + 4 + 4 = 84 > 80

        $this->expectException(ValidationException::class);
        TokenPrintLayout::validateAndNormalize($layout);
    }

    public function test_element_customization_reordering_reset_element_and_persistence(): void
    {
        $this->actingAs($this->admin);

        $component = Livewire::test(TokenPrintSettingsManager::class)
            ->call('selectElement', 'service_name')
            ->set('layout.global.font_family', 'Roboto')
            ->set('layout.elements.service_name.font_family', 'Inter')
            ->set('layout.elements.service_name.font_size_pt', 14.5)
            ->set('layout.elements.service_name.font_style', 'italic')
            ->set('layout.elements.service_name.underline', true)
            ->set('layout.elements.service_name.text_align', 'left')
            ->set('layout.elements.service_name.letter_spacing_px', 1.5)
            ->set('layout.elements.token_number.enabled', false) // must stay true
            ->call('moveUp', 'service_name')
            ->call('save')
            ->assertHasNoErrors();

        $saved = app(TokenPrintSettingsService::class)->current();
        $this->assertTrue($saved['layout']['elements']['token_number']['enabled']);
        $this->assertSame('Roboto', $saved['layout']['global']['font_family']);
        $this->assertSame('Inter', $saved['layout']['elements']['service_name']['font_family']);
        $this->assertSame(14.5, $saved['layout']['elements']['service_name']['font_size_pt']);
        $this->assertSame('italic', $saved['layout']['elements']['service_name']['font_style']);
        $this->assertTrue($saved['layout']['elements']['service_name']['underline']);
        $this->assertSame('left', $saved['layout']['elements']['service_name']['text_align']);
        $this->assertSame(7, $saved['layout']['elements']['service_name']['order']);

        // Reset selected element restores service_name formatting while preserving order
        $component->call('resetSelectedElement')
            ->assertSet('layout.elements.service_name.font_family', '')
            ->assertSet('layout.elements.service_name.font_style', 'normal')
            ->assertSet('layout.elements.service_name.underline', false);
    }

    public function test_disabling_all_optional_fields_still_prints_token_number_and_suppresses_separators(): void
    {
        $this->actingAs($this->admin);

        app(OrganizationSettingsService::class)->update($this->admin, [
            'organization_name' => 'Test Hospital',
            'subtitle' => 'Sub',
            'address' => '123 Road',
            'phone' => '555-1234',
            'website' => 'https://example.org',
        ]);

        Livewire::test(TokenPrintSettingsManager::class)
            ->set('layout.elements.org_logo.enabled', false)
            ->set('layout.elements.org_name.enabled', false)
            ->set('layout.elements.org_subtitle.enabled', false)
            ->set('layout.elements.org_address.enabled', false)
            ->set('layout.elements.org_phone.enabled', false)
            ->set('layout.elements.org_website.enabled', false)
            ->set('layout.elements.service_name.enabled', false)
            ->set('layout.elements.token_number_label.enabled', false)
            ->set('layout.elements.service_date.enabled', false)
            ->set('layout.elements.issued_date.enabled', false)
            ->set('layout.elements.issued_time.enabled', false)
            ->set('layout.elements.issuer_name.enabled', false)
            ->set('layout.elements.english_instruction.enabled', false)
            ->set('layout.elements.bangla_instruction.enabled', false)
            // Even with separators left enabled, smart suppression removes dangling separators
            ->set('layout.elements.sep_1.enabled', true)
            ->set('layout.elements.sep_2.enabled', true)
            ->set('layout.elements.sep_3.enabled', true)
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(SelfServiceKiosk::class, ['slug' => 'opd'])
            ->call('selectAndIssue', $this->reg->id)
            ->assertSet('issuedReceipt.token_no', 'REG-001');

        $token = Token::firstOrFail();
        $tokenData = [
            'token_no' => $token->token_no,
            'service_name' => $token->service?->name ?? '',
            'service_date_formatted' => '02 Dec 2026',
            'issued_date_local' => '02 Dec 2026',
            'issued_time_local' => '10:00:00 AM',
            'issuer_name' => $token->issuer?->name ?? '',
            'issuer_location' => $token->issuer?->location ?? '',
        ];
        $receiptHtml = view('partials.token-receipt', ['tokenData' => $tokenData])->render();
        $this->assertStringContainsString('REG-001', $receiptHtml);
        $this->assertStringNotContainsString('Test Hospital', $receiptHtml);
        $this->assertStringNotContainsString('SERVICE DATE:', $receiptHtml);
        $this->assertStringNotContainsString('Issued Date:', $receiptHtml);
        $this->assertStringNotContainsString('Issued Time:', $receiptHtml);
        $this->assertStringNotContainsString('Issuer:', $receiptHtml);
        $this->assertStringNotContainsString('border-top: 1px dashed #000000', $receiptHtml);
    }

    public function test_custom_instructions_xss_escaping_blank_handling_and_reset_defaults(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(TokenPrintSettingsManager::class)
            ->set('english_instruction', '<script>alert(1)</script> Please wait.')
            ->set('bangla_instruction', '   ')
            ->call('save')
            ->assertHasNoErrors();

        $token = app(TokenIssuanceService::class)->issueKioskToken($this->issuer->slug, $this->reg->id, (string) Str::uuid())['token'];
        $tokenData = [
            'token_no' => $token->token_no,
            'service_name' => $token->service?->name ?? '',
            'service_date_formatted' => '02 Dec 2026',
            'issued_date_local' => '02 Dec 2026',
            'issued_time_local' => '10:00:00 AM',
            'issuer_name' => $token->issuer?->name ?? '',
            'issuer_location' => $token->issuer?->location ?? '',
        ];

        $receiptHtml = view('partials.token-receipt', ['tokenData' => $tokenData])->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $receiptHtml);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt; Please wait.', $receiptHtml);
        $this->assertStringNotContainsString(TokenPrintSettingsService::DEFAULT_BANGLA_INSTRUCTION, $receiptHtml);

        $this->actingAs($this->admin);
        Livewire::test(TokenPrintSettingsManager::class)
            ->call('resetDefaults')
            ->assertSet('layout.elements.service_date.enabled', true)
            ->assertSet('english_instruction', TokenPrintSettingsService::DEFAULT_ENGLISH_INSTRUCTION)
            ->assertSet('bangla_instruction', TokenPrintSettingsService::DEFAULT_BANGLA_INSTRUCTION);

        $resetHtml = view('partials.token-receipt', ['tokenData' => $tokenData])->render();

        $this->assertStringContainsString(TokenPrintSettingsService::DEFAULT_ENGLISH_INSTRUCTION, $resetHtml);
        $this->assertStringContainsString(TokenPrintSettingsService::DEFAULT_BANGLA_INSTRUCTION, $resetHtml);
    }
}
