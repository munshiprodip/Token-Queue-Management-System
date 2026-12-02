<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationSetting extends Model
{
    protected $table = 'organization_settings';

    protected $fillable = [
        'organization_name',
        'logo_path',
        'subtitle',
        'address',
        'website',
        'phone',
        'voice_enabled',
        'voice_name',
        'voice_rate',
        'voice_pitch',
        'voice_volume',
        'voice_repeat_count',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'voice_enabled' => 'boolean',
            'voice_rate' => 'float',
            'voice_pitch' => 'float',
            'voice_volume' => 'integer',
            'voice_repeat_count' => 'integer',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
