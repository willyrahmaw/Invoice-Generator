@props([
    'title' => 'Belum ada data',
    'description' => 'Data yang Anda cari belum tersedia.',
])

<div {{ $attributes->merge(['class' => 'text-center py-10 px-4']) }}>
    <div class="w-12 h-12 mx-auto rounded-[12px] bg-slate-100 text-slate-500 flex items-center justify-center mb-3">
        @if (isset($icon) && trim($icon) !== '')
            {{ $icon }}
        @else
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
            </svg>
        @endif
    </div>
    <h3 class="text-sm font-semibold text-[#0F172A]">{{ $title }}</h3>
    <p class="text-sm text-slate-600 mt-1 max-w-sm mx-auto">{{ $description }}</p>
    @isset($action)
        <div class="mt-4">
            {{ $action }}
        </div>
    @endisset
</div>
