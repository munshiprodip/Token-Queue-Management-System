<?php

namespace App\Services;

use App\Enums\TokenEventType;
use App\Enums\TokenStatus;
use App\Enums\UserRole;
use App\Models\Counter;
use App\Models\Issuer;
use App\Models\Service;
use App\Models\Token;
use App\Models\TokenEvent;
use App\Models\TokenSequence;
use App\Models\User;
use App\Support\DbTransaction;
use App\Support\IssuerSchedule;
use App\Support\TqmsTime;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

class TokenIssuanceService
{
    /**
     * Issue a new token atomically or return the existing token for a matching idempotency key.
     *
     * @return array{token: Token, reused: bool, open_counters_count: int}
     */
    public function issueToken(User $actor, int $serviceId, string $requestKey, ?CarbonInterface $now = null): array
    {
        $cleanKey = $this->validateRequestKey($requestKey);

        if (! $actor->is_active || $actor->role !== UserRole::ISSUER || ! $actor->issuer_id) {
            throw ValidationException::withMessages([
                'service_id' => 'Only an active user assigned to a token issuer may issue tokens.',
            ]);
        }

        return $this->issueFromIssuer($actor, (int) $actor->issuer_id, $serviceId, $cleanKey, $now);
    }

    /**
     * Issue a new token from an unauthenticated self-service kiosk identified by issuer slug.
     *
     * @return array{token: Token, reused: bool, open_counters_count: int}
     */
    public function issueKioskToken(string $issuerSlug, int $serviceId, string $requestKey, ?CarbonInterface $now = null): array
    {
        $cleanKey = $this->validateRequestKey($requestKey);

        $issuer = Issuer::query()->where('slug', trim($issuerSlug))->first();
        if (! $issuer || ! $issuer->is_active) {
            throw ValidationException::withMessages([
                'kiosk' => 'This self-service kiosk is inactive or unavailable.',
            ]);
        }

        return $this->issueFromIssuer(null, $issuer->id, $serviceId, $cleanKey, $now);
    }

    private function validateRequestKey(string $requestKey): string
    {
        $cleanKey = trim($requestKey);
        if ($cleanKey === '' || strlen($cleanKey) > 64) {
            throw ValidationException::withMessages([
                'request_key' => 'A valid issue request key is required.',
            ]);
        }

        return $cleanKey;
    }

