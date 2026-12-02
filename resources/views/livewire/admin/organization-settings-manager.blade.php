<div class="space-y-6">
    <x-ui.page-header section="Settings" title="Organization Settings" description="Configure hospital branding, logo, and contact details across dashboards, kiosks, TV displays, reports, and thermal receipts." />

    <form wire:submit="save" class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
        <div class="xl:col-span-2 space-y-6">
            {{-- Organization Identity --}}
            <x-ui.card>
                <x-slot:header>
                    <div>
                        <h2 class="text-base font-bold text-[#0F172A]">Organization Identity</h2>
                        <p class="text-xs text-[#64748B]">Primary name, subtitle, and official logo shown across the system.</p>
                    </div>
                </x-slot:header>

                <div class="space-y-5">
                    <div>
                        <label for="organization_name" class="block text-sm font-semibold text-[#0F172A] mb-1.5">
                            Organization Name <span class="text-[#DC2626]">*</span>
                        </label>
                        <input id="organization_name" type="text" wire:model.live.debounce.200ms="organization_name" required maxlength="200"
                               class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                        @error('organization_name') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="subtitle" class="block text-sm font-semibold text-[#0F172A] mb-1.5">Subtitle / Slogan</label>
                        <input id="subtitle" type="text" wire:model.live.debounce.200ms="subtitle" maxlength="200"
                               placeholder="Optional hospital tagline or unit subtitle"
                               class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                        @error('subtitle') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>

                    <div class="rounded-2xl border border-[#DCE5EC] bg-[#EFF3F8]/60 p-4 space-y-3">
                        <div class="text-sm font-semibold text-[#0F172A]">Organization Logo</div>

                        <div class="flex flex-wrap items-center gap-4">
                            <div class="w-20 h-20 rounded-2xl border border-[#DCE5EC] bg-white flex items-center justify-center overflow-hidden p-1.5">
                                @if($logo && $logo->isPreviewable())
                                    <img src="{{ $logo->temporaryUrl() }}" alt="New logo preview" class="max-w-full max-h-full object-contain">
                                @elseif($currentLogoUrl)
                                    <img src="{{ $currentLogoUrl }}" alt="{{ $organization_name }} logo" class="max-w-full max-h-full object-contain">
                                @else
                                    <span class="text-xl font-extrabold text-[#00796B]">{{ $org['initials'] }}</span>
                                @endif
                            </div>

                            <div class="flex-1 min-w-[220px] space-y-2">
                                <input type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp"
                                       class="block w-full text-xs text-[#64748B] file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border file:border-[#DCE5EC] file:text-xs file:font-semibold file:bg-white file:text-[#0F172A] hover:file:bg-slate-50 cursor-pointer">
                                <p class="text-xs text-[#64748B]">PNG, JPG, JPEG, or WebP. Max 2 MB. Transparent backgrounds supported.</p>
                                @error('logo') <p class="text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror

                                @if($currentLogoUrl)
                                    <button type="button" wire:click="removeLogo" wire:loading.attr="disabled"
                                            class="text-xs font-semibold text-[#DC2626] hover:underline cursor-pointer">
                                        Remove Current Logo
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </x-ui.card>

            {{-- Contact Information --}}
            <x-ui.card>
                <x-slot:header>
                    <div>
                        <h2 class="text-base font-bold text-[#0F172A]">Contact &amp; Location</h2>
                        <p class="text-xs text-[#64748B]">Optional address, hotline, and website printed on thermal receipts.</p>
                    </div>
                </x-slot:header>

                <div class="space-y-4">
                    <div>
                        <label for="address" class="block text-sm font-semibold text-[#0F172A] mb-1.5">Address</label>
                        <input id="address" type="text" wire:model.live.debounce.200ms="address" maxlength="300"
                               placeholder="Optional hospital address"
                               class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                        @error('address') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="phone" class="block text-sm font-semibold text-[#0F172A] mb-1.5">Phone / Hotline</label>
                            <input id="phone" type="text" wire:model.live.debounce.200ms="phone" maxlength="50"
                                   placeholder="Optional phone or hotline"
                                   class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                            @error('phone') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="website" class="block text-sm font-semibold text-[#0F172A] mb-1.5">Website</label>
                            <input id="website" type="url" wire:model.live.debounce.200ms="website" maxlength="255"
                                   placeholder="https://example.org"
                                   class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                            @error('website') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <x-slot:footer>
                    <div class="flex items-center justify-end">
                        <x-ui.button type="submit" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="save,logo">Save Settings</span>
                            <span wire:loading wire:target="save,logo">Saving...</span>
                        </x-ui.button>
                    </div>
                </x-slot:footer>
            </x-ui.card>
        </div>

        {{-- Live Branding Preview --}}
        <x-ui.card>
            <x-slot:header>
                <div>
                    <h2 class="text-base font-bold text-[#0F172A]">Branding Preview</h2>
                    <p class="text-xs text-[#64748B]">Live header preview as seen by staff and visitors.</p>
                </div>
            </x-slot:header>

            <div class="rounded-2xl border border-[#DCE5EC] bg-[#EFF3F8]/70 p-4 space-y-3">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl border border-[#DCE5EC] bg-white flex items-center justify-center overflow-hidden p-1 flex-shrink-0">
                        @if($logo && $logo->isPreviewable())
                            <img src="{{ $logo->temporaryUrl() }}" alt="Preview" class="max-w-full max-h-full object-contain">
                        @elseif($currentLogoUrl)
                            <img src="{{ $currentLogoUrl }}" alt="Preview" class="max-w-full max-h-full object-contain">
                        @else
                            <span class="text-sm font-extrabold text-[#00796B]">{{ $org['initials'] }}</span>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <div class="text-sm font-bold text-[#0F172A] break-words">{{ $organization_name ?: 'Organization Name' }}</div>
                        @if($subtitle)
                            <div class="text-xs text-[#64748B] break-words">{{ $subtitle }}</div>
                        @endif
                    </div>
                </div>

                @if($address || $phone || $website)
                    <div class="pt-3 border-t border-[#DCE5EC] space-y-1 text-xs text-[#64748B]">
                        @if($address) <div>{{ $address }}</div> @endif
                        @if($phone) <div>Tel: {{ $phone }}</div> @endif
                        @if($website) <div class="text-[#00796B] truncate">{{ $website }}</div> @endif
                    </div>
                @endif
            </div>
        </x-ui.card>
    </form>
</div>
