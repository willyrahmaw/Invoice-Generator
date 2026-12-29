<?php

namespace App\Http\Controllers;

use App\Enums\StatusInvoice;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Response;

class InvoicePdfController extends Controller
{
    use AuthorizesRequests;

    public function unduh(Invoice $invoice): Response
    {
        $this->authorize('view', $invoice);
        $invoice->load(['items', 'usaha', 'klien']);

        $namaFile = ($invoice->nomor_invoice ? str_replace('/', '-', $invoice->nomor_invoice) : 'DRAF-'.$invoice->id).'.pdf';

        return Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice,
        ])->setPaper('a4', 'portrait')->download($namaFile);
    }

    public function kuitansi(Invoice $invoice): Response
    {
        $this->authorize('view', $invoice);

        if ($invoice->status !== StatusInvoice::Lunas) {
            abort(403, 'Kuitansi hanya tersedia untuk invoice yang sudah lunas.');
        }

        $invoice->load(['items', 'usaha.user', 'klien']);
        $namaFile = 'Kuitansi-'.($invoice->nomor_invoice ? str_replace('/', '-', $invoice->nomor_invoice) : $invoice->id).'.pdf';

        return Pdf::loadView('pdf.kuitansi', [
            'invoice' => $invoice,
        ])->setPaper('a4', 'portrait')->download($namaFile);
    }

    public function suratJalan(Invoice $invoice): Response
    {
        $this->authorize('view', $invoice);

        if (in_array($invoice->status, [StatusInvoice::Draf, StatusInvoice::Batal], true)) {
            abort(403, 'Surat jalan hanya tersedia untuk invoice yang sudah diterbitkan.');
        }

        $invoice->load(['items', 'usaha.user', 'klien']);
        $namaFile = 'SuratJalan-'.($invoice->nomor_invoice ? str_replace('/', '-', $invoice->nomor_invoice) : $invoice->id).'.pdf';

        return Pdf::loadView('pdf.surat-jalan', [
            'invoice' => $invoice,
        ])->setPaper('a4', 'portrait')->download($namaFile);
    }
}
