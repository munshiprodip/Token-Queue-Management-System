<div class="space-y-6">
    <x-ui.page-header section="Overview" title="Dashboard" description="Operational queue summary for service date {{ $selectedDate }} (Asia/Dhaka).">
        <x-slot:actions>
            <div class="flex items-center gap-2 rounded-xl border border-[#DCE5EC] bg-white px-3 py-1.5 shadow-xs">
                <label for="dashboard-date" class="text-xs font-semibold text-[#64748B]">Service Date</label>
                <input id="dashboard-date" type="date" wire:model.live="date"
                       class="border-0 bg-transparent text-sm font-semibold text-[#0F172A] focus:outline-none">
            </div>
        </x-slot:actions>
    </x-ui.page-header>

    @if($priorDayUnresolvedCount > 0)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
            <div class="text-sm text-amber-950">
                <strong class="font-bold">{{ $priorDayUnresolvedCount }}</strong> prior-day unresolved token(s) require explicit review or cancellation.
            </div>
            <a href="{{ route('admin.reports.tokens', ['prior_day_unresolved' => 1]) }}"
               class="inline-flex items-center rounded-xl bg-[#D97706] px-3.5 py-2 text-xs font-semibold text-white hover:bg-amber-700 transition">
                Review Prior-Day Pending
            </a>
        </div>
    @endif

    {{-- Actual Issuing Date vs Advance Service Date --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <x-ui.stat-card label="Actually Issued On {{ $selectedDate }}"
                        :value="$issuedOnSelectedDateCount"
                        sublabel="Includes tokens issued for today or advance service dates"
                        tone="slate" icon="issuers" />
        <x-ui.stat-card label="Advance-Issued (Future Service Dates)"
                        :value="$advanceFutureCount"
                        sublabel="Tokens with service date after {{ $today }}"
                        tone="sky" icon="calendar" />
    </div>

    {{-- 6 Status Summary Cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-4">
        <x-ui.stat-card label="Total Issued" :value="$totals['issued']" tone="teal" icon="daily-summary" />
        <x-ui.stat-card label="Waiting" :value="$totals['waiting']" tone="amber" icon="token-details" />
        <x-ui.stat-card label="Called" :value="$totals['called']" tone="sky" icon="voice" />
        <x-ui.stat-card label="Completed" :value="$totals['completed']" tone="emerald" icon="dashboard" />
        <x-ui.stat-card label="Skipped" :value="$totals['skipped']" tone="orange" icon="counters" />
        <x-ui.stat-card label="Cancelled" :value="$totals['cancelled']" tone="rose" icon="close" />
    </div>

    {{-- Service-Wise Table + Open Counters --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <x-ui.card :padding="false" class="xl:col-span-2">
            <x-slot:header>
                <div>
                    <h2 class="text-base font-bold text-[#0F172A]">Service-Wise Queue Breakdown ({{ $selectedDate }})</h2>
                    <p class="text-xs text-[#64748B]">Service-date queue distribution across active services.</p>
                </div>
                <a href="{{ route('admin.reports.daily') }}"
                   class="text-xs font-semibold text-[#00796B] hover:text-[#00534C]">
                    Full Report &rarr;
                </a>
            </x-slot:header>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#DCE5EC] text-sm">
                    <thead class="bg-[#EFF3F8]/70 text-[#64748B]">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Service</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider">Issued</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider">Waiting</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider">Called</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider">Completed</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider">Skipped</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider">Cancelled</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider w-36">Completion</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#DCE5EC] bg-white">
                        @forelse($serviceTotals as $row)
                            @php
                                $totalRow = max(1, (int) $row->total_issued);
                                $pct = (int) round(((int) $row->completed_count / $totalRow) * 100);
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#E2F5F1] text-[#00534C] font-mono text-xs font-bold mr-1.5">
                                        {{ $row->token_prefix }}
                                    </span>
                                    <span class="font-semibold text-[#0F172A]">{{ $row->service_name }}</span>
                                </td>
                                <td class="px-4 py-3.5 text-right font-bold text-[#0F172A] tabular-nums">{{ $row->total_issued }}</td>
                                <td class="px-4 py-3.5 text-right font-semibold text-[#D97706] tabular-nums">{{ $row->waiting_count }}</td>
                                <td class="px-4 py-3.5 text-right font-semibold text-[#00796B] tabular-nums">{{ $row->called_count }}</td>
                                <td class="px-4 py-3.5 text-right font-semibold text-[#16A34A] tabular-nums">{{ $row->completed_count }}</td>
                                <td class="px-4 py-3.5 text-right text-[#64748B] tabular-nums">{{ $row->skipped_count }}</td>
                                <td class="px-4 py-3.5 text-right text-[#DC2626] tabular-nums">{{ $row->cancelled_count }}</td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-2">
                                        <div class="h-2 flex-1 rounded-full bg-[#EFF3F8] overflow-hidden">
                                            <div class="h-full rounded-full bg-[#00796B]" style="width: {{ $pct }}%"></div>
                                        </div>
                                        <span class="text-xs font-semibold text-[#64748B] tabular-nums w-8 text-right">{{ $pct }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">
                                    <x-ui.empty-state title="No tokens for {{ $selectedDate }}" description="Tokens issued for this service date will appear here." icon="daily-summary" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        <x-ui.card :padding="false">
            <x-slot:header>
                <div>
                    <h2 class="text-base font-bold text-[#0F172A]">Open Counters</h2>
                    <p class="text-xs text-[#64748B]">Live operator sessions and active called tokens.</p>
                </div>
                <x-ui.badge variant="teal">{{ $openCounters->count() }} Open</x-ui.badge>
            </x-slot:header>

            <div class="divide-y divide-[#DCE5EC]">
                @forelse($openCounters as $counter)
                    @php $activeToken = $counter->tokens->first(); @endphp
                    <div class="px-5 py-3.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#101929] text-white font-mono text-xs font-bold">
                                    {{ $counter->code }}
                                </span>
                                <span class="text-sm font-semibold text-[#0F172A] truncate">{{ $counter->name }}</span>
                            </div>
                            <div class="mt-0.5 text-xs text-[#64748B] truncate">
                                Operator: {{ $counter->operator?->name ?? 'Unassigned' }}
                            </div>
                        </div>

                        @if($activeToken)
                            <div class="text-right flex-shrink-0">
                                <div class="font-mono text-sm font-extrabold text-[#00796B]">{{ $activeToken->token_no }}</div>
                                <div class="text-[11px] text-[#64748B]">{{ $activeToken->service?->name }}</div>
                            </div>
                        @else
                            <x-ui.badge variant="neutral">Idle</x-ui.badge>
                        @endif
                    </div>
                @empty
                    <x-ui.empty-state title="No open counters" description="Counters opened by operators appear here." icon="counters" />
                @endforelse
            </div>
        </x-ui.card>
    </div>
</div>
