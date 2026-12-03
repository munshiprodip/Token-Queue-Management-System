<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Manual\HelpCenter;
use App\Models\Counter;
use App\Models\Issuer;
use App\Models\User;
use App\Support\UserManual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UserManualTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $counter = Counter::create(['code' => 'C01', 'name' => 'Counter 1', 'is_active' => true]);
        Issuer::create(['name' => 'OPD Kiosk', 'slug' => 'opd', 'is_active' => true, 'is_24_hours' => true]);

        $this->admin = User::create([
            'name' => 'Admin',
            'username' => 'admin',
            'password' => 'Secret123!',
            'role' => UserRole::ADMIN,
            'is_active' => true,
        ]);

        $this->operator = User::create([
            'name' => 'Operator 1',
            'username' => 'op1',
            'password' => 'Secret123!',
            'role' => UserRole::COUNTER_OPERATOR,
            'counter_id' => $counter->id,
            'is_active' => true,
        ]);
    }

    public function test_manual_requires_authentication(): void
    {
        $this->get('/manual')->assertRedirect(route('login'));
        $this->get('/manual/counter-operations')->assertRedirect(route('login'));
    }

    public function test_admin_can_access_all_chapters_and_home_overview(): void
    {
        $this->actingAs($this->admin);

        $this->get('/manual')
            ->assertOk()
            ->assertSee('User Manual Home')
            ->assertSee('Complete Operational Workflow')
            ->assertSee('Khwaja Yunus Ali Medical College');

        foreach (UserManual::allChapters() as $chapter) {
            $this->get('/manual/'.$chapter['slug'])
                ->assertOk()
                ->assertSee($chapter['title']);
        }

        $this->get('/manual/nonexistent-chapter-xyz')->assertNotFound();
    }

    public function test_counter_operator_sees_only_operational_chapters_and_cannot_open_admin_chapters(): void
    {
        $this->actingAs($this->operator);

        $this->get('/manual')
            ->assertOk()
            ->assertSee('Counter Operations')
            ->assertDontSee('User Management')
            ->assertDontSee('Reset Service Tokens');

        $this->get('/manual/counter-operations')->assertOk()->assertSee('Call Next');
        $this->get('/manual/queue-display')->assertOk();
        $this->get('/manual/troubleshooting')->assertOk();

        // Direct URLs to Admin-only chapters are forbidden
        $this->get('/manual/user-management')->assertForbidden();
        $this->get('/manual/recovery-and-reset')->assertForbidden();
        $this->get('/manual/token-print-settings')->assertForbidden();
        $this->get('/manual/advertisement-media')->assertForbidden();
    }

    public function test_manual_search_respects_role_permissions(): void
    {
        $this->actingAs($this->admin);
        Livewire::test(HelpCenter::class)
            ->set('search', 'Reset Token Sequence')
            ->assertSee('Token Recovery and Service Token Reset');

        $this->actingAs($this->operator);
        Livewire::test(HelpCenter::class)
            ->set('search', 'Reset Token Sequence')
            ->assertDontSee('Token Recovery and Service Token Reset');

        Livewire::test(HelpCenter::class)
            ->set('search', 'Requeue')
            ->assertSee('Counter Operations');
    }

    public function test_context_help_appears_on_staff_pages_and_not_on_public_kiosk_or_display(): void
    {
        $this->actingAs($this->admin);
        $this->get('/admin/services')->assertOk()->assertSee('/manual/services', false);
        $this->get('/admin/users')->assertOk()->assertSee('/manual/user-management', false);

        $this->actingAs($this->operator);
        $this->get('/counter/queue')->assertOk()->assertSee('/manual/counter-operations', false);

        $this->get('/kiosk/opd')->assertOk()->assertDontSee('/manual/');
        $this->get('/display?counters=C01')->assertOk()->assertDontSee('/manual/');
    }
}
