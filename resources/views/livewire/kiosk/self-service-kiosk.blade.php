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
    <div class="kiosk-screen-only min-h-dvh w-full flex flex-col justify-between gap-4 sm:gap-5 px-4 sm:px-8 lg:px-12 py-4 sm:py-6 max-w-[1600px] mx-auto">

        {{-- 3-Section Organization Header --}}
        <header class="w-full rounded-[22px] border border-[#DCE5EC] bg-white shadow-[0_6px_24px_rgba(15,23,42,0.06)] px-5 sm:px-7 py-4 flex flex-col md:flex-row items-center justify-between gap-4">
            {{-- Left Section: Dynamic Logo + Vertical Divider --}}
            <div class="flex items-center gap-4 sm:gap-5 w-full md:w-auto justify-center md:justify-start">
                <div id="kiosk-org-logo"
                     x-on:pointerup="handleLogoTap($event)"
                     style="touch-action: manipulation; user-select: none; -webkit-user-select: none; -webkit-touch-callout: none;">
                    @if(! empty($org['logo_url']))
                        <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-white border border-[#DCE5EC] flex items-center justify-center overflow-hidden p-1.5 flex-shrink-0">
                            <img src="{{ $org['logo_url'] }}" alt="{{ $org['organization_name'] }}" class="max-w-full max-h-full object-contain">
                        </div>
                    @else
                        <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-[#006B5C] text-white font-extrabold text-2xl sm:text-3xl tracking-tight flex items-center justify-center flex-shrink-0">
                            {{ $org['initials'] }}
                        </div>
                    @endif
                </div>
                <div class="hidden md:block h-14 w-px bg-[#DCE5EC]"></div>
            </div>

            {{-- Middle Section: Org Name, Subtitle, Issuer Badge + Location --}}
            <div class="flex-1 min-w-0 text-center md:text-left">
                <h1 class="font-extrabold text-[#0F172A] leading-tight break-words"
                    style="font-size: clamp(1.2rem, 2.1vw, 2rem);">
                    {{ $org['organization_name'] }}
                </h1>
                @if(! empty($org['subtitle']))
                    <p class="text-xs sm:text-sm font-medium text-[#64748B] mt-0.5 break-words">{{ $org['subtitle'] }}</p>
                @endif
                @if($isAvailable)
                    <div class="mt-2 flex flex-wrap items-center justify-center md:justify-start gap-2.5">
                        <span class="inline-flex items-center px-3.5 py-1 rounded-full bg-[#006B5C] text-white text-xs sm:text-sm font-bold tracking-wide">
                            {{ $issuer->name }}
                        </span>
                        @if($issuer->location)
                            <span class="text-xs sm:text-sm font-medium text-[#64748B]">{{ $issuer->location }}</span>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Right Section: Clock + Working Hours Status --}}
            @if($isAvailable)
                <div class="flex items-center gap-3 rounded-2xl border border-[#DCE5EC] bg-[#E2F5F1] px-4 py-2.5 flex-shrink-0">
                    <svg class="w-6 h-6 text-[#006B5C] flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke-width="2"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 7v5l3 2"/>
                    </svg>
                    <div class="text-left">
                        <div class="text-[10px] font-bold uppercase tracking-widest text-[#00534C]">Working Hours</div>
                        <div class="text-sm sm:text-base font-extrabold text-[#0F172A]">{{ $workingHoursLabel }}</div>
                    </div>
                </div>
            @endif
        </header>

        {{-- Main Kiosk Content --}}
        <main class="flex-1 flex flex-col justify-center py-2">
            @if(! $isAvailable)
                <div class="bg-white rounded-[24px] border border-[#DCE5EC] shadow-[0_6px_24px_rgba(15,23,42,0.06)] p-10 text-center max-w-xl mx-auto space-y-3">
                    <div class="inline-flex items-center px-3.5 py-1 rounded-full bg-rose-100 text-rose-800 text-xs font-bold uppercase tracking-widest">
                        Kiosk Unavailable
                    </div>
                    <h2 class="text-2xl font-extrabold text-[#0F172A]">Self-Service Kiosk Not Active</h2>
                    <p class="text-base text-[#64748B]">
                        This kiosk is currently inactive or not configured. Please contact hospital reception.
                    </p>
                </div>
            @elseif(! $isOpenNow)
                <div class="bg-white rounded-[24px] border-2 border-amber-300 shadow-[0_6px_24px_rgba(15,23,42,0.06)] p-10 sm:p-14 text-center max-w-2xl mx-auto space-y-4">
                    <div class="w-16 h-16 rounded-2xl bg-amber-100 text-amber-800 flex items-center justify-center mx-auto">
                        <svg class="w-9 h-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" stroke-width="2"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 7v5l3 2"/>
                        </svg>
                    </div>
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-[#0F172A]">Token Issuing Closed</h2>
                    <p class="text-2xl font-bold text-[#00534C]">বর্তমানে টোকেন প্রদান বন্ধ রয়েছে</p>
                    <div class="pt-4 border-t border-[#DCE5EC] space-y-1 text-base text-[#64748B]">
                        <div>Configured Working Hours: <strong class="text-[#0F172A]">{{ $workingHoursLabel }}</strong></div>
                        <div class="text-sm">Please return during working hours to collect your token.</div>
                    </div>
                </div>
            @elseif($issuedReceipt)
                <div class="bg-white rounded-[24px] border-2 border-[#006B5C] shadow-[0_10px_32px_rgba(0,107,92,0.12)] p-10 sm:p-14 text-center max-w-2xl w-full mx-auto space-y-5">
                    <div class="inline-flex items-center px-4 py-1.5 rounded-full bg-[#E2F5F1] text-[#00534C] text-sm font-bold uppercase tracking-wider">
                        Token Issued
                    </div>

                    <div class="text-6xl sm:text-7xl font-black font-mono text-[#0F172A] tracking-tight">
                        {{ $issuedReceipt['token_no'] }}
                    </div>

                    <div class="text-2xl sm:text-3xl font-extrabold text-[#006B5C]">
                        {{ $issuedReceipt['service_name'] }}
                    </div>

                    <div class="inline-block rounded-xl bg-[#EDF3F7] border border-[#DCE5EC] px-5 py-2 text-base font-bold text-[#0F172A]">
                        Service Date: {{ $issuedReceipt['service_date_formatted'] }}
                    </div>

                    <div class="pt-4 border-t border-[#DCE5EC] space-y-1">
                        <p class="text-xl sm:text-2xl font-bold text-[#0F172A]">Please collect your token.</p>
                        <p class="text-lg sm:text-xl font-semibold text-[#006B5C]">অনুগ্রহ করে আপনার টোকেন সংগ্রহ করুন।</p>
                    </div>

                    @if($issuedReceipt['open_counters_count'] === 0)
                        <p class="text-sm font-semibold text-amber-800">
                            All counters for this service are currently closed. Your token is queued.
                        </p>
                    @endif
                </div>
            @else
                <div class="space-y-5 sm:space-y-6">
                    {{-- Token Service Date Banner --}}
                    <div class="bg-[#00534C] text-white rounded-[20px] px-6 py-3.5 max-w-2xl mx-auto shadow-sm flex items-center justify-center gap-4">
                        <svg class="w-8 h-8 text-[#E2F5F1] flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="17" rx="2" stroke-width="2"/>
                            <path stroke-linecap="round" stroke-width="2" d="M16 2v4M8 2v4M3 10h18"/>
                        </svg>
                        <div class="h-10 w-px bg-white/25"></div>
                        <div class="text-left">
                            <div class="font-extrabold tracking-tight" style="font-size: clamp(1rem, 1.5vw, 1.35rem);">
                                Token Service Date: {{ $serviceDateEn }}
                            </div>
                            <div class="font-semibold text-[#A7F3D0]" style="font-size: clamp(0.9rem, 1.3vw, 1.15rem);">
                                সেবার তারিখ: {{ $serviceDateBn }}
                            </div>
                        </div>
                    </div>

                    {{-- Bilingual Service Selection Heading with Decorative Cross --}}
                    <div class="text-center space-y-1.5">
                        <div class="flex items-center justify-center gap-3 max-w-md mx-auto">
                            <div class="h-px flex-1 bg-[#DCE5EC]"></div>
                            <svg class="w-4 h-4 text-[#006B5C]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M10 3h4v7h7v4h-7v7h-4v-7H3v-4h7V3z"/>
                            </svg>
                            <div class="h-px flex-1 bg-[#DCE5EC]"></div>
                        </div>
                        <h2 class="font-extrabold text-[#0F172A] leading-tight" style="font-size: clamp(1.35rem, 2.4vw, 2.25rem);">
                            Select your desired service
                        </h2>
                        <p class="font-semibold text-[#006B5C]" style="font-size: clamp(1.05rem, 1.8vw, 1.6rem);">
                            আপনার প্রয়োজনীয় সেবা নির্বাচন করুন
                        </p>
                    </div>

                    @if($errorMessage)
                        <div class="max-w-2xl mx-auto rounded-2xl border border-rose-300 bg-rose-50 px-5 py-3.5 text-center text-base font-medium text-rose-900">
                            {{ $errorMessage }}
                        </div>
                    @endif

                    {{-- Processing Indicator --}}
                    <div wire:loading.flex wire:target="selectAndIssue"
                         class="max-w-md mx-auto items-center justify-center gap-3 rounded-2xl border border-[#006B5C] bg-white px-6 py-3 shadow-sm text-[#00534C] font-bold">
                        <svg class="w-5 h-5 animate-spin text-[#006B5C]" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span>Generating your token...</span>
                    </div>

                    @if($services->isEmpty())
                        <div class="bg-white rounded-[22px] border border-dashed border-[#DCE5EC] p-10 text-center text-lg text-[#64748B] max-w-xl mx-auto">
                            No active services are currently available at this kiosk.
                        </div>
                    @else
                        @php
                            $serviceCount = $services->count();
                            $containerClass = match ($serviceCount) {
                                1 => 'flex justify-center max-w-2xl w-full mx-auto',
                                2 => 'grid grid-cols-1 md:grid-cols-2 gap-5 max-w-5xl w-full mx-auto',
                                3 => 'grid grid-cols-1 md:grid-cols-3 gap-5 max-w-6xl w-full mx-auto',
                                4 => 'grid grid-cols-1 sm:grid-cols-2 gap-5 max-w-5xl w-full mx-auto',
                                6 => 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 max-w-6xl w-full mx-auto',
                                default => 'flex flex-wrap justify-center gap-5 max-w-6xl w-full mx-auto',
                            };
                            $useFlexItemWidth = ($serviceCount === 5 || $serviceCount >= 7);
                            $isSingle = ($serviceCount === 1);
                        @endphp

                        <div class="{{ $containerClass }}">
                            @foreach($services as $svc)
                                @php
                                    $noActiveCounter = $svc->active_counters_count === 0;
                                    $cardWidthClass = $isSingle
                                        ? 'w-full'
                                        : ($useFlexItemWidth ? 'w-full sm:w-[calc(50%-10px)] lg:w-[calc(33.333%-14px)]' : 'w-full');
                                @endphp
                                <button type="button"
                                        x-on:click="if (submitting) return; submitting = true; $wire.selectAndIssue({{ $svc->id }}).finally(() => { if (!$wire.issuedReceipt) { submitting = false; } })"
                                        :disabled="submitting || {{ $noActiveCounter ? 'true' : 'false' }}"
                                        class="{{ $cardWidthClass }} group rounded-[22px] border-2 border-[#DCE5EC] bg-white {{ $isSingle ? 'p-8 sm:p-10 min-h-[190px]' : 'p-5 sm:p-6 min-h-[140px]' }} text-left shadow-[0_6px_24px_rgba(15,23,42,0.06)] transition hover:border-[#006B5C] hover:shadow-[0_10px_28px_rgba(0,107,92,0.12)] active:scale-[0.985] disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer flex items-center gap-4 sm:gap-5">

                                    {{-- Service-Specific Medical Icon Container --}}
                                    <div class="{{ $isSingle ? 'w-24 h-24 rounded-2xl' : 'w-16 h-16 sm:w-20 sm:h-20 rounded-2xl' }} bg-[#E2F5F1] text-[#006B5C] flex items-center justify-center flex-shrink-0 transition group-hover:bg-[#006B5C] group-hover:text-white">
                                        <x-service-icon :icon="$svc->icon" class="{{ $isSingle ? 'w-12 h-12' : 'w-9 h-9 sm:w-10 sm:h-10' }}" />
                                    </div>

                                    {{-- Vertical Divider --}}
                                    <div class="self-stretch w-px bg-[#DCE5EC]"></div>

                                    {{-- Prefix Badge, Service Name, Category --}}
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg bg-[#006B5C] text-white text-xs font-bold font-mono">
                                                {{ $svc->token_prefix }}
                                            </span>
                                            @if($noActiveCounter)
                                                <span class="text-xs font-semibold text-rose-700">Unavailable</span>
                                            @endif
                                        </div>
                                        <div class="mt-2 font-extrabold text-[#0F172A] group-hover:text-[#00534C] leading-snug break-words"
                                             style="font-size: {{ $isSingle ? 'clamp(1.5rem, 2.6vw, 2.25rem)' : 'clamp(1.15rem, 1.7vw, 1.5rem)' }};">
                                            {{ $svc->name }}
                                        </div>
                                        <div class="mt-1 text-xs sm:text-sm font-medium text-[#64748B] truncate">
                                            {{ $svc->category?->name }}
                                        </div>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </main>

        {{-- Minimal Centered Footer with Horizontal Lines --}}
        <footer class="w-full flex items-center justify-center gap-4 pt-1">
            <div class="h-px flex-1 max-w-[160px] bg-[#DCE5EC]"></div>
            <div class="text-xs sm:text-sm font-medium text-[#64748B] text-center">
                {{ $org['organization_name'] }} &middot; Self-Service Token Kiosk
            </div>
            <div class="h-px flex-1 max-w-[160px] bg-[#DCE5EC]"></div>
        </footer>
    </div>

    {{-- Isolated print-only 80mm thermal receipt --}}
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
