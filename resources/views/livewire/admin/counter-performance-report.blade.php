<div class="space-y-6">
    @include('partials.report-header')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Counter Performance</h1>
            <p class="text-sm text-slate-500">
                Grouped by completion date (Asia/Dhaka) and completing counter. Wait = First Call &minus; Issued; Service Duration = Completed &minus; Latest Call.
            </p>
        </div>
        <a href="{{ $csvUrl }}"
           class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
            Export CSV
        </a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">From Date</label>
            <input type="date" wire:model.live="date_from" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">To Date</label>
            <input type="date" wire:model.live="date_to" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Category</label>
            <select wire:model.live="category_id" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Service</label>
            <select wire:model.live="service_id" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <option value="">All Services</option>
                @foreach($services as $svc)
                    <option value="{{ $svc->id }}">{{ $svc->token_prefix }} — {{ $svc->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Completing Counter</label>
            <select wire:model.live="counter_id" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <option value="">All Counters</option>
                @foreach($counters as $counter)
                    <option value="{{ $counter->id }}">{{ $counter->code }} — {{ $counter->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold">Completion Date</th>
                    <th class="px-4 py-3 text-left font-semibold">Counter</th>
                    <th class="px-4 py-3 text-right font-semibold">Completed Count</th>
                    <th class="px-4 py-3 text-right font-semibold">Avg First-Call Wait</th>
                    <th class="px-4 py-3 text-right font-semibold">Avg Service Duration</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($rows as $row)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono text-slate-700">{{ $row['completion_date'] }}</td>
                        <td class="px-4 py-3">
                            <span class="font-mono font-bold text-slate-900">{{ $row['counter_code'] }}</span>
                            <span class="text-slate-600 ml-1">{{ $row['counter_name'] }}</span>
                        </td>
                        <td class="px-4 py-3 text-right font-bold text-slate-900">{{ $row['completed_count'] }}</td>
                        <td class="px-4 py-3 text-right font-mono text-slate-700">
                            {{ \App\Support\TqmsTime::formatDuration($row['avg_wait_seconds']) }}
                        </td>
                        <td class="px-4 py-3 text-right font-mono text-slate-700">
                            {{ \App\Support\TqmsTime::formatDuration($row['avg_service_seconds']) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">No completed tokens match the selected filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
