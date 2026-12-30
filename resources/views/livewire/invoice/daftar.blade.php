@php
    use App\Enums\StatusInvoice;
    use Illuminate\Support\Str;
@endphp

<div>
    <x-layout.content-header
        title="Daftar Invoice"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('dashboard')],
            ['label' => 'Daftar Invoice'],
        ]"
    />

    <x-ui.card :padding="false">
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button type="button" variant="secondary" size="sm" wire:click="eksporCsv">
                    Ekspor Excel / CSV
                </x-ui.button>
                <x-ui.button :href="route('invoice.buat')" size="sm">
                    + Buat Invoice
                </x-ui.button>
            </div>
        </x-slot:actions>

        <!-- Filter & Pencarian -->
        <div class="p-4 sm:p-5 border-b border-slate-200/80 flex flex-col sm:flex-row gap-3">
            <div class="flex-1">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="cari"
                    placeholder="Cari nomor invoice atau nama klien..."
                    class="w-full rounded-[10px] border border-slate-300 bg-white px-3.5 py-2 text-sm text-[#0F172A] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0F172A]/20 focus:border-[#0F172A]"
                >
            </div>
            <div class="sm:w-56">
                <x-form.select
                    wire:model.live="filterStatus"
                    aria-label="Filter status invoice"
                    placeholder="Cari status..."
                >
                    <option value="">Semua Status</option>
                    <option value="draf">Draf</option>
                    <option value="belum_dibayar">Belum Dibayar</option>
                    <option value="terlambat">Terlambat</option>
                    <option value="lunas">Lunas</option>
                    <option value="batal">Batal</option>
                </x-form.select>
            </div>
        </div>

        <div wire:loading.flex wire:target="cari,filterStatus" class="p-5">
            <x-ui.skeleton :lines="4" class="w-full" />
        </div>

        <div wire:loading.remove wire:target="cari,filterStatus">
            @if ($invoices->isEmpty())
                <x-ui.empty-state
                    title="Belum ada invoice"
                    description="Tidak ada invoice yang cocok dengan filter Anda, atau Anda belum membuat invoice."
                >
                    <x-slot:action>
                        <x-ui.button :href="route('invoice.buat')" size="sm">
                            Buat Invoice Pertama
                        </x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            @else
                <x-ui.table>
                    <x-slot:head>
                        <th class="px-5 py-3.5">Nomor</th>
                        <th class="px-5 py-3.5">Klien</th>
                        <th class="px-5 py-3.5">Jatuh Tempo</th>
                        <th class="px-5 py-3.5 text-right">Total</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </x-slot:head>

                    @foreach ($invoices as $invoice)
                        <tr wire:key="inv-row-{{ $invoice->id }}" class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-3.5 font-semibold text-[#0F172A] tabular-nums whitespace-nowrap">
                                {{ $invoice->nomor_invoice ?? 'Draf' }}
                            </td>
                            <td class="px-5 py-3.5">
                                {{ $invoice->namaKlienTampil() }}
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">
                                {{ $invoice->tanggal_jatuh_tempo?->translatedFormat('d F Y') ?? '-' }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-semibold text-[#0F172A] tabular-nums whitespace-nowrap">
                                <div>{{ Str::rupiah($invoice->total) }}</div>
                                @if ($invoice->status === StatusInvoice::BelumDibayar && $invoice->total_dibayar > 0)
                                    <div class="text-[11px] font-normal text-emerald-700">
                                        DP: {{ Str::rupiah($invoice->total_dibayar) }} • Sisa: {{ Str::rupiah($invoice->sisaTagihan()) }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <x-ui.badge-status :tone="$invoice->warnaBadgeStatus()" :label="$invoice->labelStatus()" />
                                    @if ($invoice->status === StatusInvoice::BelumDibayar && $invoice->bukti_transfer_path)
                                        <x-ui.badge-status tone="emerald" label="Ada Bukti" />
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2 text-xs font-medium">
                                    @if ($invoice->status === StatusInvoice::BelumDibayar)
                                        <button
                                            type="button"
                                            wire:click="bukaModalLunas({{ $invoice->id }})"
                                            class="text-emerald-700 hover:underline cursor-pointer"
                                        >
                                            Bayar / Lunas
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="bukaModalIngatkanWa({{ $invoice->id }})"
                                            class="text-emerald-800 hover:underline cursor-pointer"
                                        >
                                            Ingatkan WA
                                        </button>
                                    @elseif ($invoice->status === StatusInvoice::Lunas)
                                        <button
                                            type="button"
                                            wire:click="batalkanLunas({{ $invoice->id }})"
                                            class="text-amber-700 hover:underline cursor-pointer"
                                        >
                                            Batal Lunas
                                        </button>
                                    @endif

                                    @if (in_array($invoice->status, [StatusInvoice::Draf, StatusInvoice::BelumDibayar], true))
                                        <a href="{{ route('invoice.edit', $invoice) }}" class="text-[#0F172A] hover:underline">
                                            Edit
                                        </a>
                                    @endif

                                    <button
                                        type="button"
                                        wire:click="duplikat({{ $invoice->id }})"
                                        class="text-slate-700 hover:underline cursor-pointer"
                                    >
                                        Duplikat
                                    </button>

                                    <a href="{{ route('invoice.pdf', $invoice) }}" class="text-slate-700 hover:underline">
                                        PDF
                                    </a>

                                    @if ($invoice->status === StatusInvoice::Lunas)
                                        <a href="{{ route('invoice.kuitansi', $invoice) }}" class="text-emerald-700 font-semibold hover:underline">
                                            Kuitansi
                                        </a>
                                    @endif

                                    @if (! in_array($invoice->status, [StatusInvoice::Draf, StatusInvoice::Batal], true))
                                        <a href="{{ route('invoice.surat-jalan', $invoice) }}" class="text-slate-700 hover:underline">
                                            Surat Jalan
                                        </a>
                                    @endif

                                    @if ($invoice->status !== StatusInvoice::Draf && $invoice->token_publik)
                                        <button
                                            type="button"
                                            wire:click="bukaModalBagikan({{ $invoice->id }})"
                                            class="text-[#0F172A] hover:underline cursor-pointer"
                                        >
                                            Bagikan
                                        </button>
                                    @endif

                                    @if ($invoice->status === StatusInvoice::BelumDibayar)
                                        <button
                                            type="button"
                                            wire:click="bukaModalBatal({{ $invoice->id }})"
                                            class="text-rose-700 hover:underline cursor-pointer"
                                        >
                                            Batalkan
                                        </button>
                                    @elseif ($invoice->status === StatusInvoice::Draf)
                                        <button
                                            type="button"
                                            wire:click="bukaModalHapus({{ $invoice->id }})"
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
                        @foreach ($invoices as $invoice)
                            <div wire:key="inv-mob-{{ $invoice->id }}" class="p-4 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-sm text-[#0F172A] tabular-nums">
                                        {{ $invoice->nomor_invoice ?? 'Draf' }}
                                    </span>
                                    <x-ui.badge-status :tone="$invoice->warnaBadgeStatus()" :label="$invoice->labelStatus()" />
                                </div>
                                <p class="text-sm text-slate-700">{{ $invoice->namaKlienTampil() }}</p>
                                <div class="flex items-center justify-between text-xs text-slate-500">
                                    <span>Jatuh tempo: {{ $invoice->tanggal_jatuh_tempo?->translatedFormat('d F Y') ?? '-' }}</span>
                                    <span class="font-bold text-sm text-[#0F172A] tabular-nums">{{ Str::rupiah($invoice->total) }}</span>
                                </div>
                                <div class="flex flex-wrap gap-3 pt-1 text-xs font-medium border-t border-slate-100">
                                    @if ($invoice->status === StatusInvoice::BelumDibayar)
                                        <button type="button" wire:click="bukaModalLunas({{ $invoice->id }})" class="text-emerald-700">Bayar / Lunas</button>
                                        <button type="button" wire:click="bukaModalIngatkanWa({{ $invoice->id }})" class="text-emerald-800">Ingatkan WA</button>
                                    @elseif ($invoice->status === StatusInvoice::Lunas)
                                        <button type="button" wire:click="batalkanLunas({{ $invoice->id }})" class="text-amber-700">Batal Lunas</button>
                                    @endif
                                    @if (in_array($invoice->status, [StatusInvoice::Draf, StatusInvoice::BelumDibayar], true))
                                        <a href="{{ route('invoice.edit', $invoice) }}" class="text-[#0F172A]">Edit</a>
                                    @endif
                                    <button type="button" wire:click="duplikat({{ $invoice->id }})" class="text-slate-700">Duplikat</button>
                                    <a href="{{ route('invoice.pdf', $invoice) }}" class="text-slate-700">PDF</a>
                                    @if ($invoice->status === StatusInvoice::Lunas)
                                        <a href="{{ route('invoice.kuitansi', $invoice) }}" class="text-emerald-700 font-semibold">Kuitansi</a>
                                    @endif
                                    @if (! in_array($invoice->status, [StatusInvoice::Draf, StatusInvoice::Batal], true))
                                        <a href="{{ route('invoice.surat-jalan', $invoice) }}" class="text-slate-700">Surat Jalan</a>
                                    @endif
                                    @if ($invoice->status !== StatusInvoice::Draf && $invoice->token_publik)
                                        <button type="button" wire:click="bukaModalBagikan({{ $invoice->id }})" class="text-[#0F172A]">Bagikan</button>
                                    @endif
                                    @if ($invoice->status === StatusInvoice::BelumDibayar)
                                        <button type="button" wire:click="bukaModalBatal({{ $invoice->id }})" class="text-rose-700">Batalkan</button>
                                    @elseif ($invoice->status === StatusInvoice::Draf)
                                        <button type="button" wire:click="bukaModalHapus({{ $invoice->id }})" class="text-rose-700">Hapus</button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </x-slot:mobile>
                </x-ui.table>

                @if ($invoices->hasPages())
                    <div class="px-5 py-4 border-t border-slate-200/80">
                        {{ $invoices->links() }}
                    </div>
                @endif
            @endif
        </div>
    </x-ui.card>

    <!-- Modal Catat Pembayaran / Tandai Lunas -->
    <x-ui.modal name="modal-tandai-lunas" title="Catat Pembayaran / Tandai Lunas">
        <form wire:submit="konfirmasiLunas" class="space-y-4">
            <div class="p-3 rounded-[10px] bg-slate-50 border border-slate-200 text-xs space-y-1 tabular-nums">
                <div class="flex justify-between">
                    <span class="text-slate-600">Total Tagihan</span>
                    <span class="font-semibold text-[#0F172A]">{{ Str::rupiah($totalInvoiceModal) }}</span>
                </div>
                @if ($sudahDibayarModal > 0)
                    <div class="flex justify-between text-emerald-700">
                        <span>Sudah Dibayar (DP/Cicilan)</span>
                        <span class="font-semibold">{{ Str::rupiah($sudahDibayarModal) }}</span>
                    </div>
                @endif
                <div class="flex justify-between pt-1 border-t border-slate-200 font-bold text-[#0F172A]">
                    <span>Sisa Tagihan</span>
                    <span>{{ Str::rupiah(max(0, $totalInvoiceModal - $sudahDibayarModal)) }}</span>
                </div>
            </div>

            @if ($buktiTransferUrl)
                <div class="p-3 rounded-[10px] bg-emerald-50 border border-emerald-200 space-y-2">
                    <p class="text-xs font-semibold text-emerald-900">Bukti Transfer dari Klien:</p>
                    <a href="{{ $buktiTransferUrl }}" target="_blank" rel="noopener noreferrer" class="block">
                        <img src="{{ $buktiTransferUrl }}" alt="Bukti transfer" class="max-h-40 rounded-[8px] border border-emerald-200 bg-white object-contain">
                    </a>
                    @if ($buktiTransferCatatan)
                        <p class="text-xs text-emerald-800">Catatan: {{ $buktiTransferCatatan }}</p>
                    @endif
                </div>
            @endif

            @php $sisaTagihanModal = max(0, $totalInvoiceModal - $sudahDibayarModal); @endphp
            @if ($sisaTagihanModal > 0)
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="text-[11px] font-medium text-slate-500 mr-1">Isi cepat:</span>
                    <button
                        type="button"
                        wire:click="$set('jumlahBayar', {{ (int) round($sisaTagihanModal * 0.3) }}); $set('catatanBayar', 'DP 30%')"
                        class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 cursor-pointer"
                    >
                        DP 30%
                    </button>
                    <button
                        type="button"
                        wire:click="$set('jumlahBayar', {{ (int) round($sisaTagihanModal * 0.5) }}); $set('catatanBayar', 'DP 50%')"
                        class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-50 text-[#1D4ED8] hover:bg-blue-100 cursor-pointer"
                    >
                        DP 50%
                    </button>
                    <button
                        type="button"
                        wire:click="$set('jumlahBayar', {{ $sisaTagihanModal }}); $set('catatanBayar', {{ $sudahDibayarModal > 0 ? "'Pelunasan'" : "''" }})"
                        class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 hover:bg-emerald-100 cursor-pointer"
                    >
                        Lunasi Sisa
                    </button>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <x-form.input
                    label="Jumlah Pembayaran (Rp)"
                    name="jumlahBayar"
                    type="number"
                    min="1"
                    wire:model="jumlahBayar"
                    class="tabular-nums"
                    required
                />
                <x-form.input
                    label="Tanggal Bayar"
                    name="tanggalBayar"
                    type="date"
                    wire:model="tanggalBayar"
                    required
                />
            </div>

            <x-form.input
                label="Catatan Pembayaran (Opsional)"
                name="catatanBayar"
                wire:model="catatanBayar"
                placeholder="Contoh: DP 50% / Pelunasan"
            />

            <div class="flex justify-end gap-2 pt-2">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'modal-tandai-lunas')">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit">
                    Simpan Pembayaran
                </x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    <!-- Modal Pengingat WhatsApp Manual -->
    <x-ui.modal name="modal-ingatkan-wa" title="Ingatkan via WhatsApp ({{ $waNomorInvoice }})">
        <div class="space-y-4">
            <p class="text-xs text-slate-600">
                Pesan akan dikirim langsung dari akun WhatsApp Anda sendiri.
                @if ($waNomor)
                    Tujuan: <strong class="tabular-nums">+{{ $waNomor }}</strong>
                @else
                    Nomor HP klien belum diisi; Anda bisa memilih kontak langsung saat WhatsApp terbuka.
                @endif
            </p>

            <x-form.textarea
                label="Pesan Pengingat"
                name="waPesan"
                wire:model="waPesan"
                rows="4"
            />

            <div class="flex justify-end gap-2 pt-1">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'modal-ingatkan-wa')">
                    Tutup
                </x-ui.button>
                <a
                    href="https://wa.me/{{ $waNomor }}?text={{ urlencode($waPesan) }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-[10px] bg-emerald-600 text-white text-sm font-medium hover:bg-emerald-700"
                >
                    Buka WhatsApp &amp; Kirim
                </a>
            </div>
        </div>
    </x-ui.modal>

    <!-- Modal Batalkan Invoice -->
    <x-ui.modal name="modal-batal-invoice" title="Batalkan Invoice">
        <div class="space-y-4">
            <p class="text-sm text-slate-600">
                Invoice yang dibatalkan tidak akan masuk dalam hitungan pendapatan atau tagihan. Lanjutkan?
            </p>
            <div class="flex justify-end gap-2">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'modal-batal-invoice')">
                    Tutup
                </x-ui.button>
                <x-ui.button type="button" variant="danger" wire:click="konfirmasiBatal">
                    Ya, Batalkan Invoice
                </x-ui.button>
            </div>
        </div>
    </x-ui.modal>

    <!-- Modal Hapus Draf -->
    <x-ui.modal name="modal-hapus-draf" title="Hapus Draf Invoice">
        <div class="space-y-4">
            <p class="text-sm text-slate-600">
                Draf yang dihapus tidak dapat dikembalikan. Yakin ingin menghapus draf ini?
            </p>
            <div class="flex justify-end gap-2">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'modal-hapus-draf')">
                    Batal
                </x-ui.button>
                <x-ui.button type="button" variant="danger" wire:click="konfirmasiHapus">
                    Hapus Permanen
                </x-ui.button>
            </div>
        </div>
    </x-ui.modal>

    <!-- Modal Bagikan Link -->
    <x-ui.modal name="modal-bagikan-invoice" title="Bagikan Invoice {{ $shareNomor }}">
        <div class="space-y-4" x-data="{ disalin: false }">
            <div class="flex items-center justify-between p-3 rounded-[10px] bg-slate-50 border border-slate-200">
                <div>
                    <p class="text-sm font-medium text-[#0F172A]">Status Tautan Publik</p>
                    <p class="text-xs text-slate-500">
                        {{ $sharePublikAktif ? 'Klien dapat membuka dan mengunduh invoice.' : 'Tautan sedang dimatikan.' }}
                    </p>
                </div>
                <button
                    type="button"
                    wire:click="togglePublik"
                    class="px-3 py-1.5 rounded-[8px] text-xs font-semibold border cursor-pointer {{ $sharePublikAktif ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-slate-200 text-slate-700 border-slate-300' }}"
                >
                    {{ $sharePublikAktif ? 'Aktif' : 'Nonaktif' }}
                </button>
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-medium text-slate-600">Tautan Invoice</label>
                <div class="flex gap-2">
                    <input
                        x-ref="shareInput"
                        type="text"
                        readonly
                        value="{{ $shareUrl }}"
                        class="flex-1 rounded-[10px] border border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-700"
                    >
                    <x-ui.button
                        type="button"
                        variant="secondary"
                        size="sm"
                        x-on:click="if (window.salinTeks($refs.shareInput.value)) { disalin = true; setTimeout(() => disalin = false, 2000); }"
                    >
                        <span x-show="!disalin">Salin</span>
                        <span x-show="disalin" x-cloak class="text-emerald-700">Tersalin!</span>
                    </x-ui.button>
                </div>
            </div>

            <div class="space-y-1.5" x-data="{ disalinPesan: false }">
                <div class="flex items-center justify-between">
                    <label class="block text-xs font-medium text-slate-600">Pesan WhatsApp (Bisa Diedit)</label>
                    <button
                        type="button"
                        x-on:click="if (window.salinTeks($refs.sharePesanInput.value)) { disalinPesan = true; setTimeout(() => disalinPesan = false, 2000); }"
                        class="text-[11px] font-semibold text-[#1D4ED8] hover:underline cursor-pointer"
                    >
                        <span x-show="!disalinPesan">Salin Pesan</span>
                        <span x-show="disalinPesan" x-cloak class="text-emerald-700">Pesan Tersalin!</span>
                    </button>
                </div>
                <textarea
                    x-ref="sharePesanInput"
                    wire:model.live="sharePesanWa"
                    rows="3"
                    class="w-full rounded-[10px] border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700 focus:border-[#0F172A] focus:outline-none"
                ></textarea>
            </div>

            <div class="flex flex-col sm:flex-row justify-end gap-2 pt-2">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'modal-bagikan-invoice')">
                    Tutup
                </x-ui.button>
                <a
                    href="https://wa.me/{{ $shareWaNomor }}?text={{ urlencode($sharePesanWa) }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-[10px] bg-emerald-600 text-white text-sm font-medium hover:bg-emerald-700"
                >
                    Kirim via WhatsApp
                </a>
            </div>
        </div>
    </x-ui.modal>
</div>
