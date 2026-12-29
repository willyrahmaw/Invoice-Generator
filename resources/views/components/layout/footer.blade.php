@php
    $webConfig = \App\Models\PengaturanWebsite::ambil();
@endphp
<footer class="bg-white border-t border-slate-200/80 px-4 sm:px-6 py-3.5 text-xs text-slate-500 flex flex-col sm:flex-row items-center justify-between gap-2">
    <span><strong class="font-semibold text-[#0F172A]">{{ $webConfig->nama_aplikasi ?: config('app.name') }}</strong> &copy; {{ now()->year }}</span>
    <span>{{ $webConfig->footer_teks ?: ($webConfig->tagline ?: 'Pembuatan invoice sederhana untuk usaha kecil Indonesia') }}</span>
</footer>
