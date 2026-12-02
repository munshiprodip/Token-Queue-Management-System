@props([
    'show' => false,
    'title' => '',
    'subtitle' => null,
    'maxWidth' => 'max-w-md',
    'closeAction' => '',
])

@if($show)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true"
         @if($closeAction) x-data x-on:keydown.escape.window="$wire.{{ $closeAction }}()" @endif>
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"
             @if($closeAction) wire:click="{{ $closeAction }}" @endif></div>

        <div class="relative z-10 w-full {{ $maxWidth }} rounded-2xl border border-[#DCE5EC] bg-white shadow-2xl overflow-hidden">
            <div class="px-6 py-4 border-b border-[#DCE5EC] flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-[#0F172A]">{{ $title }}</h3>
                    @if($subtitle)
                        <p class="mt-0.5 text-xs text-[#64748B]">{{ $subtitle }}</p>
                    @endif
                </div>
                @if($closeAction)
                    <button type="button" wire:click="{{ $closeAction }}" aria-label="Close modal"
                            class="rounded-lg p-1.5 text-[#64748B] hover:bg-slate-100 hover:text-[#0F172A] cursor-pointer">
                        <x-ui.nav-icon name="close" class="w-5 h-5" />
                    </button>
                @endif
            </div>

            <div class="p-6">
                {{ $slot }}
            </div>
        </div>
    </div>
@endif
