<?php

namespace App\Models;

use App\Enums\TokenEventType;
use App\Enums\TokenStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TokenEvent extends Model
{
    protected $table = 'tq_token_events';

    public $timestamps = false;

    protected $fillable = [
        'token_id',
        'event_type',
        'old_status',
        'new_status',
        'counter_id',
        'action_by',
        'action_at',
        'reason',
        'request_key',
    ];

    protected function casts(): array
    {
        return [
            'event_type' => TokenEventType::class,
            'old_status' => TokenStatus::class,
            'new_status' => TokenStatus::class,
            'action_at' => 'datetime',
        ];
    }

    public function token(): BelongsTo
    {
        return $this->belongsTo(Token::class, 'token_id');
    }

    public function counter(): BelongsTo
    {
        return $this->belongsTo(Counter::class, 'counter_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'action_by');
    }
}
