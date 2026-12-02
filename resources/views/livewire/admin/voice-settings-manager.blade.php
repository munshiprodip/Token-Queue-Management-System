<div class="space-y-6 max-w-3xl"
     x-data="{
        voices: [],
        selectedVoice: @entangle('voice_name'),
        samplePhrase: @js($samplePhrase),
        loadVoices() {
            if (!('speechSynthesis' in window)) return;
            const list = window.speechSynthesis.getVoices() || [];
            this.voices = list
                .filter(v => (v.lang || '').toLowerCase().startsWith('en'))
                .sort((a, b) => a.name.localeCompare(b.name));
        },
        pickBestVoice(preferredName) {
            if (!('speechSynthesis' in window)) return null;
            const all = window.speechSynthesis.getVoices() || [];
            if (preferredName) {
                const exact = all.find(v => v.name === preferredName);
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
            const enVoices = all.filter(v => (v.lang || '').toLowerCase().startsWith('en'));
            for (const pattern of preferredPatterns) {
                const match = enVoices.find(v => pattern.test(v.name));
                if (match) return match;
            }
            return enVoices[0] || all[0] || null;
        },
        testVoice() {
            if (!('speechSynthesis' in window)) {
                alert('Speech synthesis is not supported in this browser.');
                return;
            }
            window.speechSynthesis.cancel();
            const repeat = Number($wire.repeat_count) || 1;
            const rate = Number($wire.rate) || 0.90;
            const pitch = Number($wire.pitch) || 1.00;
            const volume = Math.max(0, Math.min(1, (Number($wire.volume) || 100) / 100));
            const voice = this.pickBestVoice($wire.voice_name);

            const speakOnce = (remaining) => {
                if (remaining <= 0) return;
                const utter = new SpeechSynthesisUtterance(this.samplePhrase);
                utter.lang = (voice && voice.lang) ? voice.lang : 'en-US';
                if (voice) utter.voice = voice;
                utter.rate = rate;
                utter.pitch = pitch;
                utter.volume = volume;
                utter.onend = () => {
                    if (remaining > 1) {
                        setTimeout(() => speakOnce(remaining - 1), 350);
                    }
                };
                window.speechSynthesis.speak(utter);
            };
            speakOnce(repeat);
        }
     }"
     x-init="loadVoices(); if ('speechSynthesis' in window) { window.speechSynthesis.addEventListener('voiceschanged', () => loadVoices()); }">

    <div>
        <h1 class="text-xl font-bold text-slate-900">Voice Announcement Settings</h1>
        <p class="text-sm text-slate-500">
            Configure humanized English voice announcements for the public TV queue display.
        </p>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <form wire:submit="save" class="space-y-5">
            <label class="inline-flex items-center gap-2.5 text-sm font-medium text-slate-900">
                <input type="checkbox" wire:model="enabled" class="rounded border-slate-300 text-teal-700">
                <span>Enable Voice Announcements</span>
            </label>

            <div>
                <label for="voice_name" class="block text-sm font-medium text-slate-700 mb-1">Preferred Browser Voice</label>
                <select id="voice_name" wire:model="voice_name"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none">
                    <option value="">Auto (Best Natural English Female Voice)</option>
                    <template x-for="v in voices" :key="v.name">
                        <option :value="v.name" x-text="v.name + ' (' + v.lang + ')'" :selected="v.name === selectedVoice"></option>
                    </template>
                </select>
                <p class="mt-1 text-xs text-slate-500">
                    If the selected voice is unavailable on a display PC, the display automatically falls back to the best available English voice.
                </p>
                @error('voice_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label for="rate" class="block text-xs font-medium text-slate-700 mb-1">
                        Speaking Speed (<span class="font-mono">{{ number_format($rate, 2) }}</span>)
                    </label>
                    <input id="rate" type="number" wire:model.live="rate" min="0.50" max="1.50" step="0.05"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none">
                    @error('rate') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="pitch" class="block text-xs font-medium text-slate-700 mb-1">
                        Voice Pitch (<span class="font-mono">{{ number_format($pitch, 2) }}</span>)
                    </label>
                    <input id="pitch" type="number" wire:model.live="pitch" min="0.50" max="1.50" step="0.05"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none">
                    @error('pitch') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="volume" class="block text-xs font-medium text-slate-700 mb-1">
                        Volume (<span class="font-mono">{{ $volume }}%</span>)
                    </label>
                    <input id="volume" type="number" wire:model.live="volume" min="0" max="100" step="5"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none">
                    @error('volume') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="repeat_count" class="block text-xs font-medium text-slate-700 mb-1">Repeat Count</label>
                    <select id="repeat_count" wire:model.live="repeat_count"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none">
                        <option value="1">Once (1x)</option>
                        <option value="2">Twice (2x)</option>
                    </select>
                    @error('repeat_count') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700">
                <span class="font-semibold">Sample Announcement Format:</span>
                <span class="font-mono text-teal-800 ml-1">"{{ $samplePhrase }}"</span>
            </div>

            <div class="border-t border-slate-200 pt-4 flex flex-wrap items-center gap-3">
                <button type="submit" wire:loading.attr="disabled"
                        class="rounded-lg bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 cursor-pointer">
                    Save Settings
                </button>
                <button type="button" wire:click="resetDefaults" wire:loading.attr="disabled"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                    Reset Defaults
                </button>
                <button type="button" x-on:click="testVoice()"
                        class="rounded-lg bg-slate-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700 cursor-pointer">
                    Test Voice
                </button>
            </div>
        </form>
    </div>
</div>
