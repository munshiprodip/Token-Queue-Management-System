<?php

namespace App\Livewire\Admin;

use App\Enums\TokenStatus;
use App\Models\Counter;
use App\Models\Issuer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Token;
use App\Services\QueueService;
use App\Services\ReportQueryService;
use App\Services\TokenIssuanceService;
use App\Support\TqmsTime;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class TokenDetailsReport extends Component
{
    use WithPagination;

    public string $date_from = '';

    public string $date_to = '';

    public string $issued_date_from = '';

    public string $issued_date_to = '';

    public string $category_id = '';

    public string $service_id = '';

    public string $issuer_id = '';

    public string $counter_id = '';

    public string $status = '';

    public string $search = '';

    #[Url(as: 'prior_day_unresolved')]
    public bool $only_prior_day_unresolved = false;

    public ?int $recoveringTokenId = null;

    public string $recoveryAction = '';

    public string $recoveryReason = '';

    public bool $releaseCounterOnResolve = true;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $today = TqmsTime::todayDate();
        $this->date_from = $today;
        $this->date_to = $today;
    }

    public function updated($property): void
    {
        if (in_array($property, ['date_from', 'date_to', 'issued_date_from', 'issued_date_to', 'category_id', 'service_id', 'issuer_id', 'counter_id', 'status', 'search', 'only_prior_day_unresolved'], true)) {
            $this->resetPage();
        }
    }

    public function startRecovery(int $tokenId, string $action): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->recoveringTokenId = $tokenId;
        $this->recoveryAction = $action;
        $this->recoveryReason = '';
        $this->releaseCounterOnResolve = true;
        $this->resetValidation();
    }

    public function cancelRecovery(): void
    {
        $this->reset(['recoveringTokenId', 'recoveryAction', 'recoveryReason']);
        $this->releaseCounterOnResolve = true;
        $this->resetValidation();
    }

    public function executeRecovery(QueueService $queueService, TokenIssuanceService $issuanceService): void
    {
        $admin = auth()->user();
        abort_unless($admin && $admin->isAdmin(), 403);

        if (! $this->recoveringTokenId) {
            return;
        }

        $this->validate([
            'recoveryReason' => ['required', 'string', 'max:255'],
        ]);

        $token = Token::findOrFail($this->recoveringTokenId);

        if ($this->recoveryAction === 'cancel_waiting') {
            $issuanceService->cancelWaitingToken($admin, $token->id, $this->recoveryReason, (string) Str::uuid());
            session()->flash('status', "Token {$token->token_no} cancelled.");
        } elseif ($this->recoveryAction === 'cancel_prior_day') {
            $queueService->adminCancelPriorDayToken($admin, $token->id, $this->recoveryReason);
            session()->flash('status', "Prior-day token {$token->token_no} cancelled.");
        } elseif ($this->recoveryAction === 'resolve_completed') {
            $queueService->adminResolveStrandedCalledToken(
                $admin,
                $token->id,
                TokenStatus::COMPLETED,
                $this->recoveryReason,
                $this->releaseCounterOnResolve
            );
            session()->flash('status', "Stranded token {$token->token_no} resolved as COMPLETED.");
        } elseif ($this->recoveryAction === 'resolve_skipped') {
            $queueService->adminResolveStrandedCalledToken(
                $admin,
                $token->id,
                TokenStatus::SKIPPED,
                $this->recoveryReason,
                $this->releaseCounterOnResolve
            );
            session()->flash('status', "Stranded token {$token->token_no} resolved as SKIPPED.");
        }

        $this->cancelRecovery();
    }

    public function render(ReportQueryService $reports)
    {
        $filters = [
            'date_from' => $this->date_from,
            'date_to' => $this->date_to,
            'issued_date_from' => $this->issued_date_from,
            'issued_date_to' => $this->issued_date_to,
            'category_id' => $this->category_id,
            'service_id' => $this->service_id,
            'issuer_id' => $this->issuer_id,
            'counter_id' => $this->counter_id,
            'status' => $this->status,
            'search' => $this->search,
            'only_prior_day_unresolved' => $this->only_prior_day_unresolved,
        ];

        $tokens = $reports->tokenDetailsQuery($filters)->paginate(20);
        $recoveringToken = $this->recoveringTokenId ? Token::with('counter')->find($this->recoveringTokenId) : null;

        $csvParams = array_filter($filters, fn ($v) => $v !== '' && $v !== false);

        return view('livewire.admin.token-details-report', [
            'tokens' => $tokens,
            'recoveringToken' => $recoveringToken,
            'today' => TqmsTime::todayDate(),
            'categories' => ServiceCategory::orderBy('display_order')->orderBy('name')->get(),
            'services' => Service::orderBy('display_order')->orderBy('name')->get(),
            'issuers' => Issuer::orderBy('name')->get(),
            'counters' => Counter::orderBy('code')->get(),
            'statuses' => TokenStatus::cases(),
            'csvUrl' => route('admin.reports.tokens.csv', $csvParams),
        ])->title('Token Details & Recovery - KYAMCH TQMS');
    }
}
