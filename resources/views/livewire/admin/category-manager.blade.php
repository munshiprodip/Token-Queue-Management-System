<div class="space-y-6">
    <x-ui.page-header section="Master Setup" title="Service Categories" description="Group hospital services into clean operational departments.">
        <x-slot:actions>
            <x-ui.button wire:click="create">
                <x-ui.nav-icon name="plus" class="w-4 h-4" />
                <span>Add Category</span>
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
                    <input type="text" wire:model.live.debounce.250ms="search" placeholder="Search categories..."
                           aria-label="Search categories"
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
                <span class="font-medium">{{ $categories->total() }} {{ Str::plural('record', $categories->total()) }}</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#DCE5EC] text-sm">
                <thead class="bg-[#EFF3F8]/70 text-[#64748B]">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Category Name</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Order</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Services</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DCE5EC] bg-white">
                    @forelse($categories as $category)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-3.5 font-semibold text-[#0F172A]">{{ $category->name }}</td>
                            <td class="px-5 py-3.5 text-[#64748B] tabular-nums">{{ $category->display_order }}</td>
                            <td class="px-5 py-3.5">
                                <x-ui.badge variant="info">{{ $category->services_count }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-3.5">
                                <x-ui.badge :variant="$category->is_active ? 'success' : 'neutral'">
                                    {{ $category->is_active ? 'Active' : 'Inactive' }}
                                </x-ui.badge>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <button type="button" wire:click="edit({{ $category->id }})"
                                        aria-label="Edit {{ $category->name }}"
                                        title="Edit category"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-[#DCE5EC] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#0F172A] hover:border-[#00796B] hover:text-[#00796B] transition cursor-pointer">
                                    <x-ui.nav-icon name="edit" class="w-3.5 h-3.5" />
                                    <span>Edit</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-ui.empty-state title="No service categories found" description="Create your first service category or adjust your search filter." icon="categories" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($categories->hasPages())
            <div class="px-5 py-3.5 border-t border-[#DCE5EC]">
                {{ $categories->links() }}
            </div>
        @endif
    </x-ui.card>

    <x-ui.drawer :show="$showFormDrawer" :title="$editingId ? 'Edit Service Category' : 'Add Service Category'"
                 subtitle="Categories organize services on the admin console and reports.">
        <form wire:submit="save" class="space-y-5">
            <div>
                <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Category Name</label>
                <input type="text" wire:model="name" required
                       class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                @error('name') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Display Order</label>
                <input type="number" wire:model="display_order" min="0" max="9999" required
                       class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                @error('display_order') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
            </div>

            <div class="rounded-xl border border-[#DCE5EC] bg-[#EFF3F8]/50 p-3.5">
                <x-ui.switch wire:model="is_active" label="Active Category" description="Inactive categories hide their services from kiosks." />
                @error('is_active') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-[#DCE5EC]">
                <x-ui.button variant="secondary" wire:click="cancelEdit">Cancel</x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="save">{{ $editingId ? 'Update Category' : 'Create Category' }}</span>
                    <span wire:loading wire:target="save">Saving...</span>
                </x-ui.button>
            </div>
        </form>
    </x-ui.drawer>
</div>
