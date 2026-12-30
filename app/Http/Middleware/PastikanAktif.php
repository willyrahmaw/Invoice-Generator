<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PastikanAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $pemilikNonaktif = $user && $user->isStaf() && $user->usaha && ! ($user->usaha->user?->is_active ?? false);

        if ($user && (! $user->is_active || $pemilikNonaktif)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $pesan = $pemilikNonaktif
                ? 'Akun pemilik usaha sedang dinonaktifkan. Silakan hubungi administrator.'
                : 'Akun Anda sedang dinonaktifkan. Silakan hubungi administrator.';

            return redirect()
                ->route('login')
                ->withErrors(['email' => $pesan]);
        }

        return $next($request);
    }
}
