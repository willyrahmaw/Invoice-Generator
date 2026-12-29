<div>
    <x-layout.content-header
        :title="$isEdit ? 'Edit Surat Jalan' : 'Buat Surat Jalan'"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('dashboard')],
            ['label' => 'Surat Jalan', 'url' => route('surat-jalan.daftar')],
            ['label' => $isEdit ? 'Edit' : 'Buat'],
        ]"
    />

    <form wire:submit="simpan" class="max-w-4xl space-y-6">
        <x-ui.card title="Informasi Penerima & Referensi Invoice">
            <div class="space-y-4">
                @if ($daftarInvoice->isNotEmpty())
                    <x-form.select
                        label="Tarik Data dari Invoice (Opsional)"
                        id="invoice_id"
                        name="invoice_id"
                        wire:model.live="invoice_id"
                        placeholder="Cari nomor invoice atau nama klien..."
                    >
                        <option value="">-- Buat Mandiri (Tanpa Invoice) --</option>
                        @foreach ($daftarInvoice as $inv)
                            <option value="{{ $inv->id }}">
                                {{ $inv->nomor_invoice }} — {{ $inv->namaKlienTampil() }}
                            </option>
                        @endforeach
                    </x-form.select>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form.select
                        label="Penerima / Klien *"
                        id="klien_id"
                        name="klien_id"
                        wire:model.live="klien_id"
                        placeholder="Cari penerima atau perusahaan..."
                    >
                        <option value="">-- Pilih Penerima / Klien --</option>
                        @foreach ($daftarKlien as $klien)
                            <option value="{{ $klien->id }}">
                                {{ $klien->nama }}{{ $klien->perusahaan ? ' — ' . $klien->perusahaan : '' }}
                            </option>
                        @endforeach
                    </x-form.select>

                    <x-form.input
                        label="Tanggal Kirim"
                        name="tanggal_kirim"
                        type="date"
                        wire:model="tanggal_kirim"
                        required
                    />
                </div>

                <x-form.textarea
                    label="Alamat Tujuan Pengiriman"
                    name="alamat_tujuan"
                    wire:model="alamat_tujuan"
                    placeholder="Alamat lengkap penerima barang"
                />
            </div>
        </x-ui.card>

        <!-- Toggle ON / OFF Kurir -->
        <x-ui.card title="Opsi Kurir / Ekspedisi">
            <div class="space-y-4">
                <div class="flex items-center justify-between gap-4 p-3.5 rounded-[10px] bg-slate-50 border border-slate-200/80">
                    <div>
                        <p class="text-sm font-semibold text-[#0F172A]">Pakai Kurir / Ekspedisi?</p>
                        <p class="text-xs text-slate-500">
                            {{ $pakai_kurir ? 'Aktif: tampilkan detail ekspedisi & kolom tanda tangan kurir di PDF.' : 'Nonaktif: tanpa kurir (diambil langsung / diantar tanpa kurir terpisah).' }}
                        </p>
                    </div>
                    <button
                        type="button"
                        role="switch"
                        aria-checked="{{ $pakai_kurir ? 'true' : 'false' }}"
                        wire:click="$toggle('pakai_kurir')"
                        class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-[#1D4ED8]/30 {{ $pakai_kurir ? 'bg-[#1D4ED8]' : 'bg-slate-300' }}"
                    >
                        <span
                            class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow transition duration-200 {{ $pakai_kurir ? 'translate-x-5' : 'translate-x-0' }}"
                        ></span>
                    </button>
                </div>

                @if ($pakai_kurir)
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-1">
                        <div>
                            <x-form.input
                                label="Nama Ekspedisi / Kurir"
                                name="nama_ekspedisi"
                                wire:model="nama_ekspedisi"
                                list="daftar-ekspedisi"
                                placeholder="Contoh: JNE / GoSend / Kurir Internal"
                            />
                            <datalist id="daftar-ekspedisi">
                                <option value="Kurir Internal">
                                <option value="JNE">
                                <option value="J&T Express">
                                <option value="SiCepat">
                                <option value="AnterAja">
                                <option value="Pos Indonesia">
                                <option value="Lion Parcel">
                                <option value="GoSend">
                                <option value="GrabExpress">
                                <option value="Lalamove">
                            </datalist>
                        </div>

                        <x-form.input
                            label="Nama Pengemudi (Opsional)"
                            name="nama_kurir"
                            wire:model="nama_kurir"
                            placeholder="Contoh: Agus Supriyadi"
                        />

                        <x-form.input
                            label="No. Resi / Plat Kendaraan"
                            name="no_resi_plat"
                            wire:model="no_resi_plat"
                            placeholder="Contoh: B 1234 XYZ / JP991283"
                        />
                    </div>
                @endif
            </div>
        </x-ui.card>

        <x-ui.card title="Daftar Barang / Pekerjaan">
            <x-slot:actions>
                <div class="flex items-center gap-2">
                    @if ($daftarProduk->isNotEmpty())
                        <div class="w-44">
                            <x-form.select
                                :compact="true"
                                placeholder="Cari produk..."
                                x-on:change="if ($event.target.value) { $wire.tambahDariKatalog(parseInt($event.target.value, 10)); $event.target.value = ''; }"
                            >
                                <option value="">+ Dari Katalog...</option>
                                @foreach ($daftarProduk as $produk)
                                    <option value="{{ $produk->id }}">{{ $produk->nama }}</option>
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
                    <div wire:key="sj-item-{{ $index }}" class="p-4 rounded-[10px] border border-slate-200 bg-slate-50/50 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-500">Barang #{{ $index + 1 }}</span>
                            @if (count($items) > 1)
                                <button type="button" wire:click="hapusItem({{ $index }})" class="text-xs font-medium text-rose-600 hover:underline cursor-pointer">
                                    Hapus
                                </button>
                            @endif
                        </div>

                        <x-form.input
                            label="Nama Barang / Jasa"
                            name="items.{{ $index }}.deskripsi"
                            wire:model="items.{{ $index }}.deskripsi"
                            placeholder="Contoh: Printer Thermal 80mm"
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
                                placeholder="pcs / unit / dus"
                            />
                            <x-form.input
                                label="Keterangan (Opsional)"
                                name="items.{{ $index }}.keterangan"
                                wire:model="items.{{ $index }}.keterangan"
                                placeholder="Warna / Serial / Catatan"
                            />
                        </div>
                    </div>
                @endforeach

                <x-form.textarea
                    label="Catatan Pengiriman (Opsional)"
                    name="catatan"
                    wire:model="catatan"
                    placeholder="Contoh: Barang pecah belah, mohon ditangani hati-hati."
                />
            </div>
        </x-ui.card>

        <div class="flex justify-end gap-3">
            <x-ui.button :href="route('surat-jalan.daftar')" variant="secondary">
                Batal
            </x-ui.button>
            <x-ui.button type="submit" wire:loading.attr="disabled">
                Simpan Surat Jalan
            </x-ui.button>
        </div>
    </form>
</div>
