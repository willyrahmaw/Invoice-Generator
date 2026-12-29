@php
    use App\Enums\StatusSuratJalan;
@endphp

<div>
    <x-layout.content-header
        title="Surat Jalan"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('dashboard')],
            ['label' => 'Surat Jalan'],
        ]"
    />

    <x-ui.card title="Daftar Surat Jalan" subtitle="Kelola pengiriman barang beserta opsi kurir atau pengiriman mandiri" :padding="false">
        <x-slot:actions>
            <x-ui.button :href="route('surat-jalan.buat')" size="sm">
                + Buat Surat Jalan
            </x-ui.button>
        </x-slot:actions>

        <!-- Filter & Pencarian -->
        <div class="p-4 sm:px-5 sm:py-4 border-b border-slate-200/80 bg-slate-50/40 flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="cari"
                    placeholder="Cari nomor surat jalan, klien, ekspedisi, atau resi..."
                    class="w-full rounded-[10px] border border-slate-300 bg-white pl-10 pr-3.5 py-2 text-sm text-[#0F172A] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#1D4ED8]/20 focus:border-[#1D4ED8]"
                >
            </div>
            <div class="sm:w-52">
                <x-form.select
                    wire:model.live="filterStatus"
                    aria-label="Filter status surat jalan"
                    placeholder="Cari status..."
                >
                    <option value="">Semua Status</option>
                    <option value="menunggu_kirim">Menunggu Kirim</option>
                    <option value="dikirim">Dikirim</option>
                    <option value="diterima">Diterima</option>
                </x-form.select>
            </div>
        </div>

        <div wire:loading.flex wire:target="cari,filterStatus" class="p-5">
            <x-ui.skeleton :lines="4" class="w-full" />
        </div>

        <div wire:loading.remove wire:target="cari,filterStatus">
            @if ($suratJalans->isEmpty())
                <x-ui.empty-state
                    title="Belum ada surat jalan"
                    description="Buat surat jalan baru secara mandiri atau tarik item langsung dari invoice yang sudah terbit."
                >
                    <x-slot:action>
                        <x-ui.button :href="route('surat-jalan.buat')" size="sm">
                            Buat Surat Jalan Pertama
                        </x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            @else
                <x-ui.table>
                    <x-slot:head>
                        <th class="px-5 py-3.5">Nomor</th>
                        <th class="px-5 py-3.5">Penerima / Klien</th>
                        <th class="px-5 py-3.5">Tanggal Kirim</th>
                        <th class="px-5 py-3.5">Kurir / Pengiriman</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </x-slot:head>

                    @foreach ($suratJalans as $sj)
                        <tr wire:key="sj-row-{{ $sj->id }}" class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="font-semibold text-[#0F172A] tabular-nums">{{ $sj->nomor_surat_jalan }}</div>
                                @if ($sj->invoice?->nomor_invoice)
                                    <div class="text-[11px] text-slate-500">Ref: {{ $sj->invoice->nomor_invoice }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-medium text-[#0F172A]">{{ $sj->namaKlienTampil() }}</div>
                                <div class="text-xs text-slate-500">{{ $sj->items_count }} item barang</div>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">
                                {{ $sj->tanggal_kirim?->translatedFormat('d F Y') ?? '-' }}
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                @if ($sj->pakai_kurir)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full font-semibold bg-blue-50 text-[#1D4ED8] border border-blue-200">
                                        {{ $sj->nama_ekspedisi ?: 'Pakai Kurir' }}
                                    </span>
                                    @if ($sj->no_resi_plat || $sj->nama_kurir)
                                        <div class="text-slate-500 mt-0.5 tabular-nums">
                                            {{ collect([$sj->nama_kurir, $sj->no_resi_plat])->filter()->implode(' • ') }}
                                        </div>
                                    @endif
                                @else
                                    <span class="text-slate-500">Tanpa Kurir (Ambil / Antar Sendiri)</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-ui.badge-status :tone="$sj->status->warnaBadge()" :label="$sj->status->label()" />
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex flex-wrap items-center justify-end gap-2 text-xs font-medium">
                                    @if ($sj->status === StatusSuratJalan::MenungguKirim)
                                        <button type="button" wire:click="ubahStatus({{ $sj->id }}, 'dikirim')" class="text-[#1D4ED8] hover:underline cursor-pointer">
                                            Tandai Dikirim
                                        </button>
                                    @elseif ($sj->status === StatusSuratJalan::Dikirim)
                                        <button type="button" wire:click="ubahStatus({{ $sj->id }}, 'diterima')" class="text-emerald-700 hover:underline cursor-pointer">
                                            Tandai Diterima
                                        </button>
                                    @endif
                                    <a href="{{ route('surat-jalan.edit', $sj) }}" class="text-[#0F172A] hover:underline">Edit</a>
                                    <a href="{{ route('surat-jalan.pdf', $sj) }}" class="text-slate-700 hover:underline">PDF</a>
                                    <button type="button" wire:click="bukaModalHapus({{ $sj->id }})" class="text-rose-700 hover:underline cursor-pointer">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    <x-slot:mobile>
                        @foreach ($suratJalans as $sj)
                            <div wire:key="sj-mob-{{ $sj->id }}" class="p-4 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-sm text-[#0F172A] tabular-nums">{{ $sj->nomor_surat_jalan }}</span>
                                    <x-ui.badge-status :tone="$sj->status->warnaBadge()" :label="$sj->status->label()" />
                                </div>
                                <div class="text-sm text-slate-700">{{ $sj->namaKlienTampil() }}</div>
                                <div class="text-xs text-slate-500">
                                    {{ $sj->tanggal_kirim?->translatedFormat('d F Y') }} • {{ $sj->pakai_kurir ? ($sj->nama_ekspedisi ?: 'Pakai Kurir') : 'Tanpa Kurir' }}
                                </div>
                                <div class="flex flex-wrap gap-3 pt-1 text-xs font-medium border-t border-slate-100">
                                    <a href="{{ route('surat-jalan.edit', $sj) }}" class="text-[#0F172A]">Edit</a>
                                    <a href="{{ route('surat-jalan.pdf', $sj) }}" class="text-slate-700">PDF</a>
                                    <button type="button" wire:click="bukaModalHapus({{ $sj->id }})" class="text-rose-700">Hapus</button>
                                </div>
                            </div>
                        @endforeach
                    </x-slot:mobile>
                </x-ui.table>

                @if ($suratJalans->hasPages())
                    <div class="px-5 py-4 border-t border-slate-200/80">
                        {{ $suratJalans->links() }}
                    </div>
                @endif
            @endif
        </div>
    </x-ui.card>

    <x-ui.modal name="modal-hapus-sj" title="Hapus Surat Jalan">
        <div class="space-y-4">
            <p class="text-sm text-slate-600">Yakin ingin menghapus surat jalan ini?</p>
            <div class="flex justify-end gap-2">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'modal-hapus-sj')">Batal</x-ui.button>
                <x-ui.button type="button" variant="danger" wire:click="konfirmasiHapus">Hapus</x-ui.button>
            </div>
        </div>
    </x-ui.modal>
</div>
