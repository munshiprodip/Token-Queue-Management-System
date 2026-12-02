@props([
    'section' => null,
    'title',
    'description' => null,
])

<div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div class="min-w-0">
        @if($section)
            <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-xs font-medium text-[#64748B] mb-1">
                <span>{{ $section }}</span>
                <span aria-hidden="true">/</span>
                <span class="text-[#00796B] font-semibold">{{ $title }}</span>
            </nav>
        @endif
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-[#0F172A]">{{ $title }}</h1>
        @if($description)
            <p class="mt-0.5 text-sm text-[#64748B]">{{ $description }}</p>
        @endif
    </div>

    @if(isset($actions))
        <div class="flex flex-wrap items-center gap-2.5 flex-shrink-0">
            {{ $actions }}
        </div>
    @endif
</div>
