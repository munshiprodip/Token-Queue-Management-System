<?php

namespace App\Enums;

enum UserRole: string
{
    case ADMIN = 'ADMIN';
    case COUNTER_OPERATOR = 'COUNTER_OPERATOR';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Administrator',
            self::COUNTER_OPERATOR => 'Counter Operator',
        };
    }

    public function homeRoute(): string
    {
        return match ($this) {
            self::ADMIN => 'admin.dashboard',
            self::COUNTER_OPERATOR => 'counter.queue',
        };
    }
}
