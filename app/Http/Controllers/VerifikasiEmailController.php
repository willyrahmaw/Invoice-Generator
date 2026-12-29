<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifikasiEmailController extends Controller
{
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        session()->flash('toast', ['type' => 'success', 'message' => 'Email berhasil diverifikasi!']);

        $user = $request->user();

        if ($user->isPemilikUsaha() && ! $user->usaha) {
            return redirect()->route('onboarding');
        }

        return redirect()->route('dashboard');
    }
}
