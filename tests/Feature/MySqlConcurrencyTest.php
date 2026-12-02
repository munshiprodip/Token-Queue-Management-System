<?php

namespace Tests\Feature;

use App\Enums\TokenStatus;
use App\Enums\UserRole;
use App\Models\Counter;
use App\Models\Issuer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Token;
use App\Models\User;
use App\Support\TqmsTime;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Opt-in MySQL/InnoDB concurrency and constraint verification suite.
 *
 * Enable by setting MYSQL_TEST_DATABASE (and optionally MYSQL_TEST_HOST,
 * MYSQL_TEST_PORT, MYSQL_TEST_USERNAME, MYSQL_TEST_PASSWORD) in the environment.
 */
class MySqlConcurrencyTest extends TestCase
{
    private bool $mysqlEnabled = false;

    protected function setUp(): void
    {
        parent::setUp();

        $database = env('MYSQL_TEST_DATABASE');
        if (! $database) {
            $this->markTestSkipped('MYSQL_TEST_DATABASE is not configured; skipping real MySQL concurrency gate.');
        }

        $this->mysqlEnabled = true;

        Config::set('database.default', 'mysql');
        Config::set('database.connections.mysql.host', env('MYSQL_TEST_HOST', '127.0.0.1'));
        Config::set('database.connections.mysql.port', env('MYSQL_TEST_PORT', '3306'));
        Config::set('database.connections.mysql.database', $database);
        Config::set('database.connections.mysql.username', env('MYSQL_TEST_USERNAME', 'root'));
        Config::set('database.connections.mysql.password', env('MYSQL_TEST_PASSWORD', ''));

        DB::purge('mysql');
        DB::reconnect('mysql');

        $this->artisan('migrate:fresh', ['--database' => 'mysql', '--no-interaction' => true]);
    }

    protected function tearDown(): void
    {
        if ($this->mysqlEnabled) {
            Schema::connection('mysql')->dropAllTables();
        }

        parent::tearDown();
    }

    public function test_mysql_generated_column_prevents_two_called_tokens_on_same_counter(): void
    {
        $cat = ServiceCategory::create(['name' => 'OPD', 'display_order' => 1, 'is_active' => true]);
        $reg = Service::create(['category_id' => $cat->id, 'name' => 'Registration', 'token_prefix' => 'REG', 'display_order' => 1, 'is_active' => true]);
        $issuer = Issuer::create(['name' => 'OPD Issuer', 'is_active' => true]);
        $c01 = Counter::create(['code' => 'C01', 'name' => 'Counter 1', 'is_active' => true]);
        $user = User::create(['name' => 'Op 1', 'username' => 'op1', 'password' => 'Secret123!', 'role' => UserRole::COUNTER_OPERATOR, 'counter_id' => $c01->id, 'is_active' => true]);

        $now = TqmsTime::nowUtc();
        $today = TqmsTime::todayDate($now);

        Token::create([
            'token_date' => $today,
            'token_no' => 'REG-001',
            'serial_no' => 1,
            'service_id' => $reg->id,
            'issuer_id' => $issuer->id,
            'counter_id' => $c01->id,
            'status' => TokenStatus::CALLED,
            'issued_by' => $user->id,
            'issued_at' => $now,
            'queued_at' => $now,
            'last_updated_by' => $user->id,
            'last_updated_at' => $now,
            'issue_request_key' => (string) Str::uuid(),
        ]);

        $this->expectException(QueryException::class);

        Token::create([
            'token_date' => $today,
            'token_no' => 'REG-002',
            'serial_no' => 2,
            'service_id' => $reg->id,
            'issuer_id' => $issuer->id,
            'counter_id' => $c01->id,
            'status' => TokenStatus::CALLED,
            'issued_by' => $user->id,
            'issued_at' => $now,
            'queued_at' => $now,
            'last_updated_by' => $user->id,
            'last_updated_at' => $now,
            'issue_request_key' => (string) Str::uuid(),
        ]);
    }
}
