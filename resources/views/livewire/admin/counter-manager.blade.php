<div class="space-y-6">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Service Counters</h1>
        <p class="text-sm text-slate-500">Configure service counters, eligible services, display scope URLs, and idle counter recovery.</p>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
            <h2 class="text-sm font-semibold text-slate-900">Scoped Display URL Builder</h2>
            @if($displayUrl)
                <a href="{{ $displayUrl }}" target="_blank"
                   class="text-xs font-semibold text-teal-700 hover:text-teal-900 underline">
                    Open Display in New Tab
                </a>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-3 mb-3">
            @forelse($activeCounterCodes as $cCode)
                <label class="inline-flex items-center gap-1.5 text-xs font-mono bg-slate-100 px-2.5 py-1.5 rounded-lg border border-slate-200 cursor-pointer">
                    <input type="checkbox" wire:model.live="displayCounters" value="{{ $cCode }}"
                           class="rounded border-slate-300 text-teal-700">
                    <span>{{ $cCode }}</span>
                </label>
            @empty
                <span class="text-xs text-slate-500">No active counters yet.</span>
            @endforelse
        </div>
        @if($displayUrl)
            <div class="flex items-center gap-2">
                <input type="text" readonly value="{{ $displayUrl }}" id="scoped-display-url"
                       class="flex-1 rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs font-mono text-slate-800">
                <button type="button"
                        onclick="navigator.clipboard?.writeText(document.getElementById('scoped-display-url').value)"
                        class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700 cursor-pointer">
                    Copy URL
                </button>
            </div>
        @else
            <p class="text-xs text-slate-500">Select one or more active counter codes above to generate a scoped TV display URL.</p>
        @endif
    </div>

    @if($releasingCounterId)
        <div class="bg-amber-50 border border-amber-300 rounded-xl p-4">
            <h3 class="text-sm font-semibold text-amber-950 mb-2">Release Abandoned Idle Counter</h3>
            <form wire:submit="confirmRelease" class="flex flex-wrap items-start gap-3">
                <div class="flex-1 min-w-[240px]">
                    <input type="text" wire:model="releaseReason" placeholder="Enter recovery reason (required)..." required
                           class="w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm focus:border-amber-600 focus:outline-none">
                    @error('releaseReason') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                </div>
                <button type="submit"
                        class="rounded-lg bg-amber-700 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-800 cursor-pointer">
                    Confirm Release
                </button>
                <button type="button" wire:click="cancelRelease"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                    Cancel
                </button>
            </form>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h2 class="text-base font-semibold text-slate-900 mb-4">
                {{ $editingId ? 'Edit Service Counter' : 'Add Service Counter' }}
            </h2>

            <form wire:submit="save" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Counter Code</label>
                    <input type="text" wire:model="code" maxlength="24" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase font-mono focus:border-teal-600 focus:outline-none">
                    <p class="mt-1 text-xs text-slate-500">Unique short code (e.g. C01, C05).</p>
                    @error('code') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Counter Name</label>
                    <input type="text" wire:model="name" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none">
                    @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Location</label>
                    <input type="text" wire:model="location"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none">
                    @error('location') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Eligible Services</label>
                    <div class="max-h-56 overflow-y-auto rounded-lg border border-slate-200 p-3 space-y-2 bg-slate-50">
                        @foreach($allServices as $svc)
                            <label class="flex items-center gap-2 text-sm text-slate-800">
                                <input type="checkbox" wire:model="service_ids" value="{{ $svc->id }}"
                                       class="rounded border-slate-300 text-teal-700">
                                <span class="font-mono text-xs font-bold text-teal-800">{{ $svc->token_prefix }}</span>
                                <span>{{ $svc->name }}</span>
                                <span class="text-xs text-slate-500">({{ $svc->category?->name }})</span>
                            </label>
                        @endforeach
                    </div>
                    @error('service_ids') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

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
                <input type="text" wire:model.live.debounce.250ms="search" placeholder="Search code, name, or location..."
                       class="w-full max-w-xs rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none">
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Code</th>
                            <th class="px-4 py-3 text-left font-semibold">Counter</th>
                            <th class="px-4 py-3 text-left font-semibold">Eligible Services</th>
                            <th class="px-4 py-3 text-left font-semibold">Session</th>
                            <th class="px-4 py-3 text-left font-semibold">Status</th>
                            <th class="px-4 py-3 text-right font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($counters as $counter)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-mono font-bold text-slate-900">{{ $counter->code }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ $counter->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $counter->location ?? '—' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse($counter->services as $svc)
                                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 text-xs font-mono">
                                                {{ $svc->token_prefix }}
                                            </span>
                                        @empty
                                            <span class="text-xs text-slate-400">None</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    @if($counter->is_open)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded bg-teal-100 text-teal-900 font-medium">
                                            Open ({{ $counter->operator?->username ?? '—' }})
                                        </span>
                                    @else
                                        <span class="text-slate-400">Closed</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $counter->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                        {{ $counter->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right space-x-2">
                                    <button type="button" wire:click="edit({{ $counter->id }})"
                                            class="text-teal-700 hover:text-teal-900 font-medium cursor-pointer">
                                        Edit
                                    </button>
                                    @if($counter->is_open && $counter->active_called_count === 0)
                                        <button type="button" wire:click="promptRelease({{ $counter->id }})"
                                                class="text-amber-700 hover:text-amber-900 font-medium cursor-pointer">
                                            Release
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-slate-500">No counters found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($counters->hasPages())
                <div class="p-4 border-t border-slate-200">
                    {{ $counters->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
