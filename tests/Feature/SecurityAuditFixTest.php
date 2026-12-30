<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\PengaturanWebsite as AdminPengaturanWebsite;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\LupaPassword;
use App\Livewire\Pengaturan\Akun;
use App\Livewire\Pengaturan\Usaha as PengaturanUsaha;
use App\Models\InvoiceBerulang;
use App\Models\Klien;
use App\Models\PasswordResetOtp;
use App\Models\PengaturanWebsite;
use App\Models\Produk;
use App\Models\Usaha;
use App\Models\User;
use App\Services\KeamananHelper;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityAuditFixTest extends TestCase
{
    use RefreshDatabase;

    public function test_pemilik_usaha_tidak_bisa_menonaktifkan_staf_tenant_lain_lewat_hapus_staf(): void
    {
        $pemilikA = User::factory()->create(['role' => Role::PemilikUsaha, 'email_verified_at' => now()]);
        Usaha::factory()->create(['user_id' => $pemilikA->id]);

        $pemilikB = User::factory()->create(['role' => Role::PemilikUsaha, 'email_verified_at' => now()]);
        $usahaB = Usaha::factory()->create(['user_id' => $pemilikB->id]);
        $stafB = User::factory()->create([
            'role' => Role::Staf,
            'is_active' => true,
            'usaha_aktif_id' => $usahaB->id,
            'email_verified_at' => now(),
        ]);
        $usahaB->stafs()->attach($stafB->id);

        Livewire::actingAs($pemilikA)
            ->test(PengaturanUsaha::class)
            ->call('hapusStaf', $stafB->id)
            ->assertNotFound();

        $stafB->refresh();
        $this->assertTrue($stafB->is_active);
        $this->assertSame($usahaB->id, $stafB->usaha_aktif_id);
    }

    public function test_staf_diblokir_ketika_pemilik_usaha_dinonaktifkan(): void
    {
        $pemilik = User::factory()->create([
            'role' => Role::PemilikUsaha,
            'is_active' => false,
            'email_verified_at' => now(),
        ]);
        $usaha = Usaha::factory()->create(['user_id' => $pemilik->id]);
        $staf = User::factory()->create([
            'role' => Role::Staf,
            'is_active' => true,
            'usaha_aktif_id' => $usaha->id,
            'email_verified_at' => now(),
        ]);
        $usaha->stafs()->attach($staf->id);

        $this->actingAs($staf)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_staf_tidak_bisa_menghapus_jadwal_berulang_atau_produk(): void
    {
        $pemilik = User::factory()->create(['role' => Role::PemilikUsaha, 'email_verified_at' => now()]);
        $usaha = Usaha::factory()->create(['user_id' => $pemilik->id]);
        $staf = User::factory()->create([
            'role' => Role::Staf,
            'is_active' => true,
            'usaha_aktif_id' => $usaha->id,
            'email_verified_at' => now(),
        ]);
        $usaha->stafs()->attach($staf->id);

        $klien = Klien::factory()->create(['usaha_id' => $usaha->id]);
        $jadwal = InvoiceBerulang::create([
            'usaha_id' => $usaha->id,
            'klien_id' => $klien->id,
            'judul' => 'Tagihan Bulanan',
            'frekuensi' => 'bulanan',
            'tanggal_berikutnya' => now()->addMonth()->toDateString(),
            'otomatis_terbit' => false,
            'items_json' => [['deskripsi' => 'Jasa', 'jumlah' => 1, 'satuan' => 'paket', 'harga_satuan' => 100000]],
        ]);
        $produk = Produk::create([
            'usaha_id' => $usaha->id,
            'nama' => 'Jasa Desain',
            'satuan' => 'paket',
            'harga' => 500000,
        ]);

        $this->assertFalse($staf->can('delete', $jadwal));
        $this->assertFalse($staf->can('delete', $produk));
        $this->assertTrue($pemilik->can('delete', $jadwal));
        $this->assertTrue($pemilik->can('delete', $produk));
    }

    public function test_keamanan_helper_menetralkan_csv_dan_memvalidasi_ttd_base64(): void
    {
        $this->assertSame("'=cmd|'/C calc'!A0", KeamananHelper::bersihkanSelCsv("=cmd|'/C calc'!A0"));
        $this->assertSame("'+1+1", KeamananHelper::bersihkanSelCsv('+1+1'));
        $this->assertSame("'-1+1", KeamananHelper::bersihkanSelCsv('-1+1'));
        $this->assertSame("'@SUM(1+1)", KeamananHelper::bersihkanSelCsv('@SUM(1+1)'));
        $this->assertSame("'\tcmd", KeamananHelper::bersihkanSelCsv("\tcmd"));
        $this->assertSame("'\rcmd", KeamananHelper::bersihkanSelCsv("\rcmd"));
        $this->assertSame('PT Maju Jaya', KeamananHelper::bersihkanSelCsv('PT Maju Jaya'));

        $this->expectException(ValidationException::class);
        KeamananHelper::simpanTtdBase64('data:image/png;base64,'.base64_encode('bukan-gambar-png'), 'ttd-invoice');
    }

    public function test_login_tidak_membocorkan_status_nonaktif_jika_password_salah(): void
    {
        $user = User::factory()->create([
            'email' => 'nonaktif@gmail.com',
            'password' => Hash::make('password-benar'),
            'is_active' => false,
            'email_verified_at' => now(),
        ]);

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'password-salah')
            ->call('masuk')
            ->assertHasErrors(['email'])
            ->assertSee('Email atau kata sandi salah');
    }

    public function test_reset_dan_ubah_password_menghapus_sesi_database_lama(): void
    {
        $user = User::factory()->create([
            'email' => 'korban@gmail.com',
            'password' => Hash::make('sandi-lama-123'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        DB::table('sessions')->insert([
            'id' => 'sesi-pencuri-123',
            'user_id' => $user->id,
            'ip_address' => '198.51.100.1',
            'user_agent' => 'AttackerBrowser',
            'payload' => base64_encode('a:0:{}'),
            'last_activity' => time(),
        ]);

        PasswordResetOtp::create([
            'email' => $user->email,
            'otp_hash' => Hash::make('123456'),
            'token' => 'token-reset-valid',
            'expires_at' => now()->addMinutes(10),
        ]);

        Livewire::test(LupaPassword::class)
            ->set('email', $user->email)
            ->set('otp', '123456')
            ->set('password', 'sandi-baru-123')
            ->set('password_confirmation', 'sandi-baru-123')
            ->call('resetDenganOtp');

        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-pencuri-123']);

        // Uji juga ubahKataSandi menghapus sesi lain
        DB::table('sessions')->insert([
            'id' => 'sesi-pencuri-456',
            'user_id' => $user->id,
            'ip_address' => '198.51.100.2',
            'user_agent' => 'AttackerBrowser2',
            'payload' => base64_encode('a:0:{}'),
            'last_activity' => time(),
        ]);

        Livewire::actingAs($user->fresh())
            ->test(Akun::class)
            ->set('current_password', 'sandi-baru-123')
            ->set('password', 'sandi-lebih-baru-123')
            ->set('password_confirmation', 'sandi-lebih-baru-123')
            ->call('ubahKataSandi')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-pencuri-456']);
    }

    public function test_pengaturan_website_fail_closed_ketika_cache_dan_db_gagal(): void
    {
        Cache::shouldReceive('remember')
            ->once()
            ->andThrow(new \RuntimeException('Cache down'));

        // Pastikan fallback ketika DB juga gagal tetap fail-closed jika tidak ada record
        PengaturanWebsite::query()->delete();
        $hasil = PengaturanWebsite::ambil();
        $this->assertFalse($hasil->registrasi_terbuka);
    }

    public function test_admin_bisa_upload_dan_menghapus_logo_website(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => Role::SuperAdmin,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $file = UploadedFile::fake()->image('logo-web.png', 200, 200);

        Livewire::actingAs($admin)
            ->test(AdminPengaturanWebsite::class)
            ->set('nama_aplikasi', 'InvoiceKu')
            ->set('logoUpload', $file)
            ->call('simpan')
            ->assertHasNoErrors();

        $web = PengaturanWebsite::ambil();
        $this->assertNotNull($web->logo_path);
        Storage::disk('public')->assertExists($web->logo_path);

        Livewire::actingAs($admin)
            ->test(AdminPengaturanWebsite::class)
            ->call('hapusLogo');

        $this->assertNull(PengaturanWebsite::ambil()->logo_path);
    }
}
