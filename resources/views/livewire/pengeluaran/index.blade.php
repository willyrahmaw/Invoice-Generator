@php
    use Illuminate\Support\Str;
@endphp

<div>
    <x-layout.content-header
        title="Catatan Pengeluaran"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('dashboard')],
            ['label' => 'Pengeluaran'],
        ]"
    />

    <!-- Ringkasan Pengeluaran -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5 mb-6">
        <x-ui.info-box
            label="Pengeluaran Bulan Ini"
            :value="Str::rupiah($ringkasan['bulan_ini'])"
            :sublabel="now()->translatedFormat('F Y')"
            tone="rose"
        >
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
            </x-slot:icon>
        </x-ui.info-box>

        <x-ui.info-box
            label="Pengeluaran Tahun Ini"
            :value="Str::rupiah($ringkasan['tahun_ini'])"
            :sublabel="'Tahun ' . now()->year"
            tone="amber"
        >
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
            </x-slot:icon>
        </x-ui.info-box>

        <x-ui.info-box
            label="Total Catatan"
            :value="number_format($ringkasan['total_catatan'], 0, ',', '.') . ' Transaksi'"
            sublabel="Tercatat di sistem"
            tone="navy"
        >
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
            </x-slot:icon>
        </x-ui.info-box>
    </div>

    <x-ui.card title="Daftar Pengeluaran" subtitle="Catat modal, ongkir, gaji, dan biaya operasional untuk menghitung estimasi laba bersih" :padding="false">
        <x-slot:actions>
            <x-ui.button type="button" size="sm" wire:click="bukaModalTambah">
                + Catat Pengeluaran
            </x-ui.button>
        </x-slot:actions>

        <div class="p-4 sm:px-5 sm:py-4 border-b border-slate-200/80 bg-slate-50/40 flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="cari"
                    placeholder="Cari deskripsi atau catatan pengeluaran..."
                    class="w-full rounded-[10px] border border-slate-300 bg-white pl-10 pr-3.5 py-2 text-sm text-[#0F172A] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#1D4ED8]/20 focus:border-[#1D4ED8]"
                >
            </div>
            <div class="sm:w-56">
                <x-form.select
                    wire:model.live="filterKategori"
                    aria-label="Filter kategori pengeluaran"
                    placeholder="Cari kategori..."
                >
                    <option value="">Semua Kategori</option>
                    @foreach ($daftarKategori as $kat)
                        <option value="{{ $kat }}">{{ $kat }}</option>
                    @endforeach
                </x-form.select>
            </div>
        </div>

        <div wire:loading.flex wire:target="cari,filterKategori" class="p-5">
            <x-ui.skeleton :lines="4" class="w-full" />
        </div>

        <div wire:loading.remove wire:target="cari,filterKategori">
            @if ($pengeluarans->isEmpty())
                <x-ui.empty-state
                    title="Belum ada catatan pengeluaran"
                    description="Catat biaya modal, ongkir, atau operasional agar estimasi laba bersih tampil akurat di Dashboard."
                >
                    <x-slot:action>
                        <x-ui.button type="button" size="sm" wire:click="bukaModalTambah">
                            Catat Pengeluaran Pertama
                        </x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            @else
                <x-ui.table>
                    <x-slot:head>
                        <th class="px-5 py-3.5">Tanggal</th>
                        <th class="px-5 py-3.5">Kategori</th>
                        <th class="px-5 py-3.5">Deskripsi</th>
                        <th class="px-5 py-3.5 text-right">Nominal</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </x-slot:head>

                    @foreach ($pengeluarans as $item)
                        <tr wire:key="exp-row-{{ $item->id }}" class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">
                                {{ $item->tanggal?->translatedFormat('d F Y') ?? '-' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700">
                                    {{ $item->kategori }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-[#0F172A]">{{ $item->deskripsi }}</p>
                                @if ($item->catatan)
                                    <p class="text-xs text-slate-500 truncate max-w-[260px]">{{ $item->catatan }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right font-semibold text-rose-700 tabular-nums whitespace-nowrap">
                                {{ Str::rupiah($item->nominal) }}
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2 text-xs font-medium">
                                    <button type="button" wire:click="bukaModalEdit({{ $item->id }})" class="text-[#0F172A] hover:underline cursor-pointer">
                                        Edit
                                    </button>
                                    @if ($bisaHapus)
                                        <button type="button" wire:click="bukaModalHapus({{ $item->id }})" class="text-rose-700 hover:underline cursor-pointer">
                                            Hapus
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    <x-slot:mobile>
                        @foreach ($pengeluarans as $item)
                            <div wire:key="exp-mob-{{ $item->id }}" class="p-4 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs text-slate-500">{{ $item->tanggal?->translatedFormat('d F Y') }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] bg-slate-100 text-slate-700">{{ $item->kategori }}</span>
                                </div>
                                <p class="font-semibold text-sm text-[#0F172A]">{{ $item->deskripsi }}</p>
                                <div class="flex items-center justify-between pt-1 border-t border-slate-100">
                                    <span class="font-bold text-rose-700 text-sm tabular-nums">{{ Str::rupiah($item->nominal) }}</span>
                                    <div class="flex gap-3 text-xs font-medium">
                                        <button type="button" wire:click="bukaModalEdit({{ $item->id }})" class="text-[#0F172A]">Edit</button>
                                        @if ($bisaHapus)
                                            <button type="button" wire:click="bukaModalHapus({{ $item->id }})" class="text-rose-700">Hapus</button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </x-slot:mobile>
                </x-ui.table>

                @if ($pengeluarans->hasPages())
                    <div class="px-5 py-4 border-t border-slate-200/80">
                        {{ $pengeluarans->links() }}
                    </div>
                @endif
            @endif
        </div>
    </x-ui.card>

    <!-- Modal Form Pengeluaran -->
    <x-ui.modal name="modal-form-pengeluaran" :title="$editingId ? 'Edit Pengeluaran' : 'Catat Pengeluaran'">
        <form wire:submit="simpan" class="space-y-4">
            <x-form.select
                label="Kategori"
                name="kategori"
                wire:model="kategori"
                placeholder="Pilih kategori..."
            >
                @foreach ($daftarKategori as $kat)
                    <option value="{{ $kat }}">{{ $kat }}</option>
                @endforeach
            </x-form.select>

            <x-form.input
                label="Deskripsi"
                name="deskripsi"
                wire:model="deskripsi"
                placeholder="Contoh: Beli kertas label & ongkir kurir"
                required
            />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <x-form.input
                    label="Tanggal"
                    name="tanggal"
                    type="date"
                    wire:model="tanggal"
                    required
                />
                <x-form.input
                    label="Nominal (Rp)"
                    name="nominal"
                    type="number"
                    min="1"
                    wire:model="nominal"
                    class="tabular-nums"
                    required
                />
            </div>

            <x-form.textarea
                label="Catatan (Opsional)"
                name="catatan"
                wire:model="catatan"
                placeholder="Keterangan tambahan"
            />

            <div class="flex justify-end gap-2 pt-2">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'modal-form-pengeluaran')">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled">
                    Simpan
                </x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    <!-- Modal Hapus Pengeluaran -->
    <x-ui.modal name="modal-hapus-pengeluaran" title="Hapus Catatan Pengeluaran">
        <div class="space-y-4">
            <p class="text-sm text-slate-600">Yakin ingin menghapus catatan pengeluaran ini?</p>
            <div class="flex justify-end gap-2">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'modal-hapus-pengeluaran')">
                    Batal
                </x-ui.button>
                <x-ui.button type="button" variant="danger" wire:click="konfirmasiHapus">
                    Hapus
                </x-ui.button>
            </div>
        </div>
    </x-ui.modal>
</div>
