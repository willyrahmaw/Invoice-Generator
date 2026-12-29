@props([
    'wireModel' => 'template_invoice',
    'selected' => 'klasik-navy',
])

@php
    $templates = \App\Enums\TemplateInvoice::petaKonfigurasi();
    $kategoriList = ['Semua', 'Klasik', 'Elegan', 'Modern', 'Minimalis', 'Kreatif', 'Korporat'];
@endphp

<div x-data="{ kategori: 'Semua' }" class="space-y-3">
    <div class="flex flex-wrap gap-1.5">
        @foreach ($kategoriList as $kat)
            <button
                type="button"
                @click="kategori = @js($kat)"
                :class="kategori === @js($kat) ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-50'"
                class="px-2.5 py-1 rounded-full text-xs font-medium border transition-colors cursor-pointer"
            >
                {{ $kat }}
            </button>
        @endforeach
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-2.5 max-h-72 overflow-y-auto p-1">
        @foreach ($templates as $kode => $tpl)
            <button
                type="button"
                wire:click="$set('{{ $wireModel }}', '{{ $kode }}')"
                x-show="kategori === 'Semua' || kategori === @js($tpl['kategori'])"
                class="group text-left rounded-[10px] border p-2.5 transition-all cursor-pointer {{ $selected === $kode ? 'border-[#0F172A] ring-2 ring-[#0F172A]/20 bg-slate-50' : 'border-slate-200 bg-white hover:border-slate-400' }}"
            >
                <!-- Mini wireframe layout preview -->
                <div class="h-9 rounded-[6px] mb-2 p-1.5 border border-slate-200/80 bg-white flex flex-col justify-between">
                    @if ($tpl['tata_letak'] === 'eksekutif')
                        <div class="h-3 rounded-[3px] flex items-center justify-center" style="background-color: {{ $tpl['header_bg'] }};">
                            <span class="w-8 h-1 rounded-full" style="background-color: {{ $tpl['aksen'] }};"></span>
                        </div>
                        <div class="grid grid-cols-2 gap-1">
                            <span class="h-1.5 rounded bg-slate-200"></span>
                            <span class="h-1.5 rounded" style="background-color: {{ $tpl['utama'] }};"></span>
                        </div>
                    @elseif ($tpl['tata_letak'] === 'modern-split')
                        <div class="h-3.5 rounded-[3px] flex items-center justify-between px-1.5" style="background-color: {{ $tpl['utama'] }};">
                            <span class="w-5 h-1.5 rounded-full" style="background-color: {{ $tpl['aksen'] }};"></span>
                            <span class="w-4 h-1 rounded-full bg-white/80"></span>
                        </div>
                        <div class="flex gap-1">
                            <span class="w-1/3 h-1.5 rounded bg-slate-200"></span>
                            <span class="w-2/3 h-1.5 rounded bg-slate-300"></span>
                        </div>
                    @elseif ($tpl['tata_letak'] === 'kreatif-kartu')
                        <div class="grid grid-cols-2 gap-1">
                            <span class="h-2.5 rounded-[2px] border" style="border-color: {{ $tpl['aksen'] }}; background-color: {{ $tpl['header_bg'] }};"></span>
                            <span class="h-2.5 rounded-[2px]" style="background-color: {{ $tpl['utama'] }};"></span>
                        </div>
                        <span class="h-1.5 w-full rounded bg-slate-200"></span>
                    @elseif ($tpl['tata_letak'] === 'korporat-grid')
                        <div class="h-2.5 border-b-2 flex justify-between items-center px-1" style="border-color: {{ $tpl['utama'] }};">
                            <span class="w-5 h-1 bg-slate-700"></span>
                            <span class="w-3 h-1" style="background-color: {{ $tpl['aksen'] }};"></span>
                        </div>
                        <div class="grid grid-cols-3 gap-0.5">
                            <span class="h-1.5 border border-slate-300"></span>
                            <span class="h-1.5 border border-slate-300"></span>
                            <span class="h-1.5 border border-slate-300" style="background-color: {{ $tpl['utama'] }};"></span>
                        </div>
                    @elseif ($tpl['tata_letak'] === 'minimalis')
                        <div class="flex justify-between items-center">
                            <span class="w-6 h-1.5 rounded-full" style="background-color: {{ $tpl['utama'] }};"></span>
                            <span class="w-4 h-1 rounded-full bg-slate-300"></span>
                        </div>
                        <span class="h-[1px] w-full bg-slate-200"></span>
                        <span class="h-1 w-2/3 ml-auto rounded bg-slate-300"></span>
                    @else
                        <div class="h-3 rounded-[3px] flex items-center justify-between px-1.5" style="background-color: {{ $tpl['header_bg'] }}; border-top: 2px solid {{ $tpl['utama'] }};">
                            <span class="w-5 h-1 rounded-full" style="background-color: {{ $tpl['aksen'] }};"></span>
                            <span class="w-4 h-1 rounded-full opacity-70" style="background-color: {{ $tpl['header_text'] }};"></span>
                        </div>
                        <span class="h-1.5 w-full rounded bg-slate-200"></span>
                    @endif
                </div>
                <p class="text-xs font-semibold text-[#0F172A] truncate">{{ $tpl['nama'] }}</p>
                <p class="text-[10px] text-slate-500 truncate">{{ $tpl['kategori'] }}</p>
            </button>
        @endforeach
    </div>
</div>
