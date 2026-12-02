<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Counter;
use App\Models\Issuer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthAndAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/counter/queue')->assertRedirect(route('login'));
        $this->get('/profile/password')->assertRedirect(route('login'));
        $this->get('/issuer/tokens')->assertNotFound();
    }

    public function test_public_registration_route_does_not_exist(): void
    {
        $this->assertFalse(Route::has('register'));
        $this->get('/register')->assertNotFound();
    }

    public function test_users_login_and_redirect_to_role_home_and_cannot_access_other_roles(): void
    {
        $counter = Counter::create(['code' => 'C01', 'name' => 'Counter 1', 'location' => 'Hall', 'is_active' => true]);

        $admin = User::create([
            'name' => 'Admin',
            'username' => 'admin',
            'password' => 'Secret123!',
            'role' => UserRole::ADMIN,
            'is_active' => true,
        ]);

        $counterUser = User::create([
            'name' => 'Operator',
            'username' => 'op1',
            'password' => 'Secret123!',
            'role' => UserRole::COUNTER_OPERATOR,
            'counter_id' => $counter->id,
            'is_active' => true,
        ]);

        $this->post('/login', ['username' => 'admin', 'password' => 'Secret123!'])
            ->assertRedirect(route('admin.dashboard'));
        $this->get('/admin/dashboard')->assertOk();
        $this->get('/counter/queue')->assertForbidden();
        $this->get('/issuer/tokens')->assertNotFound();
        $this->post('/logout')->assertRedirect(route('login'));

        $this->post('/login', ['username' => 'op1', 'password' => 'Secret123!'])
            ->assertRedirect(route('counter.queue'));
        $this->get('/counter/queue')->assertOk();
        $this->get('/admin/dashboard')->assertForbidden();
        $this->get('/issuer/tokens')->assertNotFound();
    }

    public function test_obsolete_issuer_user_cannot_login_and_existing_session_is_terminated(): void
    {
        $legacyUser = User::create([
            'name' => 'Legacy Issuer',
            'username' => 'legacy.issuer',
            'password' => 'Secret123!',
            'role' => 'ISSUER',
            'is_active' => true,
        ]);

        // Obsolete ISSUER role cannot log in even if active flag was not yet cleared
        $this->post('/login', ['username' => 'legacy.issuer', 'password' => 'Secret123!'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();

        // Any existing authenticated session for an obsolete ISSUER user is immediately terminated
        $this->actingAs($legacyUser);
        $this->get('/profile/password')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login_and_existing_session_is_terminated(): void
    {
        $user = User::create([
            'name' => 'Admin',
            'username' => 'admin2',
            'password' => 'Secret123!',
            'role' => UserRole::ADMIN,
            'is_active' => true,
        ]);

        $this->actingAs($user);
        $this->get('/admin/dashboard')->assertOk();

        $user->update(['is_active' => false]);

        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post('/login', ['username' => 'admin2', 'password' => 'Secret123!'])
            ->assertSessionHasErrors('username');
    }

    public function test_authenticated_user_can_change_own_password(): void
    {
        $user = User::create([
            'name' => 'Admin',
            'username' => 'admin3',
            'password' => 'OldPass123!',
            'role' => UserRole::ADMIN,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post('/profile/password', [
                'current_password' => 'OldPass123!',
                'password' => 'NewPass123!',
                'password_confirmation' => 'NewPass123!',
            ])
            ->assertRedirect(route('profile.password'))
            ->assertSessionHas('status');

        $this->post('/logout');
        $this->post('/login', ['username' => 'admin3', 'password' => 'NewPass123!'])
            ->assertRedirect(route('admin.dashboard'));
    }
}
