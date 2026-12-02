<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\DisplayMedia;
use App\Models\OrganizationSetting;
use App\Models\User;
use App\Support\DbTransaction;
use App\Support\TqmsTime;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DisplayAdvertisementService
{
    public const SETTINGS_CACHE_KEY = 'tqms.display_ad_settings';

    public const MEDIA_DISK = 'public';

    public const MEDIA_DIRECTORY = 'display-media';

    /** @var array<string, mixed>|null */
    private ?array $inMemorySettings = null;

    /**
     * @return array{
     *   enabled: bool,
     *   position: string,
     *   area_percent: int,
     *   default_duration: int,
     *   media_fit: string,
     *   transition: string,
     *   video_audio_enabled: bool
     * }
     */
    public function defaults(): array
    {
        return [
            'enabled' => false,
            'position' => 'right',
            'area_percent' => 50,
            'default_duration' => 10,
            'media_fit' => 'contain',
            'transition' => 'fade',
            'video_audio_enabled' => false,
        ];
    }

    /**
     * @return array{
     *   enabled: bool,
     *   position: string,
     *   area_percent: int,
     *   default_duration: int,
     *   media_fit: string,
     *   transition: string,
     *   video_audio_enabled: bool
     * }
     */
    public function currentSettings(): array
    {
        if ($this->inMemorySettings !== null) {
            return $this->inMemorySettings;
        }

        $data = Cache::rememberForever(self::SETTINGS_CACHE_KEY, function (): array {
            if (! Schema::hasTable('organization_settings') || ! Schema::hasColumn('organization_settings', 'ad_enabled')) {
                return $this->defaults();
            }

            $record = OrganizationSetting::query()->orderBy('id')->first();
            if (! $record) {
                return $this->defaults();
            }

            $position = in_array($record->ad_position, ['left', 'right', 'bottom'], true)
                ? (string) $record->ad_position
                : 'right';

            $mediaFit = in_array($record->ad_media_fit, ['contain', 'cover'], true)
                ? (string) $record->ad_media_fit
                : 'contain';

            $transition = in_array($record->ad_transition, ['fade', 'none'], true)
                ? (string) $record->ad_transition
                : 'fade';

            return [
                'enabled' => (bool) $record->ad_enabled,
                'position' => $position,
                'area_percent' => max(25, min(65, (int) ($record->ad_area_percent ?? 50))),
                'default_duration' => max(3, min(300, (int) ($record->ad_default_duration ?? 10))),
                'media_fit' => $mediaFit,
                'transition' => $transition,
                'video_audio_enabled' => (bool) $record->ad_video_audio_enabled,
            ];
        });

        $this->inMemorySettings = $data;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function updateSettings(User $admin, array $data): array
    {
        $this->assertAdmin($admin);

        $current = $this->currentSettings();

        $rawPosition = $data['position'] ?? $current['position'];
        $position = in_array($rawPosition, ['left', 'right', 'bottom'], true)
            ? (string) $rawPosition
            : 'right';

        $rawFit = $data['media_fit'] ?? $current['media_fit'];
        $mediaFit = in_array($rawFit, ['contain', 'cover'], true)
            ? (string) $rawFit
            : 'contain';

        $rawTransition = $data['transition'] ?? $current['transition'];
        $transition = in_array($rawTransition, ['fade', 'none'], true)
            ? (string) $rawTransition
            : 'fade';

        $payload = [
            'ad_enabled' => (bool) ($data['enabled'] ?? $current['enabled']),
            'ad_position' => $position,
            'ad_area_percent' => max(25, min(65, (int) ($data['area_percent'] ?? $current['area_percent']))),
            'ad_default_duration' => max(3, min(300, (int) ($data['default_duration'] ?? $current['default_duration']))),
            'ad_media_fit' => $mediaFit,
            'ad_transition' => $transition,
            'ad_video_audio_enabled' => (bool) ($data['video_audio_enabled'] ?? $current['video_audio_enabled']),
            'updated_by' => $admin->id,
        ];

        DbTransaction::run(function () use ($payload): void {
            $record = DbTransaction::lockForUpdate(OrganizationSetting::query()->orderBy('id'))->first();
            if ($record) {
                $record->update($payload);
            } else {
                OrganizationSetting::create(array_merge([
                    'organization_name' => (string) config('tqms.hospital_name', 'Khwaja Yunus Ali Medical College & Hospital'),
                ], $payload));
            }
        });

        $this->invalidateCache();

        return $this->currentSettings();
    }

    /**
     * @return array<string, mixed>
     */
    public function resetSettingsDefaults(User $admin): array
    {
        return $this->updateSettings($admin, $this->defaults());
    }

    /**
     * @param  array<int, int>  $counterIds
     * @return array<int, array<string, mixed>>
     */
    public function eligibleMediaForCounters(array $counterIds, ?CarbonInterface $now = null): array
    {
        if (! Schema::hasTable('display_media')) {
            return [];
        }

        $settings = $this->currentSettings();
        if (! $settings['enabled']) {
            return [];
        }

        $today = TqmsTime::todayDate($now);
        $cleanCounterIds = array_values(array_unique(array_map('intval', $counterIds)));

        $items = DisplayMedia::query()
            ->where('is_active', true)
            ->where(function ($q) use ($today) {
                $q->whereNull('start_date')->orWhere('start_date', '<=', $today);
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', $today);
            })
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $playlist = [];
        $seenIds = [];

        foreach ($items as $media) {
            if (isset($seenIds[$media->id])) {
                continue;
            }

            $scope = is_array($media->counter_scope)
                ? array_values(array_unique(array_map('intval', $media->counter_scope)))
                : [];

            if ($scope !== [] && array_intersect($cleanCounterIds, $scope) === []) {
                continue;
            }

            if (! $media->file_path || ! Storage::disk(self::MEDIA_DISK)->exists($media->file_path)) {
                continue;
            }

            $seenIds[$media->id] = true;

            $playlist[] = [
                'id' => $media->id,
                'title' => $media->title,
                'media_type' => $media->media_type,
                'url' => Storage::disk(self::MEDIA_DISK)->url($media->file_path),
                'duration_seconds' => $media->media_type === 'image'
                    ? max(3, min(300, (int) ($media->duration_seconds ?: $settings['default_duration'])))
                    : null,
                'display_order' => (int) $media->display_order,
            ];
        }

        return $playlist;
    }

    /**
     * @param  array<string, mixed>  $settings
     * @param  array<int, array<string, mixed>>  $playlist
     */
    public function configSignature(array $settings, array $playlist): string
    {
        return hash('sha256', (string) json_encode([
            'settings' => $settings,
            'playlist' => $playlist,
        ]));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveMedia(User $admin, ?int $mediaId, array $data, ?UploadedFile $file = null): DisplayMedia
    {
        $this->assertAdmin($admin);

        $title = trim((string) ($data['title'] ?? ''));
        $mediaType = in_array($data['media_type'] ?? '', ['image', 'video'], true)
            ? (string) $data['media_type']
            : '';

        if ($title === '' || $mediaType === '') {
            throw ValidationException::withMessages([
                'title' => 'Title and valid media type are required.',
            ]);
        }

        $startDate = ! empty($data['start_date']) ? (string) $data['start_date'] : null;
        $endDate = ! empty($data['end_date']) ? (string) $data['end_date'] : null;
        if ($startDate && $endDate && $endDate < $startDate) {
            throw ValidationException::withMessages([
                'end_date' => 'End date must be on or after the start date.',
            ]);
        }

        $counterScope = collect($data['counter_scope'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $durationSeconds = $mediaType === 'image'
            ? max(3, min(300, (int) ($data['duration_seconds'] ?: $this->currentSettings()['default_duration'])))
            : null;

        $displayOrder = max(0, (int) ($data['display_order'] ?? 0));
        $isActive = (bool) ($data['is_active'] ?? true);

        $newFilePath = null;
        if ($file) {
            $newFilePath = $this->validateAndStoreUpload($file, $mediaType);
        } elseif (! $mediaId) {
            throw ValidationException::withMessages([
                'mediaFile' => 'Please upload a valid image or video file.',
            ]);
        }

        $oldPathToDelete = null;

        try {
            $media = DbTransaction::run(function () use (
                $admin,
                $mediaId,
                $title,
                $mediaType,
                $newFilePath,
                $durationSeconds,
                $displayOrder,
                $counterScope,
                $startDate,
                $endDate,
                $isActive,
                &$oldPathToDelete
            ): DisplayMedia {
                if ($mediaId) {
                    $existing = DbTransaction::lockForUpdate(
                        DisplayMedia::query()->whereKey($mediaId)
                    )->firstOrFail();

                    if (! $newFilePath && $existing->media_type !== $mediaType) {
                        throw ValidationException::withMessages([
                            'mediaFile' => 'Upload a new file when changing media type.',
                        ]);
                    }

                    if ($newFilePath && $existing->file_path !== $newFilePath) {
                        $oldPathToDelete = $existing->file_path;
                    }

                    $existing->update([
                        'title' => $title,
                        'media_type' => $mediaType,
                        'file_path' => $newFilePath ?? $existing->file_path,
                        'duration_seconds' => $durationSeconds,
                        'display_order' => $displayOrder,
                        'counter_scope' => $counterScope === [] ? null : $counterScope,
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                        'is_active' => $isActive,
                    ]);

                    return $existing->fresh();
                }

                return DisplayMedia::create([
                    'title' => $title,
                    'media_type' => $mediaType,
                    'file_path' => (string) $newFilePath,
                    'duration_seconds' => $durationSeconds,
                    'display_order' => $displayOrder,
                    'counter_scope' => $counterScope === [] ? null : $counterScope,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'is_active' => $isActive,
                    'created_by' => $admin->id,
                ]);
            });
        } catch (\Throwable $e) {
            if ($newFilePath) {
                Storage::disk(self::MEDIA_DISK)->delete($newFilePath);
            }
            throw $e;
        }

        if ($oldPathToDelete) {
            $this->deleteUnreferencedFile($oldPathToDelete);
        }

        $this->invalidateCache();

        return $media;
    }

    public function toggleActive(User $admin, int $mediaId): DisplayMedia
    {
        $this->assertAdmin($admin);

        $media = DbTransaction::run(function () use ($mediaId): DisplayMedia {
            $item = DbTransaction::lockForUpdate(
                DisplayMedia::query()->whereKey($mediaId)
            )->firstOrFail();

            $item->update(['is_active' => ! $item->is_active]);

            return $item->fresh();
        });

        $this->invalidateCache();

        return $media;
    }

    public function moveOrder(User $admin, int $mediaId, string $direction): void
    {
        $this->assertAdmin($admin);

        DbTransaction::run(function () use ($mediaId, $direction): void {
            $ordered = DisplayMedia::query()
                ->orderBy('display_order')
                ->orderBy('id')
                ->get()
                ->values();

            $index = $ordered->search(fn (DisplayMedia $m) => $m->id === $mediaId);
            if ($index === false) {
                return;
            }

            $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;
            if ($swapIndex < 0 || $swapIndex >= $ordered->count()) {
                return;
            }

            $items = $ordered->all();
            $tmp = $items[$index];
            $items[$index] = $items[$swapIndex];
            $items[$swapIndex] = $tmp;

            foreach ($items as $pos => $item) {
                $item->update(['display_order' => $pos + 1]);
            }
        });

        $this->invalidateCache();
    }

    public function deleteMedia(User $admin, int $mediaId): void
    {
        $this->assertAdmin($admin);

        $filePath = DbTransaction::run(function () use ($mediaId): ?string {
            $item = DbTransaction::lockForUpdate(
                DisplayMedia::query()->whereKey($mediaId)
            )->firstOrFail();

            $path = $item->file_path;
            $item->delete();

            return $path;
        });

        if ($filePath) {
            $this->deleteUnreferencedFile($filePath);
        }

        $this->invalidateCache();
    }

    public function invalidateCache(): void
    {
        $this->inMemorySettings = null;
        Cache::forget(self::SETTINGS_CACHE_KEY);
    }

    private function assertAdmin(User $admin): void
    {
        if (! $admin->is_active || $admin->role !== UserRole::ADMIN) {
            throw ValidationException::withMessages([
                'display' => 'Only active administrators may manage display & advertisement settings.',
            ]);
        }
    }

    private function validateAndStoreUpload(UploadedFile $file, string $mediaType): string
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'mediaFile' => 'File upload failed. Please try again.',
            ]);
        }

        $ext = Str::lower((string) $file->getClientOriginalExtension());
        $mime = Str::lower((string) ($file->getMimeType() ?: $file->getClientMimeType()));
        $sizeKb = (int) ceil(($file->getSize() ?: 0) / 1024);

        if ($mediaType === 'image') {
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
            $maxKb = max(512, (int) config('tqms.display_media_max_image_kb', 10240));

            if (! in_array($ext, $allowedExts, true) || ! in_array($mime, $allowedMimes, true)) {
                throw ValidationException::withMessages([
                    'mediaFile' => 'Images must be JPG, JPEG, PNG, or WebP.',
                ]);
            }

            if ($sizeKb > $maxKb) {
                throw ValidationException::withMessages([
                    'mediaFile' => 'Image file exceeds the maximum allowed size of '.round($maxKb / 1024, 1).' MB.',
                ]);
            }
        } else {
            $allowedExts = ['mp4', 'webm'];
            $allowedMimes = ['video/mp4', 'video/webm'];
            $maxKb = max(1024, (int) config('tqms.display_media_max_video_kb', 102400));

            if (! in_array($ext, $allowedExts, true) || ! in_array($mime, $allowedMimes, true)) {
                throw ValidationException::withMessages([
                    'mediaFile' => 'Videos must be MP4 or WebM.',
                ]);
            }

            if ($sizeKb > $maxKb) {
                throw ValidationException::withMessages([
                    'mediaFile' => 'Video file exceeds the maximum allowed size of '.round($maxKb / 1024, 1).' MB.',
                ]);
            }
        }

        $filename = Str::uuid().'.'.$ext;
        $storedPath = $file->storeAs(self::MEDIA_DIRECTORY, $filename, self::MEDIA_DISK);

        if (! $storedPath || ! Storage::disk(self::MEDIA_DISK)->exists($storedPath)) {
            throw ValidationException::withMessages([
                'mediaFile' => 'Unable to store uploaded media file.',
            ]);
        }

        return $storedPath;
    }

    private function deleteUnreferencedFile(string $filePath): void
    {
        $stillReferenced = DisplayMedia::query()->where('file_path', $filePath)->exists();
        if (! $stillReferenced && Storage::disk(self::MEDIA_DISK)->exists($filePath)) {
            Storage::disk(self::MEDIA_DISK)->delete($filePath);
        }
    }
}
