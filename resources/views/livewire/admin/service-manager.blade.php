<div class="space-y-6">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Services</h1>
        <p class="text-sm text-slate-500">Configure queue services, unique token prefixes (immutable after first issue), and kiosk medical icons.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h2 class="text-base font-semibold text-slate-900 mb-4">
                {{ $editingId ? 'Edit Service' : 'Add Service' }}
            </h2>

            <form wire:submit="save" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Category</label>
                    <select wire:model="category_id" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none">
                        <option value="">Select category...</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">
                                {{ $category->name }}{{ $category->is_active ? '' : ' (Inactive)' }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Service Name</label>
                    <input type="text" wire:model="name" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none">
                    @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Token Prefix</label>
                    <input type="text" wire:model="token_prefix" maxlength="8" required
                           @if($prefixLocked) disabled @endif
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase font-mono focus:border-teal-600 focus:outline-none disabled:bg-slate-100 disabled:text-slate-500">
                    @if($prefixLocked)
                        <p class="mt-1 text-xs text-amber-700">Prefix is locked because tokens have already been issued.</p>
                    @else
                        <p class="mt-1 text-xs text-slate-500">1–8 uppercase letters/digits (e.g. REG, XR).</p>
                    @endif
                    @error('token_prefix') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Service Icon (Optional)</label>
                    <input type="text" wire:model.live.debounce.200ms="iconSearch" placeholder="Search icons (e.g. ecg, xray, lab)..."
                           class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs mb-2 focus:border-teal-600 focus:outline-none">

                    <div class="grid grid-cols-4 gap-2 max-h-44 overflow-y-auto rounded-lg border border-slate-200 bg-slate-50 p-2">
                        @foreach($availableIcons as $iKey => $iMeta)
                            @php $isIconSelected = ($icon === $iKey) || ($icon === '' && $iKey === 'medical'); @endphp
                            <button type="button"
                                    wire:click="selectIcon('{{ $iKey === 'medical' ? '' : $iKey }}')"
                                    title="{{ $iMeta['label'] }}"
                                    class="flex flex-col items-center justify-center p-2 rounded-lg border text-center cursor-pointer transition {{ $isIconSelected ? 'border-teal-700 bg-teal-50 text-teal-800 ring-1 ring-teal-700' : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300' }}">
                                <x-service-icon :icon="$iKey" class="w-5 h-5" />
                                <span class="mt-1 text-[10px] leading-tight truncate w-full">{{ $iKey }}</span>
                            </button>
                        @endforeach
                    </div>
                    @error('icon') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Display Order</label>
                    <input type="number" wire:model="display_order" min="0" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none">
                    @error('display_order') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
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
                <input type="text" wire:model.live.debounce.250ms="search" placeholder="Search services or prefix..."
                       class="w-full max-w-xs rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none">
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Icon</th>
                            <th class="px-4 py-3 text-left font-semibold">Prefix</th>
                            <th class="px-4 py-3 text-left font-semibold">Service</th>
                            <th class="px-4 py-3 text-left font-semibold">Category</th>
                            <th class="px-4 py-3 text-left font-semibold">Order</th>
                            <th class="px-4 py-3 text-left font-semibold">Status</th>
                            <th class="px-4 py-3 text-right font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($services as $svc)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <div class="w-8 h-8 rounded-lg bg-[#E2F5F1] text-[#006B5C] flex items-center justify-center">
                                        <x-service-icon :icon="$svc->icon" class="w-4 h-4" />
                                    </div>
                                </td>
                                <td class="px-4 py-3 font-mono font-bold text-teal-800">{{ $svc->token_prefix }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $svc->name }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $svc->category?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $svc->display_order }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $svc->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                        {{ $svc->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <button type="button" wire:click="edit({{ $svc->id }})"
                                            class="text-teal-700 hover:text-teal-900 font-medium cursor-pointer">
                                        Edit
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-slate-500">No services found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($services->hasPages())
                <div class="p-4 border-t border-slate-200">
                    {{ $services->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
