<div class="space-y-6">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Token Issuers (Kiosk Points)</h1>
        <p class="text-sm text-slate-500">Configure physical self-service kiosk points, unique kiosk URLs, cutoff times, working hours, and assigned services.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h2 class="text-base font-semibold text-slate-900 mb-4">
                {{ $editingId ? 'Edit Token Issuer' : 'Add Token Issuer' }}
            </h2>

            <form wire:submit="save" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Issuer Name</label>
                    <input type="text" wire:model.live.debounce.300ms="name" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none">
                    @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Unique Kiosk URL Slug</label>
                    <input type="text" wire:model.live.debounce.200ms="slug" required
                           placeholder="e.g. opd, ipd, imaging"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono lowercase focus:border-teal-600 focus:outline-none">
                    @if($slug !== '')
                        <p class="mt-1 text-xs text-slate-500 break-all">
                            Kiosk URL: <span class="font-mono text-teal-800">{{ url('/kiosk/'.$slug) }}</span>
                        </p>
                    @else
                        <p class="mt-1 text-xs text-slate-500">Lowercase letters, numbers, and hyphens only.</p>
                    @endif
                    @error('slug') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Location</label>
                    <input type="text" wire:model="location"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none">
                    @error('location') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 space-y-3">
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-600">Advance Cutoff &amp; Working Hours (Asia/Dhaka)</div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Token Date Cutoff Time</label>
                        <input type="time" wire:model="token_cutoff_time" required
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-teal-600 focus:outline-none">
                        <p class="mt-1 text-[11px] text-slate-500">At or after this time, tokens are issued for tomorrow's service date (default 06:00 AM).</p>
                        @error('token_cutoff_time') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <label class="inline-flex items-center gap-2 text-sm text-slate-800">
                        <input type="checkbox" wire:model.live="is_24_hours" class="rounded border-slate-300 text-teal-700">
                        <span>24-Hour Operation</span>
                    </label>

                    @if(! $is_24_hours)
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Work Start Time</label>
                                <input type="time" wire:model="work_start_time" required
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-teal-600 focus:outline-none">
                                @error('work_start_time') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1">Work End Time</label>
                                <input type="time" wire:model="work_end_time" required
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-teal-600 focus:outline-none">
                                @error('work_end_time') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <p class="text-[11px] text-slate-500">Opening time is inclusive; closing time is exclusive. Overnight hours (e.g. 20:00 to 04:00) are supported.</p>
                    @endif
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Assigned Services</label>
                    <div class="max-h-48 overflow-y-auto rounded-lg border border-slate-200 p-3 space-y-2 bg-slate-50">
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
                <input type="text" wire:model.live.debounce.250ms="search" placeholder="Search issuers, slug, or location..."
                       class="w-full max-w-xs rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none">
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Issuer &amp; Kiosk URL</th>
                            <th class="px-4 py-3 text-left font-semibold">Schedule (Dhaka)</th>
                            <th class="px-4 py-3 text-left font-semibold">Assigned Services</th>
                            <th class="px-4 py-3 text-left font-semibold">Status</th>
                            <th class="px-4 py-3 text-right font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($issuers as $issuer)
                            @php $kioskUrl = url('/kiosk/'.$issuer->slug); @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ $issuer->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $issuer->location ?? '—' }}</div>
                                    <div class="mt-1 flex flex-wrap items-center gap-2">
                                        <code class="text-xs font-mono text-teal-800 bg-teal-50 px-1.5 py-0.5 rounded">/kiosk/{{ $issuer->slug }}</code>
                                        <button type="button"
                                                onclick="navigator.clipboard?.writeText(@js($kioskUrl))"
                                                class="text-xs font-medium text-slate-600 hover:text-slate-900 underline cursor-pointer">
                                            Copy URL
                                        </button>
                                        <a href="{{ $kioskUrl }}" target="_blank"
                                           class="text-xs font-semibold text-teal-700 hover:text-teal-900 underline">
                                            Open Kiosk
                                        </a>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700">
                                    <div>Cutoff: <strong>{{ \App\Support\TqmsTime::formatTime12h($issuer->token_cutoff_time) }}</strong></div>
                                    <div class="text-slate-500">Hours: {{ \App\Support\IssuerSchedule::workingHoursLabel($issuer) }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse($issuer->services as $svc)
                                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 text-xs font-mono">
                                                {{ $svc->token_prefix }}
                                            </span>
                                        @empty
                                            <span class="text-xs text-slate-400">None</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $issuer->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                        {{ $issuer->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button type="button" wire:click="edit({{ $issuer->id }})"
                                            class="text-teal-700 hover:text-teal-900 font-medium cursor-pointer">
                                        Edit
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-500">No token issuers found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($issuers->hasPages())
                <div class="p-4 border-t border-slate-200">
                    {{ $issuers->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
