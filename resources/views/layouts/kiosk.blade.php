<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? ($org['organization_name'] ?? 'Self-Service Kiosk') }}</title>
    @if(! empty($org['logo_url']))
        <link rel="icon" href="{{ $org['logo_url'] }}">
    @endif
    <link rel="stylesheet" href="/fonts/fonts.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        body.kiosk-body {
            background-color: #EDF3F7;
            color: #0F172A;
            font-family: 'Inter', 'Noto Sans Bengali', 'Hind Siliguri', ui-sans-serif, system-ui, sans-serif;
            overflow-x: hidden;
        }
        @media print {
            @page {
                size: {{ $printSettings['layout']['paper']['paper_width_mm'] ?? 80 }}mm auto;
                margin: 0;
            }
            html, body, body.kiosk-body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .kiosk-screen-only {
                display: none !important;
            }
            .kiosk-print-only {
                display: block !important;
                margin: 0 auto;
                padding: 0;
            }
        }
    </style>
</head>
<body class="kiosk-body min-h-dvh antialiased select-none">
    {{ $slot }}
    @livewireScripts
</body>
</html>
