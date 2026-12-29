<?php

namespace Tests\Feature\Invoice;

use App\Enums\Role;
use App\Models\Invoice;
use App\Models\ItemInvoice;
use App\Models\Usaha;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublikDanPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_publik_dapat_diakses_tanpa_login(): void
    {
        $user = User::factory()->create(['role' => Role::PemilikUsaha, 'is_active' => true]);
        $usaha = Usaha::factory()->create(['user_id' => $user->id, 'nama_usaha' => 'Usaha Maju']);
        $invoice = Invoice::factory()->create([
            'usaha_id' => $usaha->id,
            'nomor_invoice' => 'INV/2026/12/0001',
            'token_publik' => 'token-valid-12345',
            'publik_aktif' => true,
        ]);
        ItemInvoice::factory()->create(['invoice_id' => $invoice->id, 'deskripsi' => 'Jasa Desain']);

        $this->get(route('publik.invoice', 'token-valid-12345'))
            ->assertOk()
            ->assertSee('INV/2026/12/0001')
            ->assertSee('Jasa Desain');
    }

    public function test_halaman_publik_mati_jika_dinonaktifkan_atau_akun_nonaktif(): void
    {
        $user = User::factory()->create(['role' => Role::PemilikUsaha, 'is_active' => true]);
        $usaha = Usaha::factory()->create(['user_id' => $user->id]);
        $invoice = Invoice::factory()->create([
            'usaha_id' => $usaha->id,
            'token_publik' => 'token-uji-mati',
            'publik_aktif' => false,
        ]);

        $this->get(route('publik.invoice', 'token-uji-mati'))->assertNotFound();

        $invoice->update(['publik_aktif' => true]);
        $user->update(['is_active' => false]);

        $this->get(route('publik.invoice', 'token-uji-mati'))->assertNotFound();
    }

    public function test_unduh_pdf_pemilik_dan_publik(): void
    {
        $userA = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usahaA = Usaha::factory()->create(['user_id' => $userA->id]);
        $invoice = Invoice::factory()->create([
            'usaha_id' => $usahaA->id,
            'nomor_invoice' => 'INV/2026/12/0001',
            'token_publik' => 'token-pdf-12345',
            'publik_aktif' => true,
        ]);
        ItemInvoice::factory()->create(['invoice_id' => $invoice->id]);

        $userB = User::factory()->create(['role' => Role::PemilikUsaha]);
        Usaha::factory()->create(['user_id' => $userB->id]);

        $this->actingAs($userA)
            ->get(route('invoice.pdf', $invoice))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($userB)
            ->get(route('invoice.pdf', $invoice))
            ->assertForbidden();

        $this->get(route('publik.invoice.pdf', 'token-pdf-12345'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
