<?php

namespace App\Services;

use App\Enums\TokenStatus;
use App\Models\Token;
use App\Support\TqmsTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportQueryService
{
    /**
     * @param  array{date_from?: string, date_to?: string, category_id?: int|string|null, service_id?: int|string|null, issuer_id?: int|string|null}  $filters
     * @return Collection<int, object>
     */
    public function dailySummary(array $filters): Collection
    {
        $query = DB::table('tq_tokens as t')
            ->join('tq_services as s', 's.id', '=', 't.service_id')
            ->join('tq_service_categories as c', 'c.id', '=', 's.category_id')
            ->selectRaw('
                t.token_date,
                t.service_id,
                s.name as service_name,
                s.token_prefix,
                c.name as category_name,
                COUNT(*) as total_issued,
                SUM(CASE WHEN t.status = ? THEN 1 ELSE 0 END) as waiting_count,
                SUM(CASE WHEN t.status = ? THEN 1 ELSE 0 END) as called_count,
                SUM(CASE WHEN t.status = ? THEN 1 ELSE 0 END) as completed_count,
                SUM(CASE WHEN t.status = ? THEN 1 ELSE 0 END) as skipped_count,
                SUM(CASE WHEN t.status = ? THEN 1 ELSE 0 END) as cancelled_count
            ', [
                TokenStatus::WAITING->value,
                TokenStatus::CALLED->value,
                TokenStatus::COMPLETED->value,
                TokenStatus::SKIPPED->value,
                TokenStatus::CANCELLED->value,
            ]);

        if (! empty($filters['date_from'])) {
            $query->where('t.token_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->where('t.token_date', '<=', $filters['date_to']);
        }
        if (! empty($filters['category_id'])) {
            $query->where('s.category_id', (int) $filters['category_id']);
        }
        if (! empty($filters['service_id'])) {
            $query->where('t.service_id', (int) $filters['service_id']);
        }
        if (! empty($filters['issuer_id'])) {
            $query->where('t.issuer_id', (int) $filters['issuer_id']);
        }

        return $query
            ->groupBy('t.token_date', 't.service_id', 's.name', 's.token_prefix', 'c.name')
            ->orderByDesc('t.token_date')
            ->orderBy('s.name')
            ->get();
    }

    /**
     * @param  array{date_from?: string, date_to?: string, issued_date_from?: string, issued_date_to?: string, category_id?: int|string|null, service_id?: int|string|null, issuer_id?: int|string|null, counter_id?: int|string|null, status?: string|null, only_prior_day_unresolved?: bool}  $filters
     */
    public function tokenDetailsQuery(array $filters): Builder
    {
        $today = TqmsTime::todayDate();
        $tz = TqmsTime::businessTimezone();

        $query = Token::query()
            ->with([
                'service.category',
                'issuer',
                'issuedBy',
                'counter',
                'events' => fn ($q) => $q->with('counter')->whereNotNull('counter_id')->orderByDesc('id'),
            ]);

        if (! empty($filters['only_prior_day_unresolved'])) {
            $query->where('token_date', '<', $today)
                ->whereIn('status', [
                    TokenStatus::WAITING->value,
                    TokenStatus::CALLED->value,
                    TokenStatus::SKIPPED->value,
                ]);
        } else {
            if (! empty($filters['date_from'])) {
                $query->where('token_date', '>=', $filters['date_from']);
            }
            if (! empty($filters['date_to'])) {
                $query->where('token_date', '<=', $filters['date_to']);
            }
        }

        if (! empty($filters['issued_date_from'])) {
            $issuedStartUtc = CarbonImmutable::parse($filters['issued_date_from'].' 00:00:00', $tz)->setTimezone('UTC');
            $query->where('issued_at', '>=', $issuedStartUtc);
        }
        if (! empty($filters['issued_date_to'])) {
            $issuedEndUtc = CarbonImmutable::parse($filters['issued_date_to'].' 23:59:59', $tz)->setTimezone('UTC');
            $query->where('issued_at', '<=', $issuedEndUtc);
        }

        if (! empty($filters['category_id'])) {
            $catId = (int) $filters['category_id'];
            $query->whereHas('service', fn ($q) => $q->where('category_id', $catId));
        }
        if (! empty($filters['service_id'])) {
            $query->where('service_id', (int) $filters['service_id']);
        }
        if (! empty($filters['issuer_id'])) {
            $query->where('issuer_id', (int) $filters['issuer_id']);
        }
        if (! empty($filters['counter_id'])) {
            $query->where('counter_id', (int) $filters['counter_id']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['search'])) {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where('token_no', 'like', $term);
        }

        return $query->orderByDesc('token_date')->orderByDesc('id');
    }

    /**
     * @param  array{date_from?: string, date_to?: string, category_id?: int|string|null, service_id?: int|string|null, counter_id?: int|string|null}  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function counterPerformance(array $filters): Collection
    {
        $tz = TqmsTime::businessTimezone();

        $query = Token::query()
            ->with(['counter', 'service'])
            ->where('status', TokenStatus::COMPLETED->value)
            ->whereNotNull('completed_at')
            ->whereNotNull('counter_id');

        if (! empty($filters['date_from'])) {
            $startUtc = CarbonImmutable::parse($filters['date_from'].' 00:00:00', $tz)->setTimezone('UTC');
            $query->where('completed_at', '>=', $startUtc);
        }
        if (! empty($filters['date_to'])) {
            $endUtc = CarbonImmutable::parse($filters['date_to'].' 23:59:59', $tz)->setTimezone('UTC');
            $query->where('completed_at', '<=', $endUtc);
        }
        if (! empty($filters['category_id'])) {
            $catId = (int) $filters['category_id'];
            $query->whereHas('service', fn ($q) => $q->where('category_id', $catId));
        }
        if (! empty($filters['service_id'])) {
            $query->where('service_id', (int) $filters['service_id']);
        }
        if (! empty($filters['counter_id'])) {
            $query->where('counter_id', (int) $filters['counter_id']);
        }

        $grouped = [];

        foreach ($query->cursor() as $token) {
            $completionDate = CarbonImmutable::instance($token->completed_at)->setTimezone($tz)->toDateString();
            $groupKey = $completionDate.'|'.$token->counter_id;

            if (! isset($grouped[$groupKey])) {
                $grouped[$groupKey] = [
                    'completion_date' => $completionDate,
                    'counter_id' => $token->counter_id,
                    'counter_code' => $token->counter?->code ?? '—',
                    'counter_name' => $token->counter?->name ?? '—',
                    'completed_count' => 0,
                    'wait_sum' => 0,
                    'wait_n' => 0,
                    'service_sum' => 0,
                    'service_n' => 0,
                ];
            }

            $grouped[$groupKey]['completed_count']++;

            if ($token->first_called_at && $token->issued_at) {
                $waitSeconds = max(0, $token->first_called_at->timestamp - $token->issued_at->timestamp);
                $grouped[$groupKey]['wait_sum'] += $waitSeconds;
                $grouped[$groupKey]['wait_n']++;
            }

            if ($token->completed_at && $token->called_at) {
                $serviceSeconds = max(0, $token->completed_at->timestamp - $token->called_at->timestamp);
                $grouped[$groupKey]['service_sum'] += $serviceSeconds;
                $grouped[$groupKey]['service_n']++;
            }
        }

        return collect($grouped)
            ->map(function (array $row): array {
                $avgWait = $row['wait_n'] > 0 ? (int) round($row['wait_sum'] / $row['wait_n']) : null;
                $avgService = $row['service_n'] > 0 ? (int) round($row['service_sum'] / $row['service_n']) : null;

                return [
                    'completion_date' => $row['completion_date'],
                    'counter_id' => $row['counter_id'],
                    'counter_code' => $row['counter_code'],
                    'counter_name' => $row['counter_name'],
                    'completed_count' => $row['completed_count'],
                    'avg_wait_seconds' => $avgWait,
                    'avg_service_seconds' => $avgService,
                ];
            })
            ->sortBy([
                ['completion_date', 'desc'],
                ['counter_code', 'asc'],
            ])
            ->values();
    }
}
