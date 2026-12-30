@php
    $klienMap = $daftarKlien->mapWithKeys(fn ($k) => [
        $k->id => [
            'nama' => $k->nama,
            'perusahaan' => $k->perusahaan,
            'email' => $k->email,
            'telepon' => $k->telepon,
            'alamat' => $k->alamat,
            'logo_url' => $k->logo_path ? asset('storage/' . $k->logo_path) : null,
        ],
    ])->all();
    $rekeningMap = $daftarRekening->mapWithKeys(fn ($r) => [
        $r->id => [
            'nama_bank' => $r->nama_bank,
            'no_rekening' => $r->no_rekening,
            'atas_nama_rekening' => $r->atas_nama_rekening,
        ],
    ])->all();
    $templateMap = \App\Enums\TemplateInvoice::petaKonfigurasi();
@endphp

<div
    x-data="{
        items: @entangle('items'),
        klienId: @entangle('klien_id'),
        rekeningId: @entangle('rekening_usaha_id'),
        tanggalTerbit: @entangle('tanggal_terbit'),
        tanggalJatuhTempo: @entangle('tanggal_jatuh_tempo'),
        tipeDiskon: @entangle('tipe_diskon'),
        nilaiDiskon: @entangle('nilai_diskon'),
        tarifPajak: @entangle('tarif_pajak'),
        catatan: @entangle('catatan'),
        modeTtd: @entangle('modeTtd'),
        ttdDataUrl: @entangle('ttdDataUrl'),
        templateInvoice: @entangle('template_invoice'),
        templateMap: @js($templateMap),
        klienMap: @js($klienMap),
        rekeningMap: @js($rekeningMap),
        get tpl() {
            return this.templateMap[this.templateInvoice] || this.templateMap['klasik-navy'];
        },
        get klienTerpilih() {
            return this.klienId ? (this.klienMap[this.klienId] || null) : null;
        },
        get rekeningTerpilih() {
            if (this.rekeningId && this.rekeningMap[this.rekeningId]) {
                return this.rekeningMap[this.rekeningId];
            }
            return {
                nama_bank: @js($usaha->nama_bank),
                no_rekening: @js($usaha->no_rekening),
                atas_nama_rekening: @js($usaha->atas_nama_rekening),
            };
        },
        subtotalItem(item) {
            const jml = parseFloat(item.jumlah) || 0;
            const harga = parseInt(item.harga_satuan, 10) || 0;
            return Math.round(jml * harga);
        },
        get subtotal() {
            return (this.items || []).reduce((sum, item) => sum + this.subtotalItem(item), 0);
        },
        get jumlahDiskon() {
            const nilai = parseFloat(this.nilaiDiskon) || 0;
            if (this.tipeDiskon === 'persen') {
                return Math.round(this.subtotal * (Math.min(100, Math.max(0, nilai)) / 100));
            }
            return Math.min(this.subtotal, Math.max(0, Math.round(nilai)));
        },
        get jumlahPajak() {
            const dasar = Math.max(0, this.subtotal - this.jumlahDiskon);
            const pajak = Math.min(100, Math.max(0, parseFloat(this.tarifPajak) || 0));
            return Math.round(dasar * (pajak / 100));
        },
        get total() {
            return Math.max(0, this.subtotal - this.jumlahDiskon + this.jumlahPajak);
        }
    }"
