@php
    use App\Enums\StatusPenawaran;
    use Illuminate\Support\Str;
@endphp

<div>
    <x-layout.content-header
        title="Penawaran Harga"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('dashboard')],
            ['label' => 'Penawaran Harga'],
        ]"
    />

    <x-ui.card title="Daftar Penawaran Harga" subtitle="Buat estimasi untuk klien dan ubah menjadi invoice resmi dengan 1 klik" :padding="false">
        <x-slot:actions>
            <x-ui.button :href="route('penawaran.buat')" size="sm">
                + Buat Penawaran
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
                    placeholder="Cari nomor penawaran atau nama klien..."
                    class="w-full rounded-[10px] border border-slate-300 bg-white pl-10 pr-3.5 py-2 text-sm text-[#0F172A] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#1D4ED8]/20 focus:border-[#1D4ED8]"
                >
            </div>
            <div class="sm:w-52">
                <x-form.select
                    wire:model.live="filterStatus"
                    aria-label="Filter status penawaran"
                    placeholder="Cari status..."
                >
                    <option value="">Semua Status</option>
                    <option value="draf">Draf</option>
                    <option value="terkirim">Terkirim</option>
                    <option value="disetujui">Disetujui</option>
                    <option value="kedaluwarsa">Kedaluwarsa</option>
                    <option value="ditolak">Ditolak</option>
                </x-form.select>
            </div>
        </div>

        <div wire:loading.flex wire:target="cari,filterStatus" class="p-5">
            <x-ui.skeleton :lines="4" class="w-full" />
        </div>

        <div wire:loading.remove wire:target="cari,filterStatus">
            @if ($penawarans->isEmpty())
                <x-ui.empty-state
                    title="Belum ada penawaran harga"
                    description="Buat penawaran harga sebelum deal dengan klien, lalu konversi ke invoice dengan 1 klik."
                >
                    <x-slot:action>
                        <x-ui.button :href="route('penawaran.buat')" size="sm">
                            Buat Penawaran Pertama
                        </x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            @else
                <x-ui.table>
                    <x-slot:head>
                        <th class="px-5 py-3.5">Nomor</th>
                        <th class="px-5 py-3.5">Klien</th>
                        <th class="px-5 py-3.5">Berlaku Hingga</th>
                        <th class="px-5 py-3.5 text-right">Total</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </x-slot:head>

                    @foreach ($penawarans as $penawaran)
                        <tr wire:key="quo-row-{{ $penawaran->id }}" class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-3.5 font-semibold text-[#0F172A] tabular-nums whitespace-nowrap">
                                {{ $penawaran->nomor_penawaran ?? 'Draf' }}
                            </td>
                            <td class="px-5 py-3.5">
                                {{ $penawaran->namaKlienTampil() }}
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">
                                {{ $penawaran->berlaku_hingga?->translatedFormat('d F Y') ?? '-' }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-semibold text-[#0F172A] tabular-nums whitespace-nowrap">
                                {{ Str::rupiah($penawaran->total) }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-ui.badge-status :tone="$penawaran->warnaBadgeStatus()" :label="$penawaran->labelStatus()" />
                                @if ($penawaran->catatan_klien)
                                    <p class="text-[11px] text-slate-500 mt-1 max-w-[180px] truncate" title="{{ $penawaran->catatan_klien }}">
                                        "{{ $penawaran->catatan_klien }}"
                                    </p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex flex-wrap items-center justify-end gap-2 text-xs font-medium">
                                    @if ($penawaran->invoice_id)
                                        <a href="{{ route('invoice.edit', $penawaran->invoice_id) }}" class="px-2.5 py-1 rounded-[8px] bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100">
                                            Lihat Invoice
                                        </a>
                                    @elseif ($penawaran->status !== StatusPenawaran::Ditolak)
                                        <button
                                            type="button"
                                            wire:click="jadikanInvoice({{ $penawaran->id }})"
                                            class="px-2.5 py-1 rounded-[8px] bg-blue-50 text-[#1D4ED8] border border-blue-200 hover:bg-blue-100 font-semibold cursor-pointer"
                                        >
                                            Jadikan Invoice
                                        </button>
                                    @endif

                                    @if (! $penawaran->invoice_id && in_array($penawaran->status, [StatusPenawaran::Draf, StatusPenawaran::Terkirim], true))
                                        <a href="{{ route('penawaran.edit', $penawaran) }}" class="text-[#0F172A] hover:underline">
                                            Edit
                                        </a>
                                    @endif

                                    <a href="{{ route('penawaran.pdf', $penawaran) }}" class="text-slate-700 hover:underline">
                                        PDF
                                    </a>

                                    @if ($penawaran->status !== StatusPenawaran::Draf && $penawaran->token_publik)
                                        <button
                                            type="button"
                                            wire:click="bukaModalBagikan({{ $penawaran->id }})"
                                            class="text-[#1D4ED8] hover:underline cursor-pointer"
                                        >
                                            Bagikan
                                        </button>
                                    @endif

                                    @if ($penawaran->status === StatusPenawaran::Terkirim && ! $penawaran->invoice_id)
                                        <button
                                            type="button"
                                            wire:click="tandaiDitolak({{ $penawaran->id }})"
                                            class="text-rose-700 hover:underline cursor-pointer"
                                        >
                                            Tolak
                                        </button>
                                    @elseif ($penawaran->status === StatusPenawaran::Draf)
                                        <button
                                            type="button"
                                            wire:click="bukaModalHapus({{ $penawaran->id }})"
                                            class="text-rose-700 hover:underline cursor-pointer"
                                        >
                                            Hapus
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    <x-slot:mobile>
                        @foreach ($penawarans as $penawaran)
                            <div wire:key="quo-mob-{{ $penawaran->id }}" class="p-4 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-sm text-[#0F172A] tabular-nums">{{ $penawaran->nomor_penawaran ?? 'Draf' }}</span>
                                    <x-ui.badge-status :tone="$penawaran->warnaBadgeStatus()" :label="$penawaran->labelStatus()" />
                                </div>
                                <div class="text-sm text-slate-700">{{ $penawaran->namaKlienTampil() }}</div>
                                <div class="flex justify-between text-xs text-slate-500">
                                    <span>Berlaku s/d: {{ $penawaran->berlaku_hingga?->translatedFormat('d F Y') ?? '-' }}</span>
                                    <span class="font-semibold text-[#0F172A] tabular-nums">{{ Str::rupiah($penawaran->total) }}</span>
                                </div>
                                <div class="flex flex-wrap gap-3 pt-1 text-xs font-medium border-t border-slate-100">
                                    @if ($penawaran->invoice_id)
                                        <a href="{{ route('invoice.edit', $penawaran->invoice_id) }}" class="text-emerald-700 font-semibold">Lihat Invoice</a>
                                    @elseif ($penawaran->status !== StatusPenawaran::Ditolak)
                                        <button type="button" wire:click="jadikanInvoice({{ $penawaran->id }})" class="text-[#1D4ED8] font-semibold">Jadikan Invoice</button>
                                    @endif
                                    <a href="{{ route('penawaran.pdf', $penawaran) }}" class="text-slate-700">PDF</a>
                                    @if ($penawaran->status !== StatusPenawaran::Draf && $penawaran->token_publik)
                                        <button type="button" wire:click="bukaModalBagikan({{ $penawaran->id }})" class="text-[#0F172A]">Bagikan</button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </x-slot:mobile>
                </x-ui.table>

                @if ($penawarans->hasPages())
                    <div class="px-5 py-4 border-t border-slate-200/80">
                        {{ $penawarans->links() }}
                    </div>
                @endif
            @endif
        </div>
    </x-ui.card>

    <!-- Modal Bagikan Link Penawaran -->
    <x-ui.modal name="modal-bagikan-penawaran" title="Bagikan Link Penawaran">
        <div class="space-y-4" x-data="{ salin: false }">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Link Publik Penawaran</label>
                <div class="flex gap-2">
                    <input
                        x-ref="shareInput"
                        type="text"
                        readonly
                        value="{{ $linkPublik }}"
                        class="flex-1 rounded-[10px] border border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-700"
                    >
                    <x-ui.button
                        type="button"
                        size="sm"
                        x-on:click="if (window.salinTeks($refs.shareInput.value)) { salin = true; setTimeout(() => salin = false, 2000); }"
                    >
                        <span x-show="!salin">Salin</span>
                        <span x-show="salin" x-cloak>Tersalin!</span>
                    </x-ui.button>
                </div>
            </div>

            <div class="flex items-center justify-between p-3 rounded-[10px] bg-slate-50 border border-slate-200/80">
                <div>
                    <p class="text-sm font-medium text-[#0F172A]">Status Link Publik</p>
                    <p class="text-xs text-slate-500">{{ $publikAktif ? 'Klien dapat membuka dan mengunduh PDF penawaran.' : 'Link publik sedang dimatikan.' }}</p>
                </div>
                <x-ui.button type="button" variant="secondary" size="sm" wire:click="togglePublikAktif">
                    {{ $publikAktif ? 'Nonaktifkan' : 'Aktifkan' }}
                </x-ui.button>
            </div>
        </div>
    </x-ui.modal>

    <!-- Modal Hapus Draf Penawaran -->
    <x-ui.modal name="modal-hapus-penawaran" title="Hapus Draf Penawaran">
        <div class="space-y-4">
            <p class="text-sm text-slate-600">Yakin ingin menghapus draf penawaran ini? Tindakan ini tidak dapat dibatalkan.</p>
            <div class="flex justify-end gap-2">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'modal-hapus-penawaran')">
                    Batal
                </x-ui.button>
                <x-ui.button type="button" variant="danger" wire:click="konfirmasiHapus">
                    Hapus Draf
                </x-ui.button>
            </div>
        </div>
    </x-ui.modal>
</div>
