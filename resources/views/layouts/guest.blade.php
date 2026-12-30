@php
    $webConfig = \App\Models\PengaturanWebsite::ambil();
    $namaApp = $webConfig->nama_aplikasi ?: config('app.name');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title . ' - ' . $namaApp : $namaApp }}</title>
    @if ($webConfig->logo_path)
        <link rel="icon" href="{{ asset('storage/' . $webConfig->logo_path) }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-[#F8FAFC] text-[#0F172A] antialiased min-h-screen flex flex-col justify-center items-center p-4">
    <div class="w-full max-w-md">
        <div class="text-center mb-6">
            <div class="w-12 h-12 mx-auto rounded-[12px] bg-[#EFF6FF] border border-blue-200 flex items-center justify-center mb-3 overflow-hidden">
                @if ($webConfig->logo_path)
                    <img src="{{ asset('storage/' . $webConfig->logo_path) }}" alt="Logo {{ $namaApp }}" class="w-full h-full object-contain p-1 bg-white">
                @else
                    <svg class="w-6 h-6 text-[#1D4ED8]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                @endif
            </div>
            <h1 class="text-xl font-bold text-[#0F172A] tracking-tight">{{ $namaApp }}</h1>
            <p class="text-sm text-slate-600 mt-1">{{ $webConfig->tagline ?: 'Buat dan kirim invoice usaha Anda dalam hitungan menit' }}</p>
        </div>

        <div class="bg-white rounded-[12px] border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.04)] p-6 sm:p-7">
            {{ $slot }}
        </div>

        <p class="text-center text-xs text-slate-500 mt-6">
            &copy; {{ now()->year }} {{ $namaApp }}
        </p>
    </div>

    <x-ui.toast />
    @livewireScripts
</body>
</html>
