<div class="space-y-6">
    @php
        $availableIcons = \App\Support\ServiceIcons::search($iconSearch);
    @endphp

    <x-ui.page-header section="Master Setup" title="Services" description="Configure token prefixes, display order, and medical icons for kiosk services.">
        <x-slot:actions>
            <x-ui.help-link chapter="services" />
            <x-ui.button wire:click="create">
                <x-ui.nav-icon name="plus" class="w-4 h-4" />
                <span>Add Service</span>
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
                    <input type="text" wire:model.live.debounce.250ms="search" placeholder="Search service or prefix..."
                           aria-label="Search service or prefix"
                           class="w-full rounded-xl border border-[#DCE5EC] bg-white pl-9 pr-3 py-2 text-sm text-[#0F172A] placeholder:text-[#64748B] focus:border-[#00796B] focus:outline-none">
                </div>

                <select wire:model.live="categoryFilter" aria-label="Filter by category"
                        class="rounded-xl border border-[#DCE5EC] bg-white px-3 py-2 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                    <option value="">All Categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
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
                <span class="font-medium">{{ $services->total() }} {{ Str::plural('record', $services->total()) }}</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#DCE5EC] text-sm">
                <thead class="bg-[#EFF3F8]/70 text-[#64748B]">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Icon</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Prefix</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Service</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Category</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Order</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DCE5EC] bg-white">
                    @forelse($services as $service)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-3.5">
                                <div class="w-10 h-10 rounded-xl bg-[#E2F5F1] text-[#00796B] flex items-center justify-center"
                                     title="{{ \App\Support\ServiceIcons::all()[$service->icon]['label'] ?? 'Default Medical Icon' }}">
                                    <x-service-icon :icon="$service->icon" class="w-5 h-5" />
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-[#00796B]/10 text-[#00534C] font-mono text-xs font-bold">
                                    {{ $service->token_prefix }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-[#0F172A]">{{ $service->name }}</td>
                            <td class="px-5 py-3.5">
                                <x-ui.badge variant="neutral">{{ $service->category?->name ?? '—' }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-3.5 text-[#64748B] tabular-nums">{{ $service->display_order }}</td>
                            <td class="px-5 py-3.5">
                                <x-ui.badge :variant="$service->is_active ? 'success' : 'neutral'">
                                    {{ $service->is_active ? 'Active' : 'Inactive' }}
                                </x-ui.badge>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <button type="button" wire:click="edit({{ $service->id }})"
                                        aria-label="Edit {{ $service->name }}"
                                        title="Edit service"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-[#DCE5EC] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#0F172A] hover:border-[#00796B] hover:text-[#00796B] transition cursor-pointer">
                                    <x-ui.nav-icon name="edit" class="w-3.5 h-3.5" />
                                    <span>Edit</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-ui.empty-state title="No services found" description="Add a service or adjust your category/status filters." icon="services" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($services->hasPages())
            <div class="px-5 py-3.5 border-t border-[#DCE5EC]">
                {{ $services->links() }}
            </div>
        @endif
    </x-ui.card>

    <x-ui.drawer :show="$showFormDrawer" :title="$editingId ? 'Edit Service' : 'Add Service'"
                 subtitle="Configure service details, prefix, and kiosk card icon." maxWidth="max-w-xl">
        <form wire:submit="save" class="space-y-5">
            <div>
                <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Category</label>
                <select wire:model="category_id" required
                        class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                    <option value="">Select category...</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}">
                            {{ $category->name }}{{ $category->is_active ? '' : ' (Inactive)' }}
                        </option>
                    @endforeach
                </select>
                @error('category_id') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Service Name</label>
                <input type="text" wire:model="name" required
                       class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                @error('name') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Token Prefix</label>
                    <input type="text" wire:model="token_prefix" maxlength="8" required
                           @disabled($prefixLocked)
                           placeholder="e.g. REG"
                           class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm font-mono uppercase focus:border-[#00796B] focus:outline-none disabled:bg-slate-100 disabled:text-[#64748B]">
                    @if($prefixLocked)
                        <p class="mt-1 text-xs text-[#D97706]">Prefix is locked after token issuance.</p>
                    @endif
                    @error('token_prefix') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Display Order</label>
                    <input type="number" wire:model="display_order" min="0" max="9999" required
                           class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                    @error('display_order') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="rounded-2xl border border-[#DCE5EC] bg-[#EFF3F8]/60 p-4 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <label class="text-sm font-semibold text-[#0F172A]">Service Icon</label>
                    @if($icon !== '')
                        <button type="button" wire:click="selectIcon('')"
                                class="text-xs font-semibold text-[#64748B] hover:text-[#DC2626] cursor-pointer">
                            Clear Icon
                        </button>
                    @endif
                </div>

                <input type="text" wire:model.live.debounce.150ms="iconSearch"
                       placeholder="Search icon (e.g. xray, ecg, lab)..."
                       aria-label="Search service icon"
                       class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3 py-2 text-xs text-[#0F172A] focus:border-[#00796B] focus:outline-none">

                <div class="grid grid-cols-4 gap-2 max-h-48 overflow-y-auto pr-1 admin-scrollbar">
                    @forelse($availableIcons as $iconKey => $meta)
                        <button type="button"
                                wire:click="selectIcon('{{ $iconKey }}')"
                                class="flex flex-col items-center justify-center gap-1 rounded-xl border p-2 text-center transition cursor-pointer {{ $icon === $iconKey ? 'border-[#00796B] bg-[#E2F5F1] text-[#00534C] ring-1 ring-[#00796B]' : 'border-[#DCE5EC] bg-white text-[#0F172A] hover:border-[#00796B]' }}">
                            <x-service-icon :icon="$iconKey" class="w-5 h-5" />
                            <span class="text-[10px] font-medium leading-tight truncate w-full">{{ $meta['label'] }}</span>
                        </button>
                    @empty
                        <div class="col-span-4 py-3 text-center text-xs text-[#64748B]">No matching icons.</div>
                    @endforelse
                </div>
                @error('icon') <p class="text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
            </div>

            <div class="rounded-xl border border-[#DCE5EC] bg-[#EFF3F8]/50 p-3.5">
                <x-ui.switch wire:model="is_active" label="Active Service" description="Inactive services cannot issue new tokens." />
                @error('is_active') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-[#DCE5EC]">
                <x-ui.button variant="secondary" wire:click="cancelEdit">Cancel</x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="save">{{ $editingId ? 'Update Service' : 'Create Service' }}</span>
                    <span wire:loading wire:target="save">Saving...</span>
                </x-ui.button>
            </div>
        </form>
    </x-ui.drawer>
</div>
