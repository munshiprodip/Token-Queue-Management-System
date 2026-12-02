@php
    use App\Support\TokenPrintLayout;

    $ps = $ps ?? $printSettings ?? app(\App\Services\TokenPrintSettingsService::class)->current();
    $org = $org ?? app(\App\Services\OrganizationSettingsService::class)->current();
    $layout = TokenPrintLayout::mergeWithDefaults($ps['layout'] ?? null);

    $paper = $layout['paper'];
    $global = $layout['global'];
    $interactive = $interactive ?? false;
    $selectedKey = $selectedElementKey ?? null;

    $globalFontStack = TokenPrintLayout::fontStack((string) $global['font_family']);
    $globalSizePt = (float) $global['font_size_pt'];
    $globalWeight = (string) $global['font_weight'];
    $globalLineHeight = (float) $global['line_height'];
    $globalAlign = (string) $global['text_align'];
    $sectionSpacing = (int) $global['section_spacing_px'];

    $valueFor = function (string $key) use ($org, $ps, $tokenData): ?string {
        return match ($key) {
            'org_logo' => ! empty($org['logo_url']) ? (string) $org['logo_url'] : null,
            'org_name' => trim((string) ($org['organization_name'] ?? '')) ?: null,
            'org_subtitle' => trim((string) ($org['subtitle'] ?? '')) ?: null,
            'org_address' => trim((string) ($org['address'] ?? '')) ?: null,
            'org_phone' => ! empty($org['phone']) ? 'Tel: '.trim((string) $org['phone']) : null,
            'org_website' => trim((string) ($org['website'] ?? '')) ?: null,
            'service_name' => trim((string) ($tokenData['service_name'] ?? '')) ?: null,
            'token_number_label' => 'Token Number',
            'token_number' => (string) ($tokenData['token_no'] ?? ''),
            'service_date' => ! empty($tokenData['service_date_formatted']) ? 'SERVICE DATE: '.$tokenData['service_date_formatted'] : null,
            'issued_date' => ! empty($tokenData['issued_date_local']) ? 'Issued Date: '.$tokenData['issued_date_local'] : null,
            'issued_time' => ! empty($tokenData['issued_time_local']) ? 'Issued Time: '.$tokenData['issued_time_local'] : null,
            'issuer_name' => ! empty($tokenData['issuer_name'])
                ? 'Issuer: '.$tokenData['issuer_name'].(! empty($tokenData['issuer_location']) ? ' ('.$tokenData['issuer_location'].')' : '')
                : null,
            'english_instruction' => trim((string) ($ps['english_instruction'] ?? '')) ?: null,
            'bangla_instruction' => trim((string) ($ps['bangla_instruction'] ?? '')) ?: null,
            default => null,
        };
    };

    // 1. Collect enabled & non-empty elements in display order
    $candidateElements = [];
    foreach (TokenPrintLayout::orderedElements($layout) as $el) {
        $key = $el['key'];
        if ($key !== 'token_number' && empty($el['enabled'])) {
            continue;
        }
        if ($el['type'] === 'separator') {
            $candidateElements[] = ['el' => $el, 'value' => '__SEP__'];
            continue;
        }
        $val = $valueFor($key);
        if ($val === null || $val === '') {
            continue;
        }
        $candidateElements[] = ['el' => $el, 'value' => $val];
    }

    // 2. Suppress leading, trailing, and consecutive separators
    $renderList = [];
    foreach ($candidateElements as $item) {
        $isSep = $item['el']['type'] === 'separator';
        if ($isSep && ($renderList === [] || end($renderList)['el']['type'] === 'separator')) {
            continue;
        }
        $renderList[] = $item;
    }
    while ($renderList !== [] && end($renderList)['el']['type'] === 'separator') {
        array_pop($renderList);
    }

    $containerStyle = sprintf(
        'width: %smm; max-width: 100%%; margin: 0 auto; padding: %smm %smm %smm %smm; box-sizing: border-box; color: #000000; background: #ffffff; font-family: %s; font-size: %spt; font-weight: %s; line-height: %s; text-align: %s; word-wrap: break-word; overflow-wrap: break-word;',
        $interactive ? $paper['paper_width_mm'] : $paper['printable_width_mm'],
        $paper['margin_top_mm'],
        $paper['margin_right_mm'],
        $paper['margin_bottom_mm'],
        $paper['margin_left_mm'],
        $globalFontStack,
        $globalSizePt,
        $globalWeight,
        $globalLineHeight,
        $globalAlign
    );
@endphp

