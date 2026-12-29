@php
    use App\Enums\StatusInvoice;
    use Illuminate\Support\Str;
@endphp

<div>
    <x-layout.content-header
        :title="$klien->nama"
        :breadcrumbs="[
            ['label' => 'Beranda', 'url' => route('dashboard')],
            ['label' => 'Klien', 'url' => route('klien.index')],
            ['label' => $klien->nama],
        ]"
    />

    <!-- Profil Ringkas Klien -->
    <div class="mb-6 bg-white rounded-[12px] border border-slate-200/90 border-t-[3px] border-t-[#1D4ED8] shadow-[0_1px_3px_rgba(15,23,42,0.06)] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-start gap-4">
            @if ($klien->logo_path)
                <img src="{{ asset('storage/' . $klien->logo_path) }}" alt="Logo {{ $klien->nama }}" class="w-14 h-14 rounded-[10px] object-contain border border-slate-200 bg-white p-1 shrink-0">
            @else
                <div class="w-14 h-14 rounded-[10px] bg-blue-50 text-[#1D4ED8] border border-blue-200/80 text-lg font-bold flex items-center justify-center shrink-0">
                    {{ strtoupper(substr($klien->nama, 0, 1)) }}
                </div>
            @endif
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-lg font-bold text-[#0F172A]">{{ $klien->nama }}</h2>
                    @if ($klien->perusahaan)
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700">{{ $klien->perusahaan }}</span>
                    @endif
                </div>
                <p class="text-xs text-slate-600">
                    {{ collect([$klien->email, $klien->telepon])->filter()->implode(' • ') ?: 'Belum ada kontak' }}
                </p>
                @if ($klien->alamat)
                    <p class="text-xs text-slate-500">{{ $klien->alamat }}</p>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <x-ui.button :href="route('klien.index')" variant="secondary" size="sm">
                Kembali
            </x-ui.button>
            <x-ui.button :href="route('invoice.buat', ['klien_id' => $klien->id])" size="sm">
                + Buat Invoice Klien Ini
            </x-ui.button>
        </div>
    </div>

    <!-- 4 Info Box Ringkasan -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-5 mb-6">
        <x-ui.info-box
            label="Total Nilai Transaksi"
            :value="Str::rupiah($ringkasan['total_transaksi'])"
            sublabel="Total invoice terbit & lunas"
            tone="navy"
        >
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-slot:icon>
        </x-ui.info-box>

        <x-ui.info-box
            label="Sudah Lunas"
            :value="Str::rupiah($ringkasan['total_lunas'])"
            sublabel="Pembayaran selesai"
            tone="emerald"
        >
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-slot:icon>
        </x-ui.info-box>

        <x-ui.info-box
            label="Sisa Tagihan Berjalan"
            :value="Str::rupiah($ringkasan['sisa_tagihan'])"
            sublabel="Belum dibayar / sisa DP"
            tone="amber"
        >
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-slot:icon>
        </x-ui.info-box>

        <x-ui.info-box
            label="Jumlah Invoice"
            :value="number_format($ringkasan['jumlah_invoice'], 0, ',', '.') . ' Invoice'"
            sublabel="Tidak termasuk batal"
            tone="rose"
        >
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </x-slot:icon>
        </x-ui.info-box>
    </div>

    <!-- Riwayat Invoice Klien -->
    <x-ui.card title="Riwayat Invoice" subtitle="Seluruh invoice yang pernah dibuat untuk klien ini" :padding="false">
        <x-slot:actions>
            <div class="w-44">
                <x-form.select
                    :compact="true"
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
        </x-slot:actions>

        @if ($invoices->isEmpty())
            <x-ui.empty-state
                title="Belum ada invoice"
                description="Belum ada invoice untuk klien ini pada filter yang dipilih."
            >
                <x-slot:action>
                    <x-ui.button :href="route('invoice.buat', ['klien_id' => $klien->id])" size="sm">
                        Buat Invoice Pertama
                    </x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <x-ui.table>
                <x-slot:head>
                    <th class="px-5 py-3.5">Nomor</th>
                    <th class="px-5 py-3.5">Tanggal Terbit</th>
                    <th class="px-5 py-3.5">Jatuh Tempo</th>
                    <th class="px-5 py-3.5 text-right">Total</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </x-slot:head>

                @foreach ($invoices as $invoice)
                    <tr wire:key="detail-inv-{{ $invoice->id }}" class="hover:bg-slate-50/70 transition-colors">
                        <td class="px-5 py-3.5 font-semibold text-[#0F172A] tabular-nums whitespace-nowrap">
                            {{ $invoice->nomor_invoice ?? 'Draf #' . $invoice->id }}
                        </td>
                        <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">
                            {{ $invoice->tanggal_terbit?->translatedFormat('d F Y') ?? '-' }}
                        </td>
                        <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">
                            {{ $invoice->tanggal_jatuh_tempo?->translatedFormat('d F Y') ?? '-' }}
                        </td>
                        <td class="px-5 py-3.5 text-right font-semibold tabular-nums whitespace-nowrap">
                            <div>{{ Str::rupiah($invoice->total) }}</div>
                            @if ($invoice->status === StatusInvoice::BelumDibayar && $invoice->total_dibayar > 0)
                                <div class="text-[11px] font-normal text-amber-700">Sisa: {{ Str::rupiah($invoice->sisaTagihan()) }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <x-ui.badge-status :tone="$invoice->warnaBadgeStatus()" :label="$invoice->labelStatus()" />
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-2 text-xs font-medium">
                                @if (in_array($invoice->status, [StatusInvoice::Draf, StatusInvoice::BelumDibayar], true))
                                    <a href="{{ route('invoice.edit', $invoice) }}" class="text-[#1D4ED8] hover:underline">Edit</a>
                                @endif
                                <a href="{{ route('invoice.pdf', $invoice) }}" class="text-slate-700 hover:underline">PDF</a>
                                @if ($invoice->status === StatusInvoice::Lunas)
                                    <a href="{{ route('invoice.kuitansi', $invoice) }}" class="text-emerald-700 font-semibold hover:underline">Kuitansi</a>
                                @endif
                                @if ($invoice->status !== StatusInvoice::Draf && $invoice->token_publik)
                                    <a href="{{ route('publik.invoice', $invoice->token_publik) }}" target="_blank" rel="noopener noreferrer" class="text-slate-700 hover:underline">Link</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach

                <x-slot:mobile>
                    @foreach ($invoices as $invoice)
                        <div wire:key="detail-inv-mob-{{ $invoice->id }}" class="p-4 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-sm text-[#0F172A] tabular-nums">{{ $invoice->nomor_invoice ?? 'Draf #' . $invoice->id }}</span>
                                <x-ui.badge-status :tone="$invoice->warnaBadgeStatus()" :label="$invoice->labelStatus()" />
                            </div>
                            <div class="flex justify-between text-xs text-slate-600">
                                <span>Tempo: {{ $invoice->tanggal_jatuh_tempo?->translatedFormat('d F Y') ?? '-' }}</span>
                                <span class="font-bold text-[#0F172A] tabular-nums">{{ Str::rupiah($invoice->total) }}</span>
                            </div>
                            <div class="flex flex-wrap gap-3 pt-1 text-xs font-medium border-t border-slate-100">
                                @if (in_array($invoice->status, [StatusInvoice::Draf, StatusInvoice::BelumDibayar], true))
                                    <a href="{{ route('invoice.edit', $invoice) }}" class="text-[#1D4ED8]">Edit</a>
                                @endif
                                <a href="{{ route('invoice.pdf', $invoice) }}" class="text-slate-700">PDF</a>
                                @if ($invoice->status === StatusInvoice::Lunas)
                                    <a href="{{ route('invoice.kuitansi', $invoice) }}" class="text-emerald-700 font-semibold">Kuitansi</a>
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
    </x-ui.card>
</div>
