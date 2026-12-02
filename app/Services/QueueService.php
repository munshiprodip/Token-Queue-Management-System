<?php

namespace App\Services;

use App\Enums\TokenEventType;
use App\Enums\TokenStatus;
use App\Enums\UserRole;
use App\Models\Counter;
use App\Models\Service;
use App\Models\Token;
use App\Models\TokenEvent;
use App\Models\User;
use App\Support\DbTransaction;
use App\Support\TqmsTime;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class QueueService
{
    public function openCounter(User $actor, ?CarbonInterface $now = null): Counter
    {
        $this->assertOperator($actor);

        return DbTransaction::run(function () use ($actor, $now): Counter {
            $counter = DbTransaction::lockForUpdate(
                Counter::query()->whereKey($actor->counter_id)
            )->first();

            if (! $counter || ! $counter->is_active) {
                throw ValidationException::withMessages([
                    'counter' => 'Your assigned counter is inactive or missing.',
                ]);
            }

            if ($counter->is_open) {
                if ($counter->operator_user_id === $actor->id) {
                    return $counter;
                }

                throw ValidationException::withMessages([
                    'counter' => 'This counter is currently open by another operator.',
                ]);
            }

            $alreadyOwnsAnother = Counter::query()
                ->where('operator_user_id', $actor->id)
                ->where('id', '!=', $counter->id)
                ->where('is_open', true)
                ->exists();

            if ($alreadyOwnsAnother) {
                throw ValidationException::withMessages([
                    'counter' => 'You already own another open counter.',
                ]);
            }

            $instant = $now ? CarbonImmutable::instance($now)->setTimezone('UTC') : TqmsTime::nowUtc();

            $counter->update([
                'is_open' => true,
                'operator_user_id' => $actor->id,
                'opened_at' => $instant,
                'last_action_by' => $actor->id,
                'last_action_at' => $instant,
                'last_action_reason' => 'Opened by operator',
            ]);

            return $counter->fresh();
        });
    }

    public function closeCounter(User $actor, ?CarbonInterface $now = null): Counter
    {
        $this->assertOperator($actor);

        return DbTransaction::run(function () use ($actor, $now): Counter {
            $counter = $this->lockOwnedOpenCounter($actor);

            $hasActiveToken = Token::query()
                ->where('counter_id', $counter->id)
                ->where('status', TokenStatus::CALLED->value)
                ->exists();

            if ($hasActiveToken) {
                throw ValidationException::withMessages([
                    'counter' => 'Complete or skip your current called token before closing the counter.',
                ]);
            }

            $instant = $now ? CarbonImmutable::instance($now)->setTimezone('UTC') : TqmsTime::nowUtc();

            $counter->update([
                'is_open' => false,
                'operator_user_id' => null,
                'last_action_by' => $actor->id,
                'last_action_at' => $instant,
                'last_action_reason' => 'Closed by operator',
            ]);

            return $counter->fresh();
        });
    }

    public function callNext(User $actor, string $requestKey, ?CarbonInterface $now = null): ?Token
    {
        $this->assertOperator($actor);
        $scopedKey = $this->scopedKey('call', $actor->id, $actor->counter_id, $requestKey);

        return DbTransaction::run(function () use ($actor, $scopedKey, $now): ?Token {
            $existingEvent = TokenEvent::query()->where('request_key', $scopedKey)->first();
            if ($existingEvent) {
                return Token::query()->with(['service', 'counter'])->find($existingEvent->token_id);
            }

            $counter = $this->lockOwnedOpenCounter($actor);

            $currentToken = Token::query()
                ->where('counter_id', $counter->id)
                ->where('status', TokenStatus::CALLED->value)
                ->first();

            if ($currentToken) {
                throw ValidationException::withMessages([
                    'queue' => "Counter {$counter->code} already has active token {$currentToken->token_no}. Complete or skip it first.",
                ]);
            }

            $eligibleServiceIds = $this->eligibleServiceIds($counter->id);
            if ($eligibleServiceIds === []) {
                throw ValidationException::withMessages([
                    'queue' => 'No active eligible services are configured for this counter.',
                ]);
            }

            // Lock eligible services in ascending order to serialize eligibility changes and competing counters.
            DbTransaction::lockForUpdate(
                Service::query()->whereIn('id', $eligibleServiceIds)->orderBy('id')
            )->get();

            $instant = $now ? CarbonImmutable::instance($now)->setTimezone('UTC') : TqmsTime::nowUtc();
            $today = TqmsTime::todayDate($instant);

            $candidate = Token::query()
                ->where('token_date', $today)
                ->where('status', TokenStatus::WAITING->value)
                ->whereIn('service_id', $eligibleServiceIds)
                ->orderBy('queued_at')
                ->orderBy('id')
                ->first();

            if (! $candidate) {
                return null;
            }

            $token = DbTransaction::lockForUpdate(
                Token::query()->whereKey($candidate->id)
            )->first();

            if (! $token || $token->status !== TokenStatus::WAITING || $token->token_date !== $today) {
                throw ValidationException::withMessages([
                    'queue' => 'The next token changed concurrently. Please try Call Next again.',
                ]);
            }

            $token->update([
                'status' => TokenStatus::CALLED,
                'counter_id' => $counter->id,
                'first_called_at' => $token->first_called_at ?? $instant,
                'called_at' => $instant,
                'last_updated_by' => $actor->id,
                'last_updated_at' => $instant,
            ]);

            TokenEvent::create([
                'token_id' => $token->id,
                'event_type' => TokenEventType::CALL,
                'old_status' => TokenStatus::WAITING,
                'new_status' => TokenStatus::CALLED,
                'counter_id' => $counter->id,
                'action_by' => $actor->id,
                'action_at' => $instant,
                'reason' => null,
                'request_key' => $scopedKey,
            ]);

            return $token->fresh(['service', 'counter']);
        });
    }

    public function recall(User $actor, int $expectedTokenId, string $requestKey, ?CarbonInterface $now = null): Token
    {
        $this->assertOperator($actor);
        $scopedKey = $this->scopedKey('recall', $actor->id, $expectedTokenId, $requestKey);

        return DbTransaction::run(function () use ($actor, $expectedTokenId, $scopedKey, $now): Token {
            $existingEvent = TokenEvent::query()->where('request_key', $scopedKey)->first();
            if ($existingEvent) {
                return Token::query()->with(['service', 'counter'])->findOrFail($existingEvent->token_id);
            }

            $counter = $this->lockOwnedOpenCounter($actor);

            $token = DbTransaction::lockForUpdate(
                Token::query()->whereKey($expectedTokenId)
            )->first();

            if (! $token || $token->counter_id !== $counter->id || $token->status !== TokenStatus::CALLED) {
                throw ValidationException::withMessages([
                    'queue' => 'This token is no longer the active CALLED token at your counter.',
                ]);
            }

            $instant = $now ? CarbonImmutable::instance($now)->setTimezone('UTC') : TqmsTime::nowUtc();

            TokenEvent::create([
                'token_id' => $token->id,
                'event_type' => TokenEventType::RECALL,
                'old_status' => TokenStatus::CALLED,
                'new_status' => TokenStatus::CALLED,
                'counter_id' => $counter->id,
                'action_by' => $actor->id,
                'action_at' => $instant,
                'reason' => null,
                'request_key' => $scopedKey,
            ]);

            return $token->fresh(['service', 'counter']);
        });
    }

    public function complete(User $actor, int $expectedTokenId, string $requestKey, ?CarbonInterface $now = null): Token
    {
        $this->assertOperator($actor);
        $scopedKey = $this->scopedKey('complete', $actor->id, $expectedTokenId, $requestKey);

        return DbTransaction::run(function () use ($actor, $expectedTokenId, $scopedKey, $now): Token {
            $existingEvent = TokenEvent::query()->where('request_key', $scopedKey)->first();
            if ($existingEvent) {
                return Token::query()->with(['service', 'counter'])->findOrFail($existingEvent->token_id);
            }

            $counter = $this->lockOwnedOpenCounter($actor);

            $token = DbTransaction::lockForUpdate(
                Token::query()->whereKey($expectedTokenId)
            )->first();

            if (! $token || $token->counter_id !== $counter->id || $token->status !== TokenStatus::CALLED) {
                throw ValidationException::withMessages([
                    'queue' => 'This token is no longer the active CALLED token at your counter.',
                ]);
            }

            $instant = $now ? CarbonImmutable::instance($now)->setTimezone('UTC') : TqmsTime::nowUtc();

            $token->update([
                'status' => TokenStatus::COMPLETED,
                'completed_at' => $instant,
                'last_updated_by' => $actor->id,
                'last_updated_at' => $instant,
            ]);

            TokenEvent::create([
                'token_id' => $token->id,
                'event_type' => TokenEventType::COMPLETE,
                'old_status' => TokenStatus::CALLED,
                'new_status' => TokenStatus::COMPLETED,
                'counter_id' => $counter->id,
                'action_by' => $actor->id,
                'action_at' => $instant,
                'reason' => null,
                'request_key' => $scopedKey,
            ]);

            return $token->fresh(['service', 'counter']);
        });
    }

    /**
     * Atomically complete the current CALLED token and call the next eligible WAITING token (if any).
     *
     * @return array{completed: Token, next: ?Token}
     */
    public function completeAndCallNext(User $actor, int $expectedTokenId, string $requestKey, ?CarbonInterface $now = null): array
    {
        $this->assertOperator($actor);
        $completeKey = $this->scopedKey('complete_next', $actor->id, $expectedTokenId, $requestKey);
        $callKey = $this->scopedKey('call_after_complete', $actor->id, $expectedTokenId, $requestKey);

        return DbTransaction::run(function () use ($actor, $expectedTokenId, $completeKey, $callKey, $now): array {
            $existingComplete = TokenEvent::query()->where('request_key', $completeKey)->first();
            if ($existingComplete) {
                $existingCall = TokenEvent::query()->where('request_key', $callKey)->first();

                return [
                    'completed' => Token::query()->with(['service', 'counter'])->findOrFail($existingComplete->token_id),
                    'next' => $existingCall ? Token::query()->with(['service', 'counter'])->find($existingCall->token_id) : null,
                ];
            }

            $counter = $this->lockOwnedOpenCounter($actor);

            $token = DbTransaction::lockForUpdate(
                Token::query()->whereKey($expectedTokenId)
            )->first();

            if (! $token || $token->counter_id !== $counter->id || $token->status !== TokenStatus::CALLED) {
                throw ValidationException::withMessages([
                    'queue' => 'This token is no longer the active CALLED token at your counter.',
                ]);
            }

            $instant = $now ? CarbonImmutable::instance($now)->setTimezone('UTC') : TqmsTime::nowUtc();

            $token->update([
                'status' => TokenStatus::COMPLETED,
                'completed_at' => $instant,
                'last_updated_by' => $actor->id,
                'last_updated_at' => $instant,
            ]);

            TokenEvent::create([
                'token_id' => $token->id,
                'event_type' => TokenEventType::COMPLETE,
                'old_status' => TokenStatus::CALLED,
                'new_status' => TokenStatus::COMPLETED,
                'counter_id' => $counter->id,
                'action_by' => $actor->id,
                'action_at' => $instant,
                'reason' => null,
                'request_key' => $completeKey,
            ]);

            $completed = $token->fresh(['service', 'counter']);

            $eligibleServiceIds = $this->eligibleServiceIds($counter->id);
            if ($eligibleServiceIds === []) {
                return ['completed' => $completed, 'next' => null];
            }

            DbTransaction::lockForUpdate(
                Service::query()->whereIn('id', $eligibleServiceIds)->orderBy('id')
            )->get();

            $today = TqmsTime::todayDate($instant);

            $candidate = Token::query()
                ->where('token_date', $today)
                ->where('status', TokenStatus::WAITING->value)
                ->whereIn('service_id', $eligibleServiceIds)
                ->orderBy('queued_at')
                ->orderBy('id')
                ->first();

            if (! $candidate) {
                return ['completed' => $completed, 'next' => null];
            }

            $nextToken = DbTransaction::lockForUpdate(
                Token::query()->whereKey($candidate->id)
            )->first();

            if (! $nextToken || $nextToken->status !== TokenStatus::WAITING || $nextToken->token_date !== $today) {
                return ['completed' => $completed, 'next' => null];
            }

            $nextToken->update([
                'status' => TokenStatus::CALLED,
                'counter_id' => $counter->id,
                'first_called_at' => $nextToken->first_called_at ?? $instant,
                'called_at' => $instant,
                'last_updated_by' => $actor->id,
                'last_updated_at' => $instant,
            ]);

            TokenEvent::create([
                'token_id' => $nextToken->id,
                'event_type' => TokenEventType::CALL,
                'old_status' => TokenStatus::WAITING,
                'new_status' => TokenStatus::CALLED,
                'counter_id' => $counter->id,
                'action_by' => $actor->id,
                'action_at' => $instant,
                'reason' => null,
                'request_key' => $callKey,
            ]);

            return [
                'completed' => $completed,
                'next' => $nextToken->fresh(['service', 'counter']),
            ];
        });
    }

    public function skip(User $actor, int $expectedTokenId, string $requestKey, ?CarbonInterface $now = null): Token
    {
        $this->assertOperator($actor);
        $scopedKey = $this->scopedKey('skip', $actor->id, $expectedTokenId, $requestKey);

        return DbTransaction::run(function () use ($actor, $expectedTokenId, $scopedKey, $now): Token {
            $existingEvent = TokenEvent::query()->where('request_key', $scopedKey)->first();
            if ($existingEvent) {
                return Token::query()->with(['service', 'counter'])->findOrFail($existingEvent->token_id);
            }

            $counter = $this->lockOwnedOpenCounter($actor);

            $token = DbTransaction::lockForUpdate(
                Token::query()->whereKey($expectedTokenId)
            )->first();

            if (! $token || $token->counter_id !== $counter->id || $token->status !== TokenStatus::CALLED) {
                throw ValidationException::withMessages([
                    'queue' => 'This token is no longer the active CALLED token at your counter.',
                ]);
            }

            $instant = $now ? CarbonImmutable::instance($now)->setTimezone('UTC') : TqmsTime::nowUtc();

            $token->update([
                'status' => TokenStatus::SKIPPED,
                'last_updated_by' => $actor->id,
                'last_updated_at' => $instant,
            ]);

            TokenEvent::create([
                'token_id' => $token->id,
                'event_type' => TokenEventType::SKIP,
                'old_status' => TokenStatus::CALLED,
                'new_status' => TokenStatus::SKIPPED,
                'counter_id' => $counter->id,
                'action_by' => $actor->id,
                'action_at' => $instant,
                'reason' => null,
                'request_key' => $scopedKey,
            ]);

            return $token->fresh(['service', 'counter']);
        });
    }

    public function requeueSkipped(User $actor, int $tokenId, string $requestKey, ?CarbonInterface $now = null): Token
    {
        $this->assertOperator($actor);
        $scopedKey = $this->scopedKey('requeue', $actor->id, $tokenId, $requestKey);

        return DbTransaction::run(function () use ($actor, $tokenId, $scopedKey, $now): Token {
            $existingEvent = TokenEvent::query()->where('request_key', $scopedKey)->first();
            if ($existingEvent) {
                return Token::query()->with(['service', 'counter'])->findOrFail($existingEvent->token_id);
            }

            $counter = $this->lockOwnedOpenCounter($actor);
            $eligibleServiceIds = $this->eligibleServiceIds($counter->id);

            if ($eligibleServiceIds !== []) {
                DbTransaction::lockForUpdate(
                    Service::query()->whereIn('id', $eligibleServiceIds)->orderBy('id')
                )->get();
            }

            $token = DbTransaction::lockForUpdate(
                Token::query()->whereKey($tokenId)
            )->first();

            $instant = $now ? CarbonImmutable::instance($now)->setTimezone('UTC') : TqmsTime::nowUtc();
            $today = TqmsTime::todayDate($instant);

            if (! $token || $token->status !== TokenStatus::SKIPPED) {
                throw ValidationException::withMessages([
                    'queue' => 'Only SKIPPED tokens can be requeued.',
                ]);
            }

            if ($token->token_date !== $today) {
                throw ValidationException::withMessages([
                    'queue' => 'Prior-day skipped tokens cannot be requeued into today\'s queue.',
                ]);
            }

            if (! in_array($token->service_id, $eligibleServiceIds, true)) {
                throw ValidationException::withMessages([
                    'queue' => 'This token\'s service is not eligible at your counter.',
                ]);
            }

            $token->update([
                'status' => TokenStatus::WAITING,
                'counter_id' => null,
                'queued_at' => $instant,
                'last_updated_by' => $actor->id,
                'last_updated_at' => $instant,
            ]);

            TokenEvent::create([
                'token_id' => $token->id,
                'event_type' => TokenEventType::REQUEUE,
                'old_status' => TokenStatus::SKIPPED,
                'new_status' => TokenStatus::WAITING,
                'counter_id' => $counter->id,
                'action_by' => $actor->id,
                'action_at' => $instant,
                'reason' => null,
                'request_key' => $scopedKey,
            ]);

            return $token->fresh(['service', 'counter']);
        });
    }

    public function adminResolveStrandedCalledToken(
        User $admin,
        int $tokenId,
        TokenStatus $targetStatus,
        string $reason,
        bool $releaseCounter = true,
        ?CarbonInterface $now = null
    ): Token {
        if (! $admin->is_active || $admin->role !== UserRole::ADMIN) {
            throw ValidationException::withMessages([
                'recovery' => 'Only an active administrator may recover stranded tokens.',
            ]);
        }

        if (! in_array($targetStatus, [TokenStatus::COMPLETED, TokenStatus::SKIPPED], true)) {
            throw ValidationException::withMessages([
                'recovery' => 'Stranded CALLED tokens can only be resolved to COMPLETED or SKIPPED.',
            ]);
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'recoveryReason' => 'A recovery reason is required.',
            ]);
        }

        return DbTransaction::run(function () use ($admin, $tokenId, $targetStatus, $cleanReason, $releaseCounter, $now): Token {
            $snapshot = Token::query()->findOrFail($tokenId);

            $counter = null;
            if ($snapshot->counter_id) {
                $counter = DbTransaction::lockForUpdate(
                    Counter::query()->whereKey($snapshot->counter_id)
                )->first();
            }

            DbTransaction::lockForUpdate(
                Service::query()->whereKey($snapshot->service_id)
            )->first();

            $token = DbTransaction::lockForUpdate(
                Token::query()->whereKey($tokenId)
            )->firstOrFail();

            if ($token->status !== TokenStatus::CALLED) {
                throw ValidationException::withMessages([
                    'recovery' => "Token {$token->token_no} is no longer CALLED.",
                ]);
            }

            $instant = $now ? CarbonImmutable::instance($now)->setTimezone('UTC') : TqmsTime::nowUtc();

            $update = [
                'status' => $targetStatus,
                'last_updated_by' => $admin->id,
                'last_updated_at' => $instant,
            ];
            if ($targetStatus === TokenStatus::COMPLETED) {
                $update['completed_at'] = $instant;
            }

            $token->update($update);

            TokenEvent::create([
                'token_id' => $token->id,
                'event_type' => $targetStatus === TokenStatus::COMPLETED ? TokenEventType::COMPLETE : TokenEventType::SKIP,
                'old_status' => TokenStatus::CALLED,
                'new_status' => $targetStatus,
                'counter_id' => $token->counter_id,
                'action_by' => $admin->id,
                'action_at' => $instant,
                'reason' => $cleanReason,
                'request_key' => null,
            ]);

            if ($releaseCounter && $counter && $counter->is_open) {
                $counter->update([
                    'is_open' => false,
                    'operator_user_id' => null,
                    'last_action_by' => $admin->id,
                    'last_action_at' => $instant,
                    'last_action_reason' => $cleanReason,
                ]);
            }

            return $token->fresh(['service', 'counter']);
        });
    }

    public function adminCancelPriorDayToken(User $admin, int $tokenId, string $reason, ?CarbonInterface $now = null): Token
    {
        if (! $admin->is_active || $admin->role !== UserRole::ADMIN) {
            throw ValidationException::withMessages([
                'recovery' => 'Only an active administrator may resolve prior-day tokens.',
            ]);
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'recoveryReason' => 'A cancellation reason is required.',
            ]);
        }

        return DbTransaction::run(function () use ($admin, $tokenId, $cleanReason, $now): Token {
            $snapshot = Token::query()->findOrFail($tokenId);

            DbTransaction::lockForUpdate(
                Service::query()->whereKey($snapshot->service_id)
            )->first();

            $token = DbTransaction::lockForUpdate(
                Token::query()->whereKey($tokenId)
            )->firstOrFail();

            $instant = $now ? CarbonImmutable::instance($now)->setTimezone('UTC') : TqmsTime::nowUtc();
            $today = TqmsTime::todayDate($instant);

            if ($token->token_date >= $today) {
                throw ValidationException::withMessages([
                    'recovery' => 'Only prior-day tokens can be resolved via prior-day cancellation.',
                ]);
            }

            if (! in_array($token->status, [TokenStatus::WAITING, TokenStatus::SKIPPED], true)) {
                throw ValidationException::withMessages([
                    'recovery' => "Token {$token->token_no} has status {$token->status->value} and cannot be cancelled.",
                ]);
            }

            $oldStatus = $token->status;

            $token->update([
                'status' => TokenStatus::CANCELLED,
                'last_updated_by' => $admin->id,
                'last_updated_at' => $instant,
            ]);

            TokenEvent::create([
                'token_id' => $token->id,
                'event_type' => TokenEventType::CANCEL,
                'old_status' => $oldStatus,
                'new_status' => TokenStatus::CANCELLED,
                'counter_id' => $token->counter_id,
                'action_by' => $admin->id,
                'action_at' => $instant,
                'reason' => $cleanReason,
                'request_key' => null,
            ]);

            return $token->fresh(['service', 'counter']);
        });
    }

    private function assertOperator(User $actor): void
    {
        if (! $actor->is_active || $actor->role !== UserRole::COUNTER_OPERATOR || ! $actor->counter_id) {
            throw ValidationException::withMessages([
                'counter' => 'Only an active user assigned to a counter may perform counter operations.',
            ]);
        }
    }

    private function lockOwnedOpenCounter(User $actor): Counter
    {
        $counter = DbTransaction::lockForUpdate(
            Counter::query()->whereKey($actor->counter_id)
        )->first();

        if (! $counter || ! $counter->is_active) {
            throw ValidationException::withMessages([
                'counter' => 'Your assigned counter is inactive.',
            ]);
        }

        if (! $counter->is_open || $counter->operator_user_id !== $actor->id) {
            throw ValidationException::withMessages([
                'counter' => 'You must own the open counter to perform this action.',
            ]);
        }

        return $counter;
    }

    /**
     * @return list<int>
     */
    private function eligibleServiceIds(int $counterId): array
    {
        return Service::query()
            ->where('is_active', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->whereHas('counters', fn ($q) => $q->where('tq_counters.id', $counterId))
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function scopedKey(string $action, int $actorId, int $targetId, string $requestKey): string
    {
        $clean = trim($requestKey);
        if ($clean === '') {
            throw ValidationException::withMessages([
                'request_key' => 'A valid request key is required.',
            ]);
        }

        return hash('sha256', "{$action}:{$actorId}:{$targetId}:{$clean}");
    }
}
