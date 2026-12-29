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
        tanggalPenawaran: @entangle('tanggal_penawaran'),
        berlakuHingga: @entangle('berlaku_hingga'),
        tipeDiskon: @entangle('tipe_diskon'),
        nilaiDiskon: @entangle('nilai_diskon'),
        tarifPajak: @entangle('tarif_pajak'),
        catatan: @entangle('catatan'),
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
        :title="$isEdit ? 'Edit Penawaran Harga' : 'Buat Penawaran Harga'"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('dashboard')],
            ['label' => 'Penawaran Harga', 'url' => route('penawaran.daftar')],
            ['label' => $isEdit ? 'Edit' : 'Buat'],
        ]"
    />

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Form Kiri -->
        <div class="lg:col-span-7 space-y-6">
            <x-ui.card title="Informasi Klien & Masa Berlaku">
                <div class="space-y-4">
                    <x-form.select
                        label="Klien"
                        id="klien_id"
                        name="klien_id"
                        wire:model="klien_id"
                        placeholder="Cari nama atau perusahaan klien..."
                    >
                        <option value="">-- Pilih Klien --</option>
                        @foreach ($daftarKlien as $klien)
                            <option value="{{ $klien->id }}">
                                {{ $klien->nama }}{{ $klien->perusahaan ? ' — ' . $klien->perusahaan : '' }}
                            </option>
                        @endforeach
                    </x-form.select>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-form.input
                            label="Tanggal Penawaran"
                            name="tanggal_penawaran"
                            type="date"
                            wire:model="tanggal_penawaran"
                        />
                        <x-form.input
                            label="Berlaku Hingga"
                            name="berlaku_hingga"
                            type="date"
                            wire:model="berlaku_hingga"
                        />
                    </div>

                    @if ($daftarRekening->isNotEmpty())
                        <x-form.select
                            label="Rekening Pembayaran"
                            id="rekening_usaha_id"
                            name="rekening_usaha_id"
                            wire:model="rekening_usaha_id"
                            placeholder="Cari bank atau rekening..."
                        >
                            @foreach ($daftarRekening as $rek)
                                <option value="{{ $rek->id }}">{{ $rek->labelTampil() }}</option>
                            @endforeach
                        </x-form.select>
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card title="Daftar Item / Estimasi">
                <x-slot:actions>
                    <div class="flex items-center gap-2">
                        @if ($daftarProduk->isNotEmpty())
                            <div class="w-44">
                                <x-form.select
                                    :compact="true"
                                    placeholder="Cari produk/jasa..."
                                    x-on:change="if ($event.target.value) { $wire.tambahDariKatalog(parseInt($event.target.value, 10)); $event.target.value = ''; }"
                                >
                                    <option value="">+ Dari Katalog...</option>
                                    @foreach ($daftarProduk as $produk)
                                        <option value="{{ $produk->id }}">{{ $produk->nama }} (Rp {{ number_format($produk->harga_satuan, 0, ',', '.') }})</option>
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
                        <div wire:key="quo-item-{{ $index }}" class="p-4 rounded-[10px] border border-slate-200 bg-slate-50/50 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-slate-500">Item #{{ $index + 1 }}</span>
                                @if (count($items) > 1)
                                    <button type="button" wire:click="hapusItem({{ $index }})" class="text-xs font-medium text-rose-600 hover:underline cursor-pointer">
                                        Hapus
                                    </button>
                                @endif
                            </div>
                            <x-form.input
                                label="Deskripsi"
                                name="items.{{ $index }}.deskripsi"
                                wire:model="items.{{ $index }}.deskripsi"
                                placeholder="Contoh: Paket Desain Website"
                            />
                            <div class="grid grid-cols-3 gap-3">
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
                                    placeholder="paket / jam"
                                />
                                <x-form.input
                                    label="Harga (Rp)"
                                    name="items.{{ $index }}.harga_satuan"
                                    type="number"
                                    min="0"
                                    wire:model="items.{{ $index }}.harga_satuan"
                                    class="tabular-nums"
                                />
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>

            <x-ui.card title="Diskon, Pajak & Catatan">
                <div class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <x-form.select
                            label="Tipe Diskon"
                            name="tipe_diskon"
                            wire:model="tipe_diskon"
                            placeholder="Cari tipe diskon..."
                        >
                            <option value="nominal">Nominal (Rp)</option>
                            <option value="persen">Persen (%)</option>
                        </x-form.select>
                        <x-form.input
                            label="Nilai Diskon"
                            name="nilai_diskon"
                            type="number"
                            step="0.01"
                            min="0"
                            wire:model="nilai_diskon"
                            class="tabular-nums"
                        />
                        <x-form.input
                            label="Pajak (%)"
                            name="tarif_pajak"
                            type="number"
                            step="0.01"
                            min="0"
                            max="100"
                            wire:model="tarif_pajak"
                            class="tabular-nums"
                        />
                    </div>

                    <x-form.textarea
                        label="Catatan Penawaran"
                        name="catatan"
                        wire:model="catatan"
                        placeholder="Contoh: Penawaran berlaku 14 hari sejak diterbitkan."
                    />
                </div>
            </x-ui.card>

            <x-ui.card title="Gaya Template Penawaran (30 Pilihan)">
                <x-form.template-picker wire-model="template_invoice" :selected="$template_invoice" />
            </x-ui.card>

            <div class="flex flex-col sm:flex-row justify-end gap-3">
                <x-ui.button type="button" variant="secondary" wire:click="simpanDraf" wire:loading.attr="disabled">
                    Simpan sebagai Draf
                </x-ui.button>
                <x-ui.button type="button" variant="primary" wire:click="terbitkan" wire:loading.attr="disabled">
                    Terbitkan Penawaran
                </x-ui.button>
            </div>
        </div>

        <!-- Live Preview Kanan -->
        <div class="lg:col-span-5 lg:sticky lg:top-24">
            <x-ui.card title="Pratinjau Penawaran" subtitle="Tampilan langsung dokumen sesuai template">
                <div class="bg-slate-100/90 p-2.5 sm:p-3.5 rounded-[10px] border border-slate-200/80">
                    <div class="bg-white rounded-[10px] border border-slate-200 shadow-sm overflow-hidden text-xs text-[#0F172A]">
                        <!-- HEADER: MODERN SPLIT -->
                        <template x-if="tpl.tata_letak === 'modern-split'">
                            <div>
                                <div class="grid grid-cols-12 items-center border-b border-slate-200/60">
                                    <div class="col-span-7 p-4 text-white" :style="{ backgroundColor: tpl.utama }">
                                        <div class="flex items-center gap-2.5">
                                            @if ($usaha->logo_path)
                                                <img src="{{ asset('storage/' . $usaha->logo_path) }}" alt="Logo" class="h-9 object-contain bg-white rounded-[6px] p-0.5 shrink-0">
                                            @endif
                                            <div class="min-w-0">
                                                <p class="text-sm font-bold leading-tight truncate">{{ $usaha->nama_usaha }}</p>
                                                @if ($usaha->alamat) <p class="text-[10px] opacity-85 mt-0.5 line-clamp-2">{{ $usaha->alamat }}</p> @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-span-5 p-4 text-right bg-white">
                                        <p class="text-lg font-bold tracking-tight" :style="{ color: tpl.utama }">Penawaran</p>
                                    </div>
                                </div>
                                <div class="px-4 pt-4 grid grid-cols-2 gap-3">
                                    <div>
                                        <p class="text-[10px] font-semibold text-slate-500 mb-1">Kepada:</p>
                                        <template x-if="klienTerpilih">
                                            <div>
                                                <p class="font-bold text-[#0F172A]" x-text="klienTerpilih.nama"></p>
                                                <p class="text-[10px] text-slate-600" x-show="klienTerpilih.perusahaan" x-text="klienTerpilih.perusahaan"></p>
                                            </div>
                                        </template>
                                        <template x-if="!klienTerpilih">
                                            <p class="text-[11px] text-slate-400 italic">Belum memilih klien</p>
                                        </template>
                                    </div>
                                    <div class="text-right text-[11px] space-y-0.5">
                                        <p><span class="text-slate-500">No:</span> <strong>Otomatis</strong></p>
                                        <p><span class="text-slate-500">Tanggal:</span> <strong x-text="window.formatTanggalId(tanggalPenawaran)"></strong></p>
                                        <p><span class="text-slate-500">Berlaku:</span> <strong x-text="window.formatTanggalId(berlakuHingga)"></strong></p>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- HEADER: KREATIF KARTU -->
                        <template x-if="tpl.tata_letak === 'kreatif-kartu'">
                            <div class="px-4 pt-4 flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    @if ($usaha->logo_path)
                                        <img src="{{ asset('storage/' . $usaha->logo_path) }}" alt="Logo" class="h-9 object-contain mb-1.5">
                                    @endif
                                    <p class="text-sm font-bold text-[#0F172A]">{{ $usaha->nama_usaha }}</p>
                                    @if ($usaha->alamat) <p class="text-[10px] text-slate-500 mt-0.5 line-clamp-2">{{ $usaha->alamat }}</p> @endif
                                </div>
                                <div class="w-40 shrink-0">
                                    <p class="text-base font-extrabold tracking-wider text-right mb-1 text-[#0F172A]">PENAWARAN</p>
                                    <table class="w-full text-[10px] border border-slate-300">
                                        <tr class="border-b border-slate-300"><td class="px-2 py-1 text-slate-600 border-r border-slate-300">No</td><td class="px-2 py-1 text-right font-semibold">Otomatis</td></tr>
                                        <tr class="border-b border-slate-300"><td class="px-2 py-1 text-slate-600 border-r border-slate-300">Tanggal</td><td class="px-2 py-1 text-right" x-text="window.formatTanggalId(tanggalPenawaran)"></td></tr>
                                        <tr><td class="px-2 py-1 text-slate-600 border-r border-slate-300">Berlaku</td><td class="px-2 py-1 text-right" x-text="window.formatTanggalId(berlakuHingga)"></td></tr>
                                    </table>
                                </div>
                            </div>
                        </template>

                        <!-- HEADER: KORPORAT GRID -->
                        <template x-if="tpl.tata_letak === 'korporat-grid'">
                            <div>
                                <div class="h-1.5 w-full" :style="{ backgroundColor: tpl.utama }"></div>
                                <div class="p-4 pb-0 space-y-3">
                                    <div class="flex items-center gap-3 pb-3 border-b-2" :style="{ borderColor: tpl.utama }">
                                        @if ($usaha->logo_path)
                                            <img src="{{ asset('storage/' . $usaha->logo_path) }}" alt="Logo" class="h-10 object-contain shrink-0">
                                        @endif
                                        <div class="min-w-0">
                                            <p class="text-sm font-extrabold uppercase tracking-tight text-[#0F172A]">{{ $usaha->nama_usaha }}</p>
                                            @if ($usaha->alamat) <p class="text-[10px] text-slate-600 mt-0.5 line-clamp-1">{{ $usaha->alamat }}</p> @endif
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-base font-extrabold uppercase" :style="{ color: tpl.utama }">PENAWARAN HARGA</p>
                                        <div class="flex gap-3 text-[10px]">
                                            <div><span class="text-slate-500 block">Tanggal</span><strong x-text="window.formatTanggalId(tanggalPenawaran)"></strong></div>
                                            <div><span class="text-slate-500 block">Berlaku</span><strong x-text="window.formatTanggalId(berlakuHingga)"></strong></div>
                                        </div>
                                    </div>
                                    <div class="text-[10px] bg-slate-50 p-2.5 rounded-[8px] border border-slate-200">
                                        <span class="text-slate-500">Kepada:</span>
                                        <strong class="ml-1" x-text="klienTerpilih ? klienTerpilih.nama : 'Belum dipilih'"></strong>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- HEADER: EKSEKUTIF -->
                        <template x-if="tpl.tata_letak === 'eksekutif'">
                            <div class="px-4 pt-4 space-y-3">
                                <div class="text-center p-4 rounded-[8px] border-b" :style="{ backgroundColor: tpl.header_bg, color: tpl.header_text, borderColor: tpl.aksen }">
                                    @if ($usaha->logo_path)
                                        <img src="{{ asset('storage/' . $usaha->logo_path) }}" alt="Logo" class="h-9 object-contain mx-auto mb-1.5">
                                    @endif
                                    <p class="text-[10px] font-bold uppercase tracking-[0.25em] mb-0.5" :style="{ color: tpl.aksen }">PENAWARAN HARGA</p>
                                    <p class="text-sm font-bold">{{ $usaha->nama_usaha }}</p>
                                </div>
                                <div class="grid grid-cols-3 gap-2 text-[10px]">
                                    <div class="p-2 rounded-[8px] bg-slate-50 border border-slate-200/80"><span class="text-slate-500 block">Nomor</span><strong>Otomatis</strong></div>
                                    <div class="p-2 rounded-[8px] bg-slate-50 border border-slate-200/80"><span class="text-slate-500 block">Kepada</span><strong class="truncate block" x-text="klienTerpilih ? klienTerpilih.nama : '-'"></strong></div>
                                    <div class="p-2 rounded-[8px] bg-slate-50 border border-slate-200/80 text-right"><span class="text-slate-500 block">Berlaku</span><strong x-text="window.formatTanggalId(berlakuHingga)"></strong></div>
                                </div>
                            </div>
                        </template>

                        <!-- HEADER: MINIMALIS -->
                        <template x-if="tpl.tata_letak === 'minimalis'">
                            <div class="px-4 pt-4 space-y-3">
                                <div class="flex items-end justify-between gap-3 pb-3 border-b" :style="{ borderColor: tpl.aksen }">
                                    <div>
                                        <p class="text-xl font-light tracking-tight" :style="{ color: tpl.utama }">Penawaran Harga</p>
                                        <p class="text-[11px] text-slate-400">Otomatis saat terbit</p>
                                    </div>
                                    @if ($usaha->logo_path)
                                        <img src="{{ asset('storage/' . $usaha->logo_path) }}" alt="Logo" class="h-8 object-contain">
                                    @endif
                                </div>
                                <div class="grid grid-cols-4 gap-2 text-[10px]">
                                    <div><span class="text-slate-400 block">Dari</span><strong>{{ $usaha->nama_usaha }}</strong></div>
                                    <div><span class="text-slate-400 block">Kepada</span><strong class="truncate block" x-text="klienTerpilih ? klienTerpilih.nama : '-'"></strong></div>
                                    <div><span class="text-slate-400 block">Tanggal</span><strong x-text="window.formatTanggalId(tanggalPenawaran)"></strong></div>
                                    <div class="text-right"><span class="text-slate-400 block">Berlaku</span><strong x-text="window.formatTanggalId(berlakuHingga)"></strong></div>
                                </div>
                            </div>
                        </template>

                        <!-- HEADER: KLASIK -->
                        <template x-if="tpl.tata_letak === 'klasik'">
                            <div class="px-4 pt-4 space-y-3">
                                <div class="flex items-start justify-between gap-3 p-3.5 rounded-[8px] border-b" :style="{ backgroundColor: tpl.header_bg, color: tpl.header_text, borderColor: tpl.aksen, borderTop: '4px solid ' + tpl.utama }">
                                    <div class="min-w-0">
                                        @if ($usaha->logo_path)
                                            <img src="{{ asset('storage/' . $usaha->logo_path) }}" alt="Logo" class="h-9 object-contain mb-1.5">
                                        @endif
                                        <p class="text-sm font-bold">{{ $usaha->nama_usaha }}</p>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="text-[10px] font-bold uppercase tracking-widest" :style="{ color: tpl.utama }">PENAWARAN</span>
                                        <p class="text-xs font-bold mt-0.5">Otomatis</p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-3 text-[11px]">
                                    <div>
                                        <p class="text-[10px] font-semibold text-slate-500 uppercase mb-0.5">Kepada</p>
                                        <p class="font-semibold" x-text="klienTerpilih ? klienTerpilih.nama : 'Belum memilih klien'"></p>
                                    </div>
                                    <div class="text-right text-[11px]">
                                        <div><span class="text-slate-500">Tanggal:</span> <strong x-text="window.formatTanggalId(tanggalPenawaran)"></strong></div>
                                        <div><span class="text-slate-500">Berlaku:</span> <strong x-text="window.formatTanggalId(berlakuHingga)"></strong></div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- BODY PREVIEW -->
                        <div class="p-4 space-y-4">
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
                                                <td x-show="tpl.tata_letak === 'korporat-grid'" class="px-2 py-2 text-center text-[10px] text-slate-500 border-r border-slate-200 tabular-nums" x-text="String(idx + 1).padStart(2, '0')"></td>
                                                <td class="px-2.5 py-2">
                                                    <p class="font-medium text-[#0F172A]" x-text="item.deskripsi || 'Item tanpa nama'"></p>
                                                    <p class="text-[10px] text-slate-500 tabular-nums" x-text="window.formatRupiah(item.harga_satuan) + (item.satuan ? ' / ' + item.satuan : '')"></p>
                                                </td>
                                                <td class="px-2.5 py-2 text-right tabular-nums text-slate-700" x-text="item.jumlah || 0"></td>
                                                <td class="px-2.5 py-2 text-right font-semibold tabular-nums" x-text="window.formatRupiah(subtotalItem(item))"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>

                            <div class="space-y-1.5 text-[11px] border-t border-slate-200 pt-2.5">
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
                                <template x-if="['modern-split', 'kreatif-kartu'].includes(tpl.tata_letak)">
                                    <div class="flex justify-between items-center text-xs font-bold px-3 py-2 rounded-full mt-1" :style="{ backgroundColor: tpl.tata_letak === 'kreatif-kartu' ? tpl.aksen : tpl.utama, color: tpl.tata_letak === 'kreatif-kartu' ? '#0F172A' : '#FFFFFF' }">
                                        <span>Total Estimasi</span>
                                        <span class="tabular-nums" x-text="window.formatRupiah(total)"></span>
                                    </div>
                                </template>
                                <template x-if="!['modern-split', 'kreatif-kartu'].includes(tpl.tata_letak)">
                                    <div class="flex justify-between text-xs font-bold pt-2 px-1 border-t" :style="{ borderColor: tpl.utama, color: tpl.utama }">
                                        <span>Total Estimasi</span>
                                        <span class="tabular-nums" x-text="window.formatRupiah(total)"></span>
                                    </div>
                                </template>
                            </div>

                            <div x-show="catatan" class="text-[11px] text-slate-600 whitespace-pre-line border-t border-slate-200/80 pt-2.5">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-0.5">Catatan</p>
                                <span x-text="catatan"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </x-ui.card>
        </div>
    </div>
</div>
