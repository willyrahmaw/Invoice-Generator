<?php

namespace App\Http\Controllers;

use App\Models\SuratJalan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Response;

class SuratJalanPdfController extends Controller
{
    use AuthorizesRequests;

    public function unduh(SuratJalan $suratJalan): Response
    {
        $this->authorize('view', $suratJalan);
        $suratJalan->load(['items', 'usaha.user', 'klien', 'invoice']);

        $namaFile = str_replace('/', '-', $suratJalan->nomor_surat_jalan).'.pdf';

        return Pdf::loadView('pdf.surat-jalan', [
            'suratJalan' => $suratJalan,
        ])->setPaper('a4', 'portrait')->download($namaFile);
    }
}
