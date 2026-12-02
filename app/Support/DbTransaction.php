<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Throwable;

class DbTransaction
{
    /**
     * Execute a callback inside a database transaction with bounded deadlock/busy retries.
     *
     * On SQLite (outside an existing test transaction), uses BEGIN IMMEDIATE so concurrent
     * writers serialize cleanly without read-to-write upgrade deadlocks.
     */
    public static function run(callable $callback, int $attempts = 5): mixed
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();

        if ($driver !== 'sqlite' || $connection->transactionLevel() > 0) {
            return $connection->transaction($callback, $attempts);
        }

        $pdo = $connection->getPdo();
        $lastException = null;

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                $pdo->exec('BEGIN IMMEDIATE');
                $result = $callback($connection);
                $pdo->exec('COMMIT');

                return $result;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->exec('ROLLBACK');
                }
                $lastException = $e;

                if (! self::isRetryableSqliteException($e) || $attempt === $attempts) {
                    throw $e;
                }

                usleep(random_int(15_000, 60_000) * $attempt);
            }
        }

        throw $lastException;
    }

    /**
     * Apply FOR UPDATE locking on engines that support row-level locking.
     */
    public static function lockForUpdate(Builder|QueryBuilder $query): Builder|QueryBuilder
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            return $query;
        }

        return $query->lockForUpdate();
    }

    private static function isRetryableSqliteException(Throwable $e): bool
    {
        $message = strtolower($e->getMessage());

        return str_contains($message, 'database is locked')
            || str_contains($message, 'database table is locked')
            || str_contains($message, 'sqlite_busy')
            || str_contains($message, 'deadlock');
    }
}
