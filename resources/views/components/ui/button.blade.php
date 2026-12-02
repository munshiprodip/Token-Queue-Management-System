@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
])

@php
    $variantClasses = match ($variant) {
        'primary' => 'bg-[#00796B] text-white hover:bg-[#00534C] focus-visible:outline-[#00796B] shadow-xs',
        'secondary' => 'border border-[#DCE5EC] bg-white text-[#0F172A] hover:bg-slate-50 focus-visible:outline-[#00796B]',
        'danger' => 'bg-[#DC2626] text-white hover:bg-rose-700 focus-visible:outline-[#DC2626] shadow-xs',
        'warning' => 'bg-[#D97706] text-white hover:bg-amber-700 focus-visible:outline-[#D97706] shadow-xs',
        'ghost' => 'text-[#64748B] hover:bg-slate-100 hover:text-[#0F172A] focus-visible:outline-[#00796B]',
        default => 'bg-[#00796B] text-white hover:bg-[#00534C]',
    };

    $sizeClasses = match ($size) {
        'sm' => 'px-3 py-1.5 text-xs rounded-lg gap-1.5',
        'lg' => 'px-5 py-2.5 text-sm rounded-xl gap-2',
        default => 'px-4 py-2 text-sm rounded-xl gap-2',
    };
@endphp

<button type="{{ $type }}"
    {{ $attributes->merge([
        'class' => "inline-flex items-center justify-center font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer {$variantClasses} {$sizeClasses}",
    ]) }}>
    {{ $slot }}
</button>
