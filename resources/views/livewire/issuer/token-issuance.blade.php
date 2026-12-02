<div class="space-y-6"
     x-data="{}"
     x-on:token-issued.window="window.open($event.detail.printUrl, '_blank', 'width=420,height=640')">

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="text-xs font-semibold uppercase tracking-wider text-teal-700">Issuing Point</div>
            <h1 class="text-xl font-bold text-slate-900">{{ $issuer?->name ?? 'Unassigned Issuer' }}</h1>
            @if($issuer?->location)
                <p class="text-sm text-slate-500">{{ $issuer->location }}</p>
            @endif
        </div>
        @if($issuer && ! $issuer->is_active)
            <div class="rounded-lg bg-rose-50 border border-rose-300 px-4 py-2 text-sm font-medium text-rose-900">
                This issuing point is currently inactive.
            </div>
        @endif
    </div>

    @if($lastIssuedTokenNo)
        <div class="bg-emerald-50 border border-emerald-300 rounded-xl p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-emerald-800">
                    {{ $lastReused ? 'Existing Token Returned' : 'Token Issued' }}
                </div>
                <div class="flex items-baseline gap-3 mt-1">
                    <span class="text-3xl font-extrabold font-mono text-emerald-950">{{ $lastIssuedTokenNo }}</span>
                    <span class="text-sm font-medium text-emerald-900">{{ $lastIssuedServiceName }}</span>
                </div>
                @if($lastOpenCountersCount === 0)
                    <p class="mt-1 text-xs font-semibold text-amber-800">
                        Notice: No counter is currently open for this service. Token is queued and waiting.
                    </p>
                @endif
            </div>
            <a href="{{ route('issuer.tokens.print', ['token' => $lastIssuedTokenId, 'autoprint' => 1]) }}"
               target="_blank"
               class="rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">
                Open / Print Receipt
            </a>
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-900">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-5">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-900">Select Service</h2>
                <span class="text-xs text-slate-500">Today ({{ $today }})</span>
            </div>

            @if($services->isEmpty())
                <div class="rounded-lg border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">
                    No active services are assigned to this issuing point.
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach($services as $svc)
                        @php
                            $isSelected = $selectedServiceId === $svc->id;
                            $noActiveCounter = $svc->active_counters_count === 0;
                        @endphp
                        <button type="button"
                                wire:click="selectService({{ $svc->id }})"
                                class="text-left rounded-xl border-2 p-4 transition cursor-pointer {{ $isSelected ? 'border-teal-700 bg-teal-50 ring-2 ring-teal-600/20' : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50' }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold font-mono {{ $isSelected ? 'bg-teal-700 text-white' : 'bg-slate-100 text-slate-800' }}">
                                    {{ $svc->token_prefix }}
                                </span>
                                <span class="text-xs font-medium text-slate-500">
                                    Waiting: <strong class="text-slate-900">{{ $svc->today_waiting_count }}</strong>
                                    &middot; Issued: <strong class="text-slate-900">{{ $svc->today_total_count }}</strong>
                                </span>
                            </div>
                            <div class="mt-2.5 text-lg font-bold text-slate-900">{{ $svc->name }}</div>
                            <div class="mt-1 text-xs text-slate-500 flex items-center justify-between">
                                <span>{{ $svc->category?->name }}</span>
                                @if($noActiveCounter)
                                    <span class="text-rose-700 font-semibold">No active counter</span>
                                @elseif($svc->open_counters_count === 0)
                                    <span class="text-amber-700 font-medium">Counters closed</span>
                                @else
                                    <span class="text-emerald-700 font-medium">{{ $svc->open_counters_count }} counter open</span>
                                @endif
                            </div>
                        </button>
                    @endforeach
                </div>
            @endif

            <div class="pt-3 border-t border-slate-200 flex flex-wrap items-center justify-between gap-4">
                <div>
                    @if($selectedService)
                        <div class="text-xs text-slate-500">Selected Service</div>
                        <div class="text-base font-bold text-slate-900">
                            {{ $selectedService->name }}
                            <span class="font-mono text-teal-800">({{ $selectedService->token_prefix }})</span>
                        </div>
                    @else
                        <div class="text-sm text-slate-500">Tap a service tile above to issue a token.</div>
                    @endif
                </div>

                <button type="button"
                        wire:click="issueAndPrint"
                        wire:loading.attr="disabled"
                        wire:target="issueAndPrint"
                        @if(! $selectedService) disabled @endif
                        class="rounded-xl bg-teal-700 px-8 py-4 text-base font-bold text-white shadow-sm hover:bg-teal-800 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer">
                    <span wire:loading.remove wire:target="issueAndPrint">Issue &amp; Print Token</span>
                    <span wire:loading wire:target="issueAndPrint">Issuing Token...</span>
                </button>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-4">
            <h2 class="text-base font-semibold text-slate-900">Recent Tokens (This Desk)</h2>

            @if($cancellingTokenId)
                <div class="rounded-lg border border-rose-300 bg-rose-50 p-3 space-y-2">
                    <div class="text-xs font-semibold text-rose-900">Confirm Token Cancellation</div>
                    <form wire:submit="confirmCancel" class="space-y-2">
                        <input type="text" wire:model="cancelReason" placeholder="Optional short reason..."
                               class="w-full rounded border border-rose-300 bg-white px-2.5 py-1.5 text-xs focus:outline-none">
                        <div class="flex items-center gap-2">
                            <button type="submit" class="rounded bg-rose-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-800 cursor-pointer">
                                Confirm Cancel
                            </button>
                            <button type="button" wire:click="dismissCancel" class="rounded border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 cursor-pointer">
                                Keep
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            <div class="divide-y divide-slate-100 max-h-[480px] overflow-y-auto">
                @forelse($recentTokens as $tok)
                    <div class="py-3 flex items-center justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-mono font-bold text-slate-900">{{ $tok->token_no }}</span>
                                <span class="text-xs px-2 py-0.5 rounded-full font-medium
                                    @if($tok->status === \App\Enums\TokenStatus::WAITING) bg-amber-100 text-amber-900
                                    @elseif($tok->status === \App\Enums\TokenStatus::CALLED) bg-teal-100 text-teal-900
                                    @elseif($tok->status === \App\Enums\TokenStatus::COMPLETED) bg-emerald-100 text-emerald-900
                                    @elseif($tok->status === \App\Enums\TokenStatus::SKIPPED) bg-slate-200 text-slate-800
                                    @else bg-rose-100 text-rose-900 @endif">
                                    {{ $tok->status->label() }}
                                </span>
                            </div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                {{ $tok->service?->name }} &middot; {{ \App\Support\TqmsTime::formatLocal($tok->issued_at, 'h:i A') }}
                            </div>
                        </div>

                        <div class="flex items-center gap-2 text-xs">
                            <button type="button"
                                    wire:click="reprint({{ $tok->id }})"
                                    class="rounded border border-slate-300 px-2.5 py-1 font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                                Reprint
                            </button>
                            @if($tok->status === \App\Enums\TokenStatus::WAITING && $tok->issued_by === auth()->id())
                                <button type="button"
                                        wire:click="promptCancel({{ $tok->id }})"
                                        class="rounded border border-rose-300 px-2.5 py-1 font-medium text-rose-700 hover:bg-rose-50 cursor-pointer">
                                    Cancel
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-slate-500">No tokens issued today at this desk.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
