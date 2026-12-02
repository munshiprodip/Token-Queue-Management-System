<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisplayMedia extends Model
{
    protected $table = 'display_media';

    protected $fillable = [
        'title',
        'media_type',
        'file_path',
        'duration_seconds',
        'display_order',
        'counter_scope',
        'start_date',
        'end_date',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'duration_seconds' => 'integer',
            'display_order' => 'integer',
            'counter_scope' => 'array',
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
