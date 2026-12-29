<div>
    <h2 class="text-lg font-bold text-[#0F172A] mb-1">Profil Usaha Anda</h2>
    <p class="text-sm text-slate-600 mb-6">
        Isi nama usaha untuk mulai membuat invoice. Logo, rekening, dan tanda tangan dapat dilengkapi sekarang atau nanti.
    </p>

    <form wire:submit="simpan" class="space-y-4">
        <x-form.input
            label="Nama Usaha"
            name="nama_usaha"
            wire:model="nama_usaha"
            placeholder="Contoh: Studio Kreatif Nusantara"
            required
        />

        <div class="space-y-1.5">
            <label class="block text-sm font-medium text-[#0F172A]">Logo Usaha (Opsional)</label>
            <input
                type="file"
                wire:model="logoUpload"
                accept="image/png,image/jpeg"
                class="block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-[8px] file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-[#0F172A] hover:file:bg-slate-200"
            >
            <p class="text-xs text-slate-500">Format PNG atau JPG, maksimal 2 MB.</p>
            @error('logoUpload')
                <p class="text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="pt-2 border-t border-slate-200/80 space-y-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Rekening Pembayaran (Opsional)</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <x-form.input
                    label="Nama Bank"
                    name="nama_bank"
                    wire:model="nama_bank"
                    placeholder="Contoh: BCA"
                />
                <x-form.input
                    label="Nomor Rekening"
                    name="no_rekening"
                    wire:model="no_rekening"
                    placeholder="Contoh: 5240987654"
                />
            </div>
            <x-form.input
                label="Atas Nama Rekening"
                name="atas_nama_rekening"
                wire:model="atas_nama_rekening"
                placeholder="Contoh: Budi Santoso"
            />
        </div>

        <div class="pt-2 border-t border-slate-200/80 space-y-2">
            <label class="block text-sm font-medium text-[#0F172A]">Tanda Tangan Default (Opsional)</label>
            <div class="flex flex-wrap gap-2">
                <button type="button" wire:click="$set('modeTtd', 'tanpa')" class="px-3 py-1.5 rounded-[8px] text-xs font-medium border cursor-pointer {{ $modeTtd === 'tanpa' ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white text-slate-700 border-slate-300' }}">
                    Nanti Saja
                </button>
                <button type="button" wire:click="$set('modeTtd', 'gambar')" class="px-3 py-1.5 rounded-[8px] text-xs font-medium border cursor-pointer {{ $modeTtd === 'gambar' ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white text-slate-700 border-slate-300' }}">
                    Gambar di Canvas
                </button>
                <button type="button" wire:click="$set('modeTtd', 'upload')" class="px-3 py-1.5 rounded-[8px] text-xs font-medium border cursor-pointer {{ $modeTtd === 'upload' ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white text-slate-700 border-slate-300' }}">
                    Upload Gambar
                </button>
            </div>

            @if ($modeTtd === 'gambar')
                <div x-data="canvasTtd('ttdDataUrl')" wire:ignore class="space-y-2">
                    <canvas
                        x-ref="canvas"
                        width="380"
                        height="120"
                        @mousedown="mulai($event)"
                        @mousemove="gerak($event)"
                        @mouseup="selesai()"
                        @mouseleave="selesai()"
                        @touchstart.prevent="mulai($event)"
                        @touchmove.prevent="gerak($event)"
                        @touchend.prevent="selesai()"
                        class="w-full h-32 bg-white border border-slate-300 rounded-[10px] cursor-crosshair touch-none"
                    ></canvas>
                    <button type="button" @click="hapus()" class="text-xs font-medium text-rose-600 hover:underline cursor-pointer">
                        Bersihkan
                    </button>
                </div>
            @elseif ($modeTtd === 'upload')
                <input
                    type="file"
                    wire:model="ttdUpload"
                    accept="image/png,image/jpeg"
                    class="block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-[8px] file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-[#0F172A]"
                >
                @error('ttdUpload')
                    <p class="text-xs text-rose-600">{{ $message }}</p>
                @enderror
            @endif
        </div>

        <x-ui.button type="submit" class="w-full mt-2" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="simpan">Simpan &amp; Mulai Gunakan</span>
            <span wire:loading wire:target="simpan">Menyimpan...</span>
        </x-ui.button>
    </form>
</div>
