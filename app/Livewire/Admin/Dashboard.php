<?php

namespace App\Livewire\Admin;

use App\Enums\TokenStatus;
use App\Models\Counter;
use App\Models\Token;
use App\Services\ReportQueryService;
use App\Support\TqmsTime;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    public string $date = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $this->date = TqmsTime::todayDate();
    }

    public function render(ReportQueryService $reports)
    {
        $today = TqmsTime::todayDate();
        $selectedDate = $this->date !== '' ? $this->date : $today;
        $tz = TqmsTime::businessTimezone();

        $serviceTotals = $reports->dailySummary([
            'date_from' => $selectedDate,
            'date_to' => $selectedDate,
        ]);

        $totals = [
            'issued' => (int) $serviceTotals->sum('total_issued'),
            'waiting' => (int) $serviceTotals->sum('waiting_count'),
            'called' => (int) $serviceTotals->sum('called_count'),
            'completed' => (int) $serviceTotals->sum('completed_count'),
            'skipped' => (int) $serviceTotals->sum('skipped_count'),
            'cancelled' => (int) $serviceTotals->sum('cancelled_count'),
        ];

        $issuedStartUtc = CarbonImmutable::parse($selectedDate.' 00:00:00', $tz)->setTimezone('UTC');
        $issuedEndUtc = CarbonImmutable::parse($selectedDate.' 23:59:59', $tz)->setTimezone('UTC');

        $issuedOnSelectedDateCount = Token::query()
            ->whereBetween('issued_at', [$issuedStartUtc, $issuedEndUtc])
            ->count();

        $advanceFutureCount = Token::query()
            ->where('token_date', '>', $today)
            ->count();

        $priorDayUnresolvedCount = Token::query()
            ->where('token_date', '<', $today)
            ->whereIn('status', [
                TokenStatus::WAITING->value,
                TokenStatus::CALLED->value,
                TokenStatus::SKIPPED->value,
            ])
            ->count();

        $openCounters = Counter::query()
            ->with(['operator', 'tokens' => fn ($q) => $q->where('status', TokenStatus::CALLED->value)->with('service')])
            ->where('is_open', true)
            ->orderBy('code')
            ->get();

        return view('livewire.admin.dashboard', [
            'selectedDate' => $selectedDate,
            'today' => $today,
            'totals' => $totals,
            'issuedOnSelectedDateCount' => $issuedOnSelectedDateCount,
            'advanceFutureCount' => $advanceFutureCount,
            'serviceTotals' => $serviceTotals,
            'priorDayUnresolvedCount' => $priorDayUnresolvedCount,
            'openCounters' => $openCounters,
        ])->title('Admin Dashboard - KYAMCH TQMS');
    }
}
