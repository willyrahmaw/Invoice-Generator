<?php

namespace App\Livewire\Auth;

use App\Models\BannedIp;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Masuk')]
class Login extends Component
{
    #[Validate('required|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    public bool $remember = false;

    public string $website_url = '';

    public function masuk(): void
    {
        if (trim($this->website_url) !== '') {
            BannedIp::ban((string) (request()->ip() ?? ''), 'Bot / scripting terdeteksi pada form login.', 'scripting_attack', request()->userAgent());
            abort(403, 'Aktivitas otomatis terdeteksi.');
        }

        $this->validate();

        $throttleKey = Str::lower($this->email).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $detik = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$detik} detik.",
            ]);
        }

        $user = User::where('email', $this->email)->first();

        if ($user && ! $user->is_active) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'email' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi administrator.',
            ]);
        }

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi salah. Periksa kembali lalu coba lagi.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        session()->regenerate();

        /** @var User $loggedInUser */
        $loggedInUser = Auth::user();
        $loggedInUser->forceFill(['last_login_at' => now()])->save();

        $tujuan = $loggedInUser->isSuperAdmin() ? route('admin.panel') : route('dashboard');

        $this->redirectIntended($tujuan, navigate: false);
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