<div style="{{ $containerStyle }}">
    <div style="{{ $interactive ? 'width: '.$paper['printable_width_mm'].'mm; max-width: 100%; margin: 0 auto; outline: 1px dashed #cbd5e1; outline-offset: 2px;' : 'width: 100%;' }}">
        @if(! empty($tokenData['is_sample']))
            <div style="border: 1.5px solid #000; padding: 3px 6px; margin-bottom: 6px; font-size: 9pt; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; text-align: center;">
                SAMPLE / TEST TOKEN
            </div>
        @endif

        @foreach($renderList as $item)
            @php
                $el = $item['el'];
                $key = $el['key'];
                $val = $item['value'];
                $isSelected = $interactive && $selectedKey === $key;
                $interactiveAttr = $interactive ? 'wire:click="selectElement(\''.$key.'\')"' : '';
                $interactiveClass = $interactive
                    ? ($isSelected ? 'ring-2 ring-teal-600 bg-teal-50/60 rounded cursor-pointer' : 'hover:bg-slate-100/70 rounded cursor-pointer')
                    : '';
            @endphp

            @if($el['type'] === 'separator')
                @php
                    $sepStyle = sprintf(
                        'border-top: %spx %s #000000; width: %s%%; margin: %spx auto %spx auto;',
                        $el['thickness_px'],
                        $el['border_style'],
                        $el['width_pct'],
                        (int) $el['margin_top_px'] + $sectionSpacing,
                        (int) $el['margin_bottom_px'] + $sectionSpacing
                    );
                @endphp
                <div {!! $interactiveAttr !!} class="{{ $interactiveClass }}" style="padding: 2px 0;">
                    <div style="{{ $sepStyle }}"></div>
                </div>
            @elseif($el['type'] === 'logo')
                @php
                    $justify = match ($el['align']) {
                        'left' => 'flex-start',
                        'right' => 'flex-end',
                        default => 'center',
                    };
                    $wrapStyle = sprintf(
                        'display: flex; justify-content: %s; margin-top: %spx; margin-bottom: %spx;',
                        $justify,
                        (int) $el['margin_top_px'] + $sectionSpacing,
                        (int) $el['margin_bottom_px']
                    );
                    $imgStyle = sprintf(
                        'width: %smm; max-width: 100%%; max-height: %spx; height: auto; object-fit: contain; filter: grayscale(100%%) contrast(125%%);',
                        $el['width_mm'],
                        $el['max_height_px']
                    );
                @endphp
                <div {!! $interactiveAttr !!} class="{{ $interactiveClass }}" style="{{ $wrapStyle }}">
                    <img src="{{ $val }}" alt="{{ $org['organization_name'] ?? 'Logo' }}" style="{{ $imgStyle }}">
                </div>
            @else
                @php
                    $fontStack = ! empty($el['font_family']) ? TokenPrintLayout::fontStack((string) $el['font_family']) : $globalFontStack;
                    $fontSize = ($el['font_size_pt'] ?? null) !== null ? $el['font_size_pt'].'pt' : $globalSizePt.'pt';
                    $fontWeight = ! empty($el['font_weight']) ? $el['font_weight'] : $globalWeight;
                    $lineHeight = ($el['line_height'] ?? null) !== null ? $el['line_height'] : $globalLineHeight;
                    $textAlign = ! empty($el['text_align']) ? $el['text_align'] : $globalAlign;
                    $textDecoration = ! empty($el['underline']) ? 'underline' : 'none';
                    $borderCss = ! empty($el['border_enabled'])
                        ? sprintf('border: %spx %s #000000; border-radius: %spx;', $el['border_width_px'], $el['border_style'], $el['border_radius_px'])
                        : '';

                    $textStyle = sprintf(
                        'font-family: %s; font-size: %s; font-weight: %s; font-style: %s; text-decoration: %s; text-align: %s; text-transform: %s; letter-spacing: %spx; line-height: %s; margin-top: %spx; margin-bottom: %spx; padding: %spx %spx %spx %spx; %s word-wrap: break-word; overflow-wrap: break-word;',
                        $fontStack,
                        $fontSize,
                        $fontWeight,
                        $el['font_style'] ?? 'normal',
                        $textDecoration,
                        $textAlign,
                        $el['text_transform'] ?? 'none',
                        $el['letter_spacing_px'] ?? 0,
                        $lineHeight,
                        (int) ($el['margin_top_px'] ?? 0) + $sectionSpacing,
                        (int) ($el['margin_bottom_px'] ?? 0),
                        (int) ($el['padding_top_px'] ?? 0),
                        (int) ($el['padding_right_px'] ?? 0),
                        (int) ($el['padding_bottom_px'] ?? 0),
                        (int) ($el['padding_left_px'] ?? 0),
                        $borderCss
                    );
                @endphp
                <div {!! $interactiveAttr !!} class="{{ $interactiveClass }}" style="{{ $textStyle }}">
                    {{ $val }}
                </div>
            @endif
        @endforeach
    </div>
</div>
