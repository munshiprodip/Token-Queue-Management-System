<?php

namespace App\Models;

use App\Casts\SafeUserRoleCast;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name',
        'username',
        'password',
        'role',
        'issuer_id',
        'counter_id',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'role' => SafeUserRoleCast::class,
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function counter(): BelongsTo
    {
        return $this->belongsTo(Counter::class, 'counter_id');
    }

    public function openCounter(): HasOne
    {
        return $this->hasOne(Counter::class, 'operator_user_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::ADMIN;
    }

    public function isCounterOperator(): bool
    {
        return $this->role === UserRole::COUNTER_OPERATOR;
    }

    public function roleLabel(): string
    {
        if ($this->role instanceof UserRole) {
            return $this->role->label();
        }

        return $this->getRawOriginal('role') === 'ISSUER'
            ? 'Token Issuer (Obsolete)'
            : 'Unsupported Role';
    }
}
