<div class="space-y-6"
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

    <x-ui.page-header section="Settings" title="Voice Announcement" description="Configure humanized English voice announcements for the public TV queue display." />

    <form wire:submit="save" class="max-w-4xl">
        <x-ui.card>
            <div class="space-y-6">
                <div class="rounded-2xl border border-[#DCE5EC] bg-[#EFF3F8]/60 p-4">
                    <x-ui.switch wire:model="enabled"
                                 label="Enable Voice Announcements"
                                 description="Play spoken token call announcements on connected queue display screens." />
                </div>

                <div>
                    <label for="voice_name" class="block text-sm font-semibold text-[#0F172A] mb-1.5">Preferred Browser Voice</label>
                    <select id="voice_name" wire:model="voice_name"
                            class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] focus:border-[#00796B] focus:outline-none">
                        <option value="">Auto (Best Natural English Female Voice)</option>
                        <template x-for="v in voices" :key="v.name">
                            <option :value="v.name" x-text="v.name + ' (' + v.lang + ')'" :selected="v.name === selectedVoice"></option>
                        </template>
                    </select>
                    <p class="mt-1.5 text-xs text-[#64748B]">
                        If the selected voice is unavailable on a display PC, the display automatically falls back to the best available English voice.
                    </p>
                    @error('voice_name') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label for="rate" class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">
                            Speaking Speed (<span class="font-mono text-[#0F172A]">{{ number_format($rate, 2) }}</span>)
                        </label>
                        <input id="rate" type="number" wire:model.live="rate" min="0.50" max="1.50" step="0.05"
                               class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm focus:border-[#00796B] focus:outline-none">
                        @error('rate') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="pitch" class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">
                            Voice Pitch (<span class="font-mono text-[#0F172A]">{{ number_format($pitch, 2) }}</span>)
                        </label>
                        <input id="pitch" type="number" wire:model.live="pitch" min="0.50" max="1.50" step="0.05"
                               class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm focus:border-[#00796B] focus:outline-none">
                        @error('pitch') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="volume" class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">
                            Volume (<span class="font-mono text-[#0F172A]">{{ $volume }}%</span>)
                        </label>
                        <input id="volume" type="number" wire:model.live="volume" min="0" max="100" step="5"
                               class="w-full rounded-xl border border-[#DCE5EC] px-3.5 py-2.5 text-sm focus:border-[#00796B] focus:outline-none">
                        @error('volume') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="repeat_count" class="block text-xs font-semibold uppercase tracking-wider text-[#64748B] mb-1.5">Repeat Count</label>
                        <select id="repeat_count" wire:model.live="repeat_count"
                                class="w-full rounded-xl border border-[#DCE5EC] bg-white px-3.5 py-2.5 text-sm focus:border-[#00796B] focus:outline-none">
                            <option value="1">Once (1x)</option>
                            <option value="2">Twice (2x)</option>
                        </select>
                        @error('repeat_count') <p class="mt-1.5 text-xs font-medium text-[#DC2626]">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="rounded-2xl border border-[#DCE5EC] bg-[#E2F5F1]/60 p-4 text-xs text-[#00534C]">
                    <span class="font-bold">Sample Announcement Format:</span>
                    <span class="font-mono ml-1.5">"{{ $samplePhrase }}"</span>
                </div>
            </div>

            <x-slot:footer>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <x-ui.button variant="secondary" wire:click="resetDefaults" wire:loading.attr="disabled">
                            Reset Defaults
                        </x-ui.button>
                        <x-ui.button variant="secondary" x-on:click="testVoice()">
                            <x-ui.nav-icon name="voice" class="w-4 h-4 text-[#00796B]" />
                            <span>Test Voice</span>
                        </x-ui.button>
                    </div>

                    <x-ui.button type="submit" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="save">Save Settings</span>
                        <span wire:loading wire:target="save">Saving...</span>
                    </x-ui.button>
                </div>
            </x-slot:footer>
        </x-ui.card>
    </form>
</div>
