<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Admin Dashboard</h1>
            <p class="text-sm text-slate-500">Operational overview for business date {{ $selectedDate }} (Asia/Dhaka).</p>
        </div>
        <div class="flex items-center gap-2">
            <label for="dashboard-date" class="text-sm font-medium text-slate-700">Service Date</label>
            <input id="dashboard-date" type="date" wire:model.live="date"
                   class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-teal-600 focus:outline-none">
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold uppercase text-slate-500">Actually Issued On {{ $selectedDate }}</div>
                <div class="text-xs text-slate-400">Includes tokens issued for today or advance dates</div>
            </div>
            <div class="text-3xl font-extrabold text-slate-900">{{ $issuedOnSelectedDateCount }}</div>
        </div>
        <div class="bg-white rounded-xl border border-indigo-200 p-4 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold uppercase text-indigo-700">Advance-Issued (Future Service Dates)</div>
                <div class="text-xs text-slate-400">Tokens with service date after {{ $today }}</div>
            </div>
            <div class="text-3xl font-extrabold text-indigo-800">{{ $advanceFutureCount }}</div>
        </div>
    </div>

    @if($priorDayUnresolvedCount > 0)
        <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 flex flex-wrap items-center justify-between gap-3">
            <div class="text-sm text-amber-950">
                <strong>{{ $priorDayUnresolvedCount }}</strong> prior-day unresolved token(s) require explicit review or cancellation.
            </div>
            <a href="{{ route('admin.reports.tokens', ['prior_day_unresolved' => 1]) }}"
               class="rounded-lg bg-amber-700 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-amber-800">
                Review Prior-Day Pending
            </a>
        </div>
    @endif

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase text-slate-500">Total Issued</div>
            <div class="mt-1 text-3xl font-extrabold text-slate-900">{{ $totals['issued'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-amber-200 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase text-amber-700">Waiting</div>
            <div class="mt-1 text-3xl font-extrabold text-amber-800">{{ $totals['waiting'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-teal-200 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase text-teal-700">Called</div>
            <div class="mt-1 text-3xl font-extrabold text-teal-800">{{ $totals['called'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-emerald-200 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase text-emerald-700">Completed</div>
            <div class="mt-1 text-3xl font-extrabold text-emerald-800">{{ $totals['completed'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase text-slate-500">Skipped</div>
            <div class="mt-1 text-3xl font-extrabold text-slate-700">{{ $totals['skipped'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-rose-200 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase text-rose-700">Cancelled</div>
            <div class="mt-1 text-3xl font-extrabold text-rose-800">{{ $totals['cancelled'] }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm">
            <div class="p-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-900">Service-Wise Totals ({{ $selectedDate }})</h2>
                <a href="{{ route('admin.reports.daily') }}" class="text-xs font-semibold text-teal-700 hover:text-teal-900">
                    Full Report
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Service</th>
                            <th class="px-4 py-3 text-right font-semibold">Issued</th>
                            <th class="px-4 py-3 text-right font-semibold">Waiting</th>
                            <th class="px-4 py-3 text-right font-semibold">Called</th>
                            <th class="px-4 py-3 text-right font-semibold">Completed</th>
                            <th class="px-4 py-3 text-right font-semibold">Skipped</th>
                            <th class="px-4 py-3 text-right font-semibold">Cancelled</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($serviceTotals as $row)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <span class="font-mono text-xs font-bold text-teal-800 mr-1">{{ $row->token_prefix }}</span>
                                    <span class="font-medium text-slate-900">{{ $row->service_name }}</span>
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-slate-900">{{ $row->total_issued }}</td>
                                <td class="px-4 py-3 text-right text-amber-800">{{ $row->waiting_count }}</td>
                                <td class="px-4 py-3 text-right text-teal-800">{{ $row->called_count }}</td>
                                <td class="px-4 py-3 text-right text-emerald-800">{{ $row->completed_count }}</td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ $row->skipped_count }}</td>
                                <td class="px-4 py-3 text-right text-rose-700">{{ $row->cancelled_count }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-slate-500">No tokens issued for {{ $selectedDate }}.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-semibold text-slate-900">Open Counters</h2>
                <a href="{{ route('admin.counters') }}" class="text-xs font-semibold text-teal-700 hover:text-teal-900">
                    Manage
                </a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($openCounters as $c)
                    @php $activeTok = $c->tokens->first(); @endphp
                    <div class="py-3 flex items-center justify-between gap-2">
                        <div>
                            <div class="font-mono font-bold text-slate-900">{{ $c->code }} &mdash; {{ $c->name }}</div>
                            <div class="text-xs text-slate-500">Operator: {{ $c->operator?->name ?? '—' }}</div>
                        </div>
                        <div class="text-right">
                            @if($activeTok)
                                <span class="font-mono text-sm font-bold text-teal-800">{{ $activeTok->token_no }}</span>
                                <div class="text-xs text-slate-500">{{ $activeTok->service?->name }}</div>
                            @else
                                <span class="text-xs text-slate-400">Idle</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-slate-500">No counters are currently open.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
