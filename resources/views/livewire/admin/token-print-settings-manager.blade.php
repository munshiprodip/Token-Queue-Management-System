<div class="space-y-6">
    @php
        $paperWidth = $previewPrintSettings['layout']['paper']['paper_width_mm'] ?? 80;
    @endphp

    <style>
        @media print {
            @page {
                size: {{ $paperWidth }}mm auto;
                margin: 0;
            }
            aside, header, .print-settings-screen {
                display: none !important;
            }
            main {
                padding: 0 !important;
                margin: 0 !important;
            }
            .print-settings-sample-only {
                display: block !important;
            }
        }
    </style>

    <div class="print-settings-screen space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold text-slate-900">80 mm Thermal Token Print Designer</h1>
                <p class="text-sm text-slate-500">
                    Customize paper dimensions, global typography, element visibility, ordering, and formatting. Click any element in the preview to edit it.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" wire:click="save" wire:loading.attr="disabled"
                        class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800 cursor-pointer">
                    Save Settings
                </button>
                <button type="button" wire:click="resetDefaults" wire:loading.attr="disabled"
                        class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                    Reset to Default Template
                </button>
                <button type="button" onclick="window.print()"
                        class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 cursor-pointer">
                    Test Print
                </button>
            </div>
        </div>

        @if($serviceDateDisabled)
            <div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                <strong>Warning:</strong> Service Date is currently disabled. Advance-issued tokens require patients to know their scheduled service date.
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-900">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
            {{-- Left Panel: Paper, Global Defaults, Elements, Selected Element Properties --}}
            <div class="xl:col-span-7 space-y-5">
                {{-- Paper & Global Layout --}}
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-4">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-600">Paper &amp; Global Layout</h2>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Paper Width (mm)</label>
                            <input type="number" wire:model.live.debounce.300ms="layout.paper.paper_width_mm" min="48" max="112" step="1"
                                   class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Printable Width (mm)</label>
                            <input type="number" wire:model.live.debounce.300ms="layout.paper.printable_width_mm" min="40" max="112" step="1"
                                   class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Section Spacing (px)</label>
                            <input type="number" wire:model.live.debounce.200ms="layout.global.section_spacing_px" min="0" max="24" step="1"
                                   class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Top Margin (mm)</label>
                            <input type="number" wire:model.live.debounce.200ms="layout.paper.margin_top_mm" min="0" max="20" step="0.5"
                                   class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Bottom Margin (mm)</label>
                            <input type="number" wire:model.live.debounce.200ms="layout.paper.margin_bottom_mm" min="0" max="20" step="0.5"
                                   class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block font-medium text-slate-700 mb-1">Left (mm)</label>
                                <input type="number" wire:model.live.debounce.200ms="layout.paper.margin_left_mm" min="0" max="20" step="0.5"
                                       class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                            </div>
                            <div>
                                <label class="block font-medium text-slate-700 mb-1">Right (mm)</label>
                                <input type="number" wire:model.live.debounce.200ms="layout.paper.margin_right_mm" min="0" max="20" step="0.5"
                                       class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-xs pt-2 border-t border-slate-100">
                        <div class="col-span-2 sm:col-span-2">
                            <label class="block font-medium text-slate-700 mb-1">Default Font</label>
                            <select wire:model.live="layout.global.font_family" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                                @foreach($fontOptions as $font)
                                    <option value="{{ $font }}">{{ $font }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Size (pt)</label>
                            <input type="number" wire:model.live.debounce.200ms="layout.global.font_size_pt" min="6" max="36" step="0.5"
                                   class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Weight</label>
                            <select wire:model.live="layout.global.font_weight" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                                @foreach($fontWeights as $w)
                                    <option value="{{ $w }}">{{ $w }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-medium text-slate-700 mb-1">Align</label>
                            <select wire:model.live="layout.global.text_align" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                                @foreach($alignments as $al)
                                    <option value="{{ $al }}">{{ ucfirst($al) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Printable Elements List & Selected Element Properties --}}
                <div class="grid grid-cols-1 md:grid-cols-12 gap-5">
                    <div class="md:col-span-5 bg-white rounded-xl border border-slate-200 shadow-sm p-4 space-y-2">
                        <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-600 mb-2">Elements &amp; Order</h2>
                        <div class="max-h-[460px] overflow-y-auto divide-y divide-slate-100">
                            @foreach($orderedElements as $idx => $el)
                                @php
                                    $key = $el['key'];
                                    $isSel = $selectedElementKey === $key;
                                    $isRequired = $key === 'token_number';
                                @endphp
                                <div class="py-2 px-2 flex items-center justify-between gap-2 rounded-lg {{ $isSel ? 'bg-teal-50 border border-teal-300' : 'hover:bg-slate-50' }}">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <input type="checkbox"
                                               wire:model.live="layout.elements.{{ $key }}.enabled"
                                               @if($isRequired) disabled checked @endif
                                               class="rounded border-slate-300 text-teal-700">
                                        <button type="button" wire:click="selectElement('{{ $key }}')"
                                                class="text-left text-xs font-medium truncate cursor-pointer {{ $isSel ? 'text-teal-900 font-bold' : 'text-slate-800' }}">
                                            {{ $el['label'] }}
                                        </button>
                                    </div>
                                    <div class="flex items-center gap-1 flex-shrink-0">
                                        <button type="button" wire:click="moveUp('{{ $key }}')" @if($idx === 0) disabled @endif
                                                class="px-1.5 py-0.5 text-xs rounded border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 disabled:opacity-30 cursor-pointer" title="Move Up">
                                            ↑
                                        </button>
                                        <button type="button" wire:click="moveDown('{{ $key }}')" @if($idx === count($orderedElements) - 1) disabled @endif
                                                class="px-1.5 py-0.5 text-xs rounded border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 disabled:opacity-30 cursor-pointer" title="Move Down">
                                            ↓
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="md:col-span-7 bg-white rounded-xl border border-slate-200 shadow-sm p-4 space-y-4">
                        @if($selectedElement)
                            @php $ek = $selectedElement['key']; @endphp
                            <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                                <div>
                                    <div class="text-xs font-semibold uppercase tracking-wider text-teal-700">Selected Element</div>
                                    <h3 class="text-sm font-bold text-slate-900">{{ $selectedElement['label'] }}</h3>
                                </div>
                                <button type="button" wire:click="resetSelectedElement"
                                        class="text-xs font-medium text-slate-600 hover:text-slate-900 underline cursor-pointer">
                                    Reset Selected Element
                                </button>
                            </div>

                            @if($selectedElement['type'] === 'logo')
                                <div class="grid grid-cols-2 gap-3 text-xs">
                                    <div>
                                        <label class="block font-medium text-slate-700 mb-1">Width (mm)</label>
                                        <input type="number" wire:model.live.debounce.200ms="layout.elements.{{ $ek }}.width_mm" min="8" max="100" step="1"
                                               class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-700 mb-1">Max Height (px)</label>
                                        <input type="number" wire:model.live.debounce.200ms="layout.elements.{{ $ek }}.max_height_px" min="16" max="160" step="2"
                                               class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-700 mb-1">Alignment</label>
                                        <select wire:model.live="layout.elements.{{ $ek }}.align" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                                            @foreach($alignments as $al)
                                                <option value="{{ $al }}">{{ ucfirst($al) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block font-medium text-slate-700 mb-1">Top (px)</label>
                                            <input type="number" wire:model.live.debounce.200ms="layout.elements.{{ $ek }}.margin_top_px" min="0" max="32"
                                                   class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                                        </div>
                                        <div>
                                            <label class="block font-medium text-slate-700 mb-1">Bottom (px)</label>
                                            <input type="number" wire:model.live.debounce.200ms="layout.elements.{{ $ek }}.margin_bottom_px" min="0" max="32"
                                                   class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                                        </div>
                                    </div>
                                </div>
                            @elseif($selectedElement['type'] === 'separator')
                                <div class="grid grid-cols-2 gap-3 text-xs">
                                    <div>
                                        <label class="block font-medium text-slate-700 mb-1">Line Style</label>
                                        <select wire:model.live="layout.elements.{{ $ek }}.border_style" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                                            @foreach($borderStyles as $bs)
                                                <option value="{{ $bs }}">{{ ucfirst($bs) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-700 mb-1">Thickness (px)</label>
                                        <input type="number" wire:model.live.debounce.200ms="layout.elements.{{ $ek }}.thickness_px" min="0.5" max="5" step="0.5"
                                               class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                                    </div>
                                    <div>
                                        <label class="block font-medium text-slate-700 mb-1">Width (%)</label>
                                        <input type="number" wire:model.live.debounce.200ms="layout.elements.{{ $ek }}.width_pct" min="20" max="100" step="5"
                                               class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block font-medium text-slate-700 mb-1">Top (px)</label>
                                            <input type="number" wire:model.live.debounce.200ms="layout.elements.{{ $ek }}.margin_top_px" min="0" max="32"
                                                   class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                                        </div>
                                        <div>
                                            <label class="block font-medium text-slate-700 mb-1">Bottom (px)</label>
                                            <input type="number" wire:model.live.debounce.200ms="layout.elements.{{ $ek }}.margin_bottom_px" min="0" max="32"
                                                   class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="space-y-3 text-xs">
                                    <div class="grid grid-cols-2 gap-3">
                                        <div>
                                            <label class="block font-medium text-slate-700 mb-1">Font Family</label>
                                            <select wire:model.live="layout.elements.{{ $ek }}.font_family" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                                                <option value="">Inherit Global</option>
                                                @foreach($fontOptions as $font)
                                                    <option value="{{ $font }}">{{ $font }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block font-medium text-slate-700 mb-1">Font Size (pt)</label>
                                            <input type="number" wire:model.live.debounce.200ms="layout.elements.{{ $ek }}.font_size_pt" min="6" max="48" step="0.5" placeholder="Inherit"
                                                   class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                                        </div>
                                        <div>
                                            <label class="block font-medium text-slate-700 mb-1">Weight</label>
                                            <select wire:model.live="layout.elements.{{ $ek }}.font_weight" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                                                <option value="">Inherit Global</option>
                                                @foreach($fontWeights as $w)
                                                    <option value="{{ $w }}">{{ $w }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block font-medium text-slate-700 mb-1">Alignment</label>
                                            <select wire:model.live="layout.elements.{{ $ek }}.text_align" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                                                <option value="">Inherit Global</option>
                                                @foreach($alignments as $al)
                                                    <option value="{{ $al }}">{{ ucfirst($al) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block font-medium text-slate-700 mb-1">Transform</label>
                                            <select wire:model.live="layout.elements.{{ $ek }}.text_transform" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                                                @foreach($textTransforms as $tt)
                                                    <option value="{{ $tt }}">{{ ucfirst($tt) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block font-medium text-slate-700 mb-1">Line Height</label>
                                            <input type="number" wire:model.live.debounce.200ms="layout.elements.{{ $ek }}.line_height" min="1.0" max="2.5" step="0.05" placeholder="Inherit"
                                                   class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-4 pt-1">
                                        <label class="inline-flex items-center gap-1.5 text-slate-800">
                                            <input type="checkbox" wire:model.live="layout.elements.{{ $ek }}.font_style" value="italic"
                                                   x-on:change="$wire.set('layout.elements.{{ $ek }}.font_style', $event.target.checked ? 'italic' : 'normal')"
                                                   @checked(($selectedElement['font_style'] ?? 'normal') === 'italic')
                                                   class="rounded border-slate-300 text-teal-700">
                                            <span>Italic</span>
                                        </label>
                                        <label class="inline-flex items-center gap-1.5 text-slate-800">
                                            <input type="checkbox" wire:model.live="layout.elements.{{ $ek }}.underline" class="rounded border-slate-300 text-teal-700">
                                            <span>Underline</span>
                                        </label>
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-slate-700 font-medium">Letter Spacing (px):</span>
                                            <input type="number" wire:model.live.debounce.200ms="layout.elements.{{ $ek }}.letter_spacing_px" min="-1" max="10" step="0.2"
                                                   class="w-16 rounded border border-slate-300 px-2 py-1 text-xs">
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-100">
                                        <div>
                                            <label class="block font-medium text-slate-700 mb-1">Margin Top/Bot</label>
                                            <div class="grid grid-cols-2 gap-1">
                                                <input type="number" wire:model.live.debounce.200ms="layout.elements.{{ $ek }}.margin_top_px" min="0" max="32" class="w-full rounded border border-slate-300 px-1.5 py-1 text-xs">
                                                <input type="number" wire:model.live.debounce.200ms="layout.elements.{{ $ek }}.margin_bottom_px" min="0" max="32" class="w-full rounded border border-slate-300 px-1.5 py-1 text-xs">
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block font-medium text-slate-700 mb-1">Pad Top/Bot</label>
                                            <div class="grid grid-cols-2 gap-1">
                                                <input type="number" wire:model.live.debounce.200ms="layout.elements.{{ $ek }}.padding_top_px" min="0" max="24" class="w-full rounded border border-slate-300 px-1.5 py-1 text-xs">
                                                <input type="number" wire:model.live.debounce.200ms="layout.elements.{{ $ek }}.padding_bottom_px" min="0" max="24" class="w-full rounded border border-slate-300 px-1.5 py-1 text-xs">
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block font-medium text-slate-700 mb-1">Pad L/R</label>
                                            <div class="grid grid-cols-2 gap-1">
                                                <input type="number" wire:model.live.debounce.200ms="layout.elements.{{ $ek }}.padding_left_px" min="0" max="24" class="w-full rounded border border-slate-300 px-1.5 py-1 text-xs">
                                                <input type="number" wire:model.live.debounce.200ms="layout.elements.{{ $ek }}.padding_right_px" min="0" max="24" class="w-full rounded border border-slate-300 px-1.5 py-1 text-xs">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="pt-2 border-t border-slate-100 space-y-2">
                                        <label class="inline-flex items-center gap-1.5 text-slate-800 font-medium">
                                            <input type="checkbox" wire:model.live="layout.elements.{{ $ek }}.border_enabled" class="rounded border-slate-300 text-teal-700">
                                            <span>Enable Border</span>
                                        </label>
                                        @if(! empty($selectedElement['border_enabled']))
                                            <div class="grid grid-cols-3 gap-2">
                                                <div>
                                                    <label class="block text-slate-600 mb-0.5">Width (px)</label>
                                                    <input type="number" wire:model.live.debounce.200ms="layout.elements.{{ $ek }}.border_width_px" min="0.5" max="5" step="0.5" class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                                </div>
                                                <div>
                                                    <label class="block text-slate-600 mb-0.5">Style</label>
                                                    <select wire:model.live="layout.elements.{{ $ek }}.border_style" class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                                        @foreach($borderStyles as $bs)
                                                            <option value="{{ $bs }}">{{ ucfirst($bs) }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-slate-600 mb-0.5">Radius (px)</label>
                                                    <input type="number" wire:model.live.debounce.200ms="layout.elements.{{ $ek }}.border_radius_px" min="0" max="20" class="w-full rounded border border-slate-300 px-2 py-1 text-xs">
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        @endif
                    </div>
                </div>

                {{-- Editable Footer Instructions --}}
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-3">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-600">Footer Instructions</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="english_instruction" class="block text-xs font-medium text-slate-700 mb-1">English Instruction</label>
                            <input id="english_instruction" type="text" wire:model.live.debounce.250ms="english_instruction" maxlength="300"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label for="bangla_instruction" class="block text-xs font-medium text-slate-700 mb-1">Bangla Instruction</label>
                            <input id="bangla_instruction" type="text" wire:model.live.debounce.250ms="bangla_instruction" maxlength="300"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Panel: Live 80 mm Thermal Token Preview --}}
            <div class="xl:col-span-5 bg-white rounded-xl border border-slate-200 shadow-sm p-5 sticky top-4">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-600">Live Thermal Token Preview</h2>
                    <span class="text-xs font-mono text-slate-500">
                        {{ $previewPrintSettings['layout']['paper']['paper_width_mm'] }}mm paper &middot;
                        {{ $previewPrintSettings['layout']['paper']['printable_width_mm'] }}mm print
                    </span>
                </div>
                <div class="bg-slate-100 rounded-xl p-4 border border-dashed border-slate-300 overflow-x-auto flex justify-center">
                    <div class="shadow-md border border-slate-300 bg-white">
                        @include('partials.token-receipt', [
                            'org' => $previewOrg,
                            'ps' => $previewPrintSettings,
                            'tokenData' => $sampleTokenData,
                            'interactive' => true,
                            'selectedElementKey' => $selectedElementKey,
                        ])
                    </div>
                </div>
                <p class="mt-2 text-xs text-slate-500 text-center">
                    Dashed outline indicates printable width. Click any element above to edit its formatting.
                </p>
            </div>
        </div>
    </div>

    {{-- Isolated print-only sample receipt for Test Print --}}
    <div class="print-settings-sample-only hidden">
        @include('partials.token-receipt', [
            'org' => $previewOrg,
            'ps' => $previewPrintSettings,
            'tokenData' => $sampleTokenData,
        ])
    </div>
</div>
