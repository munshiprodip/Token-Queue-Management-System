<div class="space-y-6 max-w-3xl">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Organization Settings</h1>
        <p class="text-sm text-slate-500">
            Configure hospital branding, logo, and contact details displayed across dashboards, kiosks, TV displays, reports, and thermal receipts.
        </p>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <form wire:submit="save" class="space-y-5">
            <div>
                <label for="organization_name" class="block text-sm font-medium text-slate-700 mb-1">
                    Organization Name <span class="text-rose-600">*</span>
                </label>
                <input id="organization_name" type="text" wire:model="organization_name" required maxlength="200"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-teal-600 focus:outline-none">
                @error('organization_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="subtitle" class="block text-sm font-medium text-slate-700 mb-1">Subtitle / Slogan</label>
                <input id="subtitle" type="text" wire:model="subtitle" maxlength="200"
                       placeholder="Optional hospital tagline or unit subtitle"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-teal-600 focus:outline-none">
                @error('subtitle') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="rounded-lg border border-slate-200 bg-slate-50 p-4 space-y-3">
                <div class="text-sm font-medium text-slate-800">Organization Logo</div>

                <div class="flex flex-wrap items-center gap-4">
                    <div class="w-20 h-20 rounded-xl border border-slate-300 bg-white flex items-center justify-center overflow-hidden p-1.5">
                        @if($logo && $logo->isPreviewable())
                            <img src="{{ $logo->temporaryUrl() }}" alt="New logo preview" class="max-w-full max-h-full object-contain">
                        @elseif($currentLogoUrl)
                            <img src="{{ $currentLogoUrl }}" alt="{{ $organization_name }} logo" class="max-w-full max-h-full object-contain">
                        @else
                            <span class="text-xl font-extrabold text-teal-800">{{ $org['initials'] }}</span>
                        @endif
                    </div>

                    <div class="flex-1 min-w-[220px] space-y-2">
                        <input type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp"
                               class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border file:border-slate-300 file:text-xs file:font-semibold file:bg-white file:text-slate-700 hover:file:bg-slate-100">
                        <p class="text-xs text-slate-500">PNG, JPG, JPEG, or WebP. Max 2 MB. Transparent backgrounds supported.</p>
                        @error('logo') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror

                        @if($currentLogoUrl)
                            <button type="button" wire:click="removeLogo" wire:loading.attr="disabled"
                                    class="text-xs font-semibold text-rose-700 hover:text-rose-900 underline cursor-pointer">
                                Remove Current Logo
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            <div>
                <label for="address" class="block text-sm font-medium text-slate-700 mb-1">Address</label>
                <input id="address" type="text" wire:model="address" maxlength="300"
                       placeholder="Optional hospital address"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-teal-600 focus:outline-none">
                @error('address') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="phone" class="block text-sm font-medium text-slate-700 mb-1">Phone / Hotline</label>
                    <input id="phone" type="text" wire:model="phone" maxlength="50"
                           placeholder="Optional phone or hotline"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-teal-600 focus:outline-none">
                    @error('phone') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="website" class="block text-sm font-medium text-slate-700 mb-1">Website</label>
                    <input id="website" type="url" wire:model="website" maxlength="255"
                           placeholder="https://example.org"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-teal-600 focus:outline-none">
                    @error('website') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" wire:loading.attr="disabled"
                        class="rounded-lg bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 disabled:opacity-50 cursor-pointer">
                    <span wire:loading.remove wire:target="save,logo">Save Settings</span>
                    <span wire:loading wire:target="save,logo">Saving...</span>
                </button>
            </div>
        </form>
    </div>
</div>
