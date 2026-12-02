<?php

namespace Tests\Feature;

use App\Enums\TokenStatus;
use App\Enums\UserRole;
use App\Livewire\Admin\IssuerManager;
use App\Livewire\Kiosk\SelfServiceKiosk;
use App\Models\Counter;
use App\Models\Issuer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Token;
use App\Models\User;
use App\Services\QueueService;
use App\Services\TokenIssuanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class KioskTest extends TestCase
{
    use RefreshDatabase;

    private ServiceCategory $opdCat;

    private ServiceCategory $imgCat;

    private Service $reg;

    private Service $opd;

    private Service $xr;

    private Service $inactiveSvc;

    private Issuer $opdKiosk;

    private Issuer $imgKiosk;

    private Issuer $inactiveKiosk;

    private Counter $c01;

    private Counter $c05;

    private User $admin;

    private User $op1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->opdCat = ServiceCategory::create(['name' => 'OPD', 'display_order' => 1, 'is_active' => true]);
        $this->imgCat = ServiceCategory::create(['name' => 'Imaging', 'display_order' => 2, 'is_active' => true]);

        $this->reg = Service::create(['category_id' => $this->opdCat->id, 'name' => 'Registration', 'token_prefix' => 'REG', 'display_order' => 1, 'is_active' => true]);
        $this->opd = Service::create(['category_id' => $this->opdCat->id, 'name' => 'OPD Billing', 'token_prefix' => 'OPD', 'display_order' => 2, 'is_active' => true]);
        $this->xr = Service::create(['category_id' => $this->imgCat->id, 'name' => 'X-Ray', 'token_prefix' => 'XR', 'display_order' => 3, 'is_active' => true]);
        $this->inactiveSvc = Service::create(['category_id' => $this->opdCat->id, 'name' => 'Old Service', 'token_prefix' => 'OLD', 'display_order' => 4, 'is_active' => false]);

        $this->opdKiosk = Issuer::create(['name' => 'OPD Issuer', 'slug' => 'opd', 'location' => 'OPD Lobby', 'is_active' => true, 'is_24_hours' => true, 'token_cutoff_time' => '23:59:59']);
        $this->opdKiosk->services()->sync([$this->reg->id, $this->opd->id, $this->inactiveSvc->id]);

        $this->imgKiosk = Issuer::create(['name' => 'Imaging Issuer', 'slug' => 'imaging', 'location' => 'Radiology', 'is_active' => true, 'is_24_hours' => true]);
        $this->imgKiosk->services()->sync([$this->xr->id]);

        $this->inactiveKiosk = Issuer::create(['name' => 'Closed Kiosk', 'slug' => 'closed', 'location' => 'Annex', 'is_active' => false, 'is_24_hours' => true]);
        $this->inactiveKiosk->services()->sync([$this->reg->id]);

        $this->c01 = Counter::create(['code' => 'C01', 'name' => 'Counter 1', 'is_active' => true]);
        $this->c01->services()->sync([$this->reg->id, $this->opd->id]);

        $this->c05 = Counter::create(['code' => 'C05', 'name' => 'Counter 5', 'is_active' => true]);
        $this->c05->services()->sync([$this->xr->id]);

        $this->admin = User::create([
            'name' => 'Admin',
            'username' => 'admin',
            'password' => 'Secret123!',
            'role' => UserRole::ADMIN,
            'is_active' => true,
        ]);

        $this->op1 = User::create([
            'name' => 'Counter Op 1',
            'username' => 'op1',
            'password' => 'Secret123!',
            'role' => UserRole::COUNTER_OPERATOR,
            'counter_id' => $this->c01->id,
            'is_active' => true,
        ]);
    }

    public function test_kiosk_opens_without_login_and_shows_only_assigned_active_services(): void
    {
        $this->get('/kiosk/opd')
            ->assertOk()
            ->assertSee('OPD Issuer')
            ->assertSee('Select your desired service')
            ->assertSee('Registration')
            ->assertSee('OPD Billing')
            ->assertDontSee('X-Ray')
            ->assertDontSee('Old Service');

        $this->get('/kiosk/imaging')
            ->assertOk()
            ->assertSee('Imaging Issuer')
            ->assertSee('X-Ray')
            ->assertDontSee('Registration');
    }

    public function test_invalid_or_inactive_kiosk_cannot_issue_tokens(): void
    {
        $this->get('/kiosk/nonexistent')
            ->assertOk()
            ->assertSee('Kiosk Unavailable');

        Livewire::test(SelfServiceKiosk::class, ['slug' => 'nonexistent'])
            ->call('selectAndIssue', $this->reg->id)
            ->assertSet('issuedReceipt', null);

        $this->get('/kiosk/closed')
            ->assertOk()
            ->assertSee('Kiosk Unavailable');

        Livewire::test(SelfServiceKiosk::class, ['slug' => 'closed'])
            ->call('selectAndIssue', $this->reg->id)
            ->assertSet('issuedReceipt', null);

        $this->assertSame(0, Token::count());
    }

    public function test_unassigned_and_inactive_services_cannot_be_issued_from_kiosk(): void
    {
        Livewire::test(SelfServiceKiosk::class, ['slug' => 'opd'])
            ->call('selectAndIssue', $this->xr->id)
            ->assertSet('issuedReceipt', null);

        Livewire::test(SelfServiceKiosk::class, ['slug' => 'opd'])
            ->call('selectAndIssue', $this->inactiveSvc->id)
            ->assertSet('issuedReceipt', null);

        $this->assertSame(0, Token::count());
    }

    public function test_single_tap_issues_one_token_dispatches_print_resets_and_enters_counter_queue(): void
    {
        $component = Livewire::test(SelfServiceKiosk::class, ['slug' => 'opd']);
        $initialKey = $component->get('requestKey');

        $component->call('selectAndIssue', $this->reg->id)
            ->assertDispatched('kiosk-print')
            ->assertSet('issuedReceipt.token_no', 'REG-001')
            ->assertSet('issuedReceipt.service_name', 'Registration');

        $this->assertNotSame($initialKey, $component->get('requestKey'));

        $token = Token::firstOrFail();
        $this->assertSame('REG-001', $token->token_no);
        $this->assertNull($token->issued_by);
        $this->assertNull($token->last_updated_by);
        $this->assertSame(TokenStatus::WAITING, $token->status);

        // Reset for next patient and issue a second token
        $component->call('resetForNextPatient')
            ->assertSet('issuedReceipt', null)
            ->call('selectAndIssue', $this->reg->id)
            ->assertSet('issuedReceipt.token_no', 'REG-002');

        // Counter operator can call and complete the kiosk-issued token
        $queue = app(QueueService::class);
        $queue->openCounter($this->op1);
        $called = $queue->callNext($this->op1, (string) Str::uuid());
        $this->assertSame('REG-001', $called->token_no);
        $queue->complete($this->op1, $called->id, (string) Str::uuid());

        // Report and CSV show "Self-Service Kiosk"
        $this->actingAs($this->admin);
        $this->get('/admin/reports/tokens')
            ->assertOk()
            ->assertSee('Self-Service Kiosk');

        $csv = $this->get('/admin/reports/tokens/csv')->streamedContent();
        $this->assertStringContainsString('Self-Service Kiosk', $csv);
    }

    public function test_idempotent_kiosk_request_key_prevents_duplicate_tokens(): void
    {
        $service = app(TokenIssuanceService::class);
        $key = (string) Str::uuid();

        $first = $service->issueKioskToken('opd', $this->reg->id, $key);
        $retry = $service->issueKioskToken('opd', $this->reg->id, $key);

        $this->assertFalse($first['reused']);
        $this->assertTrue($retry['reused']);
        $this->assertSame($first['token']->id, $retry['token']->id);
        $this->assertSame(1, Token::count());
    }

    public function test_issuer_master_slug_persists_when_name_changes_and_protected_routes_require_login(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(IssuerManager::class)
            ->call('edit', $this->opdKiosk->id)
            ->set('name', 'OPD Main Hall')
            ->call('save')
            ->assertHasNoErrors();

        $this->opdKiosk->refresh();
        $this->assertSame('OPD Main Hall', $this->opdKiosk->name);
        $this->assertSame('opd', $this->opdKiosk->slug);

        auth()->logout();
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/counter/queue')->assertRedirect(route('login'));
        $this->get('/admin/reports/tokens')->assertRedirect(route('login'));
    }

    public function test_kiosk_renders_hidden_double_tap_exit_logo_and_valid_mv3_extension(): void
    {
        $response = $this->get('/kiosk/opd')->assertOk();
        $response->assertSee('id="kiosk-org-logo"', false);
        $response->assertSee('handleLogoTap($event)', false);
        $response->assertSee('touch-action: manipulation', false);
        $response->assertSee('tqms-kiosk-exit', false);
        $response->assertDontSee('Exit Kiosk');

        $manifestPath = base_path('kiosk-extension/manifest.json');
        $this->assertFileExists($manifestPath);
        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $this->assertSame(3, $manifest['manifest_version']);
        $this->assertSame([], $manifest['permissions']);
        $this->assertSame(['http://*/kiosk/*', 'https://*/kiosk/*'], $manifest['content_scripts'][0]['matches']);
    }

    public function test_kiosk_adaptive_grid_and_redesigned_ui_states(): void
    {
        $response = $this->get('/kiosk/opd')->assertOk();
        $response->assertSee('#EDF3F7', false);
        $response->assertSee('#00534C', false);
        $response->assertSee('Token Service Date:');
        $response->assertSee('সেবার তারিখ:');
        $response->assertSee('Select your desired service');
        $response->assertSee('আপনার প্রয়োজনীয় সেবা নির্বাচন করুন');
        $response->assertSee('Self-Service Token Kiosk');

        // Verify adaptive grid layout across 1..7 services and fallback generic icon for null icon
        $gridCat = ServiceCategory::create(['name' => 'Adaptive Grid Cat', 'is_active' => true]);
        $gridIssuer = Issuer::create([
            'name' => 'Grid Kiosk',
            'slug' => 'grid-test',
            'is_24_hours' => true,
            'is_active' => true,
        ]);

        $services = [];
        for ($i = 1; $i <= 7; $i++) {
            $services[] = Service::create([
                'category_id' => $gridCat->id,
                'name' => $i === 1
                    ? 'Comprehensive Outpatient Diagnostic and Specialist Consultation Services'
                    : "Grid Service {$i}",
                'token_prefix' => 'G'.$i,
                'icon' => $i === 1 ? null : 'medical',
                'is_active' => true,
            ]);
        }

        // 1 service
        $gridIssuer->services()->sync([$services[0]->id]);
        $this->get('/kiosk/grid-test')
            ->assertOk()
            ->assertSee('flex justify-center max-w-2xl w-full mx-auto', false)
            ->assertSee('<svg', false)
            ->assertSee('Comprehensive Outpatient Diagnostic and Specialist Consultation Services');

        // 2 services
        $gridIssuer->services()->sync([$services[0]->id, $services[1]->id]);
        $this->get('/kiosk/grid-test')
            ->assertOk()
            ->assertSee('grid grid-cols-1 md:grid-cols-2 gap-5 max-w-5xl w-full mx-auto', false);

        // 3 services
        $gridIssuer->services()->sync(array_map(fn ($s) => $s->id, array_slice($services, 0, 3)));
        $this->get('/kiosk/grid-test')
            ->assertOk()
            ->assertSee('grid grid-cols-1 md:grid-cols-3 gap-5 max-w-6xl w-full mx-auto', false);

        // 4 services
        $gridIssuer->services()->sync(array_map(fn ($s) => $s->id, array_slice($services, 0, 4)));
        $this->get('/kiosk/grid-test')
            ->assertOk()
            ->assertSee('grid grid-cols-1 sm:grid-cols-2 gap-5 max-w-5xl w-full mx-auto', false);

        // 5 services (flex-wrap centered)
        $gridIssuer->services()->sync(array_map(fn ($s) => $s->id, array_slice($services, 0, 5)));
        $this->get('/kiosk/grid-test')
            ->assertOk()
            ->assertSee('flex flex-wrap justify-center gap-5 max-w-6xl w-full mx-auto', false)
            ->assertSee('lg:w-[calc(33.333%-14px)]', false);

        // 6 services
        $gridIssuer->services()->sync(array_map(fn ($s) => $s->id, array_slice($services, 0, 6)));
        $this->get('/kiosk/grid-test')
            ->assertOk()
            ->assertSee('grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 max-w-6xl w-full mx-auto', false);

        // 7 services (>6 centered flex-wrap)
        $gridIssuer->services()->sync(array_map(fn ($s) => $s->id, $services));
        $this->get('/kiosk/grid-test')
            ->assertOk()
            ->assertSee('flex flex-wrap justify-center gap-5 max-w-6xl w-full mx-auto', false);

        // Closed kiosk state
        $gridIssuer->update([
            'is_24_hours' => false,
            'working_start_time' => '23:58:00',
            'working_end_time' => '23:59:00',
        ]);
        \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2026, 12, 2, 10, 0, 0, 'Asia/Dhaka')->utc());
        try {
            $this->get('/kiosk/grid-test')
                ->assertOk()
                ->assertSee('Token Issuing Closed')
                ->assertSee('বর্তমানে টোকেন প্রদান বন্ধ রয়েছে');
        } finally {
            \Carbon\Carbon::setTestNow();
        }
    }
}
