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
<body class="min-h-screen bg-[#EFF3F8] text-[#0F172A] antialiased">
    @php
        $user = auth()->user();
        $isAdmin = $user && $user->isAdmin();

        $masterActive = request()->routeIs('admin.categories', 'admin.services', 'admin.issuers', 'admin.counters', 'admin.users');
        $reportsActive = request()->routeIs('admin.reports.*');
        $settingsActive = request()->routeIs('admin.settings.*');
        $helpActive = request()->routeIs('manual.*');

        $userInitials = '';
        if ($user) {
            $parts = preg_split('/\s+/', trim((string) $user->name)) ?: [];
            $userInitials = strtoupper(substr($parts[0] ?? 'U', 0, 1).substr($parts[1] ?? '', 0, 1));
        }

        $menuGroups = [
            [
                'key' => 'master',
                'label' => 'Master Setup',
                'active' => $masterActive,
                'items' => [
                    ['route' => 'admin.categories', 'match' => 'admin.categories', 'label' => 'Service Categories', 'icon' => 'categories'],
                    ['route' => 'admin.services', 'match' => 'admin.services', 'label' => 'Services', 'icon' => 'services'],
                    ['route' => 'admin.issuers', 'match' => 'admin.issuers', 'label' => 'Token Issuers', 'icon' => 'issuers'],
                    ['route' => 'admin.counters', 'match' => 'admin.counters', 'label' => 'Service Counters', 'icon' => 'counters'],
                    ['route' => 'admin.users', 'match' => 'admin.users', 'label' => 'Users', 'icon' => 'users'],
                ],
            ],
            [
                'key' => 'reports',
                'label' => 'Reports & Recovery',
                'active' => $reportsActive,
                'items' => [
                    ['route' => 'admin.reports.daily', 'match' => 'admin.reports.daily', 'label' => 'Daily Token Summary', 'icon' => 'daily-summary'],
                    ['route' => 'admin.reports.tokens', 'match' => 'admin.reports.tokens', 'label' => 'Token Details & Recovery', 'icon' => 'token-details'],
                    ['route' => 'admin.reports.counters', 'match' => 'admin.reports.counters', 'label' => 'Counter Performance', 'icon' => 'counter-performance'],
                    ['route' => 'admin.reports.reset-service-tokens', 'match' => 'admin.reports.reset-service-tokens', 'label' => 'Reset Service Tokens', 'icon' => 'close'],
                ],
            ],
            [
                'key' => 'settings',
                'label' => 'Settings',
                'active' => $settingsActive,
                'items' => [
                    ['route' => 'admin.settings.organization', 'match' => 'admin.settings.organization', 'label' => 'Organization Settings', 'icon' => 'organization'],
                    ['route' => 'admin.settings.token-print', 'match' => 'admin.settings.token-print', 'label' => 'Token Print Settings', 'icon' => 'token-print'],
                    ['route' => 'admin.settings.voice', 'match' => 'admin.settings.voice', 'label' => 'Voice Announcement', 'icon' => 'voice'],
                    ['route' => 'admin.settings.display', 'match' => 'admin.settings.display', 'label' => 'Display & Advertisement', 'icon' => 'counters'],
                ],
            ],
            [
                'key' => 'help',
                'label' => 'Help & Support',
                'active' => $helpActive,
                'items' => [
                    ['route' => 'manual.index', 'match' => 'manual.*', 'label' => 'User Manual', 'icon' => 'book-open'],
                ],
            ],
        ];
    @endphp

    <div class="min-h-screen flex"
         x-data="{
            collapsed: false,
            mobileOpen: false,
            groups: {
                master: {{ $masterActive ? 'true' : 'false' }},
                reports: {{ $reportsActive ? 'true' : 'false' }},
                settings: {{ $settingsActive ? 'true' : 'false' }},
                help: {{ $helpActive ? 'true' : 'false' }}
            },
            init() {
                try {
                    this.collapsed = localStorage.getItem('tqms_admin_sidebar_collapsed') === '1';
                } catch (e) {}
            },
            toggleSidebar() {
                if (window.innerWidth < 1024) {
                    this.mobileOpen = !this.mobileOpen;
                } else {
                    this.collapsed = !this.collapsed;
                    try {
                        localStorage.setItem('tqms_admin_sidebar_collapsed', this.collapsed ? '1' : '0');
                    } catch (e) {}
                }
            },
            toggleGroup(key) {
                if (this.collapsed && window.innerWidth >= 1024) {
                    this.collapsed = false;
                    try {
                        localStorage.setItem('tqms_admin_sidebar_collapsed', '0');
                    } catch (e) {}
                    this.groups[key] = true;
                    return;
                }
                this.groups[key] = !this.groups[key];
            }
         }">

        @if($isAdmin)
            {{-- Mobile Backdrop --}}
            <div x-show="mobileOpen" x-cloak x-transition.opacity
                 x-on:click="mobileOpen = false"
                 class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-[1px] lg:hidden"
                 aria-hidden="true"></div>

            {{-- Collapsible Sidebar --}}
            <aside aria-label="Admin Navigation"
                   class="fixed inset-y-0 left-0 z-50 flex flex-col bg-[#101929] text-slate-100 border-r border-slate-800/80 transition-all duration-200 lg:sticky lg:top-0 lg:h-screen flex-shrink-0"
                   :class="[
                       mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                       collapsed ? 'w-[260px] lg:w-[72px]' : 'w-[260px]'
                   ]">

                {{-- Sidebar Brand Header --}}
                <div class="h-16 px-3.5 border-b border-slate-800/90 flex items-center justify-between gap-2.5 flex-shrink-0">
                    <a href="{{ route('admin.dashboard') }}"
                       class="flex items-center gap-3 min-w-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#00796B] rounded-lg"
                       :class="collapsed ? 'lg:justify-center lg:w-full' : ''">
                        @include('partials.org-logo', ['sizeClass' => 'w-9 h-9 flex-shrink-0', 'textClass' => 'text-xs'])
                        <div class="min-w-0" x-show="!collapsed" x-cloak>
                            <div class="text-sm font-bold tracking-tight text-white truncate">{{ $org['organization_name'] }}</div>
                            <div class="text-[11px] font-medium text-teal-400">Admin Console</div>
                        </div>
                    </a>

                    <button type="button" x-on:click="mobileOpen = false" aria-label="Close navigation"
                            class="lg:hidden rounded-lg p-1.5 text-slate-400 hover:bg-slate-800 hover:text-white cursor-pointer">
                        <x-ui.nav-icon name="close" class="w-5 h-5" />
                    </button>
                </div>

                {{-- Scrollable Menu --}}
                <nav class="flex-1 overflow-y-auto admin-scrollbar px-2.5 py-4 space-y-2">
                    {{-- Dashboard (Standalone) --}}
                    @php $dashActive = request()->routeIs('admin.dashboard'); @endphp
                    <div class="relative group/nav">
                        <a href="{{ route('admin.dashboard') }}"
                           aria-label="Dashboard"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition {{ $dashActive ? 'bg-[#00796B] text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}"
                           :class="collapsed ? 'lg:justify-center lg:px-0' : ''">
                            <x-ui.nav-icon name="dashboard" class="w-5 h-5 flex-shrink-0" />
                            <span class="truncate" x-show="!collapsed" x-cloak>Dashboard</span>
                        </a>
                        <div x-show="collapsed" x-cloak
                             class="hidden lg:block pointer-events-none opacity-0 group-hover/nav:opacity-100 group-focus-within/nav:opacity-100 transition-opacity absolute left-full top-1/2 -translate-y-1/2 ml-2.5 z-50 whitespace-nowrap rounded-lg bg-slate-900 border border-slate-700 px-2.5 py-1.5 text-xs font-medium text-white shadow-lg">
                            Dashboard
                        </div>
                    </div>

                    {{-- Expandable Groups --}}
                    @foreach($menuGroups as $group)
                        <div class="pt-2">
                            <button type="button"
                                    x-on:click="toggleGroup('{{ $group['key'] }}')"
                                    x-show="!collapsed" x-cloak
                                    class="w-full flex items-center justify-between px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400 hover:text-slate-200 transition cursor-pointer">
                                <span>{{ $group['label'] }}</span>
                                <x-ui.nav-icon name="chevron-down" class="w-3.5 h-3.5 transition-transform duration-150"
                                               ::class="groups['{{ $group['key'] }}'] ? 'rotate-0' : '-rotate-90'" />
                            </button>

                            <div x-show="collapsed" x-cloak class="hidden lg:block my-2 border-t border-slate-800/80"></div>

                            <div x-show="collapsed || groups['{{ $group['key'] }}']" x-cloak class="mt-1 space-y-1">
                                @foreach($group['items'] as $item)
                                    @php $itemActive = request()->routeIs($item['match']); @endphp
                                    <div class="relative group/nav">
                                        <a href="{{ route($item['route']) }}"
                                           aria-label="{{ $item['label'] }}"
                                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm transition {{ $itemActive ? 'bg-[#00796B] text-white font-semibold shadow-xs' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white font-medium' }}"
                                           :class="collapsed ? 'lg:justify-center lg:px-0' : ''">
                                            <x-ui.nav-icon :name="$item['icon']" class="w-5 h-5 flex-shrink-0" />
                                            <span class="truncate" x-show="!collapsed" x-cloak>{{ $item['label'] }}</span>
                                        </a>
                                        <div x-show="collapsed" x-cloak
                                             class="hidden lg:block pointer-events-none opacity-0 group-hover/nav:opacity-100 group-focus-within/nav:opacity-100 transition-opacity absolute left-full top-1/2 -translate-y-1/2 ml-2.5 z-50 whitespace-nowrap rounded-lg bg-slate-900 border border-slate-700 px-2.5 py-1.5 text-xs font-medium text-white shadow-lg">
                                            {{ $item['label'] }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </nav>
            </aside>
        @endif

        {{-- Main Content Shell --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Top Navigation Bar --}}
            <header class="sticky top-0 z-30 h-16 bg-white/95 backdrop-blur-xs border-b border-[#DCE5EC] px-4 sm:px-6 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    @if($isAdmin)
                        <button type="button"
                                x-on:click="toggleSidebar()"
                                aria-label="Toggle sidebar navigation"
                                title="Toggle sidebar"
                                class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-[#DCE5EC] bg-white text-[#0F172A] hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-[#00796B] cursor-pointer flex-shrink-0">
                            <x-ui.nav-icon name="menu" class="w-5 h-5" />
                        </button>
                    @endif

                    @include('partials.org-logo', ['sizeClass' => 'w-9 h-9 flex-shrink-0', 'textClass' => 'text-xs'])

                    <div class="min-w-0">
                        <div class="text-sm font-bold text-[#0F172A] truncate">{{ $org['organization_name'] }}</div>
                        @if(! empty($org['subtitle']))
                            <div class="text-xs text-[#64748B] truncate">{{ $org['subtitle'] }}</div>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-2.5 sm:gap-3 flex-shrink-0">
                    {{-- Compact Business Date --}}
                    <div class="hidden md:flex items-center gap-2 rounded-xl border border-[#DCE5EC] bg-[#EFF3F8] px-3 py-1.5 text-xs">
                        <x-ui.nav-icon name="calendar" class="w-3.5 h-3.5 text-[#00796B]" />
                        <span class="text-[#64748B] font-medium">Business Date:</span>
                        <span class="font-bold text-[#0F172A] tabular-nums">{{ \App\Support\TqmsTime::todayDate() }}</span>
                    </div>

                    @if($user)
                        @if(! $isAdmin)
                            <a href="{{ request()->routeIs('manual.*') ? route('counter.queue') : route('manual.index') }}"
                               class="inline-flex items-center gap-1.5 rounded-xl border border-[#DCE5EC] bg-white px-3 py-1.5 text-xs font-semibold text-[#0F172A] hover:border-[#00796B] hover:text-[#00796B] transition">
                                <x-ui.nav-icon :name="request()->routeIs('manual.*') ? 'counters' : 'book-open'" class="w-4 h-4 text-[#00796B]" />
                                <span>{{ request()->routeIs('manual.*') ? 'Counter Queue' : 'User Manual' }}</span>
                            </a>
                        @endif

                        {{-- Account Dropdown --}}
                        <div class="relative" x-data="{ open: false }" x-on:keydown.escape.window="open = false">
                            <button type="button"
                                    x-on:click="open = !open"
                                    :aria-expanded="open"
                                    aria-haspopup="menu"
                                    class="flex items-center gap-2.5 rounded-xl border border-[#DCE5EC] bg-white px-2.5 py-1.5 hover:bg-slate-50 transition focus-visible:outline-2 focus-visible:outline-[#00796B] cursor-pointer">
                                <span class="w-7 h-7 rounded-lg bg-[#00796B] text-white text-xs font-bold flex items-center justify-center flex-shrink-0">
                                    {{ $userInitials }}
                                </span>
                                <span class="hidden sm:block text-left leading-tight">
                                    <span class="block text-xs font-semibold text-[#0F172A] max-w-[140px] truncate">{{ $user->name }}</span>
                                    <span class="block text-[11px] text-[#64748B]">{{ $user->roleLabel() }}</span>
                                </span>
                                <x-ui.nav-icon name="chevron-down" class="w-4 h-4 text-[#64748B]" />
                            </button>

                            <div x-show="open" x-cloak x-transition
                                 x-on:click.outside="open = false"
                                 role="menu"
                                 class="absolute right-0 mt-2 w-56 rounded-2xl border border-[#DCE5EC] bg-white shadow-xl py-1.5 z-50">
                                <div class="px-4 py-2.5 border-b border-[#DCE5EC]">
                                    <div class="text-xs font-bold text-[#0F172A] truncate">{{ $user->name }}</div>
                                    <div class="text-[11px] text-[#64748B]">{{ $user->roleLabel() }} &middot; {{ $user->username }}</div>
                                    <div class="mt-1 md:hidden text-[11px] text-[#00796B] font-medium">
                                        Date: {{ \App\Support\TqmsTime::todayDate() }}
                                    </div>
                                </div>

                                <a href="{{ route('profile.password') }}" role="menuitem"
                                   class="flex items-center gap-2.5 px-4 py-2 text-sm text-[#0F172A] hover:bg-slate-50 transition">
                                    <x-ui.nav-icon name="key" class="w-4 h-4 text-[#64748B]" />
                                    <span>Change Password</span>
                                </a>

                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" role="menuitem"
                                            class="w-full flex items-center gap-2.5 px-4 py-2 text-sm text-[#DC2626] hover:bg-rose-50 transition cursor-pointer text-left">
                                        <x-ui.nav-icon name="logout" class="w-4 h-4" />
                                        <span>Sign Out</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif
                </div>
            </header>

            {{-- Main Content --}}
            <main class="flex-1 p-4 sm:p-6">
                @if (session('status'))
                    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                        {{ session('status') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">
                        {{ session('error') }}
                    </div>
                @endif

                {{ $slot ?? '' }}
                @yield('content')
            </main>

            @if(! empty($org['address']) || ! empty($org['phone']) || ! empty($org['website']))
                <footer class="border-t border-[#DCE5EC] bg-white/70 px-4 sm:px-6 py-3 text-xs text-[#64748B] flex flex-wrap items-center justify-between gap-2">
                    <span class="font-medium text-[#0F172A]">{{ $org['organization_name'] }}</span>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                        @if(! empty($org['address']))
                            <span>{{ $org['address'] }}</span>
                        @endif
                        @if(! empty($org['phone']))
                            <span>Tel: {{ $org['phone'] }}</span>
                        @endif
                        @if(! empty($org['website']))
                            <span>{{ $org['website'] }}</span>
                        @endif
                    </div>
                </footer>
            @endif
        </div>
    </div>

    <x-ui.toast />
    @livewireScripts
</body>
</html>
