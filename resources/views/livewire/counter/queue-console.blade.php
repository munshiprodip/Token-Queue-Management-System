<div class="space-y-6" wire:poll.5s>
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="font-mono text-sm font-bold px-2.5 py-0.5 rounded bg-slate-900 text-white">
                    {{ $counter?->code ?? '—' }}
                </span>
                <h1 class="text-xl font-bold text-slate-900">{{ $counter?->name ?? 'Unassigned Counter' }}</h1>
                @if($isOwner)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                        Open (Yours)
                    </span>
                @elseif($occupiedByOther)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-900">
                        Open by {{ $counter->operator?->name }}
                    </span>
                @else
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-200 text-slate-700">
                        Closed
                    </span>
                @endif
            </div>
            @if($counter?->location)
                <p class="text-sm text-slate-500 mt-1">{{ $counter->location }}</p>
            @endif
        </div>

        <div class="flex items-center gap-3">
            <x-ui.help-link chapter="counter-operations" label="Guide" />
            @if($counter && ! $counter->is_active)
                <span class="text-sm font-semibold text-rose-700">Counter is inactive</span>
            @elseif(! $counter?->is_open)
                <button type="button" wire:click="openCounter" wire:loading.attr="disabled"
                        class="rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-teal-800 cursor-pointer">
                    Open Counter
                </button>
            @elseif($isOwner)
                <button type="button" wire:click="closeCounter" wire:loading.attr="disabled"
                        @if($currentToken) disabled @endif
                        class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer">
                    Close Counter
                </button>
            @endif
        </div>
    </div>

    @if($notice)
        <div class="rounded-xl border border-teal-300 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-950">
            {{ $notice }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-900">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <div class="flex flex-wrap items-center justify-between gap-6">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Current Token</div>
                @if($currentToken)
                    <div class="mt-2 flex items-baseline gap-4">
                        <span class="text-5xl font-extrabold font-mono text-teal-800">{{ $currentToken->token_no }}</span>
                        <div>
                            <div class="text-lg font-bold text-slate-900">{{ $currentToken->service?->name }}</div>
                            <div class="text-xs text-slate-500">
                                Called at {{ \App\Support\TqmsTime::formatLocal($currentToken->called_at, 'h:i:s A') }}
                                @if($currentToken->token_date !== $today)
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 font-semibold">
                                        Prior Day ({{ $currentToken->token_date }})
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                @else
                    <div class="mt-2 text-2xl font-bold text-slate-400">No Active Token</div>
                    <p class="text-sm text-slate-500 mt-1">
                        @if($isOwner)
                            Press <strong>Call Next</strong> to serve the next waiting patient.
                        @else
                            Open the counter to begin calling tokens.
                        @endif
                    </p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-3">
                @if($isOwner && ! $currentToken)
                    <button type="button" wire:click="callNext" wire:loading.attr="disabled" wire:target="callNext"
                            class="rounded-xl bg-teal-700 px-8 py-4 text-lg font-bold text-white shadow-sm hover:bg-teal-800 disabled:opacity-50 cursor-pointer">
                        Call Next
                    </button>
                @endif

                @if($isOwner && $currentToken)
                    <button type="button" wire:click="recall({{ $currentToken->id }})" wire:loading.attr="disabled"
                            class="rounded-xl bg-amber-600 px-6 py-4 text-base font-bold text-white shadow-sm hover:bg-amber-700 disabled:opacity-50 cursor-pointer">
                        Recall
                    </button>
                    <button type="button" wire:click="complete({{ $currentToken->id }})" wire:loading.attr="disabled"
                            class="rounded-xl bg-emerald-700 px-6 py-4 text-base font-bold text-white shadow-sm hover:bg-emerald-800 disabled:opacity-50 cursor-pointer">
                        Complete
                    </button>
                    <button type="button" wire:click="completeAndCallNext({{ $currentToken->id }})" wire:loading.attr="disabled"
                            class="rounded-xl bg-teal-700 px-6 py-4 text-base font-bold text-white shadow-sm hover:bg-teal-800 disabled:opacity-50 cursor-pointer">
                        Complete &amp; Call Next
                    </button>
                    <button type="button" wire:click="skip({{ $currentToken->id }})" wire:loading.attr="disabled"
                            class="rounded-xl bg-slate-700 px-6 py-4 text-base font-bold text-white shadow-sm hover:bg-slate-800 disabled:opacity-50 cursor-pointer">
                        Skip
                    </button>
                @endif
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-semibold text-slate-900">Waiting Queue (Today)</h2>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-900">
                    {{ $waitingTokens->count() }}
                </span>
            </div>

            <div class="divide-y divide-slate-100 max-h-96 overflow-y-auto">
                @forelse($waitingTokens as $idx => $tok)
                    <div class="py-2.5 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="text-xs font-semibold text-slate-400 w-5">{{ $idx + 1 }}.</span>
                            <span class="font-mono font-bold text-slate-900">{{ $tok->token_no }}</span>
                            <span class="text-sm text-slate-700">{{ $tok->service?->name }}</span>
                        </div>
                        <span class="text-xs text-slate-500">
                            {{ \App\Support\TqmsTime::formatLocal($tok->queued_at, 'h:i:s A') }}
                        </span>
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-slate-500">No waiting tokens for your eligible services.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-semibold text-slate-900">Skipped Today (Eligible)</h2>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-200 text-slate-800">
                    {{ $skippedTokens->count() }}
                </span>
            </div>

            <div class="divide-y divide-slate-100 max-h-96 overflow-y-auto">
                @forelse($skippedTokens as $tok)
                    <div class="py-2.5 flex items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-mono font-bold text-slate-900">{{ $tok->token_no }}</span>
                                <span class="text-sm text-slate-700">{{ $tok->service?->name }}</span>
                            </div>
                            <div class="text-xs text-slate-500">
                                Skipped at {{ $tok->counter?->code ?? '—' }} &middot; {{ \App\Support\TqmsTime::formatLocal($tok->last_updated_at, 'h:i A') }}
                            </div>
                        </div>
                        @if($isOwner)
                            <button type="button" wire:click="requeue({{ $tok->id }})" wire:loading.attr="disabled"
                                    class="rounded-lg border border-teal-700 px-3 py-1.5 text-xs font-semibold text-teal-700 hover:bg-teal-50 cursor-pointer">
                                Requeue
                            </button>
                        @endif
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-slate-500">No skipped tokens today.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
