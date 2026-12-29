<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Invoice;
use App\Models\Klien;
use App\Models\Usaha;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_pemilik_usaha_hanya_melihat_data_usahanya_sendiri(): void
    {
        $pemilikA = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usahaA = Usaha::factory()->create(['user_id' => $pemilikA->id, 'nama_usaha' => 'Usaha A']);
        $klienA = Klien::factory()->create(['usaha_id' => $usahaA->id, 'nama' => 'Klien Milik A']);

        Invoice::factory()->lunas()->create([
            'usaha_id' => $usahaA->id,
            'klien_id' => $klienA->id,
            'nomor_invoice' => 'INV/2026/12/0001',
            'total' => 1_000_000,
        ]);

        Invoice::factory()->terlambat()->create([
            'usaha_id' => $usahaA->id,
            'klien_id' => $klienA->id,
            'nomor_invoice' => 'INV/2026/12/0002',
            'total' => 500_000,
        ]);

        // Usaha B (tidak boleh muncul di dashboard Usaha A)
        $pemilikB = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usahaB = Usaha::factory()->create(['user_id' => $pemilikB->id, 'nama_usaha' => 'Usaha B']);
        $klienB = Klien::factory()->create(['usaha_id' => $usahaB->id, 'nama' => 'Klien Milik B']);
        Invoice::factory()->lunas()->create([
            'usaha_id' => $usahaB->id,
            'klien_id' => $klienB->id,
            'nomor_invoice' => 'INV/2026/12/9999',
            'total' => 9_000_000,
        ]);

        $this->actingAs($pemilikA)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('INV/2026/12/0001')
            ->assertSee('INV/2026/12/0002')
            ->assertSee('Terlambat')
            ->assertSee('Rp 1.000.000')
            ->assertSee('Rp 500.000')
            ->assertDontSee('INV/2026/12/9999')
            ->assertDontSee('Klien Milik B');
    }

    public function test_super_admin_melihat_ringkasan_platform(): void
    {
        $admin = User::factory()->superAdmin()->create();
        Usaha::factory()->create();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Panel Super Admin')
            ->assertSee('Total Pemilik Usaha')
            ->assertSee('Total Usaha');
    }
}
