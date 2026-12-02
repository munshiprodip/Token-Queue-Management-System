<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Admin\DisplaySettingsManager;
use App\Models\Counter;
use App\Models\DisplayMedia;
use App\Models\User;
use App\Services\DisplayAdvertisementService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class DisplayAdvertisementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private Counter $c01;

    private Counter $c05;

    private Counter $c06;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        app(DisplayAdvertisementService::class)->invalidateCache();

        $this->c01 = Counter::create(['code' => 'C01', 'name' => 'Counter 1', 'is_active' => true]);
        $this->c05 = Counter::create(['code' => 'C05', 'name' => 'Counter 5', 'is_active' => true]);
        $this->c06 = Counter::create(['code' => 'C06', 'name' => 'Counter 6', 'is_active' => true]);

        $this->admin = User::create([
            'name' => 'Admin',
            'username' => 'admin',
            'password' => 'Secret123!',
            'role' => UserRole::ADMIN,
            'is_active' => true,
        ]);

        $this->operator = User::create([
            'name' => 'Operator',
            'username' => 'op1',
            'password' => 'Secret123!',
            'role' => UserRole::COUNTER_OPERATOR,
            'counter_id' => $this->c01->id,
            'is_active' => true,
        ]);
    }

    public function test_unauthorized_users_cannot_access_display_advertisement_settings(): void
    {
        $this->get('/admin/settings/display')->assertRedirect(route('login'));

        $this->actingAs($this->operator);
        $this->get('/admin/settings/display')->assertForbidden();
        Livewire::test(DisplaySettingsManager::class)->assertForbidden();
    }

    public function test_admin_can_configure_display_settings_and_reset_defaults(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(DisplaySettingsManager::class)
            ->assertSet('enabled', false)
            ->assertSet('position', 'right')
            ->assertSet('area_percent', 50)
            ->assertSet('default_duration', 10)
            ->assertSet('media_fit', 'contain')
            ->assertSet('transition', 'fade')
            ->assertSet('video_audio_enabled', false)
            ->set('enabled', true)
            ->set('position', 'left')
            ->set('area_percent', 40)
            ->set('default_duration', 15)
            ->set('media_fit', 'cover')
            ->set('transition', 'none')
            ->set('video_audio_enabled', true)
            ->call('saveSettings')
            ->assertHasNoErrors();

        $saved = app(DisplayAdvertisementService::class)->currentSettings();
        $this->assertTrue($saved['enabled']);
        $this->assertSame('left', $saved['position']);
        $this->assertSame(40, $saved['area_percent']);
        $this->assertSame(15, $saved['default_duration']);
        $this->assertSame('cover', $saved['media_fit']);
        $this->assertSame('none', $saved['transition']);
        $this->assertTrue($saved['video_audio_enabled']);

        Livewire::test(DisplaySettingsManager::class)
            ->call('resetSettingsDefaults')
            ->assertSet('enabled', false)
            ->assertSet('position', 'right')
            ->assertSet('area_percent', 50)
            ->assertSet('video_audio_enabled', false);
    }

    public function test_media_upload_validation_reordering_toggle_and_safe_deletion(): void
    {
        $this->actingAs($this->admin);

        // Invalid extension/mime rejected
        $badFile = UploadedFile::fake()->create('script.php', 10, 'application/x-httpd-php');
        Livewire::test(DisplaySettingsManager::class)
            ->set('title', 'Bad File')
            ->set('media_type', 'image')
            ->set('mediaFile', $badFile)
            ->call('saveMedia')
            ->assertHasErrors('mediaFile');

        // Invalid date range rejected
        $img1 = UploadedFile::fake()->image('banner1.png', 1280, 720);
        Livewire::test(DisplaySettingsManager::class)
            ->set('title', 'Invalid Dates')
            ->set('media_type', 'image')
            ->set('mediaFile', $img1)
            ->set('start_date', '2026-12-10')
            ->set('end_date', '2026-12-05')
            ->call('saveMedia')
            ->assertHasErrors('end_date');

        // Upload valid image + valid video
        $img2 = UploadedFile::fake()->image('banner2.jpg', 1280, 720);
        Livewire::test(DisplaySettingsManager::class)
            ->set('title', 'Cardiology Banner')
            ->set('media_type', 'image')
            ->set('mediaFile', $img2)
            ->set('duration_seconds', 12)
            ->set('display_order', 1)
            ->call('saveMedia')
            ->assertHasNoErrors();

        $video = UploadedFile::fake()->create('promo.mp4', 512, 'video/mp4');
        Livewire::test(DisplaySettingsManager::class)
            ->set('title', 'Hospital Tour')
            ->set('media_type', 'video')
            ->set('mediaFile', $video)
            ->set('display_order', 2)
            ->call('saveMedia')
            ->assertHasNoErrors();

        $m1 = DisplayMedia::where('title', 'Cardiology Banner')->firstOrFail();
        $m2 = DisplayMedia::where('title', 'Hospital Tour')->firstOrFail();
        Storage::disk('public')->assertExists($m1->file_path);
        Storage::disk('public')->assertExists($m2->file_path);

        // Reorder: move m2 up
        Livewire::test(DisplaySettingsManager::class)
            ->call('moveMedia', $m2->id, 'up');

        $this->assertSame(1, $m2->fresh()->display_order);
        $this->assertSame(2, $m1->fresh()->display_order);

        // Toggle active status
        Livewire::test(DisplaySettingsManager::class)
            ->call('toggleMediaActive', $m1->id);
        $this->assertFalse($m1->fresh()->is_active);

        // Delete m1 -> file removed from storage
        $deletedPath = $m1->file_path;
        Livewire::test(DisplaySettingsManager::class)
            ->call('promptDeleteMedia', $m1->id)
            ->call('confirmDeleteMedia');

        $this->assertNull(DisplayMedia::find($m1->id));
        Storage::disk('public')->assertMissing($deletedPath);
    }

    public function test_display_poll_filters_by_counter_scope_schedule_and_enabled_flag(): void
    {
        $this->actingAs($this->admin);
        $service = app(DisplayAdvertisementService::class);
        $today = \App\Support\TqmsTime::todayDate();
        $yesterday = CarbonImmutable::parse($today)->subDay()->toDateString();
        $tomorrow = CarbonImmutable::parse($today)->addDay()->toDateString();

        $service->updateSettings($this->admin, [
            'enabled' => true,
            'position' => 'right',
            'area_percent' => 50,
            'default_duration' => 10,
            'media_fit' => 'contain',
            'transition' => 'fade',
            'video_audio_enabled' => false,
        ]);

        // 1. Unrestricted active media -> visible everywhere
        $service->saveMedia($this->admin, null, [
            'title' => 'Global Notice',
            'media_type' => 'image',
            'duration_seconds' => 8,
            'display_order' => 1,
            'counter_scope' => [],
            'is_active' => true,
        ], UploadedFile::fake()->image('global.png'));

        // 2. Scoped to C05 only -> visible on C05,C06 display, excluded on C01
        $service->saveMedia($this->admin, null, [
            'title' => 'Radiology Info',
            'media_type' => 'image',
            'duration_seconds' => 10,
            'display_order' => 2,
            'counter_scope' => [$this->c05->id],
            'is_active' => true,
        ], UploadedFile::fake()->image('c05.png'));

        // 3. Expired yesterday -> excluded
        $service->saveMedia($this->admin, null, [
            'title' => 'Expired Ad',
            'media_type' => 'image',
            'duration_seconds' => 10,
            'display_order' => 3,
            'end_date' => $yesterday,
            'is_active' => true,
        ], UploadedFile::fake()->image('expired.png'));

        // 4. Starts tomorrow -> excluded
        $service->saveMedia($this->admin, null, [
            'title' => 'Future Ad',
            'media_type' => 'image',
            'duration_seconds' => 10,
            'display_order' => 4,
            'start_date' => $tomorrow,
            'is_active' => true,
        ], UploadedFile::fake()->image('future.png'));

        $pollC05 = $this->getJson('/display/poll?counters=C05,C06')->assertOk()->json();
        $this->assertCount(2, $pollC05['ad_config']['playlist']);
        $this->assertSame(['Global Notice', 'Radiology Info'], array_column($pollC05['ad_config']['playlist'], 'title'));

        $pollC01 = $this->getJson('/display/poll?counters=C01')->assertOk()->json();
        $this->assertCount(1, $pollC01['ad_config']['playlist']);
        $this->assertSame(['Global Notice'], array_column($pollC01['ad_config']['playlist'], 'title'));

        // Signature stays identical across consecutive polls without config changes
        $pollC01Repeat = $this->getJson('/display/poll?counters=C01')->assertOk()->json();
        $this->assertSame($pollC01['ad_config']['signature'], $pollC01Repeat['ad_config']['signature']);

        // Disabling ads clears playlist in poll
        $service->updateSettings($this->admin, ['enabled' => false]);
        $pollDisabled = $this->getJson('/display/poll?counters=C05')->assertOk()->json();
        $this->assertFalse($pollDisabled['ad_config']['settings']['enabled']);
        $this->assertSame([], $pollDisabled['ad_config']['playlist']);

        // Display view includes persistent media elements without native controls and audio-priority sync
        $this->get('/display?counters=C05')
            ->assertOk()
            ->assertSee('id="ad-pane"', false)
            ->assertSee('id="ad-video"', false)
            ->assertSee('syncVideoAudio()', false)
            ->assertDontSee('controls');
    }
}