    /**
     * @return array{token: Token, reused: bool, open_counters_count: int}
     */
    private function issueFromIssuer(?User $actor, int $issuerId, int $serviceId, string $cleanKey, ?CarbonInterface $now = null): array
    {
        $actorId = $actor?->id;

        return DbTransaction::run(function () use ($actorId, $issuerId, $serviceId, $cleanKey, $now): array {
            $existing = Token::query()
                ->with(['service', 'issuer'])
                ->where('issue_request_key', $cleanKey)
                ->first();

            if ($existing) {
                if (
                    $existing->issued_by !== $actorId
                    || $existing->issuer_id !== $issuerId
                    || $existing->service_id !== $serviceId
                ) {
                    throw ValidationException::withMessages([
                        'request_key' => 'This request key has already been used for a different actor, issuer, or service.',
                    ]);
                }

                return [
                    'token' => $existing,
                    'reused' => true,
                    'open_counters_count' => $this->countOpenActiveCounters($serviceId),
                ];
            }

            $service = DbTransaction::lockForUpdate(
                Service::query()->with('category')->whereKey($serviceId)
            )->first();

            if (! $service || ! $service->is_active || ! $service->category || ! $service->category->is_active) {
                throw ValidationException::withMessages([
                    'service_id' => 'The selected service or its category is inactive.',
                ]);
            }

            $instant = $now
                ? CarbonImmutable::instance($now)->setTimezone('UTC')
                : TqmsTime::nowUtc();

            $issuer = Issuer::query()->whereKey($issuerId)->first();
            if (! $issuer || ! $issuer->is_active) {
                throw ValidationException::withMessages([
                    'service_id' => 'This token issuer is currently inactive.',
                ]);
            }

            if (! IssuerSchedule::isWithinWorkingHours($issuer, $instant)) {
                throw ValidationException::withMessages([
                    'service_id' => 'Token issuing is currently closed for this issuing point.',
                ]);
            }

            $mappedToIssuer = $issuer->services()->where('tq_services.id', $service->id)->exists();
            if (! $mappedToIssuer) {
                throw ValidationException::withMessages([
                    'service_id' => 'The selected service is not assigned to this token issuer.',
                ]);
            }

            $activeCountersCount = Counter::query()
                ->where('is_active', true)
                ->whereHas('services', fn ($q) => $q->where('tq_services.id', $service->id))
                ->count();

            if ($activeCountersCount === 0) {
                throw ValidationException::withMessages([
                    'service_id' => "No active counter is configured for {$service->name}. Token cannot be issued.",
                ]);
            }

            $openCountersCount = $this->countOpenActiveCounters($service->id);

            $serviceDate = IssuerSchedule::calculateServiceDate($issuer, $instant);

            $sequence = $this->nextSequence($service->id, $serviceDate);
            $serial = $sequence->last_serial;
            $tokenNo = $service->token_prefix.'-'.str_pad((string) $serial, 3, '0', STR_PAD_LEFT);

            try {
                $token = Token::create([
                    'token_date' => $serviceDate,
                    'token_no' => $tokenNo,
                    'serial_no' => $serial,
                    'service_id' => $service->id,
                    'issuer_id' => $issuer->id,
                    'counter_id' => null,
                    'status' => TokenStatus::WAITING,
                    'issued_by' => $actorId,
                    'issued_at' => $instant,
                    'queued_at' => $instant,
                    'last_updated_by' => $actorId,
                    'last_updated_at' => $instant,
                    'issue_request_key' => $cleanKey,
                ]);
            } catch (QueryException $e) {
                $raced = Token::query()
                    ->with(['service', 'issuer'])
                    ->where('issue_request_key', $cleanKey)
                    ->first();

                if ($raced && $raced->issued_by === $actorId && $raced->issuer_id === $issuerId && $raced->service_id === $serviceId) {
                    return [
                        'token' => $raced,
                        'reused' => true,
                        'open_counters_count' => $openCountersCount,
                    ];
                }

                throw $e;
            }

            $eventKeyPrefix = $actorId !== null ? "issue:{$actorId}" : "issue:kiosk:{$issuer->id}";

            TokenEvent::create([
                'token_id' => $token->id,
                'event_type' => TokenEventType::ISSUE,
                'old_status' => null,
                'new_status' => TokenStatus::WAITING,
                'counter_id' => null,
                'action_by' => $actorId,
                'action_at' => $instant,
                'reason' => null,
                'request_key' => hash('sha256', "{$eventKeyPrefix}:{$cleanKey}"),
            ]);

            $token->load(['service', 'issuer']);

            return [
                'token' => $token,
                'reused' => false,
                'open_counters_count' => $openCountersCount,
            ];
        });
    }

    public function recordReprint(User $actor, int $tokenId, ?string $requestKey = null): Token
    {
        if (! $actor->is_active || $actor->role !== UserRole::ISSUER || ! $actor->issuer_id) {
            throw ValidationException::withMessages([
                'token' => 'Unauthorized to reprint tokens.',
            ]);
        }

        $scopedKey = $requestKey ? hash('sha256', "reprint:{$actor->id}:{$tokenId}:".trim($requestKey)) : null;

        return DbTransaction::run(function () use ($actor, $tokenId, $scopedKey): Token {
            $token = Token::query()->with(['service', 'issuer'])->findOrFail($tokenId);

            if ($token->issuer_id !== $actor->issuer_id) {
                throw ValidationException::withMessages([
                    'token' => 'You can only reprint tokens issued at your assigned issuer.',
                ]);
            }

            if (! $token->issuer || ! IssuerSchedule::isWithinWorkingHours($token->issuer)) {
                throw ValidationException::withMessages([
                    'token' => 'Reprinting is closed outside this issuing point\'s working hours.',
                ]);
            }

            if ($scopedKey && TokenEvent::query()->where('request_key', $scopedKey)->exists()) {
                return $token;
            }

            TokenEvent::create([
                'token_id' => $token->id,
                'event_type' => TokenEventType::REPRINT,
                'old_status' => $token->status,
                'new_status' => $token->status,
                'counter_id' => $token->counter_id,
                'action_by' => $actor->id,
                'action_at' => TqmsTime::nowUtc(),
                'reason' => null,
                'request_key' => $scopedKey,
            ]);

            return $token;
        });
    }

