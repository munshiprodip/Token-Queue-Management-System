<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    protected $table = 'tq_services';

    protected $fillable = [
        'category_id',
        'name',
        'token_prefix',
        'icon',
        'display_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function issuers(): BelongsToMany
    {
        return $this->belongsToMany(Issuer::class, 'tq_issuer_services', 'service_id', 'issuer_id')
            ->withTimestamps();
    }

    public function counters(): BelongsToMany
    {
        return $this->belongsToMany(Counter::class, 'tq_counter_services', 'service_id', 'counter_id')
            ->withTimestamps();
    }

    public function sequences(): HasMany
    {
        return $this->hasMany(TokenSequence::class, 'service_id');
    }

    public function tokens(): HasMany
    {
        return $this->hasMany(Token::class, 'service_id');
    }
}
