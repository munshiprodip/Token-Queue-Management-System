<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Counter extends Model
{
    protected $table = 'tq_counters';

    protected $fillable = [
        'code',
        'name',
        'location',
        'is_active',
        'is_open',
        'operator_user_id',
        'opened_at',
        'last_action_by',
        'last_action_at',
        'last_action_reason',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_open' => 'boolean',
            'opened_at' => 'datetime',
            'last_action_at' => 'datetime',
        ];
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'tq_counter_services', 'counter_id', 'service_id')
            ->withTimestamps();
    }

    public function assignedUsers(): HasMany
    {
        return $this->hasMany(User::class, 'counter_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_user_id');
    }

    public function lastActionBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_action_by');
    }

    public function tokens(): HasMany
    {
        return $this->hasMany(Token::class, 'counter_id');
    }
}
