<?php

namespace App\Livewire\Invoice;

use App\Enums\StatusInvoice;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Daftar Invoice')]
class Daftar extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $cari = '';

    #[Url(as: 'status')]
    public string $filterStatus = '';

    public ?int $selectedInvoiceId = null;

    public string $tanggalBayar = '';

    public string|int $jumlahBayar = 0;

    public string $catatanBayar = '';

    public int $totalInvoiceModal = 0;

    public int $sudahDibayarModal = 0;

    public ?string $buktiTransferUrl = null;

    public ?string $buktiTransferCatatan = null;

    public string $waNomor = '';

    public string $waPesan = '';

    public string $waNomorInvoice = '';

    public string $shareUrl = '';

    public string $shareNomor = '';

    public string $sharePesanWa = '';

    public string $shareWaNomor = '';

    public bool $sharePublikAktif = true;

    public function updatedCari(): void
    {
        $this->resetPage();
    }

    public function updatedFilterStatus(): void
    {
        $this->resetPage();
    }

    public function duplikat(int $id): void
    {
        $asal = $this->cariInvoiceMilikSendiri($id);
        $asal->load('items');

        $drafBaru = Invoice::create([
            'usaha_id' => $asal->usaha_id,
            'klien_id' => $asal->klien_id,
            'nomor_invoice' => null,
            'status' => StatusInvoice::Draf,
            'tanggal_terbit' => now()->toDateString(),
            'tanggal_jatuh_tempo' => now()->addDays(14)->toDateString(),
            'tipe_diskon' => $asal->tipe_diskon,
            'nilai_diskon' => $asal->nilai_diskon,
            'tarif_pajak' => $asal->tarif_pajak,
            'subtotal' => $asal->subtotal,
            'jumlah_diskon' => $asal->jumlah_diskon,
            'jumlah_pajak' => $asal->jumlah_pajak,
            'total' => $asal->total,
            'catatan' => $asal->catatan,
            'ttd_path' => $asal->ttd_path,
            'template_invoice' => $asal->template_invoice,
        ]);

        foreach ($asal->items as $item) {
            $drafBaru->items()->create([
                'deskripsi' => $item->deskripsi,
                'jumlah' => $item->jumlah,
                'satuan' => $item->satuan,
                'harga_satuan' => $item->harga_satuan,
                'subtotal' => $item->subtotal,
                'urutan' => $item->urutan,
            ]);
        }

        session()->flash('toast', ['type' => 'success', 'message' => 'Invoice berhasil diduplikasi sebagai Draf baru.']);
        $this->redirectRoute('invoice.edit', $drafBaru, navigate: false);
    }

    public function bukaModalLunas(int $id): void
    {
        $invoice = $this->cariInvoiceMilikSendiri($id);

        if ($invoice->status !== StatusInvoice::BelumDibayar) {
            $this->dispatch('toast', type: 'error', message: 'Hanya invoice Belum Dibayar yang dapat ditandai lunas.');

            return;
        }

        $this->selectedInvoiceId = $invoice->id;
        $this->tanggalBayar = now()->toDateString();
        $this->totalInvoiceModal = $invoice->total;
        $this->sudahDibayarModal = $invoice->total_dibayar;
        $this->jumlahBayar = $invoice->sisaTagihan();
        $this->catatanBayar = '';
        $this->buktiTransferUrl = $invoice->bukti_transfer_path ? asset('storage/'.$invoice->bukti_transfer_path) : null;
        $this->buktiTransferCatatan = $invoice->bukti_transfer_catatan;
        $this->dispatch('open-modal', 'modal-tandai-lunas');
    }

    public function konfirmasiLunas(): void
    {
        $invoice = $this->cariInvoiceMilikSendiri((int) $this->selectedInvoiceId);

        if ($invoice->status !== StatusInvoice::BelumDibayar) {
            $this->dispatch('toast', type: 'error', message: 'Status invoice tidak valid untuk dicatat pembayarannya.');

            return;
        }

        $sisa = $invoice->sisaTagihan();

        $validated = $this->validate([
            'tanggalBayar' => ['required', 'date'],
            'jumlahBayar' => ['required', 'integer', 'min:1', 'max:'.max(1, $sisa)],
            'catatanBayar' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggalBayar.required' => 'Tanggal bayar wajib diisi.',
            'jumlahBayar.min' => 'Jumlah pembayaran minimal Rp 1.',
            'jumlahBayar.max' => 'Jumlah pembayaran tidak boleh melebihi sisa tagihan.',
        ]);

        $nominal = (int) $validated['jumlahBayar'];

        $invoice = \Illuminate\Support\Facades\DB::transaction(function () use ($invoice, $nominal, $validated): Invoice {
            /** @var Invoice $locked */
            $locked = Invoice::lockForUpdate()->findOrFail($invoice->id);

            if ($locked->status !== StatusInvoice::BelumDibayar) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'jumlahBayar' => 'Status invoice sudah berubah dan tidak dapat dicatat pembayarannya.',
                ]);
            }

            if ($nominal > $locked->sisaTagihan()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'jumlahBayar' => 'Jumlah pembayaran tidak boleh melebihi sisa tagihan.',
                ]);
            }

            $locked->pembayarans()->create([
                'jumlah' => $nominal,
                'tanggal_bayar' => $validated['tanggalBayar'],
                'catatan' => $validated['catatanBayar'] ?: null,
            ]);

            $totalDibayarBaru = $locked->total_dibayar + $nominal;
            $lunas = $totalDibayarBaru >= $locked->total;

            $locked->update([
                'total_dibayar' => $totalDibayarBaru,
                'status' => $lunas ? StatusInvoice::Lunas : StatusInvoice::BelumDibayar,
                'tanggal_bayar' => $lunas ? $validated['tanggalBayar'] : $locked->tanggal_bayar,
            ]);

            return $locked->fresh();
        });

        $lunas = $invoice->status === StatusInvoice::Lunas;

        $this->dispatch('close-modal', 'modal-tandai-lunas');

        if ($lunas) {
            $this->dispatch('toast', type: 'success', message: "Invoice {$invoice->nomor_invoice} ditandai lunas.");
        } else {
            $sisaBaru = 'Rp '.number_format($invoice->sisaTagihan(), 0, ',', '.');
            $this->dispatch('toast', type: 'success', message: "Pembayaran DP/cicilan dicatat. Sisa tagihan: {$sisaBaru}.");
        }
    }

    public function batalkanLunas(int $id): void
    {
        $invoice = $this->cariInvoiceMilikSendiri($id);

        if ($invoice->status !== StatusInvoice::Lunas) {
            $this->dispatch('toast', type: 'error', message: 'Invoice ini belum berstatus Lunas.');

            return;
        }

        $invoice->pembayarans()->delete();
        $invoice->update([
            'status' => StatusInvoice::BelumDibayar,
            'tanggal_bayar' => null,
            'total_dibayar' => 0,
        ]);

        $this->dispatch('toast', type: 'success', message: "Status lunas {$invoice->nomor_invoice} dibatalkan.");
    }

    public function bukaModalIngatkanWa(int $id): void
    {
        $invoice = $this->cariInvoiceMilikSendiri($id);
        $invoice->load('klien');

        if ($invoice->status !== StatusInvoice::BelumDibayar) {
            $this->dispatch('toast', type: 'warning', message: 'Pengingat hanya untuk invoice yang belum dibayar.');

            return;
        }

        $telepon = $invoice->snapshot_klien['telepon'] ?? $invoice->klien?->telepon ?? '';
        $digits = preg_replace('/\D+/', '', (string) $telepon) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        $sapaan = $invoice->sapaanKlien();
        $namaKlien = $invoice->namaKlienTampil();
        $sisaRp = 'Rp '.number_format($invoice->sisaTagihan(), 0, ',', '.');
        $jatuhTempo = $invoice->tanggal_jatuh_tempo?->translatedFormat('d F Y') ?? '-';
        $link = ($invoice->publik_aktif && $invoice->token_publik)
            ? route('publik.invoice', $invoice->token_publik)
            : '';

        if ($invoice->isTerlambat()) {
            $pesan = "Halo {$sapaan} {$namaKlien}, kami ingin mengingatkan bahwa invoice {$invoice->nomor_invoice} dengan sisa tagihan {$sisaRp} telah melewati tanggal jatuh tempo ({$jatuhTempo}).";
        } else {
            $pesan = "Halo {$sapaan} {$namaKlien}, sekadar pengingat ramah untuk invoice {$invoice->nomor_invoice} senilai {$sisaRp} dengan jatuh tempo pada {$jatuhTempo}.";
        }

        if ($link !== '') {
            $pesan .= " Detail & unduh PDF: {$link}";
        }

        $this->waNomor = $digits;
        $this->waNomorInvoice = $invoice->nomor_invoice ?? '';
        $this->waPesan = $pesan;
        $this->dispatch('open-modal', 'modal-ingatkan-wa');
    }

    public function bukaModalBatal(int $id): void
    {
        $invoice = $this->cariInvoiceMilikSendiri($id);

        if ($invoice->status !== StatusInvoice::BelumDibayar) {
            $this->dispatch('toast', type: 'error', message: 'Hanya invoice terbit yang belum dibayar yang dapat dibatalkan.');

            return;
        }

        $this->selectedInvoiceId = $invoice->id;
        $this->dispatch('open-modal', 'modal-batal-invoice');
    }

    public function konfirmasiBatal(): void
    {
        $invoice = $this->cariInvoiceMilikSendiri((int) $this->selectedInvoiceId);

        if ($invoice->status !== StatusInvoice::BelumDibayar) {
            $this->dispatch('toast', type: 'error', message: 'Invoice tidak dapat dibatalkan.');

            return;
        }

        $invoice->update([
            'status' => StatusInvoice::Batal,
        ]);

        $this->dispatch('close-modal', 'modal-batal-invoice');
        $this->dispatch('toast', type: 'success', message: "Invoice {$invoice->nomor_invoice} telah dibatalkan.");
    }

    public function bukaModalHapus(int $id): void
    {
        $invoice = $this->cariInvoiceMilikSendiri($id);
        $this->authorize('delete', $invoice);

        $this->selectedInvoiceId = $invoice->id;
        $this->dispatch('open-modal', 'modal-hapus-draf');
    }

    public function konfirmasiHapus(): void
    {
        $invoice = $this->cariInvoiceMilikSendiri((int) $this->selectedInvoiceId);
        $this->authorize('delete', $invoice);

        $invoice->delete();

        $this->dispatch('close-modal', 'modal-hapus-draf');
        $this->dispatch('toast', type: 'success', message: 'Draf invoice berhasil dihapus.');
    }

    public function bukaModalBagikan(int $id): void
    {
        $invoice = $this->cariInvoiceMilikSendiri($id);

        if ($invoice->status === StatusInvoice::Draf || ! $invoice->token_publik) {
            $this->dispatch('toast', type: 'warning', message: 'Draf tidak dapat dibagikan. Terbitkan invoice terlebih dahulu.');

            return;
        }

        $invoice->load('klien');

        $telepon = $invoice->snapshot_klien['telepon'] ?? $invoice->klien?->telepon ?? '';
        $digits = preg_replace('/\D+/', '', (string) $telepon) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        $this->selectedInvoiceId = $invoice->id;
        $this->shareUrl = route('publik.invoice', $invoice->token_publik);
        $this->shareNomor = $invoice->nomor_invoice ?? '';
        $this->sharePublikAktif = $invoice->publik_aktif;
        $this->shareWaNomor = $digits;

        $sapaan = $invoice->sapaanKlien();
        $namaKlien = $invoice->namaKlienTampil();
        $total = 'Rp '.number_format($invoice->total, 0, ',', '.');
        $this->sharePesanWa = "Halo {$sapaan} {$namaKlien}, berikut invoice {$this->shareNomor} senilai {$total}. Anda dapat melihat dan mengunduh PDF melalui tautan ini: {$this->shareUrl}";

        $this->dispatch('open-modal', 'modal-bagikan-invoice');
    }

    public function togglePublik(): void
    {
        $invoice = $this->cariInvoiceMilikSendiri((int) $this->selectedInvoiceId);

        if ($invoice->status === StatusInvoice::Draf) {
            return;
        }

        $invoice->update([
            'publik_aktif' => ! $invoice->publik_aktif,
        ]);

        $this->sharePublikAktif = $invoice->publik_aktif;
        $statusText = $invoice->publik_aktif ? 'diaktifkan' : 'dinonaktifkan';
        $this->dispatch('toast', type: 'success', message: "Tautan publik invoice {$statusText}.");
    }

    private function cariInvoiceMilikSendiri(int $id): Invoice
    {
        $invoice = Invoice::findOrFail($id);
        $this->authorize('view', $invoice);

        return $invoice;
    }

    public function eksporCsv()
    {
        $invoices = $this->buatQueryDaftar()->get();
        $namaFile = 'rekap-invoice-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($invoices): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Nomor Invoice',
                'Tanggal Terbit',
                'Jatuh Tempo',
                'Klien',
                'Status',
                'Subtotal (Rp)',
                'Diskon (Rp)',
                'Pajak (Rp)',
                'Total (Rp)',
                'Sudah Dibayar (Rp)',
                'Sisa Tagihan (Rp)',
                'Tanggal Bayar',
            ], ';');

            foreach ($invoices as $inv) {
                /** @var Invoice $inv */
                fputcsv($handle, array_map([\App\Services\KeamananHelper::class, 'bersihkanSelCsv'], [
                    $inv->nomor_invoice ?? 'Draf #'.$inv->id,
                    $inv->tanggal_terbit?->format('Y-m-d') ?? '-',
                    $inv->tanggal_jatuh_tempo?->format('Y-m-d') ?? '-',
                    $inv->namaKlienTampil(),
                    $inv->labelStatus(),
                    $inv->subtotal,
                    $inv->jumlah_diskon,
                    $inv->jumlah_pajak,
                    $inv->total,
                    $inv->total_dibayar,
                    $inv->sisaTagihan(),
                    $inv->tanggal_bayar?->format('Y-m-d') ?? '-',
                ]), ';');
            }

            fclose($handle);
        }, $namaFile, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function buatQueryDaftar(): Builder
    {
        $usaha = Auth::user()?->usaha;

        $query = Invoice::query()
            ->where('usaha_id', $usaha->id)
            ->with('klien')
            ->latest('id');

        if ($this->cari !== '') {
            $kata = '%'.trim($this->cari).'%';
            $query->where(function (Builder $q) use ($kata): void {
                $q->where('nomor_invoice', 'like', $kata)
                    ->orWhereHas('klien', function (Builder $qk) use ($kata): void {
                        $qk->where('nama', 'like', $kata)
                            ->orWhere('perusahaan', 'like', $kata);
                    });
            });
        }

        match ($this->filterStatus) {
            'draf' => $query->where('status', StatusInvoice::Draf),
            'belum_dibayar' => $query->belumJatuhTempo(),
            'terlambat' => $query->terlambat(),
            'lunas' => $query->where('status', StatusInvoice::Lunas),
            'batal' => $query->where('status', StatusInvoice::Batal),
            default => null,
        };

        return $query;
    }

    public function render()
    {
        return view('livewire.invoice.daftar', [
            'invoices' => $this->buatQueryDaftar()->paginate(10),
        ]);
    }
}
