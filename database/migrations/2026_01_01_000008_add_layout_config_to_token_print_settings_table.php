<?php

use App\Support\TokenPrintLayout;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('token_print_settings', function (Blueprint $table) {
            $table->unsignedInteger('layout_version')->default(1)->after('id');
            $table->json('layout_config')->nullable()->after('bangla_instruction');
        });

        $existing = DB::table('token_print_settings')->orderBy('id')->first();
        if ($existing) {
            $defaults = TokenPrintLayout::defaults();

            $legacyMap = [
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

            foreach ($legacyMap as $elementKey => $col) {
                if (isset($defaults['elements'][$elementKey])) {
                    $defaults['elements'][$elementKey]['enabled'] = (bool) $existing->{$col};
                }
            }

            $showSeparators = (bool) $existing->show_separator_lines;
            foreach (['sep_1', 'sep_2', 'sep_3'] as $sepKey) {
                if (isset($defaults['elements'][$sepKey])) {
                    $defaults['elements'][$sepKey]['enabled'] = $showSeparators;
                }
            }

            DB::table('token_print_settings')
                ->where('id', $existing->id)
                ->update([
                    'layout_version' => TokenPrintLayout::CURRENT_VERSION,
                    'layout_config' => json_encode($defaults, JSON_UNESCAPED_UNICODE),
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('token_print_settings', function (Blueprint $table) {
            $table->dropColumn(['layout_version', 'layout_config']);
        });
    }
};
