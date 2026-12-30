<?php

namespace App\Http\Controllers;

use App\Enums\StatusInvoice;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PublikInvoiceController extends Controller
{
    public function tampil(string $token): View
    {
        $invoice = $this->cariInvoicePublik($token);

        return view('publik.invoice', [
            'invoice' => $invoice,
        ]);
    }

    public function unduhPdf(string $token): Response
    {
        $invoice = $this->cariInvoicePublik($token);

        $namaFile = str_replace('/', '-', $invoice->nomor_invoice).'.pdf';

        return Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice,
        ])->setPaper('a4', 'portrait')->download($namaFile);
    }

    public function unduhKuitansi(string $token): Response
    {
        $invoice = $this->cariInvoicePublik($token);

        if ($invoice->status !== StatusInvoice::Lunas) {
            abort(404);
        }

        $namaFile = 'Kuitansi-'.str_replace('/', '-', $invoice->nomor_invoice).'.pdf';

        return Pdf::loadView('pdf.kuitansi', [
            'invoice' => $invoice,
        ])->setPaper('a4', 'portrait')->download($namaFile);
    }

    public function uploadBukti(Request $request, string $token): RedirectResponse
    {
        $invoice = $this->cariInvoicePublik($token);

        if ($invoice->status !== StatusInvoice::BelumDibayar) {
            return back()->withErrors(['bukti_transfer' => 'Bukti transfer hanya dapat diunggah untuk invoice yang belum dibayar.']);
        }

        $validated = $request->validate([
            'bukti_transfer' => ['required', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'catatan_transfer' => ['nullable', 'string', 'max:500'],
        ], [
            'bukti_transfer.required' => 'Pilih gambar bukti transfer terlebih dahulu.',
            'bukti_transfer.mimes' => 'Bukti transfer harus berformat PNG atau JPG.',
            'bukti_transfer.max' => 'Ukuran file bukti transfer maksimal 2 MB.',
        ]);

        if ($invoice->bukti_transfer_path) {
            Storage::disk('public')->delete($invoice->bukti_transfer_path);
        }

        $path = $request->file('bukti_transfer')->store('bukti-transfer', 'public');

        $invoice->update([
            'bukti_transfer_path' => $path,
            'bukti_transfer_catatan' => $validated['catatan_transfer'] ?? null,
            'bukti_transfer_at' => now(),
        ]);

        return back()->with('bukti_sukses', 'Bukti transfer berhasil dikirim. Pemilik usaha akan segera memverifikasi pembayaran Anda.');
    }

    private function cariInvoicePublik(string $token): Invoice
    {
        $invoice = Invoice::with(['items', 'usaha.user', 'klien', 'pembayarans'])
            ->where('token_publik', $token)
            ->first();

        if (
            ! $invoice
            || $invoice->status === StatusInvoice::Draf
            || ! $invoice->publik_aktif
            || ! $invoice->usaha?->user?->is_active
        ) {
            abort(404);
        }

        return $invoice;
    }
}
