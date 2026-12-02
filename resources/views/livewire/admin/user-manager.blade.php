<div class="space-y-6">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Users</h1>
        <p class="text-sm text-slate-500">Manage staff accounts, roles, password resets, and fixed issuer/counter assignments.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h2 class="text-base font-semibold text-slate-900 mb-4">
                {{ $editingId ? 'Edit User' : 'Add User' }}
            </h2>

            <form wire:submit="save" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Full Name</label>
                    <input type="text" wire:model="name" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none">
                    @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Username</label>
                    <input type="text" wire:model="username" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm lowercase focus:border-teal-600 focus:outline-none">
                    @error('username') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">
                        {{ $editingId ? 'Reset Password (optional)' : 'Password' }}
                    </label>
                    <input type="password" wire:model="password" @if(! $editingId) required @endif
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none">
                    @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Role</label>
                    <select wire:model.live="role" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none">
                        @foreach($roles as $r)
                            <option value="{{ $r->value }}">{{ $r->label() }}</option>
                        @endforeach
                    </select>
                    @error('role') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                @if($role === \App\Enums\UserRole::ISSUER->value)
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Assigned Token Issuer</label>
                        <select wire:model="issuer_id" required
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none">
                            <option value="">Select issuer...</option>
                            @foreach($issuers as $issuer)
                                <option value="{{ $issuer->id }}">
                                    {{ $issuer->name }}{{ $issuer->is_active ? '' : ' (Inactive)' }}
                                </option>
                            @endforeach
                        </select>
                        @error('issuer_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                @endif

                @if($role === \App\Enums\UserRole::COUNTER_OPERATOR->value)
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Assigned Counter</label>
                        <select wire:model="counter_id" required
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none">
                            <option value="">Select counter...</option>
                            @foreach($counters as $counter)
                                <option value="{{ $counter->id }}">
                                    {{ $counter->code }} — {{ $counter->name }}{{ $counter->is_active ? '' : ' (Inactive)' }}
                                </option>
                            @endforeach
                        </select>
                        @error('counter_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                @endif

                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-teal-700">
                    <span>Active</span>
                </label>
                @error('is_active') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror

                <div class="flex items-center gap-2 pt-2">
                    <button type="submit"
                            class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800 cursor-pointer">
                        {{ $editingId ? 'Update' : 'Create' }}
                    </button>
                    @if($editingId)
                        <button type="button" wire:click="cancelEdit"
                                class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                            Cancel
                        </button>
                    @endif
                </div>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm">
            <div class="p-4 border-b border-slate-200">
                <input type="text" wire:model.live.debounce.250ms="search" placeholder="Search name or username..."
                       class="w-full max-w-xs rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none">
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">User</th>
                            <th class="px-4 py-3 text-left font-semibold">Role</th>
                            <th class="px-4 py-3 text-left font-semibold">Assignment</th>
                            <th class="px-4 py-3 text-left font-semibold">Status</th>
                            <th class="px-4 py-3 text-right font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($users as $u)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ $u->name }}</div>
                                    <div class="text-xs font-mono text-slate-500">{{ $u->username }}</div>
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ $u->role->label() }}</td>
                                <td class="px-4 py-3 text-slate-600 text-xs">
                                    @if($u->role === \App\Enums\UserRole::ISSUER)
                                        {{ $u->issuer?->name ?? '—' }}
                                    @elseif($u->role === \App\Enums\UserRole::COUNTER_OPERATOR)
                                        {{ $u->counter ? $u->counter->code.' — '.$u->counter->name : '—' }}
                                    @else
                                        Global Admin
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $u->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                        {{ $u->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button type="button" wire:click="edit({{ $u->id }})"
                                            class="text-teal-700 hover:text-teal-900 font-medium cursor-pointer">
                                        Edit
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-500">No users found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($users->hasPages())
                <div class="p-4 border-t border-slate-200">
                    {{ $users->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
