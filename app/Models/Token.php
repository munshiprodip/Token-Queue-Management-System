<?php

namespace App\Models;

use App\Enums\TokenStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Token extends Model
{
    protected $table = 'tq_tokens';

    protected $fillable = [
        'token_date',
        'token_no',
        'serial_no',
        'service_id',
        'issuer_id',
        'counter_id',
        'status',
        'issued_by',
        'issued_at',
        'queued_at',
        'first_called_at',
        'called_at',
        'completed_at',
        'last_updated_by',
        'last_updated_at',
        'issue_request_key',
    ];

    protected function casts(): array
    {
        return [
            'serial_no' => 'integer',
            'status' => TokenStatus::class,
            'issued_at' => 'datetime',
            'queued_at' => 'datetime',
            'first_called_at' => 'datetime',
            'called_at' => 'datetime',
            'completed_at' => 'datetime',
            'last_updated_at' => 'datetime',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(Issuer::class, 'issuer_id');
    }

    public function counter(): BelongsTo
    {
        return $this->belongsTo(Counter::class, 'counter_id');
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function lastUpdatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_updated_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(TokenEvent::class, 'token_id')->orderBy('id');
    }
}
