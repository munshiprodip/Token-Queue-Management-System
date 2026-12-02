<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Queue Display - {{ $org['organization_name'] }}</title>
    @if(! empty($org['logo_url']))
        <link rel="icon" href="{{ $org['logo_url'] }}">
    @endif
    <link rel="stylesheet" href="/fonts/fonts.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-white antialiased select-none">
    @if(! $hasValidScope)
        <div class="min-h-screen flex items-center justify-center p-8">
            <div class="max-w-lg w-full rounded-2xl border border-slate-800 bg-slate-900 p-8 text-center space-y-3">
                <div class="text-sm font-bold uppercase tracking-widest text-amber-400">Display Scope Required</div>
                <h1 class="text-2xl font-bold text-white">No Valid Counters Configured</h1>
                <p class="text-sm text-slate-300">
                    Provide active counter codes in the URL (for example, <code class="px-2 py-0.5 rounded bg-slate-800 text-teal-300">/display?counters=C05,C06</code>).
                </p>
            </div>
        </div>
    @else
        <div class="min-h-screen flex flex-col p-4 sm:p-5 gap-4">
            <header class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-800 pb-3.5">
                <div class="flex items-center gap-4 min-w-0">
                    <div id="display-org-logo">
                        @include('partials.org-logo', ['sizeClass' => 'w-12 h-12', 'textClass' => 'text-lg'])
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-bold uppercase tracking-widest text-teal-400">Live Patient Queue Display</div>
                        <h1 id="display-org-name" class="text-xl sm:text-2xl lg:text-3xl font-extrabold text-white break-words">{{ $org['organization_name'] }}</h1>
                        <div id="display-org-subtitle" class="text-xs text-slate-400 {{ empty($org['subtitle']) ? 'hidden' : '' }}">{{ $org['subtitle'] ?? '' }}</div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <div id="connection-badge"
                         class="px-3 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider bg-slate-800 text-slate-300">
                        Connecting...
                    </div>

                    <div class="text-right text-xs text-slate-400">
                        <div>Last Refresh</div>
                        <div id="last-refresh" class="font-mono text-sm text-slate-200">—</div>
                    </div>

                    <button type="button" id="sound-toggle-btn"
                            class="rounded-xl px-4 py-2.5 text-sm font-bold bg-amber-500 text-slate-950 hover:bg-amber-400 cursor-pointer">
                        Enable Sound
                    </button>
                </div>
            </header>

            <div id="offline-banner" class="hidden rounded-2xl border-2 border-rose-500 bg-rose-950/80 px-6 py-3 text-center">
                <div class="text-base sm:text-lg font-extrabold text-rose-200 uppercase tracking-wider">Connection Lost — Reconnecting...</div>
                <div class="text-xs sm:text-sm text-rose-300 mt-0.5">Showing last received queue state until server connection is restored.</div>
            </div>

            {{-- Dynamic Split-Screen Container (Queue + Independent Media Player) --}}
            <div id="display-workspace" class="flex-1 flex flex-col lg:flex-row gap-5 min-h-0">
                <div id="queue-pane" class="flex-1 flex flex-col min-w-0">
                    <div id="display-content" class="flex-1 grid grid-cols-1 lg:grid-cols-12 gap-5">
                        <section id="hero-panel" class="lg:col-span-7 rounded-3xl border border-slate-800 bg-slate-900 p-6 sm:p-8 flex flex-col justify-between">
                            <div>
                                <div class="text-sm font-bold uppercase tracking-widest text-teal-400">Now Serving</div>
                                <div id="hero-empty" class="mt-8 text-2xl sm:text-3xl font-bold text-slate-500">
                                    Waiting for next call...
                                </div>
                                <div id="hero-active" class="hidden mt-4 space-y-4">
                                    <div id="hero-token" class="text-6xl sm:text-7xl xl:text-8xl font-black font-mono tracking-tight text-white">
                                        —
                                    </div>
                                    <div class="flex flex-wrap items-center gap-3">
                                        <span id="hero-counter" class="inline-flex items-center px-4 py-2 rounded-2xl bg-teal-600 text-white text-2xl sm:text-3xl font-extrabold font-mono">
                                            —
                                        </span>
                                        <span id="hero-service" class="text-lg sm:text-2xl font-semibold text-slate-200">
                                            —
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-6 pt-5 border-t border-slate-800 space-y-1 text-slate-300">
                                <div class="text-sm sm:text-base font-semibold">Please proceed to your assigned counter when your token is called.</div>
                                <div class="text-sm sm:text-base text-slate-400">আপনার টোকেন নম্বর ডাকা হলে নির্ধারিত কাউন্টারে যান।</div>
                            </div>
                        </section>

                        <section id="counters-panel" class="lg:col-span-5 rounded-3xl border border-slate-800 bg-slate-900 p-5 sm:p-6 flex flex-col">
                            <div class="text-xs sm:text-sm font-bold uppercase tracking-widest text-slate-400 mb-3">
                                Scoped Counters ({{ $scopeQuery }})
                            </div>

                            <div id="counters-grid" class="grid grid-cols-1 gap-3 flex-1 content-start">
                                @foreach($counters as $c)
                                    <div class="rounded-2xl border border-slate-800 bg-slate-950/70 px-4 py-3.5 flex items-center justify-between gap-4">
                                        <div>
                                            <div class="text-xl font-extrabold font-mono text-teal-400">{{ $c->code }}</div>
                                            <div class="text-xs text-slate-400">{{ $c->name }}</div>
                                        </div>
                                        <div class="text-right">
                                            <div class="text-3xl font-black font-mono text-slate-500">—</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    </div>
                </div>

                {{-- Persistent Advertisement Media Stage (never re-rendered by queue polling) --}}
                <aside id="ad-pane" class="hidden rounded-3xl border border-slate-800 bg-slate-900 overflow-hidden relative flex items-center justify-center min-h-[260px]">
                    <img id="ad-image" alt="Hospital Information"
                         class="hidden w-full h-full object-contain transition-opacity duration-300 opacity-100" />
                    <video id="ad-video" playsinline muted preload="auto"
                           class="hidden w-full h-full object-contain transition-opacity duration-300 opacity-100"></video>
                </aside>
            </div>
        </div>

        <script>
            (function () {
                const pollUrl = @json(route('display.poll', ['counters' => $scopeQuery]));
                const pollMs = @json($pollMs);
                const storageKey = 'tqms_seen_events_' + @json($scopeQuery);

                const badgeEl = document.getElementById('connection-badge');
                const lastRefreshEl = document.getElementById('last-refresh');
                const offlineBannerEl = document.getElementById('offline-banner');
                const contentEl = document.getElementById('display-content');
                const heroPanelEl = document.getElementById('hero-panel');
                const countersPanelEl = document.getElementById('counters-panel');
                const heroEmptyEl = document.getElementById('hero-empty');
                const heroActiveEl = document.getElementById('hero-active');
                const heroTokenEl = document.getElementById('hero-token');
                const heroCounterEl = document.getElementById('hero-counter');
                const heroServiceEl = document.getElementById('hero-service');
                const countersGridEl = document.getElementById('counters-grid');
                const soundBtn = document.getElementById('sound-toggle-btn');

                const workspaceEl = document.getElementById('display-workspace');
                const queuePaneEl = document.getElementById('queue-pane');
                const adPaneEl = document.getElementById('ad-pane');
                const adImageEl = document.getElementById('ad-image');
                const adVideoEl = document.getElementById('ad-video');

                let soundEnabled = false;
                let audioCtx = null;
                let initialized = false;
                let announcementQueue = [];
                let isAnnouncing = false;
                let voiceSettings = @json($voiceSettings);
                let availableVoices = [];

                // Independent Advertisement Media Controller State
                let currentAdSignature = '';
                let adConfig = @json($adConfig);
                let adPlaylist = [];
                let adIndex = -1;
                let currentPlayingId = null;
                let imageTimerId = null;
                let failedMediaIds = new Set();
                let preloadImg = null;

                function refreshVoices() {
                    if (!('speechSynthesis' in window)) return;
                    availableVoices = window.speechSynthesis.getVoices() || [];
                }

                if ('speechSynthesis' in window) {
                    refreshVoices();
                    window.speechSynthesis.addEventListener('voiceschanged', refreshVoices);
                }

                function pickBestVoice(preferredName) {
                    if (!('speechSynthesis' in window)) return null;
                    if (availableVoices.length === 0) {
                        availableVoices = window.speechSynthesis.getVoices() || [];
                    }
                    if (preferredName) {
                        const exact = availableVoices.find(v => v.name === preferredName);
                        if (exact) return exact;
                    }
                    const preferredPatterns = [
                        /microsoft.*aria.*natural/i,
                        /microsoft.*jenny.*natural/i,
                        /microsoft.*libby.*natural/i,
                        /microsoft.*natasha.*natural/i,
                        /google uk english female/i,
                        /google us english/i,
                        /natural/i,
                        /neural/i,
                        /samantha/i,
                        /microsoft zira/i,
                        /female/i,
                    ];
                    const enVoices = availableVoices.filter(v => (v.lang || '').toLowerCase().startsWith('en'));
                    for (const pattern of preferredPatterns) {
                        const match = enVoices.find(v => pattern.test(v.name));
                        if (match) return match;
                    }
                    return enVoices[0] || availableVoices[0] || null;
                }

                function loadSeenIds() {
                    try {
                        const raw = sessionStorage.getItem(storageKey);
                        if (!raw) return [];
                        const parsed = JSON.parse(raw);
                        return Array.isArray(parsed) ? parsed : [];
                    } catch {
                        return [];
                    }
                }

                function saveSeenIds(ids) {
                    try {
                        sessionStorage.setItem(storageKey, JSON.stringify(ids.slice(-200)));
                    } catch {
                        // Ignore storage quota errors
                    }
                }

                let seenIds = loadSeenIds();

                function syncVideoAudio() {
                    const settings = adConfig.settings || {};
                    const shouldUnmute = soundEnabled
                        && Boolean(settings.video_audio_enabled)
                        && !isAnnouncing
                        && announcementQueue.length === 0;
                    adVideoEl.muted = !shouldUnmute;
                    if (shouldUnmute) {
                        adVideoEl.volume = 1.0;
                    }
                }

                soundBtn.addEventListener('click', function () {
                    soundEnabled = !soundEnabled;
                    if (soundEnabled) {
                        const Ctx = window.AudioContext || window.webkitAudioContext;
                        if (Ctx && !audioCtx) {
                            audioCtx = new Ctx();
                        }
                        if (audioCtx && audioCtx.state === 'suspended') {
                            audioCtx.resume().catch(() => {});
                        }
                        soundBtn.textContent = 'Sound Enabled';
                        soundBtn.className = 'rounded-xl px-4 py-2.5 text-sm font-bold bg-emerald-500 text-slate-950 hover:bg-emerald-400 cursor-pointer';
                        playChime();
                    } else {
                        soundBtn.textContent = 'Enable Sound';
                        soundBtn.className = 'rounded-xl px-4 py-2.5 text-sm font-bold bg-amber-500 text-slate-950 hover:bg-amber-400 cursor-pointer';
                        announcementQueue = [];
                    }
                    syncVideoAudio();
                });

                function playChime() {
                    if (!soundEnabled || !audioCtx) return Promise.resolve();
                    return new Promise((resolve) => {
                        try {
                            const now = audioCtx.currentTime;
                            const osc1 = audioCtx.createOscillator();
                            const gain1 = audioCtx.createGain();
                            osc1.type = 'sine';
                            osc1.frequency.setValueAtTime(659.25, now);
                            gain1.gain.setValueAtTime(0.15, now);
                            gain1.gain.exponentialRampToValueAtTime(0.001, now + 0.25);
                            osc1.connect(gain1);
                            gain1.connect(audioCtx.destination);
                            osc1.start(now);
                            osc1.stop(now + 0.25);

                            const osc2 = audioCtx.createOscillator();
                            const gain2 = audioCtx.createGain();
                            osc2.type = 'sine';
                            osc2.frequency.setValueAtTime(880, now + 0.18);
                            gain2.gain.setValueAtTime(0.15, now + 0.18);
                            gain2.gain.exponentialRampToValueAtTime(0.001, now + 0.55);
                            osc2.connect(gain2);
                            gain2.connect(audioCtx.destination);
                            osc2.start(now + 0.18);
                            osc2.stop(now + 0.55);

                            setTimeout(resolve, 600);
                        } catch {
                            resolve();
                        }
                    });
                }

                function speakText(text) {
                    if (!soundEnabled || !voiceSettings.enabled || !('speechSynthesis' in window)) return Promise.resolve();
                    return new Promise((resolve) => {
                        try {
                            const utter = new SpeechSynthesisUtterance(text);
                            const voice = pickBestVoice(voiceSettings.voice_name);
                            utter.lang = (voice && voice.lang) ? voice.lang : 'en-US';
                            if (voice) utter.voice = voice;
                            utter.rate = Number(voiceSettings.rate) || 0.90;
                            utter.pitch = Number(voiceSettings.pitch) || 1.00;
                            utter.volume = Math.max(0, Math.min(1, (Number(voiceSettings.volume ?? 100)) / 100));
                            utter.onend = resolve;
                            utter.onerror = resolve;
                            window.speechSynthesis.speak(utter);
                            setTimeout(resolve, 6000);
                        } catch {
                            resolve();
                        }
                    });
                }

                async function processQueue() {
                    if (isAnnouncing || announcementQueue.length === 0) return;
                    isAnnouncing = true;
                    syncVideoAudio();

                    try {
                        while (announcementQueue.length > 0) {
                            const ev = announcementQueue.shift();
                            if (!soundEnabled || !voiceSettings.enabled) continue;
                            await playChime();
                            const phrase = ev.announcement_text || '';
                            const repeats = Math.max(1, Math.min(2, Number(voiceSettings.repeat_count) || 1));
                            for (let i = 0; i < repeats; i++) {
                                if (!soundEnabled || !voiceSettings.enabled) break;
                                await speakText(phrase);
                                if (i + 1 < repeats) {
                                    await new Promise(r => setTimeout(r, 350));
                                }
                            }
                        }
                    } finally {
                        isAnnouncing = false;
                        syncVideoAudio();
                    }
                }

                // --- Independent Advertisement Media Player ---
                function clearImageTimer() {
                    if (imageTimerId !== null) {
                        clearTimeout(imageTimerId);
                        imageTimerId = null;
                    }
                }

                function stopMediaPlayback() {
                    clearImageTimer();
                    currentPlayingId = null;
                    adImageEl.classList.add('hidden');
                    adImageEl.removeAttribute('src');
                    adVideoEl.pause();
                    adVideoEl.classList.add('hidden');
                    adVideoEl.removeAttribute('src');
                    adVideoEl.load();
                }

                function applyDisplayLayout(hasPlayableAds) {
                    const settings = adConfig.settings || {};
                    const position = settings.position || 'right';
                    const area = Math.max(25, Math.min(65, Number(settings.area_percent) || 50));
                    const fitClass = settings.media_fit === 'cover' ? 'object-cover' : 'object-contain';
                    const transitionClass = settings.transition === 'none' ? '' : 'transition-opacity duration-300';

                    adImageEl.className = `hidden w-full h-full ${fitClass} ${transitionClass}`;
                    adVideoEl.className = `hidden w-full h-full ${fitClass} ${transitionClass}`;

                    if (!hasPlayableAds) {
                        adPaneEl.classList.add('hidden');
                        adPaneEl.style.width = '';
                        adPaneEl.style.height = '';
                        queuePaneEl.style.width = '';
                        queuePaneEl.style.height = '';
                        workspaceEl.className = 'flex-1 flex flex-col gap-5 min-h-0';
                        heroPanelEl.className = 'lg:col-span-7 rounded-3xl border border-slate-800 bg-slate-900 p-6 sm:p-8 flex flex-col justify-between';
                        countersPanelEl.className = 'lg:col-span-5 rounded-3xl border border-slate-800 bg-slate-900 p-5 sm:p-6 flex flex-col';
                        return;
                    }

                    adPaneEl.classList.remove('hidden');

                    if (position === 'bottom') {
                        workspaceEl.className = 'flex-1 flex flex-col gap-5 min-h-0';
                        queuePaneEl.style.width = '100%';
                        queuePaneEl.style.height = `${100 - area}%`;
                        adPaneEl.style.width = '100%';
                        adPaneEl.style.height = `${area}%`;
                        heroPanelEl.className = 'lg:col-span-7 rounded-3xl border border-slate-800 bg-slate-900 p-5 sm:p-6 flex flex-col justify-between';
                        countersPanelEl.className = 'lg:col-span-5 rounded-3xl border border-slate-800 bg-slate-900 p-5 flex flex-col';
                    } else {
                        workspaceEl.className = position === 'left'
                            ? 'flex-1 flex flex-col lg:flex-row-reverse gap-5 min-h-0'
                            : 'flex-1 flex flex-col lg:flex-row gap-5 min-h-0';
                        queuePaneEl.style.height = '';
                        adPaneEl.style.height = '';
                        queuePaneEl.style.width = `${100 - area}%`;
                        adPaneEl.style.width = `${area}%`;
                        heroPanelEl.className = 'lg:col-span-12 rounded-3xl border border-slate-800 bg-slate-900 p-5 sm:p-7 flex flex-col justify-between';
                        countersPanelEl.className = 'lg:col-span-12 rounded-3xl border border-slate-800 bg-slate-900 p-5 flex flex-col';
                    }
                }

                function preloadNextItem(currentIdx) {
                    if (adPlaylist.length <= 1) return;
                    const nextItem = adPlaylist[(currentIdx + 1) % adPlaylist.length];
                    if (nextItem && nextItem.media_type === 'image' && !failedMediaIds.has(nextItem.id)) {
                        preloadImg = new Image();
                        preloadImg.src = nextItem.url;
                    }
                }

                function playableItems() {
                    return adPlaylist.filter(item => !failedMediaIds.has(item.id));
                }

                function playNextMedia() {
                    clearImageTimer();
                    const playable = playableItems();
                    if (!adConfig.settings?.enabled || playable.length === 0) {
                        stopMediaPlayback();
                        applyDisplayLayout(false);
                        return;
                    }

                    applyDisplayLayout(true);

                    for (let step = 1; step <= adPlaylist.length; step++) {
                        const nextIdx = (adIndex + step) % adPlaylist.length;
                        const item = adPlaylist[nextIdx];
                        if (!failedMediaIds.has(item.id)) {
                            adIndex = nextIdx;
                            startMediaItem(item, nextIdx);
                            return;
                        }
                    }

                    stopMediaPlayback();
                    applyDisplayLayout(false);
                }

                function startMediaItem(item, idx) {
                    clearImageTimer();
                    currentPlayingId = item.id;
                    preloadNextItem(idx);

                    if (item.media_type === 'image') {
                        adVideoEl.pause();
                        adVideoEl.classList.add('hidden');
                        adImageEl.classList.remove('hidden');
                        adImageEl.src = item.url;
                        const durationMs = Math.max(3000, (Number(item.duration_seconds) || Number(adConfig.settings?.default_duration) || 10) * 1000);
                        imageTimerId = setTimeout(() => {
                            if (currentPlayingId === item.id) {
                                playNextMedia();
                            }
                        }, durationMs);
                    } else {
                        adImageEl.classList.add('hidden');
                        adVideoEl.classList.remove('hidden');
                        adVideoEl.src = item.url;
                        syncVideoAudio();
                        const playPromise = adVideoEl.play();
                        if (playPromise && typeof playPromise.catch === 'function') {
                            playPromise.catch(() => {
                                // Fallback to muted autoplay if browser blocks unmuted autoplay
                                adVideoEl.muted = true;
                                adVideoEl.play().catch(() => {
                                    failedMediaIds.add(item.id);
                                    playNextMedia();
                                });
                            });
                        }
                    }
                }

                adImageEl.addEventListener('error', function () {
                    if (currentPlayingId !== null) {
                        failedMediaIds.add(currentPlayingId);
                        playNextMedia();
                    }
                });

                adVideoEl.addEventListener('ended', function () {
                    playNextMedia();
                });

                adVideoEl.addEventListener('error', function () {
                    if (currentPlayingId !== null) {
                        failedMediaIds.add(currentPlayingId);
                        playNextMedia();
                    }
                });

                function syncAdvertisementConfig(newConfig) {
                    if (!newConfig) return;
                    if (newConfig.signature === currentAdSignature) {
                        return;
                    }

                    currentAdSignature = newConfig.signature;
                    adConfig = newConfig;
                    adPlaylist = Array.isArray(newConfig.playlist) ? newConfig.playlist : [];
                    failedMediaIds.clear();

                    const enabled = Boolean(adConfig.settings?.enabled) && adPlaylist.length > 0;
                    if (!enabled) {
                        stopMediaPlayback();
                        applyDisplayLayout(false);
                        return;
                    }

                    applyDisplayLayout(true);
                    syncVideoAudio();

                    const existingIndex = currentPlayingId !== null
                        ? adPlaylist.findIndex(item => item.id === currentPlayingId)
                        : -1;

                    if (existingIndex !== -1) {
                        adIndex = existingIndex;
                    } else {
                        adIndex = -1;
                        playNextMedia();
                    }
                }

                // Initialize media player immediately from server-rendered config
                syncAdvertisementConfig(adConfig);

                function setOnlineState(isOnline) {
                    if (isOnline) {
                        badgeEl.textContent = 'Live';
                        badgeEl.className = 'px-3 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider bg-emerald-500/20 text-emerald-300 border border-emerald-500/40';
                        offlineBannerEl.classList.add('hidden');
                        contentEl.classList.remove('opacity-60');
                    } else {
                        badgeEl.textContent = 'Offline';
                        badgeEl.className = 'px-3 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider bg-rose-500/20 text-rose-300 border border-rose-500/40';
                        offlineBannerEl.classList.remove('hidden');
                        contentEl.classList.add('opacity-60');
                    }
                }

                function syncOrganization(org) {
                    if (!org) return;
                    const nameEl = document.getElementById('display-org-name');
                    const subtitleEl = document.getElementById('display-org-subtitle');
                    const logoEl = document.getElementById('display-org-logo');

                    if (nameEl && org.name && nameEl.textContent !== org.name) {
                        nameEl.textContent = org.name;
                        document.title = 'Queue Display - ' + org.name;
                    }
                    if (subtitleEl) {
                        if (org.subtitle) {
                            subtitleEl.textContent = org.subtitle;
                            subtitleEl.classList.remove('hidden');
                        } else {
                            subtitleEl.textContent = '';
                            subtitleEl.classList.add('hidden');
                        }
                    }
                    if (logoEl) {
                        const currentSrc = logoEl.getAttribute('data-logo-url') || '';
                        const nextSrc = org.logo_url || '';
                        if (currentSrc !== nextSrc) {
                            logoEl.setAttribute('data-logo-url', nextSrc);
                            logoEl.innerHTML = '';
                            const box = document.createElement('div');
                            if (nextSrc) {
                                box.className = 'inline-flex items-center justify-center w-12 h-12 rounded-xl bg-white border border-slate-200 overflow-hidden p-1 flex-shrink-0';
                                const img = document.createElement('img');
                                img.src = nextSrc;
                                img.alt = org.name || '';
                                img.className = 'max-w-full max-h-full object-contain';
                                box.appendChild(img);
                            } else {
                                box.className = 'inline-flex items-center justify-center w-12 h-12 rounded-xl bg-teal-700 text-white font-bold text-lg tracking-tight flex-shrink-0';
                                box.textContent = org.initials || 'TQ';
                            }
                            logoEl.appendChild(box);
                        }
                    }
                }

                function renderSnapshot(data) {
                    syncOrganization(data.organization);
                    if (data.voice_settings) {
                        voiceSettings = data.voice_settings;
                    }
                    if (data.ad_config) {
                        syncAdvertisementConfig(data.ad_config);
                    }
                    lastRefreshEl.textContent = data.server_time_local || '—';

                    if (data.latest_call) {
                        heroEmptyEl.classList.add('hidden');
                        heroActiveEl.classList.remove('hidden');
                        heroTokenEl.textContent = data.latest_call.token_no;
                        heroCounterEl.textContent = data.latest_call.counter_code;
                        heroServiceEl.textContent = data.latest_call.service_name || '';
                    } else {
                        heroActiveEl.classList.add('hidden');
                        heroEmptyEl.classList.remove('hidden');
                        heroEmptyEl.textContent = 'Waiting for next call...';
                    }

                    countersGridEl.innerHTML = '';
                    (data.counters || []).forEach((c) => {
                        const row = document.createElement('div');
                        row.className = 'rounded-2xl border border-slate-800 bg-slate-950/70 px-4 py-3.5 flex items-center justify-between gap-4';

                        const left = document.createElement('div');
                        const codeEl = document.createElement('div');
                        codeEl.className = 'text-xl font-extrabold font-mono text-teal-400';
                        codeEl.textContent = c.counter_code;
                        const nameEl = document.createElement('div');
                        nameEl.className = 'text-xs text-slate-400';
                        nameEl.textContent = c.counter_name + (c.is_open ? '' : ' (Closed)');
                        left.appendChild(codeEl);
                        left.appendChild(nameEl);

                        const right = document.createElement('div');
                        right.className = 'text-right';
                        const tokEl = document.createElement('div');
                        tokEl.className = c.token_no
                            ? 'text-3xl font-black font-mono text-white'
                            : 'text-3xl font-black font-mono text-slate-600';
                        tokEl.textContent = c.token_no || '—';
                        right.appendChild(tokEl);
                        if (c.service_name) {
                            const svcEl = document.createElement('div');
                            svcEl.className = 'text-xs text-slate-400';
                            svcEl.textContent = c.service_name;
                            right.appendChild(svcEl);
                        }

                        row.appendChild(left);
                        row.appendChild(right);
                        countersGridEl.appendChild(row);
                    });

                    const events = data.events || [];
                    if (!initialized) {
                        events.forEach((ev) => {
                            if (!seenIds.includes(ev.event_id)) {
                                seenIds.push(ev.event_id);
                            }
                        });
                        saveSeenIds(seenIds);
                        initialized = true;
                        return;
                    }

                    let added = false;
                    events.forEach((ev) => {
                        if (!seenIds.includes(ev.event_id)) {
                            seenIds.push(ev.event_id);
                            added = true;
                            if (soundEnabled) {
                                announcementQueue.push(ev);
                            }
                        }
                    });
                    if (added) {
                        saveSeenIds(seenIds);
                        processQueue();
                    }
                }

                async function poll() {
                    try {
                        const res = await fetch(pollUrl, {
                            headers: { 'Accept': 'application/json' },
                            cache: 'no-store'
                        });
                        if (!res.ok) {
                            throw new Error('HTTP ' + res.status);
                        }
                        const data = await res.json();
                        setOnlineState(true);
                        renderSnapshot(data);
                    } catch {
                        setOnlineState(false);
                    }
                }

                poll();
                setInterval(poll, pollMs);
            })();
        </script>
    @endif
</body>
</html>
