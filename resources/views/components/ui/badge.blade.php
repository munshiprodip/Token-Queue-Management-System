@props(['variant' => 'neutral'])

@php
    $classes = match ($variant) {
        'success' => 'bg-emerald-50 text-[#16A34A] border-emerald-200',
        'warning' => 'bg-amber-50 text-[#D97706] border-amber-200',
        'danger' => 'bg-rose-50 text-[#DC2626] border-rose-200',
        'info' => 'bg-sky-50 text-sky-700 border-sky-200',
        'teal' => 'bg-[#E2F5F1] text-[#00534C] border-teal-200',
        default => 'bg-slate-100 text-[#64748B] border-slate-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full border text-xs font-semibold {$classes}"]) }}>
    {{ $slot }}
</span>
