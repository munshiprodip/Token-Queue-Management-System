<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\OrganizationSetting;
use App\Models\User;
use App\Support\DbTransaction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrganizationSettingsService
{
    public const CACHE_KEY = 'tqms.organization_settings';

    private const LOGO_DIRECTORY = 'organization-logos';

    /** @var array<string, mixed>|null */
    private ?array $inMemory = null;

    /**
     * @return array{
     *   organization_name: string,
     *   subtitle: ?string,
     *   address: ?string,
     *   website: ?string,
     *   phone: ?string,
     *   logo_path: ?string,
     *   logo_url: ?string,
     *   initials: string,
     *   version: int
     * }
     */
    public function current(): array
    {
        if ($this->inMemory !== null) {
            return $this->inMemory;
        }

        $data = Cache::rememberForever(self::CACHE_KEY, function (): array {
            if (! Schema::hasTable('organization_settings')) {
                return $this->fallbackSettings();
            }

            $record = OrganizationSetting::query()->orderBy('id')->first();
            if (! $record) {
                return $this->fallbackSettings();
            }

            return $this->formatRecord($record);
        });

        $this->inMemory = $data;

        return $data;
    }

    /**
     * @return array{name: string, subtitle: ?string, logo_url: ?string, initials: string}
     */
    public function publicBranding(): array
    {
        $current = $this->current();

        return [
            'name' => $current['organization_name'],
            'subtitle' => $current['subtitle'],
            'logo_url' => $current['logo_url'],
            'initials' => $current['initials'],
        ];
    }

    /**
     * @param  array{organization_name: string, subtitle?: ?string, address?: ?string, website?: ?string, phone?: ?string}  $data
     * @return array<string, mixed>
     */
    public function update(User $admin, array $data, ?UploadedFile $logoFile = null): array
    {
        $this->assertAdmin($admin);

        $orgName = trim((string) $data['organization_name']);
        if ($orgName === '') {
            throw ValidationException::withMessages([
                'organization_name' => 'Organization name is required.',
            ]);
        }

        $newLogoPath = null;
        if ($logoFile !== null) {
            $imageInfo = @getimagesize($logoFile->getRealPath());
            if ($imageInfo === false) {
                throw ValidationException::withMessages([
                    'logo' => 'The uploaded file is not a valid image.',
                ]);
            }

            $extension = strtolower($logoFile->getClientOriginalExtension() ?: $logoFile->guessExtension() ?: 'png');
            if (! in_array($extension, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                throw ValidationException::withMessages([
                    'logo' => 'Logo must be a PNG, JPG, JPEG, or WebP image.',
                ]);
            }

            $filename = Str::uuid()->toString().'.'.$extension;
            $stored = Storage::disk('public')->putFileAs(self::LOGO_DIRECTORY, $logoFile, $filename);
            if ($stored === false) {
                throw ValidationException::withMessages([
                    'logo' => 'Failed to store the uploaded logo.',
                ]);
            }
            $newLogoPath = self::LOGO_DIRECTORY.'/'.$filename;
        }

        $oldLogoPath = null;

        DbTransaction::run(function () use ($admin, $orgName, $data, $newLogoPath, &$oldLogoPath): void {
            $record = DbTransaction::lockForUpdate(
                OrganizationSetting::query()->orderBy('id')
            )->first();

            $payload = [
                'organization_name' => $orgName,
                'subtitle' => $this->nullableTrim($data['subtitle'] ?? null),
                'address' => $this->nullableTrim($data['address'] ?? null),
                'website' => $this->nullableTrim($data['website'] ?? null),
                'phone' => $this->nullableTrim($data['phone'] ?? null),
                'updated_by' => $admin->id,
            ];

            if ($newLogoPath !== null) {
                $oldLogoPath = $record?->logo_path;
                $payload['logo_path'] = $newLogoPath;
            }

            if ($record) {
                $record->update($payload);
            } else {
                OrganizationSetting::create($payload);
            }
        });

        if ($oldLogoPath !== null && $oldLogoPath !== $newLogoPath) {
            $this->deleteManagedLogoIfUnused($oldLogoPath);
        }

        $this->invalidateCache();

        return $this->current();
    }

    /**
     * @return array<string, mixed>
     */
    public function removeLogo(User $admin): array
    {
        $this->assertAdmin($admin);

        $oldLogoPath = null;

        DbTransaction::run(function () use ($admin, &$oldLogoPath): void {
            $record = DbTransaction::lockForUpdate(
                OrganizationSetting::query()->orderBy('id')
            )->first();

            if (! $record || ! $record->logo_path) {
                return;
            }

            $oldLogoPath = $record->logo_path;
            $record->update([
                'logo_path' => null,
                'updated_by' => $admin->id,
            ]);
        });

        if ($oldLogoPath !== null) {
            $this->deleteManagedLogoIfUnused($oldLogoPath);
        }

        $this->invalidateCache();

        return $this->current();
    }

    public function invalidateCache(): void
    {
        $this->inMemory = null;
        Cache::forget(self::CACHE_KEY);
    }

    private function assertAdmin(User $admin): void
    {
        if (! $admin->is_active || $admin->role !== UserRole::ADMIN) {
            throw ValidationException::withMessages([
                'organization_name' => 'Only active administrators may update organization settings.',
            ]);
        }
    }

    private function deleteManagedLogoIfUnused(string $logoPath): void
    {
        // Never delete bundled or shared assets outside the managed upload directory.
        if (! str_starts_with($logoPath, self::LOGO_DIRECTORY.'/')) {
            return;
        }

        $stillReferenced = OrganizationSetting::query()
            ->where('logo_path', $logoPath)
            ->exists();

        if (! $stillReferenced && Storage::disk('public')->exists($logoPath)) {
            Storage::disk('public')->delete($logoPath);
        }
    }

    private function nullableTrim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatRecord(OrganizationSetting $record): array
    {
        $name = trim($record->organization_name) !== ''
            ? trim($record->organization_name)
            : (string) config('tqms.hospital_name', 'Khwaja Yunus Ali Medical College & Hospital');

        $version = $record->updated_at ? $record->updated_at->timestamp : 1;
        $logoPath = $record->logo_path;
        $logoUrl = null;

        if ($logoPath && Storage::disk('public')->exists($logoPath)) {
            $logoUrl = route('organization.logo', ['v' => $version]);
        } else {
            $logoPath = null;
        }

        return [
            'organization_name' => $name,
            'subtitle' => $this->nullableTrim($record->subtitle),
            'address' => $this->nullableTrim($record->address),
            'website' => $this->nullableTrim($record->website),
            'phone' => $this->nullableTrim($record->phone),
            'logo_path' => $logoPath,
            'logo_url' => $logoUrl,
            'initials' => $this->deriveInitials($name),
            'version' => $version,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function fallbackSettings(): array
    {
        $name = (string) config('tqms.hospital_name', 'Khwaja Yunus Ali Medical College & Hospital');

        return [
            'organization_name' => $name,
            'subtitle' => null,
            'address' => null,
            'website' => null,
            'phone' => null,
            'logo_path' => null,
            'logo_url' => null,
            'initials' => $this->deriveInitials($name),
            'version' => 1,
        ];
    }

    private function deriveInitials(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];
        $letters = '';
        foreach ($words as $word) {
            $clean = preg_replace('/[^A-Za-z0-9]/', '', $word);
            if ($clean !== '') {
                $letters .= strtoupper($clean[0]);
            }
            if (strlen($letters) >= 2) {
                break;
            }
        }

        return $letters !== '' ? $letters : 'TQ';
    }
}
