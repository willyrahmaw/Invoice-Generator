<?php

namespace App\Http\Controllers;

use App\Models\Penawaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Response;

class PenawaranPdfController extends Controller
{
    use AuthorizesRequests;

    public function unduh(Penawaran $penawaran): Response
    {
        $this->authorize('view', $penawaran);
        $penawaran->load(['items', 'usaha.user', 'klien', 'rekeningUsaha']);

        $namaFile = ($penawaran->nomor_penawaran ? str_replace('/', '-', $penawaran->nomor_penawaran) : 'DRAF-QUO-'.$penawaran->id).'.pdf';

        return Pdf::loadView('pdf.penawaran', [
            'penawaran' => $penawaran,
        ])->setPaper('a4', 'portrait')->download($namaFile);
    }
}
