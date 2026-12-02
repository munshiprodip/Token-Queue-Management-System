<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Admin\VoiceSettingsManager;
use App\Models\Counter;
use App\Models\Issuer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Token;
use App\Models\TokenEvent;
use App\Models\User;
use App\Services\QueueService;
use App\Services\TokenIssuanceService;
use App\Services\VoiceSettingsService;
use App\Support\VoiceAnnouncementFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class VoiceAnnouncementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $issuerUser;

    private User $op3;

    private Service $reg;

    private Counter $c03;

    protected function setUp(): void
    {
        parent::setUp();

        app(VoiceSettingsService::class)->invalidateCache();

        $cat = ServiceCategory::create(['name' => 'OPD', 'display_order' => 1, 'is_active' => true]);
        $this->reg = Service::create(['category_id' => $cat->id, 'name' => 'Registration', 'token_prefix' => 'REG', 'display_order' => 1, 'is_active' => true]);

        $issuer = Issuer::create([
            'name' => 'OPD Kiosk',
            'slug' => 'opd',
            'is_active' => true,
            'is_24_hours' => true,
            'token_cutoff_time' => '23:59:59',
        ]);
        $issuer->services()->sync([$this->reg->id]);

        $this->c03 = Counter::create(['code' => 'C03', 'name' => 'Counter 3', 'is_active' => true]);
        $this->c03->services()->sync([$this->reg->id]);

        $this->admin = User::create([
            'name' => 'Admin',
            'username' => 'admin',
            'password' => 'Secret123!',
            'role' => UserRole::ADMIN,
            'is_active' => true,
        ]);

        $this->issuerUser = User::create([
            'name' => 'Issuer User',
            'username' => 'issuer1',
            'password' => 'Secret123!',
            'role' => UserRole::ISSUER,
            'issuer_id' => $issuer->id,
            'is_active' => true,
        ]);

        $this->op3 = User::create([
            'name' => 'Operator 3',
            'username' => 'op3',
            'password' => 'Secret123!',
            'role' => UserRole::COUNTER_OPERATOR,
            'counter_id' => $this->c03->id,
            'is_active' => true,
        ]);
    }

    public function test_voice_announcement_formatter_pronounces_prefix_digits_and_counter_number(): void
    {
        $this->assertSame(
            'R E G zero zero five, counter number three.',
            VoiceAnnouncementFormatter::format('REG-005', 'C03')
        );
        $this->assertSame(
            'I P B zero one two, counter number two.',
            VoiceAnnouncementFormatter::format('IPB-012', 'C02')
        );
        $this->assertSame(
            'X R zero two three, counter number five.',
            VoiceAnnouncementFormatter::format('XR-023', 'C05')
        );
        $this->assertSame(
            'U S G one zero eight, counter number seven.',
            VoiceAnnouncementFormatter::format('USG-108', 'C07')
        );
        $this->assertSame(
            'M R I zero zero one, counter number ten.',
            VoiceAnnouncementFormatter::format('MRI-001', 'C10')
        );
        $this->assertSame(
            'O P D one zero zero zero, counter number twenty three.',
            VoiceAnnouncementFormatter::format('OPD-1000', 'C23')
        );
    }

    public function test_unauthorized_users_cannot_access_voice_settings(): void
    {
        $this->get('/admin/settings/voice')->assertRedirect(route('login'));

        $this->actingAs($this->op3);
        $this->get('/admin/settings/voice')->assertForbidden();
        Livewire::test(VoiceSettingsManager::class)->assertForbidden();
    }

    public function test_admin_can_save_and_reset_voice_settings_without_creating_tokens(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(VoiceSettingsManager::class)
            ->assertSee('R E G zero zero five, counter number three.')
            ->set('enabled', false)
            ->set('voice_name', 'Microsoft Aria Online (Natural) - English (United States)')
            ->set('rate', 0.85)
            ->set('pitch', 1.05)
            ->set('volume', 80)
            ->set('repeat_count', 2)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(Cache::has(VoiceSettingsService::CACHE_KEY));
        $saved = app(VoiceSettingsService::class)->current();
        $this->assertFalse($saved['enabled']);
        $this->assertSame('Microsoft Aria Online (Natural) - English (United States)', $saved['voice_name']);
        $this->assertSame(0.85, $saved['rate']);
        $this->assertSame(1.05, $saved['pitch']);
        $this->assertSame(80, $saved['volume']);
        $this->assertSame(2, $saved['repeat_count']);

        Livewire::test(VoiceSettingsManager::class)
            ->call('resetDefaults')
            ->assertSet('enabled', true)
            ->assertSet('voice_name', '')
            ->assertSet('rate', 0.9)
            ->assertSet('pitch', 1.0)
            ->assertSet('volume', 100)
            ->assertSet('repeat_count', 1);

        $this->assertSame(0, Token::count());
        $this->assertSame(0, TokenEvent::count());
    }

    public function test_display_poll_includes_formatted_announcement_text_and_voice_settings(): void
    {
        $issuance = app(TokenIssuanceService::class);
        $queue = app(QueueService::class);

        $now = CarbonImmutable::now('UTC');
        $tok = $issuance->issueToken($this->issuerUser, $this->reg->id, (string) Str::uuid(), $now)['token'];

        $queue->openCounter($this->op3, $now);
        $queue->callNext($this->op3, (string) Str::uuid(), $now);

        $poll = $this->getJson('/display/poll?counters=C03')
            ->assertOk()
            ->assertJson([
                'voice_settings' => [
                    'enabled' => true,
                    'rate' => 0.9,
                    'pitch' => 1.0,
                    'volume' => 100,
                    'repeat_count' => 1,
                ],
            ])
            ->json();

        $this->assertCount(1, $poll['events']);
        $this->assertSame('R E G zero zero one, counter number three.', $poll['events'][0]['announcement_text']);

        // Recall creates a second distinct event with the same formatted announcement text
        $queue->recall($this->op3, $tok->id, (string) Str::uuid(), $now->addSeconds(2));
        $pollAfterRecall = $this->getJson('/display/poll?counters=C03')->assertOk()->json();
        $this->assertCount(2, $pollAfterRecall['events']);

        // Completing removes token from active announcements
        $queue->complete($this->op3, $tok->id, (string) Str::uuid(), $now->addSeconds(4));
        $pollAfterComplete = $this->getJson('/display/poll?counters=C03')->assertOk()->json();
        $this->assertCount(0, $pollAfterComplete['events']);
    }
}
