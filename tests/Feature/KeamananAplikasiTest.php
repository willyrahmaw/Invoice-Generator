<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\BanIp as AdminBanIp;
use App\Livewire\Auth\Daftar;
use App\Livewire\Auth\Login;
use App\Models\BannedIp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KeamananAplikasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_response_memiliki_security_headers_lengkap(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeader('X-XSS-Protection', '1; mode=block');

        $this->assertNotEmpty($response->headers->get('Content-Security-Policy'));
    }

    public function test_akses_ke_path_sensitif_dan_scanner_diblokir(): void
    {
        $this->get('/.env')->assertForbidden();
        $this->get('/.git/config')->assertForbidden();
        $this->get('/wp-login.php')->assertForbidden();
        $this->get('/composer.json')->assertForbidden();
        $this->get('/login?q=../../etc/passwd')->assertForbidden();
        $this->get('/login?cari=<script>alert(1)</script>')->assertForbidden();
        $this->get('/login?id=1%20UNION%20SELECT%20*')->assertForbidden();

        $this->withHeaders(['User-Agent' => 'sqlmap/1.7'])
            ->get('/login')
            ->assertForbidden();

        $this->withHeaders(['User-Agent' => 'Nuclei - Open-source project'])
            ->get('/login')
            ->assertForbidden();
    }

    public function test_honeypot_menolak_bot_saat_login_dan_daftar(): void
    {
        Livewire::test(Login::class)
            ->set('email', 'budi@gmail.com')
            ->set('password', 'rahasia123')
            ->set('website_url', 'https://spam-bot.example')
            ->call('masuk')
            ->assertForbidden();

        Livewire::test(Daftar::class)
            ->set('name', 'Bot Hacker')
            ->set('email', 'bot@gmail.com')
            ->set('password', 'rahasia123')
            ->set('password_confirmation', 'rahasia123')
            ->set('website_url', 'https://spam-bot.example')
            ->call('daftar')
            ->assertForbidden();
    }

    public function test_melakukan_scripting_otomatis_ban_ip_dan_bisa_diunban_admin(): void
    {
        $attackerIp = '203.0.113.10';

        $this->withServerVariables(['REMOTE_ADDR' => $attackerIp])
            ->get('/login?cari=<script>alert(1)</script>')
            ->assertForbidden();

        $this->assertDatabaseHas('banned_ips', [
            'ip_address' => $attackerIp,
            'sumber' => 'scripting_attack',
        ]);

        // Request normal berikutnya (termasuk route ngawur) dari IP yang sama tetap menampilkan halaman ban khusus
        $this->withServerVariables(['REMOTE_ADDR' => $attackerIp])
            ->get('/route-ngawur-acak')
            ->assertForbidden()
            ->assertSee('IP Anda Diblokir oleh Sistem')
            ->assertSee('tindakan mencurigakan');

        // Admin melakukan Unban IP
        $admin = User::factory()->create([
            'role' => Role::SuperAdmin,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $banRecord = BannedIp::where('ip_address', $attackerIp)->firstOrFail();

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->actingAs($admin)
            ->get(route('admin.ban-ip'))
            ->assertOk()
            ->assertSee($attackerIp);

        Livewire::actingAs($admin)
            ->test(AdminBanIp::class)
            ->call('unbanIp', $banRecord->id);

        $this->assertDatabaseMissing('banned_ips', ['ip_address' => $attackerIp]);

        // Setelah unban, IP dapat mengakses kembali sebagai tamu
        auth()->logout();
        $this->withServerVariables(['REMOTE_ADDR' => $attackerIp])
            ->get('/login')
            ->assertOk();
    }

    public function test_register_lebih_dari_tiga_kali_berturut_turut_dari_ip_sama_otomatis_ban_ip(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            Livewire::test(Daftar::class)
                ->set('name', "Spam User {$i}")
                ->set('email', "spam{$i}@mailinator.com")
                ->set('password', 'rahasia123')
                ->set('password_confirmation', 'rahasia123')
                ->call('daftar')
                ->assertHasErrors(['email']);
        }

        // Percobaan ke-4 dari IP yang sama langsung diblokir dan di-ban
        Livewire::test(Daftar::class)
            ->set('name', 'Spam User 4')
            ->set('email', 'spam4@gmail.com')
            ->set('password', 'rahasia123')
            ->set('password_confirmation', 'rahasia123')
            ->call('daftar')
            ->assertForbidden();

        $this->assertDatabaseHas('banned_ips', [
            'ip_address' => '127.0.0.1',
            'sumber' => 'register_abuse',
        ]);
    }
}
