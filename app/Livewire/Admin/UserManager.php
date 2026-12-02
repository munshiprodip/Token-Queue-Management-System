<?php

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Models\Counter;
use App\Models\User;
use App\Services\MasterDataService;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class UserManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $roleFilter = '';

    public string $statusFilter = '';

    public bool $showFormDrawer = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $username = '';

    public string $password = '';

    public string $role = UserRole::COUNTER_OPERATOR->value;

    public ?int $counter_id = null;

    public bool $is_active = true;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->cancelEdit();
        $this->showFormDrawer = true;
    }

    public function updatedRole(string $value): void
    {
        if ($value !== UserRole::COUNTER_OPERATOR->value) {
            $this->counter_id = null;
        }
    }

    public function edit(int $id): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $user = User::findOrFail($id);
        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->username = $user->username;
        $this->password = '';
        $this->role = $user->role?->value ?? '';
        $this->counter_id = $user->role === UserRole::COUNTER_OPERATOR ? $user->counter_id : null;
        $this->is_active = $user->is_active;
        $this->showFormDrawer = true;
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->reset(['editingId', 'name', 'username', 'password', 'counter_id', 'is_active', 'showFormDrawer']);
        $this->role = UserRole::COUNTER_OPERATOR->value;
        $this->is_active = true;
        $this->resetValidation();
    }

    public function save(MasterDataService $masterService): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->username = Str::lower(trim($this->username));

        if ($this->role !== UserRole::COUNTER_OPERATOR->value) {
            $this->counter_id = null;
        }

        $passwordRules = $this->editingId
            ? ['nullable', 'string', Password::min(8)]
            : ['required', 'string', Password::min(8)];

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => [
                'required',
                'string',
                'max:64',
                'regex:/^[a-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($this->editingId),
            ],
            'password' => $passwordRules,
            'role' => ['required', Rule::in(array_map(fn (UserRole $r) => $r->value, UserRole::cases()))],
            'counter_id' => [
                Rule::requiredIf($this->role === UserRole::COUNTER_OPERATOR->value),
                'nullable',
                'integer',
                Rule::exists('tq_counters', 'id')->where('is_active', true),
            ],
            'is_active' => ['boolean'],
        ], [
            'username.regex' => 'Username may contain lowercase letters, numbers, dots, underscores, and hyphens.',
            'role.in' => 'Selected user role is invalid. Choose Administrator or Counter Operator.',
            'counter_id.required' => 'Please assign an active service counter for the Counter Operator role.',
            'counter_id.exists' => 'The selected service counter is invalid or inactive.',
        ]);

        $masterService->saveUser($this->editingId, $validated, auth()->id());

        session()->flash('status', $this->editingId ? 'User updated.' : 'User created.');
        $this->cancelEdit();
    }

    public function render()
    {
        $users = User::query()
            ->with(['counter'])
            ->when($this->search !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $term)->orWhere('username', 'like', $term));
            })
            ->when($this->roleFilter !== '', fn ($q) => $q->where('role', $this->roleFilter))
            ->when($this->statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(10);

        $counters = Counter::query()->where('is_active', true)->orderBy('code')->get();

        return view('livewire.admin.user-manager', [
            'users' => $users,
            'counters' => $counters,
            'roles' => UserRole::cases(),
        ])->title('Users - KYAMCH TQMS');
    }
}
