<?php

namespace App\Livewire\Auth;

use App\Models\PasswordResetOtp;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Atur Ulang Kata Sandi')]
class ResetPassword extends Component
{
    public string $token = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->email = (string) request()->query('email', '');
    }

    public function resetKataSandi(): void
    {
        $validated = $this->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $otpRecord = PasswordResetOtp::where('token', $validated['token'])
            ->where('email', $validated['email'])
            ->first();

        if ($otpRecord) {
            if (! $otpRecord->masihBerlaku()) {
                throw ValidationException::withMessages([
                    'email' => 'Tautan atur ulang kata sandi sudah kedaluwarsa (berlaku 10 menit) atau sudah digunakan.',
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

            $otpRecord->update(['used_at' => now()]);
            event(new PasswordReset($user));

            session()->flash('toast', ['type' => 'success', 'message' => 'Kata sandi berhasil diperbarui. Silakan masuk.']);
            $this->redirectRoute('login', navigate: false);

            return;
        }

        $status = Password::reset(
            $validated,
            function ($user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }

        session()->flash('toast', ['type' => 'success', 'message' => 'Kata sandi berhasil diperbarui. Silakan masuk.']);
        $this->redirectRoute('login', navigate: false);
    }

    public function render()
    {
        return view('livewire.auth.reset-password');
    }
}
