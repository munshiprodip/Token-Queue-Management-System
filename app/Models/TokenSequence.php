<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TokenSequence extends Model
{
    protected $table = 'tq_token_sequences';

    protected $fillable = [
        'service_id',
        'token_date',
        'last_serial',
    ];

    protected function casts(): array
    {
        return [
            'last_serial' => 'integer',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }
}
