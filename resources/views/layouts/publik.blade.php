@php
    $webConfig = \App\Models\PengaturanWebsite::ambil();
    $namaApp = $webConfig->nama_aplikasi ?: config('app.name');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? $namaApp }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-[#F8FAFC] text-[#0F172A] antialiased min-h-screen py-8 px-4">
    <div class="max-w-3xl mx-auto">
        {{ $slot }}

        <p class="text-center text-xs text-slate-500 mt-8">
            Dibuat dengan {{ $namaApp }}
        </p>
    </div>
    @livewireScripts
</body>
</html>
