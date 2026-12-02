<div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4 flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-3 min-w-0">
        @include('partials.org-logo', ['sizeClass' => 'w-11 h-11', 'textClass' => 'text-base'])
        <div class="min-w-0">
            <div class="text-base font-bold text-slate-900 break-words">{{ $org['organization_name'] }}</div>
            @if(! empty($org['subtitle']))
                <div class="text-xs font-medium text-teal-700">{{ $org['subtitle'] }}</div>
            @endif
            @if(! empty($org['address']) || ! empty($org['phone']) || ! empty($org['website']))
                <div class="text-xs text-slate-500 flex flex-wrap gap-x-3 gap-y-0.5 mt-0.5">
                    @if(! empty($org['address'])) <span>{{ $org['address'] }}</span> @endif
                    @if(! empty($org['phone'])) <span>Tel: {{ $org['phone'] }}</span> @endif
                    @if(! empty($org['website'])) <span>{{ $org['website'] }}</span> @endif
                </div>
            @endif
        </div>
    </div>
    <div class="text-xs text-slate-500">
        Generated: {{ \App\Support\TqmsTime::formatLocal(\App\Support\TqmsTime::nowUtc()) }} (Asia/Dhaka)
    </div>
</div>
