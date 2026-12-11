<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - {{ $officeSetting->office_name ?? config('app.name', 'BioTime Pro Cloud') }}</title>
    @php
        $faviconUrl = $officeSetting->thumbnailUrl() ?? $officeSetting->logoUrl();
        $faviconVersion = $officeSetting->updated_at?->timestamp ?? time();
    @endphp
    @if ($faviconUrl)
        <link rel="icon" href="{{ $faviconUrl }}?v={{ $faviconVersion }}">
        <link rel="shortcut icon" href="{{ $faviconUrl }}?v={{ $faviconVersion }}">
        <link rel="apple-touch-icon" href="{{ $faviconUrl }}?v={{ $faviconVersion }}">
    @endif
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased" x-data="{ sidebarOpen: false }">
    <div class="min-h-screen flex">
        {{-- Mobile Sidebar Backdrop --}}
        <div
            x-cloak
            x-show="sidebarOpen"
            x-transition.opacity
            @click="sidebarOpen = false"
            class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"
        ></div>

        {{-- Left Sidebar Navigation --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-40 w-64 bg-slate-900 text-slate-100 flex flex-col transition-transform duration-200 ease-in-out lg:translate-x-0 lg:static lg:inset-auto"
        >
            <div class="h-16 px-5 flex items-center justify-between border-b border-slate-800 shrink-0">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                    @if ($officeSetting->thumbnailUrl())
                        <img src="{{ $officeSetting->thumbnailUrl() }}" alt="Office Logo" class="w-9 h-9 rounded-xl object-cover border border-slate-700">
                    @else
                        <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-indigo-600 text-white font-bold text-sm shadow-sm">
                            BT
                        </span>
                    @endif
                    <div class="leading-tight">
                        <span class="block text-sm font-bold tracking-tight text-white">{{ $officeSetting->office_name ?? 'BioTime Pro Cloud' }}</span>
                        <span class="block text-[11px] text-slate-400">Enterprise HRM &amp; ADMS</span>
                    </div>
                </a>
                <button type="button" @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto text-sm">
                @php
                    $navItems = [
                        [
                            'label' => 'Dashboard',
                            'route' => 'dashboard',
                            'active' => request()->routeIs('dashboard*'),
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-4 0a1 1 0 01-1-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 01-1 1h-2z"/>',
                        ],
                        [
                            'label' => 'Devices & ADMS Logs',
                            'route' => 'devices.index',
                            'active' => request()->routeIs('devices.*'),
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/>',
                        ],
                        [
                            'label' => 'Employees',
                            'route' => 'employees.index',
                            'active' => request()->routeIs('employees.*'),
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>',
                        ],
                        [
                            'label' => 'Daily Attendance',
                            'route' => 'attendance.daily',
                            'active' => request()->routeIs('attendance.*'),
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>',
                        ],
                        [
                            'label' => 'Reports',
                            'route' => 'reports.index',
                            'active' => request()->routeIs('reports.*'),
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>',
                        ],
                        [
                            'label' => 'Leave Management',
                            'route' => 'leaves.index',
                            'active' => request()->routeIs('leaves.*'),
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>',
                        ],
                        [
                            'label' => 'Master Setup',
                            'route' => 'setup.index',
                            'active' => request()->routeIs('setup.*'),
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>',
                        ],
                    ];
                @endphp

                @foreach ($navItems as $item)
                    <a
                        href="{{ route($item['route']) }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ $item['active'] ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                    >
                        <svg class="w-5 h-5 shrink-0 {{ $item['active'] ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            {!! $item['icon'] !!}
                        </svg>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="p-4 border-t border-slate-800 text-xs text-slate-400">
                <div class="font-medium text-slate-200">{{ config('app.timezone') }}</div>
                <div class="mt-0.5">ADMS Push v2.4.1</div>
            </div>
        </aside>

        {{-- Right Content Column --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Top Header Bar --}}
            <header class="sticky top-0 z-20 bg-white border-b border-slate-200 shrink-0">
                <div class="px-4 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <button
                            type="button"
                            @click="sidebarOpen = true"
                            class="lg:hidden inline-flex items-center justify-center rounded-lg p-2 text-slate-600 hover:bg-slate-100"
                            aria-label="Open menu"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        </button>

                        <div class="min-w-0">
                            <h1 class="text-sm font-bold text-slate-900 truncate">{{ $officeSetting->office_name }}</h1>
                            <div class="text-xs text-slate-500 truncate">{{ $officeSetting->address }}</div>
                        </div>
                    </div>

                    {{-- Global Employee Search --}}
                    <form method="GET" action="{{ route('employees.index') }}" class="flex items-center flex-1 w-full sm:w-72 md:w-80 max-w-xs">
                        <div class="relative w-full">
                            <input
                                type="search"
                                name="search"
                                value="{{ request()->routeIs('employees.*') ? request()->query('search', '') : '' }}"
                                placeholder="Search"
                                class="w-48 sm:w-72 md:w-80 rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                            >
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                    </form>

                    {{-- Server Time & Admin Menu --}}
                    <div class="flex items-center gap-3 shrink-0">
                        <span class="hidden xl:inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                            {{ \App\Support\BikramSambat::toNepaliDigits(\App\Support\BikramSambat::formatBsDateTime(now()->setTimezone('Asia/Kathmandu'), true, 'H:i') ?? '') }} BS
                        </span>

                        <div class="relative" x-data="{ menuOpen: false }">
                            <button
                                type="button"
                                @click="menuOpen = !menuOpen"
                                @click.outside="menuOpen = false"
                                class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 px-3 py-1.5 text-sm font-medium text-slate-700 transition"
                            >
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-indigo-100 text-indigo-700 text-xs font-bold">
                                    {{ strtoupper(substr(auth()->user()?->name ?? 'A', 0, 1)) }}
                                </span>
                                <span class="hidden sm:inline">{{ auth()->user()?->name }}</span>
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>

                            <div
                                x-cloak
                                x-show="menuOpen"
                                x-transition
                                class="absolute right-0 mt-2 w-56 rounded-xl bg-white shadow-lg ring-1 ring-slate-200 py-2 z-50"
                            >
                                <div class="px-4 py-2 border-b border-slate-100">
                                    <div class="text-sm font-semibold text-slate-900">{{ auth()->user()?->name }}</div>
                                    <div class="text-xs text-slate-500 truncate">{{ auth()->user()?->email }}</div>
                                </div>
                                <a href="{{ route('setup.index') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                    Office &amp; Master Setup
                                </a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-4 py-2 text-sm font-medium text-rose-600 hover:bg-rose-50">
                                        Sign out
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Main Content Area --}}
            <main class="flex-1 p-4 sm:p-6 space-y-6">
                @if (session('status'))
                    <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>

            {{-- Sticky Bottom Footer --}}
            <footer class="mt-auto w-full bg-white border-t border-slate-200 px-4 sm:px-6 py-3 text-xs sm:text-sm text-slate-600 shrink-0">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="font-medium text-slate-600">
                        Developed by: <span class="font-semibold text-slate-800">Appan Technology pvt. ltd</span>
                    </div>
                    <div class="text-slate-500">
                        BioTime Pro Cloud v2.0 &middot; &copy; {{ date('Y') }} {{ $officeSetting->office_name }}
                    </div>
                </div>
            </footer>
        </div>
    </div>
</body>
</html>
