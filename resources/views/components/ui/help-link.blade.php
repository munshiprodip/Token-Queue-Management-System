@props([
    'chapter',
    'label' => 'User Guide',
])

<a href="{{ route('manual.show', ['chapter' => $chapter]) }}"
   target="_blank"
   rel="noopener noreferrer"
   title="Open {{ $label }} in new tab"
   aria-label="Open {{ $label }}"
   {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-xl border border-[#DCE5EC] bg-white px-3 py-2 text-xs font-semibold text-[#64748B] hover:border-[#00796B] hover:text-[#00796B] transition']) }}>
    <x-ui.nav-icon name="help" class="w-4 h-4 text-[#00796B]" />
    <span>{{ $label }}</span>
</a>
