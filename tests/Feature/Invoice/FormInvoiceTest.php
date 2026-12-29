<?php

namespace Tests\Feature\Invoice;

use App\Enums\Role;
use App\Enums\StatusInvoice;
use App\Livewire\Invoice\Form;
use App\Models\Invoice;
use App\Models\Klien;
use App\Models\Usaha;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FormInvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_pemilik_usaha_dapat_menyimpan_draf_tanpa_nomor_dan_token(): void
    {
        $user = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usaha = Usaha::factory()->create(['user_id' => $user->id]);

        Livewire::actingAs($user)
            ->test(Form::class)
            ->set('items', [
                ['deskripsi' => 'Jasa Desain', 'jumlah' => 2, 'satuan' => 'paket', 'harga_satuan' => 500_000],
            ])
            ->call('simpanDraf')
            ->assertRedirect(route('invoice.daftar'));

        $invoice = Invoice::where('usaha_id', $usaha->id)->first();
        $this->assertNotNull($invoice);
        $this->assertSame(StatusInvoice::Draf, $invoice->status);
        $this->assertNull($invoice->nomor_invoice);
        $this->assertNull($invoice->token_publik);
        $this->assertSame(1_000_000, $invoice->total);
    }

    public function test_pemilik_usaha_dapat_menerbitkan_invoice_dengan_snapshot_dan_nomor_otomatis(): void
    {
        $user = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usaha = Usaha::factory()->create([
            'user_id' => $user->id,
            'nama_usaha' => 'Studio Jaya',
            'nama_bank' => 'BCA',
            'no_rekening' => '1234567890',
        ]);
        $klien = Klien::factory()->create([
            'usaha_id' => $usaha->id,
            'nama' => 'Siti Aminah',
        ]);

        Livewire::actingAs($user)
            ->test(Form::class)
            ->set('klien_id', $klien->id)
            ->set('tanggal_terbit', '2026-12-27')
            ->set('tanggal_jatuh_tempo', '2027-01-10')
            ->set('tipe_diskon', 'persen')
            ->set('nilai_diskon', 10)
            ->set('tarif_pajak', 11)
            ->set('items', [
                ['deskripsi' => 'Pengembangan Web', 'jumlah' => 1.5, 'satuan' => 'jam', 'harga_satuan' => 200_000],
            ])
            ->call('terbitkan')
            ->assertRedirect(route('invoice.daftar'));

        $invoice = Invoice::where('usaha_id', $usaha->id)->first();
        $this->assertNotNull($invoice);
        $this->assertSame(StatusInvoice::BelumDibayar, $invoice->status);
        $this->assertSame('INV/2026/12/0001', $invoice->nomor_invoice);
        $this->assertNotNull($invoice->token_publik);
        // 1.5 * 200.000 = 300.000; diskon 10% = 30.000 -> 270.000; pajak 11% = 29.700; total = 299.700
        $this->assertSame(300_000, $invoice->subtotal);
        $this->assertSame(30_000, $invoice->jumlah_diskon);
        $this->assertSame(29_700, $invoice->jumlah_pajak);
        $this->assertSame(299_700, $invoice->total);
        $this->assertSame('Studio Jaya', $invoice->snapshot_usaha['nama_usaha']);
        $this->assertSame('Siti Aminah', $invoice->snapshot_klien['nama']);
        $this->assertSame('1234567890', $invoice->snapshot_rekening['no_rekening']);
    }

    public function test_pemilik_usaha_dapat_menambah_klien_baru_dari_form_invoice(): void
    {
        $user = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usaha = Usaha::factory()->create(['user_id' => $user->id]);

        Livewire::actingAs($user)
            ->test(Form::class)
            ->set('klienBaruNama', 'Dewi Lestari')
            ->set('klienBaruPerusahaan', 'Batik Arum')
            ->call('simpanKlienBaru')
            ->assertDispatched('close-modal', 'modal-klien-baru');

        $klien = Klien::where('usaha_id', $usaha->id)->where('nama', 'Dewi Lestari')->first();
        $this->assertNotNull($klien);
    }

    public function test_tidak_dapat_mengedit_invoice_milik_usaha_lain_atau_berstatus_lunas(): void
    {
        $userA = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usahaA = Usaha::factory()->create(['user_id' => $userA->id]);

        $userB = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usahaB = Usaha::factory()->create(['user_id' => $userB->id]);

        $invoiceMilikB = Invoice::factory()->create(['usaha_id' => $usahaB->id]);
        $invoiceLunasA = Invoice::factory()->lunas()->create(['usaha_id' => $usahaA->id]);

        $this->actingAs($userA)
            ->get(route('invoice.edit', $invoiceMilikB))
            ->assertForbidden();

        $this->actingAs($userA)
            ->get(route('invoice.edit', $invoiceLunasA))
            ->assertForbidden();
    }
}
