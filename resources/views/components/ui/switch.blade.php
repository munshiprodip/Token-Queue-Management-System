@props([
    'label',
    'description' => null,
])

<label class="flex items-start justify-between gap-3 cursor-pointer select-none">
    <div>
        <div class="text-sm font-medium text-[#0F172A]">{{ $label }}</div>
        @if($description)
            <div class="text-xs text-[#64748B]">{{ $description }}</div>
        @endif
    </div>
    <input type="checkbox" {{ $attributes->merge(['class' => 'mt-0.5 h-5 w-5 rounded border-[#DCE5EC] text-[#00796B] focus:ring-[#00796B] cursor-pointer']) }}>
</label>
