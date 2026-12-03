<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceTokenReset extends Model
{
    protected $table = 'tq_service_token_resets';

    protected $fillable = [
        'service_id',
        'token_date',
        'reset_type',
        'previous_sequence',
        'new_sequence',
        'affected_tokens_count',
        'reason',
        'reset_by',
        'request_key',
        'reset_at',
    ];

    protected function casts(): array
    {
        return [
            'previous_sequence' => 'integer',
            'new_sequence' => 'integer',
            'affected_tokens_count' => 'integer',
            'reset_at' => 'datetime',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function resetBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reset_by');
    }
}
