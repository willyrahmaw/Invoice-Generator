<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\StatusInvoice;
use App\Enums\TipeDiskon;
use App\Models\Invoice;
use App\Models\ItemInvoice;
use App\Models\Klien;
use App\Models\Usaha;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Super Admin
        User::updateOrCreate(
            ['email' => 'admin@invoiceku.test'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'role' => Role::SuperAdmin,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // Akun Nonaktif untuk pengujian
        User::updateOrCreate(
            ['email' => 'nonaktif@usaha.test'],
            [
                'name' => 'Akun Nonaktif',
                'password' => Hash::make('password'),
                'role' => Role::PemilikUsaha,
                'is_active' => false,
                'email_verified_at' => now(),
            ]
        );

        // Pemilik Usaha Utama
        $pemilik = User::updateOrCreate(
            ['email' => 'budi@usaha.test'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'role' => Role::PemilikUsaha,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $usaha = Usaha::updateOrCreate(
            ['user_id' => $pemilik->id],
            [
                'nama_usaha' => 'Studio Kreatif Nusantara',
                'alamat' => 'Jl. Kemang Raya No. 45, Jakarta Selatan',
                'telepon' => '0812-3456-7890',
                'email' => 'halo@studiokreatif.id',
                'nama_bank' => 'BCA',
                'no_rekening' => '5240987654',
                'atas_nama_rekening' => 'Budi Santoso',
                'catatan_default' => 'Terima kasih atas kepercayaan Anda. Pembayaran dapat ditransfer ke rekening BCA di atas.',
                'tarif_pajak_default' => 0,
            ]
        );

        // Jika sudah ada invoice, jangan duplikasi seeder
        if ($usaha->invoices()->exists()) {
            return;
        }

        $daftarKlien = collect([
            ['nama' => 'Siti Aminah', 'perusahaan' => 'Kopi Senja Indonesia', 'email' => 'siti@kopisenja.id', 'telepon' => '0813-1111-2222', 'alamat' => 'Jl. Dago No. 12, Bandung'],
            ['nama' => 'Andi Wijaya', 'perusahaan' => 'CV Maju Bersama', 'email' => 'andi@majubersama.co.id', 'telepon' => '0815-3333-4444', 'alamat' => 'Jl. Basuki Rahmat No. 88, Surabaya'],
            ['nama' => 'Dewi Lestari', 'perusahaan' => 'Batik Sekar Arum', 'email' => 'dewi@sekararum.com', 'telepon' => '0817-5555-6666', 'alamat' => 'Jl. Malioboro No. 21, Yogyakarta'],
            ['nama' => 'Rizky Pratama', 'perusahaan' => 'Toko Sehat Alami', 'email' => 'rizky@sehatalami.id', 'telepon' => '0818-7777-8888', 'alamat' => 'Jl. Sudirman No. 10, Semarang'],
        ])->map(fn (array $data) => Klien::create(['usaha_id' => $usaha->id, ...$data]));

        $urutanGlobal = 1;

        // 12 bulan invoice lunas untuk grafik pemasukan
        $nominalBulanan = [
            2_500_000, 3_200_000, 1_800_000, 4_500_000,
            3_750_000, 5_100_000, 4_200_000, 6_000_000,
            5_400_000, 7_250_000, 6_800_000, 8_500_000,
        ];

        foreach ($nominalBulanan as $index => $nominal) {
            $bulanLalu = 11 - $index;
            $tanggalTerbit = now()->subMonths($bulanLalu)->startOfMonth()->addDays(3);
            $tanggalBayar = $tanggalTerbit->copy()->addDays(5);
            $klien = $daftarKlien[$index % $daftarKlien->count()];

            $invoice = $this->buatInvoiceDenganItem(
                usaha: $usaha,
                klien: $klien,
                nomor: sprintf('INV/%s/%04d', $tanggalTerbit->format('Y/m'), $urutanGlobal++),
                status: StatusInvoice::Lunas,
                tanggalTerbit: $tanggalTerbit->toDateString(),
                tanggalJatuhTempo: $tanggalTerbit->copy()->addDays(14)->toDateString(),
                tanggalBayar: $tanggalBayar->toDateString(),
                deskripsi: 'Jasa Desain & Pengembangan Website',
                harga: $nominal,
            );
        }

        // 2 Invoice Belum Dibayar (belum jatuh tempo)
        $this->buatInvoiceDenganItem(
            usaha: $usaha,
            klien: $daftarKlien[0],
            nomor: sprintf('INV/%s/%04d', now()->format('Y/m'), $urutanGlobal++),
            status: StatusInvoice::BelumDibayar,
            tanggalTerbit: now()->subDays(2)->toDateString(),
            tanggalJatuhTempo: now()->addDays(12)->toDateString(),
            tanggalBayar: null,
            deskripsi: 'Pembuatan Identitas Brand & Logo',
            harga: 3_500_000,
        );

        $this->buatInvoiceDenganItem(
            usaha: $usaha,
            klien: $daftarKlien[1],
            nomor: sprintf('INV/%s/%04d', now()->format('Y/m'), $urutanGlobal++),
            status: StatusInvoice::BelumDibayar,
            tanggalTerbit: now()->subDays(1)->toDateString(),
            tanggalJatuhTempo: now()->addDays(7)->toDateString(),
            tanggalBayar: null,
            deskripsi: 'Pemeliharaan Sistem Bulanan',
            harga: 1_750_000,
        );

        // 2 Invoice Terlambat (BelumDibayar & lewat jatuh tempo)
        $this->buatInvoiceDenganItem(
            usaha: $usaha,
            klien: $daftarKlien[2],
            nomor: sprintf('INV/%s/%04d', now()->subMonth()->format('Y/m'), $urutanGlobal++),
            status: StatusInvoice::BelumDibayar,
            tanggalTerbit: now()->subDays(25)->toDateString(),
            tanggalJatuhTempo: now()->subDays(10)->toDateString(),
            tanggalBayar: null,
            deskripsi: 'Foto Produk Katalog (25 item)',
            harga: 2_250_000,
        );

        $this->buatInvoiceDenganItem(
            usaha: $usaha,
            klien: $daftarKlien[3],
            nomor: sprintf('INV/%s/%04d', now()->subMonth()->format('Y/m'), $urutanGlobal++),
            status: StatusInvoice::BelumDibayar,
            tanggalTerbit: now()->subDays(18)->toDateString(),
            tanggalJatuhTempo: now()->subDays(3)->toDateString(),
            tanggalBayar: null,
            deskripsi: 'Konsultasi Pemasaran Digital',
            harga: 1_500_000,
        );

        // 1 Invoice Draf
        $this->buatInvoiceDenganItem(
            usaha: $usaha,
            klien: $daftarKlien[0],
            nomor: null,
            status: StatusInvoice::Draf,
            tanggalTerbit: null,
            tanggalJatuhTempo: null,
            tanggalBayar: null,
            deskripsi: 'Desain Kemasan Produk Baru',
            harga: 2_000_000,
        );

        // 1 Invoice Batal (tidak masuk hitungan)
        $this->buatInvoiceDenganItem(
            usaha: $usaha,
            klien: $daftarKlien[1],
            nomor: sprintf('INV/%s/%04d', now()->format('Y/m'), $urutanGlobal++),
            status: StatusInvoice::Batal,
            tanggalTerbit: now()->subDays(6)->toDateString(),
            tanggalJatuhTempo: now()->addDays(8)->toDateString(),
            tanggalBayar: null,
            deskripsi: 'Proyek Dibatalkan Klien',
            harga: 4_000_000,
        );
    }

    private function buatInvoiceDenganItem(
        Usaha $usaha,
        Klien $klien,
        ?string $nomor,
        StatusInvoice $status,
        ?string $tanggalTerbit,
        ?string $tanggalJatuhTempo,
        ?string $tanggalBayar,
        string $deskripsi,
        int $harga,
    ): Invoice {
        $invoice = Invoice::create([
            'usaha_id' => $usaha->id,
            'klien_id' => $klien->id,
            'nomor_invoice' => $nomor,
            'status' => $status,
            'tanggal_terbit' => $tanggalTerbit,
            'tanggal_jatuh_tempo' => $tanggalJatuhTempo,
            'tanggal_bayar' => $tanggalBayar,
            'token_publik' => $status === StatusInvoice::Draf ? null : Str::random(32),
            'publik_aktif' => true,
            'tipe_diskon' => TipeDiskon::Nominal,
            'nilai_diskon' => 0,
            'tarif_pajak' => 0,
            'subtotal' => $harga,
            'jumlah_diskon' => 0,
            'jumlah_pajak' => 0,
            'total' => $harga,
            'catatan' => $usaha->catatan_default,
            'snapshot_usaha' => [
                'nama_usaha' => $usaha->nama_usaha,
                'alamat' => $usaha->alamat,
                'telepon' => $usaha->telepon,
                'email' => $usaha->email,
                'logo_path' => $usaha->logo_path,
            ],
            'snapshot_klien' => [
                'nama' => $klien->nama,
                'perusahaan' => $klien->perusahaan,
                'email' => $klien->email,
                'telepon' => $klien->telepon,
                'alamat' => $klien->alamat,
            ],
            'snapshot_rekening' => [
                'nama_bank' => $usaha->nama_bank,
                'no_rekening' => $usaha->no_rekening,
                'atas_nama_rekening' => $usaha->atas_nama_rekening,
            ],
        ]);

        ItemInvoice::create([
            'invoice_id' => $invoice->id,
            'deskripsi' => $deskripsi,
            'jumlah' => 1,
            'satuan' => 'paket',
            'harga_satuan' => $harga,
            'subtotal' => $harga,
            'urutan' => 0,
        ]);

        return $invoice;
    }
}
