<div class="space-y-6">
    <x-ui.page-header section="Reports & Recovery" title="Token Details & Recovery" description="Audit individual token lifecycles, advance-issued tokens, and resolve stranded or prior-day pending tokens.">
        <x-slot:actions>
            <a href="{{ $csvUrl }}"
               class="inline-flex items-center gap-2 rounded-xl bg-[#00796B] px-4 py-2 text-sm font-semibold text-white hover:bg-[#00534C] transition shadow-xs">
                <x-ui.nav-icon name="download" class="w-4 h-4" />
                <span>Export CSV</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        <div class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div class="sm:col-span-2 lg:col-span-1">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">Token Search</label>
                    <input type="text" wire:model.live.debounce.250ms="search" placeholder="e.g. REG-001"
                           class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3 py-2 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">Service Date From</label>
                    <input type="date" wire:model.live="date_from" @disabled($only_prior_day_unresolved)
                           class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3 py-2 text-sm disabled:bg-slate-100 focus:border-[#00796B] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">Service Date To</label>
                    <input type="date" wire:model.live="date_to" @disabled($only_prior_day_unresolved)
                           class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3 py-2 text-sm disabled:bg-slate-100 focus:border-[#00796B] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">Issued Date From</label>
                    <input type="date" wire:model.live="issued_date_from"
                           class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3 py-2 text-sm focus:border-[#00796B] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">Issued Date To</label>
                    <input type="date" wire:model.live="issued_date_to"
                           class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3 py-2 text-sm focus:border-[#00796B] focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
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
                    <label class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">Issuer</label>
                    <select wire:model.live="issuer_id"
                            class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3 py-2 text-sm focus:border-[#00796B] focus:outline-none">
                        <option value="">All Issuers</option>
                        @foreach($issuers as $i)
                            <option value="{{ $i->id }}">{{ $i->name }}</option>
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
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">Status</label>
                    <select wire:model.live="status"
                            class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3 py-2 text-sm focus:border-[#00796B] focus:outline-none">
                        <option value="">All Statuses</option>
                        @foreach($statuses as $st)
                            <option value="{{ $st->value }}">{{ $st->value }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="pt-1 flex flex-wrap items-center justify-between gap-3">
                <label class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-[#D97706] cursor-pointer">
                    <input type="checkbox" wire:model.live="only_prior_day_unresolved"
                           class="rounded border-amber-300 text-[#D97706] focus:ring-[#D97706]">
                    <span>Show only prior-day unresolved tokens (before {{ $today }})</span>
                </label>

                <span wire:loading class="text-xs font-semibold text-[#00796B]">Loading tokens...</span>
            </div>
        </div>
    </x-ui.card>

    <x-ui.card :padding="false">
        <div class="px-5 py-3.5 border-b border-[#DCE5EC] flex items-center justify-between text-xs text-[#64748B]">
            <span class="font-medium">{{ $tokens->total() }} {{ Str::plural('token', $tokens->total()) }}</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#DCE5EC] text-xs sm:text-sm">
                <thead class="bg-[#EFF3F8]/70 text-[#64748B]">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Token</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Service Date</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Service</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Issuer</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Counter</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Issued</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">First / Latest Call</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Completed</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider">Recovery</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DCE5EC] bg-white">
                    @forelse($tokens as $token)
                        @php
                            $recentCounter = $token->counter?->code ?? $token->events->first()?->counter?->code;
                            $issuedLocalDate = $token->issued_at ? \App\Support\TqmsTime::formatLocal($token->issued_at, 'Y-m-d') : null;
                            $isAdvance = $issuedLocalDate && $token->token_date > $issuedLocalDate;
                            $badgeVariant = match($token->status) {
                                \App\Enums\TokenStatus::WAITING => 'warning',
                                \App\Enums\TokenStatus::CALLED => 'teal',
                                \App\Enums\TokenStatus::COMPLETED => 'success',
                                \App\Enums\TokenStatus::CANCELLED => 'danger',
                                default => 'neutral',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-4 py-3 font-mono font-bold text-[#0F172A]">{{ $token->token_no }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="font-mono text-xs text-[#0F172A]">{{ $token->token_date }}</span>
                                @if($isAdvance)
                                    <x-ui.badge variant="info" class="ml-1">Advance</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-medium text-[#0F172A]">{{ $token->service?->name }}</td>
                            <td class="px-4 py-3 text-[#64748B]">
                                <div>{{ $token->issuer?->name }}</div>
                                <div class="text-[11px]">{{ $token->issuedBy?->name ?? 'Self-Service Kiosk' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <x-ui.badge :variant="$badgeVariant">{{ $token->status->value }}</x-ui.badge>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-[#0F172A]">{{ $recentCounter ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-[#64748B] whitespace-nowrap">{{ \App\Support\TqmsTime::formatLocal($token->issued_at, 'Y-m-d H:i:s') }}</td>
                            <td class="px-4 py-3 text-xs text-[#64748B] whitespace-nowrap">
                                <div>{{ $token->first_called_at ? \App\Support\TqmsTime::formatLocal($token->first_called_at, 'H:i:s') : '—' }}</div>
                                <div class="text-[11px]">{{ $token->called_at ? \App\Support\TqmsTime::formatLocal($token->called_at, 'H:i:s') : '' }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-[#64748B] whitespace-nowrap">{{ $token->completed_at ? \App\Support\TqmsTime::formatLocal($token->completed_at, 'H:i:s') : '—' }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                @if($token->status === \App\Enums\TokenStatus::WAITING)
                                    @if($token->token_date < $today)
                                        <button type="button" wire:click="startRecovery({{ $token->id }}, 'cancel_prior_day')"
                                                class="rounded-lg bg-amber-50 border border-amber-200 px-2.5 py-1 text-xs font-semibold text-[#D97706] hover:bg-amber-100 cursor-pointer">
                                            Cancel Prior-Day
                                        </button>
                                    @else
                                        <button type="button" wire:click="startRecovery({{ $token->id }}, 'cancel_waiting')"
                                                class="rounded-lg bg-rose-50 border border-rose-200 px-2.5 py-1 text-xs font-semibold text-[#DC2626] hover:bg-rose-100 cursor-pointer">
                                            Cancel
                                        </button>
                                    @endif
                                @elseif($token->status === \App\Enums\TokenStatus::CALLED)
                                    <button type="button" wire:click="startRecovery({{ $token->id }}, 'resolve_completed')"
                                            class="rounded-lg bg-emerald-50 border border-emerald-200 px-2 py-1 text-xs font-semibold text-[#16A34A] hover:bg-emerald-100 cursor-pointer">
                                        Complete
                                    </button>
                                    <button type="button" wire:click="startRecovery({{ $token->id }}, 'resolve_skipped')"
                                            class="rounded-lg bg-slate-100 border border-[#DCE5EC] px-2 py-1 text-xs font-semibold text-[#0F172A] hover:bg-slate-200 cursor-pointer">
                                        Skip
                                    </button>
                                @elseif($token->status === \App\Enums\TokenStatus::SKIPPED && $token->token_date < $today)
                                    <button type="button" wire:click="startRecovery({{ $token->id }}, 'cancel_prior_day')"
                                            class="rounded-lg bg-amber-50 border border-amber-200 px-2.5 py-1 text-xs font-semibold text-[#D97706] hover:bg-amber-100 cursor-pointer">
                                        Cancel Prior-Day
                                    </button>
                                @else
                                    <span class="text-xs text-[#64748B]">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10">
                                <x-ui.empty-state title="No matching tokens found" description="Adjust your date, status, or search filters." icon="token-details" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tokens->hasPages())
            <div class="px-5 py-3.5 border-t border-[#DCE5EC]">
                {{ $tokens->links() }}
            </div>
        @endif
    </x-ui.card>

    <x-ui.modal :show="(bool) $recoveringToken"
                :title="'Confirm Recovery Action — '.($recoveringToken?->token_no ?? '')"
                subtitle="This recovery action is permanently recorded in the token audit log."
                closeAction="cancelRecovery">
        <form wire:submit="executeRecovery" class="space-y-4">
            <div>
                <label class="block text-sm font-semibold text-[#0F172A] mb-1.5">Audit Reason</label>
                <input type="text" wire:model="recoveryReason" required placeholder="Reason for administrative recovery..."
                       class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm focus:border-[#00796B] focus:outline-none">
                @error('recoveryReason') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
            </div>

            @if(in_array($recoveryAction, ['resolve_completed', 'resolve_skipped'], true))
                <div class="rounded-xl border border-[#DCE5EC] bg-[#EFF3F8]/60 p-3">
                    <x-ui.switch wire:model="releaseCounterOnResolve"
                                 label="Release counter ownership"
                                 description="Automatically close the counter if the operator is disconnected." />
                </div>
            @endif

            <div class="flex items-center justify-end gap-2.5 pt-2">
                <x-ui.button variant="secondary" wire:click="cancelRecovery">Cancel</x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled">Confirm Recovery</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</div>
