<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\OrganizationSetting;
use App\Models\Token;
use App\Models\TokenPrintSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductionSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_db_seed_is_idempotent_and_preserves_existing_settings(): void
    {
        // Migration already inserts initial rows; verify db:seed --force runs cleanly without UserFactory
        $this->artisan('db:seed', ['--force' => true])->assertExitCode(0);

        $this->assertSame(1, OrganizationSetting::count());
        $this->assertSame(1, TokenPrintSetting::count());
        $this->assertSame(0, User::count());
        $this->assertSame(0, Token::count());

        // Modify settings, re-run db:seed --force -> must preserve existing data
        OrganizationSetting::first()->update(['organization_name' => 'Custom Hospital']);
        TokenPrintSetting::first()->update(['show_org_phone' => false]);

        $this->artisan('db:seed', ['--force' => true])->assertExitCode(0);

        $this->assertSame('Custom Hospital', OrganizationSetting::first()->organization_name);
        $this->assertFalse(TokenPrintSetting::first()->show_org_phone);

        // If settings tables were empty, db:seed --force initializes them
        OrganizationSetting::query()->delete();
        TokenPrintSetting::query()->delete();

        $this->artisan('db:seed', ['--force' => true])->assertExitCode(0);

        $this->assertSame(1, OrganizationSetting::count());
        $this->assertSame(1, TokenPrintSetting::count());
    }

    public function test_create_admin_command_hashes_password_and_never_overwrites_existing_admin(): void
    {
        $this->artisan('tqms:create-admin', [
            '--username' => 'sysadmin',
            '--name' => 'Hospital SysAdmin',
            '--password' => 'StrongPass123!',
        ])->assertExitCode(0);

        $admin = User::where('username', 'sysadmin')->firstOrFail();
        $this->assertSame(UserRole::ADMIN, $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(Hash::check('StrongPass123!', $admin->password));

        // Attempting to create the same username again fails cleanly and preserves original password
        $this->artisan('tqms:create-admin', [
            '--username' => 'sysadmin',
            '--name' => 'Attacker',
            '--password' => 'NewPassword999!',
        ])->assertExitCode(1);

        $admin->refresh();
        $this->assertTrue(Hash::check('StrongPass123!', $admin->password));
        $this->assertSame('Hospital SysAdmin', $admin->name);
    }
}
