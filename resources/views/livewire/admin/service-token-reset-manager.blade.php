<div class="space-y-6">
    <x-ui.page-header section="Reports & Recovery" title="Reset Service Tokens"
                      description="Safely cancel waiting/skipped queues or reset an unused service date sequence with concurrency locking and audit history.">
        <x-slot:actions>
            <x-ui.help-link chapter="recovery-and-reset" />
        </x-slot:actions>
    </x-ui.page-header>

    @error('reset')
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-3.5 text-sm font-semibold text-[#DC2626]">
            {{ $message }}
        </div>
    @enderror

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
        {{-- Left: Reset Form --}}
        <form wire:submit="promptConfirmation" class="xl:col-span-1">
            <x-ui.card>
                <x-slot:header>
                    <div>
                        <h2 class="text-base font-bold text-[#0F172A]">Reset Scope &amp; Action</h2>
                        <p class="text-xs text-[#64748B]">Operates strictly on Service + Token Service Date (Asia/Dhaka).</p>
                    </div>
                </x-slot:header>

                <div class="space-y-4">
                    <div>
                        <label for="reset_category" class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">
                            Service Category Filter
                        </label>
                        <select id="reset_category" wire:model.live="category_id"
                                class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                            <option value="">All Categories</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="reset_service" class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">
                            Service <span class="text-[#DC2626]">*</span>
                        </label>
                        <select id="reset_service" wire:model.live="service_id" required
                                class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                            <option value="">Select service...</option>
                            @foreach($services as $svc)
                                <option value="{{ $svc->id }}">{{ $svc->token_prefix }} — {{ $svc->name }}</option>
                            @endforeach
                        </select>
                        @error('service_id') <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="reset_date" class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">
                            Token Service Date <span class="text-[#DC2626]">*</span>
                        </label>
                        <input id="reset_date" type="date" wire:model.live="token_date" min="{{ $today }}" required
                               class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                        <p class="mt-1 text-[11px] text-[#64748B]">Today ({{ $today }}) or future advance-issuance dates only.</p>
                        @error('token_date') <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="reset_type" class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">
                            Reset Type <span class="text-[#DC2626]">*</span>
                        </label>
                        <select id="reset_type" wire:model.live="reset_type" required
                                class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                            <option value="{{ \App\Services\ServiceTokenResetService::TYPE_WAITING_QUEUE }}">
                                Reset Waiting Queue (Cancel WAITING &amp; SKIPPED)
                            </option>
                            <option value="{{ \App\Services\ServiceTokenResetService::TYPE_TOKEN_SEQUENCE }}">
                                Reset Token Sequence (Start from 001 if unused)
                            </option>
                        </select>
                        @error('reset_type') <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="reset_reason" class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">
                            Reset Reason <span class="text-[#DC2626]">*</span>
                        </label>
                        <textarea id="reset_reason" wire:model="reason" rows="2" required maxlength="255"
                                  placeholder="Explain why this service reset is being performed..."
                                  class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none"></textarea>
                        @error('reason') <p class="mt-1 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>

                    <div class="rounded-xl border border-[#DCE5EC] bg-[#EFF3F8]/60 p-3">
                        <label class="flex items-start gap-2.5 text-xs font-medium text-[#0F172A] cursor-pointer">
                            <input type="checkbox" wire:model="confirmed"
                                   class="mt-0.5 rounded border-[#DCE5EC] text-[#00796B] focus:ring-[#00796B]">
                            <span>I understand that queue cancellations and sequence resets are permanently audited and cannot be undone.</span>
                        </label>
                        @error('confirmed') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>
                </div>

                <x-slot:footer>
                    <div class="flex justify-end">
                        <x-ui.button variant="danger" type="submit" wire:loading.attr="disabled">
                            Review &amp; Reset
                        </x-ui.button>
                    </div>
                </x-slot:footer>
            </x-ui.card>
        </form>

        {{-- Right: Live Database Summary --}}
        <div class="xl:col-span-2 space-y-6">
            @if($summary)
                <x-ui.card>
                    <x-slot:header>
                        <div>
                            <h2 class="text-base font-bold text-[#0F172A]">
                                Live Queue &amp; Sequence Summary — {{ $summary['service']->name }} ({{ $summary['token_date'] }})
                            </h2>
                            <p class="text-xs text-[#64748B]">Actual database state across all token issuers and service counters.</p>
                        </div>
                        <span wire:loading class="text-xs font-semibold text-[#00796B]">Refreshing...</span>
                    </x-slot:header>

                    <div class="space-y-5">
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            <x-ui.stat-card label="Total Issued" :value="$summary['total_issued']" tone="teal" />
                            <x-ui.stat-card label="Waiting" :value="$summary['waiting_count']" tone="amber" />
                            <x-ui.stat-card label="Called" :value="$summary['called_count']" tone="sky" />
                            <x-ui.stat-card label="Completed" :value="$summary['completed_count']" tone="emerald" />
                            <x-ui.stat-card label="Skipped" :value="$summary['skipped_count']" tone="orange" />
                            <x-ui.stat-card label="Cancelled" :value="$summary['cancelled_count']" tone="rose" />
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 rounded-2xl border border-[#DCE5EC] bg-[#EFF3F8]/60 p-4">
                            <div>
                                <div class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Last Issued Token</div>
                                <div class="mt-1 text-lg font-extrabold font-mono text-[#0F172A]">
                                    {{ $summary['last_token_no'] ?? 'None' }}
                                </div>
                            </div>
                            <div>
                                <div class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Current Sequence</div>
                                <div class="mt-1 text-lg font-extrabold font-mono text-[#0F172A]">
                                    {{ $summary['current_sequence'] }}
                                </div>
                            </div>
                            <div>
                                <div class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">Expected Next Token</div>
                                <div class="mt-1 text-lg font-extrabold font-mono text-[#00796B]">
                                    {{ $reset_type === \App\Services\ServiceTokenResetService::TYPE_TOKEN_SEQUENCE
                                        ? $summary['next_after_sequence_reset']
                                        : $summary['next_after_queue_reset'] }}
                                </div>
                            </div>
                        </div>

                        @if($summary['called_count'] > 0)
                            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-semibold text-amber-900">
                                Active CALLED tokens exist ({{ $summary['called_count'] }}). Complete or skip active counter tokens before resetting the waiting queue.
                            </div>
                        @endif
                    </div>
                </x-ui.card>
            @endif
        </div>
    </div>

    {{-- Reset Audit History --}}
    <x-ui.card :padding="false">
        <x-slot:header>
            <div>
                <h2 class="text-base font-bold text-[#0F172A]">Reset Audit History</h2>
                <p class="text-xs text-[#64748B]">Permanent log of service-wise queue and sequence resets.</p>
            </div>
        </x-slot:header>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#DCE5EC] text-xs sm:text-sm">
                <thead class="bg-[#EFF3F8]/70 text-[#64748B]">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">ID</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Service</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Service Date</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Reset Type</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Sequence</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider">Affected</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Reason</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Reset By</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Timestamp</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DCE5EC] bg-white">
                    @forelse($history as $item)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-4 py-3 font-mono text-xs text-[#64748B]">#{{ $item->id }}</td>
                            <td class="px-4 py-3 font-semibold text-[#0F172A]">
                                {{ $item->service?->token_prefix }} — {{ $item->service?->name }}
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-[#0F172A]">{{ $item->token_date }}</td>
                            <td class="px-4 py-3">
                                <x-ui.badge :variant="$item->reset_type === \App\Services\ServiceTokenResetService::TYPE_WAITING_QUEUE ? 'warning' : 'info'">
                                    {{ $item->reset_type === \App\Services\ServiceTokenResetService::TYPE_WAITING_QUEUE ? 'Waiting Queue' : 'Token Sequence' }}
                                </x-ui.badge>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-[#0F172A]">
                                {{ $item->previous_sequence }} &rarr; {{ $item->new_sequence }}
                            </td>
                            <td class="px-4 py-3 text-right font-bold tabular-nums text-[#0F172A]">{{ $item->affected_tokens_count }}</td>
                            <td class="px-4 py-3 text-[#64748B] max-w-xs break-words">{{ $item->reason }}</td>
                            <td class="px-4 py-3 text-[#0F172A]">{{ $item->resetBy?->name ?? '—' }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-[#64748B] whitespace-nowrap">
                                {{ \App\Support\TqmsTime::formatLocal($item->reset_at, 'Y-m-d H:i:s') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <x-ui.empty-state title="No service token resets recorded" description="Executed queue or sequence resets will be logged here." icon="token-details" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($history->hasPages())
            <div class="px-5 py-3.5 border-t border-[#DCE5EC]">
                {{ $history->links() }}
            </div>
        @endif
    </x-ui.card>

    {{-- Confirmation Dialog --}}
    @if($summary)
        <x-ui.modal :show="$showConfirmModal" title="Confirm Service Token Reset"
                    subtitle="Review the exact scope and impact before committing this reset."
                    closeAction="dismissConfirmation" maxWidth="max-w-lg">
            <div class="space-y-4 text-sm">
                <div class="rounded-xl border border-[#DCE5EC] bg-[#EFF3F8]/60 p-4 space-y-2 text-xs">
                    <div class="flex justify-between gap-2">
                        <span class="text-[#64748B]">Service:</span>
                        <span class="font-bold text-[#0F172A]">{{ $summary['service']->token_prefix }} — {{ $summary['service']->name }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-[#64748B]">Token Service Date:</span>
                        <span class="font-mono font-bold text-[#0F172A]">{{ $summary['token_date'] }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-[#64748B]">Reset Type:</span>
                        <span class="font-bold text-[#0F172A]">
                            {{ $reset_type === \App\Services\ServiceTokenResetService::TYPE_WAITING_QUEUE ? 'Reset Waiting Queue' : 'Reset Token Sequence' }}
                        </span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-[#64748B]">Affected Tokens:</span>
                        <span class="font-bold text-[#DC2626]">
                            {{ $reset_type === \App\Services\ServiceTokenResetService::TYPE_WAITING_QUEUE ? $summary['affected_queue_count'] : 0 }}
                        </span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-[#64748B]">Current Sequence:</span>
                        <span class="font-mono font-bold text-[#0F172A]">{{ $summary['current_sequence'] }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-[#64748B]">Expected Next Token:</span>
                        <span class="font-mono font-bold text-[#00796B]">
                            {{ $reset_type === \App\Services\ServiceTokenResetService::TYPE_TOKEN_SEQUENCE
                                ? $summary['next_after_sequence_reset']
                                : $summary['next_after_queue_reset'] }}
                        </span>
                    </div>
                    <div class="pt-2 border-t border-[#DCE5EC]">
                        <span class="text-[#64748B] block mb-0.5">Reason:</span>
                        <span class="font-medium text-[#0F172A]">{{ $reason }}</span>
                    </div>
                </div>

                <p class="text-xs text-[#64748B]">
                    @if($reset_type === \App\Services\ServiceTokenResetService::TYPE_WAITING_QUEUE)
                        All <strong>WAITING</strong> and <strong>SKIPPED</strong> tokens for this service and date will be marked <strong>CANCELLED</strong>. Completed tokens, historical records, and the current token sequence will be preserved.
                    @else
                        The unused sequence for this service and date will be reset so the next issued token starts at <strong>{{ $summary['next_after_sequence_reset'] }}</strong>. Other services and other dates will not be affected.
                    @endif
                </p>

                <div class="flex items-center justify-end gap-2.5 pt-2">
                    <x-ui.button variant="secondary" wire:click="dismissConfirmation">Cancel</x-ui.button>
                    <x-ui.button variant="danger" wire:click="executeReset" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="executeReset">Confirm Reset</span>
                        <span wire:loading wire:target="executeReset">Resetting...</span>
                    </x-ui.button>
                </div>
            </div>
        </x-ui.modal>
    @endif
</div>
