<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TokenPrintSetting extends Model
{
    protected $table = 'token_print_settings';

    protected $fillable = [
        'layout_version',
        'show_org_logo',
        'show_org_name',
        'show_org_subtitle',
        'show_org_address',
        'show_org_phone',
        'show_org_website',
        'show_service_name',
        'show_token_number_label',
        'show_service_date',
        'show_issued_date',
        'show_issued_time',
        'show_issuer_name',
        'show_english_instruction',
        'show_bangla_instruction',
        'show_separator_lines',
        'english_instruction',
        'bangla_instruction',
        'layout_config',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'layout_version' => 'integer',
            'layout_config' => 'array',
            'show_org_logo' => 'boolean',
            'show_org_name' => 'boolean',
            'show_org_subtitle' => 'boolean',
            'show_org_address' => 'boolean',
            'show_org_phone' => 'boolean',
            'show_org_website' => 'boolean',
            'show_service_name' => 'boolean',
            'show_token_number_label' => 'boolean',
            'show_service_date' => 'boolean',
            'show_issued_date' => 'boolean',
            'show_issued_time' => 'boolean',
            'show_issuer_name' => 'boolean',
            'show_english_instruction' => 'boolean',
            'show_bangla_instruction' => 'boolean',
            'show_separator_lines' => 'boolean',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
