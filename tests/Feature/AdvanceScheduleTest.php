<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\IssuerManager;
use App\Livewire\Kiosk\SelfServiceKiosk;
use App\Models\Counter;
use App\Models\Issuer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Token;
use App\Models\TokenSequence;
use App\Models\User;
use App\Services\QueueService;
use App\Services\TokenIssuanceService;
use App\Support\IssuerSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AdvanceScheduleTest extends TestCase
{
    use RefreshDatabase;

    private Service $reg;

    private Counter $c01;

    private User $admin;

    private User $op1;

    protected function setUp(): void
    {
        parent::setUp();

        $cat = ServiceCategory::create(['name' => 'OPD', 'display_order' => 1, 'is_active' => true]);
        $this->reg = Service::create(['category_id' => $cat->id, 'name' => 'Registration', 'token_prefix' => 'REG', 'display_order' => 1, 'is_active' => true]);

        $this->c01 = Counter::create(['code' => 'C01', 'name' => 'Counter 1', 'is_active' => true]);
        $this->c01->services()->sync([$this->reg->id]);

        $this->admin = User::create([
            'name' => 'Admin',
            'username' => 'admin',
            'password' => 'Secret123!',
            'role' => UserRole::ADMIN,
            'is_active' => true,
        ]);

        $this->op1 = User::create([
            'name' => 'Op 1',
            'username' => 'op1',
            'password' => 'Secret123!',
            'role' => UserRole::COUNTER_OPERATOR,
            'counter_id' => $this->c01->id,
            'is_active' => true,
        ]);
    }

    public function test_cutoff_boundaries_midnight_month_year_and_leap_year_rollovers(): void
    {
        $issuer = Issuer::create([
            'name' => 'OPD Kiosk',
            'slug' => 'opd',
            'is_active' => true,
            'token_cutoff_time' => '06:00:00',
            'is_24_hours' => true,
        ]);

        // Exact 06:00 AM cutoff boundaries
        $this->assertSame('2026-12-02', IssuerSchedule::calculateServiceDate($issuer, CarbonImmutable::parse('2026-12-02 05:59:59', 'Asia/Dhaka')));
        $this->assertSame('2026-12-03', IssuerSchedule::calculateServiceDate($issuer, CarbonImmutable::parse('2026-12-02 06:00:00', 'Asia/Dhaka')));
        $this->assertSame('2026-12-03', IssuerSchedule::calculateServiceDate($issuer, CarbonImmutable::parse('2026-12-02 23:59:59', 'Asia/Dhaka')));
        $this->assertSame('2026-12-03', IssuerSchedule::calculateServiceDate($issuer, CarbonImmutable::parse('2026-12-03 00:00:00', 'Asia/Dhaka')));
        $this->assertSame('2026-12-03', IssuerSchedule::calculateServiceDate($issuer, CarbonImmutable::parse('2026-12-03 05:59:59', 'Asia/Dhaka')));
        $this->assertSame('2026-12-04', IssuerSchedule::calculateServiceDate($issuer, CarbonImmutable::parse('2026-12-03 06:00:00', 'Asia/Dhaka')));

        // End of month & end of year rollover
        $this->assertSame('2026-12-01', IssuerSchedule::calculateServiceDate($issuer, CarbonImmutable::parse('2026-11-30 06:00:00', 'Asia/Dhaka')));
        $this->assertSame('2027-01-01', IssuerSchedule::calculateServiceDate($issuer, CarbonImmutable::parse('2026-12-31 06:00:00', 'Asia/Dhaka')));

        // Leap year vs non-leap year Feb rollover
        $this->assertSame('2024-02-29', IssuerSchedule::calculateServiceDate($issuer, CarbonImmutable::parse('2024-02-28 06:00:00', 'Asia/Dhaka')));
        $this->assertSame('2024-03-01', IssuerSchedule::calculateServiceDate($issuer, CarbonImmutable::parse('2024-02-29 06:00:00', 'Asia/Dhaka')));
        $this->assertSame('2025-03-01', IssuerSchedule::calculateServiceDate($issuer, CarbonImmutable::parse('2025-02-28 06:00:00', 'Asia/Dhaka')));
    }

    public function test_normal_overnight_24h_and_invalid_working_hours(): void
    {
        $normal = Issuer::create([
            'name' => 'Normal',
            'slug' => 'normal',
            'is_active' => true,
            'token_cutoff_time' => '06:00:00',
            'work_start_time' => '06:00:00',
            'work_end_time' => '22:00:00',
            'is_24_hours' => false,
        ]);

        // Opening inclusive, closing exclusive
        $this->assertFalse(IssuerSchedule::isWithinWorkingHours($normal, CarbonImmutable::parse('2026-12-02 05:59:59', 'Asia/Dhaka')));
        $this->assertTrue(IssuerSchedule::isWithinWorkingHours($normal, CarbonImmutable::parse('2026-12-02 06:00:00', 'Asia/Dhaka')));
        $this->assertTrue(IssuerSchedule::isWithinWorkingHours($normal, CarbonImmutable::parse('2026-12-02 21:59:59', 'Asia/Dhaka')));
        $this->assertFalse(IssuerSchedule::isWithinWorkingHours($normal, CarbonImmutable::parse('2026-12-02 22:00:00', 'Asia/Dhaka')));

        // Overnight working hours: 20:00 to 04:00
        $overnight = Issuer::create([
            'name' => 'Overnight',
            'slug' => 'overnight',
            'is_active' => true,
            'token_cutoff_time' => '06:00:00',
            'work_start_time' => '20:00:00',
            'work_end_time' => '04:00:00',
            'is_24_hours' => false,
        ]);

        $this->assertFalse(IssuerSchedule::isWithinWorkingHours($overnight, CarbonImmutable::parse('2026-12-02 19:59:59', 'Asia/Dhaka')));
        $this->assertTrue(IssuerSchedule::isWithinWorkingHours($overnight, CarbonImmutable::parse('2026-12-02 20:00:00', 'Asia/Dhaka')));
        $this->assertTrue(IssuerSchedule::isWithinWorkingHours($overnight, CarbonImmutable::parse('2026-12-02 23:59:59', 'Asia/Dhaka')));
        $this->assertTrue(IssuerSchedule::isWithinWorkingHours($overnight, CarbonImmutable::parse('2026-12-03 03:59:59', 'Asia/Dhaka')));
        $this->assertFalse(IssuerSchedule::isWithinWorkingHours($overnight, CarbonImmutable::parse('2026-12-03 04:00:00', 'Asia/Dhaka')));

        // Invalid identical start and end time rejected in admin UI unless 24h
        $this->actingAs($this->admin);
        Livewire::test(IssuerManager::class)
            ->set('name', 'Invalid Kiosk')
            ->set('slug', 'invalid-kiosk')
            ->set('token_cutoff_time', '06:00')
            ->set('is_24_hours', false)
            ->set('work_start_time', '08:00')
            ->set('work_end_time', '08:00')
            ->call('save')
            ->assertHasErrors('work_end_time');
    }

    public function test_issuing_blocked_outside_working_hours_preserves_sequence_and_idempotent_retry(): void
    {
        $issuer = Issuer::create([
            'name' => 'Day Kiosk',
            'slug' => 'day-kiosk',
            'is_active' => true,
            'token_cutoff_time' => '06:00:00',
            'work_start_time' => '08:00:00',
            'work_end_time' => '20:00:00',
            'is_24_hours' => false,
        ]);
        $issuer->services()->sync([$this->reg->id]);

        $issuance = app(TokenIssuanceService::class);

        // Inside working hours -> succeeds
        $key = (string) Str::uuid();
        $issued = $issuance->issueKioskToken('day-kiosk', $this->reg->id, $key, CarbonImmutable::parse('2026-12-02 19:59:50', 'Asia/Dhaka'));
        $this->assertSame('REG-001', $issued['token']->token_no);
        $this->assertSame('2026-12-03', $issued['token']->token_date);

        // Retry with SAME key after 20:00 closing -> returns existing token idempotently
        $retryAfterClose = $issuance->issueKioskToken('day-kiosk', $this->reg->id, $key, CarbonImmutable::parse('2026-12-02 20:05:00', 'Asia/Dhaka'));
        $this->assertTrue($retryAfterClose['reused']);
        $this->assertSame($issued['token']->id, $retryAfterClose['token']->id);
        $this->assertSame(1, Token::count());

        // New request outside working hours -> rejected, no sequence increment
        try {
            $issuance->issueKioskToken('day-kiosk', $this->reg->id, (string) Str::uuid(), CarbonImmutable::parse('2026-12-02 20:00:00', 'Asia/Dhaka'));
            $this->fail('Expected ValidationException outside working hours.');
        } catch (ValidationException) {
            $this->assertSame(1, Token::count());
            $this->assertSame(1, TokenSequence::where('service_id', $this->reg->id)->where('token_date', '2026-12-03')->value('last_serial'));
        }
    }

    public function test_shared_service_sequence_across_issuers_with_different_cutoffs_and_future_queue_isolation(): void
    {
        $kioskEarly = Issuer::create([
            'name' => 'Kiosk A',
            'slug' => 'kiosk-a',
            'is_active' => true,
            'token_cutoff_time' => '06:00:00',
            'is_24_hours' => true,
        ]);
        $kioskEarly->services()->sync([$this->reg->id]);

        $kioskLate = Issuer::create([
            'name' => 'Kiosk B',
            'slug' => 'kiosk-b',
            'is_active' => true,
            'token_cutoff_time' => '18:00:00',
            'is_24_hours' => true,
        ]);
        $kioskLate->services()->sync([$this->reg->id]);

        $issuance = app(TokenIssuanceService::class);
        $queue = app(QueueService::class);

        // At 2026-12-02 10:00 AM: Kiosk A (>= 06:00) issues for 2026-12-03; Kiosk B (< 18:00) issues for 2026-12-02!
        $dec2Morning = CarbonImmutable::parse('2026-12-02 10:00:00', 'Asia/Dhaka');
        $tokA = $issuance->issueKioskToken('kiosk-a', $this->reg->id, (string) Str::uuid(), $dec2Morning)['token'];
        $tokB = $issuance->issueKioskToken('kiosk-b', $this->reg->id, (string) Str::uuid(), $dec2Morning)['token'];

        $this->assertSame('2026-12-03', $tokA->token_date);
        $this->assertSame('REG-001', $tokA->token_no);

        $this->assertSame('2026-12-02', $tokB->token_date);
        $this->assertSame('REG-001', $tokB->token_no);

        // At 2026-12-02 19:00 PM: Kiosk B (>= 18:00) now also issues for 2026-12-03 -> shares sequence with Kiosk A (REG-002)!
        $dec2Evening = CarbonImmutable::parse('2026-12-02 19:00:00', 'Asia/Dhaka');
        $tokB2 = $issuance->issueKioskToken('kiosk-b', $this->reg->id, (string) Str::uuid(), $dec2Evening)['token'];
        $this->assertSame('2026-12-03', $tokB2->token_date);
        $this->assertSame('REG-002', $tokB2->token_no);

        // On 2026-12-02, Counter Call Next ONLY calls tokB (2026-12-02), NEVER future-dated tokA/tokB2 (2026-12-03)!
        $queue->openCounter($this->op1, $dec2Evening);
        $call1 = $queue->callNext($this->op1, (string) Str::uuid(), $dec2Evening);
        $this->assertSame($tokB->id, $call1->id);
        $queue->complete($this->op1, $call1->id, (string) Str::uuid(), $dec2Evening->addMinute());

        $call2 = $queue->callNext($this->op1, (string) Str::uuid(), $dec2Evening->addMinutes(2));
        $this->assertNull($call2);

        // On 2026-12-03, future tokens become eligible in FIFO order (tokA then tokB2)!
        $dec3 = CarbonImmutable::parse('2026-12-03 08:00:00', 'Asia/Dhaka');
        $callDec3First = $queue->callNext($this->op1, (string) Str::uuid(), $dec3);
        $this->assertSame($tokA->id, $callDec3First->id);
    }

    public function test_kiosk_ui_automatically_reflects_open_closed_and_service_date_and_dashboard_counts(): void
    {
        $kiosk = Issuer::create([
            'name' => 'Timed Kiosk',
            'slug' => 'timed',
            'is_active' => true,
            'token_cutoff_time' => '06:00:00',
            'work_start_time' => '08:00:00',
            'work_end_time' => '17:00:00',
            'is_24_hours' => false,
        ]);
        $kiosk->services()->sync([$this->reg->id]);

        // Freeze time inside working hours after 06:00 cutoff -> open, service date = tomorrow
        $this->travelTo(CarbonImmutable::parse('2026-12-02 09:00:00', 'Asia/Dhaka'));

        Livewire::test(SelfServiceKiosk::class, ['slug' => 'timed'])
            ->assertSee('Token Service Date: 03 December 2026')
            ->assertSee('Registration')
            ->call('selectAndIssue', $this->reg->id)
            ->assertSet('issuedReceipt.token_no', 'REG-001')
            ->assertSet('issuedReceipt.service_date_formatted', '03 Dec 2026');

        // Dashboard on 2026-12-02 shows 1 actually issued today and 1 advance-issued for future date
        $this->actingAs($this->admin);
        Livewire::test(Dashboard::class)
            ->assertViewHas('issuedOnSelectedDateCount', 1)
            ->assertViewHas('advanceFutureCount', 1);

        // Advance time past closing (17:00) -> kiosk renders Closed without manual code change
        $this->travelTo(CarbonImmutable::parse('2026-12-02 17:05:00', 'Asia/Dhaka'));

        Livewire::test(SelfServiceKiosk::class, ['slug' => 'timed'])
            ->assertSee('Token Issuing Closed')
            ->assertSee('বর্তমানে টোকেন প্রদান বন্ধ রয়েছে')
            ->assertDontSee('Select your desired service');

        $this->travelBack();
    }
}
