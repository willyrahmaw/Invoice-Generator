<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') - @yield('title') | {{ config('app.name') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css'])
</head>
<body class="bg-white text-[#0F172A] antialiased min-h-screen flex flex-col justify-between p-4 sm:p-6">
    <div class="w-full max-w-5xl mx-auto">
        <a href="{{ auth()->check() ? route('dashboard') : url('/') }}" class="inline-flex items-center gap-2 text-sm font-bold text-[#0F172A]">
            <span class="w-8 h-8 rounded-[8px] bg-[#EFF6FF] flex items-center justify-center text-[#1D4ED8]">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </span>
            <span>{{ config('app.name') }}</span>
        </a>
    </div>

    <main class="w-full max-w-xl mx-auto text-center space-y-4 my-auto py-4">
        <div class="flex justify-center">
            <img
                src="@yield('image')"
                alt="Ilustrasi Error @yield('code')"
                class="w-36 sm:w-44 max-h-44 h-auto object-contain select-none"
            >
        </div>

        <div class="space-y-2">
            <span class="inline-flex items-center px-3 py-0.5 rounded-full text-xs font-bold tracking-wider uppercase bg-[#EFF6FF] text-[#1D4ED8] tabular-nums">
                Kode Error @yield('code')
            </span>

            <h1 class="text-2xl sm:text-3xl font-bold text-[#0F172A] tracking-tight">
                @yield('title')
            </h1>

            <p class="text-sm text-slate-600 max-w-md mx-auto leading-relaxed">
                @yield('message')
            </p>
        </div>

        <div class="flex flex-wrap items-center justify-center gap-3 pt-1">
            @hasSection('primary_action')
                @yield('primary_action')
            @else
                <a
                    href="{{ auth()->check() ? route('dashboard') : url('/') }}"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-[10px] bg-[#1D4ED8] text-white text-sm font-semibold hover:bg-[#1E40AF] transition-colors"
                >
                    Kembali ke Beranda
                </a>
            @endif

            <button
                type="button"
                onclick="window.history.length > 1 ? window.history.back() : window.location.assign('{{ url('/') }}')"
                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-[10px] bg-slate-100 text-[#0F172A] text-sm font-semibold hover:bg-slate-200 transition-colors cursor-pointer"
            >
                Halaman Sebelumnya
            </button>
        </div>
    </main>

    <footer class="text-center text-xs text-slate-400">
        {{ config('app.name') }} &copy; {{ now()->year }}
    </footer>
</body>
</html>
