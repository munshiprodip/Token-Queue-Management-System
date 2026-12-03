<div class="space-y-6">
    <div class="rounded-2xl border border-[#DCE5EC] bg-gradient-to-br from-[#EFF3F8] to-white p-6 flex flex-col sm:flex-row sm:items-center gap-5">
        @include('partials.org-logo', ['sizeClass' => 'w-16 h-16 flex-shrink-0', 'textClass' => 'text-xl'])
        <div class="min-w-0">
            <div class="text-xs font-bold uppercase tracking-wider text-[#00796B]">Built-in Operations &amp; Support Guide</div>
            <h2 class="mt-1 text-xl sm:text-2xl font-extrabold text-[#0F172A] break-words">{{ $org['organization_name'] ?? 'Hospital Token & Queue Management System' }}</h2>
            <p class="mt-1 text-sm text-[#64748B]">
                Token Issuing &amp; Queue Management System (TQMS) — Manual v{{ \App\Support\UserManual::VERSION }} (Updated {{ \App\Support\UserManual::LAST_UPDATED }})
            </p>
        </div>
    </div>

    <div class="space-y-3 text-sm text-[#0F172A] leading-relaxed">
        <p>
            Welcome to the integrated User Manual. This guide documents every active workflow, screen, field, and operational rule in the Token &amp; Queue Management System so hospital administrators, counter operators, and IT support staff can operate the system reliably without external manuals.
        </p>
    </div>

    {{-- End-to-End Workflow Diagram --}}
    <div class="rounded-2xl border border-[#DCE5EC] bg-[#EFF3F8]/60 p-5 space-y-3">
        <h3 class="text-sm font-bold text-[#0F172A]">Complete Operational Workflow</h3>
        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
            @foreach([
                '1. Service Category Setup',
                '2. Service Setup',
                '3. Token Issuer Configuration',
                '4. Service Counter Configuration',
                '5. User Assignment',
                '6. Token Issuing (Kiosk)',
                '7. Counter Call',
                '8. Queue Display',
                '9. Service Completion',
                '10. Reports',
            ] as $idx => $step)
                <span class="inline-flex items-center rounded-xl border border-[#DCE5EC] bg-white px-3 py-1.5 text-[#0F172A] shadow-2xs">
                    {{ $step }}
                </span>
                @if($idx < 9)
                    <span class="text-[#00796B] font-bold" aria-hidden="true">&rarr;</span>
                @endif
            @endforeach
        </div>
    </div>

    {{-- User Roles --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="rounded-2xl border border-[#DCE5EC] bg-white p-4 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-sm font-bold text-[#0F172A]">Administrator</span>
                <x-ui.badge variant="teal">ADMIN</x-ui.badge>
            </div>
            <p class="text-xs text-[#64748B] leading-relaxed">
                Configures service categories, services, token issuers (kiosks), service counters, staff accounts, branding, 80 mm print layouts, voice announcements, display advertisements, reports, token recovery, and service-wise resets.
            </p>
        </div>

        <div class="rounded-2xl border border-[#DCE5EC] bg-white p-4 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-sm font-bold text-[#0F172A]">Counter Operator</span>
                <x-ui.badge variant="info">COUNTER_OPERATOR</x-ui.badge>
            </div>
            <p class="text-xs text-[#64748B] leading-relaxed">
                Signs in to operate their assigned service counter: opens/closes the counter, calls the next FIFO waiting patient, recalls announcements, completes or skips tokens, and requeues skipped patients.
            </p>
        </div>
    </div>

    {{-- Quick Links --}}
    <div class="space-y-3">
        <h3 class="text-sm font-bold text-[#0F172A]">Quick Start &amp; Frequently Used Chapters</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @foreach($chapters as $ch)
                @if(in_array($ch['slug'], ['introduction', 'counter-operations', 'self-service-kiosk', 'queue-display', 'token-issuers', 'token-print-settings', 'reports', 'troubleshooting'], true))
                    <a href="{{ route('manual.show', ['chapter' => $ch['slug']]) }}"
                       class="rounded-xl border border-[#DCE5EC] bg-white p-3.5 hover:border-[#00796B] hover:bg-[#E2F5F1]/30 transition flex items-start gap-3">
                        <span class="w-8 h-8 rounded-lg bg-[#E2F5F1] text-[#00796B] font-mono text-xs font-bold flex items-center justify-center flex-shrink-0">
                            {{ $ch['number'] }}
                        </span>
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-[#0F172A]">{{ $ch['title'] }}</div>
                            <div class="text-xs text-[#64748B] line-clamp-2">{{ $ch['summary'] }}</div>
                        </div>
                    </a>
                @endif
            @endforeach
        </div>
    </div>
</div>
