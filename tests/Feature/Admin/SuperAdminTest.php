<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Livewire\Admin\Panel;
use App\Models\Invoice;
use App\Models\Klien;
use App\Models\Usaha;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_perintah_artisan_membuat_super_admin(): void
    {
        $this->artisan('admin:buat', [
            '--nama' => 'Admin Utama',
            '--email' => 'super@invoiceku.test',
            '--password' => 'rahasia123',
        ])->assertSuccessful();

        $admin = User::where('email', 'super@invoiceku.test')->first();
        $this->assertNotNull($admin);
        $this->assertSame(Role::SuperAdmin, $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertNotNull($admin->email_verified_at);
    }

    public function test_pemilik_usaha_ditolak_mengakses_panel_admin(): void
    {
        $pemilik = User::factory()->create(['role' => Role::PemilikUsaha]);
        Usaha::factory()->create(['user_id' => $pemilik->id]);

        $this->actingAs($pemilik)
            ->get(route('admin.panel'))
            ->assertForbidden();
    }

    public function test_super_admin_dapat_menonaktifkan_dan_mengaktifkan_akun_pemilik_usaha(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $pemilik = User::factory()->create([
            'name' => 'Budi Usaha',
            'role' => Role::PemilikUsaha,
            'is_active' => true,
        ]);
        $usaha = Usaha::factory()->create(['user_id' => $pemilik->id]);
        $invoice = Invoice::factory()->create([
            'usaha_id' => $usaha->id,
            'token_publik' => 'token-pemilik-aktif',
            'publik_aktif' => true,
        ]);

        $this->get(route('publik.invoice', $invoice->token_publik))->assertOk();

        Livewire::actingAs($admin)
            ->test(Panel::class)
            ->set('cari', 'Budi Usaha')
            ->assertSee('Budi Usaha')
            ->call('toggleStatus', $pemilik->id);

        $this->assertFalse($pemilik->fresh()->is_active);

        // Link publik invoice ikut mati saat akun dinonaktifkan
        $this->get(route('publik.invoice', $invoice->token_publik))->assertNotFound();

        // Aktifkan kembali
        Livewire::actingAs($admin)
            ->test(Panel::class)
            ->call('toggleStatus', $pemilik->id);

        $this->assertTrue($pemilik->fresh()->is_active);
        $this->get(route('publik.invoice', $invoice->token_publik))->assertOk();
    }

    public function test_super_admin_dapat_membuat_usaha_dan_invoice_sendiri_tanpa_bisa_ubah_invoice_orang_lain(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $usahaAdmin = Usaha::factory()->create(['user_id' => $admin->id, 'nama_usaha' => 'Usaha Admin']);
        $klienAdmin = Klien::factory()->create(['usaha_id' => $usahaAdmin->id]);

        $pemilikLain = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usahaLain = Usaha::factory()->create(['user_id' => $pemilikLain->id]);
        $invoiceLain = Invoice::factory()->create(['usaha_id' => $usahaLain->id]);

        $this->actingAs($admin)
            ->get(route('invoice.buat'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('invoice.edit', $invoiceLain))
            ->assertForbidden();
    }
}
