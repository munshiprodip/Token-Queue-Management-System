<div class="space-y-6">
    @include('partials.report-header')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Token Details &amp; Recovery</h1>
            <p class="text-sm text-slate-500">Audit token lifecycle timestamps and resolve stranded or prior-day pending tokens.</p>
        </div>
        <a href="{{ $csvUrl }}"
           class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
            Export CSV
        </a>
    </div>

    @if($recoveringToken)
        <div class="bg-amber-50 border border-amber-300 rounded-xl p-4 space-y-3">
            <div class="text-sm font-bold text-amber-950">
                Recovery Action for Token {{ $recoveringToken->token_no }} ({{ $recoveringToken->status->value }})
            </div>
            <form wire:submit="executeRecovery" class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-amber-900 mb-1">Reason (Required)</label>
                    <input type="text" wire:model="recoveryReason" required placeholder="Enter audit reason..."
                           class="w-full max-w-xl rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm focus:outline-none">
                    @error('recoveryReason') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    @error('recovery') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                </div>

                @if(in_array($recoveryAction, ['resolve_completed', 'resolve_skipped'], true) && $recoveringToken->counter_id)
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-amber-950">
                        <input type="checkbox" wire:model="releaseCounterOnResolve" class="rounded border-amber-400 text-amber-700">
                        <span>Also release counter {{ $recoveringToken->counter?->code }} ownership</span>
                    </label>
                @endif

                <div class="flex items-center gap-2">
                    <button type="submit" class="rounded-lg bg-amber-700 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-800 cursor-pointer">
                        Confirm Recovery
                    </button>
                    <button type="button" wire:click="cancelRecovery" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-medium text-slate-700 cursor-pointer">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Service Date From</label>
                <input type="date" wire:model.live="date_from" @if($only_prior_day_unresolved) disabled @endif
                       class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm disabled:bg-slate-100">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Service Date To</label>
                <input type="date" wire:model.live="date_to" @if($only_prior_day_unresolved) disabled @endif
                       class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm disabled:bg-slate-100">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Issued Date From</label>
                <input type="date" wire:model.live="issued_date_from"
                       class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Issued Date To</label>
                <input type="date" wire:model.live="issued_date_to"
                       class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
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
                <label class="block text-xs font-medium text-slate-600 mb-1">Status</label>
                <select wire:model.live="status" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st->value }}">{{ $st->label() }}</option>
                    @endforeach
                </select>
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
                <label class="block text-xs font-medium text-slate-600 mb-1">Issuer</label>
                <select wire:model.live="issuer_id" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    <option value="">All Issuers</option>
                    @foreach($issuers as $issuer)
                        <option value="{{ $issuer->id }}">{{ $issuer->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Current Counter</label>
                <select wire:model.live="counter_id" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    <option value="">All Counters</option>
                    @foreach($counters as $counter)
                        <option value="{{ $counter->id }}">{{ $counter->code }} — {{ $counter->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end pb-1.5">
                <label class="inline-flex items-center gap-2 text-sm font-medium text-amber-900 cursor-pointer">
                    <input type="checkbox" wire:model.live="only_prior_day_unresolved" class="rounded border-slate-300 text-amber-700">
                    <span>Prior-day unresolved only</span>
                </label>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-xs sm:text-sm">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-3 py-3 text-left font-semibold">Date / Token</th>
                    <th class="px-3 py-3 text-left font-semibold">Service / Issuer</th>
                    <th class="px-3 py-3 text-left font-semibold">Status</th>
                    <th class="px-3 py-3 text-left font-semibold">Counter</th>
                    <th class="px-3 py-3 text-left font-semibold">Issued (Dhaka)</th>
                    <th class="px-3 py-3 text-left font-semibold">First Call</th>
                    <th class="px-3 py-3 text-left font-semibold">Latest Call</th>
                    <th class="px-3 py-3 text-left font-semibold">Completed</th>
                    <th class="px-3 py-3 text-right font-semibold">Recovery</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($tokens as $tok)
                    @php
                        $recentCounter = $tok->counter?->code ?? $tok->events->first()?->counter?->code ?? '—';
                        $isPriorDay = $tok->token_date < $today;
                    @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="px-3 py-3">
                            <div class="font-mono font-bold text-slate-900">{{ $tok->token_no }}</div>
                            <div class="text-xs text-slate-500">{{ $tok->token_date }}</div>
                        </td>
                        <td class="px-3 py-3">
                            <div class="font-medium text-slate-900">{{ $tok->service?->name }}</div>
                            <div class="text-xs text-slate-500">
                                {{ $tok->issuer?->name }} &middot; {{ $tok->issuedBy?->name ?? 'Self-Service Kiosk' }}
                            </div>
                        </td>
                        <td class="px-3 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs font-medium
                                @if($tok->status === \App\Enums\TokenStatus::WAITING) bg-amber-100 text-amber-900
                                @elseif($tok->status === \App\Enums\TokenStatus::CALLED) bg-teal-100 text-teal-900
                                @elseif($tok->status === \App\Enums\TokenStatus::COMPLETED) bg-emerald-100 text-emerald-900
                                @elseif($tok->status === \App\Enums\TokenStatus::SKIPPED) bg-slate-200 text-slate-800
                                @else bg-rose-100 text-rose-900 @endif">
                                {{ $tok->status->label() }}
                            </span>
                        </td>
                        <td class="px-3 py-3 font-mono text-slate-700">{{ $recentCounter }}</td>
                        <td class="px-3 py-3 text-slate-600">{{ \App\Support\TqmsTime::formatLocal($tok->issued_at, 'h:i:s A') }}</td>
                        <td class="px-3 py-3 text-slate-600">{{ \App\Support\TqmsTime::formatLocal($tok->first_called_at, 'h:i:s A') }}</td>
                        <td class="px-3 py-3 text-slate-600">{{ \App\Support\TqmsTime::formatLocal($tok->called_at, 'h:i:s A') }}</td>
                        <td class="px-3 py-3 text-slate-600">{{ \App\Support\TqmsTime::formatLocal($tok->completed_at, 'h:i:s A') }}</td>
                        <td class="px-3 py-3 text-right space-x-1 whitespace-nowrap">
                            @if($tok->status === \App\Enums\TokenStatus::CALLED)
                                <button type="button" wire:click="startRecovery({{ $tok->id }}, 'resolve_completed')"
                                        class="text-xs font-semibold text-emerald-700 hover:underline cursor-pointer">
                                    Complete
                                </button>
                                <button type="button" wire:click="startRecovery({{ $tok->id }}, 'resolve_skipped')"
                                        class="text-xs font-semibold text-amber-700 hover:underline cursor-pointer">
                                    Skip
                                </button>
                            @elseif($tok->status === \App\Enums\TokenStatus::WAITING)
                                <button type="button" wire:click="startRecovery({{ $tok->id }}, 'cancel_waiting')"
                                        class="text-xs font-semibold text-rose-700 hover:underline cursor-pointer">
                                    Cancel
                                </button>
                            @elseif($tok->status === \App\Enums\TokenStatus::SKIPPED && $isPriorDay)
                                <button type="button" wire:click="startRecovery({{ $tok->id }}, 'cancel_prior_day')"
                                        class="text-xs font-semibold text-rose-700 hover:underline cursor-pointer">
                                    Cancel Prior-Day
                                </button>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-8 text-center text-slate-500">No tokens match the selected filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($tokens->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $tokens->links() }}
            </div>
        @endif
    </div>
</div>
