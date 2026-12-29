<?php

namespace App\Http\Controllers;

use App\Models\Usaha;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class GantiUsahaController extends Controller
{
    public function __invoke(Usaha $usaha): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || $usaha->user_id !== $user->id) {
            abort(403);
        }

        $user->update(['usaha_aktif_id' => $usaha->id]);

        return redirect()->route('dashboard')->with('toast', [
            'type' => 'success',
            'message' => 'Beralih ke usaha: '.$usaha->nama_usaha,
        ]);
    }
}
