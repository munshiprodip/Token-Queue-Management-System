<?php

namespace App\Livewire\Counter;

use App\Enums\TokenStatus;
use App\Models\Counter;
use App\Models\Service;
use App\Models\Token;
use App\Services\QueueService;
use App\Support\TqmsTime;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class QueueConsole extends Component
{
    public string $actionKey = '';

    public ?string $notice = null;

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isCounterOperator() && $user->counter_id, 403);

        $this->actionKey = (string) Str::uuid();
    }

    public function openCounter(QueueService $queueService): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isCounterOperator(), 403);

        $queueService->openCounter($user);
        $this->notice = 'Counter opened and ready for service.';
        $this->actionKey = (string) Str::uuid();
    }

    public function closeCounter(QueueService $queueService): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isCounterOperator(), 403);

        $queueService->closeCounter($user);
        $this->notice = 'Counter closed.';
        $this->actionKey = (string) Str::uuid();
    }

    public function callNext(QueueService $queueService): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isCounterOperator(), 403);

        $token = $queueService->callNext($user, $this->actionKey);
        $this->actionKey = (string) Str::uuid();

        if (! $token) {
            $this->notice = 'No waiting tokens in the eligible queue.';

            return;
        }

        $this->notice = "Called token {$token->token_no}.";
    }

    public function recall(int $tokenId, QueueService $queueService): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isCounterOperator(), 403);

        $token = $queueService->recall($user, $tokenId, $this->actionKey);
        $this->actionKey = (string) Str::uuid();
        $this->notice = "Recalled token {$token->token_no}.";
    }

    public function complete(int $tokenId, QueueService $queueService): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isCounterOperator(), 403);

        $token = $queueService->complete($user, $tokenId, $this->actionKey);
        $this->actionKey = (string) Str::uuid();
        $this->notice = "Completed token {$token->token_no}.";
    }

    public function completeAndCallNext(int $tokenId, QueueService $queueService): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isCounterOperator(), 403);

        $result = $queueService->completeAndCallNext($user, $tokenId, $this->actionKey);
        $this->actionKey = (string) Str::uuid();

        if ($result['next']) {
            $this->notice = "Completed {$result['completed']->token_no} and called {$result['next']->token_no}.";

            return;
        }

        $this->notice = "Completed {$result['completed']->token_no}. No waiting tokens in the eligible queue.";
    }

    public function skip(int $tokenId, QueueService $queueService): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isCounterOperator(), 403);

        $token = $queueService->skip($user, $tokenId, $this->actionKey);
        $this->actionKey = (string) Str::uuid();
        $this->notice = "Skipped token {$token->token_no}.";
    }

    public function requeue(int $tokenId, QueueService $queueService): void
    {
        $user = auth()->user();
        abort_unless($user && $user->isCounterOperator(), 403);

        $token = $queueService->requeueSkipped($user, $tokenId, $this->actionKey);
        $this->actionKey = (string) Str::uuid();
        $this->notice = "Requeued token {$token->token_no} to the waiting queue.";
    }

    public function render()
    {
        $user = auth()->user();
        $today = TqmsTime::todayDate();

        $counter = Counter::query()
            ->with(['operator', 'services.category'])
            ->whereKey($user->counter_id)
            ->first();

        $isOwner = $counter && $counter->is_open && $counter->operator_user_id === $user->id;
        $occupiedByOther = $counter && $counter->is_open && $counter->operator_user_id !== $user->id;

        $currentToken = null;
        if ($counter) {
            $currentToken = Token::query()
                ->with('service')
                ->where('counter_id', $counter->id)
                ->where('status', TokenStatus::CALLED->value)
                ->first();
        }

        $eligibleServiceIds = [];
        if ($counter) {
            $eligibleServiceIds = Service::query()
                ->where('is_active', true)
                ->whereHas('category', fn ($q) => $q->where('is_active', true))
                ->whereHas('counters', fn ($q) => $q->where('tq_counters.id', $counter->id))
                ->pluck('id')
                ->all();
        }

        $waitingTokens = collect();
        $skippedTokens = collect();
        if ($eligibleServiceIds !== []) {
            $waitingTokens = Token::query()
                ->with('service')
                ->where('token_date', $today)
                ->where('status', TokenStatus::WAITING->value)
                ->whereIn('service_id', $eligibleServiceIds)
                ->orderBy('queued_at')
                ->orderBy('id')
                ->limit(50)
                ->get();

            $skippedTokens = Token::query()
                ->with(['service', 'counter'])
                ->where('token_date', $today)
                ->where('status', TokenStatus::SKIPPED->value)
                ->whereIn('service_id', $eligibleServiceIds)
                ->orderByDesc('last_updated_at')
                ->limit(30)
                ->get();
        }

        return view('livewire.counter.queue-console', [
            'counter' => $counter,
            'isOwner' => $isOwner,
            'occupiedByOther' => $occupiedByOther,
            'currentToken' => $currentToken,
            'waitingTokens' => $waitingTokens,
            'skippedTokens' => $skippedTokens,
            'today' => $today,
        ])->title('Counter Queue - KYAMCH TQMS');
    }
}
