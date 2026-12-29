<?php

namespace App\Http\Controllers;

use App\Services\BackupDataUsaha;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupDataController extends Controller
{
    public function unduh(BackupDataUsaha $backup): BinaryFileResponse
    {
        $usaha = Auth::user()?->usaha;
        if (! $usaha) {
            abort(403);
        }

        $zipPath = $backup->buatArchive($usaha);
        $namaFile = 'backup-'.Str::slug($usaha->nama_usaha).'-'.now()->format('Y-m-d').'.zip';

        return response()->download($zipPath, $namaFile, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }
}
