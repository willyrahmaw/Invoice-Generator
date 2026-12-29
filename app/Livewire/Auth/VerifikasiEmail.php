<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Verifikasi Email')]
class VerifikasiEmail extends Component
{
    public bool $terkirim = false;

    public function mount(): void
    {
        if (Auth::user()?->hasVerifiedEmail()) {
            $this->redirectRoute('dashboard', navigate: false);
        }
    }

    public function kirimUlang(): void
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectRoute('dashboard', navigate: false);

            return;
        }

        $key = 'verifikasi:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $detik = RateLimiter::availableIn($key);
            $this->dispatch('toast', type: 'warning', message: "Tunggu {$detik} detik sebelum mengirim ulang email.");

            return;
        }

        RateLimiter::hit($key, 60);
        $user->sendEmailVerificationNotification();
        $this->terkirim = true;
        $this->dispatch('toast', type: 'success', message: 'Tautan verifikasi baru telah dikirim ke email Anda.');
    }

    public function render()
    {
        return view('livewire.auth.verifikasi-email');
    }
}
