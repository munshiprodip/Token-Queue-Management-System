<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\OrganizationSetting;
use App\Models\TokenPrintSetting;
use App\Models\User;
use App\Services\OrganizationSettingsService;
use App\Services\TokenPrintSettingsService;
use App\Services\VoiceSettingsService;
use App\Support\TokenPrintLayout;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Production-safe, idempotent database initialization.
     *
     * Initializes required single-row application settings if missing and
     * optionally provisions an initial ADMIN account when TQMS_ADMIN_USERNAME
     * and TQMS_ADMIN_PASSWORD are supplied in the environment.
     */
    public function run(): void
    {
        if (! OrganizationSetting::query()->exists()) {
            OrganizationSetting::create([
                'organization_name' => (string) config('tqms.hospital_name', 'Khwaja Yunus Ali Medical College & Hospital'),
                'voice_enabled' => true,
                'voice_rate' => 0.90,
                'voice_pitch' => 1.00,
                'voice_volume' => 100,
                'voice_repeat_count' => 1,
            ]);
            app(OrganizationSettingsService::class)->invalidateCache();
            app(VoiceSettingsService::class)->invalidateCache();
        }

        if (! TokenPrintSetting::query()->exists()) {
            TokenPrintSetting::create([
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
                'english_instruction' => TokenPrintSettingsService::DEFAULT_ENGLISH_INSTRUCTION,
                'bangla_instruction' => TokenPrintSettingsService::DEFAULT_BANGLA_INSTRUCTION,
                'layout_config' => TokenPrintLayout::defaults(),
            ]);
            app(TokenPrintSettingsService::class)->invalidateCache();
        }

        $adminUsername = env('TQMS_ADMIN_USERNAME');
        $adminPassword = env('TQMS_ADMIN_PASSWORD');
        $adminName = env('TQMS_ADMIN_NAME', 'System Administrator');

        if (is_string($adminUsername) && trim($adminUsername) !== '' && is_string($adminPassword) && strlen($adminPassword) >= 8) {
            $normalizedUsername = Str::lower(trim($adminUsername));

            if (! User::query()->where('username', $normalizedUsername)->exists()) {
                User::create([
                    'name' => trim((string) $adminName) ?: 'System Administrator',
                    'username' => $normalizedUsername,
                    'password' => $adminPassword,
                    'role' => UserRole::ADMIN,
                    'issuer_id' => null,
                    'counter_id' => null,
                    'is_active' => true,
                ]);
            }
        }
    }
}
