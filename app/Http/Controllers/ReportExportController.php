<?php

namespace App\Http\Controllers;

use App\Services\ReportQueryService;
use App\Support\CsvExporter;
use App\Support\TqmsTime;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    public function dailyCsv(Request $request, ReportQueryService $reports): StreamedResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $filters = $request->only(['date_from', 'date_to', 'category_id', 'service_id', 'issuer_id']);
        $rows = $reports->dailySummary($filters)->map(fn ($r) => [
            $r->token_date,
            $r->category_name,
            $r->token_prefix,
            $r->service_name,
            $r->total_issued,
            $r->waiting_count,
            $r->called_count,
            $r->completed_count,
            $r->skipped_count,
            $r->cancelled_count,
        ]);

        return CsvExporter::stream(
            'daily-token-summary-'.TqmsTime::todayDate().'.csv',
            ['Business Date', 'Category', 'Prefix', 'Service', 'Total Issued', 'Waiting', 'Called', 'Completed', 'Skipped', 'Cancelled'],
            $rows
        );
    }

    public function tokensCsv(Request $request, ReportQueryService $reports): StreamedResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $filters = $request->only([
            'date_from',
            'date_to',
            'issued_date_from',
            'issued_date_to',
            'category_id',
            'service_id',
            'issuer_id',
            'counter_id',
            'status',
            'only_prior_day_unresolved',
        ]);
        $filters['only_prior_day_unresolved'] = $request->boolean('only_prior_day_unresolved');

        $query = $reports->tokenDetailsQuery($filters);

        $rows = (function () use ($query) {
            foreach ($query->cursor() as $tok) {
                $recentCounter = $tok->counter?->code
                    ?? $tok->events->first()?->counter?->code
                    ?? '';

                yield [
                    $tok->token_date,
                    $tok->token_no,
                    $tok->service?->name,
                    $tok->issuer?->name,
                    $tok->issuedBy?->name ?? 'Self-Service Kiosk',
                    $tok->status->value,
                    $recentCounter,
                    TqmsTime::formatLocal($tok->issued_at, 'Y-m-d H:i:s'),
                    TqmsTime::formatLocal($tok->first_called_at, 'Y-m-d H:i:s'),
                    TqmsTime::formatLocal($tok->called_at, 'Y-m-d H:i:s'),
                    TqmsTime::formatLocal($tok->completed_at, 'Y-m-d H:i:s'),
                ];
            }
        })();

        return CsvExporter::stream(
            'token-details-'.TqmsTime::todayDate().'.csv',
            ['Business Date', 'Token No', 'Service', 'Issuer', 'Issued By', 'Status', 'Most Recent Counter', 'Issued At (Dhaka)', 'First Call At (Dhaka)', 'Latest Call At (Dhaka)', 'Completed At (Dhaka)'],
            $rows
        );
    }

    public function countersCsv(Request $request, ReportQueryService $reports): StreamedResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $filters = $request->only(['date_from', 'date_to', 'category_id', 'service_id', 'counter_id']);
        $rows = $reports->counterPerformance($filters)->map(fn (array $r) => [
            $r['completion_date'],
            $r['counter_code'],
            $r['counter_name'],
            $r['completed_count'],
            $r['avg_wait_seconds'] !== null ? TqmsTime::formatDuration($r['avg_wait_seconds']) : '—',
            $r['avg_wait_seconds'] ?? '',
            $r['avg_service_seconds'] !== null ? TqmsTime::formatDuration($r['avg_service_seconds']) : '—',
            $r['avg_service_seconds'] ?? '',
        ]);

        return CsvExporter::stream(
            'counter-performance-'.TqmsTime::todayDate().'.csv',
            ['Completion Date (Dhaka)', 'Counter Code', 'Counter Name', 'Completed Count', 'Avg First-Call Wait', 'Avg First-Call Wait (sec)', 'Avg Service Duration', 'Avg Service Duration (sec)'],
            $rows
        );
    }
}
