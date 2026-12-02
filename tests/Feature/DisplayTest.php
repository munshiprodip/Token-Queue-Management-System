<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Counter;
use App\Models\Issuer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\QueueService;
use App\Services\TokenIssuanceService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DisplayTest extends TestCase
{
    use RefreshDatabase;

    private Service $reg;

    private Service $xr;

    private Counter $c01;

    private Counter $c05;

    private Counter $c06;

    private User $issuerUser;

    private User $op1;

    private User $op5;

    protected function setUp(): void
    {
        parent::setUp();

        $cat = ServiceCategory::create(['name' => 'General', 'display_order' => 1, 'is_active' => true]);
        $this->reg = Service::create(['category_id' => $cat->id, 'name' => 'Registration', 'token_prefix' => 'REG', 'display_order' => 1, 'is_active' => true]);
        $this->xr = Service::create(['category_id' => $cat->id, 'name' => 'X-Ray', 'token_prefix' => 'XR', 'display_order' => 2, 'is_active' => true]);

        $issuer = Issuer::create(['name' => 'Main Issuer', 'is_active' => true, 'is_24_hours' => true, 'token_cutoff_time' => '23:59:59']);
        $issuer->services()->sync([$this->reg->id, $this->xr->id]);

        $this->c01 = Counter::create(['code' => 'C01', 'name' => 'Counter 1', 'is_active' => true]);
        $this->c01->services()->sync([$this->reg->id]);

        $this->c05 = Counter::create(['code' => 'C05', 'name' => 'Counter 5', 'is_active' => true]);
        $this->c05->services()->sync([$this->xr->id]);

        $this->c06 = Counter::create(['code' => 'C06', 'name' => 'Counter 6', 'is_active' => true]);
        $this->c06->services()->sync([$this->xr->id]);

        $this->issuerUser = User::create([
            'name' => 'Issuer',
            'username' => 'issuer',
            'password' => 'Secret123!',
            'role' => UserRole::ISSUER,
            'issuer_id' => $issuer->id,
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

        $this->op5 = User::create([
            'name' => 'Op 5',
            'username' => 'op5',
            'password' => 'Secret123!',
            'role' => UserRole::COUNTER_OPERATOR,
            'counter_id' => $this->c05->id,
            'is_active' => true,
        ]);
    }

    public function test_missing_or_invalid_scope_returns_safe_empty_view_and_422_poll(): void
    {
        $this->get('/display')
            ->assertOk()
            ->assertSee('No Valid Counters Configured');

        $this->get('/display?counters=INVALID')
            ->assertOk()
            ->assertSee('No Valid Counters Configured');

        $this->getJson('/display/poll')
            ->assertStatus(422)
            ->assertJson(['valid_scope' => false]);
    }

    public function test_display_poll_is_strictly_scoped_and_filters_completed_or_stale_events(): void
    {
        $issuance = app(TokenIssuanceService::class);
        $queue = app(QueueService::class);

        $now = CarbonImmutable::now('UTC');

        // Issue REG-001 (for C01, out of scope) and XR-001 (for C05, in scope)
        $issuance->issueToken($this->issuerUser, $this->reg->id, (string) Str::uuid(), $now);
        $xr1 = $issuance->issueToken($this->issuerUser, $this->xr->id, (string) Str::uuid(), $now)['token'];
        $xr2 = $issuance->issueToken($this->issuerUser, $this->xr->id, (string) Str::uuid(), $now->addSecond())['token'];

        $queue->openCounter($this->op1, $now);
        $queue->openCounter($this->op5, $now);

        $queue->callNext($this->op1, (string) Str::uuid(), $now);
        $queue->callNext($this->op5, (string) Str::uuid(), $now);
        $queue->recall($this->op5, $xr1->id, (string) Str::uuid(), $now->addSeconds(2));

        // Display scoped to C05,C06 should show XR-001 at C05 and NEVER show REG-001 or C01
        $res = $this->getJson('/display/poll?counters=c05,c06')
            ->assertOk()
            ->assertJson([
                'valid_scope' => true,
                'latest_call' => [
                    'token_no' => 'XR-001',
                    'counter_code' => 'C05',
                ],
            ]);

        $data = $res->json();
        $this->assertCount(2, $data['counters']);
        $this->assertSame(['C05', 'C06'], array_column($data['counters'], 'counter_code'));
        $this->assertCount(2, $data['events']); // CALL + RECALL for XR-001

        // Complete XR-001 -> its CALL/RECALL events must no longer be returned as live announcements
        $queue->complete($this->op5, $xr1->id, (string) Str::uuid(), $now->addSeconds(5));

        $resAfterComplete = $this->getJson('/display/poll?counters=C05,C06')->assertOk()->json();
        $this->assertNull($resAfterComplete['latest_call']);
        $this->assertCount(0, $resAfterComplete['events']);

        // Call XR-002 with an old timestamp (> 60s ago) -> snapshot shows XR-002, but events exclude >60s old call
        $oldCallTime = $now->subSeconds(120);
        $queue->callNext($this->op5, (string) Str::uuid(), $oldCallTime);
        $resOld = $this->getJson('/display/poll?counters=C05,C06')->assertOk()->json();
        $this->assertSame('XR-002', $resOld['latest_call']['token_no']);
        $this->assertCount(0, $resOld['events']);
    }
}
