<div class="space-y-6">
    @include('partials.report-header')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Daily Token Summary</h1>
            <p class="text-sm text-slate-500">Token counts grouped by business date and service.</p>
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
            <label class="block text-xs font-medium text-slate-600 mb-1">Issuer</label>
            <select wire:model.live="issuer_id" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <option value="">All Issuers</option>
                @foreach($issuers as $issuer)
                    <option value="{{ $issuer->id }}">{{ $issuer->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold">Date</th>
                    <th class="px-4 py-3 text-left font-semibold">Category</th>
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
                @forelse($rows as $row)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono text-slate-700">{{ $row->token_date }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $row->category_name }}</td>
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
                        <td colspan="9" class="px-4 py-8 text-center text-slate-500">No records match the selected filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
