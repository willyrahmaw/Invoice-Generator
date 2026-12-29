<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusInvoice;
use App\Livewire\Invoice\Berulang;
use App\Livewire\Invoice\Daftar;
use App\Livewire\Invoice\Form;
use App\Livewire\Pengaturan\Usaha as PengaturanUsaha;
use App\Livewire\Produk\Index as ProdukIndex;
use App\Models\Invoice;
use App\Models\InvoiceBerulang;
use App\Models\Klien;
use App\Models\Produk;
use App\Models\Usaha;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProduktivitasDanPublikTest extends TestCase
{
    use RefreshDatabase;

    public function test_katalog_produk_dapat_dikelola_dan_dipilih_di_form_invoice(): void
    {
        $user = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usaha = Usaha::factory()->create(['user_id' => $user->id]);

        Livewire::actingAs($user)
            ->test(ProdukIndex::class)
            ->call('bukaModalTambah')
            ->set('nama', 'Jasa Audit SEO')
            ->set('satuan', 'paket')
            ->set('harga_satuan', 750_000)
            ->call('simpan')
            ->assertHasNoErrors();

        $produk = Produk::where('usaha_id', $usaha->id)->where('nama', 'Jasa Audit SEO')->first();
        $this->assertNotNull($produk);

        Livewire::actingAs($user)
            ->test(Form::class)
            ->call('tambahDariKatalog', $produk->id)
            ->assertSet('items.0.deskripsi', 'Jasa Audit SEO')
            ->assertSet('items.0.harga_satuan', 750_000);
    }

    public function test_duplikat_invoice_membuat_draf_baru(): void
    {
        $user = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usaha = Usaha::factory()->create(['user_id' => $user->id]);
        $klien = Klien::factory()->create(['usaha_id' => $usaha->id]);

        $asal = Invoice::factory()->lunas()->create([
            'usaha_id' => $usaha->id,
            'klien_id' => $klien->id,
            'total' => 500_000,
        ]);
        $asal->items()->create([
            'deskripsi' => 'Retainer Bulanan',
            'jumlah' => 1,
            'satuan' => 'bulan',
            'harga_satuan' => 500_000,
            'subtotal' => 500_000,
            'urutan' => 0,
        ]);

        Livewire::actingAs($user)
            ->test(Daftar::class)
            ->call('duplikat', $asal->id);

        $draf = Invoice::where('usaha_id', $usaha->id)->where('status', StatusInvoice::Draf)->first();
        $this->assertNotNull($draf);
        $this->assertNull($draf->nomor_invoice);
        $this->assertSame(500_000, $draf->total);
        $this->assertCount(1, $draf->items);
    }

    public function test_invoice_berulang_dapat_dibuat_dan_diproses_artisan(): void
    {
        $user = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usaha = Usaha::factory()->create(['user_id' => $user->id]);
        $klien = Klien::factory()->create(['usaha_id' => $usaha->id]);

        Livewire::actingAs($user)
            ->test(Berulang::class)
            ->call('bukaModalTambah')
            ->set('judul', 'Langganan Hosting')
            ->set('klien_id', $klien->id)
            ->set('frekuensi', 'bulanan')
            ->set('tanggal_berikutnya', today()->toDateString())
            ->set('otomatis_terbit', true)
            ->set('items', [
                ['deskripsi' => 'Hosting Bulanan', 'jumlah' => 1, 'satuan' => 'bulan', 'harga_satuan' => 250_000],
            ])
            ->call('simpan')
            ->assertHasNoErrors();

        $this->artisan('invoice:proses-berulang')->assertSuccessful();

        $invoice = Invoice::where('usaha_id', $usaha->id)->first();
        $this->assertNotNull($invoice);
        $this->assertSame(StatusInvoice::BelumDibayar, $invoice->status);
        $this->assertNotNull($invoice->nomor_invoice);
        $this->assertSame(250_000, $invoice->total);

        $jadwal = InvoiceBerulang::where('usaha_id', $usaha->id)->first();
        $this->assertSame(today()->addMonth()->toDateString(), $jadwal->tanggal_berikutnya->toDateString());
    }

    public function test_qris_usaha_dan_unggah_bukti_transfer_dari_halaman_publik(): void
    {
        $disk = Storage::fake('public');

        $user = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usaha = Usaha::factory()->create(['user_id' => $user->id]);
        $qris = UploadedFile::fake()->image('qris.png', 200, 200);

        Livewire::actingAs($user)
            ->test(PengaturanUsaha::class)
            ->set('qrisUpload', $qris)
            ->call('simpan')
            ->assertHasNoErrors();

        $usaha->refresh();
        $this->assertNotNull($usaha->qris_path);
        $disk->assertExists($usaha->qris_path);

        $invoice = Invoice::factory()->create([
            'usaha_id' => $usaha->id,
            'status' => StatusInvoice::BelumDibayar,
            'token_publik' => 'token-bukti-123',
            'publik_aktif' => true,
        ]);

        $bukti = UploadedFile::fake()->image('bukti.jpg', 300, 400);

        $this->post(route('publik.invoice.bukti', 'token-bukti-123'), [
            'bukti_transfer' => $bukti,
            'catatan_transfer' => 'Transfer BCA a.n. Siti',
        ])->assertRedirect();

        $invoice->refresh();
        $this->assertNotNull($invoice->bukti_transfer_path);
        $this->assertSame('Transfer BCA a.n. Siti', $invoice->bukti_transfer_catatan);
        $disk->assertExists($invoice->bukti_transfer_path);
    }
}
