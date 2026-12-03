<?php

namespace App\Services;

use App\Enums\TokenEventType;
use App\Enums\TokenStatus;
use App\Enums\UserRole;
use App\Models\Service;
use App\Models\ServiceTokenReset;
use App\Models\Token;
use App\Models\TokenEvent;
use App\Models\TokenSequence;
use App\Models\User;
use App\Support\DbTransaction;
use App\Support\TqmsTime;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class ServiceTokenResetService
{
    public const TYPE_WAITING_QUEUE = 'WAITING_QUEUE';

    public const TYPE_TOKEN_SEQUENCE = 'TOKEN_SEQUENCE';

    /**
     * @return array<string, mixed>
     */
    public function summarizeScope(int $serviceId, string $tokenDate): array
    {
        $service = Service::query()->with('category')->findOrFail($serviceId);

        $counts = Token::query()
            ->where('service_id', $service->id)
            ->where('token_date', $tokenDate)
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $waiting = (int) ($counts[TokenStatus::WAITING->value] ?? 0);
        $called = (int) ($counts[TokenStatus::CALLED->value] ?? 0);
        $completed = (int) ($counts[TokenStatus::COMPLETED->value] ?? 0);
        $skipped = (int) ($counts[TokenStatus::SKIPPED->value] ?? 0);
        $cancelled = (int) ($counts[TokenStatus::CANCELLED->value] ?? 0);
        $totalIssued = $waiting + $called + $completed + $skipped + $cancelled;

        $lastTokenNo = Token::query()
            ->where('service_id', $service->id)
            ->where('token_date', $tokenDate)
            ->orderByDesc('serial_no')
            ->orderByDesc('id')
            ->value('token_no');

        $currentSequence = (int) (TokenSequence::query()
            ->where('service_id', $service->id)
            ->where('token_date', $tokenDate)
            ->value('last_serial') ?? 0);

        $fingerprint = $this->buildFingerprint(
            $totalIssued,
            $waiting,
            $called,
            $completed,
            $skipped,
            $cancelled,
            $currentSequence
        );

        return [
            'service' => $service,
            'token_date' => $tokenDate,
            'total_issued' => $totalIssued,
            'waiting_count' => $waiting,
            'called_count' => $called,
            'completed_count' => $completed,
            'skipped_count' => $skipped,
            'cancelled_count' => $cancelled,
            'affected_queue_count' => $waiting + $skipped,
            'last_token_no' => $lastTokenNo,
            'current_sequence' => $currentSequence,
            'next_after_queue_reset' => $this->formatTokenNo($service->token_prefix, $currentSequence + 1),
            'next_after_sequence_reset' => $this->formatTokenNo($service->token_prefix, 1),
            'can_reset_waiting_queue' => $called === 0 && ($waiting + $skipped) > 0,
            'can_reset_sequence' => $totalIssued === 0,
            'fingerprint' => $fingerprint,
        ];
    }

    /**
     * @param  array{
     *   service_id: int,
     *   token_date: string,
     *   reset_type: string,
     *   reason: string,
     *   request_key: string,
     *   expected_fingerprint?: string|null
     * }  $params
     */
    public function executeReset(User $admin, array $params, ?CarbonInterface $now = null): ServiceTokenReset
    {
        if (! $admin->is_active || $admin->role !== UserRole::ADMIN) {
            throw ValidationException::withMessages([
                'reset' => 'Only active administrators may execute service token resets.',
            ]);
        }

        $serviceId = (int) ($params['service_id'] ?? 0);
        $tokenDate = trim((string) ($params['token_date'] ?? ''));
        $resetType = (string) ($params['reset_type'] ?? '');
        $reason = trim((string) ($params['reason'] ?? ''));
        $rawKey = trim((string) ($params['request_key'] ?? ''));
        $expectedFingerprint = isset($params['expected_fingerprint']) && $params['expected_fingerprint'] !== ''
            ? (string) $params['expected_fingerprint']
            : null;

        if (! in_array($resetType, [self::TYPE_WAITING_QUEUE, self::TYPE_TOKEN_SEQUENCE], true)) {
            throw ValidationException::withMessages([
                'reset_type' => 'Invalid reset type selected.',
            ]);
        }

        if ($reason === '' || strlen($reason) > 255) {
            throw ValidationException::withMessages([
                'reason' => 'A valid reset reason (up to 255 characters) is required.',
            ]);
        }

        if ($rawKey === '' || strlen($rawKey) > 64) {
            throw ValidationException::withMessages([
                'request_key' => 'A valid reset request key is required.',
            ]);
        }

        $today = TqmsTime::todayDate($now);
        if ($tokenDate === '' || $tokenDate < $today) {
            throw ValidationException::withMessages([
                'token_date' => "Historical service dates before {$today} cannot be reset.",
            ]);
        }

        $scopedKey = hash('sha256', "service-reset:{$admin->id}:{$serviceId}:{$tokenDate}:{$resetType}:{$rawKey}");
        $instant = $now ? CarbonImmutable::instance($now)->setTimezone('UTC') : TqmsTime::nowUtc();

        return DbTransaction::run(function () use (
            $admin,
            $serviceId,
            $tokenDate,
            $resetType,
            $reason,
            $scopedKey,
            $expectedFingerprint,
            $instant
        ): ServiceTokenReset {
            $existing = ServiceTokenReset::query()->where('request_key', $scopedKey)->first();
            if ($existing) {
                return $existing;
            }

            // Lock order: Service -> TokenSequence -> Token (consistent with TokenIssuanceService and QueueService).
            $service = DbTransaction::lockForUpdate(
                Service::query()->whereKey($serviceId)
            )->first();

            if (! $service) {
                throw ValidationException::withMessages([
                    'service_id' => 'The selected service does not exist.',
                ]);
            }

            $sequence = DbTransaction::lockForUpdate(
                TokenSequence::query()
                    ->where('service_id', $service->id)
                    ->where('token_date', $tokenDate)
            )->first();

            $tokens = DbTransaction::lockForUpdate(
                Token::query()
                    ->where('service_id', $service->id)
                    ->where('token_date', $tokenDate)
                    ->orderBy('id')
            )->get();

            $waiting = $tokens->where('status', TokenStatus::WAITING)->count();
            $called = $tokens->where('status', TokenStatus::CALLED)->count();
            $completed = $tokens->where('status', TokenStatus::COMPLETED)->count();
            $skipped = $tokens->where('status', TokenStatus::SKIPPED)->count();
            $cancelled = $tokens->where('status', TokenStatus::CANCELLED)->count();
            $totalIssued = $tokens->count();
            $previousSequence = (int) ($sequence?->last_serial ?? 0);

            $currentFingerprint = $this->buildFingerprint(
                $totalIssued,
                $waiting,
                $called,
                $completed,
                $skipped,
                $cancelled,
                $previousSequence
            );

            if ($expectedFingerprint !== null && $expectedFingerprint !== $currentFingerprint) {
                throw ValidationException::withMessages([
                    'reset' => 'The queue state changed since confirmation was opened. Review the refreshed summary and try again.',
                ]);
            }

            $affectedCount = 0;
            $newSequence = $previousSequence;

            if ($resetType === self::TYPE_WAITING_QUEUE) {
                if ($called > 0) {
                    throw ValidationException::withMessages([
                        'reset' => 'Cannot reset waiting queue while tokens are currently CALLED at a counter. Complete or skip active tokens first.',
                    ]);
                }

                $targetTokens = $tokens->filter(
                    fn (Token $t) => in_array($t->status, [TokenStatus::WAITING, TokenStatus::SKIPPED], true)
                );

                foreach ($targetTokens as $token) {
                    $oldStatus = $token->status;
                    $oldCounterId = $token->counter_id;

                    $token->update([
                        'status' => TokenStatus::CANCELLED,
                        'counter_id' => null,
                        'last_updated_by' => $admin->id,
                        'last_updated_at' => $instant,
                    ]);

                    TokenEvent::create([
                        'token_id' => $token->id,
                        'event_type' => TokenEventType::CANCEL,
                        'old_status' => $oldStatus,
                        'new_status' => TokenStatus::CANCELLED,
                        'counter_id' => $oldCounterId,
                        'action_by' => $admin->id,
                        'action_at' => $instant,
                        'reason' => "Queue Reset: {$reason}",
                        'request_key' => hash('sha256', "reset:{$scopedKey}:{$token->id}"),
                    ]);

                    $affectedCount++;
                }
            } else {
                // TYPE_TOKEN_SEQUENCE
                if ($totalIssued > 0) {
                    throw ValidationException::withMessages([
                        'reset' => 'Cannot reset token sequence because tokens have already been issued for this service and date. Use Reset Waiting Queue instead.',
                    ]);
                }

                if ($sequence) {
                    $sequence->update(['last_serial' => 0]);
                }

                $newSequence = 0;
                $affectedCount = 0;
            }

            return ServiceTokenReset::create([
                'service_id' => $service->id,
                'token_date' => $tokenDate,
                'reset_type' => $resetType,
                'previous_sequence' => $previousSequence,
                'new_sequence' => $newSequence,
                'affected_tokens_count' => $affectedCount,
                'reason' => $reason,
                'reset_by' => $admin->id,
                'request_key' => $scopedKey,
                'reset_at' => $instant,
            ]);
        });
    }

    private function formatTokenNo(string $prefix, int $serial): string
    {
        return $prefix.'-'.str_pad((string) $serial, 3, '0', STR_PAD_LEFT);
    }

    private function buildFingerprint(
        int $totalIssued,
        int $waiting,
        int $called,
        int $completed,
        int $skipped,
        int $cancelled,
        int $currentSequence
    ): string {
        return hash('sha256', implode('|', [
            $totalIssued,
            $waiting,
            $called,
            $completed,
            $skipped,
            $cancelled,
            $currentSequence,
        ]));
    }
}
