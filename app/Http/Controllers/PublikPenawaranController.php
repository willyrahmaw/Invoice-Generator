<?php

namespace App\Http\Controllers;

use App\Enums\StatusPenawaran;
use App\Models\Penawaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PublikPenawaranController extends Controller
{
    public function tampil(string $token): View
    {
        $penawaran = $this->cariPenawaranPublik($token);

        return view('publik.penawaran', [
            'penawaran' => $penawaran,
        ]);
    }

    public function unduhPdf(string $token): Response
    {
        $penawaran = $this->cariPenawaranPublik($token);

        $namaFile = str_replace('/', '-', (string) $penawaran->nomor_penawaran).'.pdf';

        return Pdf::loadView('pdf.penawaran', [
            'penawaran' => $penawaran,
        ])->setPaper('a4', 'portrait')->download($namaFile);
    }

    public function respon(Request $request, string $token): RedirectResponse
    {
        $penawaran = $this->cariPenawaranPublik($token);

        if ($penawaran->status !== StatusPenawaran::Terkirim || $penawaran->isKedaluwarsa()) {
            return back()->withErrors(['respon' => 'Penawaran ini sudah tidak dapat direspon.']);
        }

        $validated = $request->validate([
            'keputusan' => ['required', 'in:setuju,tolak'],
            'catatan_klien' => ['nullable', 'string', 'max:500'],
        ], [
            'keputusan.required' => 'Pilih keputusan Anda terlebih dahulu.',
        ]);

        $penawaran->update([
            'status' => $validated['keputusan'] === 'setuju'
                ? StatusPenawaran::Disetujui
                : StatusPenawaran::Ditolak,
            'catatan_klien' => $validated['catatan_klien'] ?: null,
            'direspon_at' => now(),
        ]);

        $pesan = $validated['keputusan'] === 'setuju'
            ? 'Terima kasih! Penawaran telah Anda setujui. Pemilik usaha akan segera menerbitkan invoice.'
            : 'Penolakan / permintaan revisi telah dikirim ke pemilik usaha.';

        return back()->with('respon_sukses', $pesan);
    }

    private function cariPenawaranPublik(string $token): Penawaran
    {
        $penawaran = Penawaran::with(['items', 'usaha.user', 'klien', 'rekeningUsaha'])
            ->where('token_publik', $token)
            ->first();

        if (
            ! $penawaran
            || $penawaran->status === StatusPenawaran::Draf
            || ! $penawaran->publik_aktif
            || ! $penawaran->usaha?->user?->is_active
        ) {
            abort(404);
        }

        return $penawaran;
    }
}
