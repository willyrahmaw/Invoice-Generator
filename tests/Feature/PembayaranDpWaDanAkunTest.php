<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusInvoice;
use App\Livewire\Invoice\Daftar;
use App\Livewire\Pengaturan\Akun;
use App\Models\Invoice;
use App\Models\Klien;
use App\Models\Usaha;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class PembayaranDpWaDanAkunTest extends TestCase
{
    use RefreshDatabase;

    public function test_pembayaran_bertahap_dp_hingga_lunas_dan_batal_lunas(): void
    {
        $user = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usaha = Usaha::factory()->create(['user_id' => $user->id]);
        $invoice = Invoice::factory()->create([
            'usaha_id' => $usaha->id,
            'status' => StatusInvoice::BelumDibayar,
            'total' => 1_000_000,
            'total_dibayar' => 0,
            'token_publik' => 'token-dp-123',
            'publik_aktif' => true,
        ]);

        // Bayar DP 400.000
        Livewire::actingAs($user)
            ->test(Daftar::class)
            ->call('bukaModalLunas', $invoice->id)
            ->set('jumlahBayar', 400_000)
            ->set('tanggalBayar', '2026-12-27')
            ->set('catatanBayar', 'DP 40%')
            ->call('konfirmasiLunas')
            ->assertHasNoErrors();

        $invoice->refresh();
        $this->assertSame(StatusInvoice::BelumDibayar, $invoice->status);
        $this->assertSame(400_000, $invoice->total_dibayar);
        $this->assertSame(600_000, $invoice->sisaTagihan());

        $this->get(route('publik.invoice', 'token-dp-123'))
            ->assertOk()
            ->assertSee('Rp 600.000');

        // Pelunasan 600.000
        Livewire::actingAs($user)
            ->test(Daftar::class)
            ->call('bukaModalLunas', $invoice->id)
            ->set('jumlahBayar', 600_000)
            ->set('tanggalBayar', '2026-12-28')
            ->set('catatanBayar', 'Pelunasan')
            ->call('konfirmasiLunas');

        $invoice->refresh();
        $this->assertSame(StatusInvoice::Lunas, $invoice->status);
        $this->assertSame(1_000_000, $invoice->total_dibayar);
        $this->assertSame(0, $invoice->sisaTagihan());
        $this->assertCount(2, $invoice->pembayarans);

        // Batalkan lunas
        Livewire::actingAs($user)
            ->test(Daftar::class)
            ->call('batalkanLunas', $invoice->id);

        $invoice->refresh();
        $this->assertSame(StatusInvoice::BelumDibayar, $invoice->status);
        $this->assertSame(0, $invoice->total_dibayar);
        $this->assertCount(0, $invoice->pembayarans);
    }

    public function test_pengingat_whatsapp_manual_memformat_nomor_dan_pesan(): void
    {
        $user = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usaha = Usaha::factory()->create(['user_id' => $user->id]);
        $klien = Klien::factory()->create([
            'usaha_id' => $usaha->id,
            'nama' => 'Siti Aminah',
            'telepon' => '0812-3456-7890',
        ]);
        $invoice = Invoice::factory()->terlambat()->create([
            'usaha_id' => $usaha->id,
            'klien_id' => $klien->id,
            'nomor_invoice' => 'INV/2026/12/0009',
            'total' => 750_000,
            'total_dibayar' => 250_000,
            'token_publik' => 'token-wa-99',
        ]);

        Livewire::actingAs($user)
            ->test(Daftar::class)
            ->call('bukaModalIngatkanWa', $invoice->id)
            ->assertSet('waNomor', '6281234567890')
            ->assertDispatched('open-modal', 'modal-ingatkan-wa');
    }

    public function test_profil_akun_dan_ubah_kata_sandi(): void
    {
        $user = User::factory()->create([
            'name' => 'Nama Lama',
            'email' => 'lama@usaha.test',
            'password' => Hash::make('rahasia123'),
        ]);

        Livewire::actingAs($user)
            ->test(Akun::class)
            ->set('name', 'Nama Baru')
            ->call('simpanProfil')
            ->assertHasNoErrors();

        $this->assertSame('Nama Baru', $user->fresh()->name);

        // Kata sandi saat ini salah
        Livewire::actingAs($user)
            ->test(Akun::class)
            ->set('current_password', 'salah')
            ->set('password', 'baru12345')
            ->set('password_confirmation', 'baru12345')
            ->call('ubahKataSandi')
            ->assertHasErrors(['current_password']);

        // Kata sandi saat ini benar
        Livewire::actingAs($user)
            ->test(Akun::class)
            ->set('current_password', 'rahasia123')
            ->set('password', 'baru12345')
            ->set('password_confirmation', 'baru12345')
            ->call('ubahKataSandi')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('baru12345', $user->fresh()->password));
    }
}
