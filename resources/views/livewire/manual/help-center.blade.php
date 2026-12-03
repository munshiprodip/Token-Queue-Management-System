<div class="space-y-6">
    <x-ui.page-header section="Help & Support" title="User Manual"
                      description="Integrated operational guide (v{{ \App\Support\UserManual::VERSION }} · Updated {{ \App\Support\UserManual::LAST_UPDATED }}).">
        <x-slot:actions>
            <div class="relative w-full sm:w-80">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-[#64748B]">
                    <x-ui.nav-icon name="search" class="w-4 h-4" />
                </span>
                <input type="text" wire:model.live.debounce.200ms="search"
                       placeholder="Search chapters, keywords, or topics..."
                       aria-label="Search User Manual"
                       class="w-full rounded-xl border border-[#DCE5EC] bg-white pl-9 pr-3 py-2 text-sm text-[#0F172A] placeholder:text-[#64748B] focus:border-[#00796B] focus:outline-none">
            </div>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left Panel: Chapter Navigation --}}
        <aside class="lg:col-span-4 xl:col-span-3 rounded-2xl border border-[#DCE5EC] bg-white shadow-xs overflow-hidden">
            <div class="px-4 py-3 border-b border-[#DCE5EC] bg-[#EFF3F8]/60 flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Chapters</span>
                <span class="text-xs font-semibold text-[#00796B]">{{ collect($groupedChapters)->flatten(1)->count() }}</span>
            </div>

            <nav aria-label="User Manual Chapters" class="p-3 space-y-4 max-h-[70vh] overflow-y-auto admin-scrollbar">
                @forelse($groupedChapters as $groupName => $items)
                    <div x-data="{ open: true }">
                        <button type="button" x-on:click="open = !open"
                                class="w-full flex items-center justify-between px-2 py-1 text-[11px] font-bold uppercase tracking-wider text-[#64748B] hover:text-[#0F172A] cursor-pointer">
                            <span>{{ $groupName }}</span>
                            <x-ui.nav-icon name="chevron-down" class="w-3.5 h-3.5 transition-transform" ::class="open ? '' : '-rotate-90'" />
                        </button>

                        <div x-show="open" class="mt-1 space-y-1">
                            @foreach($items as $item)
                                @php $isActive = $currentChapter && $currentChapter['slug'] === $item['slug']; @endphp
                                <a href="{{ route('manual.show', ['chapter' => $item['slug']]) }}"
                                   class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs sm:text-sm transition {{ $isActive ? 'bg-[#00796B] text-white font-semibold shadow-2xs' : 'text-[#0F172A] hover:bg-[#EFF3F8] font-medium' }}">
                                    <x-ui.nav-icon :name="$item['icon']" class="w-4 h-4 flex-shrink-0 {{ $isActive ? 'text-white' : 'text-[#00796B]' }}" />
                                    <span class="font-mono text-[11px] opacity-75">{{ $item['number'] }}</span>
                                    <span class="truncate">{{ $item['title'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="py-8 px-3 text-center text-xs text-[#64748B]">
                        No chapters match "{{ $search }}".
                    </div>
                @endforelse
            </nav>
        </aside>

        {{-- Right Panel: Active Chapter Content --}}
        <article class="lg:col-span-8 xl:col-span-9 space-y-6">
            @if($currentChapter)
                <x-ui.card>
                    <x-slot:header>
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <x-ui.badge variant="teal">Chapter {{ $currentChapter['number'] }}</x-ui.badge>
                                <span class="text-xs font-semibold text-[#64748B]">{{ $currentChapter['group'] }}</span>
                            </div>
                            <h2 class="text-xl font-extrabold text-[#0F172A]">{{ $currentChapter['title'] }}</h2>
                            <p class="text-xs sm:text-sm text-[#64748B]">{{ $currentChapter['summary'] }}</p>
                        </div>
                    </x-slot:header>

                    @include($currentChapter['view'], ['chapters' => $chapters, 'org' => $org ?? []])

                    @if($relatedChapters !== [])
                        <div class="mt-8 pt-5 border-t border-[#DCE5EC]">
                            <div class="text-xs font-bold uppercase tracking-wider text-[#64748B] mb-2.5">Related Chapters</div>
                            <div class="flex flex-wrap gap-2">
                                @foreach($relatedChapters as $rel)
                                    <a href="{{ route('manual.show', ['chapter' => $rel['slug']]) }}"
                                       class="inline-flex items-center gap-1.5 rounded-xl border border-[#DCE5EC] bg-[#EFF3F8]/60 px-3 py-1.5 text-xs font-semibold text-[#0F172A] hover:border-[#00796B] hover:text-[#00796B] transition">
                                        <span class="font-mono text-[#00796B]">{{ $rel['number'] }}</span>
                                        <span>{{ $rel['title'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <x-slot:footer>
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            @if($prevChapter)
                                <a href="{{ route('manual.show', ['chapter' => $prevChapter['slug']]) }}"
                                   class="inline-flex items-center gap-2 rounded-xl border border-[#DCE5EC] bg-white px-4 py-2 text-xs font-semibold text-[#0F172A] hover:border-[#00796B] hover:text-[#00796B] transition">
                                    <span>&larr;</span>
                                    <span>{{ $prevChapter['number'] }}. {{ $prevChapter['title'] }}</span>
                                </a>
                            @else
                                <span></span>
                            @endif

                            @if($nextChapter)
                                <a href="{{ route('manual.show', ['chapter' => $nextChapter['slug']]) }}"
                                   class="inline-flex items-center gap-2 rounded-xl bg-[#00796B] px-4 py-2 text-xs font-semibold text-white hover:bg-[#00534C] transition">
                                    <span>{{ $nextChapter['number'] }}. {{ $nextChapter['title'] }}</span>
                                    <span>&rarr;</span>
                                </a>
                            @endif
                        </div>
                    </x-slot:footer>
                </x-ui.card>
            @endif
        </article>
    </div>
</div>
