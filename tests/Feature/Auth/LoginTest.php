<?php

namespace Tests\Feature\Auth;

use App\Livewire\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_dapat_diakses_tamu(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk ke Akun Anda');
    }

    public function test_pengguna_aktif_dapat_login(): void
    {
        $user = User::factory()->create([
            'email' => 'budi@usaha.test',
            'password' => 'rahasia123',
            'is_active' => true,
        ]);

        Livewire::test(Login::class)
            ->set('email', 'budi@usaha.test')
            ->set('password', 'rahasia123')
            ->call('masuk')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_gagal_dengan_kata_sandi_salah(): void
    {
        User::factory()->create([
            'email' => 'budi@usaha.test',
            'password' => 'rahasia123',
        ]);

        Livewire::test(Login::class)
            ->set('email', 'budi@usaha.test')
            ->set('password', 'salah')
            ->call('masuk')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_dapat_login(): void
    {
        User::factory()->nonaktif()->create([
            'email' => 'nonaktif@usaha.test',
            'password' => 'rahasia123',
        ]);

        Livewire::test(Login::class)
            ->set('email', 'nonaktif@usaha.test')
            ->set('password', 'rahasia123')
            ->call('masuk')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_sesi_akun_nonaktif_diakhiri_oleh_middleware(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_rate_limit_login_setelah_lima_percobaan_gagal(): void
    {
        User::factory()->create([
            'email' => 'budi@usaha.test',
            'password' => 'rahasia123',
        ]);

        for ($i = 0; $i < 5; $i++) {
            Livewire::test(Login::class)
                ->set('email', 'budi@usaha.test')
                ->set('password', 'salah')
                ->call('masuk')
                ->assertHasErrors(['email']);
        }

        Livewire::test(Login::class)
            ->set('email', 'budi@usaha.test')
            ->set('password', 'rahasia123')
            ->call('masuk')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }
}
