<?php

namespace App\Livewire\Auth;

use App\Enums\Role;
use App\Models\BannedIp;
use App\Models\PengaturanWebsite;
use App\Models\User;
use App\Rules\EmailResmi;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Daftar Akun')]
class Daftar extends Component
{
    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $website_url = '';

    public function daftar(): void
    {
        $ip = (string) (request()->ip() ?? '');

        if (trim($this->website_url) !== '') {
            BannedIp::ban($ip, 'Bot / scripting terdeteksi pada form pendaftaran.', 'scripting_attack', request()->userAgent());
            abort(403, 'Aktivitas otomatis terdeteksi.');
        }

        $throttleKey = 'daftar:'.$ip;

        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            BannedIp::ban(
                $ip,
                'Melakukan pendaftaran lebih dari 3 kali berturut-turut.',
                'register_abuse',
                request()->userAgent()
            );

            abort(403, 'IP Anda diblokir karena melakukan pendaftaran berulang kali.');
        }

        RateLimiter::hit($throttleKey, 3600);

        if (! PengaturanWebsite::ambil()->registrasi_terbuka) {
            throw ValidationException::withMessages([
                'email' => 'Pendaftaran akun baru sedang ditutup sementara oleh administrator.',
            ]);
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email', new EmailResmi],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => Role::PemilikUsaha,
            'is_active' => true,
        ]);

        event(new Registered($user));

        Auth::login($user);
        session()->regenerate();

        $this->redirectRoute('verification.notice', navigate: false);
    }

    public function render()
    {
        return view('livewire.auth.daftar');
    }
}
