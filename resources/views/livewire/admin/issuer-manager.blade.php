<div class="space-y-6">
    <x-ui.page-header section="Master Setup" title="Token Issuers" description="Manage self-service kiosks, service mappings, cutoff rules, and working hours.">
        <x-slot:actions>
            <x-ui.help-link chapter="token-issuers" />
            <x-ui.button wire:click="create">
                <x-ui.nav-icon name="plus" class="w-4 h-4" />
                <span>Add Token Issuer</span>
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
                    <input type="text" wire:model.live.debounce.250ms="search" placeholder="Search issuer, slug, or location..."
                           aria-label="Search issuer"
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
                <span class="font-medium">{{ $issuers->total() }} {{ Str::plural('record', $issuers->total()) }}</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#DCE5EC] text-sm">
                <thead class="bg-[#EFF3F8]/70 text-[#64748B]">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Issuer</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Location</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Assigned Services</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Cutoff</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Working Hours</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DCE5EC] bg-white">
                    @forelse($issuers as $issuer)
                        @php $kioskUrl = url('/kiosk/'.$issuer->slug); @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-[#0F172A]">{{ $issuer->name }}</div>
                                <div class="text-xs font-mono text-[#00796B]">/kiosk/{{ $issuer->slug }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-[#64748B]">{{ $issuer->location ?: '—' }}</td>
                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse($issuer->services as $svc)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#E2F5F1] text-[#00534C] text-xs font-semibold">
                                            {{ $svc->token_prefix }}
                                        </span>
                                    @empty
                                        <span class="text-xs text-[#64748B]">None assigned</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-xs font-semibold text-[#0F172A] tabular-nums">
                                {{ \App\Support\TqmsTime::formatTime12h($issuer->token_cutoff_time ?? '06:00:00') }}
                            </td>
                            <td class="px-5 py-3.5 text-xs text-[#64748B]">
                                {{ \App\Support\IssuerSchedule::workingHoursLabel($issuer) }}
                            </td>
                            <td class="px-5 py-3.5">
                                <x-ui.badge :variant="$issuer->is_active ? 'success' : 'neutral'">
                                    {{ $issuer->is_active ? 'Active' : 'Inactive' }}
                                </x-ui.badge>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5" x-data="{ copied: false }">
                                    <button type="button"
                                            x-on:click="navigator.clipboard?.writeText('{{ $kioskUrl }}'); copied = true; setTimeout(() => copied = false, 1500)"
                                            aria-label="Copy kiosk URL for {{ $issuer->name }}"
                                            title="Copy Kiosk URL"
                                            class="inline-flex items-center gap-1 rounded-lg border border-[#DCE5EC] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#64748B] hover:border-[#00796B] hover:text-[#00796B] transition cursor-pointer">
                                        <x-ui.nav-icon name="copy" class="w-3.5 h-3.5" />
                                        <span x-text="copied ? 'Copied' : 'Copy'"></span>
                                    </button>

                                    <a href="{{ $kioskUrl }}" target="_blank" rel="noopener noreferrer"
                                       aria-label="Open kiosk for {{ $issuer->name }}"
                                       title="Open Kiosk"
                                       class="inline-flex items-center gap-1 rounded-lg border border-[#DCE5EC] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#00796B] hover:bg-[#E2F5F1] transition">
                                        <x-ui.nav-icon name="external-link" class="w-3.5 h-3.5" />
                                        <span>Open</span>
                                    </a>

                                    <button type="button" wire:click="edit({{ $issuer->id }})"
                                            aria-label="Edit {{ $issuer->name }}"
                                            title="Edit Token Issuer"
                                            class="inline-flex items-center gap-1 rounded-lg border border-[#DCE5EC] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#0F172A] hover:border-[#00796B] hover:text-[#00796B] transition cursor-pointer">
                                        <x-ui.nav-icon name="edit" class="w-3.5 h-3.5" />
                                        <span>Edit</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-ui.empty-state title="No token issuers found" description="Create a token issuer kiosk or adjust your search filter." icon="issuers" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($issuers->hasPages())
            <div class="px-5 py-3.5 border-t border-[#DCE5EC]">
                {{ $issuers->links() }}
            </div>
        @endif
    </x-ui.card>

    <x-ui.drawer :show="$showFormDrawer" :title="$editingId ? 'Edit Token Issuer' : 'Add Token Issuer'"
                 subtitle="Configure kiosk identity, service mappings, date cutoff, and operating hours." maxWidth="max-w-2xl">
        <form wire:submit="save" class="space-y-6">
            {{-- Section 1: General Information --}}
            <div class="space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-[#64748B]">General Information</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Issuer Name</label>
                        <input type="text" wire:model.live="name" required
                               class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                        @error('name') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Kiosk URL Slug</label>
                        <input type="text" wire:model="slug" required placeholder="e.g. opd"
                               class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm font-mono lowercase focus:border-[#00796B] focus:outline-none">
                        <p class="mt-1 text-xs text-[#64748B]">URL: {{ url('/kiosk/'.($slug ?: 'slug')) }}</p>
                        @error('slug') <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Location (optional)</label>
                    <input type="text" wire:model="location" placeholder="e.g. Ground Floor OPD Lobby"
                           class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                    @error('location') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Section 2: Service Assignment --}}
            <div class="space-y-2.5 pt-4 border-t border-[#DCE5EC]">
                <h3 class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Service Assignment</h3>
                <div class="max-h-48 overflow-y-auto rounded-xl border border-[#DCE5EC] divide-y divide-[#DCE5EC] admin-scrollbar">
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

            {{-- Section 3: Token Date Configuration --}}
            <div class="space-y-3 pt-4 border-t border-[#DCE5EC]">
                <h3 class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Token Date Configuration</h3>
                <div>
                    <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Token Service Date Cutoff Time (Asia/Dhaka)</label>
                    <input type="time" wire:model="token_cutoff_time" required
                           class="w-full sm:w-56 rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                    <p class="mt-1 text-xs text-[#64748B]">Tokens issued at or after this time receive tomorrow's service date.</p>
                    @error('token_cutoff_time') <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Section 4: Working Hours & Status --}}
            <div class="space-y-4 pt-4 border-t border-[#DCE5EC]">
                <h3 class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Working Hours &amp; Status</h3>

                <div class="rounded-xl border border-[#DCE5EC] bg-[#EFF3F8]/50 p-3.5">
                    <x-ui.switch wire:model.live="is_24_hours" label="24 Hours Open" description="Allow token issuing around the clock without start/end restriction." />
                </div>

                @if(! $is_24_hours)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Working Start Time</label>
                            <input type="time" wire:model="work_start_time" required
                                   class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm focus:border-[#00796B] focus:outline-none">
                            @error('work_start_time') <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Working End Time</label>
                            <input type="time" wire:model="work_end_time" required
                                   class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm focus:border-[#00796B] focus:outline-none">
                            @error('work_end_time') <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endif

                <div class="rounded-xl border border-[#DCE5EC] bg-[#EFF3F8]/50 p-3.5">
                    <x-ui.switch wire:model="is_active" label="Active Kiosk" description="Inactive kiosks cannot accept taps or issue tokens." />
                    @error('is_active') <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-[#DCE5EC]">
                <x-ui.button variant="secondary" wire:click="cancelEdit">Cancel</x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="save">{{ $editingId ? 'Update Token Issuer' : 'Create Token Issuer' }}</span>
                    <span wire:loading wire:target="save">Saving...</span>
                </x-ui.button>
            </div>
        </form>
    </x-ui.drawer>
</div>
