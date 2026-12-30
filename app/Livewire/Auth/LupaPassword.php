<?php

namespace App\Livewire\Auth;

use App\Models\PasswordResetOtp;
use App\Models\User;
use App\Notifications\ResetPasswordOtpNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Lupa Kata Sandi')]
class LupaPassword extends Component
{
    public string $email = '';

    public string $otp = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $terkirim = false;

    public function kirimTautan(): void
    {
        $throttleKey = 'lupa-password:'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $detik = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Terlalu banyak permintaan. Coba lagi dalam {$detik} detik.",
            ]);
        }

        RateLimiter::hit($throttleKey, 60);

        $this->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $emailThrottleKey = 'lupa-password-email:'.Str::lower(trim($this->email));
        if (RateLimiter::tooManyAttempts($emailThrottleKey, 3)) {
            $detik = RateLimiter::availableIn($emailThrottleKey);

            throw ValidationException::withMessages([
                'email' => "Terlalu banyak permintaan untuk email ini. Coba lagi dalam {$detik} detik.",
            ]);
        }
        RateLimiter::hit($emailThrottleKey, 600);

        $user = User::where('email', $this->email)->first();

        if ($user) {
            PasswordResetOtp::where('email', $user->email)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            $otpPlain = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $token = Str::random(64);

            PasswordResetOtp::create([
                'email' => $user->email,
                'otp_hash' => Hash::make($otpPlain),
                'token' => $token,
                'expires_at' => now()->addMinutes(10),
            ]);

            $user->notify(new ResetPasswordOtpNotification($otpPlain, $token, $user->email));
        }

        $this->terkirim = true;
    }

    public function resetDenganOtp(): void
    {
        $throttleKey = 'otp-reset:'.Str::lower($this->email).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $detik = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'otp' => "Terlalu banyak percobaan OTP. Coba lagi dalam {$detik} detik.",
            ]);
        }

        $validated = $this->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits' => 'Kode OTP harus terdiri dari 6 angka.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $record = PasswordResetOtp::where('email', $validated['email'])
            ->latest('id')
            ->first();

        if (! $record || ! $record->masihBerlaku() || ! Hash::check($validated['otp'], $record->otp_hash)) {
            RateLimiter::hit($throttleKey, 300);

            throw ValidationException::withMessages([
                'otp' => 'Kode OTP tidak valid atau sudah kedaluwarsa (berlaku 10 menit).',
            ]);
        }

        $user = User::where('email', $validated['email'])->first();
        if (! $user) {
            throw ValidationException::withMessages([
                'email' => 'Akun tidak ditemukan.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        $record->update(['used_at' => now()]);
        RateLimiter::clear($throttleKey);
        event(new PasswordReset($user));

        session()->flash('toast', ['type' => 'success', 'message' => 'Kata sandi berhasil diperbarui. Silakan masuk.']);
        $this->redirectRoute('login', navigate: false);
    }

    public function render()
    {
        return view('livewire.auth.lupa-password');
    }
}
