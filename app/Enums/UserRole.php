<?php

namespace App\Enums;

enum UserRole: string
{
    case ADMIN = 'ADMIN';
    case ISSUER = 'ISSUER';
    case COUNTER_OPERATOR = 'COUNTER_OPERATOR';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Administrator',
            self::ISSUER => 'Token Issuer',
            self::COUNTER_OPERATOR => 'Counter Operator',
        };
    }

    public function homeRoute(): string
    {
        return match ($this) {
            self::ADMIN => 'admin.dashboard',
            self::ISSUER => 'issuer.tokens',
            self::COUNTER_OPERATOR => 'counter.queue',
        };
    }
}
