<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\TokenPrintSetting;
use App\Models\User;
use App\Support\DbTransaction;
use App\Support\TokenPrintLayout;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class TokenPrintSettingsService
{
    public const CACHE_KEY = 'tqms.token_print_settings';

    public const DEFAULT_ENGLISH_INSTRUCTION = 'Please wait for your token number to be announced on the display.';

    public const DEFAULT_BANGLA_INSTRUCTION = 'অনুগ্রহ করে ডিসপ্লেতে আপনার টোকেন নম্বর দেখার জন্য অপেক্ষা করুন।';

    /** @var array<string, mixed>|null */
    private ?array $inMemory = null;

    /**
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        $layout = TokenPrintLayout::defaults();

        return [
            'layout_version' => TokenPrintLayout::CURRENT_VERSION,
            'show_org_logo' => true,
            'show_org_name' => true,
            'show_org_subtitle' => true,
            'show_org_address' => true,
            'show_org_phone' => true,
            'show_org_website' => true,
            'show_service_name' => true,
            'show_token_number_label' => true,
            'show_service_date' => true,
            'show_issued_date' => true,
            'show_issued_time' => true,
            'show_issuer_name' => true,
            'show_english_instruction' => true,
            'show_bangla_instruction' => true,
            'show_separator_lines' => true,
            'english_instruction' => self::DEFAULT_ENGLISH_INSTRUCTION,
            'bangla_instruction' => self::DEFAULT_BANGLA_INSTRUCTION,
            'layout' => $layout,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function current(): array
    {
        if ($this->inMemory !== null) {
            return $this->inMemory;
        }

        $data = Cache::rememberForever(self::CACHE_KEY, function (): array {
            if (! Schema::hasTable('token_print_settings')) {
                return $this->defaults();
            }

            $record = TokenPrintSetting::query()->orderBy('id')->first();
            if (! $record) {
                return $this->defaults();
            }

            $savedLayout = is_array($record->layout_config ?? null) ? $record->layout_config : null;
            $layout = TokenPrintLayout::mergeWithDefaults($savedLayout);

            // If legacy row had no layout_config yet, hydrate element toggles from boolean columns
            if ($savedLayout === null) {
                $layout = $this->hydrateLayoutFromLegacyColumns($layout, $record);
            }

            return [
                'layout_version' => (int) ($record->layout_version ?? TokenPrintLayout::CURRENT_VERSION),
                'show_org_logo' => (bool) ($layout['elements']['org_logo']['enabled'] ?? $record->show_org_logo),
                'show_org_name' => (bool) ($layout['elements']['org_name']['enabled'] ?? $record->show_org_name),
                'show_org_subtitle' => (bool) ($layout['elements']['org_subtitle']['enabled'] ?? $record->show_org_subtitle),
                'show_org_address' => (bool) ($layout['elements']['org_address']['enabled'] ?? $record->show_org_address),
                'show_org_phone' => (bool) ($layout['elements']['org_phone']['enabled'] ?? $record->show_org_phone),
                'show_org_website' => (bool) ($layout['elements']['org_website']['enabled'] ?? $record->show_org_website),
                'show_service_name' => (bool) ($layout['elements']['service_name']['enabled'] ?? $record->show_service_name),
                'show_token_number_label' => (bool) ($layout['elements']['token_number_label']['enabled'] ?? $record->show_token_number_label),
                'show_service_date' => (bool) ($layout['elements']['service_date']['enabled'] ?? $record->show_service_date),
                'show_issued_date' => (bool) ($layout['elements']['issued_date']['enabled'] ?? $record->show_issued_date),
                'show_issued_time' => (bool) ($layout['elements']['issued_time']['enabled'] ?? $record->show_issued_time),
                'show_issuer_name' => (bool) ($layout['elements']['issuer_name']['enabled'] ?? $record->show_issuer_name),
                'show_english_instruction' => (bool) ($layout['elements']['english_instruction']['enabled'] ?? $record->show_english_instruction),
                'show_bangla_instruction' => (bool) ($layout['elements']['bangla_instruction']['enabled'] ?? $record->show_bangla_instruction),
                'show_separator_lines' => (bool) (
                    ($layout['elements']['sep_1']['enabled'] ?? false)
                    || ($layout['elements']['sep_2']['enabled'] ?? false)
                    || ($layout['elements']['sep_3']['enabled'] ?? false)
                ),
                'english_instruction' => $this->nullableTrim($record->english_instruction),
                'bangla_instruction' => $this->nullableTrim($record->bangla_instruction),
                'layout' => $layout,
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
        $this->assertAdmin($admin);

        if (isset($data['layout']) && is_array($data['layout'])) {
            $layout = TokenPrintLayout::validateAndNormalize($data['layout']);
        } else {
            $layout = TokenPrintLayout::defaults();
            $map = [
                'org_logo' => 'show_org_logo',
                'org_name' => 'show_org_name',
                'org_subtitle' => 'show_org_subtitle',
                'org_address' => 'show_org_address',
                'org_phone' => 'show_org_phone',
                'org_website' => 'show_org_website',
                'service_name' => 'show_service_name',
                'token_number_label' => 'show_token_number_label',
                'service_date' => 'show_service_date',
                'issued_date' => 'show_issued_date',
                'issued_time' => 'show_issued_time',
                'issuer_name' => 'show_issuer_name',
                'english_instruction' => 'show_english_instruction',
                'bangla_instruction' => 'show_bangla_instruction',
            ];
            foreach ($map as $elKey => $flag) {
                $layout['elements'][$elKey]['enabled'] = (bool) ($data[$flag] ?? true);
            }
            $sepEnabled = (bool) ($data['show_separator_lines'] ?? true);
            foreach (['sep_1', 'sep_2', 'sep_3'] as $sepKey) {
                $layout['elements'][$sepKey]['enabled'] = $sepEnabled;
            }
            $layout = TokenPrintLayout::validateAndNormalize($layout);
        }

        $els = $layout['elements'];

        $payload = [
            'layout_version' => TokenPrintLayout::CURRENT_VERSION,
            'show_org_logo' => (bool) $els['org_logo']['enabled'],
            'show_org_name' => (bool) $els['org_name']['enabled'],
            'show_org_subtitle' => (bool) $els['org_subtitle']['enabled'],
            'show_org_address' => (bool) $els['org_address']['enabled'],
            'show_org_phone' => (bool) $els['org_phone']['enabled'],
            'show_org_website' => (bool) $els['org_website']['enabled'],
            'show_service_name' => (bool) $els['service_name']['enabled'],
            'show_token_number_label' => (bool) $els['token_number_label']['enabled'],
            'show_service_date' => (bool) $els['service_date']['enabled'],
            'show_issued_date' => (bool) $els['issued_date']['enabled'],
            'show_issued_time' => (bool) $els['issued_time']['enabled'],
            'show_issuer_name' => (bool) $els['issuer_name']['enabled'],
            'show_english_instruction' => (bool) $els['english_instruction']['enabled'],
            'show_bangla_instruction' => (bool) $els['bangla_instruction']['enabled'],
            'show_separator_lines' => (bool) ($els['sep_1']['enabled'] || $els['sep_2']['enabled'] || $els['sep_3']['enabled']),
            'english_instruction' => $this->nullableTrim($data['english_instruction'] ?? null),
            'bangla_instruction' => $this->nullableTrim($data['bangla_instruction'] ?? null),
            'layout_config' => $layout,
            'updated_by' => $admin->id,
        ];

        DbTransaction::run(function () use ($payload): void {
            $record = DbTransaction::lockForUpdate(
                TokenPrintSetting::query()->orderBy('id')
            )->first();

            if ($record) {
                $record->update($payload);
            } else {
                TokenPrintSetting::create($payload);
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

    /**
     * @param  array<string, mixed>  $layout
     * @return array<string, mixed>
     */
    private function hydrateLayoutFromLegacyColumns(array $layout, TokenPrintSetting $record): array
    {
        $map = [
            'org_logo' => 'show_org_logo',
            'org_name' => 'show_org_name',
            'org_subtitle' => 'show_org_subtitle',
            'org_address' => 'show_org_address',
            'org_phone' => 'show_org_phone',
            'org_website' => 'show_org_website',
            'service_name' => 'show_service_name',
            'token_number_label' => 'show_token_number_label',
            'service_date' => 'show_service_date',
            'issued_date' => 'show_issued_date',
            'issued_time' => 'show_issued_time',
            'issuer_name' => 'show_issuer_name',
            'english_instruction' => 'show_english_instruction',
            'bangla_instruction' => 'show_bangla_instruction',
        ];

        foreach ($map as $elKey => $col) {
            $layout['elements'][$elKey]['enabled'] = (bool) $record->{$col};
        }

        $sepEnabled = (bool) $record->show_separator_lines;
        foreach (['sep_1', 'sep_2', 'sep_3'] as $sepKey) {
            $layout['elements'][$sepKey]['enabled'] = $sepEnabled;
        }

        return $layout;
    }

    private function assertAdmin(User $admin): void
    {
        if (! $admin->is_active || $admin->role !== UserRole::ADMIN) {
            throw ValidationException::withMessages([
                'settings' => 'Only active administrators may update token print settings.',
            ]);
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
}
