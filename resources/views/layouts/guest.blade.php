<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $officeSetting->office_name ?? config('app.name', 'BioTime Pro Cloud') }} - Login</title>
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
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased flex flex-col justify-center items-center px-4">
    <div class="w-full max-w-md">
        <div class="text-center mb-6">
            @if ($officeSetting->logoUrl())
                <img src="{{ $officeSetting->logoUrl() }}" alt="Office Logo" class="w-12 h-12 mx-auto mb-3 rounded-xl object-cover border border-slate-200">
            @else
                <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-indigo-600 text-white font-bold text-xl shadow-sm mb-3">
                    BT
                </div>
            @endif
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $officeSetting->office_name ?? config('app.name', 'BioTime Pro Cloud') }}</h1>
            <p class="text-sm text-slate-500 mt-1">{{ $officeSetting->address ?? 'Biometric Attendance & Device Management' }}</p>
        </div>

        <div class="bg-white shadow-sm ring-1 ring-slate-200 rounded-2xl p-8">
            @yield('content')
        </div>

        <p class="text-center text-xs text-slate-400 mt-6">
            Developed by: Appan Technology pvt. ltd &middot; &copy; {{ date('Y') }}
        </p>
    </div>
</body>
</html>
