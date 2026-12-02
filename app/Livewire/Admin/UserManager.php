<?php

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Models\Counter;
use App\Models\Issuer;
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

    public ?int $editingId = null;

    public string $name = '';

    public string $username = '';

    public string $password = '';

    public string $role = UserRole::ISSUER->value;

    public ?int $issuer_id = null;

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

    public function updatedRole(string $value): void
    {
        if ($value !== UserRole::ISSUER->value) {
            $this->issuer_id = null;
        }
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
        $this->role = $user->role->value;
        $this->issuer_id = $user->issuer_id;
        $this->counter_id = $user->counter_id;
        $this->is_active = $user->is_active;
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->reset(['editingId', 'name', 'username', 'password', 'issuer_id', 'counter_id', 'is_active']);
        $this->role = UserRole::ISSUER->value;
        $this->is_active = true;
        $this->resetValidation();
    }

    public function save(MasterDataService $masterService): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->username = Str::lower(trim($this->username));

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
            'issuer_id' => [
                Rule::requiredIf($this->role === UserRole::ISSUER->value),
                'nullable',
                'integer',
                'exists:tq_issuers,id',
            ],
            'counter_id' => [
                Rule::requiredIf($this->role === UserRole::COUNTER_OPERATOR->value),
                'nullable',
                'integer',
                'exists:tq_counters,id',
            ],
            'is_active' => ['boolean'],
        ], [
            'username.regex' => 'Username may contain lowercase letters, numbers, dots, underscores, and hyphens.',
        ]);

        $masterService->saveUser($this->editingId, $validated, auth()->id());

        session()->flash('status', $this->editingId ? 'User updated.' : 'User created.');
        $this->cancelEdit();
    }

    public function render()
    {
        $users = User::query()
            ->with(['issuer', 'counter'])
            ->when($this->search !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $term)->orWhere('username', 'like', $term));
            })
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(10);

        $issuers = Issuer::query()->orderBy('name')->get();
        $counters = Counter::query()->orderBy('code')->get();

        return view('livewire.admin.user-manager', [
            'users' => $users,
            'issuers' => $issuers,
            'counters' => $counters,
            'roles' => UserRole::cases(),
        ])->title('Users - KYAMCH TQMS');
    }
}
