<?php

namespace Tests\Feature;

use App\Enums\TokenStatus;
use App\Enums\UserRole;
use App\Livewire\Admin\CategoryManager;
use App\Livewire\Admin\CounterManager;
use App\Livewire\Admin\IssuerManager;
use App\Livewire\Admin\ServiceManager;
use App\Livewire\Admin\UserManager;
use App\Models\Counter;
use App\Models\Issuer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Token;
use App\Models\User;
use App\Support\ServiceIcons;
use App\Support\TqmsTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin User',
            'username' => 'admin',
            'password' => 'Secret123!',
            'role' => UserRole::ADMIN,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_create_and_edit_master_records_and_mappings(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CategoryManager::class)
            ->set('name', 'OPD')
            ->set('display_order', 1)
            ->call('save')
            ->assertHasNoErrors();

        $category = ServiceCategory::where('name', 'OPD')->firstOrFail();

        Livewire::test(ServiceManager::class)
            ->set('category_id', $category->id)
            ->set('name', 'Registration')
            ->set('token_prefix', 'reg')
            ->set('display_order', 1)
            ->call('save')
            ->assertHasNoErrors();

        $service = Service::where('token_prefix', 'REG')->firstOrFail();

        Livewire::test(IssuerManager::class)
            ->set('name', 'OPD Issuer')
            ->set('location', 'Ground Floor')
            ->set('is_24_hours', true)
            ->set('service_ids', [(string) $service->id])
            ->call('save')
            ->assertHasNoErrors();

        $issuer = Issuer::where('name', 'OPD Issuer')->firstOrFail();
        $this->assertTrue($issuer->services()->where('tq_services.id', $service->id)->exists());

        Livewire::test(CounterManager::class)
            ->set('code', 'c01')
            ->set('name', 'Counter 1')
            ->set('location', 'Hall')
            ->set('service_ids', [(string) $service->id])
            ->call('save')
            ->assertHasNoErrors();

        $counter = Counter::where('code', 'C01')->firstOrFail();
        $this->assertTrue($counter->services()->where('tq_services.id', $service->id)->exists());

        Livewire::test(UserManager::class)
            ->set('name', 'Op One')
            ->set('username', 'op1')
            ->set('password', 'Secret123!')
            ->set('role', UserRole::COUNTER_OPERATOR->value)
            ->set('counter_id', $counter->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'username' => 'op1',
            'role' => UserRole::COUNTER_OPERATOR->value,
            'counter_id' => $counter->id,
        ]);
    }

    public function test_prefix_cannot_change_after_token_issued_and_unresolved_tokens_block_deactivation(): void
    {
        $this->actingAs($this->admin);

        $cat = ServiceCategory::create(['name' => 'OPD', 'display_order' => 1, 'is_active' => true]);
        $svc = Service::create(['category_id' => $cat->id, 'name' => 'Registration', 'token_prefix' => 'REG', 'display_order' => 1, 'is_active' => true]);
        $issuer = Issuer::create(['name' => 'OPD Issuer', 'is_active' => true]);
        $counter = Counter::create(['code' => 'C01', 'name' => 'Counter 1', 'is_active' => true]);
        $counter->services()->sync([$svc->id]);

        $now = TqmsTime::nowUtc();
        Token::create([
            'token_date' => TqmsTime::todayDate($now),
            'token_no' => 'REG-001',
            'serial_no' => 1,
            'service_id' => $svc->id,
            'issuer_id' => $issuer->id,
            'counter_id' => null,
            'status' => TokenStatus::WAITING,
            'issued_by' => $this->admin->id,
            'issued_at' => $now,
            'queued_at' => $now,
            'last_updated_by' => $this->admin->id,
            'last_updated_at' => $now,
            'issue_request_key' => (string) Str::uuid(),
        ]);

        // Prefix immutable after token exists
        Livewire::test(ServiceManager::class)
            ->call('edit', $svc->id)
            ->set('token_prefix', 'NEWREG')
            ->call('save')
            ->assertHasErrors('token_prefix');

        // Cannot deactivate service with WAITING token
        Livewire::test(ServiceManager::class)
            ->call('edit', $svc->id)
            ->set('is_active', false)
            ->call('save')
            ->assertHasErrors('is_active');

        // Cannot deactivate category with WAITING token
        Livewire::test(CategoryManager::class)
            ->call('edit', $cat->id)
            ->set('is_active', false)
            ->call('save')
            ->assertHasErrors('is_active');

        // Cannot move service with unresolved tokens to an inactive category
        $inactiveCat = ServiceCategory::create(['name' => 'Inactive Cat', 'display_order' => 2, 'is_active' => false]);
        Livewire::test(ServiceManager::class)
            ->call('edit', $svc->id)
            ->set('category_id', $inactiveCat->id)
            ->call('save')
            ->assertHasErrors('category_id');

        // Cannot deactivate or unmap last active counter for service with WAITING token
        Livewire::test(CounterManager::class)
            ->call('edit', $counter->id)
            ->set('is_active', false)
            ->call('save')
            ->assertHasErrors('is_active');

        Livewire::test(CounterManager::class)
            ->call('edit', $counter->id)
            ->set('service_ids', [])
            ->call('save')
            ->assertHasErrors('service_ids');
    }

    public function test_cannot_deactivate_open_counter_or_its_owner_or_remove_called_service(): void
    {
        $this->actingAs($this->admin);

        $cat = ServiceCategory::create(['name' => 'OPD', 'display_order' => 1, 'is_active' => true]);
        $svc = Service::create(['category_id' => $cat->id, 'name' => 'Registration', 'token_prefix' => 'REG', 'display_order' => 1, 'is_active' => true]);
        $issuer = Issuer::create(['name' => 'OPD Issuer', 'is_active' => true]);
        $c1 = Counter::create(['code' => 'C01', 'name' => 'Counter 1', 'is_active' => true]);
        $c2 = Counter::create(['code' => 'C02', 'name' => 'Counter 2', 'is_active' => true]);
        $c1->services()->sync([$svc->id]);
        $c2->services()->sync([$svc->id]);

        $op = User::create([
            'name' => 'Op 1',
            'username' => 'op1',
            'password' => 'Secret123!',
            'role' => UserRole::COUNTER_OPERATOR,
            'counter_id' => $c1->id,
            'is_active' => true,
        ]);

        $c1->update([
            'is_open' => true,
            'operator_user_id' => $op->id,
            'opened_at' => TqmsTime::nowUtc(),
        ]);

        $now = TqmsTime::nowUtc();
        Token::create([
            'token_date' => TqmsTime::todayDate($now),
            'token_no' => 'REG-001',
            'serial_no' => 1,
            'service_id' => $svc->id,
            'issuer_id' => $issuer->id,
            'counter_id' => $c1->id,
            'status' => TokenStatus::CALLED,
            'issued_by' => $this->admin->id,
            'issued_at' => $now,
            'queued_at' => $now,
            'first_called_at' => $now,
            'called_at' => $now,
            'last_updated_by' => $op->id,
            'last_updated_at' => $now,
            'issue_request_key' => (string) Str::uuid(),
        ]);

        // Cannot deactivate open counter
        Livewire::test(CounterManager::class)
            ->call('edit', $c1->id)
            ->set('is_active', false)
            ->call('save')
            ->assertHasErrors('is_active');

        // Cannot remove service currently CALLED at c1 even though c2 exists
        Livewire::test(CounterManager::class)
            ->call('edit', $c1->id)
            ->set('service_ids', [])
            ->call('save')
            ->assertHasErrors('service_ids');

        // Cannot deactivate owner of open counter
        Livewire::test(UserManager::class)
            ->call('edit', $op->id)
            ->set('is_active', false)
            ->call('save')
            ->assertHasErrors('is_active');
    }

    public function test_non_admin_cannot_access_master_livewire_components(): void
    {
        $counter = Counter::create(['code' => 'C01', 'name' => 'Counter 1', 'is_active' => true]);
        $operator = User::create([
            'name' => 'Counter Operator',
            'username' => 'op1',
            'password' => 'Secret123!',
            'role' => UserRole::COUNTER_OPERATOR,
            'counter_id' => $counter->id,
            'is_active' => true,
        ]);

        $this->actingAs($operator);

        Livewire::test(CategoryManager::class)->assertForbidden();
        Livewire::test(ServiceManager::class)->assertForbidden();
        Livewire::test(IssuerManager::class)->assertForbidden();
        Livewire::test(CounterManager::class)->assertForbidden();
        Livewire::test(UserManager::class)->assertForbidden();
    }

    public function test_service_icon_search_selection_and_validation(): void
    {
        $this->assertArrayHasKey('xray', ServiceIcons::search('xray'));
        $this->assertSame([], ServiceIcons::search('nonexistent-icon-xyz'));
        $this->assertTrue(ServiceIcons::isValid(null));
        $this->assertTrue(ServiceIcons::isValid(''));
        $this->assertTrue(ServiceIcons::isValid('xray'));
        $this->assertFalse(ServiceIcons::isValid('invalid-icon'));

        $cat = ServiceCategory::create(['name' => 'Radiology', 'is_active' => true]);

        $this->actingAs($this->admin);

        Livewire::test(ServiceManager::class)
            ->set('category_id', (string) $cat->id)
            ->set('name', 'Digital X-Ray')
            ->set('token_prefix', 'DXR')
            ->call('selectIcon', 'xray')
            ->call('save')
            ->assertHasNoErrors();

        $service = Service::where('token_prefix', 'DXR')->firstOrFail();
        $this->assertSame('xray', $service->icon);

        Livewire::test(ServiceManager::class)
            ->call('edit', $service->id)
            ->assertSet('icon', 'xray')
            ->call('selectIcon', '')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull($service->fresh()->icon);

        Livewire::test(ServiceManager::class)
            ->call('edit', $service->id)
            ->set('icon', 'invalid-icon-key')
            ->call('save')
            ->assertHasErrors('icon');
    }

    public function test_user_manager_two_roles_counter_validation_and_obsolete_issuer_migration(): void
    {
        $activeCounter = Counter::create(['code' => 'C01', 'name' => 'Counter 01', 'is_active' => true]);
        $inactiveCounter = Counter::create(['code' => 'C02', 'name' => 'Counter 02', 'is_active' => false]);

        $this->actingAs($this->admin);

        // Only Administrator and Counter Operator appear; no Token Issuer or Assigned Token Issuer
        Livewire::test(UserManager::class)
            ->assertSee('Administrator')
            ->assertSee('Counter Operator')
            ->assertSee('Assigned Service Counter')
            ->assertDontSee('Token Issuer')
            ->assertDontSee('Assigned Token Issuer');

        // Counter Operator requires an active counter
        Livewire::test(UserManager::class)
            ->set('name', 'Op Missing')
            ->set('username', 'op.missing')
            ->set('password', 'Secret123!')
            ->set('role', UserRole::COUNTER_OPERATOR->value)
            ->set('counter_id', null)
            ->call('save')
            ->assertHasErrors('counter_id');

        Livewire::test(UserManager::class)
            ->set('name', 'Op Inactive Counter')
            ->set('username', 'op.inactive')
            ->set('password', 'Secret123!')
            ->set('role', UserRole::COUNTER_OPERATOR->value)
            ->set('counter_id', $inactiveCounter->id)
            ->call('save')
            ->assertHasErrors('counter_id');

        // Valid Counter Operator creation
        Livewire::test(UserManager::class)
            ->set('name', 'Op Valid')
            ->set('username', 'op.valid')
            ->set('password', 'Secret123!')
            ->set('role', UserRole::COUNTER_OPERATOR->value)
            ->set('counter_id', $activeCounter->id)
            ->call('save')
            ->assertHasNoErrors();

        $op = User::where('username', 'op.valid')->firstOrFail();
        $this->assertSame(UserRole::COUNTER_OPERATOR, $op->role);
        $this->assertSame($activeCounter->id, $op->counter_id);
        $this->assertNull($op->issuer_id);

        // Changing role to Administrator clears counter_id and requires no assignment
        Livewire::test(UserManager::class)
            ->call('edit', $op->id)
            ->set('role', UserRole::ADMIN->value)
            ->assertSet('counter_id', null)
            ->call('save')
            ->assertHasNoErrors();

        $op->refresh();
        $this->assertSame(UserRole::ADMIN, $op->role);
        $this->assertNull($op->counter_id);

        // Manually submitting obsolete ISSUER role is rejected
        Livewire::test(UserManager::class)
            ->set('name', 'Blocked Issuer')
            ->set('username', 'blocked.issuer')
            ->set('password', 'Secret123!')
            ->set('role', 'ISSUER')
            ->call('save')
            ->assertHasErrors('role');
        $this->assertDatabaseMissing('users', ['username' => 'blocked.issuer']);

        // Obsolete ISSUER user deactivation migration preserves user + historical tokens and clears sessions
        $cat = ServiceCategory::create(['name' => 'OPD', 'is_active' => true]);
        $svc = Service::create(['category_id' => $cat->id, 'name' => 'Reg', 'token_prefix' => 'REG', 'is_active' => true]);
        $issuer = Issuer::create(['name' => 'OPD Kiosk', 'slug' => 'opd', 'is_active' => true]);
        $legacyUser = User::create([
            'name' => 'Legacy Issuer',
            'username' => 'legacy.issuer',
            'password' => 'Secret123!',
            'role' => 'ISSUER',
            'issuer_id' => $issuer->id,
            'is_active' => true,
        ]);
        \Illuminate\Support\Facades\DB::table('sessions')->insert([
            'id' => 'legacy-sess-1',
            'user_id' => $legacyUser->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Test',
            'payload' => 'test',
            'last_activity' => time(),
        ]);
        $now = TqmsTime::nowUtc();
        $histToken = Token::create([
            'token_date' => TqmsTime::todayDate($now),
            'token_no' => 'REG-001',
            'serial_no' => 1,
            'service_id' => $svc->id,
            'issuer_id' => $issuer->id,
            'status' => TokenStatus::WAITING,
            'issued_by' => $legacyUser->id,
            'issued_at' => $now,
            'queued_at' => $now,
            'last_updated_by' => $legacyUser->id,
            'last_updated_at' => $now,
            'issue_request_key' => (string) Str::uuid(),
        ]);

        $migration = require database_path('migrations/2026_01_01_000010_deactivate_obsolete_issuer_users.php');
        $migration->up();

        $legacyUser->refresh();
        $this->assertFalse($legacyUser->is_active);
        $this->assertNull($legacyUser->issuer_id);
        $this->assertSame('ISSUER', $legacyUser->getRawOriginal('role'));
        $this->assertNull($legacyUser->role);
        $this->assertDatabaseMissing('sessions', ['id' => 'legacy-sess-1']);
        $this->assertSame($legacyUser->id, $histToken->fresh()->issued_by);

        // Admin can explicitly reassign a deactivated legacy user to Counter Operator
        Livewire::test(UserManager::class)
            ->call('edit', $legacyUser->id)
            ->assertSet('role', '')
            ->set('role', UserRole::COUNTER_OPERATOR->value)
            ->set('counter_id', $activeCounter->id)
            ->set('is_active', true)
            ->call('save')
            ->assertHasNoErrors();

        $legacyUser->refresh();
        $this->assertSame(UserRole::COUNTER_OPERATOR, $legacyUser->role);
        $this->assertSame($activeCounter->id, $legacyUser->counter_id);
        $this->assertTrue($legacyUser->is_active);
    }
}
