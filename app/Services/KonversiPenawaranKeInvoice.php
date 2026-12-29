<?php

namespace App\Services;

use App\Enums\StatusInvoice;
use App\Enums\StatusPenawaran;
use App\Models\Invoice;
use App\Models\ItemInvoice;
use App\Models\Penawaran;
use Illuminate\Support\Facades\DB;

class KonversiPenawaranKeInvoice
{
    public function konversi(Penawaran $penawaran): Invoice
    {
        return DB::transaction(function () use ($penawaran): Invoice {
            $penawaran->loadMissing(['items', 'usaha', 'klien', 'rekeningUsaha']);

            if ($penawaran->invoice_id) {
                $existing = Invoice::find($penawaran->invoice_id);
                if ($existing) {
                    return $existing;
                }
            }

            $invoice = Invoice::create([
                'usaha_id' => $penawaran->usaha_id,
                'klien_id' => $penawaran->klien_id,
                'rekening_usaha_id' => $penawaran->rekening_usaha_id,
                'status' => StatusInvoice::Draf,
                'tanggal_terbit' => now()->toDateString(),
                'tanggal_jatuh_tempo' => now()->addDays(14)->toDateString(),
                'tipe_diskon' => $penawaran->tipe_diskon,
                'nilai_diskon' => $penawaran->nilai_diskon,
                'tarif_pajak' => $penawaran->tarif_pajak,
                'subtotal' => $penawaran->subtotal,
                'jumlah_diskon' => $penawaran->jumlah_diskon,
                'jumlah_pajak' => $penawaran->jumlah_pajak,
                'total' => $penawaran->total,
                'catatan' => $penawaran->catatan,
                'template_invoice' => $penawaran->template_invoice,
                'ttd_path' => $penawaran->ttd_path,
                'stempel_path' => $penawaran->stempel_path,
            ]);

            foreach ($penawaran->items as $idx => $item) {
                ItemInvoice::create([
                    'invoice_id' => $invoice->id,
                    'deskripsi' => $item->deskripsi,
                    'jumlah' => $item->jumlah,
                    'satuan' => $item->satuan,
                    'harga_satuan' => $item->harga_satuan,
                    'subtotal' => $item->subtotal,
                    'urutan' => $idx,
                ]);
            }

            $penawaran->update([
                'status' => StatusPenawaran::Disetujui,
                'invoice_id' => $invoice->id,
            ]);

            return $invoice;
        });
    }
}
