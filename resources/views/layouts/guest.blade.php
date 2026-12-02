<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? ($org['organization_name'] ?? 'TQMS') }}</title>
    @if(! empty($org['logo_url']))
        <link rel="icon" href="{{ $org['logo_url'] }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    <div class="min-h-screen flex flex-col justify-center items-center px-4 py-8">
        <div class="w-full max-w-md">
            <div class="text-center mb-6">
                <div class="flex justify-center mb-3">
                    @include('partials.org-logo', ['sizeClass' => 'w-14 h-14', 'textClass' => 'text-xl'])
                </div>
                <h1 class="text-xl font-bold text-slate-900">{{ $org['organization_name'] }}</h1>
                @if(! empty($org['subtitle']))
                    <p class="text-xs font-medium text-teal-700 mt-0.5">{{ $org['subtitle'] }}</p>
                @endif
                <p class="text-sm text-slate-600 mt-1">Token &amp; Queue Management System</p>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 sm:p-8">
                @yield('content')
            </div>
        </div>
    </div>
</body>
</html>
