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
    <link rel="stylesheet" href="/fonts/fonts.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    @php
        $user = auth()->user();
        $isAdmin = $user && $user->isAdmin();
    @endphp

    <div class="min-h-screen flex flex-col lg:flex-row">
        @if($isAdmin)
            <aside class="w-full lg:w-64 bg-slate-900 text-slate-100 flex-shrink-0 flex flex-col">
                <div class="px-5 py-4 border-b border-slate-800 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-sm font-bold tracking-wide text-teal-400 truncate">{{ $org['organization_name'] }}</div>
                        <div class="text-xs text-slate-400">Administration</div>
                    </div>
                </div>

                <nav class="flex-1 px-3 py-4 space-y-1 text-sm overflow-y-auto">
                    <a href="{{ route('admin.dashboard') }}"
                       class="block px-3 py-2.5 rounded-lg font-medium {{ request()->routeIs('admin.dashboard') ? 'bg-teal-700 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        Dashboard
                    </a>

                    <div class="pt-3 pb-1 px-3 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Master Setup
                    </div>
                    <a href="{{ route('admin.categories') }}"
                       class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.categories') ? 'bg-teal-700 text-white font-medium' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        Service Categories
                    </a>
                    <a href="{{ route('admin.services') }}"
                       class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.services') ? 'bg-teal-700 text-white font-medium' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        Services
                    </a>
                    <a href="{{ route('admin.issuers') }}"
                       class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.issuers') ? 'bg-teal-700 text-white font-medium' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        Token Issuers
                    </a>
                    <a href="{{ route('admin.counters') }}"
                       class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.counters') ? 'bg-teal-700 text-white font-medium' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        Service Counters
                    </a>
                    <a href="{{ route('admin.users') }}"
                       class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.users') ? 'bg-teal-700 text-white font-medium' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        Users
                    </a>

                    <div class="pt-3 pb-1 px-3 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Reports &amp; Recovery
                    </div>
                    <a href="{{ route('admin.reports.daily') }}"
                       class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.reports.daily') ? 'bg-teal-700 text-white font-medium' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        Daily Token Summary
                    </a>
                    <a href="{{ route('admin.reports.tokens') }}"
                       class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.reports.tokens') ? 'bg-teal-700 text-white font-medium' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        Token Details &amp; Recovery
                    </a>
                    <a href="{{ route('admin.reports.counters') }}"
                       class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.reports.counters') ? 'bg-teal-700 text-white font-medium' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        Counter Performance
                    </a>

                    <div class="pt-3 pb-1 px-3 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Settings
                    </div>
                    <a href="{{ route('admin.settings.organization') }}"
                       class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.settings.organization') ? 'bg-teal-700 text-white font-medium' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        Organization Settings
                    </a>
                    <a href="{{ route('admin.settings.token-print') }}"
                       class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.settings.token-print') ? 'bg-teal-700 text-white font-medium' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        Token Print Settings
                    </a>
                    <a href="{{ route('admin.settings.voice') }}"
                       class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.settings.voice') ? 'bg-teal-700 text-white font-medium' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        Voice Announcement
                    </a>
                </nav>
            </aside>
        @endif

        <div class="flex-1 flex flex-col min-w-0">
            <header class="bg-white border-b border-slate-200 px-4 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    @include('partials.org-logo', ['sizeClass' => 'w-9 h-9', 'textClass' => 'text-sm'])
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-slate-900 truncate">{{ $org['organization_name'] }}</div>
                        <div class="text-xs text-slate-500">
                            @if(! empty($org['subtitle']))
                                <span class="text-teal-700 font-medium">{{ $org['subtitle'] }}</span> &middot;
                            @endif
                            Business Date: <span class="font-medium text-slate-700">{{ \App\Support\TqmsTime::todayDate() }}</span> (Asia/Dhaka)
                        </div>
                    </div>
                </div>

                @if($user)
                    <div class="flex items-center gap-3 text-sm">
                        <div class="text-right">
                            <div class="font-medium text-slate-900">{{ $user->name }}</div>
                            <div class="text-xs text-slate-500">{{ $user->role->label() }}</div>
                        </div>

                        <a href="{{ route('profile.password') }}"
                           class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium text-xs sm:text-sm">
                            Password
                        </a>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-lg bg-slate-800 text-white hover:bg-slate-700 font-medium text-xs sm:text-sm cursor-pointer">
                                Sign Out
                            </button>
                        </form>
                    </div>
                @endif
            </header>

            <main class="flex-1 p-4 sm:p-6">
                @if (session('status'))
                    <div class="mb-4 rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                        {{ session('status') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-4 rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-900">
                        {{ session('error') }}
                    </div>
                @endif

                {{ $slot ?? '' }}
                @yield('content')
            </main>
        </div>
    </div>

    @livewireScripts
</body>
</html>
