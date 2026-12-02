@props([
    'title' => 'No records found',
    'description' => 'Try adjusting your search or filter criteria.',
    'icon' => 'search',
])

<div class="py-12 px-6 text-center">
    <div class="mx-auto w-12 h-12 rounded-2xl bg-[#EFF3F8] text-[#64748B] flex items-center justify-center">
        <x-ui.nav-icon :name="$icon" class="w-6 h-6" />
    </div>
    <h3 class="mt-3 text-sm font-semibold text-[#0F172A]">{{ $title }}</h3>
    <p class="mt-1 text-xs text-[#64748B] max-w-sm mx-auto">{{ $description }}</p>
    @if(isset($actions))
        <div class="mt-4">
            {{ $actions }}
        </div>
    @endif
</div>
