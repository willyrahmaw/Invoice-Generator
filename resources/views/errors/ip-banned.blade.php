<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>IP Diblokir oleh Sistem</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen w-full bg-[#0F172A] text-white antialiased flex items-center justify-center p-6" style="font-family: 'Plus Jakarta Sans', sans-serif;">
    <main class="w-full max-w-xl text-center space-y-6">
        <div class="mx-auto w-20 h-20 rounded-full bg-rose-500/15 border border-rose-500/30 flex items-center justify-center text-rose-400">
            <svg class="w-10 h-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.1 12.27A2 2 0 004.92 19h14.16a2 2 0 001.73-2.87l-7.1-12.27a2 2 0 00-3.42 0z" />
            </svg>
        </div>

        <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-rose-500/15 border border-rose-500/30 text-rose-300 text-xs font-semibold uppercase tracking-widest">
            Keamanan Sistem
        </div>

        <div class="space-y-3">
            <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight text-white">
                IP Anda Diblokir oleh Sistem
            </h1>
            <p class="text-sm sm:text-base text-slate-300 leading-relaxed max-w-lg mx-auto">
                Anda tidak dapat mengakses layanan ini karena sistem mendeteksi adanya tindakan mencurigakan dari alamat IP Anda.
            </p>
        </div>

        @php $webConfig = \App\Models\PengaturanWebsite::ambil(); @endphp
        <div class="pt-4 text-xs text-slate-400 space-y-1">
            <p>Jika Anda merasa ini adalah kekeliruan, silakan hubungi administrator untuk membuka blokir IP Anda.</p>
            @if ($webConfig->email_admin)
                <p class="text-slate-300 font-medium">Kontak Admin: {{ $webConfig->email_admin }}</p>
            @endif
        </div>
    </main>
</body>
</html>
