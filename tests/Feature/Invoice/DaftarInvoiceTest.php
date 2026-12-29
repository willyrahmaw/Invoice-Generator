<?php

namespace Tests\Feature\Invoice;

use App\Enums\Role;
use App\Enums\StatusInvoice;
use App\Livewire\Invoice\Daftar;
use App\Models\Invoice;
use App\Models\Klien;
use App\Models\Usaha;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DaftarInvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_cari_dan_filter_status_termasuk_terlambat(): void
    {
        $user = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usaha = Usaha::factory()->create(['user_id' => $user->id]);
        $klien = Klien::factory()->create(['usaha_id' => $usaha->id, 'nama' => 'Siti Aminah']);

        Invoice::factory()->lunas()->create([
            'usaha_id' => $usaha->id,
            'klien_id' => $klien->id,
            'nomor_invoice' => 'INV/2026/12/0001',
        ]);

        Invoice::factory()->terlambat()->create([
            'usaha_id' => $usaha->id,
            'klien_id' => $klien->id,
            'nomor_invoice' => 'INV/2026/12/0002',
        ]);

        Livewire::actingAs($user)
            ->test(Daftar::class)
            ->set('filterStatus', 'terlambat')
            ->assertSee('INV/2026/12/0002')
            ->assertDontSee('INV/2026/12/0001')
            ->set('filterStatus', '')
            ->set('cari', '0001')
            ->assertSee('INV/2026/12/0001')
            ->assertDontSee('INV/2026/12/0002');
    }

    public function test_tandai_lunas_dan_batalkan_lunas(): void
    {
        $user = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usaha = Usaha::factory()->create(['user_id' => $user->id]);
        $invoice = Invoice::factory()->create([
            'usaha_id' => $usaha->id,
            'status' => StatusInvoice::BelumDibayar,
        ]);

        Livewire::actingAs($user)
            ->test(Daftar::class)
            ->call('bukaModalLunas', $invoice->id)
            ->set('tanggalBayar', '2026-12-27')
            ->call('konfirmasiLunas');

        $invoice->refresh();
        $this->assertSame(StatusInvoice::Lunas, $invoice->status);
        $this->assertSame('2026-12-27', $invoice->tanggal_bayar->toDateString());

        Livewire::actingAs($user)
            ->test(Daftar::class)
            ->call('batalkanLunas', $invoice->id);

        $invoice->refresh();
        $this->assertSame(StatusInvoice::BelumDibayar, $invoice->status);
        $this->assertNull($invoice->tanggal_bayar);
    }

    public function test_hanya_draf_yang_bisa_dihapus_sedangkan_terbit_hanya_bisa_dibatalkan(): void
    {
        $user = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usaha = Usaha::factory()->create(['user_id' => $user->id]);

        $draf = Invoice::factory()->draf()->create(['usaha_id' => $usaha->id]);
        $terbit = Invoice::factory()->create(['usaha_id' => $usaha->id, 'status' => StatusInvoice::BelumDibayar]);

        Livewire::actingAs($user)
            ->test(Daftar::class)
            ->call('bukaModalHapus', $draf->id)
            ->call('konfirmasiHapus');

        $this->assertDatabaseMissing('invoices', ['id' => $draf->id]);

        Livewire::actingAs($user)
            ->test(Daftar::class)
            ->call('bukaModalHapus', $terbit->id)
            ->assertForbidden();

        Livewire::actingAs($user)
            ->test(Daftar::class)
            ->call('bukaModalBatal', $terbit->id)
            ->call('konfirmasiBatal');

        $this->assertSame(StatusInvoice::Batal, $terbit->fresh()->status);
    }

    public function test_toggle_publik_aktif(): void
    {
        $user = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usaha = Usaha::factory()->create(['user_id' => $user->id]);
        $invoice = Invoice::factory()->create([
            'usaha_id' => $usaha->id,
            'publik_aktif' => true,
        ]);

        Livewire::actingAs($user)
            ->test(Daftar::class)
            ->call('bukaModalBagikan', $invoice->id)
            ->call('togglePublik');

        $this->assertFalse($invoice->fresh()->publik_aktif);
    }
}
