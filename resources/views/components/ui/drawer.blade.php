@props([
    'show' => false,
    'title' => '',
    'subtitle' => null,
    'maxWidth' => 'max-w-lg',
    'closeAction' => 'cancelEdit',
])

@if($show)
    <div class="fixed inset-0 z-50 overflow-hidden" role="dialog" aria-modal="true" aria-labelledby="drawer-title"
         x-data x-on:keydown.escape.window="$wire.{{ $closeAction }}()">
        {{-- Backdrop --}}
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px] transition-opacity"
             wire:click="{{ $closeAction }}"></div>

        <div class="fixed inset-y-0 right-0 flex max-w-full pl-8 sm:pl-12">
            <div class="w-screen {{ $maxWidth }} bg-white shadow-2xl border-l border-[#DCE5EC] flex flex-col h-full">
                {{-- Header --}}
                <div class="px-6 py-4 border-b border-[#DCE5EC] flex items-start justify-between gap-4 bg-white">
                    <div class="min-w-0">
                        <h2 id="drawer-title" class="text-lg font-bold text-[#0F172A]">{{ $title }}</h2>
                        @if($subtitle)
                            <p class="mt-0.5 text-xs text-[#64748B]">{{ $subtitle }}</p>
                        @endif
                    </div>
                    <button type="button" wire:click="{{ $closeAction }}" aria-label="Close panel"
                            class="rounded-lg p-1.5 text-[#64748B] hover:bg-slate-100 hover:text-[#0F172A] transition cursor-pointer">
                        <x-ui.nav-icon name="close" class="w-5 h-5" />
                    </button>
                </div>

                {{-- Body --}}
                <div class="flex-1 overflow-y-auto px-6 py-5 admin-scrollbar">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
@endif
