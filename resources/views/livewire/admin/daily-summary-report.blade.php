<div class="space-y-6">
    <x-ui.page-header section="Reports & Recovery" title="Daily Token Summary" description="Service-wise daily counts grouped by service date and issuing point.">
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
                <label class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">Service Date From</label>
                <input type="date" wire:model.live="date_from"
                       class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3 py-2 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">Service Date To</label>
                <input type="date" wire:model.live="date_to"
                       class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3 py-2 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">Category</label>
                <select wire:model.live="category_id"
                        class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3 py-2 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                    <option value="">All Categories</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">Service</label>
                <select wire:model.live="service_id"
                        class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3 py-2 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                    <option value="">All Services</option>
                    @foreach($services as $s)
                        <option value="{{ $s->id }}">{{ $s->token_prefix }} — {{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">Token Issuer</label>
                <select wire:model.live="issuer_id"
                        class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3 py-2 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                    <option value="">All Issuers</option>
                    @foreach($issuers as $i)
                        <option value="{{ $i->id }}">{{ $i->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </x-ui.card>

    <x-ui.card :padding="false">
        <div class="px-5 py-3.5 border-b border-[#DCE5EC] flex items-center justify-between text-xs text-[#64748B]">
            <span class="font-medium">{{ $rows->count() }} {{ Str::plural('row', $rows->count()) }}</span>
            <span wire:loading class="text-[#00796B] font-semibold">Refreshing...</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#DCE5EC] text-sm">
                <thead class="bg-[#EFF3F8]/70 text-[#64748B]">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Service Date</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Category</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Service</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider">Issued</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider">Waiting</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider">Called</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider">Completed</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider">Skipped</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider">Cancelled</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DCE5EC] bg-white">
                    @forelse($rows as $row)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-[#0F172A]">{{ $row->token_date }}</td>
                            <td class="px-4 py-3.5 text-[#64748B]">{{ $row->category_name }}</td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#E2F5F1] text-[#00534C] font-mono text-xs font-bold mr-1.5">{{ $row->token_prefix }}</span>
                                <span class="font-semibold text-[#0F172A]">{{ $row->service_name }}</span>
                            </td>
                            <td class="px-4 py-3.5 text-right font-bold text-[#0F172A] tabular-nums">{{ $row->total_issued }}</td>
                            <td class="px-4 py-3.5 text-right font-semibold text-[#D97706] tabular-nums">{{ $row->waiting_count }}</td>
                            <td class="px-4 py-3.5 text-right font-semibold text-[#00796B] tabular-nums">{{ $row->called_count }}</td>
                            <td class="px-4 py-3.5 text-right font-semibold text-[#16A34A] tabular-nums">{{ $row->completed_count }}</td>
                            <td class="px-4 py-3.5 text-right text-[#64748B] tabular-nums">{{ $row->skipped_count }}</td>
                            <td class="px-5 py-3.5 text-right text-[#DC2626] tabular-nums">{{ $row->cancelled_count }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <x-ui.empty-state title="No summary data found" description="Try widening your date range or clearing filters." icon="daily-summary" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
</div>
