@props([
    'label',
    'value',
    'sublabel' => null,
    'tone' => 'teal',
    'icon' => null,
])

@php
    $toneMap = match ($tone) {
        'amber' => ['bg' => 'bg-amber-50', 'text' => 'text-[#D97706]', 'border' => 'border-amber-200'],
        'sky' => ['bg' => 'bg-sky-50', 'text' => 'text-sky-700', 'border' => 'border-sky-200'],
        'emerald' => ['bg' => 'bg-emerald-50', 'text' => 'text-[#16A34A]', 'border' => 'border-emerald-200'],
        'orange' => ['bg' => 'bg-orange-50', 'text' => 'text-orange-700', 'border' => 'border-orange-200'],
        'rose' => ['bg' => 'bg-rose-50', 'text' => 'text-[#DC2626]', 'border' => 'border-rose-200'],
        'slate' => ['bg' => 'bg-slate-100', 'text' => 'text-[#0F172A]', 'border' => 'border-[#DCE5EC]'],
        default => ['bg' => 'bg-[#E2F5F1]', 'text' => 'text-[#00796B]', 'border' => 'border-[#DCE5EC]'],
    };
@endphp

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-[#DCE5EC] bg-white p-4 sm:p-5 shadow-xs flex items-start justify-between gap-3']) }}>
    <div class="min-w-0">
        <div class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">{{ $label }}</div>
        <div class="mt-1.5 text-2xl sm:text-3xl font-bold tracking-tight text-[#0F172A] tabular-nums">{{ $value }}</div>
        @if($sublabel)
            <div class="mt-1 text-xs text-[#64748B]">{{ $sublabel }}</div>
        @endif
    </div>
    @if($icon)
        <div class="w-10 h-10 rounded-xl {{ $toneMap['bg'] }} {{ $toneMap['text'] }} flex items-center justify-center flex-shrink-0">
            <x-ui.nav-icon :name="$icon" class="w-5 h-5" />
        </div>
    @endif
</div>
