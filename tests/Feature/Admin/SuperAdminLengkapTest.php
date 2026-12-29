<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Livewire\Admin\AuditLog;
use App\Livewire\Admin\Panel;
use App\Livewire\Admin\Sistem;
use App\Models\AdminAuditLog;
use App\Models\Invoice;
use App\Models\Usaha;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class SuperAdminLengkapTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_admin_menampilkan_funnel_dan_usaha_teraktif(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $pemilik = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usaha = Usaha::factory()->create(['user_id' => $pemilik->id, 'nama_usaha' => 'Usaha Teraktif']);
        Invoice::factory()->lunas()->create(['usaha_id' => $usaha->id]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pertumbuhan Platform 12 Bulan')
            ->assertSee('Funnel Aktivasi Pengguna')
            ->assertSee('5 Usaha Paling Aktif')
            ->assertSee('Usaha Teraktif');
    }

    public function test_kelola_pengguna_filter_detail_audit_log_support_tools_dan_ekspor_csv(): void
    {
        Notification::fake();

        $admin = User::factory()->superAdmin()->create();
        $pemilik = User::factory()->unverified()->create([
            'name' => 'Rudi Hartono',
            'email' => 'rudi@usaha.test',
            'role' => Role::PemilikUsaha,
            'is_active' => true,
        ]);

        // Filter belum verifikasi & belum onboarding
        Livewire::actingAs($admin)
            ->test(Panel::class)
            ->set('filterVerifikasi', 'belum')
            ->set('filterOnboarding', 'belum')
            ->assertSee('Rudi Hartono')
            ->call('bukaDetail', $pemilik->id)
            ->assertSet('detailPengguna.email', 'rudi@usaha.test')
            ->call('kirimUlangVerifikasi', $pemilik->id)
            ->call('kirimResetPassword', $pemilik->id)
            ->call('bukaKonfirmasiStatus', $pemilik->id)
            ->set('alasanNonaktif', 'Uji coba nonaktif')
            ->call('konfirmasiToggleStatus');

        Notification::assertSentTo($pemilik, VerifyEmail::class);

        $pemilik->refresh();
        $this->assertFalse($pemilik->is_active);
        $this->assertSame('Uji coba nonaktif', $pemilik->alasan_nonaktif);

        $this->assertSame(3, AdminAuditLog::count());

        // Ekspor CSV
        Livewire::actingAs($admin)
            ->test(Panel::class)
            ->call('eksporCsv')
            ->assertFileDownloaded();

        // Halaman Log & Admin menampilkan audit log
        Livewire::actingAs($admin)
            ->test(AuditLog::class)
            ->assertSee('Nonaktifkan Akun')
            ->assertSee('Uji coba nonaktif')
            ->assertSee($admin->email);
    }

    public function test_banner_pengumuman_sistem_tampil_di_dashboard_pemilik_usaha(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $pemilik = User::factory()->create(['role' => Role::PemilikUsaha]);
        Usaha::factory()->create(['user_id' => $pemilik->id]);

        Livewire::actingAs($admin)
            ->test(Sistem::class)
            ->set('judul', 'Pemeliharaan Sistem')
            ->set('pesan', 'Aplikasi akan diperbarui malam ini.')
            ->set('tipe', 'warning')
            ->set('is_active', true)
            ->call('simpanPengumuman')
            ->assertHasNoErrors();

        $this->actingAs($pemilik)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pemeliharaan Sistem')
            ->assertSee('Aplikasi akan diperbarui malam ini.');
    }

    public function test_pemilik_usaha_ditolak_mengakses_halaman_audit_dan_sistem(): void
    {
        $pemilik = User::factory()->create(['role' => Role::PemilikUsaha]);
        Usaha::factory()->create(['user_id' => $pemilik->id]);

        $this->actingAs($pemilik)->get(route('admin.audit'))->assertForbidden();
        $this->actingAs($pemilik)->get(route('admin.sistem'))->assertForbidden();
    }

    public function test_aksi_massal_nonaktifkan_aktifkan_dan_verifikasi_dengan_satu_audit_log(): void
    {
        Notification::fake();

        $admin = User::factory()->superAdmin()->create();
        $user1 = User::factory()->unverified()->create(['role' => Role::PemilikUsaha, 'is_active' => true]);
        $user2 = User::factory()->unverified()->create(['role' => Role::PemilikUsaha, 'is_active' => true]);

        Livewire::actingAs($admin)
            ->test(Panel::class)
            ->set('selectedIds', [(string) $user1->id, (string) $user2->id])
            ->call('bukaBulkNonaktif')
            ->set('bulkAlasan', 'Akun spam')
            ->call('konfirmasiBulkNonaktif');

        $this->assertFalse($user1->fresh()->is_active);
        $this->assertFalse($user2->fresh()->is_active);
        $this->assertSame(1, AdminAuditLog::where('aksi', 'bulk_nonaktifkan_akun')->count());

        Livewire::actingAs($admin)
            ->test(Panel::class)
            ->set('selectedIds', [(string) $user1->id, (string) $user2->id])
            ->call('bulkAktifkan');

        $this->assertTrue($user1->fresh()->is_active);
        $this->assertTrue($user2->fresh()->is_active);
        $this->assertSame(1, AdminAuditLog::where('aksi', 'bulk_aktifkan_akun')->count());

        Livewire::actingAs($admin)
            ->test(Panel::class)
            ->set('selectedIds', [(string) $user1->id, (string) $user2->id])
            ->call('bulkKirimVerifikasi');

        Notification::assertSentTo([$user1, $user2], VerifyEmail::class);
        $this->assertSame(1, AdminAuditLog::where('aksi', 'bulk_kirim_verifikasi')->count());
    }
}
