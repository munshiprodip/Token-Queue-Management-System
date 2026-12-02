<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Counter;
use App\Models\Issuer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\QueueService;
use App\Services\ReportQueryService;
use App\Services\TokenIssuanceService;
use App\Support\CsvExporter;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReportsAndCsvTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_reports_and_timings_reconcile_with_seeded_lifecycle(): void
    {
        $cat = ServiceCategory::create(['name' => 'OPD', 'display_order' => 1, 'is_active' => true]);
        $reg = Service::create(['category_id' => $cat->id, 'name' => '=CMD|Registration', 'token_prefix' => 'REG', 'display_order' => 1, 'is_active' => true]);

        $issuer = Issuer::create(['name' => '+OPD Issuer', 'is_active' => true, 'is_24_hours' => true, 'token_cutoff_time' => '23:59:59']);
        $issuer->services()->sync([$reg->id]);

        $c01 = Counter::create(['code' => 'C01', 'name' => 'Counter 1', 'is_active' => true]);
        $c01->services()->sync([$reg->id]);

        $admin = User::create(['name' => 'Admin', 'username' => 'admin', 'password' => 'Secret123!', 'role' => UserRole::ADMIN, 'is_active' => true]);
        $issuerUser = User::create(['name' => 'Issuer', 'username' => 'issuer', 'password' => 'Secret123!', 'role' => UserRole::ISSUER, 'issuer_id' => $issuer->id, 'is_active' => true]);
        $op1 = User::create(['name' => 'Op 1', 'username' => 'op1', 'password' => 'Secret123!', 'role' => UserRole::COUNTER_OPERATOR, 'counter_id' => $c01->id, 'is_active' => true]);

        $issuance = app(TokenIssuanceService::class);
        $queue = app(QueueService::class);

        $t0 = CarbonImmutable::parse('2026-12-01 10:00:00', 'Asia/Dhaka');

        // Token 1: issued at t0, called at t0+60s, recalled at t0+90s, completed at t0+180s
        // First-call wait = 60s; Service duration = 180 - 60 = 120s (recall does NOT reset service duration)
        $tok1 = $issuance->issueToken($issuerUser, $reg->id, (string) Str::uuid(), $t0)['token'];
        // Token 2: issued at t0+10s, cancelled
        $tok2 = $issuance->issueToken($issuerUser, $reg->id, (string) Str::uuid(), $t0->addSeconds(10))['token'];

        $queue->openCounter($op1, $t0);
        $queue->callNext($op1, (string) Str::uuid(), $t0->addSeconds(60));
        $queue->recall($op1, $tok1->id, (string) Str::uuid(), $t0->addSeconds(90));
        $queue->complete($op1, $tok1->id, (string) Str::uuid(), $t0->addSeconds(180));
        $issuance->cancelWaitingToken($issuerUser, $tok2->id, 'No show');

        $reports = app(ReportQueryService::class);

        $daily = $reports->dailySummary(['date_from' => '2026-12-01', 'date_to' => '2026-12-01']);
        $this->assertCount(1, $daily);
        $this->assertSame(2, (int) $daily[0]->total_issued);
        $this->assertSame(1, (int) $daily[0]->completed_count);
        $this->assertSame(1, (int) $daily[0]->cancelled_count);
        $this->assertSame(0, (int) $daily[0]->waiting_count);

        $perf = $reports->counterPerformance(['date_from' => '2026-12-01', 'date_to' => '2026-12-01']);
        $this->assertCount(1, $perf);
        $this->assertSame(1, $perf[0]['completed_count']);
        $this->assertSame(60, $perf[0]['avg_wait_seconds']);
        $this->assertSame(120, $perf[0]['avg_service_seconds']);

        // Admin can access reports and CSVs
        $this->actingAs($admin);
        $this->get('/admin/dashboard')->assertOk();
        $this->get('/admin/reports/daily')->assertOk();
        $this->get('/admin/reports/tokens')->assertOk();
        $this->get('/admin/reports/counters')->assertOk();

        // CSV formula neutralization check
        $this->assertSame("'=SUM(A1:A2)", CsvExporter::sanitizeCell('=SUM(A1:A2)'));
        $this->assertSame("'+123", CsvExporter::sanitizeCell('+123'));
        $this->assertSame("'-123", CsvExporter::sanitizeCell('-123'));
        $this->assertSame("'@cmd", CsvExporter::sanitizeCell('@cmd'));

        $csvResponse = $this->get('/admin/reports/tokens/csv?date_from=2026-12-01&date_to=2026-12-01');
        $csvResponse->assertOk();
        $content = $csvResponse->streamedContent();
        $this->assertStringContainsString("'=CMD|Registration", $content);
        $this->assertStringContainsString("'+OPD Issuer", $content);

        // Non-admin denied on reports and CSV exports
        $this->actingAs($issuerUser);
        $this->get('/admin/reports/daily')->assertForbidden();
        $this->get('/admin/reports/daily/csv')->assertForbidden();
        $this->get('/admin/reports/tokens/csv')->assertForbidden();
        $this->get('/admin/reports/counters/csv')->assertForbidden();
    }
}
