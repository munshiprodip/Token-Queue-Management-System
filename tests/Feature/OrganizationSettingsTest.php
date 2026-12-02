<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Admin\OrganizationSettingsManager;
use App\Models\Counter;
use App\Models\Issuer;
use App\Models\OrganizationSetting;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\OrganizationSettingsService;
use App\Services\TokenIssuanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class OrganizationSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operatorUser;

    private Issuer $issuer;

    private Service $reg;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        app(OrganizationSettingsService::class)->invalidateCache();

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

    public function test_unauthorized_users_cannot_access_organization_settings(): void
    {
        $this->get('/admin/settings/organization')->assertRedirect(route('login'));

        $this->actingAs($this->operatorUser);
        $this->get('/admin/settings/organization')->assertForbidden();
        Livewire::test(OrganizationSettingsManager::class)->assertForbidden();
    }

    public function test_admin_can_update_settings_and_validation_enforces_rules(): void
    {
        $this->assertSame(1, OrganizationSetting::count());

        $this->actingAs($this->admin);

        // Empty name and invalid website rejected
        Livewire::test(OrganizationSettingsManager::class)
            ->set('organization_name', '')
            ->set('website', 'not-a-url')
            ->call('save')
            ->assertHasErrors(['organization_name', 'website']);

        // Valid update with optional fields and long name
        $longName = 'City Specialized Medical College & Teaching Hospital Ltd.';
        Livewire::test(OrganizationSettingsManager::class)
            ->set('organization_name', $longName)
            ->set('subtitle', 'Compassionate Care 24/7')
            ->set('address', '123 Hospital Road, Sirajganj')
            ->set('phone', '+880-1700-000000')
            ->set('website', 'https://hospital.example.org')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(1, OrganizationSetting::count());
        $this->assertTrue(Cache::has(OrganizationSettingsService::CACHE_KEY));

        // Login, Dashboard, Reports, Kiosk, Display, and Print all reflect updated settings
        $this->get('/admin/dashboard')->assertOk()->assertSee($longName)->assertSee('Compassionate Care 24/7');
        $this->get('/admin/reports/daily')->assertOk()->assertSee($longName)->assertSee('123 Hospital Road, Sirajganj');

        $this->get('/kiosk/opd')->assertOk()->assertSee($longName)->assertSee('Compassionate Care 24/7');

        $this->get('/display?counters=C01')->assertOk()->assertSee($longName);
        $this->getJson('/display/poll?counters=C01')
            ->assertOk()
            ->assertJson([
                'organization' => [
                    'name' => $longName,
                    'subtitle' => 'Compassionate Care 24/7',
                    'logo_url' => null,
                ],
            ]);

        // Thermal print receipt reflects dynamic settings
        $token = app(TokenIssuanceService::class)->issueKioskToken($this->issuer->slug, $this->reg->id, (string) Str::uuid())['token'];
        $receiptHtml = view('partials.token-receipt', [
            'tokenData' => [
                'token_no' => $token->token_no,
                'service_name' => $token->service?->name ?? '',
                'service_date_formatted' => '02 Dec 2026',
                'issued_date_local' => '02 Dec 2026',
                'issued_time_local' => '10:00:00 AM',
                'issuer_name' => $token->issuer?->name ?? '',
                'issuer_location' => $token->issuer?->location ?? '',
            ],
        ])->render();
        $this->assertStringContainsString(e($longName), $receiptHtml);
        $this->assertStringContainsString('Compassionate Care 24/7', $receiptHtml);
        $this->assertStringContainsString('123 Hospital Road, Sirajganj', $receiptHtml);
        $this->assertStringContainsString('Tel: +880-1700-000000', $receiptHtml);
        $this->assertStringContainsString('https://hospital.example.org', $receiptHtml);

        auth()->logout();
        $this->get('/login')->assertOk()->assertSee($longName);
    }

    public function test_logo_upload_replacement_removal_and_invalid_file_rejection(): void
    {
        $this->actingAs($this->admin);

        // No logo initially -> /organization/logo returns 404
        $this->get('/organization/logo')->assertNotFound();

        // Reject invalid non-image file
        $badFile = UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf');
        Livewire::test(OrganizationSettingsManager::class)
            ->set('logo', $badFile)
            ->call('save')
            ->assertHasErrors('logo');

        // Upload valid PNG logo
        $logo1 = UploadedFile::fake()->image('logo1.png', 200, 200);
        Livewire::test(OrganizationSettingsManager::class)
            ->set('organization_name', 'Alpha Hospital')
            ->set('logo', $logo1)
            ->call('save')
            ->assertHasNoErrors();

        $record = OrganizationSetting::firstOrFail();
        $firstPath = $record->logo_path;
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);
        $this->get('/organization/logo')->assertOk();

        // Replace with second PNG logo -> first file must be deleted
        $logo2 = UploadedFile::fake()->image('logo2.png', 240, 120);
        Livewire::test(OrganizationSettingsManager::class)
            ->set('organization_name', 'Alpha Hospital')
            ->set('logo', $logo2)
            ->call('save')
            ->assertHasNoErrors();

        $record->refresh();
        $secondPath = $record->logo_path;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        // Display poll includes logo_url
        $poll = $this->getJson('/display/poll?counters=C01')->assertOk()->json();
        $this->assertNotNull($poll['organization']['logo_url']);

        // Remove logo -> file deleted, logo_url becomes null
        Livewire::test(OrganizationSettingsManager::class)
            ->call('removeLogo')
            ->assertHasNoErrors();

        $record->refresh();
        $this->assertNull($record->logo_path);
        Storage::disk('public')->assertMissing($secondPath);
        $this->get('/organization/logo')->assertNotFound();
    }

    public function test_empty_optional_fields_are_hidden_and_xss_is_escaped(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(OrganizationSettingsManager::class)
            ->set('organization_name', '<script>alert(1)</script> Hospital')
            ->set('subtitle', '')
            ->set('address', '')
            ->set('phone', '')
            ->set('website', '')
            ->call('save')
            ->assertHasNoErrors();

        $response = $this->get('/kiosk/opd')->assertOk();
        $response->assertDontSee('<script>alert(1)</script>', false);
        $response->assertSee('&lt;script&gt;alert(1)&lt;/script&gt; Hospital', false);

        $token = app(TokenIssuanceService::class)->issueKioskToken($this->issuer->slug, $this->reg->id, (string) Str::uuid())['token'];
        $receiptHtml = view('partials.token-receipt', [
            'tokenData' => [
                'token_no' => $token->token_no,
                'service_name' => $token->service?->name ?? '',
                'service_date_formatted' => '02 Dec 2026',
                'issued_date_local' => '02 Dec 2026',
                'issued_time_local' => '10:00:00 AM',
                'issuer_name' => $token->issuer?->name ?? '',
                'issuer_location' => $token->issuer?->location ?? '',
            ],
        ])->render();
        $this->assertStringNotContainsString('Tel:', $receiptHtml);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $receiptHtml);
    }
}
