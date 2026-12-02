<?php

namespace App\Support;

class ServiceIcons
{
    /**
     * Predefined locally rendered SVG medical and general service icons.
     *
     * @return array<string, array{label: string, keywords: string, svg: string}>
     */
    public static function all(): array
    {
        return [
            'medical' => [
                'label' => 'General Medical (Default)',
                'keywords' => 'general medical cross health clinic hospital',
                'svg' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 3h6v6h6v6h-6v6H9v-6H3V9h6V3z"/>',
            ],
            'stethoscope' => [
                'label' => 'OPD Consultation (Stethoscope)',
                'keywords' => 'opd consultation doctor physician stethoscope',
                'svg' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 4v5a4 4 0 0 0 8 0V4M5 4h2m6 0h2m-5 9v3a4 4 0 0 0 8 0v-2m0 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"/>',
            ],
            'registration' => [
                'label' => 'Registration (Clipboard)',
                'keywords' => 'registration desk form clipboard check-in',
                'svg' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2m-6 7h6m-6 4h4"/>',
            ],
            'billing' => [
                'label' => 'Billing (Receipt)',
                'keywords' => 'billing payment cash counter receipt invoice',
                'svg' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 3h10v18l-2.5-1.5L12 21l-2.5-1.5L7 21V3zm3 5h4m-4 4h4m-4 4h2"/>',
            ],
            'admission' => [
                'label' => 'Admission (Hospital Bed)',
                'keywords' => 'admission ipd inpatient bed ward',
                'svg' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 7v11m0-4h18m0 4v-6a2 2 0 0 0-2-2H8v4m-2-4a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3z"/>',
            ],
            'ultrasound' => [
                'label' => 'Ultrasound (US Monitor)',
                'keywords' => 'ultrasound usg sonography monitor imaging',
                'svg' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 5h16a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zm5 14h6m-3-3v3m-4-8c1.5-2 6.5-2 8 0m-6 2.5c1-1.2 3-1.2 4 0"/>',
            ],
            'endoscopy' => [
                'label' => 'Endoscopy (Stomach)',
                'keywords' => 'endoscopy stomach gastro colonoscopy',
                'svg' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10 4v3c0 1.5-4 2-4 6 0 3.5 2.5 6 6 6s6-2 6-5.5c0-3-2-4.5-4-5.5V4m-2 7c1.5 0 2.5 1 2.5 2.5"/>',
            ],
            'ecg' => [
                'label' => 'ECG (Heartbeat Monitor)',
                'keywords' => 'ecg ekg heartbeat pulse cardiac monitor',
                'svg' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12h3.5l2-5 3 10 2.5-7 1.5 2H21"/>',
            ],
            'echo' => [
                'label' => 'ECHO (Heart Ultrasound)',
                'keywords' => 'echo echocardiography heart cardiac',
                'svg' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 20s-7-4.5-7-9.5A4 4 0 0 1 12 7a4 4 0 0 1 7 3.5C19 15.5 12 20 12 20zm-3-8h2l1-2 1.5 4 1-2h1.5"/>',
            ],
            'doppler' => [
                'label' => 'Colour Doppler Echo (Heart & Waves)',
                'keywords' => 'doppler colour color echo heart waves vascular',
                'svg' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.5 19.5S4 15.5 4 10.5A3.8 3.8 0 0 1 10.5 7.5a3.8 3.8 0 0 1 6.5 3M15 13a3 3 0 0 1 0 6m2.5-8.5a6.5 6.5 0 0 1 0 11"/>',
            ],
            'ett' => [
                'label' => 'ETT (Treadmill)',
                'keywords' => 'ett exercise tolerance test treadmill stress cardiac',
                'svg' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 17l13-3 3 1.5M5 19h14M15 14l2-7h3M11 8a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zm-1 3l2 3"/>',
            ],
            'xray' => [
                'label' => 'X-Ray (Radiology)',
                'keywords' => 'xray x-ray radiology bone chest film',
                'svg' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 4h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1zm7 4v8m-3.5-6h7m-7 3h7m-5.5 3h4"/>',
            ],
            'ct' => [
                'label' => 'CT Scan (Scanner)',
                'keywords' => 'ct scan computed tomography scanner gantry',
                'svg' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3a8 8 0 1 0 8 8 8 8 0 0 0-8-8zm0 4a4 4 0 1 0 4 4 4 4 0 0 0-4-4zm-6 12h12m-8-4v4m4-4v4"/>',
            ],
            'mri' => [
                'label' => 'MRI (MRI Scanner)',
                'keywords' => 'mri magnetic resonance imaging scanner',
                'svg' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 17V9a7 7 0 0 1 14 0v8M3 17h18M9 17v-5a3 3 0 0 1 6 0v5"/>',
            ],
            'lab' => [
                'label' => 'Laboratory (Test Tube)',
                'keywords' => 'lab laboratory pathology blood test tube',
                'svg' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 3h6m-5 0v6l-4.5 7.5A2 2 0 0 0 7.2 19.5h9.6a2 2 0 0 0 1.7-3L14 9V3m-5 10h6"/>',
            ],
            'pharmacy' => [
                'label' => 'Pharmacy (Medicine)',
                'keywords' => 'pharmacy medicine drug prescription capsule pill',
                'svg' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.5 6.5l7 7a4.95 4.95 0 0 1-7 7l-7-7a4.95 4.95 0 0 1 7-7zm-3.5 3.5l7 7"/>',
            ],
        ];
    }

    /**
     * @return array<string, array{label: string, keywords: string, svg: string}>
     */
    public static function search(string $query): array
    {
        $term = strtolower(trim($query));
        $all = self::all();

        if ($term === '') {
            return $all;
        }

        return array_filter(
            $all,
            fn (array $item, string $key): bool => str_contains(strtolower($item['label'].' '.$item['keywords'].' '.$key), $term),
            ARRAY_FILTER_USE_BOTH
        );
    }

    public static function svg(?string $key): string
    {
        $all = self::all();
        $resolved = ($key && isset($all[$key])) ? $all[$key] : $all['medical'];

        return $resolved['svg'];
    }

    public static function isValid(?string $key): bool
    {
        if ($key === null || $key === '') {
            return true;
        }

        return array_key_exists($key, self::all());
    }
}
