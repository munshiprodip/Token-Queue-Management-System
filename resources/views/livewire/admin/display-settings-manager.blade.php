<div class="space-y-6">
    @php
        $todayDhaka = \App\Support\TqmsTime::todayDate();
        $counterMap = $counters->keyBy('id');
    @endphp

    <x-ui.page-header section="Settings" title="Display & Advertisement Settings"
                      description="Configure split-screen queue display layout and manage promotional image/video playlists.">
        <x-slot:actions>
            <x-ui.help-link chapter="advertisement-media" />
            <x-ui.button wire:click="createMedia">
                <x-ui.nav-icon name="plus" class="w-4 h-4" />
                <span>Upload Media</span>
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    {{-- Section 1: Display Configuration + Layout Preview --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
        <form wire:submit="saveSettings" class="xl:col-span-2">
            <x-ui.card>
                <x-slot:header>
                    <div>
                        <h2 class="text-base font-bold text-[#0F172A]">Display Configuration</h2>
                        <p class="text-xs text-[#64748B]">Control split-screen position, area ratio, media fit, transitions, and video audio.</p>
                    </div>
                </x-slot:header>

                <div class="space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="rounded-2xl border border-[#DCE5EC] bg-[#EFF3F8]/60 p-4">
                            <x-ui.switch wire:model.live="enabled"
                                         label="Enable Advertisement Display"
                                         description="Show eligible media alongside the live queue." />
                        </div>

                        <div class="rounded-2xl border border-[#DCE5EC] bg-[#EFF3F8]/60 p-4">
                            <x-ui.switch wire:model.live="video_audio_enabled"
                                         label="Enable Video Audio"
                                         description="Automatically muted during patient token announcements." />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div>
                            <label for="ad_position" class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">
                                Advertisement Position
                            </label>
                            <select id="ad_position" wire:model.live="position"
                                    class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                                <option value="right">Right</option>
                                <option value="left">Left</option>
                                <option value="bottom">Bottom</option>
                            </select>
                            @error('position') <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="ad_area_percent" class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">
                                Advertisement Area (<span class="font-mono text-[#0F172A]">{{ $area_percent }}%</span>)
                            </label>
                            <input id="ad_area_percent" type="number" wire:model.live="area_percent" min="25" max="65" step="5"
                                   class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm focus:border-[#00796B] focus:outline-none">
                            <p class="mt-1 text-[11px] text-[#64748B]">Bounded 25%–65% so queue tokens stay readable.</p>
                            @error('area_percent') <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="ad_default_duration" class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">
                                Default Image Duration (sec)
                            </label>
                            <input id="ad_default_duration" type="number" wire:model.live="default_duration" min="3" max="300"
                                   class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm focus:border-[#00796B] focus:outline-none">
                            @error('default_duration') <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="ad_media_fit" class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">
                                Media Fit
                            </label>
                            <select id="ad_media_fit" wire:model.live="media_fit"
                                    class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                                <option value="contain">Contain (Full frame, no crop)</option>
                                <option value="cover">Cover (Fill area)</option>
                            </select>
                            @error('media_fit') <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="ad_transition" class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">
                                Transition
                            </label>
                            <select id="ad_transition" wire:model.live="transition"
                                    class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                                <option value="fade">Fade</option>
                                <option value="none">None (Instant)</option>
                            </select>
                            @error('transition') <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <x-slot:footer>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <x-ui.button variant="secondary" wire:click="resetSettingsDefaults" wire:loading.attr="disabled">
                            Reset Defaults
                        </x-ui.button>
                        <x-ui.button type="submit" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="saveSettings">Save Configuration</span>
                            <span wire:loading wire:target="saveSettings">Saving...</span>
                        </x-ui.button>
                    </div>
                </x-slot:footer>
            </x-ui.card>
        </form>

        {{-- Live Layout Preview --}}
        <x-ui.card>
            <x-slot:header>
                <div>
                    <h2 class="text-base font-bold text-[#0F172A]">Layout Preview</h2>
                    <p class="text-xs text-[#64748B]">Approximate split-screen proportions on TV displays.</p>
                </div>
                <x-ui.badge :variant="$enabled ? 'success' : 'neutral'">
                    {{ $enabled ? 'Ads Enabled' : 'Full-Width Queue' }}
                </x-ui.badge>
            </x-slot:header>

            <div class="rounded-2xl bg-slate-950 p-3 text-white h-52 flex gap-2
                        {{ $enabled && $position === 'bottom' ? 'flex-col' : 'flex-row' }}
                        {{ $enabled && $position === 'left' ? 'flex-row-reverse' : '' }}">
                <div class="rounded-xl border border-slate-800 bg-slate-900 p-3 flex flex-col justify-between"
                     style="{{ ! $enabled ? 'width: 100%; height: 100%;' : ($position === 'bottom' ? 'height: '.(100 - $area_percent).'%; width: 100%;' : 'width: '.(100 - $area_percent).'%; height: 100%;') }}">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-teal-400">Queue Area ({{ $enabled ? (100 - $area_percent) : 100 }}%)</div>
                    <div class="text-xl font-black font-mono text-white">REG-005</div>
                    <div class="text-[10px] text-slate-400">Counter C01 &middot; Scoped List</div>
                </div>

                @if($enabled)
                    <div class="rounded-xl border border-teal-700/60 bg-slate-900/80 p-3 flex flex-col justify-between"
                         style="{{ $position === 'bottom' ? 'height: '.$area_percent.'%; width: 100%;' : 'width: '.$area_percent.'%; height: 100%;' }}">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-amber-400">Ad Area ({{ $area_percent }}%)</div>
                        <div class="text-xs text-slate-300 font-medium capitalize">{{ $media_fit }} &middot; {{ $transition }}</div>
                        <div class="text-[10px] text-slate-400">{{ $video_audio_enabled ? 'Video Audio On (Voice Priority)' : 'Video Muted' }}</div>
                    </div>
                @endif
            </div>
        </x-ui.card>
    </div>

    {{-- Section 2: Media Playlist --}}
    <x-ui.card :padding="false">
        <x-slot:header>
            <div>
                <h2 class="text-base font-bold text-[#0F172A]">Media Playlist</h2>
                <p class="text-xs text-[#64748B]">Ordered images (JPG, PNG, WebP up to {{ $maxImageMb }} MB) and videos (MP4, WebM up to {{ $maxVideoMb }} MB).</p>
            </div>
            <span class="text-xs font-semibold text-[#64748B]">{{ $mediaItems->count() }} {{ Str::plural('item', $mediaItems->count()) }}</span>
        </x-slot:header>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#DCE5EC] text-sm">
                <thead class="bg-[#EFF3F8]/70 text-[#64748B]">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Order</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Preview</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Title &amp; Type</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Duration</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Counter Scope</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Schedule</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DCE5EC] bg-white">
                    @forelse($mediaItems as $idx => $item)
                        @php
                            $isExpired = $item->end_date && $item->end_date->toDateString() < $todayDhaka;
                            $isUpcoming = $item->start_date && $item->start_date->toDateString() > $todayDhaka;
                            $scopeIds = is_array($item->counter_scope) ? $item->counter_scope : [];
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <span class="font-mono text-xs font-bold text-[#0F172A] w-6">{{ $item->display_order }}</span>
                                    <button type="button" wire:click="moveMedia({{ $item->id }}, 'up')"
                                            @disabled($idx === 0)
                                            aria-label="Move {{ $item->title }} up"
                                            title="Move Up"
                                            class="rounded border border-[#DCE5EC] px-1.5 py-0.5 text-xs text-[#64748B] hover:border-[#00796B] hover:text-[#00796B] disabled:opacity-30 cursor-pointer">
                                        &uarr;
                                    </button>
                                    <button type="button" wire:click="moveMedia({{ $item->id }}, 'down')"
                                            @disabled($idx === $mediaItems->count() - 1)
                                            aria-label="Move {{ $item->title }} down"
                                            title="Move Down"
                                            class="rounded border border-[#DCE5EC] px-1.5 py-0.5 text-xs text-[#64748B] hover:border-[#00796B] hover:text-[#00796B] disabled:opacity-30 cursor-pointer">
                                        &darr;
                                    </button>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                @if($item->media_type === 'image')
                                    <img src="{{ $item->public_url }}" alt="{{ $item->title }}"
                                         class="w-16 h-10 rounded-lg border border-[#DCE5EC] object-cover bg-slate-100">
                                @else
                                    <div class="w-16 h-10 rounded-lg border border-[#DCE5EC] bg-slate-900 text-teal-400 flex items-center justify-center text-[10px] font-bold uppercase">
                                        Video
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-semibold text-[#0F172A]">{{ $item->title }}</div>
                                <div class="mt-0.5">
                                    <x-ui.badge :variant="$item->media_type === 'video' ? 'info' : 'teal'">
                                        {{ strtoupper($item->media_type) }}
                                    </x-ui.badge>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-xs text-[#64748B] tabular-nums">
                                {{ $item->media_type === 'image' ? ($item->duration_seconds ?? $default_duration).'s' : 'Until video ends' }}
                            </td>
                            <td class="px-4 py-3.5">
                                @if($scopeIds === [])
                                    <x-ui.badge variant="neutral">All Displays</x-ui.badge>
                                @else
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($scopeIds as $cid)
                                            @if($counterMap->has($cid))
                                                <span class="px-2 py-0.5 rounded bg-[#E2F5F1] text-[#00534C] font-mono text-[11px] font-bold">
                                                    {{ $counterMap->get($cid)->code }}
                                                </span>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs text-[#64748B]">
                                @if($item->start_date || $item->end_date)
                                    <div class="font-mono">
                                        {{ $item->start_date?->toDateString() ?? 'Any' }} &rarr; {{ $item->end_date?->toDateString() ?? 'Any' }}
                                    </div>
                                    @if($isExpired)
                                        <x-ui.badge variant="danger" class="mt-1">Expired</x-ui.badge>
                                    @elseif($isUpcoming)
                                        <x-ui.badge variant="warning" class="mt-1">Scheduled</x-ui.badge>
                                    @endif
                                @else
                                    <span>Always Active</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <button type="button" wire:click="toggleMediaActive({{ $item->id }})"
                                        class="cursor-pointer" title="Toggle Active Status">
                                    <x-ui.badge :variant="$item->is_active ? 'success' : 'neutral'">
                                        {{ $item->is_active ? 'Active' : 'Inactive' }}
                                    </x-ui.badge>
                                </button>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1.5">
                                <button type="button" wire:click="editMedia({{ $item->id }})"
                                        aria-label="Edit {{ $item->title }}"
                                        class="inline-flex items-center gap-1 rounded-lg border border-[#DCE5EC] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#0F172A] hover:border-[#00796B] hover:text-[#00796B] cursor-pointer">
                                    <x-ui.nav-icon name="edit" class="w-3.5 h-3.5" />
                                    <span>Edit</span>
                                </button>
                                <button type="button" wire:click="promptDeleteMedia({{ $item->id }})"
                                        aria-label="Remove {{ $item->title }}"
                                        class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-[#DC2626] hover:bg-rose-100 cursor-pointer">
                                    Remove
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-ui.empty-state title="No advertisement media uploaded" description="Upload images or videos to build your hospital signage playlist." icon="counters" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

    {{-- Upload / Edit Media Drawer --}}
    <x-ui.drawer :show="$showMediaDrawer" :title="$editingMediaId ? 'Edit Advertisement Media' : 'Upload Advertisement Media'"
                 subtitle="Configure media file, playback duration, counter scope, and optional schedule."
                 maxWidth="max-w-xl" closeAction="cancelMediaEdit">
        <form wire:submit="saveMedia" class="space-y-5">
            <div>
                <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Title</label>
                <input type="text" wire:model="title" required maxlength="150" placeholder="e.g. Cardiology OPD Awareness"
                       class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                @error('title') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Media Type</label>
                    <select wire:model.live="media_type"
                            class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                        <option value="image">Image (JPG, PNG, WebP)</option>
                        <option value="video">Video (MP4, WebM)</option>
                    </select>
                    @error('media_type') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Display Order</label>
                    <input type="number" wire:model="display_order" min="0" max="9999" required
                           class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm focus:border-[#00796B] focus:outline-none">
                    @error('display_order') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="rounded-2xl border border-[#DCE5EC] bg-[#EFF3F8]/60 p-4 space-y-2">
                <label class="block text-sm font-semibold text-[#0F172A]">
                    {{ $editingMediaId ? 'Replace Media File (optional)' : 'Upload Media File' }}
                </label>
                <input type="file" wire:model="mediaFile"
                       accept="{{ $media_type === 'video' ? 'video/mp4,video/webm' : 'image/jpeg,image/png,image/webp' }}"
                       class="block w-full text-xs text-[#64748B] file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border file:border-[#DCE5EC] file:text-xs file:font-semibold file:bg-white file:text-[#0F172A] hover:file:bg-slate-50 cursor-pointer">
                <p class="text-xs text-[#64748B]">
                    {{ $media_type === 'video' ? "MP4 or WebM up to {$maxVideoMb} MB." : "JPG, JPEG, PNG, or WebP up to {$maxImageMb} MB." }}
                </p>
                <div wire:loading wire:target="mediaFile" class="text-xs font-semibold text-[#00796B]">Uploading file...</div>
                @error('mediaFile') <p class="text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
            </div>

            @if($media_type === 'image')
                <div>
                    <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Image Display Duration (seconds)</label>
                    <input type="number" wire:model="duration_seconds" min="3" max="300" required
                           class="w-full sm:w-48 rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm focus:border-[#00796B] focus:outline-none">
                    @error('duration_seconds') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Start Date (optional)</label>
                    <input type="date" wire:model="start_date"
                           class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm focus:border-[#00796B] focus:outline-none">
                    @error('start_date') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">End Date (optional)</label>
                    <input type="date" wire:model="end_date"
                           class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm focus:border-[#00796B] focus:outline-none">
                    @error('end_date') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="space-y-2">
                <label class="block text-sm font-semibold text-[#0F172A]">Counter Scope (leave unchecked for All Displays)</label>
                <div class="flex flex-wrap gap-2 rounded-xl border border-[#DCE5EC] p-3 bg-white max-h-36 overflow-y-auto admin-scrollbar">
                    @foreach($counters as $ctr)
                        <label class="inline-flex items-center gap-2 rounded-lg border border-[#DCE5EC] bg-[#EFF3F8]/60 px-2.5 py-1 text-xs font-semibold text-[#0F172A] cursor-pointer">
                            <input type="checkbox" wire:model="counter_scope" value="{{ $ctr->id }}"
                                   class="rounded border-[#DCE5EC] text-[#00796B] focus:ring-[#00796B]">
                            <span class="font-mono">{{ $ctr->code }}</span>
                            <span class="font-normal text-[#64748B]">{{ $ctr->name }}</span>
                        </label>
                    @endforeach
                </div>
                @error('counter_scope') <p class="text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
            </div>

            <div class="rounded-xl border border-[#DCE5EC] bg-[#EFF3F8]/50 p-3.5">
                <x-ui.switch wire:model="is_active" label="Active Media" description="Inactive items are excluded from display playlists." />
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-[#DCE5EC]">
                <x-ui.button variant="secondary" wire:click="cancelMediaEdit">Cancel</x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="saveMedia,mediaFile">
                    <span wire:loading.remove wire:target="saveMedia">{{ $editingMediaId ? 'Update Media' : 'Save Media' }}</span>
                    <span wire:loading wire:target="saveMedia">Saving...</span>
                </x-ui.button>
            </div>
        </form>
    </x-ui.drawer>

    {{-- Remove Media Confirmation Modal --}}
    <x-ui.modal :show="(bool) $deletingMedia" title="Remove Advertisement Media"
                subtitle="This deletes the playlist entry and removes the stored file if unreferenced."
                closeAction="cancelDeleteMedia">
        <div class="space-y-4">
            <p class="text-sm text-[#0F172A]">
                Are you sure you want to remove <strong>{{ $deletingMedia?->title }}</strong>?
            </p>
            <div class="flex items-center justify-end gap-2.5 pt-2">
                <x-ui.button variant="secondary" wire:click="cancelDeleteMedia">Cancel</x-ui.button>
                <x-ui.button variant="danger" wire:click="confirmDeleteMedia" wire:loading.attr="disabled">Remove Media</x-ui.button>
            </div>
        </div>
    </x-ui.modal>
</div>
