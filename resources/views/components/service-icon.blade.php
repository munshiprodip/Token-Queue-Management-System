@props(['icon' => null, 'class' => 'w-8 h-8'])

<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
    {!! \App\Support\ServiceIcons::svg($icon) !!}
</svg>