    public function cancelWaitingToken(User $actor, int $tokenId, ?string $reason = null, ?string $requestKey = null): Token
    {
        if (! $actor->is_active) {
            throw ValidationException::withMessages([
                'token' => 'Inactive users cannot cancel tokens.',
            ]);
        }

        $cleanReason = $reason !== null ? trim($reason) : null;
        if ($cleanReason === '') {
            $cleanReason = null;
        }

        $scopedKey = $requestKey ? hash('sha256', "cancel:{$actor->id}:{$tokenId}:".trim($requestKey)) : null;

        return DbTransaction::run(function () use ($actor, $tokenId, $cleanReason, $scopedKey): Token {
            if ($scopedKey && TokenEvent::query()->where('request_key', $scopedKey)->exists()) {
                return Token::query()->with(['service', 'issuer'])->findOrFail($tokenId);
            }

            $tokenSnapshot = Token::query()->findOrFail($tokenId);

            // Lock service first to keep lock ordering consistent with issuance and counter operations.
            DbTransaction::lockForUpdate(
                Service::query()->whereKey($tokenSnapshot->service_id)
            )->first();

            $token = DbTransaction::lockForUpdate(
                Token::query()->with(['service', 'issuer'])->whereKey($tokenId)
            )->firstOrFail();

            if ($actor->role === UserRole::ISSUER) {
                if ($token->issuer_id !== $actor->issuer_id || $token->issued_by !== $actor->id) {
                    throw ValidationException::withMessages([
                        'token' => 'You may only cancel WAITING tokens that you issued.',
                    ]);
                }
            } elseif ($actor->role !== UserRole::ADMIN) {
                throw ValidationException::withMessages([
                    'token' => 'You are not authorized to cancel tokens.',
                ]);
            }

            if ($token->status !== TokenStatus::WAITING) {
                throw ValidationException::withMessages([
                    'token' => "Token {$token->token_no} cannot be cancelled because its status is {$token->status->value}.",
                ]);
            }

            $now = TqmsTime::nowUtc();

            $token->update([
                'status' => TokenStatus::CANCELLED,
                'last_updated_by' => $actor->id,
                'last_updated_at' => $now,
            ]);

            TokenEvent::create([
                'token_id' => $token->id,
                'event_type' => TokenEventType::CANCEL,
                'old_status' => TokenStatus::WAITING,
                'new_status' => TokenStatus::CANCELLED,
                'counter_id' => null,
                'action_by' => $actor->id,
                'action_at' => $now,
                'reason' => $cleanReason,
                'request_key' => $scopedKey,
            ]);

            return $token->fresh(['service', 'issuer']);
        });
    }

    private function nextSequence(int $serviceId, string $businessDate): TokenSequence
    {
        $sequence = DbTransaction::lockForUpdate(
            TokenSequence::query()
                ->where('service_id', $serviceId)
                ->where('token_date', $businessDate)
        )->first();

        if (! $sequence) {
            try {
                $sequence = TokenSequence::create([
                    'service_id' => $serviceId,
                    'token_date' => $businessDate,
                    'last_serial' => 0,
                ]);
            } catch (QueryException) {
                $sequence = DbTransaction::lockForUpdate(
                    TokenSequence::query()
                        ->where('service_id', $serviceId)
                        ->where('token_date', $businessDate)
                )->firstOrFail();
            }
        }

        $sequence->increment('last_serial');
        $sequence->refresh();

        return $sequence;
    }

    private function countOpenActiveCounters(int $serviceId): int
    {
        return Counter::query()
            ->where('is_active', true)
            ->where('is_open', true)
            ->whereHas('services', fn ($q) => $q->where('tq_services.id', $serviceId))
            ->count();
    }
}
