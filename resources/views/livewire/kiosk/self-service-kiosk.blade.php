<div @if(! $issuedReceipt) wire:poll.5s @endif
     x-data="{
        submitting: false,
        printing: false,
        resetTimer: null,
        lastLogoTapAt: 0,
        init() {
            window.__kioskPrintedNonces = window.__kioskPrintedNonces || new Set();
        },
        handleLogoTap(e) {
            if (e && e.isPrimary === false) return;
            if (e && e.pointerType === 'mouse' && e.button !== 0) return;
            if (this.submitting || this.printing || $wire.issuedReceipt) {
                this.lastLogoTapAt = 0;
                return;
            }
            const now = Date.now();
            const delta = now - this.lastLogoTapAt;
            if (this.lastLogoTapAt > 0 && delta >= 40 && delta <= 400) {
                this.lastLogoTapAt = 0;
                window.dispatchEvent(new CustomEvent('tqms-kiosk-exit'));
                try {
                    window.close();
                } catch (_) {}
                return;
            }
            this.lastLogoTapAt = now;
        },
        handlePrint(nonce) {
            if (!nonce || window.__kioskPrintedNonces.has(nonce)) {
                return;
            }
            this.printing = true;
            window.__kioskPrintedNonces.add(nonce);
            if (window.__kioskPrintedNonces.size > 50) {
                const first = window.__kioskPrintedNonces.values().next().value;
                window.__kioskPrintedNonces.delete(first);
            }
            if (this.resetTimer) {
                clearTimeout(this.resetTimer);
            }
            this.$nextTick(() => {
                requestAnimationFrame(() => {
                    const printNow = () => {
                        try {
                            window.print();
                        } catch (e) {
                            // Do not fail or re-issue if browser print throws
                        }
                        this.resetTimer = setTimeout(() => {
                            this.printing = false;
                            this.submitting = false;
                            $wire.resetForNextPatient();
                        }, 3000);
                    };

                    const waitForFontsAndPrint = () => {
                        const fontsReady = (document.fonts && document.fonts.ready)
                            ? document.fonts.ready.catch(() => {})
                            : Promise.resolve();
                        Promise.race([fontsReady, new Promise(r => setTimeout(r, 1000))]).then(printNow);
                    };

                    const logoImg = this.$el.querySelector('.kiosk-print-only img');
                    if (logoImg && !logoImg.complete) {
                        let done = false;
                        const finish = () => {
                            if (done) return;
                            done = true;
                            waitForFontsAndPrint();
                        };
                        logoImg.addEventListener('load', finish, { once: true });
                        logoImg.addEventListener('error', finish, { once: true });
                        setTimeout(finish, 1200);
                    } else {
                        waitForFontsAndPrint();
                    }
                });
            });
        }
    }"
    x-on:kiosk-print.window="handlePrint($event.detail.nonce)">

    {{-- Screen-only full-screen kiosk UI --}}
    <div class="kiosk-screen-only min-h-screen flex flex-col justify-between p-6 sm:p-10 max-w-6xl mx-auto">
        <header class="bg-white rounded-2xl border border-slate-200 shadow-sm px-6 py-5 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-4 min-w-0">
                <div id="kiosk-org-logo"
                     x-on:pointerup="handleLogoTap($event)"
                     style="touch-action: manipulation; user-select: none; -webkit-user-select: none; -webkit-touch-callout: none;">
                    @include('partials.org-logo', ['sizeClass' => 'w-14 h-14', 'textClass' => 'text-2xl'])
                </div>
                <div class="min-w-0">
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 break-words">{{ $org['organization_name'] }}</h1>
                    @if(! empty($org['subtitle']))
                        <p class="text-xs sm:text-sm font-medium text-slate-600">{{ $org['subtitle'] }}</p>
                    @endif
                    @if($isAvailable)
                        <p class="text-base font-semibold text-teal-700 mt-0.5">
                            {{ $issuer->name }}
                            @if($issuer->location)
                                <span class="text-slate-500 font-normal">&middot; {{ $issuer->location }}</span>
                            @endif
                        </p>
                    @endif
                </div>
            </div>

            @if($isAvailable)
                <div class="text-right">
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Working Hours</div>
                    <div class="text-sm font-bold text-slate-800">{{ $workingHoursLabel }}</div>
                </div>
            @endif
        </header>

        <main class="flex-1 flex flex-col justify-center py-8">
            @if(! $isAvailable)
                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-10 text-center max-w-xl mx-auto space-y-3">
                    <div class="text-sm font-bold uppercase tracking-widest text-rose-700">Kiosk Unavailable</div>
                    <h2 class="text-2xl font-bold text-slate-900">Self-Service Kiosk Not Active</h2>
                    <p class="text-base text-slate-600">
                        This kiosk is currently inactive or not configured. Please contact hospital reception.
                    </p>
                </div>
            @elseif(! $isOpenNow)
                <div class="bg-white rounded-3xl border-2 border-amber-400 shadow-md p-10 sm:p-14 text-center max-w-2xl mx-auto space-y-4">
                    <div class="inline-flex items-center px-4 py-1.5 rounded-full bg-amber-100 text-amber-900 text-sm font-bold uppercase tracking-wider">
                        Closed
                    </div>
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900">Token Issuing Closed</h2>
                    <p class="text-2xl font-bold text-amber-900">বর্তমানে টোকেন প্রদান বন্ধ রয়েছে</p>
                    <div class="pt-4 border-t border-slate-200 text-base text-slate-700">
                        Configured Working Hours: <strong class="text-slate-900">{{ $workingHoursLabel }}</strong>
                    </div>
                </div>
            @elseif($issuedReceipt)
                <div class="bg-white rounded-3xl border-2 border-emerald-500 shadow-lg p-10 sm:p-14 text-center max-w-2xl mx-auto space-y-5">
                    <div class="inline-flex items-center px-4 py-1.5 rounded-full bg-emerald-100 text-emerald-900 text-sm font-bold uppercase tracking-wider">
                        Token Issued
                    </div>

                    <div class="text-6xl sm:text-7xl font-black font-mono text-slate-950 tracking-tight">
                        {{ $issuedReceipt['token_no'] }}
                    </div>

                    <div class="text-2xl font-bold text-teal-800">
                        {{ $issuedReceipt['service_name'] }}
                    </div>

                    <div class="inline-block rounded-xl bg-slate-100 border border-slate-200 px-5 py-2 text-base font-bold text-slate-900">
                        Service Date: {{ $issuedReceipt['service_date_formatted'] }}
                    </div>

                    <div class="pt-3 border-t border-slate-200 space-y-1">
                        <p class="text-xl font-semibold text-slate-900">Please collect your printed token.</p>
                        <p class="text-lg text-slate-600">অনুগ্রহ করে আপনার প্রিন্ট করা টোকেন সংগ্রহ করুন।</p>
                    </div>

                    @if($issuedReceipt['open_counters_count'] === 0)
                        <p class="text-sm font-semibold text-amber-800">
                            All counters for this service are currently closed. Your token is queued.
                        </p>
                    @endif
                </div>
            @else
                <div class="space-y-8">
                    <div class="bg-teal-900 text-white rounded-2xl px-6 py-4 max-w-2xl mx-auto text-center shadow-sm space-y-1">
                        <div class="text-lg sm:text-xl font-extrabold tracking-tight">
                            Token Service Date: {{ $serviceDateEn }}
                        </div>
                        <div class="text-base sm:text-lg font-semibold text-teal-200">
                            সেবার তারিখ: {{ $serviceDateBn }}
                        </div>
                    </div>

                    <div class="text-center space-y-1.5">
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Select your desired service</h2>
                        <p class="text-xl sm:text-2xl font-semibold text-teal-800">আপনার প্রয়োজনীয় সেবা নির্বাচন করুন</p>
                    </div>

                    @if($errorMessage)
                        <div class="max-w-2xl mx-auto rounded-2xl border border-rose-300 bg-rose-50 px-5 py-4 text-center text-base font-medium text-rose-900">
                            {{ $errorMessage }}
                        </div>
                    @endif

                    @if($services->isEmpty())
                        <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-10 text-center text-lg text-slate-500 max-w-xl mx-auto">
                            No active services are currently available at this kiosk.
                        </div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                            @foreach($services as $svc)
                                @php $noActiveCounter = $svc->active_counters_count === 0; @endphp
                                <button type="button"
                                        x-on:click="if (submitting) return; submitting = true; $wire.selectAndIssue({{ $svc->id }}).finally(() => { if (!$wire.issuedReceipt) { submitting = false; } })"
                                        :disabled="submitting || {{ $noActiveCounter ? 'true' : 'false' }}"
                                        class="group rounded-3xl border-2 border-slate-200 bg-white p-8 text-left shadow-sm transition hover:border-teal-700 hover:bg-teal-50 active:scale-[0.99] disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer flex flex-col justify-between min-h-[160px]">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center px-3 py-1 rounded-lg bg-teal-700 text-white text-sm font-bold font-mono">
                                            {{ $svc->token_prefix }}
                                        </span>
                                        @if($noActiveCounter)
                                            <span class="text-xs font-semibold text-rose-700">Unavailable</span>
                                        @endif
                                    </div>
                                    <div class="mt-4">
                                        <div class="text-2xl font-extrabold text-slate-900 group-hover:text-teal-950">
                                            {{ $svc->name }}
                                        </div>
                                        <div class="text-sm text-slate-500 mt-1">{{ $svc->category?->name }}</div>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </main>

        <footer class="text-center text-xs text-slate-500">
            {{ $org['organization_name'] }} &middot; Self-Service Token Kiosk
        </footer>
    </div>

    {{-- Isolated print-only 58/80mm thermal receipt --}}
    @if($issuedReceipt)
        <div class="kiosk-print-only hidden">
            @include('partials.token-receipt', [
                'org' => $org,
                'ps' => $printSettings,
                'tokenData' => $issuedReceipt,
            ])
        </div>
    @endif
</div>
