<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Issuer extends Model
{
    protected $table = 'tq_issuers';

    protected static function booted(): void
    {
        static::creating(function (Issuer $issuer): void {
            if (empty($issuer->slug)) {
                $issuer->slug = Str::slug($issuer->name) ?: 'issuer-'.Str::random(6);
            }
        });
    }

    protected $fillable = [
        'name',
        'slug',
        'location',
        'is_active',
        'token_cutoff_time',
        'work_start_time',
        'work_end_time',
        'is_24_hours',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_24_hours' => 'boolean',
        ];
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'tq_issuer_services', 'issuer_id', 'service_id')
            ->withTimestamps();
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'issuer_id');
    }

    public function tokens(): HasMany
    {
        return $this->hasMany(Token::class, 'issuer_id');
    }
}
