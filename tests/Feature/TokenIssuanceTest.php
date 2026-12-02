<?php

namespace Tests\Feature;

use App\Enums\TokenEventType;
use App\Enums\TokenStatus;
use App\Enums\UserRole;
use App\Livewire\Issuer\TokenIssuance;
use App\Models\Counter;
use App\Models\Issuer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Token;
use App\Models\TokenEvent;
use App\Models\TokenSequence;
use App\Models\User;
use App\Services\TokenIssuanceService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class TokenIssuanceTest extends TestCase
{
    use RefreshDatabase;

    private ServiceCategory $cat;

    private Service $reg;

    private Service $xr;

    private Issuer $issuer1;

    private Issuer $issuer2;

    private Counter $c01;

    private Counter $c05;

    private User $user1;

    private User $user2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cat = ServiceCategory::create(['name' => 'OPD', 'display_order' => 1, 'is_active' => true]);
        $this->reg = Service::create(['category_id' => $this->cat->id, 'name' => 'Registration', 'token_prefix' => 'REG', 'display_order' => 1, 'is_active' => true]);
        $this->xr = Service::create(['category_id' => $this->cat->id, 'name' => 'X-Ray', 'token_prefix' => 'XR', 'display_order' => 2, 'is_active' => true]);

        $this->issuer1 = Issuer::create(['name' => 'OPD Issuer 1', 'location' => 'Lobby', 'is_active' => true, 'is_24_hours' => true]);
        $this->issuer1->services()->sync([$this->reg->id]);

        $this->issuer2 = Issuer::create(['name' => 'OPD Issuer 2', 'location' => 'Wing B', 'is_active' => true, 'is_24_hours' => true]);
        $this->issuer2->services()->sync([$this->reg->id, $this->xr->id]);

        $this->c01 = Counter::create(['code' => 'C01', 'name' => 'Counter 1', 'is_active' => true]);
        $this->c01->services()->sync([$this->reg->id]);

        $this->c05 = Counter::create(['code' => 'C05', 'name' => 'Counter 5', 'is_active' => true]);
        $this->c05->services()->sync([$this->xr->id]);

        $this->user1 = User::create([
            'name' => 'Issuer 1',
            'username' => 'issuer1',
            'password' => 'Secret123!',
            'role' => UserRole::ISSUER,
            'issuer_id' => $this->issuer1->id,
            'is_active' => true,
        ]);

        $this->user2 = User::create([
            'name' => 'Issuer 2',
            'username' => 'issuer2',
            'password' => 'Secret123!',
            'role' => UserRole::ISSUER,
            'issuer_id' => $this->issuer2->id,
            'is_active' => true,
        ]);
    }

    public function test_shared_service_sequence_across_issuers_and_independent_service_sequences(): void
    {
        $service = app(TokenIssuanceService::class);

        $r1 = $service->issueToken($this->user1, $this->reg->id, (string) Str::uuid());
        $r2 = $service->issueToken($this->user2, $this->reg->id, (string) Str::uuid());
        $x1 = $service->issueToken($this->user2, $this->xr->id, (string) Str::uuid());

        $this->assertSame('REG-001', $r1['token']->token_no);
        $this->assertSame('REG-002', $r2['token']->token_no);
        $this->assertSame('XR-001', $x1['token']->token_no);
        $this->assertSame(0, $r1['open_counters_count']);
    }

    public function test_serial_1000_does_not_truncate(): void
    {
        $serviceDate = \App\Support\IssuerSchedule::calculateServiceDate($this->user1->issuer);
        TokenSequence::create([
            'service_id' => $this->reg->id,
            'token_date' => $serviceDate,
            'last_serial' => 999,
        ]);

        $res = app(TokenIssuanceService::class)->issueToken($this->user1, $this->reg->id, (string) Str::uuid());

        $this->assertSame(1000, $res['token']->serial_no);
        $this->assertSame('REG-1000', $res['token']->token_no);
    }

    public function test_idempotent_request_key_returns_existing_token_and_rejects_mismatch(): void
    {
        $service = app(TokenIssuanceService::class);
        $key = (string) Str::uuid();

        $first = $service->issueToken($this->user1, $this->reg->id, $key);
        $retry = $service->issueToken($this->user1, $this->reg->id, $key);

        $this->assertFalse($first['reused']);
        $this->assertTrue($retry['reused']);
        $this->assertSame($first['token']->id, $retry['token']->id);
        $this->assertSame(1, Token::count());

        // Mismatched actor or service with same key must be rejected
        $this->expectException(ValidationException::class);
        $service->issueToken($this->user2, $this->reg->id, $key);
    }

    public function test_issuer_cannot_issue_unassigned_service_or_when_no_active_counter_exists(): void
    {
        $service = app(TokenIssuanceService::class);

        try {
            $service->issueToken($this->user1, $this->xr->id, (string) Str::uuid());
            $this->fail('Expected ValidationException for unassigned service.');
        } catch (ValidationException) {
            $this->assertSame(0, Token::count());
        }

        $this->c01->update(['is_active' => false]);

        try {
            $service->issueToken($this->user1, $this->reg->id, (string) Str::uuid());
            $this->fail('Expected ValidationException when no active counter exists.');
        } catch (ValidationException) {
            $this->assertSame(0, Token::count());
        }
    }

    public function test_reprint_and_print_authorization_and_cancellation_rules(): void
    {
        $this->actingAs($this->user1);

        $component = Livewire::test(TokenIssuance::class)
            ->call('selectService', $this->reg->id)
            ->call('issueAndPrint')
            ->assertHasNoErrors();

        $token = Token::firstOrFail();
        $this->assertSame('REG-001', $token->token_no);

        // Authorized issuer can open print receipt
        $this->get(route('issuer.tokens.print', $token))
            ->assertOk()
            ->assertSee('REG-001')
            ->assertSee('Registration');

        // Different issuer cannot open print receipt
        $this->actingAs($this->user2)
            ->get(route('issuer.tokens.print', $token))
            ->assertForbidden();

        // Reprint logs REPRINT event without changing number or status
        $this->actingAs($this->user1);
        $component->call('reprint', $token->id);
        $this->assertSame(1, Token::count());
        $this->assertDatabaseHas('tq_token_events', [
            'token_id' => $token->id,
            'event_type' => TokenEventType::REPRINT->value,
        ]);

        // Another issuer cannot cancel user1's waiting token
        $this->expectException(ValidationException::class);
        app(TokenIssuanceService::class)->cancelWaitingToken($this->user2, $token->id, 'Wrong desk');
    }

    public function test_issuer_can_cancel_own_waiting_token_and_number_is_not_reused(): void
    {
        $service = app(TokenIssuanceService::class);
        $t1 = $service->issueToken($this->user1, $this->reg->id, (string) Str::uuid())['token'];

        $cancelled = $service->cancelWaitingToken($this->user1, $t1->id, 'Patient left');
        $this->assertSame(TokenStatus::CANCELLED, $cancelled->status);
        $this->assertDatabaseHas('tq_token_events', [
            'token_id' => $t1->id,
            'event_type' => TokenEventType::CANCEL->value,
            'reason' => 'Patient left',
        ]);

        // Next issue is REG-002, never reusing REG-001
        $t2 = $service->issueToken($this->user1, $this->reg->id, (string) Str::uuid())['token'];
        $this->assertSame('REG-002', $t2->token_no);

        // Cannot cancel already cancelled token
        $this->expectException(ValidationException::class);
        $service->cancelWaitingToken($this->user1, $t1->id, 'Again');
    }

    public function test_dhaka_midnight_rollover_starts_new_daily_sequence(): void
    {
        $service = app(TokenIssuanceService::class);

        // 2026-12-01 05:59:30 Asia/Dhaka (before 06:00 AM cutoff) -> 2026-12-01
        $beforeCutoff = CarbonImmutable::parse('2026-12-01 05:59:30', 'Asia/Dhaka');
        // 2026-12-01 06:00:30 Asia/Dhaka (at/after 06:00 AM cutoff) -> 2026-12-02
        $afterCutoff = CarbonImmutable::parse('2026-12-01 06:00:30', 'Asia/Dhaka');

        $t1 = $service->issueToken($this->user1, $this->reg->id, (string) Str::uuid(), $beforeCutoff)['token'];
        $t2 = $service->issueToken($this->user1, $this->reg->id, (string) Str::uuid(), $afterCutoff)['token'];

        $this->assertSame('2026-12-01', $t1->token_date);
        $this->assertSame('REG-001', $t1->token_no);

        $this->assertSame('2026-12-02', $t2->token_date);
        $this->assertSame('REG-001', $t2->token_no);
    }

    public function test_simulated_failure_after_serial_allocation_rolls_back_sequence_and_retry_succeeds(): void
    {
        $service = app(TokenIssuanceService::class);
        $key = str_repeat('a', 64);

        // Simulate a failure right when Token::creating fires (after TokenSequence was incremented)
        Token::creating(function () {
            throw new \RuntimeException('Simulated DB failure before commit');
        });

        try {
            $service->issueToken($this->user1, $this->reg->id, $key);
            $this->fail('Expected RuntimeException from simulated failure.');
        } catch (\RuntimeException) {
        } finally {
            Token::flushEventListeners();
        }

        $this->assertSame(0, Token::count());
        $this->assertSame(0, TokenSequence::count());

        // Retry with same 64-char key succeeds cleanly as REG-001
        $retried = $service->issueToken($this->user1, $this->reg->id, $key);
        $this->assertSame('REG-001', $retried['token']->token_no);
        $this->assertSame(1, TokenSequence::where('service_id', $this->reg->id)->value('last_serial'));
    }
}
