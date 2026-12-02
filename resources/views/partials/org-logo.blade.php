@php
    $sizeClass = $sizeClass ?? 'w-10 h-10';
    $textClass = $textClass ?? 'text-sm';
    $logoUrl = $org['logo_url'] ?? null;
    $initials = $org['initials'] ?? 'TQ';
    $orgName = $org['organization_name'] ?? '';
@endphp

@if($logoUrl)
    <div class="inline-flex items-center justify-center {{ $sizeClass }} rounded-xl bg-white border border-slate-200 overflow-hidden p-1 flex-shrink-0">
        <img src="{{ $logoUrl }}" alt="{{ $orgName }}" class="max-w-full max-h-full object-contain">
    </div>
@else
    <div class="inline-flex items-center justify-center {{ $sizeClass }} rounded-xl bg-teal-700 text-white font-bold {{ $textClass }} tracking-tight flex-shrink-0">
        {{ $initials }}
    </div>
@endif
