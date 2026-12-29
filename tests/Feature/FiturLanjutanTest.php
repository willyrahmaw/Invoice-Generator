<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusInvoice;
use App\Enums\StatusPenawaran;
use App\Livewire\Admin\PengaturanWebsite as AdminPengaturanWebsite;
use App\Livewire\Invoice\Daftar as InvoiceDaftar;
use App\Livewire\Klien\Detail as KlienDetail;
use App\Livewire\Penawaran\Daftar as PenawaranDaftar;
use App\Livewire\Penawaran\Form as PenawaranForm;
use App\Livewire\Pengaturan\Usaha as PengaturanUsaha;
use App\Livewire\Pengeluaran\Index as PengeluaranIndex;
use App\Livewire\SuratJalan\Form as SuratJalanForm;
use App\Models\Invoice;
use App\Models\ItemInvoice;
use App\Models\Klien;
use App\Models\Pengeluaran;
use App\Models\Penawaran;
use App\Models\SuratJalan;
use App\Models\Usaha;
use App\Models\User;
use App\Services\BackupDataUsaha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

class FiturLanjutanTest extends TestCase
{
    use RefreshDatabase;

    private function buatPemilikUsaha(): array
    {
        $user = User::factory()->create([
            'role' => Role::PemilikUsaha,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $usaha = Usaha::create([
            'user_id' => $user->id,
            'nama_usaha' => 'Studio Kreatif Nusantara',
            'nama_bank' => 'BCA',
            'no_rekening' => '111222333',
            'atas_nama_rekening' => 'Studio Kreatif',
        ]);

        return [$user, $usaha];
    }

    public function test_pengaturan_multi_rekening_dan_upload_stempel(): void
    {
        Storage::fake('public');
        [$user, $usaha] = $this->buatPemilikUsaha();

        $stempel = UploadedFile::fake()->image('stempel.png', 200, 200);

        Livewire::actingAs($user)
            ->test(PengaturanUsaha::class)
            ->set('rekeningBaruBank', 'Mandiri')
            ->set('rekeningBaruNomor', '137000999888')
            ->set('rekeningBaruAtasNama', 'Budi Santoso')
            ->call('tambahRekening')
            ->set('stempelUpload', $stempel)
            ->call('simpan');

        $usaha->refresh();
        $this->assertNotNull($usaha->stempel_path);
        $this->assertTrue(Storage::disk('public')->exists($usaha->stempel_path));
        $this->assertEquals(2, $usaha->rekeningUsahas()->count());

        $mandiri = $usaha->rekeningUsahas()->where('nama_bank', 'Mandiri')->first();
        Livewire::actingAs($user)
            ->test(PengaturanUsaha::class)
            ->call('jadikanRekeningUtama', $mandiri->id);

        $usaha->refresh();
        $this->assertEquals('Mandiri', $usaha->nama_bank);
        $this->assertEquals('137000999888', $usaha->no_rekening);
    }

    public function test_kuitansi_pdf_hanya_tersedia_untuk_invoice_lunas(): void
    {
        [$user, $usaha] = $this->buatPemilikUsaha();
        $klien = Klien::create([
            'usaha_id' => $usaha->id,
            'nama' => 'Siti Aminah',
        ]);

        $invoice = Invoice::create([
            'usaha_id' => $usaha->id,
            'klien_id' => $klien->id,
            'nomor_invoice' => 'INV/2026/12/0001',
            'status' => StatusInvoice::BelumDibayar,
            'tanggal_terbit' => now()->toDateString(),
            'tanggal_jatuh_tempo' => now()->addDays(7)->toDateString(),
            'subtotal' => 500000,
            'total' => 500000,
            'token_publik' => Str::random(32),
            'publik_aktif' => true,
        ]);

        ItemInvoice::create([
            'invoice_id' => $invoice->id,
            'deskripsi' => 'Jasa Desain Logo',
            'jumlah' => 1,
            'satuan' => 'paket',
            'harga_satuan' => 500000,
            'subtotal' => 500000,
            'urutan' => 0,
        ]);

        $this->actingAs($user)
            ->get(route('invoice.kuitansi', $invoice))
            ->assertForbidden();

        $this->get(route('publik.invoice.kuitansi', $invoice->token_publik))
            ->assertNotFound();

        $invoice->update([
            'status' => StatusInvoice::Lunas,
            'tanggal_bayar' => now()->toDateString(),
            'total_dibayar' => 500000,
        ]);

        $this->actingAs($user)
            ->get(route('invoice.kuitansi', $invoice))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get(route('publik.invoice.kuitansi', $invoice->token_publik))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_detail_riwayat_klien_hanya_dapat_diakses_pemilik_usaha(): void
    {
        [$user1, $usaha1] = $this->buatPemilikUsaha();
        [$user2] = $this->buatPemilikUsaha();

        $klien = Klien::create([
            'usaha_id' => $usaha1->id,
            'nama' => 'PT Maju Jaya',
        ]);

        Invoice::create([
            'usaha_id' => $usaha1->id,
            'klien_id' => $klien->id,
            'nomor_invoice' => 'INV/2026/12/0010',
            'status' => StatusInvoice::Lunas,
            'tanggal_terbit' => now()->toDateString(),
            'tanggal_jatuh_tempo' => now()->addDays(7)->toDateString(),
            'subtotal' => 1500000,
            'total' => 1500000,
            'total_dibayar' => 1500000,
        ]);

        $this->actingAs($user1)
            ->get(route('klien.detail', $klien))
            ->assertOk()
            ->assertSee('PT Maju Jaya')
            ->assertSee('INV/2026/12/0010');

        Livewire::actingAs($user2)
            ->test(KlienDetail::class, ['klien' => $klien])
            ->assertForbidden();
    }

    public function test_penawaran_harga_publik_pdf_dan_konversi_satu_klik_ke_invoice(): void
    {
        [$user, $usaha] = $this->buatPemilikUsaha();
        $klien = Klien::create([
            'usaha_id' => $usaha->id,
            'nama' => 'Kopi Senja',
        ]);

        Livewire::actingAs($user)
            ->test(PenawaranForm::class)
            ->set('klien_id', $klien->id)
            ->set('items', [
                [
                    'deskripsi' => 'Pembuatan Website Toko',
                    'jumlah' => 1,
                    'satuan' => 'paket',
                    'harga_satuan' => 2500000,
                ],
            ])
            ->call('terbitkan')
            ->assertRedirect(route('penawaran.daftar'));

        $penawaran = Penawaran::where('usaha_id', $usaha->id)->firstOrFail();
        $this->assertEquals(StatusPenawaran::Terkirim, $penawaran->status);
        $this->assertStringStartsWith('QUO/', $penawaran->nomor_penawaran);
        $this->assertEquals(2500000, $penawaran->total);

        $this->get(route('publik.penawaran', $penawaran->token_publik))
            ->assertOk()
            ->assertSee('Pembuatan Website Toko')
            ->assertSee($penawaran->nomor_penawaran);

        $this->get(route('publik.penawaran.pdf', $penawaran->token_publik))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        Livewire::actingAs($user)
            ->test(PenawaranDaftar::class)
            ->call('jadikanInvoice', $penawaran->id)
            ->assertRedirect();

        $penawaran->refresh();
        $this->assertEquals(StatusPenawaran::Disetujui, $penawaran->status);
        $this->assertNotNull($penawaran->invoice_id);

        /** @var Invoice $invoice */
        $invoice = Invoice::with('items')->findOrFail($penawaran->invoice_id);
        $this->assertEquals(StatusInvoice::Draf, $invoice->status);
        $this->assertEquals(2500000, $invoice->total);
        $this->assertCount(1, $invoice->items);
        $this->assertEquals('Pembuatan Website Toko', $invoice->items[0]->deskripsi);
    }

    public function test_klien_dapat_menyetujui_atau_menolak_penawaran_di_halaman_publik(): void
    {
        [$user, $usaha] = $this->buatPemilikUsaha();
        $klien = Klien::create(['usaha_id' => $usaha->id, 'nama' => 'Toko Berkah']);

        $penawaran = Penawaran::create([
            'usaha_id' => $usaha->id,
            'klien_id' => $klien->id,
            'nomor_penawaran' => 'QUO/2026/12/0005',
            'status' => StatusPenawaran::Terkirim,
            'tanggal_penawaran' => now()->toDateString(),
            'berlaku_hingga' => now()->addDays(7)->toDateString(),
            'subtotal' => 750000,
            'total' => 750000,
            'token_publik' => Str::random(32),
            'publik_aktif' => true,
        ]);

        $this->post(route('publik.penawaran.respon', $penawaran->token_publik), [
            'keputusan' => 'setuju',
            'catatan_klien' => 'Oke deal, silakan lanjut invoice.',
        ])->assertRedirect();

        $penawaran->refresh();
        $this->assertEquals(StatusPenawaran::Disetujui, $penawaran->status);
        $this->assertEquals('Oke deal, silakan lanjut invoice.', $penawaran->catatan_klien);
        $this->assertNotNull($penawaran->direspon_at);
    }

    public function test_ekspor_csv_dan_surat_jalan_pdf(): void
    {
        [$user, $usaha] = $this->buatPemilikUsaha();
        $klien = Klien::create(['usaha_id' => $usaha->id, 'nama' => 'CV Bintang']);

        $draf = Invoice::create([
            'usaha_id' => $usaha->id,
            'klien_id' => $klien->id,
            'status' => StatusInvoice::Draf,
            'tanggal_terbit' => now()->toDateString(),
            'tanggal_jatuh_tempo' => now()->addDays(7)->toDateString(),
            'subtotal' => 100000,
            'total' => 100000,
        ]);

        $terbit = Invoice::create([
            'usaha_id' => $usaha->id,
            'klien_id' => $klien->id,
            'nomor_invoice' => 'INV/2026/12/0099',
            'status' => StatusInvoice::BelumDibayar,
            'tanggal_terbit' => now()->toDateString(),
            'tanggal_jatuh_tempo' => now()->addDays(7)->toDateString(),
            'subtotal' => 300000,
            'total' => 300000,
        ]);

        ItemInvoice::create([
            'invoice_id' => $terbit->id,
            'deskripsi' => 'Printer Thermal 80mm',
            'jumlah' => 2,
            'satuan' => 'unit',
            'harga_satuan' => 150000,
            'subtotal' => 300000,
            'urutan' => 0,
        ]);

        $this->actingAs($user)
            ->get(route('invoice.surat-jalan', $draf))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('invoice.surat-jalan', $terbit))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        Livewire::actingAs($user)
            ->test(InvoiceDaftar::class)
            ->call('eksporCsv')
            ->assertFileDownloaded('rekap-invoice-'.now()->format('Y-m-d').'.csv');
    }

    public function test_modul_surat_jalan_terpisah_dengan_toggle_kurir(): void
    {
        [$user, $usaha] = $this->buatPemilikUsaha();
        $klien = Klien::create(['usaha_id' => $usaha->id, 'nama' => 'PT Logistik Nusantara']);

        // Buat tanpa kurir (OFF)
        Livewire::actingAs($user)
            ->test(SuratJalanForm::class)
            ->set('klien_id', $klien->id)
            ->set('pakai_kurir', false)
            ->set('items', [
                ['deskripsi' => 'Kertas Thermal 80mm', 'jumlah' => 10, 'satuan' => 'roll', 'keterangan' => ''],
            ])
            ->call('simpan')
            ->assertRedirect(route('surat-jalan.daftar'));

        $sjTanpaKurir = SuratJalan::where('usaha_id', $usaha->id)->firstOrFail();
        $this->assertFalse($sjTanpaKurir->pakai_kurir);
        $this->assertNull($sjTanpaKurir->nama_ekspedisi);

        $this->actingAs($user)
            ->get(route('surat-jalan.pdf', $sjTanpaKurir))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Buat dengan kurir (ON)
        Livewire::actingAs($user)
            ->test(SuratJalanForm::class)
            ->set('klien_id', $klien->id)
            ->set('pakai_kurir', true)
            ->set('nama_ekspedisi', 'JNE')
            ->set('nama_kurir', 'Agus')
            ->set('no_resi_plat', 'JP123456')
            ->set('items', [
                ['deskripsi' => 'Scanner Barcode', 'jumlah' => 2, 'satuan' => 'unit', 'keterangan' => ''],
            ])
            ->call('simpan')
            ->assertRedirect(route('surat-jalan.daftar'));

        $sjPakaiKurir = SuratJalan::where('usaha_id', $usaha->id)->latest('id')->firstOrFail();
        $this->assertTrue($sjPakaiKurir->pakai_kurir);
        $this->assertEquals('JNE', $sjPakaiKurir->nama_ekspedisi);
        $this->assertEquals('Agus', $sjPakaiKurir->nama_kurir);

        $this->actingAs($user)
            ->get(route('surat-jalan.pdf', $sjPakaiKurir))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_unduh_backup_zip_berisi_seluruh_file_dan_laporan_excel(): void
    {
        Storage::fake('public');
        [$user, $usaha] = $this->buatPemilikUsaha();

        $logoPath = UploadedFile::fake()->image('logo.png', 100, 100)->store('logo-usaha', 'public');
        $usaha->update(['logo_path' => $logoPath]);

        $klien = Klien::create(['usaha_id' => $usaha->id, 'nama' => 'Toko Harapan']);
        Invoice::create([
            'usaha_id' => $usaha->id,
            'klien_id' => $klien->id,
            'nomor_invoice' => 'INV/2026/12/0555',
            'status' => StatusInvoice::Lunas,
            'tanggal_terbit' => now()->toDateString(),
            'tanggal_jatuh_tempo' => now()->addDays(7)->toDateString(),
            'subtotal' => 450000,
            'total' => 450000,
            'total_dibayar' => 450000,
        ]);

        $zipPath = app(BackupDataUsaha::class)->buatArchive($usaha);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipPath) === true);

        $this->assertNotFalse($zip->locateName('README.txt'));
        $this->assertNotFalse($zip->locateName('laporan/01-rekap-invoice.csv'));
        $this->assertNotFalse($zip->locateName('laporan/02-detail-item-invoice.csv'));
        $this->assertNotFalse($zip->locateName('laporan/03-pembayaran-invoice.csv'));
        $this->assertNotFalse($zip->locateName('laporan/04-penawaran-harga.csv'));
        $this->assertNotFalse($zip->locateName('laporan/05-surat-jalan.csv'));
        $this->assertNotFalse($zip->locateName('laporan/06-daftar-klien.csv'));
        $this->assertNotFalse($zip->locateName('laporan/07-katalog-produk.csv'));
        $this->assertNotFalse($zip->locateName('files/usaha/'.basename($logoPath)));
        $zip->close();
        @unlink($zipPath);

        $this->actingAs($user)
            ->get(route('pengaturan.backup.unduh'))
            ->assertOk()
            ->assertHeader('content-type', 'application/zip');
    }

    public function test_satu_akun_dapat_membuat_dan_beralih_multi_usaha(): void
    {
        [$user1, $usaha1] = $this->buatPemilikUsaha();
        [$user2, $usahaLain] = $this->buatPemilikUsaha();

        Livewire::actingAs($user1)
            ->test(PengaturanUsaha::class)
            ->set('usahaBaruNama', 'Kedai Kopi Nusantara')
            ->set('usahaBaruTelepon', '08123456789')
            ->call('buatUsahaBaru')
            ->assertRedirect();

        $user1->refresh();
        $this->assertEquals(2, $user1->usahas()->count());
        $this->assertEquals('Kedai Kopi Nusantara', $user1->usaha->nama_usaha);

        $this->actingAs($user1)
            ->post(route('usaha.ganti', $usaha1))
            ->assertRedirect(route('dashboard'));

        $this->assertEquals($usaha1->id, $user1->fresh()->usaha->id);

        $this->actingAs($user1)
            ->post(route('usaha.ganti', $usahaLain))
            ->assertForbidden();
    }

    public function test_staf_memiliki_akses_terbatas_dan_tidak_bisa_ubah_pengaturan_atau_hapus_data(): void
    {
        [$pemilik, $usaha] = $this->buatPemilikUsaha();
        $klien = Klien::create(['usaha_id' => $usaha->id, 'nama' => 'Klien Utama']);
        $draf = Invoice::create([
            'usaha_id' => $usaha->id,
            'klien_id' => $klien->id,
            'status' => StatusInvoice::Draf,
            'tanggal_terbit' => now()->toDateString(),
            'tanggal_jatuh_tempo' => now()->addDays(7)->toDateString(),
            'subtotal' => 200000,
            'total' => 200000,
        ]);

        Livewire::actingAs($pemilik)
            ->test(PengaturanUsaha::class)
            ->set('stafNama', 'Rina Kasir')
            ->set('stafEmail', 'rina@usaha.test')
            ->set('stafPassword', 'password123')
            ->set('stafJabatan', 'Admin Kasir')
            ->call('tambahStaf');

        $staf = User::where('email', 'rina@usaha.test')->firstOrFail();
        $this->assertEquals(Role::Staf, $staf->role);
        $this->assertEquals($usaha->id, $staf->usaha?->id);

        // Staf bisa buka dashboard, invoice, surat jalan, dan pengeluaran
        $this->actingAs($staf)->get(route('dashboard'))->assertOk();
        $this->actingAs($staf)->get(route('invoice.buat'))->assertOk();
        $this->actingAs($staf)->get(route('surat-jalan.buat'))->assertOk();
        $this->actingAs($staf)->get(route('pengeluaran.index'))->assertOk();

        // Staf TIDAK bisa buka pengaturan usaha atau unduh backup
        $this->actingAs($staf)->get(route('pengaturan.usaha'))->assertForbidden();
        $this->actingAs($staf)->get(route('pengaturan.backup.unduh'))->assertForbidden();

        // Staf TIDAK bisa menghapus invoice draf atau klien
        $this->assertFalse($staf->can('delete', $draf));
        $this->assertFalse($staf->can('delete', $klien));
    }

    public function test_pengeluaran_tampil_di_dashboard_dan_masuk_ke_backup_zip(): void
    {
        [$user, $usaha] = $this->buatPemilikUsaha();

        Livewire::actingAs($user)
            ->test(PengeluaranIndex::class)
            ->set('kategori', 'Operasional')
            ->set('deskripsi', 'Biaya Internet Kantor')
            ->set('tanggal', now()->toDateString())
            ->set('nominal', 350000)
            ->call('simpan');

        $this->assertDatabaseHas('pengeluarans', [
            'usaha_id' => $usaha->id,
            'deskripsi' => 'Biaya Internet Kantor',
            'nominal' => 350000,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Grafik Pemasukan vs Pengeluaran')
            ->assertSee('Rp 350.000');

        $zipPath = app(BackupDataUsaha::class)->buatArchive($usaha);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipPath) === true);
        $this->assertNotFalse($zip->locateName('laporan/08-pengeluaran.csv'));
        $zip->close();
        @unlink($zipPath);
    }

    public function test_visitor_tracker_menangkap_ip_dan_user_agent_serta_halaman_admin_visitor(): void
    {
        $this->withHeaders([
            'REMOTE_ADDR' => '103.21.45.67',
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0.0.0 Safari/537.36',
        ])->get('/login')->assertOk();

        $this->assertDatabaseHas('visitor_logs', [
            'ip_address' => '103.21.45.67',
            'browser' => 'Chrome',
            'platform' => 'Windows',
            'perangkat' => 'Desktop',
            'path' => '/login',
        ]);

        $admin = User::factory()->create([
            'role' => Role::SuperAdmin,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.visitor'))
            ->assertOk()
            ->assertSee('103.21.45.67')
            ->assertSee('Chrome');
    }

    public function test_super_admin_dapat_mengubah_pengaturan_website(): void
    {
        $admin = User::factory()->create([
            'role' => Role::SuperAdmin,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        Livewire::actingAs($admin)
            ->test(AdminPengaturanWebsite::class)
            ->set('nama_aplikasi', 'FakturKu Pro')
            ->set('email_admin', 'support@fakturku.id')
            ->set('tagline', 'Invoice Cepat UMKM Indonesia')
            ->call('simpan');

        $this->assertDatabaseHas('pengaturan_websites', [
            'nama_aplikasi' => 'FakturKu Pro',
            'email_admin' => 'support@fakturku.id',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.pengaturan-website'))
            ->assertOk()
            ->assertSee('FakturKu Pro');
    }
}
