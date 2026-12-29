<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Livewire\Auth\Daftar;
use App\Livewire\Auth\LupaPassword;
use App\Livewire\Auth\ResetPassword;
use App\Models\PasswordResetOtp;
use App\Models\User;
use App\Notifications\ResetPasswordOtpNotification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class RegistrasiDanResetPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_pemilik_usaha_dapat_mendaftar_dan_menerima_email_verifikasi(): void
    {
        Notification::fake();

        Livewire::test(Daftar::class)
            ->set('name', 'Rina Kartika')
            ->set('email', 'rina@gmail.com')
            ->set('password', 'rahasia123')
            ->set('password_confirmation', 'rahasia123')
            ->call('daftar')
            ->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'rina@gmail.com')->first();
        $this->assertNotNull($user);
        $this->assertSame(Role::PemilikUsaha, $user->role);
        $this->assertNull($user->email_verified_at);

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_pendaftaran_menolak_email_sementara_atau_domain_tidak_resmi(): void
    {
        Livewire::test(Daftar::class)
            ->set('name', 'Budi Temp')
            ->set('email', 'budi@mailinator.com')
            ->set('password', 'rahasia123')
            ->set('password_confirmation', 'rahasia123')
            ->call('daftar')
            ->assertHasErrors(['email']);

        $this->assertDatabaseMissing('users', ['email' => 'budi@mailinator.com']);
    }

    public function test_pengguna_belum_verifikasi_email_diarahkan_ke_halaman_verifikasi(): void
    {
        $user = User::factory()->unverified()->create(['role' => Role::PemilikUsaha]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('verification.notice'));

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $this->actingAs($user)
            ->get($verificationUrl)
            ->assertRedirect(route('onboarding'));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_lupa_dan_reset_kata_sandi_berhasil(): void
    {
        $user = User::factory()->create([
            'email' => 'budi@usaha.test',
            'password' => Hash::make('lama12345'),
        ]);

        Livewire::test(LupaPassword::class)
            ->set('email', 'budi@usaha.test')
            ->call('kirimTautan')
            ->assertSet('terkirim', true);

        $token = Password::createToken($user);

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', 'budi@usaha.test')
            ->set('password', 'baru12345')
            ->set('password_confirmation', 'baru12345')
            ->call('resetKataSandi')
            ->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('baru12345', $user->fresh()->password));
    }

    public function test_reset_kata_sandi_dengan_otp_berlaku_10_menit_atau_klik_link(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'andi@gmail.com',
            'password' => Hash::make('lama12345'),
        ]);

        Livewire::test(LupaPassword::class)
            ->set('email', 'andi@gmail.com')
            ->call('kirimTautan')
            ->assertSet('terkirim', true);

        $kodeOtpDikirim = null;
        $tokenDikirim = null;

        Notification::assertSentTo($user, ResetPasswordOtpNotification::class, function ($notif) use (&$kodeOtpDikirim, &$tokenDikirim) {
            $kodeOtpDikirim = $notif->otp;
            $tokenDikirim = $notif->token;

            return strlen($kodeOtpDikirim) === 6;
        });

        // Reset via OTP berhasil dalam 10 menit
        Livewire::test(LupaPassword::class)
            ->set('email', 'andi@gmail.com')
            ->set('terkirim', true)
            ->set('otp', $kodeOtpDikirim)
            ->set('password', 'baruOtp123')
            ->set('password_confirmation', 'baruOtp123')
            ->call('resetDenganOtp')
            ->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('baruOtp123', $user->fresh()->password));

        // Minta OTP baru, lalu uji kedaluwarsa setelah 11 menit
        Livewire::test(LupaPassword::class)
            ->set('email', 'andi@gmail.com')
            ->call('kirimTautan');

        $recordBaru = PasswordResetOtp::where('email', 'andi@gmail.com')->latest('id')->firstOrFail();

        $this->travel(11)->minutes();

        Livewire::test(ResetPassword::class, ['token' => $recordBaru->token])
            ->set('email', 'andi@gmail.com')
            ->set('password', 'gagalExpired123')
            ->set('password_confirmation', 'gagalExpired123')
            ->call('resetKataSandi')
            ->assertHasErrors(['email']);

        $this->assertFalse(Hash::check('gagalExpired123', $user->fresh()->password));
    }
}
