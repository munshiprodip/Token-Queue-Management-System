<div class="space-y-6">
    <x-ui.page-header section="Master Setup" title="Service Counters" description="Configure service counters, eligible services, operational status, and TV display URLs.">
        <x-slot:actions>
            <x-ui.button wire:click="create">
                <x-ui.nav-icon name="plus" class="w-4 h-4" />
                <span>Add Counter</span>
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card :padding="false">
        <div class="px-5 py-4 border-b border-[#DCE5EC] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3 flex-1">
                <div class="relative w-full sm:w-72">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-[#64748B]">
                        <x-ui.nav-icon name="search" class="w-4 h-4" />
                    </span>
                    <input type="text" wire:model.live.debounce.250ms="search" placeholder="Search code, name, or location..."
                           aria-label="Search service counters"
                           class="w-full rounded-xl border border-[#DCE5EC] bg-white pl-9 pr-3 py-2 text-sm text-[#0F172A] placeholder:text-[#64748B] focus:border-[#00796B] focus:outline-none">
                </div>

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
                <span class="font-medium">{{ $counters->total() }} {{ Str::plural('record', $counters->total()) }}</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#DCE5EC] text-sm">
                <thead class="bg-[#EFF3F8]/70 text-[#64748B]">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Code</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Counter Name</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Location</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Assigned Services</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Operational Status</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Active</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DCE5EC] bg-white">
                    @forelse($counters as $counter)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-[#101929] text-white font-mono text-xs font-bold">
                                    {{ $counter->code }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-[#0F172A]">{{ $counter->name }}</td>
                            <td class="px-5 py-3.5 text-[#64748B]">{{ $counter->location ?: '—' }}</td>
                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse($counter->services as $svc)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#E2F5F1] text-[#00534C] text-xs font-semibold">
                                            {{ $svc->token_prefix }}
                                        </span>
                                    @empty
                                        <span class="text-xs text-[#64748B]">None assigned</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                @if($counter->is_open)
                                    <div class="flex flex-col gap-0.5">
                                        <x-ui.badge variant="info">Open &middot; {{ $counter->operator?->name ?? 'Operator' }}</x-ui.badge>
                                        @if($counter->active_called_count > 0)
                                            <span class="text-[11px] font-semibold text-[#D97706]">Has active CALLED token</span>
                                        @endif
                                    </div>
                                @else
                                    <x-ui.badge variant="neutral">Closed</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <x-ui.badge :variant="$counter->is_active ? 'success' : 'neutral'">
                                    {{ $counter->is_active ? 'Active' : 'Inactive' }}
                                </x-ui.badge>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    @if($counter->is_open && $counter->active_called_count === 0)
                                        <button type="button" wire:click="promptRelease({{ $counter->id }})"
                                                aria-label="Force release {{ $counter->code }}"
                                                title="Force Release Idle Counter"
                                                class="inline-flex items-center rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-[#D97706] hover:bg-amber-100 transition cursor-pointer">
                                            Release
                                        </button>
                                    @endif

                                    <button type="button" wire:click="edit({{ $counter->id }})"
                                            aria-label="Edit {{ $counter->code }}"
                                            title="Edit counter"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-[#DCE5EC] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#0F172A] hover:border-[#00796B] hover:text-[#00796B] transition cursor-pointer">
                                        <x-ui.nav-icon name="edit" class="w-3.5 h-3.5" />
                                        <span>Edit</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-ui.empty-state title="No service counters found" description="Create a service counter or adjust your search filter." icon="counters" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($counters->hasPages())
            <div class="px-5 py-3.5 border-t border-[#DCE5EC]">
                {{ $counters->links() }}
            </div>
        @endif
    </x-ui.card>

    {{-- Display URL Builder --}}
    <x-ui.card>
        <x-slot:header>
            <div>
                <h2 class="text-base font-bold text-[#0F172A]">TV Display URL Builder</h2>
                <p class="text-xs text-[#64748B]">Select one or more active counters to generate a scoped queue display link.</p>
            </div>
        </x-slot:header>

        <div class="space-y-4">
            <div class="flex flex-wrap gap-2">
                @foreach($activeCounterCodes as $cCode)
                    <label class="inline-flex items-center gap-2 rounded-xl border border-[#DCE5EC] bg-[#EFF3F8]/60 px-3 py-1.5 text-xs font-semibold text-[#0F172A] cursor-pointer hover:border-[#00796B]">
                        <input type="checkbox" wire:model.live="displayCounters" value="{{ $cCode }}"
                               class="rounded border-[#DCE5EC] text-[#00796B] focus:ring-[#00796B]">
                        <span class="font-mono">{{ $cCode }}</span>
                    </label>
                @endforeach
            </div>

            @if($displayUrl)
                <div class="flex flex-wrap items-center gap-2.5 rounded-xl border border-[#DCE5EC] bg-[#EFF3F8]/50 p-3">
                    <input type="text" readonly value="{{ $displayUrl }}"
                           aria-label="Generated display URL"
                           class="flex-1 min-w-[240px] rounded-lg border border-[#DCE5EC] bg-white px-3 py-1.5 text-xs font-mono text-[#0F172A]">
                    <a href="{{ $displayUrl }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 rounded-xl bg-[#00796B] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#00534C] transition">
                        <x-ui.nav-icon name="external-link" class="w-3.5 h-3.5" />
                        <span>Open Display</span>
                    </a>
                </div>
            @endif
        </div>
    </x-ui.card>

    {{-- Add / Edit Counter Drawer --}}
    <x-ui.drawer :show="$showFormDrawer" :title="$editingId ? 'Edit Service Counter' : 'Add Service Counter'"
                 subtitle="Configure counter code, location, and eligible services." maxWidth="max-w-xl">
        <form wire:submit="save" class="space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Counter Code</label>
                    <input type="text" wire:model="code" maxlength="24" required placeholder="e.g. C01"
                           class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm font-mono uppercase focus:border-[#00796B] focus:outline-none">
                    @error('code') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Counter Name</label>
                    <input type="text" wire:model="name" required placeholder="e.g. Counter 01"
                           class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                    @error('name') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Location (optional)</label>
                <input type="text" wire:model="location" placeholder="e.g. OPD Hall"
                       class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                @error('location') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-2">
                <label class="block text-sm font-semibold text-[#0F172A]">Assigned Services</label>
                <div class="max-h-52 overflow-y-auto rounded-xl border border-[#DCE5EC] divide-y divide-[#DCE5EC] admin-scrollbar">
                    @foreach($allServices as $service)
                        <label class="flex items-center justify-between gap-2 px-3.5 py-2.5 text-sm hover:bg-slate-50 cursor-pointer">
                            <span class="flex items-center gap-2.5">
                                <input type="checkbox" wire:model="service_ids" value="{{ $service->id }}"
                                       class="rounded border-[#DCE5EC] text-[#00796B] focus:ring-[#00796B]">
                                <span class="font-mono text-xs font-bold text-[#00534C]">{{ $service->token_prefix }}</span>
                                <span class="font-medium text-[#0F172A]">{{ $service->name }}</span>
                            </span>
                            <span class="text-xs text-[#64748B]">{{ $service->category?->name }}</span>
                        </label>
                    @endforeach
                </div>
                @error('service_ids') <p class="text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
            </div>

            <div class="rounded-xl border border-[#DCE5EC] bg-[#EFF3F8]/50 p-3.5">
                <x-ui.switch wire:model="is_active" label="Active Counter" description="Inactive counters cannot be opened by operators." />
                @error('is_active') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-[#DCE5EC]">
                <x-ui.button variant="secondary" wire:click="cancelEdit">Cancel</x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="save">{{ $editingId ? 'Update Counter' : 'Create Counter' }}</span>
                    <span wire:loading wire:target="save">Saving...</span>
                </x-ui.button>
            </div>
        </form>
    </x-ui.drawer>

    {{-- Force Release Confirmation Modal --}}
    <x-ui.modal :show="(bool) $releasingCounterId" title="Force Release Idle Counter"
                subtitle="Provide an audit reason before releasing this counter's operator session." closeAction="cancelRelease">
        <form wire:submit="confirmRelease" class="space-y-4">
            <div>
                <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Audit Reason</label>
                <input type="text" wire:model="releaseReason" required placeholder="e.g. Operator session timed out"
                       class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm focus:border-[#00796B] focus:outline-none">
                @error('releaseReason') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
            </div>
            <div class="flex items-center justify-end gap-2.5 pt-2">
                <x-ui.button variant="secondary" wire:click="cancelRelease">Cancel</x-ui.button>
                <x-ui.button variant="warning" type="submit" wire:loading.attr="disabled">Confirm Release</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</div>
