<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Token {{ $token->token_no }} - Receipt</title>
    <link rel="stylesheet" href="/fonts/fonts.css">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 16px;
            font-family: 'Noto Sans Bengali', ui-sans-serif, system-ui, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
        }
        .actions {
            max-width: 80mm;
            margin: 0 auto 12px auto;
            display: flex;
            gap: 8px;
            justify-content: space-between;
        }
        .btn {
            padding: 8px 14px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-primary {
            background: #0f766e;
            border-color: #0f766e;
            color: #ffffff;
        }
        .receipt {
            width: fit-content;
            max-width: 100%;
            margin: 0 auto;
            background: #ffffff;
            border: 1px dashed #cbd5e1;
        }
        @media print {
            @page {
                size: {{ $printSettings['layout']['paper']['paper_width_mm'] ?? 80 }}mm auto;
                margin: 0;
            }
            body {
                background: #ffffff;
                padding: 0;
                margin: 0;
            }
            .actions {
                display: none !important;
            }
            .receipt {
                border: none;
                margin: 0 auto;
            }
        }
    </style>
</head>
<body>
    <div class="actions">
        <a href="{{ route('issuer.tokens') }}" class="btn">Back to Desk</a>
        <button type="button" onclick="window.print()" class="btn btn-primary">Print Receipt</button>
    </div>

    <div class="receipt">
        @include('partials.token-receipt', [
            'org' => $org,
            'ps' => $printSettings,
            'tokenData' => [
                'token_no' => $token->token_no,
                'service_name' => $token->service?->name,
                'service_date_formatted' => \Carbon\CarbonImmutable::createFromFormat('Y-m-d', $token->token_date, \App\Support\TqmsTime::businessTimezone())->format('d M Y'),
                'issued_date_local' => \App\Support\TqmsTime::formatLocal($token->issued_at, 'd M Y'),
                'issued_time_local' => \App\Support\TqmsTime::formatLocal($token->issued_at, 'h:i:s A'),
                'issuer_name' => $token->issuer?->name,
                'issuer_location' => $token->issuer?->location,
                'is_sample' => false,
            ],
        ])
    </div>

    @if($autoPrint)
        <script>
            window.addEventListener('load', function () {
                setTimeout(function () {
                    window.print();
                }, 150);
            });
        </script>
    @endif
</body>
</html>
