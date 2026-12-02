<div class="space-y-6">
    <x-ui.page-header section="Reports & Recovery" title="Counter Performance" description="Completion counts and average wait/service timings by completing counter.">
        <x-slot:actions>
            <a href="{{ $csvUrl }}"
               class="inline-flex items-center gap-2 rounded-xl bg-[#00796B] px-4 py-2 text-sm font-semibold text-white hover:bg-[#00534C] transition shadow-xs">
                <x-ui.nav-icon name="download" class="w-4 h-4" />
                <span>Export CSV</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">Completion Date From</label>
                <input type="date" wire:model.live="date_from"
                       class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3 py-2 text-sm focus:border-[#00796B] focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">Completion Date To</label>
                <input type="date" wire:model.live="date_to"
                       class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3 py-2 text-sm focus:border-[#00796B] focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">Category</label>
                <select wire:model.live="category_id"
                        class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3 py-2 text-sm focus:border-[#00796B] focus:outline-none">
                    <option value="">All Categories</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">Service</label>
                <select wire:model.live="service_id"
                        class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3 py-2 text-sm focus:border-[#00796B] focus:outline-none">
                    <option value="">All Services</option>
                    @foreach($services as $s)
                        <option value="{{ $s->id }}">{{ $s->token_prefix }} — {{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">Counter</label>
                <select wire:model.live="counter_id"
                        class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3 py-2 text-sm focus:border-[#00796B] focus:outline-none">
                    <option value="">All Counters</option>
                    @foreach($counters as $ctr)
                        <option value="{{ $ctr->id }}">{{ $ctr->code }} — {{ $ctr->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </x-ui.card>

    <x-ui.card :padding="false">
        <div class="px-5 py-3.5 border-b border-[#DCE5EC] flex items-center justify-between text-xs text-[#64748B]">
            <span class="font-medium">{{ $rows->count() }} {{ Str::plural('counter record', $rows->count()) }}</span>
            <span wire:loading class="text-[#00796B] font-semibold">Refreshing...</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#DCE5EC] text-sm">
                <thead class="bg-[#EFF3F8]/70 text-[#64748B]">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Completion Date</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Counter</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider">Completed</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider">Avg Wait (First Call - Issued)</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider">Avg Service (Completed - Latest Call)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DCE5EC] bg-white">
                    @forelse($rows as $row)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-[#0F172A]">{{ $row['completion_date'] }}</td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#101929] text-white font-mono text-xs font-bold mr-1.5">{{ $row['counter_code'] }}</span>
                                <span class="font-semibold text-[#0F172A]">{{ $row['counter_name'] }}</span>
                            </td>
                            <td class="px-4 py-3.5 text-right font-bold text-[#16A34A] tabular-nums">{{ $row['completed_count'] }}</td>
                            <td class="px-4 py-3.5 text-right text-[#0F172A] tabular-nums">
                                {{ $row['avg_wait_seconds'] !== null ? $row['avg_wait_seconds'].'s' : '—' }}
                            </td>
                            <td class="px-5 py-3.5 text-right text-[#0F172A] tabular-nums">
                                {{ $row['avg_service_seconds'] !== null ? $row['avg_service_seconds'].'s' : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-ui.empty-state title="No counter performance data" description="Completed tokens in the selected range will appear here." icon="counter-performance" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
</div>
