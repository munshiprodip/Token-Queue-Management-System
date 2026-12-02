<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class TokenPrintLayout
{
    public const CURRENT_VERSION = 1;

    /** @var array<string, string> */
    public const FONT_STACKS = [
        'Arial' => 'Arial, Helvetica, sans-serif',
        'Verdana' => 'Verdana, Geneva, sans-serif',
        'Tahoma' => 'Tahoma, Geneva, sans-serif',
        'Courier New' => "'Courier New', Courier, monospace",
        'Times New Roman' => "'Times New Roman', Times, serif",
        'Roboto' => "'Roboto', Arial, sans-serif",
        'Inter' => "'Inter', Arial, sans-serif",
        'Noto Sans Bengali' => "'Noto Sans Bengali', 'Hind Siliguri', Arial, sans-serif",
        'Hind Siliguri' => "'Hind Siliguri', 'Noto Sans Bengali', Arial, sans-serif",
    ];

    /** @var list<string> */
    public const FONT_WEIGHTS = ['400', '500', '600', '700', '800'];

    /** @var list<string> */
    public const FONT_STYLES = ['normal', 'italic'];

    /** @var list<string> */
    public const ALIGNMENTS = ['left', 'center', 'right'];

    /** @var list<string> */
    public const TEXT_TRANSFORMS = ['none', 'uppercase', 'lowercase'];

    /** @var list<string> */
    public const BORDER_STYLES = ['solid', 'dashed', 'dotted'];

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'paper' => [
                'paper_width_mm' => 80.0,
                'printable_width_mm' => 72.0,
                'margin_top_mm' => 2.0,
                'margin_bottom_mm' => 2.0,
                'margin_left_mm' => 4.0,
                'margin_right_mm' => 4.0,
            ],
            'global' => [
                'font_family' => 'Noto Sans Bengali',
                'font_size_pt' => 9.5,
                'font_weight' => '400',
                'line_height' => 1.35,
                'text_align' => 'center',
                'section_spacing_px' => 2,
            ],
            'elements' => [
                'org_logo' => self::logoDefaults('Organization Logo', 1, true),
                'org_name' => self::textDefaults('Organization Name', 2, true, [
                    'font_size_pt' => 10.5,
                    'font_weight' => '700',
                    'margin_bottom_px' => 2,
                ]),
                'org_subtitle' => self::textDefaults('Organization Subtitle', 3, true, [
                    'font_size_pt' => 8.5,
                    'margin_bottom_px' => 2,
                ]),
                'org_address' => self::textDefaults('Address', 4, true, [
                    'font_size_pt' => 8.0,
                ]),
                'org_phone' => self::textDefaults('Phone / Hotline', 5, true, [
                    'font_size_pt' => 8.0,
                ]),
                'org_website' => self::textDefaults('Website', 6, true, [
                    'font_size_pt' => 8.0,
                ]),
                'sep_1' => self::separatorDefaults('Separator 1 (After Header)', 7, true),
                'service_name' => self::textDefaults('Service Name', 8, true, [
                    'font_size_pt' => 11.0,
                    'font_weight' => '700',
                    'text_transform' => 'uppercase',
                    'letter_spacing_px' => 0.4,
                    'margin_top_px' => 2,
                ]),
                'token_number_label' => self::textDefaults('Token Number Label', 9, true, [
                    'font_size_pt' => 8.5,
                    'text_transform' => 'uppercase',
                    'letter_spacing_px' => 0.8,
                    'margin_top_px' => 6,
                ]),
                'token_number' => self::textDefaults('Token Number (Required)', 10, true, [
                    'font_family' => 'Courier New',
                    'font_size_pt' => 28.0,
                    'font_weight' => '800',
                    'line_height' => 1.1,
                    'margin_top_px' => 2,
                    'margin_bottom_px' => 4,
                ]),
                'service_date' => self::textDefaults('Service Date', 11, true, [
                    'font_size_pt' => 10.5,
                    'font_weight' => '800',
                    'text_transform' => 'uppercase',
                    'border_enabled' => true,
                    'border_width_px' => 1.5,
                    'border_style' => 'solid',
                    'border_radius_px' => 0,
                    'padding_top_px' => 4,
                    'padding_bottom_px' => 4,
                    'padding_left_px' => 6,
                    'padding_right_px' => 6,
                    'margin_top_px' => 4,
                    'margin_bottom_px' => 4,
                ]),
                'sep_2' => self::separatorDefaults('Separator 2 (After Token)', 12, true),
                'issued_date' => self::textDefaults('Issued Date', 13, true, [
                    'font_size_pt' => 8.5,
                ]),
                'issued_time' => self::textDefaults('Issued Time', 14, true, [
                    'font_size_pt' => 8.5,
                ]),
                'issuer_name' => self::textDefaults('Token Issuer Name', 15, true, [
                    'font_size_pt' => 8.5,
                ]),
                'sep_3' => self::separatorDefaults('Separator 3 (Before Footer)', 16, true),
                'english_instruction' => self::textDefaults('English Instruction', 17, true, [
                    'font_size_pt' => 8.5,
                    'font_weight' => '600',
                ]),
                'bangla_instruction' => self::textDefaults('Bangla Instruction', 18, true, [
                    'font_family' => 'Noto Sans Bengali',
                    'font_size_pt' => 8.5,
                    'font_weight' => '600',
                    'line_height' => 1.45,
                ]),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>|null  $saved
     * @return array<string, mixed>
     */
    public static function mergeWithDefaults(?array $saved): array
    {
        $defaults = self::defaults();
        if (! $saved) {
            return $defaults;
        }

        $merged = [
            'paper' => array_merge($defaults['paper'], is_array($saved['paper'] ?? null) ? $saved['paper'] : []),
            'global' => array_merge($defaults['global'], is_array($saved['global'] ?? null) ? $saved['global'] : []),
            'elements' => [],
        ];

        $savedElements = is_array($saved['elements'] ?? null) ? $saved['elements'] : [];
        foreach ($defaults['elements'] as $key => $defElement) {
            $savedEl = is_array($savedElements[$key] ?? null) ? $savedElements[$key] : [];
            $merged['elements'][$key] = array_merge($defElement, $savedEl, [
                'key' => $key,
                'label' => $defElement['label'],
                'type' => $defElement['type'],
            ]);
        }

        $merged['elements']['token_number']['enabled'] = true;

        return $merged;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function validateAndNormalize(array $input): array
    {
        $merged = self::mergeWithDefaults($input);

        $paper = $merged['paper'];
        $paperWidth = self::clampFloat($paper['paper_width_mm'] ?? 80, 48, 112);
        $printableWidth = self::clampFloat($paper['printable_width_mm'] ?? 72, 40, $paperWidth);
        $marginTop = self::clampFloat($paper['margin_top_mm'] ?? 2, 0, 20);
        $marginBottom = self::clampFloat($paper['margin_bottom_mm'] ?? 2, 0, 20);
        $marginLeft = self::clampFloat($paper['margin_left_mm'] ?? 4, 0, 20);
        $marginRight = self::clampFloat($paper['margin_right_mm'] ?? 4, 0, 20);

        if (($printableWidth + $marginLeft + $marginRight) > ($paperWidth + 0.01)) {
            throw ValidationException::withMessages([
                'layout.paper.printable_width_mm' => "Printable width ({$printableWidth} mm) plus left/right margins ({$marginLeft} + {$marginRight} mm) cannot exceed paper width ({$paperWidth} mm).",
            ]);
        }

        $merged['paper'] = [
            'paper_width_mm' => $paperWidth,
            'printable_width_mm' => $printableWidth,
            'margin_top_mm' => $marginTop,
            'margin_bottom_mm' => $marginBottom,
            'margin_left_mm' => $marginLeft,
            'margin_right_mm' => $marginRight,
        ];

        $global = $merged['global'];
        $merged['global'] = [
            'font_family' => self::allowlist($global['font_family'] ?? 'Noto Sans Bengali', array_keys(self::FONT_STACKS), 'Noto Sans Bengali'),
            'font_size_pt' => self::clampFloat($global['font_size_pt'] ?? 9.5, 6, 36),
            'font_weight' => self::allowlist((string) ($global['font_weight'] ?? '400'), self::FONT_WEIGHTS, '400'),
            'line_height' => self::clampFloat($global['line_height'] ?? 1.35, 1.0, 2.5),
            'text_align' => self::allowlist($global['text_align'] ?? 'center', self::ALIGNMENTS, 'center'),
            'section_spacing_px' => self::clampInt($global['section_spacing_px'] ?? 2, 0, 24),
        ];

        foreach ($merged['elements'] as $key => $el) {
            $type = $el['type'];
            $base = [
                'key' => $key,
                'label' => $el['label'],
                'type' => $type,
                'order' => self::clampInt($el['order'] ?? 1, 1, 100),
                'enabled' => $key === 'token_number' ? true : (bool) ($el['enabled'] ?? true),
            ];

            if ($type === 'logo') {
                $merged['elements'][$key] = array_merge($base, [
                    'width_mm' => self::clampFloat($el['width_mm'] ?? 24, 8, $printableWidth),
                    'max_height_px' => self::clampInt($el['max_height_px'] ?? 44, 16, 160),
                    'align' => self::allowlist($el['align'] ?? 'center', self::ALIGNMENTS, 'center'),
                    'margin_top_px' => self::clampInt($el['margin_top_px'] ?? 0, 0, 32),
                    'margin_bottom_px' => self::clampInt($el['margin_bottom_px'] ?? 6, 0, 32),
                ]);
            } elseif ($type === 'separator') {
                $merged['elements'][$key] = array_merge($base, [
                    'border_style' => self::allowlist($el['border_style'] ?? 'dashed', self::BORDER_STYLES, 'dashed'),
                    'thickness_px' => self::clampFloat($el['thickness_px'] ?? 1, 0.5, 5),
                    'width_pct' => self::clampInt($el['width_pct'] ?? 100, 20, 100),
                    'margin_top_px' => self::clampInt($el['margin_top_px'] ?? 6, 0, 32),
                    'margin_bottom_px' => self::clampInt($el['margin_bottom_px'] ?? 6, 0, 32),
                ]);
            } else {
                $fontFamily = ($el['font_family'] ?? '') !== '' ? self::allowlist((string) $el['font_family'], array_keys(self::FONT_STACKS), '') : '';
                $fontWeight = ($el['font_weight'] ?? '') !== '' ? self::allowlist((string) $el['font_weight'], self::FONT_WEIGHTS, '') : '';
                $textAlign = ($el['text_align'] ?? '') !== '' ? self::allowlist((string) $el['text_align'], self::ALIGNMENTS, '') : '';

                $merged['elements'][$key] = array_merge($base, [
                    'font_family' => $fontFamily,
                    'font_size_pt' => ($el['font_size_pt'] ?? '') !== '' && $el['font_size_pt'] !== null ? self::clampFloat($el['font_size_pt'], 6, 48) : null,
                    'font_weight' => $fontWeight,
                    'font_style' => self::allowlist($el['font_style'] ?? 'normal', self::FONT_STYLES, 'normal'),
                    'underline' => (bool) ($el['underline'] ?? false),
                    'text_align' => $textAlign,
                    'text_transform' => self::allowlist($el['text_transform'] ?? 'none', self::TEXT_TRANSFORMS, 'none'),
                    'letter_spacing_px' => self::clampFloat($el['letter_spacing_px'] ?? 0, -1, 10),
                    'line_height' => ($el['line_height'] ?? '') !== '' && $el['line_height'] !== null ? self::clampFloat($el['line_height'], 1.0, 2.5) : null,
                    'margin_top_px' => self::clampInt($el['margin_top_px'] ?? 0, 0, 32),
                    'margin_bottom_px' => self::clampInt($el['margin_bottom_px'] ?? 0, 0, 32),
                    'padding_top_px' => self::clampInt($el['padding_top_px'] ?? 0, 0, 24),
                    'padding_bottom_px' => self::clampInt($el['padding_bottom_px'] ?? 0, 0, 24),
                    'padding_left_px' => self::clampInt($el['padding_left_px'] ?? 0, 0, 24),
                    'padding_right_px' => self::clampInt($el['padding_right_px'] ?? 0, 0, 24),
                    'border_enabled' => (bool) ($el['border_enabled'] ?? false),
                    'border_width_px' => self::clampFloat($el['border_width_px'] ?? 1, 0.5, 5),
                    'border_style' => self::allowlist($el['border_style'] ?? 'solid', self::BORDER_STYLES, 'solid'),
                    'border_radius_px' => self::clampInt($el['border_radius_px'] ?? 0, 0, 20),
                ]);
            }
        }

        // Normalize sequential ordering 1..N
        $ordered = self::orderedElements($merged);
        $i = 1;
        foreach ($ordered as $el) {
            $merged['elements'][$el['key']]['order'] = $i++;
        }

        return $merged;
    }

    /**
     * @param  array<string, mixed>  $layout
     * @return list<array<string, mixed>>
     */
    public static function orderedElements(array $layout): array
    {
        $elements = array_values($layout['elements'] ?? []);
        usort($elements, fn (array $a, array $b) => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));

        return $elements;
    }

    public static function fontStack(string $familyKey): string
    {
        return self::FONT_STACKS[$familyKey] ?? self::FONT_STACKS['Noto Sans Bengali'];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private static function textDefaults(string $label, int $order, bool $enabled, array $overrides = []): array
    {
        return array_merge([
            'label' => $label,
            'type' => 'text',
            'order' => $order,
            'enabled' => $enabled,
            'font_family' => '',
            'font_size_pt' => null,
            'font_weight' => '',
            'font_style' => 'normal',
            'underline' => false,
            'text_align' => '',
            'text_transform' => 'none',
            'letter_spacing_px' => 0.0,
            'line_height' => null,
            'margin_top_px' => 0,
            'margin_bottom_px' => 0,
            'padding_top_px' => 0,
            'padding_bottom_px' => 0,
            'padding_left_px' => 0,
            'padding_right_px' => 0,
            'border_enabled' => false,
            'border_width_px' => 1.0,
            'border_style' => 'solid',
            'border_radius_px' => 0,
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private static function logoDefaults(string $label, int $order, bool $enabled): array
    {
        return [
            'label' => $label,
            'type' => 'logo',
            'order' => $order,
            'enabled' => $enabled,
            'width_mm' => 24.0,
            'max_height_px' => 44,
            'align' => 'center',
            'margin_top_px' => 0,
            'margin_bottom_px' => 6,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function separatorDefaults(string $label, int $order, bool $enabled): array
    {
        return [
            'label' => $label,
            'type' => 'separator',
            'order' => $order,
            'enabled' => $enabled,
            'border_style' => 'dashed',
            'thickness_px' => 1.0,
            'width_pct' => 100,
            'margin_top_px' => 6,
            'margin_bottom_px' => 6,
        ];
    }

    private static function clampFloat(mixed $value, float $min, float $max): float
    {
        $num = is_numeric($value) ? (float) $value : $min;

        return round(max($min, min($max, $num)), 2);
    }

    private static function clampInt(mixed $value, int $min, int $max): int
    {
        $num = is_numeric($value) ? (int) round((float) $value) : $min;

        return max($min, min($max, $num));
    }

    /**
     * @param  list<string>  $allowed
     */
    private static function allowlist(string $value, array $allowed, string $fallback): string
    {
        return in_array($value, $allowed, true) ? $value : $fallback;
    }
}
