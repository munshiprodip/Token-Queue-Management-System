<?php

namespace App\Services;

use App\Enums\TokenStatus;
use App\Enums\UserRole;
use App\Models\Counter;
use App\Models\Issuer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Token;
use App\Models\TokenSequence;
use App\Models\User;
use App\Support\DbTransaction;
use App\Support\ServiceIcons;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MasterDataService
{
    /**
     * @var list<string>
     */
    private const UNRESOLVED_STATUSES = [
        TokenStatus::WAITING->value,
        TokenStatus::CALLED->value,
        TokenStatus::SKIPPED->value,
    ];

    public function saveCategory(?int $categoryId, array $data): ServiceCategory
    {
        return DbTransaction::run(function () use ($categoryId, $data): ServiceCategory {
            $name = trim((string) $data['name']);
            $displayOrder = (int) ($data['display_order'] ?? 0);
            $isActive = (bool) ($data['is_active'] ?? true);

            if ($categoryId) {
                $category = DbTransaction::lockForUpdate(
                    ServiceCategory::query()->whereKey($categoryId)
                )->firstOrFail();

                if ($category->is_active && ! $isActive) {
                    $serviceIds = Service::query()
                        ->where('category_id', $category->id)
                        ->orderBy('id')
                        ->pluck('id')
                        ->all();

                    if ($serviceIds !== []) {
                        DbTransaction::lockForUpdate(
                            Service::query()->whereIn('id', $serviceIds)->orderBy('id')
                        )->get();

                        $hasUnresolved = Token::query()
                            ->whereIn('service_id', $serviceIds)
                            ->whereIn('status', self::UNRESOLVED_STATUSES)
                            ->exists();

                        if ($hasUnresolved) {
                            throw ValidationException::withMessages([
                                'is_active' => 'Cannot deactivate this category while its services have unresolved tokens.',
                            ]);
                        }
                    }
                }

                $category->update([
                    'name' => $name,
                    'display_order' => $displayOrder,
                    'is_active' => $isActive,
                ]);

                return $category->fresh();
            }

            return ServiceCategory::create([
                'name' => $name,
                'display_order' => $displayOrder,
                'is_active' => $isActive,
            ]);
        });
    }

    public function saveService(?int $serviceId, array $data): Service
    {
        return DbTransaction::run(function () use ($serviceId, $data): Service {
            $categoryId = (int) $data['category_id'];
            $name = trim((string) $data['name']);
            $prefix = Str::upper(trim((string) $data['token_prefix']));
            $icon = isset($data['icon']) && trim((string) $data['icon']) !== '' ? trim((string) $data['icon']) : null;
            $displayOrder = (int) ($data['display_order'] ?? 0);
            $isActive = (bool) ($data['is_active'] ?? true);

            if (! ServiceIcons::isValid($icon)) {
                throw ValidationException::withMessages([
                    'icon' => 'Invalid service icon selected.',
                ]);
            }

            $category = ServiceCategory::query()->whereKey($categoryId)->firstOrFail();

            if ($serviceId) {
                $service = DbTransaction::lockForUpdate(
                    Service::query()->whereKey($serviceId)
                )->firstOrFail();

                if ($service->category_id !== $categoryId && ! $category->is_active) {
                    $hasUnresolved = Token::query()
                        ->where('service_id', $service->id)
                        ->whereIn('status', self::UNRESOLVED_STATUSES)
                        ->exists();

                    if ($hasUnresolved) {
                        throw ValidationException::withMessages([
                            'category_id' => 'Cannot move a service with unresolved tokens to an inactive category.',
                        ]);
                    }
                }

                if ($service->token_prefix !== $prefix) {
                    $hasUsedPrefix = Token::query()->where('service_id', $service->id)->exists()
                        || TokenSequence::query()->where('service_id', $service->id)->exists();

                    if ($hasUsedPrefix) {
                        throw ValidationException::withMessages([
                            'token_prefix' => 'Token prefix cannot be changed after tokens or sequences have been generated for this service.',
                        ]);
                    }
                }

                if ($service->is_active && ! $isActive) {
                    $hasUnresolved = Token::query()
                        ->where('service_id', $service->id)
                        ->whereIn('status', self::UNRESOLVED_STATUSES)
                        ->exists();

                    if ($hasUnresolved) {
                        throw ValidationException::withMessages([
                            'is_active' => 'Cannot deactivate this service while unresolved tokens exist.',
                        ]);
                    }
                }

                $service->update([
                    'category_id' => $categoryId,
                    'name' => $name,
                    'token_prefix' => $prefix,
                    'icon' => $icon,
                    'display_order' => $displayOrder,
                    'is_active' => $isActive,
                ]);

                return $service->fresh();
            }

            return Service::create([
                'category_id' => $categoryId,
                'name' => $name,
                'token_prefix' => $prefix,
                'icon' => $icon,
                'display_order' => $displayOrder,
                'is_active' => $isActive,
            ]);
        });
    }

    public function saveIssuer(?int $issuerId, array $data, array $serviceIds): Issuer
    {
        $normalizedServiceIds = collect($serviceIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->sort()
            ->values()
            ->all();

        return DbTransaction::run(function () use ($issuerId, $data, $normalizedServiceIds): Issuer {
            $name = trim((string) $data['name']);
            $location = isset($data['location']) ? trim((string) $data['location']) : null;
            $isActive = (bool) ($data['is_active'] ?? true);
            $rawSlug = isset($data['slug']) ? trim((string) $data['slug']) : '';
            $cutoffTime = \App\Support\IssuerSchedule::normalizeTime($data['token_cutoff_time'] ?? '06:00:00') ?? '06:00:00';
            $is24Hours = (bool) ($data['is_24_hours'] ?? false);
            $workStart = $is24Hours ? null : \App\Support\IssuerSchedule::normalizeTime($data['work_start_time'] ?? null);
            $workEnd = $is24Hours ? null : \App\Support\IssuerSchedule::normalizeTime($data['work_end_time'] ?? null);

            if (! $is24Hours && $workStart !== null && $workEnd !== null && $workStart === $workEnd) {
                throw ValidationException::withMessages([
                    'work_end_time' => 'Working end time must differ from start time unless 24-hour operation is enabled.',
                ]);
            }

            if ($normalizedServiceIds !== []) {
                DbTransaction::lockForUpdate(
                    Service::query()->whereIn('id', $normalizedServiceIds)->orderBy('id')
                )->get();
            }

            if ($issuerId) {
                $issuer = DbTransaction::lockForUpdate(
                    Issuer::query()->whereKey($issuerId)
                )->firstOrFail();

                $slug = $rawSlug !== '' ? Str::slug($rawSlug) : $issuer->slug;

                $issuer->update([
                    'name' => $name,
                    'slug' => $slug,
                    'location' => $location !== '' ? $location : null,
                    'is_active' => $isActive,
                    'token_cutoff_time' => $cutoffTime,
                    'work_start_time' => $workStart,
                    'work_end_time' => $workEnd,
                    'is_24_hours' => $is24Hours,
                ]);
            } else {
                $slug = $rawSlug !== '' ? Str::slug($rawSlug) : Str::slug($name);

                $issuer = Issuer::create([
                    'name' => $name,
                    'slug' => $slug,
                    'location' => $location !== '' ? $location : null,
                    'is_active' => $isActive,
                    'token_cutoff_time' => $cutoffTime,
                    'work_start_time' => $workStart,
                    'work_end_time' => $workEnd,
                    'is_24_hours' => $is24Hours,
                ]);
            }

            $issuer->services()->sync($normalizedServiceIds);

            return $issuer->fresh('services');
        });
    }

    public function saveCounter(?int $counterId, array $data, array $serviceIds): Counter
    {
        $normalizedServiceIds = collect($serviceIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->sort()
            ->values()
            ->all();

        return DbTransaction::run(function () use ($counterId, $data, $normalizedServiceIds): Counter {
            $code = Str::upper(trim((string) $data['code']));
            $name = trim((string) $data['name']);
            $location = isset($data['location']) ? trim((string) $data['location']) : null;
            $isActive = (bool) ($data['is_active'] ?? true);

            if ($counterId) {
                // Lock counter first, then services in ascending ID order.
                $counter = DbTransaction::lockForUpdate(
                    Counter::query()->whereKey($counterId)
                )->firstOrFail();

                $existingServiceIds = $counter->services()->pluck('tq_services.id')->map(fn ($id) => (int) $id)->all();
                $allAffectedServiceIds = collect(array_merge($existingServiceIds, $normalizedServiceIds))
                    ->unique()
                    ->sort()
                    ->values()
                    ->all();

                if ($allAffectedServiceIds !== []) {
                    DbTransaction::lockForUpdate(
                        Service::query()->whereIn('id', $allAffectedServiceIds)->orderBy('id')
                    )->get();
                }

                if ($counter->is_active && ! $isActive) {
                    if ($counter->is_open) {
                        throw ValidationException::withMessages([
                            'is_active' => 'Cannot deactivate an open counter. Close or recover the counter first.',
                        ]);
                    }

                    $this->ensureServicesRetainEligibleCounter($existingServiceIds, $counter->id, 'is_active');
                }

                $removedServiceIds = array_values(array_diff($existingServiceIds, $normalizedServiceIds));
                if ($removedServiceIds !== []) {
                    $activeClaimForRemoved = Token::query()
                        ->where('counter_id', $counter->id)
                        ->where('status', TokenStatus::CALLED->value)
                        ->whereIn('service_id', $removedServiceIds)
                        ->exists();

                    if ($activeClaimForRemoved) {
                        throw ValidationException::withMessages([
                            'service_ids' => 'Cannot remove a service mapping that is currently CALLED at this counter.',
                        ]);
                    }

                    $this->ensureServicesRetainEligibleCounter($removedServiceIds, $counter->id, 'service_ids');
                }

                $counter->update([
                    'code' => $code,
                    'name' => $name,
                    'location' => $location !== '' ? $location : null,
                    'is_active' => $isActive,
                ]);
            } else {
                if ($normalizedServiceIds !== []) {
                    DbTransaction::lockForUpdate(
                        Service::query()->whereIn('id', $normalizedServiceIds)->orderBy('id')
                    )->get();
                }

                $counter = Counter::create([
                    'code' => $code,
                    'name' => $name,
                    'location' => $location !== '' ? $location : null,
                    'is_active' => $isActive,
                    'is_open' => false,
                ]);
            }

            $counter->services()->sync($normalizedServiceIds);

            return $counter->fresh('services');
        });
    }

    public function releaseIdleCounter(int $counterId, int $actingAdminId, string $reason): Counter
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'releaseReason' => 'A recovery reason is required to release an open counter.',
            ]);
        }

        return DbTransaction::run(function () use ($counterId, $actingAdminId, $cleanReason): Counter {
            $counter = DbTransaction::lockForUpdate(
                Counter::query()->whereKey($counterId)
            )->firstOrFail();

            if (! $counter->is_open) {
                throw ValidationException::withMessages([
                    'releaseReason' => 'This counter is already closed.',
                ]);
            }

            $hasCalledToken = Token::query()
                ->where('counter_id', $counter->id)
                ->where('status', TokenStatus::CALLED->value)
                ->exists();

            if ($hasCalledToken) {
                throw ValidationException::withMessages([
                    'releaseReason' => 'This counter has an active CALLED token. Resolve the stranded token in Token Details & Recovery first.',
                ]);
            }

            $counter->update([
                'is_open' => false,
                'operator_user_id' => null,
                'last_action_by' => $actingAdminId,
                'last_action_at' => \App\Support\TqmsTime::nowUtc(),
                'last_action_reason' => $cleanReason,
            ]);

            return $counter->fresh();
        });
    }

    public function saveUser(?int $userId, array $data, int $actingAdminId): User
    {
        return DbTransaction::run(function () use ($userId, $data, $actingAdminId): User {
            $name = trim((string) $data['name']);
            $username = Str::lower(trim((string) $data['username']));
            $role = UserRole::tryFrom((string) ($data['role'] ?? ''));
            if (! $role) {
                throw ValidationException::withMessages([
                    'role' => 'Selected user role is invalid or no longer supported.',
                ]);
            }

            $isActive = (bool) ($data['is_active'] ?? true);

            $counterId = $role === UserRole::COUNTER_OPERATOR ? ((int) ($data['counter_id'] ?? 0) ?: null) : null;

            if ($role === UserRole::COUNTER_OPERATOR) {
                if (! $counterId) {
                    throw ValidationException::withMessages([
                        'counter_id' => 'An assigned service counter is required for the Counter Operator role.',
                    ]);
                }

                $activeCounterExists = Counter::query()
                    ->whereKey($counterId)
                    ->where('is_active', true)
                    ->exists();

                if (! $activeCounterExists) {
                    throw ValidationException::withMessages([
                        'counter_id' => 'The assigned service counter must be active.',
                    ]);
                }
            }

            if ($userId) {
                $user = DbTransaction::lockForUpdate(
                    User::query()->whereKey($userId)
                )->firstOrFail();

                if ($user->id === $actingAdminId && ! $isActive) {
                    throw ValidationException::withMessages([
                        'is_active' => 'You cannot deactivate your own administrator account.',
                    ]);
                }

                $ownsOpenCounter = Counter::query()
                    ->where('operator_user_id', $user->id)
                    ->where('is_open', true)
                    ->exists();

                if ($ownsOpenCounter) {
                    if (! $isActive) {
                        throw ValidationException::withMessages([
                            'is_active' => 'Cannot deactivate an operator who currently owns an open counter.',
                        ]);
                    }

                    if ($user->role !== $role || $user->counter_id !== $counterId) {
                        throw ValidationException::withMessages([
                            'role' => 'Cannot change role or counter assignment while this operator owns an open counter.',
                        ]);
                    }
                }

                $payload = [
                    'name' => $name,
                    'username' => $username,
                    'role' => $role,
                    'issuer_id' => null,
                    'counter_id' => $counterId,
                    'is_active' => $isActive,
                ];

                if (! empty($data['password'])) {
                    $payload['password'] = $data['password'];
                }

                $user->update($payload);

                return $user->fresh();
            }

            return User::create([
                'name' => $name,
                'username' => $username,
                'password' => (string) $data['password'],
                'role' => $role,
                'issuer_id' => null,
                'counter_id' => $counterId,
                'is_active' => $isActive,
            ]);
        });
    }

    /**
     * Ensure none of the given services would lose their last active mapped counter
     * while unresolved (WAITING or SKIPPED) tokens exist.
     *
     * @param  array<int, int>  $serviceIds
     */
    private function ensureServicesRetainEligibleCounter(array $serviceIds, int $excludingCounterId, string $errorField): void
    {
        foreach ($serviceIds as $serviceId) {
            $hasUnresolved = Token::query()
                ->where('service_id', $serviceId)
                ->whereIn('status', [TokenStatus::WAITING->value, TokenStatus::SKIPPED->value])
                ->exists();

            if (! $hasUnresolved) {
                continue;
            }

            $otherActiveCounterExists = Counter::query()
                ->where('id', '!=', $excludingCounterId)
                ->where('is_active', true)
                ->whereHas('services', fn ($q) => $q->where('tq_services.id', $serviceId))
                ->exists();

            if (! $otherActiveCounterExists) {
                $serviceName = Service::query()->whereKey($serviceId)->value('name') ?? "#{$serviceId}";

                throw ValidationException::withMessages([
                    $errorField => "Cannot remove/deactivate the last active counter for [{$serviceName}] while unresolved tokens exist.",
                ]);
            }
        }
    }
}