>
    <x-layout.content-header
        :title="$isEdit ? 'Edit Invoice' : 'Buat Invoice'"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('dashboard')],
            ['label' => $isEdit ? 'Edit Invoice' : 'Buat Invoice'],
        ]"
    />

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Form Kiri -->
        <div class="lg:col-span-7 space-y-5">
            <x-ui.card title="Informasi Klien & Tanggal">
                <div class="space-y-4">
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="klien_id" class="block text-sm font-medium text-[#0F172A]">
                                Klien <span class="text-rose-600">*</span>
                            </label>
                            <button
                                type="button"
                                x-on:click="$dispatch('open-modal', 'modal-klien-baru')"
                                class="text-xs font-semibold text-[#0F172A] hover:underline cursor-pointer"
                            >
                                + Tambah Klien Baru
                            </button>
                        </div>

                        <x-form.select
                            id="klien_id"
                            name="klien_id"
                            wire:model="klien_id"
                            placeholder="Cari nama atau perusahaan klien..."
                        >
                            <option value="">-- Pilih Klien --</option>
                            @foreach ($daftarKlien as $klien)
                                <option value="{{ $klien->id }}">
                                    {{ $klien->nama }}{{ $klien->perusahaan ? ' (' . $klien->perusahaan . ')' : '' }}
                                </option>
                            @endforeach
                        </x-form.select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-form.input
                            label="Tanggal Terbit"
                            name="tanggal_terbit"
                            type="date"
                            wire:model="tanggal_terbit"
                        />

                        <x-form.input
                            label="Tanggal Jatuh Tempo"
                            name="tanggal_jatuh_tempo"
                            type="date"
                            wire:model="tanggal_jatuh_tempo"
                        />
                    </div>

                    @if ($daftarRekening->isNotEmpty())
                        <x-form.select
                            label="Rekening Pembayaran"
                            id="rekening_usaha_id"
                            name="rekening_usaha_id"
                            wire:model="rekening_usaha_id"
                            placeholder="Cari bank atau nomor rekening..."
                        >
                            @foreach ($daftarRekening as $rek)
                                <option value="{{ $rek->id }}">
                                    {{ $rek->labelTampil() }}{{ $rek->is_utama ? ' — Utama' : '' }}
                                </option>
                            @endforeach
                        </x-form.select>
                    @endif
                </div>
            </x-ui.card>

            <!-- Daftar Item Dinamis -->
            <x-ui.card title="Daftar Item / Jasa">
                <x-slot:actions>
                    <div class="flex items-center gap-2">
                        @if ($daftarProduk->isNotEmpty())
                            <div class="w-44">
                                <x-form.select
                                    :compact="true"
                                    placeholder="Cari produk/jasa..."
                                    x-on:change="if ($event.target.value) { $wire.tambahDariKatalog(parseInt($event.target.value, 10)); $event.target.value = ''; }"
                                    aria-label="Tambah dari katalog produk"
                                >
                                    <option value="">+ Dari Katalog...</option>
                                    @foreach ($daftarProduk as $produk)
                                        <option value="{{ $produk->id }}">
                                            {{ $produk->nama }} (Rp {{ number_format($produk->harga_satuan, 0, ',', '.') }})
                                        </option>
                                    @endforeach
                                </x-form.select>
                            </div>
                        @endif
                        <x-ui.button type="button" variant="secondary" size="sm" wire:click="tambahItem">
                            + Baris Baru
                        </x-ui.button>
                    </div>
                </x-slot:actions>

                <div class="space-y-4">
                    @foreach ($items as $index => $item)
                        <div wire:key="item-row-{{ $index }}" class="p-4 rounded-[10px] border border-slate-200 bg-slate-50/50 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-slate-500">Item #{{ $index + 1 }}</span>
                                @if (count($items) > 1)
                                    <button
                                        type="button"
                                        wire:click="hapusItem({{ $index }})"
                                        class="text-xs font-medium text-rose-600 hover:text-rose-800 cursor-pointer"
                                    >
                                        Hapus
                                    </button>
                                @endif
                            </div>

                            <x-form.input
                                label="Deskripsi"
                                name="items.{{ $index }}.deskripsi"
                                wire:model="items.{{ $index }}.deskripsi"
                                placeholder="Contoh: Jasa Desain Logo & Panduan Warna"
                                required
                            />

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <x-form.input
                                    label="Jumlah"
                                    name="items.{{ $index }}.jumlah"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    wire:model="items.{{ $index }}.jumlah"
                                    class="tabular-nums"
                                />

                                <x-form.input
                                    label="Satuan"
                                    name="items.{{ $index }}.satuan"
                                    wire:model="items.{{ $index }}.satuan"
                                    placeholder="paket / jam / pcs"
                                />

                                <x-form.input
                                    label="Harga Satuan (Rp)"
                                    name="items.{{ $index }}.harga_satuan"
                                    type="number"
                                    min="0"
                                    step="1"
                                    wire:model="items.{{ $index }}.harga_satuan"
                                    class="tabular-nums"
                                />
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <!-- Pilih Gaya Template Invoice (30 Pilihan) -->
            <x-ui.card title="Gaya Tampilan Invoice" subtitle="Pilih dari 30 template siap pakai" :collapsible="true">
                <x-form.template-picker wire-model="template_invoice" :selected="$template_invoice" />
            </x-ui.card>

            <!-- Diskon, Pajak, Catatan & TTD -->
            <x-ui.card title="Diskon, Pajak & Catatan">
                <div class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <x-form.select label="Tipe Diskon" name="tipe_diskon" wire:model="tipe_diskon">
                            <option value="nominal">Nominal (Rp)</option>
                            <option value="persen">Persen (%)</option>
                        </x-form.select>

                        <x-form.input
                            label="Nilai Diskon"
                            name="nilai_diskon"
                            type="number"
                            min="0"
                            step="0.01"
                            wire:model="nilai_diskon"
                            class="tabular-nums"
                        />

                        <x-form.input
                            label="Tarif Pajak (%)"
                            name="tarif_pajak"
                            type="number"
                            min="0"
                            max="100"
                            step="0.01"
                            wire:model="tarif_pajak"
                            class="tabular-nums"
                        />
                    </div>

                    <x-form.textarea
                        label="Catatan untuk Klien"
                        name="catatan"
                        wire:model="catatan"
                        placeholder="Contoh: Pembayaran dapat ditransfer ke rekening BCA di atas."
                    />

                    <!-- Tanda Tangan -->
                    <div class="pt-2 border-t border-slate-200/80 space-y-3">
                        <label class="block text-sm font-medium text-[#0F172A]">Tanda Tangan</label>
                        <div class="flex flex-wrap gap-2">
                            @if ($ttdExistingPath || $usaha->ttd_path)
                                <button
                                    type="button"
                                    wire:click="$set('modeTtd', 'default')"
                                    class="px-3 py-1.5 rounded-[8px] text-xs font-medium border cursor-pointer {{ $modeTtd === 'default' ? 'bg-[#1D4ED8] text-white border-[#1D4ED8]' : 'bg-white text-slate-700 border-slate-300' }}"
                                >
                                    Gunakan TTD Default
                                </button>
                            @endif
                            <button
                                type="button"
                                wire:click="$set('modeTtd', 'gambar')"
                                class="px-3 py-1.5 rounded-[8px] text-xs font-medium border cursor-pointer {{ $modeTtd === 'gambar' ? 'bg-[#1D4ED8] text-white border-[#1D4ED8]' : 'bg-white text-slate-700 border-slate-300' }}"
                            >
                                Gambar di Canvas
                            </button>
                            <button
                                type="button"
                                wire:click="$set('modeTtd', 'upload')"
                                class="px-3 py-1.5 rounded-[8px] text-xs font-medium border cursor-pointer {{ $modeTtd === 'upload' ? 'bg-[#1D4ED8] text-white border-[#1D4ED8]' : 'bg-white text-slate-700 border-slate-300' }}"
                            >
                                Upload Gambar
                            </button>
                            <button
                                type="button"
                                wire:click="$set('modeTtd', 'tanpa')"
                                class="px-3 py-1.5 rounded-[8px] text-xs font-medium border cursor-pointer {{ $modeTtd === 'tanpa' ? 'bg-[#1D4ED8] text-white border-[#1D4ED8]' : 'bg-white text-slate-700 border-slate-300' }}"
                            >
                                Tanpa TTD
                            </button>
                        </div>

                        @if ($modeTtd === 'default' && ($ttdExistingPath || $usaha->ttd_path))
                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-[10px] inline-block">
                                <img src="{{ asset('storage/' . ($ttdExistingPath ?? $usaha->ttd_path)) }}" alt="TTD Default" class="h-16 object-contain">
                            </div>
                        @elseif ($modeTtd === 'gambar')
                            <div x-data="canvasTtd('ttdDataUrl')" wire:ignore class="space-y-2">
                                <canvas
                                    x-ref="canvas"
                                    width="420"
                                    height="140"
                                    @mousedown="mulai($event)"
                                    @mousemove="gerak($event)"
                                    @mouseup="selesai()"
                                    @mouseleave="selesai()"
                                    @touchstart.prevent="mulai($event)"
                                    @touchmove.prevent="gerak($event)"
                                    @touchend.prevent="selesai()"
                                    class="w-full max-w-md h-36 bg-white border border-slate-300 rounded-[10px] cursor-crosshair touch-none"
                                ></canvas>
                                <div class="flex items-center justify-between max-w-md">
                                    <span class="text-xs text-slate-500">Goreskan tanda tangan di kotak di atas</span>
                                    <button type="button" @click="hapus()" class="text-xs font-medium text-rose-600 hover:underline cursor-pointer">
                                        Bersihkan
                                    </button>
                                </div>
                            </div>
                        @elseif ($modeTtd === 'upload')
                            <div class="space-y-1.5">
                                <input
                                    type="file"
                                    wire:model="ttdUpload"
                                    accept="image/png,image/jpeg"
                                    class="block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-[8px] file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-[#0F172A] hover:file:bg-slate-200"
                                >
                                <p class="text-xs text-slate-500">Format PNG atau JPG, maksimal 2 MB.</p>
                                @error('ttdUpload')
                                    <p class="text-xs text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif
                    </div>
                </div>
            </x-ui.card>

            <!-- Tombol Aksi -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-end gap-3">
                <x-ui.button
                    type="button"
                    variant="secondary"
                    wire:click="simpanDraf"
                    wire:loading.attr="disabled"
                >
                    <span wire:loading.remove wire:target="simpanDraf">Simpan sebagai Draf</span>
                    <span wire:loading wire:target="simpanDraf">Menyimpan...</span>
                </x-ui.button>

                <x-ui.button
                    type="button"
                    variant="primary"
                    wire:click="terbitkan"
                    wire:loading.attr="disabled"
                >
                    <span wire:loading.remove wire:target="terbitkan">Terbitkan Invoice</span>
                    <span wire:loading wire:target="terbitkan">Menerbitkan...</span>
                </x-ui.button>
            </div>
        </div>

        <!-- Live Preview Kanan (pindah ke bawah form di < 1024px) -->
        <div class="lg:col-span-5 lg:sticky lg:top-24">
            <x-ui.card title="Pratinjau Invoice" subtitle="Tampilan langsung dokumen sesuai template">
                <div class="bg-slate-100/90 p-2.5 sm:p-3.5 rounded-[10px] border border-slate-200/80">
                    <!-- Kertas Invoice Beneran -->
                    <div class="bg-white rounded-[10px] border border-slate-200 shadow-sm overflow-hidden text-xs text-[#0F172A]">
                        <!-- HEADER GAYA 1: MODERN SPLIT BANNER -->
                        <template x-if="tpl.tata_letak === 'modern-split'">
                            <div>
                                <div class="grid grid-cols-12 items-center border-b border-slate-200/60">
                                    <div class="col-span-7 p-4 text-white" :style="{ backgroundColor: tpl.utama }">
                                        <div class="flex items-center gap-2.5">
                                            @if ($usaha->logo_path)
                                                <img src="{{ asset('storage/' . $usaha->logo_path) }}" alt="Logo Usaha" class="h-9 object-contain bg-white rounded-[6px] p-0.5 shrink-0">
                                            @endif
                                            <div class="min-w-0">
                                                <p class="text-sm font-bold leading-tight truncate">{{ $usaha->nama_usaha }}</p>
                                                @if ($usaha->alamat)
                                                    <p class="text-[10px] opacity-85 mt-0.5 line-clamp-2">{{ $usaha->alamat }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-span-5 bg-white">
                                        <div class="h-2" :style="{ backgroundColor: tpl.aksen }"></div>
                                        <div class="p-4 text-right">
                                            <p class="text-2xl font-bold tracking-tight" :style="{ color: tpl.utama }">Invoice</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="px-4 pt-4 grid grid-cols-2 gap-3">
                                    <div>
                                        <p class="text-[10px] font-semibold text-slate-500 mb-1">Tagihan Kepada:</p>
                                        <template x-if="klienTerpilih">
                                            <div class="flex items-start gap-2">
                                                <img x-show="klienTerpilih.logo_url" :src="klienTerpilih.logo_url" alt="Logo klien" class="w-7 h-7 rounded object-contain border border-slate-200 p-0.5 shrink-0">
                                                <div class="min-w-0">
                                                    <p class="font-bold text-[#0F172A] truncate" x-text="klienTerpilih.nama"></p>
                                                    <p class="text-[10px] text-slate-600 truncate" x-show="klienTerpilih.perusahaan" x-text="klienTerpilih.perusahaan"></p>
                                                    <p class="text-[10px] text-slate-500 line-clamp-2" x-show="klienTerpilih.alamat" x-text="klienTerpilih.alamat"></p>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="!klienTerpilih">
                                            <p class="text-[11px] text-slate-400 italic">Belum memilih klien</p>
                                        </template>
                                    </div>
                                    <div class="text-right text-[11px] space-y-0.5">
                                        <p><span class="text-slate-500">No:</span> <strong class="tabular-nums">Otomatis</strong></p>
                                        <p><span class="text-slate-500">Terbit:</span> <strong x-text="window.formatTanggalId(tanggalTerbit)"></strong></p>
                                        <p><span class="text-slate-500">Tempo:</span> <strong x-text="window.formatTanggalId(tanggalJatuhTempo)"></strong></p>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- HEADER GAYA 2: KLEDO STYLE -->
                        <template x-if="tpl.tata_letak === 'kreatif-kartu'">
                            <div class="px-4 pt-4 flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    @if ($usaha->logo_path)
                                        <img src="{{ asset('storage/' . $usaha->logo_path) }}" alt="Logo Usaha" class="h-9 object-contain mb-1.5">
                                    @endif
                                    <p class="text-sm font-bold text-[#0F172A]">{{ $usaha->nama_usaha }}</p>
                                    @if ($usaha->alamat)
                                        <p class="text-[10px] text-slate-500 mt-0.5 line-clamp-2">{{ $usaha->alamat }}</p>
                                    @endif
                                </div>
                                <div class="w-40 shrink-0">
                                    <p class="text-lg font-extrabold tracking-wider text-right mb-1 text-[#0F172A]">INVOICE</p>
                                    <table class="w-full text-[10px] border border-slate-300">
                                        <tr class="border-b border-slate-300">
                                            <td class="px-2 py-1 text-slate-600 border-r border-slate-300">Invoice</td>
                                            <td class="px-2 py-1 text-right font-semibold">Otomatis</td>
                                        </tr>
                                        <tr class="border-b border-slate-300">
                                            <td class="px-2 py-1 text-slate-600 border-r border-slate-300">Tanggal</td>
                                            <td class="px-2 py-1 text-right font-medium" x-text="window.formatTanggalId(tanggalTerbit)"></td>
                                        </tr>
                                        <tr>
                                            <td class="px-2 py-1 text-slate-600 border-r border-slate-300">Tempo</td>
                                            <td class="px-2 py-1 text-right font-medium" x-text="window.formatTanggalId(tanggalJatuhTempo)"></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </template>

                        <!-- HEADER GAYA 3: KORPORAT / BENGKEL FORMAL -->
                        <template x-if="tpl.tata_letak === 'korporat-grid'">
                            <div>
                                <div class="h-1.5 w-full" :style="{ backgroundColor: tpl.utama }"></div>
                                <div class="p-4 pb-0 space-y-3">
                                    <div class="flex items-center gap-3 pb-3 border-b-2" :style="{ borderColor: tpl.utama }">
                                        @if ($usaha->logo_path)
                                            <img src="{{ asset('storage/' . $usaha->logo_path) }}" alt="Logo Usaha" class="h-10 object-contain shrink-0">
                                        @endif
                                        <div class="min-w-0">
                                            <p class="text-sm font-extrabold uppercase tracking-tight text-[#0F172A]">{{ $usaha->nama_usaha }}</p>
                                            @if ($usaha->alamat)
                                                <p class="text-[10px] text-slate-600 mt-0.5 line-clamp-1">{{ $usaha->alamat }}</p>
                                            @endif
                                            @if ($usaha->telepon || $usaha->email)
                                                <p class="text-[10px] text-slate-500">{{ collect([$usaha->telepon, $usaha->email])->filter()->implode(' • ') }}</p>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-lg font-extrabold tracking-wide uppercase" :style="{ color: tpl.utama }">INVOICE</p>
                                        <div class="flex gap-3 text-[10px]">
                                            <div>
                                                <span class="text-slate-500 uppercase font-semibold block">No. Invoice</span>
                                                <strong class="text-[#0F172A]">Otomatis</strong>
                                            </div>
                                            <div>
                                                <span class="text-slate-500 uppercase font-semibold block">Tanggal</span>
                                                <strong class="text-[#0F172A]" x-text="window.formatTanggalId(tanggalTerbit)"></strong>
                                            </div>
                                            <div>
                                                <span class="text-slate-500 uppercase font-semibold block">Tempo</span>
                                                <strong class="text-[#0F172A]" x-text="window.formatTanggalId(tanggalJatuhTempo)"></strong>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-2 gap-2 text-[10px] bg-slate-50 p-2.5 rounded-[8px] border border-slate-200">
                                        <div class="truncate">
                                            <span class="text-slate-500">Klien:</span>
                                            <strong class="text-[#0F172A]" x-text="klienTerpilih ? klienTerpilih.nama : 'Belum dipilih'"></strong>
                                        </div>
                                        <div class="truncate text-right">
                                            <span class="text-slate-500">Kontak:</span>
                                            <span class="text-[#0F172A]" x-text="klienTerpilih ? ([klienTerpilih.telepon, klienTerpilih.alamat].filter(Boolean).join(' • ') || '-') : '-'"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- HEADER GAYA 4: EKSEKUTIF -->
                        <template x-if="tpl.tata_letak === 'eksekutif'">
                            <div class="px-4 pt-4 space-y-3">
                                <div class="text-center p-4 rounded-[8px] border-b" :style="{ backgroundColor: tpl.header_bg, color: tpl.header_text, borderColor: tpl.aksen }">
                                    @if ($usaha->logo_path)
                                        <img src="{{ asset('storage/' . $usaha->logo_path) }}" alt="Logo Usaha" class="h-9 object-contain mx-auto mb-1.5">
                                    @endif
                                    <p class="text-[10px] font-bold uppercase tracking-[0.25em] mb-0.5" :style="{ color: tpl.aksen }">INVOICE</p>
                                    <p class="text-sm font-bold">{{ $usaha->nama_usaha }}</p>
                                    @if ($usaha->alamat)
                                        <p class="text-[10px] opacity-80 mt-0.5">{{ $usaha->alamat }}</p>
                                    @endif
                                </div>
                                <div class="grid grid-cols-3 gap-2 text-[10px]">
                                    <div class="p-2 rounded-[8px] bg-slate-50 border border-slate-200/80">
                                        <span class="text-slate-500 uppercase font-semibold block">Nomor</span>
                                        <strong class="text-[#0F172A]">Otomatis</strong>
                                    </div>
                                    <div class="p-2 rounded-[8px] bg-slate-50 border border-slate-200/80">
                                        <span class="text-slate-500 uppercase font-semibold block">Kepada</span>
                                        <strong class="text-[#0F172A] truncate block" x-text="klienTerpilih ? klienTerpilih.nama : '-'"></strong>
                                    </div>
                                    <div class="p-2 rounded-[8px] bg-slate-50 border border-slate-200/80 text-right">
                                        <span class="text-slate-500 uppercase font-semibold block">Tempo</span>
                                        <strong class="text-[#0F172A]" x-text="window.formatTanggalId(tanggalJatuhTempo)"></strong>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- HEADER GAYA 5: MINIMALIS -->
                        <template x-if="tpl.tata_letak === 'minimalis'">
                            <div class="px-4 pt-4 space-y-3">
                                <div class="flex items-end justify-between gap-3 pb-3 border-b" :style="{ borderColor: tpl.aksen }">
                                    <div>
                                        <p class="text-2xl font-light tracking-tight" :style="{ color: tpl.utama }">Invoice</p>
                                        <p class="text-[11px] text-slate-400">Otomatis saat terbit</p>
                                    </div>
                                    @if ($usaha->logo_path)
                                        <img src="{{ asset('storage/' . $usaha->logo_path) }}" alt="Logo Usaha" class="h-8 object-contain">
                                    @endif
                                </div>
                                <div class="grid grid-cols-4 gap-2 text-[10px]">
                                    <div>
                                        <span class="text-slate-400 uppercase block">Dari</span>
                                        <strong class="text-[#0F172A]">{{ $usaha->nama_usaha }}</strong>
                                    </div>
                                    <div>
                                        <span class="text-slate-400 uppercase block">Kepada</span>
                                        <strong class="text-[#0F172A] truncate block" x-text="klienTerpilih ? klienTerpilih.nama : '-'"></strong>
                                    </div>
                                    <div>
                                        <span class="text-slate-400 uppercase block">Terbit</span>
                                        <strong class="text-[#0F172A]" x-text="window.formatTanggalId(tanggalTerbit)"></strong>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-slate-400 uppercase block">Tempo</span>
                                        <strong class="text-[#0F172A]" x-text="window.formatTanggalId(tanggalJatuhTempo)"></strong>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- HEADER GAYA 6: KLASIK -->
                        <template x-if="tpl.tata_letak === 'klasik'">
                            <div class="px-4 pt-4 space-y-3">
                                <div
                                    class="flex items-start justify-between gap-3 p-3.5 rounded-[8px] border-b"
                                    :style="{
                                        backgroundColor: tpl.header_bg,
                                        color: tpl.header_text,
                                        borderColor: tpl.aksen,
                                        borderTop: '4px solid ' + tpl.utama
                                    }"
                                >
                                    <div class="min-w-0">
                                        @if ($usaha->logo_path)
                                            <img src="{{ asset('storage/' . $usaha->logo_path) }}" alt="Logo Usaha" class="h-9 object-contain mb-1.5">
                                        @endif
                                        <p class="text-sm font-bold">{{ $usaha->nama_usaha }}</p>
                                        @if ($usaha->alamat)
                                            <p class="text-[10px] opacity-80 mt-0.5 whitespace-pre-line">{{ $usaha->alamat }}</p>
                                        @endif
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="text-[10px] font-bold uppercase tracking-widest" :style="{ color: tpl.gaya_header === 'blok' ? '#FFFFFF' : tpl.utama }">INVOICE</span>
                                        <p class="text-xs font-bold mt-0.5">Otomatis</p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-3 text-[11px]">
                                    <div>
                                        <p class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Kepada</p>
                                        <template x-if="klienTerpilih">
                                            <div class="flex items-start gap-2">
                                                <img x-show="klienTerpilih.logo_url" :src="klienTerpilih.logo_url" alt="Logo klien" class="w-7 h-7 rounded object-contain border border-slate-200 bg-white p-0.5 shrink-0">
                                                <div class="min-w-0">
                                                    <p class="font-semibold text-[#0F172A] truncate" x-text="klienTerpilih.nama"></p>
                                                    <p class="text-[10px] text-slate-600 truncate" x-show="klienTerpilih.perusahaan" x-text="klienTerpilih.perusahaan"></p>
                                                    <p class="text-[10px] text-slate-500 line-clamp-2" x-show="klienTerpilih.alamat" x-text="klienTerpilih.alamat"></p>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="!klienTerpilih">
                                            <p class="text-slate-400 italic">Belum memilih klien</p>
                                        </template>
                                    </div>
                                    <div class="text-right space-y-0.5 text-[11px]">
                                        <div><span class="text-slate-500">Terbit:</span> <span class="font-medium" x-text="window.formatTanggalId(tanggalTerbit)"></span></div>
                                        <div><span class="text-slate-500">Tempo:</span> <span class="font-medium" x-text="window.formatTanggalId(tanggalJatuhTempo)"></span></div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- BODY DOKUMEN: TABEL ITEM, RINGKASAN, INFO BAYAR, CATATAN & TTD -->
                        <div class="p-4 space-y-4">
                            <!-- Tabel Item Preview (meniru gaya tabel per tata_letak) -->
                            <div
                                class="overflow-hidden"
                                :class="{
                                    'rounded-[12px]': tpl.tata_letak === 'kreatif-kartu',
                                    'border-y border-slate-200': ['modern-split', 'minimalis'].includes(tpl.tata_letak),
                                    'border border-slate-200 rounded-[8px]': !['kreatif-kartu', 'modern-split', 'minimalis'].includes(tpl.tata_letak)
                                }"
                            >
                                <table class="w-full text-[11px]">
                                    <thead
                                        class="text-[10px] uppercase tracking-wider"
                                        :style="{
                                            backgroundColor: ['modern-split', 'minimalis'].includes(tpl.tata_letak) ? '#FFFFFF' : tpl.utama,
                                            color: ['modern-split', 'minimalis'].includes(tpl.tata_letak) ? '#0F172A' : '#FFFFFF',
                                            borderBottom: ['modern-split', 'minimalis'].includes(tpl.tata_letak) ? ('2px solid ' + tpl.aksen) : 'none'
                                        }"
                                    >
                                        <tr>
                                            <th x-show="tpl.tata_letak === 'korporat-grid'" class="px-2 py-2 w-8 text-center border-r border-white/20">No</th>
                                            <th class="px-2.5 py-2 text-left font-semibold">Deskripsi</th>
                                            <th class="px-2.5 py-2 text-right font-semibold">Jml</th>
                                            <th class="px-2.5 py-2 text-right font-semibold">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200/80">
                                        <template x-for="(item, idx) in items" :key="idx">
                                            <tr :class="tpl.gaya_tabel === 'zebra' && idx % 2 === 1 ? 'bg-slate-50' : ''">
                                                <td
                                                    x-show="tpl.tata_letak === 'korporat-grid'"
                                                    class="px-2 py-2 text-center text-[10px] text-slate-500 border-r border-slate-200 tabular-nums"
                                                    x-text="String(idx + 1).padStart(2, '0')"
                                                ></td>
                                                <td class="px-2.5 py-2" :class="(tpl.gaya_tabel === 'kotak' || tpl.tata_letak === 'korporat-grid') ? 'border-r border-slate-200' : ''">
                                                    <p class="font-medium text-[#0F172A]" x-text="item.deskripsi || 'Item tanpa nama'"></p>
                                                    <p class="text-[10px] text-slate-500 tabular-nums" x-text="window.formatRupiah(item.harga_satuan) + (item.satuan ? ' / ' + item.satuan : '')"></p>
                                                </td>
                                                <td class="px-2.5 py-2 text-right tabular-nums text-slate-700" :class="(tpl.gaya_tabel === 'kotak' || tpl.tata_letak === 'korporat-grid') ? 'border-r border-slate-200' : ''" x-text="item.jumlah || 0"></td>
                                                <td class="px-2.5 py-2 text-right font-semibold tabular-nums" x-text="window.formatRupiah(subtotalItem(item))"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Ringkasan & Info Pembayaran -->
                            <div :class="['modern-split', 'kreatif-kartu', 'eksekutif', 'korporat-grid'].includes(tpl.tata_letak) ? 'grid grid-cols-1 xl:grid-cols-2 gap-3 items-start' : 'space-y-3'">
                                <div class="space-y-2.5" :class="['modern-split', 'kreatif-kartu', 'eksekutif', 'korporat-grid'].includes(tpl.tata_letak) ? 'order-1' : 'order-2'">
                                    <!-- Tagihan Kepada khusus Kledo Style di bawah tabel kiri -->
                                    <template x-if="tpl.tata_letak === 'kreatif-kartu'">
                                        <div>
                                            <p class="text-[10px] font-bold uppercase tracking-wider mb-0.5" :style="{ color: tpl.utama }">Tagihan Kepada</p>
                                            <template x-if="klienTerpilih">
                                                <div>
                                                    <p class="font-bold text-[11px] text-[#0F172A]" x-text="klienTerpilih.nama"></p>
                                                    <p class="text-[10px] text-slate-600" x-show="klienTerpilih.perusahaan" x-text="klienTerpilih.perusahaan"></p>
                                                    <p class="text-[10px] text-slate-500" x-show="klienTerpilih.alamat" x-text="klienTerpilih.alamat"></p>
                                                </div>
                                            </template>
                                            <template x-if="!klienTerpilih">
                                                <p class="text-[10px] text-slate-400 italic">Belum memilih klien</p>
                                            </template>
                                        </div>
                                    </template>

                                    <div
                                        x-show="(rekeningTerpilih && (rekeningTerpilih.nama_bank || rekeningTerpilih.no_rekening)) || @js((bool) $usaha->qris_path)"
                                        class="p-2.5 rounded-[8px] bg-slate-50 border border-slate-200/80 text-[11px] space-y-2"
                                    >
                                        <div x-show="rekeningTerpilih && (rekeningTerpilih.nama_bank || rekeningTerpilih.no_rekening)">
                                            <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-0.5">Info Pembayaran</p>
                                            <p class="text-slate-700 tabular-nums">
                                                <span x-text="rekeningTerpilih.nama_bank || ''"></span>
                                                <span x-show="rekeningTerpilih.no_rekening" x-text="' - ' + rekeningTerpilih.no_rekening"></span>
                                                <span x-show="rekeningTerpilih.atas_nama_rekening" x-text="' (a.n. ' + rekeningTerpilih.atas_nama_rekening + ')'"></span>
                                            </p>
                                        </div>
                                        @if ($usaha->qris_path)
                                            <div class="pt-1.5 border-t border-slate-200/80">
                                                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">QRIS</p>
                                                <img src="{{ asset('storage/' . $usaha->qris_path) }}" alt="QRIS Pembayaran" class="h-16 rounded border border-slate-200 bg-white p-0.5 object-contain">
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="space-y-1.5 text-[11px]" :class="['modern-split', 'kreatif-kartu', 'eksekutif', 'korporat-grid'].includes(tpl.tata_letak) ? 'order-2' : 'order-1 border-t border-slate-200 pt-2.5'">
                                    <div class="flex justify-between px-1">
                                        <span class="text-slate-600">Subtotal</span>
                                        <span class="font-medium tabular-nums" x-text="window.formatRupiah(subtotal)"></span>
                                    </div>
                                    <div class="flex justify-between px-1" x-show="jumlahDiskon > 0">
                                        <span class="text-slate-600">Diskon</span>
                                        <span class="font-medium text-rose-700 tabular-nums" x-text="'- ' + window.formatRupiah(jumlahDiskon)"></span>
                                    </div>
                                    <div class="flex justify-between px-1" x-show="jumlahPajak > 0">
                                        <span class="text-slate-600" x-text="'Pajak (' + (tarifPajak || 0) + '%)'"></span>
                                        <span class="font-medium tabular-nums" x-text="window.formatRupiah(jumlahPajak)"></span>
                                    </div>

                                    <div
                                        x-show="['modern-split', 'kreatif-kartu'].includes(tpl.tata_letak)"
                                        class="flex justify-between items-center text-xs font-bold px-3.5 py-2 rounded-full mt-1 text-white"
                                        :style="{ backgroundColor: tpl.utama }"
                                    >
                                        <span>Total</span>
                                        <span class="tabular-nums" x-text="window.formatRupiah(total)"></span>
                                    </div>

                                    <!-- Total Garis untuk lainnya -->
                                    <template x-if="!['modern-split', 'kreatif-kartu'].includes(tpl.tata_letak)">
                                        <div
                                            class="flex justify-between text-xs font-bold pt-2 px-1 border-t"
                                            :style="{ borderColor: tpl.utama, color: tpl.utama }"
                                        >
                                            <span>Total</span>
                                            <span class="tabular-nums" x-text="window.formatRupiah(total)"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <div x-show="catatan" class="text-[11px] text-slate-600 whitespace-pre-line border-t border-slate-200/80 pt-3">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-0.5">Catatan</p>
                                <span x-text="catatan"></span>
                            </div>

                            @php
                                $ttdPreviewDefault = ($ttdExistingPath ?? $usaha->ttd_path) ? asset('storage/' . ($ttdExistingPath ?? $usaha->ttd_path)) : null;
                                $ttdPreviewUpload = ($modeTtd === 'upload' && $ttdUpload && method_exists($ttdUpload, 'temporaryUrl')) ? $ttdUpload->temporaryUrl() : null;
                            @endphp
                            <div
                                x-show="(modeTtd === 'gambar' && ttdDataUrl) || (modeTtd === 'default' && @js((bool) $ttdPreviewDefault)) || (modeTtd === 'upload' && @js((bool) $ttdPreviewUpload)) || @js((bool) $usaha->stempel_path)"
                                class="pt-3 flex items-end"
                                :class="tpl.tata_letak === 'korporat-grid' ? 'justify-between gap-4' : 'justify-end'"
                            >
                                <template x-if="tpl.tata_letak === 'korporat-grid'">
                                    <div class="text-center min-w-[120px]">
                                        <p class="text-[10px] text-slate-600 mb-10">Penerima / Klien</p>
                                        <p class="text-[11px] font-semibold text-[#0F172A] border-t border-slate-300 pt-1" x-text="klienTerpilih ? klienTerpilih.nama : 'Klien'"></p>
                                    </div>
                                </template>
                                <div class="text-center min-w-[150px]">
                                    <p class="text-[11px] text-[#0F172A]">
                                        Hormat kami, <span x-text="window.formatTanggalId(tanggalTerbit)"></span>
                                    </p>
                                    <p class="text-[11px] font-semibold text-[#0F172A] mb-1.5">{{ $usaha->nama_usaha }}</p>
                                    <div class="relative inline-flex items-center justify-center min-h-[56px]">
                                        @if ($usaha->stempel_path)
                                            <img src="{{ asset('storage/' . $usaha->stempel_path) }}" alt="Stempel Usaha" class="h-16 object-contain opacity-85 pointer-events-none select-none {{ ($ttdPreviewDefault || $ttdPreviewUpload) ? '-mr-5' : '' }}">
                                        @endif
                                        <img x-show="modeTtd === 'gambar' && ttdDataUrl" :src="ttdDataUrl" alt="Tanda tangan" class="relative z-10 h-14 object-contain">
                                        @if ($ttdPreviewDefault)
                                            <img x-show="modeTtd === 'default'" src="{{ $ttdPreviewDefault }}" alt="Tanda tangan default" class="relative z-10 h-14 object-contain">
                                        @endif
                                        @if ($ttdPreviewUpload)
                                            <img x-show="modeTtd === 'upload'" src="{{ $ttdPreviewUpload }}" alt="Tanda tangan upload" class="relative z-10 h-14 object-contain">
                                        @endif
                                    </div>
                                    <p class="text-[11px] font-semibold text-[#0F172A] border-t border-slate-300 pt-1 mt-1.5">{{ auth()->user()->name }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </x-ui.card>
        </div>
    </div>

    <!-- Modal Tambah Klien Baru -->
    <x-ui.modal name="modal-klien-baru" title="Tambah Klien Baru">
        <form wire:submit="simpanKlienBaru" class="space-y-4">
            <x-form.input
                label="Nama Klien"
                name="klienBaruNama"
                wire:model="klienBaruNama"
                placeholder="Contoh: Siti Aminah"
                required
            />
            <x-form.select label="Jenis Kelamin (Opsional)" name="klienBaruJenisKelamin" wire:model="klienBaruJenisKelamin">
                <option value="">Tidak ditentukan (Bapak/Ibu)</option>
                <option value="L">Laki-laki (Bapak)</option>
                <option value="P">Perempuan (Ibu)</option>
            </x-form.select>
            <x-form.input
                label="Perusahaan / Instansi (Opsional)"
                name="klienBaruPerusahaan"
                wire:model="klienBaruPerusahaan"
                placeholder="Contoh: Kopi Senja Indonesia"
            />
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <x-form.input
                    label="Email"
                    name="klienBaruEmail"
                    type="email"
                    wire:model="klienBaruEmail"
                    placeholder="klien@email.com"
                />
                <x-form.input
                    label="Telepon"
                    name="klienBaruTelepon"
                    wire:model="klienBaruTelepon"
                    placeholder="0812-xxxx-xxxx"
                />
            </div>
            <x-form.textarea
                label="Alamat"
                name="klienBaruAlamat"
                wire:model="klienBaruAlamat"
                placeholder="Alamat lengkap klien"
            />
            <div class="space-y-1.5">
                <label class="block text-sm font-medium text-[#0F172A]">Logo Klien (Opsional)</label>
                <input
                    type="file"
                    wire:model="klienBaruLogo"
                    accept="image/png,image/jpeg"
                    class="block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-[8px] file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-[#0F172A]"
                >
                <p class="text-xs text-slate-500">Format PNG atau JPG, maksimal 2 MB.</p>
                @error('klienBaruLogo')
                    <p class="text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'modal-klien-baru')">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled">
                    Simpan Klien
                </x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</div>
