<div class="space-y-6">
    <x-ui.page-header section="Master Setup" title="Users" description="Manage staff accounts, roles, password resets, and service counter assignments.">
        <x-slot:actions>
            <x-ui.help-link chapter="user-management" />
            <x-ui.button wire:click="create">
                <x-ui.nav-icon name="plus" class="w-4 h-4" />
                <span>Add User</span>
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card :padding="false">
        <div class="px-5 py-4 border-b border-[#DCE5EC] flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3 flex-1">
                <div class="relative w-full sm:w-64">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-[#64748B]">
                        <x-ui.nav-icon name="search" class="w-4 h-4" />
                    </span>
                    <input type="text" wire:model.live.debounce.250ms="search" placeholder="Search name or username..."
                           aria-label="Search name or username"
                           class="w-full rounded-xl border border-[#DCE5EC] bg-white pl-9 pr-3 py-2 text-sm text-[#0F172A] placeholder:text-[#64748B] focus:border-[#00796B] focus:outline-none">
                </div>

                <select wire:model.live="roleFilter" aria-label="Filter by role"
                        class="rounded-xl border border-[#DCE5EC] bg-white px-3 py-2 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                    <option value="">All Roles</option>
                    @foreach($roles as $r)
                        <option value="{{ $r->value }}">{{ $r->label() }}</option>
                    @endforeach
                </select>

                <select wire:model.live="statusFilter" aria-label="Filter by status"
                        class="rounded-xl border border-[#DCE5EC] bg-white px-3 py-2 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                    <option value="">All Statuses</option>
                    <option value="active">Active Only</option>
                    <option value="inactive">Inactive Only</option>
                </select>
            </div>

            <div class="flex items-center gap-3 text-xs text-[#64748B]">
                <span wire:loading class="inline-flex items-center gap-1.5 text-[#00796B] font-medium">
                    <span class="w-2 h-2 rounded-full bg-[#00796B] animate-pulse"></span>
                    Updating...
                </span>
                <span class="font-medium">{{ $users->total() }} {{ Str::plural('record', $users->total()) }}</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#DCE5EC] text-sm">
                <thead class="bg-[#EFF3F8]/70 text-[#64748B]">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Full Name</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Username</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Role</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Assigned Service Counter</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Active Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DCE5EC] bg-white">
                    @forelse($users as $u)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-3.5 font-semibold text-[#0F172A]">{{ $u->name }}</td>
                            <td class="px-5 py-3.5 font-mono text-xs text-[#64748B]">{{ $u->username }}</td>
                            <td class="px-5 py-3.5">
                                @if($u->role === \App\Enums\UserRole::ADMIN)
                                    <x-ui.badge variant="teal">{{ $u->roleLabel() }}</x-ui.badge>
                                @elseif($u->role === \App\Enums\UserRole::COUNTER_OPERATOR)
                                    <x-ui.badge variant="info">{{ $u->roleLabel() }}</x-ui.badge>
                                @else
                                    <x-ui.badge variant="warning">{{ $u->roleLabel() }}</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-[#64748B]">
                                @if($u->role === \App\Enums\UserRole::COUNTER_OPERATOR)
                                    {{ $u->counter ? $u->counter->code.' — '.$u->counter->name : '—' }}
                                @elseif($u->role === \App\Enums\UserRole::ADMIN)
                                    <span class="text-[#64748B]">Not required</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <x-ui.badge :variant="$u->is_active ? 'success' : 'neutral'">
                                    {{ $u->is_active ? 'Active' : 'Inactive' }}
                                </x-ui.badge>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <button type="button" wire:click="edit({{ $u->id }})"
                                        aria-label="Edit {{ $u->name }}"
                                        title="Edit user"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-[#DCE5EC] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#0F172A] hover:border-[#00796B] hover:text-[#00796B] transition cursor-pointer">
                                    <x-ui.nav-icon name="edit" class="w-3.5 h-3.5" />
                                    <span>Edit</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-ui.empty-state title="No users found" description="Create a staff account or adjust your role/status filters." icon="users" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="px-5 py-3.5 border-t border-[#DCE5EC]">
                {{ $users->links() }}
            </div>
        @endif
    </x-ui.card>

    <x-ui.drawer :show="$showFormDrawer" :title="$editingId ? 'Edit User' : 'Add User'"
                 subtitle="Configure user credentials, role, and counter assignment.">
        <form wire:submit="save" class="space-y-5">
            <div>
                <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Full Name</label>
                <input type="text" wire:model="name" required
                       class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                @error('name') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Username</label>
                <input type="text" wire:model="username" required
                       class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm font-mono lowercase text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                @error('username') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">
                    {{ $editingId ? 'Reset Password (optional)' : 'Password' }}
                </label>
                <input type="password" wire:model="password" @if(! $editingId) required @endif
                       placeholder="{{ $editingId ? 'Leave blank to keep current password' : 'Minimum 8 characters' }}"
                       class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                @error('password') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Role</label>
                <select wire:model.live="role" required
                        class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                    @if($role === '')
                        <option value="">Select role...</option>
                    @endif
                    @foreach($roles as $r)
                        <option value="{{ $r->value }}">{{ $r->label() }}</option>
                    @endforeach
                </select>
                @error('role') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
            </div>

            @if($role === \App\Enums\UserRole::COUNTER_OPERATOR->value)
                <div>
                    <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Assigned Service Counter</label>
                    <select wire:model="counter_id" required
                            class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                        <option value="">Select service counter...</option>
                        @foreach($counters as $counter)
                            <option value="{{ $counter->id }}">
                                {{ $counter->code }} — {{ $counter->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('counter_id') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                </div>
            @endif

            <div class="rounded-xl border border-[#DCE5EC] bg-[#EFF3F8]/50 p-3.5">
                <x-ui.switch wire:model="is_active" label="Active Account" description="Inactive users cannot sign in or operate counters." />
                @error('is_active') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-[#DCE5EC]">
                <x-ui.button variant="secondary" wire:click="cancelEdit">Cancel</x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="save">{{ $editingId ? 'Update User' : 'Create User' }}</span>
                    <span wire:loading wire:target="save">Saving...</span>
                </x-ui.button>
            </div>
        </form>
    </x-ui.drawer>
</div>
