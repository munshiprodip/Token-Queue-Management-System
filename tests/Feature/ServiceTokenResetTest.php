<?php

namespace Tests\Feature;

use App\Enums\TokenEventType;
use App\Enums\TokenStatus;
use App\Enums\UserRole;
use App\Livewire\Admin\ServiceTokenResetManager;
use App\Models\Counter;
use App\Models\Issuer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceTokenReset;
use App\Models\Token;
use App\Models\TokenSequence;
use App\Models\User;
use App\Services\QueueService;
use App\Services\ServiceTokenResetService;
use App\Services\TokenIssuanceService;
use App\Support\TqmsTime;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class ServiceTokenResetTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private Service $reg;

    private Service $xr;

    private Issuer $issuer;

    private Counter $c01;

    private Counter $c05;

    protected function setUp(): void
    {
        parent::setUp();

        $cat = ServiceCategory::create(['name' => 'General', 'display_order' => 1, 'is_active' => true]);
        $this->reg = Service::create(['category_id' => $cat->id, 'name' => 'Registration', 'token_prefix' => 'REG', 'display_order' => 1, 'is_active' => true]);
        $this->xr = Service::create(['category_id' => $cat->id, 'name' => 'X-Ray', 'token_prefix' => 'XR', 'display_order' => 2, 'is_active' => true]);

        $this->issuer = Issuer::create([
            'name' => 'Main Kiosk',
            'slug' => 'main',
            'is_active' => true,
            'is_24_hours' => true,
            'token_cutoff_time' => '23:59:59',
        ]);
        $this->issuer->services()->sync([$this->reg->id, $this->xr->id]);

        $this->c01 = Counter::create(['code' => 'C01', 'name' => 'Counter 1', 'is_active' => true]);
        $this->c01->services()->sync([$this->reg->id]);

        $this->c05 = Counter::create(['code' => 'C05', 'name' => 'Counter 5', 'is_active' => true]);
        $this->c05->services()->sync([$this->xr->id]);

        $this->admin = User::create([
            'name' => 'Admin',
            'username' => 'admin',
            'password' => 'Secret123!',
            'role' => UserRole::ADMIN,
            'is_active' => true,
        ]);

        $this->operator = User::create([
            'name' => 'Operator 1',
            'username' => 'op1',
            'password' => 'Secret123!',
            'role' => UserRole::COUNTER_OPERATOR,
            'counter_id' => $this->c01->id,
            'is_active' => true,
        ]);
    }

    public function test_unauthorized_users_cannot_access_service_token_reset(): void
    {
        $this->get('/admin/reports/reset-service-tokens')->assertRedirect(route('login'));

        $this->actingAs($this->operator);
        $this->get('/admin/reports/reset-service-tokens')->assertForbidden();
        Livewire::test(ServiceTokenResetManager::class)->assertForbidden();
    }

    public function test_reset_waiting_queue_cancels_waiting_and_skipped_only_and_preserves_sequence_other_services_and_dates(): void
    {
        $issuance = app(TokenIssuanceService::class);
        $queue = app(QueueService::class);
        $resetService = app(ServiceTokenResetService::class);

        $now = CarbonImmutable::parse('2026-12-03 10:00:00', 'Asia/Dhaka');
        CarbonImmutable::setTestNow($now->utc());

        try {
            $today = TqmsTime::todayDate($now);
            $tomorrow = $now->addDay()->toDateString();

            // Issue 4 REG tokens today: REG-001 (COMPLETED), REG-002 (SKIPPED), REG-003 (WAITING), REG-004 (CALLED -> blocks reset)
            $r1 = $issuance->issueKioskToken('main', $this->reg->id, (string) Str::uuid(), $now)['token'];
            $r2 = $issuance->issueKioskToken('main', $this->reg->id, (string) Str::uuid(), $now->addSecond())['token'];
            $r3 = $issuance->issueKioskToken('main', $this->reg->id, (string) Str::uuid(), $now->addSeconds(2))['token'];
            $r4 = $issuance->issueKioskToken('main', $this->reg->id, (string) Str::uuid(), $now->addSeconds(3))['token'];

            // Issue XR-001 today (other service, must remain untouched)
            $x1 = $issuance->issueKioskToken('main', $this->xr->id, (string) Str::uuid(), $now)['token'];

            // Issue tomorrow's advance REG token (other service date, must remain untouched)
            $this->issuer->update(['token_cutoff_time' => '09:00:00']);
            $advReg = $issuance->issueKioskToken('main', $this->reg->id, (string) Str::uuid(), $now)['token'];
            $this->assertSame($tomorrow, $advReg->token_date);

            $queue->openCounter($this->operator, $now);
            $queue->callNext($this->operator, (string) Str::uuid(), $now->addSeconds(10));
            $queue->complete($this->operator, $r1->id, (string) Str::uuid(), $now->addSeconds(20));

            $queue->callNext($this->operator, (string) Str::uuid(), $now->addSeconds(30));
            $queue->skip($this->operator, $r2->id, (string) Str::uuid(), $now->addSeconds(40));

            // Call r3 so it is actively CALLED -> reset must be blocked!
            $queue->callNext($this->operator, (string) Str::uuid(), $now->addSeconds(50));

            try {
                $resetService->executeReset($this->admin, [
                    'service_id' => $this->reg->id,
                    'token_date' => $today,
                    'reset_type' => ServiceTokenResetService::TYPE_WAITING_QUEUE,
                    'reason' => 'Blocked while called',
                    'request_key' => (string) Str::uuid(),
                ], $now);
                $this->fail('Expected ValidationException when CALLED token exists.');
            } catch (ValidationException) {
                $this->assertSame(TokenStatus::WAITING, $r4->fresh()->status);
            }

            // Complete r3 so no CALLED tokens remain; r2 (SKIPPED) and r4 (WAITING) should be cancelled
            $queue->complete($this->operator, $r3->id, (string) Str::uuid(), $now->addSeconds(60));

            $summary = $resetService->summarizeScope($this->reg->id, $today);
            $this->assertSame(4, $summary['total_issued']);
            $this->assertSame(1, $summary['waiting_count']);
            $this->assertSame(1, $summary['skipped_count']);
            $this->assertSame(2, $summary['completed_count']);
            $this->assertSame(4, $summary['current_sequence']);

            $reqKey = (string) Str::uuid();
            $resetRecord = $resetService->executeReset($this->admin, [
                'service_id' => $this->reg->id,
                'token_date' => $today,
                'reset_type' => ServiceTokenResetService::TYPE_WAITING_QUEUE,
                'reason' => 'Shift end cleanup',
                'request_key' => $reqKey,
                'expected_fingerprint' => $summary['fingerprint'],
            ], $now);

            $this->assertSame(2, $resetRecord->affected_tokens_count);
            $this->assertSame(4, $resetRecord->previous_sequence);
            $this->assertSame(4, $resetRecord->new_sequence);

            $this->assertSame(TokenStatus::COMPLETED, $r1->fresh()->status);
            $this->assertSame(TokenStatus::CANCELLED, $r2->fresh()->status);
            $this->assertSame(TokenStatus::COMPLETED, $r3->fresh()->status);
            $this->assertSame(TokenStatus::CANCELLED, $r4->fresh()->status);

            // Other service & advance token remain WAITING
            $this->assertSame(TokenStatus::WAITING, $x1->fresh()->status);
            $this->assertSame(TokenStatus::WAITING, $advReg->fresh()->status);

            // CANCEL audit events recorded
            $this->assertDatabaseHas('tq_token_events', [
                'token_id' => $r4->id,
                'event_type' => TokenEventType::CANCEL->value,
                'reason' => 'Queue Reset: Shift end cleanup',
            ]);

            // Counter callNext finds empty queue (cancelled tokens removed from callable queue)
            $callResult = $queue->callNext($this->operator, (string) Str::uuid(), $now->addSeconds(70));
            $this->assertNull($callResult);

            // Next issued REG token today continues from sequence -> REG-005 (never reuses 001..004)
            $this->issuer->update(['token_cutoff_time' => '23:59:59']);
            $r5 = $issuance->issueKioskToken('main', $this->reg->id, (string) Str::uuid(), $now)['token'];
            $this->assertSame('REG-005', $r5->token_no);

            // Duplicate request_key is idempotent
            $dup = $resetService->executeReset($this->admin, [
                'service_id' => $this->reg->id,
                'token_date' => $today,
                'reset_type' => ServiceTokenResetService::TYPE_WAITING_QUEUE,
                'reason' => 'Shift end cleanup',
                'request_key' => $reqKey,
            ], $now);
            $this->assertSame($resetRecord->id, $dup->id);
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_sequence_reset_allowed_only_when_unused_and_historical_dates_blocked(): void
    {
        $resetService = app(ServiceTokenResetService::class);
        $issuance = app(TokenIssuanceService::class);

        $now = CarbonImmutable::parse('2026-12-03 10:00:00', 'Asia/Dhaka');
        $today = TqmsTime::todayDate($now);
        $yesterday = $now->subDay()->toDateString();

        // Historical date blocked
        try {
            $resetService->executeReset($this->admin, [
                'service_id' => $this->reg->id,
                'token_date' => $yesterday,
                'reset_type' => ServiceTokenResetService::TYPE_TOKEN_SEQUENCE,
                'reason' => 'Historical test',
                'request_key' => (string) Str::uuid(),
            ], $now);
            $this->fail('Expected ValidationException for historical date.');
        } catch (ValidationException) {
            $this->assertSame(0, ServiceTokenReset::count());
        }

        // Unused date with sequence row (e.g. last_serial = 5, 0 tokens) -> resets to 0, next token starts 001
        TokenSequence::create([
            'service_id' => $this->reg->id,
            'token_date' => $today,
            'last_serial' => 5,
        ]);

        $record = $resetService->executeReset($this->admin, [
            'service_id' => $this->reg->id,
            'token_date' => $today,
            'reset_type' => ServiceTokenResetService::TYPE_TOKEN_SEQUENCE,
            'reason' => 'Reset unused pre-allocated sequence',
            'request_key' => (string) Str::uuid(),
        ], $now);

        $this->assertSame(5, $record->previous_sequence);
        $this->assertSame(0, $record->new_sequence);

        $first = $issuance->issueKioskToken('main', $this->reg->id, (string) Str::uuid(), $now)['token'];
        $this->assertSame('REG-001', $first->token_no);

        // Once a token exists, sequence reset is blocked even if cancelled
        try {
            $resetService->executeReset($this->admin, [
                'service_id' => $this->reg->id,
                'token_date' => $today,
                'reset_type' => ServiceTokenResetService::TYPE_TOKEN_SEQUENCE,
                'reason' => 'Should fail',
                'request_key' => (string) Str::uuid(),
            ], $now);
            $this->fail('Expected ValidationException when tokens already exist.');
        } catch (ValidationException) {
            $this->assertSame(1, TokenSequence::where('service_id', $this->reg->id)->value('last_serial'));
        }
    }

    public function test_stale_fingerprint_rejected_and_failure_rolls_back_atomically(): void
    {
        $resetService = app(ServiceTokenResetService::class);
        $issuance = app(TokenIssuanceService::class);

        $now = CarbonImmutable::parse('2026-12-03 10:00:00', 'Asia/Dhaka');
        $today = TqmsTime::todayDate($now);

        $t1 = $issuance->issueKioskToken('main', $this->reg->id, (string) Str::uuid(), $now)['token'];

        // Stale fingerprint rejected
        try {
            $resetService->executeReset($this->admin, [
                'service_id' => $this->reg->id,
                'token_date' => $today,
                'reset_type' => ServiceTokenResetService::TYPE_WAITING_QUEUE,
                'reason' => 'Stale test',
                'request_key' => (string) Str::uuid(),
                'expected_fingerprint' => 'stale-fingerprint-hash',
            ], $now);
            $this->fail('Expected ValidationException for stale fingerprint.');
        } catch (ValidationException) {
            $this->assertSame(TokenStatus::WAITING, $t1->fresh()->status);
        }

        // Simulated DB failure during ServiceTokenReset::creating rolls back token cancellation
        ServiceTokenReset::creating(function () {
            throw new \RuntimeException('Simulated audit failure');
        });

        try {
            $resetService->executeReset($this->admin, [
                'service_id' => $this->reg->id,
                'token_date' => $today,
                'reset_type' => ServiceTokenResetService::TYPE_WAITING_QUEUE,
                'reason' => 'Rollback test',
                'request_key' => (string) Str::uuid(),
            ], $now);
            $this->fail('Expected RuntimeException.');
        } catch (\RuntimeException) {
        } finally {
            ServiceTokenReset::flushEventListeners();
        }

        $this->assertSame(TokenStatus::WAITING, $t1->fresh()->status);
        $this->assertSame(0, ServiceTokenReset::count());
    }

    public function test_livewire_reset_workflow_and_audit_history_rendering(): void
    {
        $issuance = app(TokenIssuanceService::class);
        $now = CarbonImmutable::parse('2026-12-03 10:00:00', 'Asia/Dhaka');
        CarbonImmutable::setTestNow($now->utc());

        try {
            $issuance->issueKioskToken('main', $this->reg->id, (string) Str::uuid(), $now);

            $this->actingAs($this->admin);

            Livewire::test(ServiceTokenResetManager::class)
                ->set('service_id', (string) $this->reg->id)
                ->set('token_date', TqmsTime::todayDate($now))
                ->set('reset_type', ServiceTokenResetService::TYPE_WAITING_QUEUE)
                ->set('reason', 'Livewire UI reset test')
                ->set('confirmed', true)
                ->call('promptConfirmation')
                ->assertSet('showConfirmModal', true)
                ->call('executeReset')
                ->assertSet('showConfirmModal', false)
                ->assertSee('Livewire UI reset test');
        } finally {
            CarbonImmutable::setTestNow();
        }
    }
}
