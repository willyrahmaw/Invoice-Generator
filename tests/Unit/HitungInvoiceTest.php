<?php

namespace Tests\Unit;

use App\Enums\TipeDiskon;
use App\Services\HitungInvoice;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class HitungInvoiceTest extends TestCase
{
    private HitungInvoice $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new HitungInvoice;
    }

    public function test_hitung_subtotal_desimal_diskon_persen_dan_pajak(): void
    {
        // Item 1: 1.5 * 100.000 = 150.000
        // Item 2: 2 * 250.000 = 500.000
        // Subtotal = 650.000
        // Diskon 10% = 65.000 -> Setelah diskon = 585.000
        // Pajak 11% dari 585.000 = 64.350
        // Total = 649.350
        $hasil = $this->service->hitung(
            items: [
                ['deskripsi' => 'Konsultasi', 'jumlah' => 1.5, 'satuan' => 'jam', 'harga_satuan' => 100_000],
                ['deskripsi' => 'Desain', 'jumlah' => 2, 'satuan' => 'paket', 'harga_satuan' => 250_000],
            ],
            tipeDiskon: TipeDiskon::Persen,
            nilaiDiskon: 10,
            tarifPajak: 11,
        );

        $this->assertSame(150_000, $hasil['items'][0]['subtotal']);
        $this->assertSame(500_000, $hasil['items'][1]['subtotal']);
        $this->assertSame(650_000, $hasil['subtotal']);
        $this->assertSame(65_000, $hasil['jumlah_diskon']);
        $this->assertSame(64_350, $hasil['jumlah_pajak']);
        $this->assertSame(649_350, $hasil['total']);
    }

    public function test_hitung_diskon_nominal_dan_pembulatan_rupiah(): void
    {
        // 1.33 * 1000 = 1330
        // Diskon nominal 330 -> 1000
        // Pajak 11% -> 110 -> Total 1110
        $hasil = $this->service->hitung(
            items: [
                ['deskripsi' => 'Jasa', 'jumlah' => 1.33, 'harga_satuan' => 1000],
            ],
            tipeDiskon: TipeDiskon::Nominal,
            nilaiDiskon: 330,
            tarifPajak: 11,
        );

        $this->assertSame(1330, $hasil['subtotal']);
        $this->assertSame(330, $hasil['jumlah_diskon']);
        $this->assertSame(110, $hasil['jumlah_pajak']);
        $this->assertSame(1110, $hasil['total']);
    }

    public function test_menolak_jumlah_nol_atau_negatif(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->hitung([
            ['deskripsi' => 'Item', 'jumlah' => 0, 'harga_satuan' => 10_000],
        ]);
    }

    public function test_menolak_harga_negatif(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->hitung([
            ['deskripsi' => 'Item', 'jumlah' => 1, 'harga_satuan' => -5_000],
        ]);
    }

    public function test_menolak_diskon_melebihi_subtotal(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->hitung(
            items: [
                ['deskripsi' => 'Item', 'jumlah' => 1, 'harga_satuan' => 100_000],
            ],
            tipeDiskon: TipeDiskon::Nominal,
            nilaiDiskon: 150_000,
        );
    }
}
