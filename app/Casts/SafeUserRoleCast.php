<?php

namespace App\Casts;

use App\Enums\UserRole;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

class SafeUserRoleCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?UserRole
    {
        if ($value instanceof UserRole) {
            return $value;
        }

        if ($value === null || $value === '') {
            return null;
        }

        return UserRole::tryFrom((string) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value instanceof UserRole) {
            return $value->value;
        }

        return $value !== null && $value !== '' ? (string) $value : null;
    }
}
