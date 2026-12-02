@props(['padding' => true])

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-[#DCE5EC] bg-white shadow-xs']) }}>
    @if(isset($header))
        <div class="px-5 py-4 border-b border-[#DCE5EC] flex flex-wrap items-center justify-between gap-3">
            {{ $header }}
        </div>
    @endif

    <div class="{{ $padding ? 'p-5' : '' }}">
        {{ $slot }}
    </div>

    @if(isset($footer))
        <div class="px-5 py-3.5 border-t border-[#DCE5EC] bg-slate-50/60 rounded-b-2xl">
            {{ $footer }}
        </div>
    @endif
</div>
