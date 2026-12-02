<?php

namespace Tests\Feature;

use App\Enums\TokenEventType;
use App\Enums\TokenStatus;
use App\Enums\UserRole;
use App\Models\Counter;
use App\Models\Issuer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Token;
use App\Models\TokenEvent;
use App\Models\User;
use App\Services\QueueService;
use App\Services\TokenIssuanceService;
use App\Support\TqmsTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CounterQueueTest extends TestCase
{
    use RefreshDatabase;

    private Service $reg;

    private Service $opd;

    private Service $xr;

    private Issuer $issuer;

    private Counter $c01;

    private Counter $c02;

    private User $admin;

    private User $issuerUser;

    private User $op1;

    private User $op1Shift2;

    private User $op2;

    protected function setUp(): void
    {
        parent::setUp();

        $cat = ServiceCategory::create(['name' => 'OPD', 'display_order' => 1, 'is_active' => true]);
        $this->reg = Service::create(['category_id' => $cat->id, 'name' => 'Registration', 'token_prefix' => 'REG', 'display_order' => 1, 'is_active' => true]);
        $this->opd = Service::create(['category_id' => $cat->id, 'name' => 'OPD Billing', 'token_prefix' => 'OPD', 'display_order' => 2, 'is_active' => true]);
        $this->xr = Service::create(['category_id' => $cat->id, 'name' => 'X-Ray', 'token_prefix' => 'XR', 'display_order' => 3, 'is_active' => true]);

        $this->issuer = Issuer::create(['name' => 'Main Issuer', 'is_active' => true, 'is_24_hours' => true, 'token_cutoff_time' => '23:59:59']);
        $this->issuer->services()->sync([$this->reg->id, $this->opd->id, $this->xr->id]);

        $this->c01 = Counter::create(['code' => 'C01', 'name' => 'Counter 1', 'is_active' => true]);
        $this->c01->services()->sync([$this->reg->id, $this->opd->id]);

        $this->c02 = Counter::create(['code' => 'C02', 'name' => 'Counter 2', 'is_active' => true]);
        $this->c02->services()->sync([$this->reg->id]);

        $c05 = Counter::create(['code' => 'C05', 'name' => 'Counter 5', 'is_active' => true]);
        $c05->services()->sync([$this->xr->id]);

        $this->admin = User::create([
            'name' => 'Admin',
            'username' => 'admin',
            'password' => 'Secret123!',
            'role' => UserRole::ADMIN,
            'is_active' => true,
        ]);

        $this->issuerUser = User::create([
            'name' => 'Issuer',
            'username' => 'issuer',
            'password' => 'Secret123!',
            'role' => UserRole::ISSUER,
            'issuer_id' => $this->issuer->id,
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

        $this->op1Shift2 = User::create([
            'name' => 'Op 1 Shift 2',
            'username' => 'op1s2',
            'password' => 'Secret123!',
            'role' => UserRole::COUNTER_OPERATOR,
            'counter_id' => $this->c01->id,
            'is_active' => true,
        ]);

        $this->op2 = User::create([
            'name' => 'Op 2',
            'username' => 'op2',
            'password' => 'Secret123!',
            'role' => UserRole::COUNTER_OPERATOR,
            'counter_id' => $this->c02->id,
            'is_active' => true,
        ]);
    }

    public function test_single_owner_per_counter_and_session_restore(): void
    {
        $queue = app(QueueService::class);

        $opened = $queue->openCounter($this->op1);
        $this->assertTrue($opened->is_open);
        $this->assertSame($this->op1->id, $opened->operator_user_id);

        // Same operator restoring session succeeds
        $restored = $queue->openCounter($this->op1);
        $this->assertSame($this->op1->id, $restored->operator_user_id);

        // Second operator assigned to same counter cannot open or mutate
        $this->expectException(ValidationException::class);
        $queue->openCounter($this->op1Shift2);
    }

    public function test_fifo_call_next_across_eligible_services_and_complete_skip_requeue(): void
    {
        $issuance = app(TokenIssuanceService::class);
        $queue = app(QueueService::class);

        $t0 = CarbonImmutable::parse('2026-12-01 09:00:00', 'Asia/Dhaka');
        $xr1 = $issuance->issueToken($this->issuerUser, $this->xr->id, (string) Str::uuid(), $t0)['token'];
        $reg1 = $issuance->issueToken($this->issuerUser, $this->reg->id, (string) Str::uuid(), $t0->addSeconds(5))['token'];
        $opd1 = $issuance->issueToken($this->issuerUser, $this->opd->id, (string) Str::uuid(), $t0->addSeconds(10))['token'];
        $reg2 = $issuance->issueToken($this->issuerUser, $this->reg->id, (string) Str::uuid(), $t0->addSeconds(15))['token'];

        $queue->openCounter($this->op1);
        $queue->openCounter($this->op2);

        // C01 serves REG and OPD; XR is skipped because C01 is not eligible for XR. Oldest eligible is REG-001.
        $called1 = $queue->callNext($this->op1, (string) Str::uuid(), $t0->addSeconds(20));
        $this->assertSame($reg1->id, $called1->id);
        $this->assertSame(TokenStatus::CALLED, $called1->status);
        $this->assertSame($this->c01->id, $called1->counter_id);

        // Cannot call another token while C01 has an active CALLED token
        try {
            $queue->callNext($this->op1, (string) Str::uuid(), $t0->addSeconds(25));
            $this->fail('Expected conflict when counter already has CALLED token.');
        } catch (ValidationException) {
        }

        // Recall logs RECALL event without changing called_at or first_called_at
        $recallKey = (string) Str::uuid();
        $recalled = $queue->recall($this->op1, $reg1->id, $recallKey, $t0->addSeconds(30));
        $this->assertEquals($called1->called_at, $recalled->called_at);
        // Same recall key retry adds no extra event
        $queue->recall($this->op1, $reg1->id, $recallKey, $t0->addSeconds(32));
        $this->assertSame(1, TokenEvent::where('token_id', $reg1->id)->where('event_type', TokenEventType::RECALL->value)->count());

        // Cannot close counter while CALLED token is active
        try {
            $queue->closeCounter($this->op1);
            $this->fail('Expected ValidationException when closing counter with active token.');
        } catch (ValidationException) {
        }

        // Skip REG-001 -> releases C01, keeps counter_id on token for history
        $skipped = $queue->skip($this->op1, $reg1->id, (string) Str::uuid(), $t0->addSeconds(40));
        $this->assertSame(TokenStatus::SKIPPED, $skipped->status);
        $this->assertSame($this->c01->id, $skipped->counter_id);

        // C01 calls next -> OPD-001
        $called2 = $queue->callNext($this->op1, (string) Str::uuid(), $t0->addSeconds(45));
        $this->assertSame($opd1->id, $called2->id);

        // C02 (eligible for REG) requeues REG-001 (skipped at C01) -> moves to end of queue after REG-002
        $requeued = $queue->requeueSkipped($this->op2, $reg1->id, (string) Str::uuid(), $t0->addSeconds(50));
        $this->assertSame(TokenStatus::WAITING, $requeued->status);
        $this->assertNull($requeued->counter_id);
        $this->assertNotNull($requeued->first_called_at);

        // C02 calls next -> gets REG-002 (older queued_at than requeued REG-001)
        $c2Call1 = $queue->callNext($this->op2, (string) Str::uuid(), $t0->addSeconds(55));
        $this->assertSame($reg2->id, $c2Call1->id);

        // Complete both and close counters
        $queue->complete($this->op1, $opd1->id, (string) Str::uuid(), $t0->addSeconds(60));
        $queue->complete($this->op2, $reg2->id, (string) Str::uuid(), $t0->addSeconds(65));

        $queue->closeCounter($this->op1);
        $queue->closeCounter($this->op2);
        $this->assertFalse($this->c01->fresh()->is_open);
    }

    public function test_logout_closes_idle_counter_and_blocks_active_token(): void
    {
        $issuance = app(TokenIssuanceService::class);
        $queue = app(QueueService::class);

        $now = CarbonImmutable::now('Asia/Dhaka');
        $reg1 = $issuance->issueToken($this->issuerUser, $this->reg->id, (string) Str::uuid(), $now)['token'];

        $queue->openCounter($this->op1);

        // Idle logout closes counter
        $this->actingAs($this->op1)->post('/logout')->assertRedirect(route('login'));
        $this->assertFalse($this->c01->fresh()->is_open);

        // Re-login, open, call token, then logout should be blocked
        $queue->openCounter($this->op1);
        $queue->callNext($this->op1, (string) Str::uuid(), $now);

        $this->actingAs($this->op1)
            ->post('/logout')
            ->assertRedirect(route('counter.queue'))
            ->assertSessionHas('error');

        $this->assertTrue($this->c01->fresh()->is_open);
        $this->assertSame($this->op1->id, $this->c01->fresh()->operator_user_id);
    }

    public function test_prior_day_tokens_policy_and_admin_recovery(): void
    {
        $issuance = app(TokenIssuanceService::class);
        $queue = app(QueueService::class);

        $yesterday = CarbonImmutable::parse('2026-11-30 15:00:00', 'Asia/Dhaka');
        $today = CarbonImmutable::parse('2026-12-01 09:00:00', 'Asia/Dhaka');

        $oldWait = $issuance->issueToken($this->issuerUser, $this->reg->id, (string) Str::uuid(), $yesterday)['token'];
        $oldCall = $issuance->issueToken($this->issuerUser, $this->reg->id, (string) Str::uuid(), $yesterday->addMinute())['token'];

        $queue->openCounter($this->op1, $yesterday);
        $queue->callNext($this->op1, (string) Str::uuid(), $yesterday->addMinutes(2)); // claims oldWait

        // Today: oldCall (still WAITING from yesterday) is NOT auto-called
        $queue->openCounter($this->op2, $today);
        $nothingToday = $queue->callNext($this->op2, (string) Str::uuid(), $today);
        $this->assertNull($nothingToday);

        // Operator CAN still complete yesterday's already-CALLED token
        $completedOld = $queue->complete($this->op1, $oldWait->id, (string) Str::uuid(), $today);
        $this->assertSame(TokenStatus::COMPLETED, $completedOld->status);

        // Admin can cancel prior-day WAITING token with reason
        $cancelledOld = $queue->adminCancelPriorDayToken($this->admin, $oldCall->id, 'Unclaimed prior-day token', $today);
        $this->assertSame(TokenStatus::CANCELLED, $cancelledOld->status);

        // Admin recovery of stranded CALLED token
        $todayTok = $issuance->issueToken($this->issuerUser, $this->reg->id, (string) Str::uuid(), $today)['token'];
        $queue->callNext($this->op2, (string) Str::uuid(), $today->addMinute());

        $recovered = $queue->adminResolveStrandedCalledToken(
            $this->admin,
            $todayTok->id,
            TokenStatus::SKIPPED,
            'Operator left workstation without closing',
            true,
            $today->addMinutes(5)
        );

        $this->assertSame(TokenStatus::SKIPPED, $recovered->status);
        $this->assertFalse($this->c02->fresh()->is_open);
        $this->assertNull($this->c02->fresh()->operator_user_id);
    }

    public function test_database_constraint_prevents_two_called_tokens_on_same_counter(): void
    {
        $now = TqmsTime::nowUtc();
        $today = TqmsTime::todayDate($now);

        Token::create([
            'token_date' => $today,
            'token_no' => 'REG-001',
            'serial_no' => 1,
            'service_id' => $this->reg->id,
            'issuer_id' => $this->issuer->id,
            'counter_id' => $this->c01->id,
            'status' => TokenStatus::CALLED,
            'issued_by' => $this->issuerUser->id,
            'issued_at' => $now,
            'queued_at' => $now,
            'last_updated_by' => $this->op1->id,
            'last_updated_at' => $now,
            'issue_request_key' => (string) Str::uuid(),
        ]);

        $this->expectException(QueryException::class);

        Token::create([
            'token_date' => $today,
            'token_no' => 'REG-002',
            'serial_no' => 2,
            'service_id' => $this->reg->id,
            'issuer_id' => $this->issuer->id,
            'counter_id' => $this->c01->id,
            'status' => TokenStatus::CALLED,
            'issued_by' => $this->issuerUser->id,
            'issued_at' => $now,
            'queued_at' => $now,
            'last_updated_by' => $this->op1->id,
            'last_updated_at' => $now,
            'issue_request_key' => (string) Str::uuid(),
        ]);
    }

    public function test_complete_and_call_next_atomically_completes_and_claims_next_or_handles_empty_queue(): void
    {
        $issuance = app(TokenIssuanceService::class);
        $queue = app(QueueService::class);

        $t0 = CarbonImmutable::parse('2026-12-01 10:00:00', 'Asia/Dhaka');
        $tok1 = $issuance->issueToken($this->issuerUser, $this->reg->id, (string) Str::uuid(), $t0)['token'];
        $tok2 = $issuance->issueToken($this->issuerUser, $this->reg->id, (string) Str::uuid(), $t0->addSeconds(5))['token'];

        $queue->openCounter($this->op1, $t0);
        $queue->callNext($this->op1, (string) Str::uuid(), $t0->addSeconds(10));

        // Complete tok1 and call tok2 in one atomic action
        $key = (string) Str::uuid();
        $res = $queue->completeAndCallNext($this->op1, $tok1->id, $key, $t0->addSeconds(20));

        $this->assertSame(TokenStatus::COMPLETED, $res['completed']->status);
        $this->assertSame($tok2->id, $res['next']->id);
        $this->assertSame(TokenStatus::CALLED, $res['next']->status);

        // Idempotent retry with same key returns same result without skipping tok2
        $retry = $queue->completeAndCallNext($this->op1, $tok1->id, $key, $t0->addSeconds(22));
        $this->assertSame($tok1->id, $retry['completed']->id);
        $this->assertSame($tok2->id, $retry['next']->id);

        // Complete tok2 when queue is empty -> tok2 is completed, next is null
        $emptyRes = $queue->completeAndCallNext($this->op1, $tok2->id, (string) Str::uuid(), $t0->addSeconds(30));
        $this->assertSame(TokenStatus::COMPLETED, $emptyRes['completed']->status);
        $this->assertNull($emptyRes['next']);
    }
}
