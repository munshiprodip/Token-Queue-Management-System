<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\OrganizationSetting;
use App\Models\User;
use App\Support\DbTransaction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class VoiceSettingsService
{
    public const CACHE_KEY = 'tqms.voice_settings';

    /** @var array<string, mixed>|null */
    private ?array $inMemory = null;

    /**
     * @return array{
     *   enabled: bool,
     *   voice_name: ?string,
     *   rate: float,
     *   pitch: float,
     *   volume: int,
     *   repeat_count: int
     * }
     */
    public function defaults(): array
    {
        return [
            'enabled' => true,
            'voice_name' => null,
            'rate' => 0.90,
            'pitch' => 1.00,
            'volume' => 100,
            'repeat_count' => 1,
        ];
    }

    /**
     * @return array{
     *   enabled: bool,
     *   voice_name: ?string,
     *   rate: float,
     *   pitch: float,
     *   volume: int,
     *   repeat_count: int
     * }
     */
    public function current(): array
    {
        if ($this->inMemory !== null) {
            return $this->inMemory;
        }

        $data = Cache::rememberForever(self::CACHE_KEY, function (): array {
            if (! Schema::hasTable('organization_settings') || ! Schema::hasColumn('organization_settings', 'voice_enabled')) {
                return $this->defaults();
            }

            $record = OrganizationSetting::query()->orderBy('id')->first();
            if (! $record) {
                return $this->defaults();
            }

            return [
                'enabled' => (bool) $record->voice_enabled,
                'voice_name' => $record->voice_name ? trim((string) $record->voice_name) : null,
                'rate' => (float) $record->voice_rate,
                'pitch' => (float) $record->voice_pitch,
                'volume' => (int) $record->voice_volume,
                'repeat_count' => (int) $record->voice_repeat_count,
            ];
        });

        $this->inMemory = $data;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function update(User $admin, array $data): array
    {
        if (! $admin->is_active || $admin->role !== UserRole::ADMIN) {
            throw ValidationException::withMessages([
                'voice' => 'Only active administrators may update voice announcement settings.',
            ]);
        }

        $voiceName = isset($data['voice_name']) ? trim((string) $data['voice_name']) : null;
        if ($voiceName === '') {
            $voiceName = null;
        }

        $payload = [
            'voice_enabled' => (bool) ($data['enabled'] ?? true),
            'voice_name' => $voiceName,
            'voice_rate' => round(max(0.5, min(1.5, (float) ($data['rate'] ?? 0.90))), 2),
            'voice_pitch' => round(max(0.5, min(1.5, (float) ($data['pitch'] ?? 1.00))), 2),
            'voice_volume' => max(0, min(100, (int) ($data['volume'] ?? 100))),
            'voice_repeat_count' => in_array((int) ($data['repeat_count'] ?? 1), [1, 2], true) ? (int) $data['repeat_count'] : 1,
            'updated_by' => $admin->id,
        ];

        DbTransaction::run(function () use ($payload): void {
            $record = DbTransaction::lockForUpdate(
                OrganizationSetting::query()->orderBy('id')
            )->first();

            if ($record) {
                $record->update($payload);
            } else {
                OrganizationSetting::create(array_merge($payload, [
                    'organization_name' => (string) config('tqms.hospital_name', 'Khwaja Yunus Ali Medical College & Hospital'),
                ]));
            }
        });

        $this->invalidateCache();

        return $this->current();
    }

    /**
     * @return array<string, mixed>
     */
    public function resetDefaults(User $admin): array
    {
        return $this->update($admin, $this->defaults());
    }

    public function invalidateCache(): void
    {
        $this->inMemory = null;
        Cache::forget(self::CACHE_KEY);
    }
}
