<?php

namespace App\Livewire\Issuer;

use App\Enums\TokenStatus;
use App\Models\Issuer;
use App\Models\Service;
use App\Models\Token;
use App\Services\TokenIssuanceService;
use App\Support\TqmsTime;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class TokenIssuance extends Component
{
    public ?int $selectedServiceId = null;

    public string $issueRequestKey = '';

    public ?int $lastIssuedTokenId = null;

    public ?string $lastIssuedTokenNo = null;

    public ?string $lastIssuedServiceName = null;

    public ?int $lastOpenCountersCount = null;

    public bool $lastReused = false;

    public ?int $cancellingTokenId = null;

    public string $cancelReason = '';

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isIssuer() && $user->issuer_id, 403);

        $this->issueRequestKey = (string) Str::uuid();
    }

    public function selectService(int $serviceId): void
    {
        abort_unless(auth()->user()?->isIssuer(), 403);

        $this->selectedServiceId = $serviceId;
        $this->resetValidation('service_id');
    }

    public function issueAndPrint(TokenIssuanceService $issuanceService): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isIssuer(), 403);

        $this->validate([
            'selectedServiceId' => ['required', 'integer'],
        ], [
            'selectedServiceId.required' => 'Please select a service first.',
        ]);

        $result = $issuanceService->issueToken(
            $user,
            (int) $this->selectedServiceId,
            $this->issueRequestKey
        );

        /** @var Token $token */
        $token = $result['token'];

        $this->lastIssuedTokenId = $token->id;
        $this->lastIssuedTokenNo = $token->token_no;
        $this->lastIssuedServiceName = $token->service?->name;
        $this->lastOpenCountersCount = $result['open_counters_count'];
        $this->lastReused = $result['reused'];

        // Rotate key only after confirmed commit.
        $this->issueRequestKey = (string) Str::uuid();

        $this->dispatch('token-issued', printUrl: route('issuer.tokens.print', ['token' => $token->id, 'autoprint' => 1]));
    }

    public function reprint(int $tokenId, TokenIssuanceService $issuanceService): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isIssuer(), 403);

        $token = $issuanceService->recordReprint($user, $tokenId, (string) Str::uuid());

        session()->flash('status', "Reprint logged for token {$token->token_no}.");
        $this->dispatch('token-issued', printUrl: route('issuer.tokens.print', ['token' => $token->id, 'autoprint' => 1]));
    }

    public function promptCancel(int $tokenId): void
    {
        abort_unless(auth()->user()?->isIssuer(), 403);

        $this->cancellingTokenId = $tokenId;
        $this->cancelReason = '';
        $this->resetValidation();
    }

    public function dismissCancel(): void
    {
        $this->cancellingTokenId = null;
        $this->cancelReason = '';
    }

    public function confirmCancel(TokenIssuanceService $issuanceService): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isIssuer(), 403);

        if (! $this->cancellingTokenId) {
            return;
        }

        $this->validate([
            'cancelReason' => ['nullable', 'string', 'max:255'],
        ]);

        $token = $issuanceService->cancelWaitingToken(
            $user,
            $this->cancellingTokenId,
            $this->cancelReason,
            (string) Str::uuid()
        );

        session()->flash('status', "Token {$token->token_no} cancelled.");
        $this->dismissCancel();
    }

    public function render()
    {
        $user = auth()->user();
        $today = TqmsTime::todayDate();

        $issuer = Issuer::query()->whereKey($user->issuer_id)->first();

        $services = collect();
        if ($issuer && $issuer->is_active) {
            $services = Service::query()
                ->with('category')
                ->where('is_active', true)
                ->whereHas('category', fn ($q) => $q->where('is_active', true))
                ->whereHas('issuers', fn ($q) => $q->where('tq_issuers.id', $issuer->id))
                ->withCount([
                    'tokens as today_total_count' => fn ($q) => $q->where('token_date', $today),
                    'tokens as today_waiting_count' => fn ($q) => $q->where('token_date', $today)->where('status', TokenStatus::WAITING->value),
                    'counters as active_counters_count' => fn ($q) => $q->where('is_active', true),
                    'counters as open_counters_count' => fn ($q) => $q->where('is_active', true)->where('is_open', true),
                ])
                ->orderBy('display_order')
                ->orderBy('name')
                ->get();
        }

        $recentTokens = Token::query()
            ->with(['service', 'counter'])
            ->where('issuer_id', $user->issuer_id)
            ->where('token_date', $today)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $selectedService = $services->firstWhere('id', $this->selectedServiceId);

        return view('livewire.issuer.token-issuance', [
            'issuer' => $issuer,
            'services' => $services,
            'selectedService' => $selectedService,
            'recentTokens' => $recentTokens,
            'today' => $today,
        ])->title('Token Issuing - KYAMCH TQMS');
    }
}
