<?php

namespace Tests\Feature\Invoice;

use App\Models\Invoice;
use App\Models\Usaha;
use App\Services\NomorInvoice;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NomorInvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_nomor_invoice_berurutan_per_usaha_dan_reset_per_bulan(): void
    {
        $service = new NomorInvoice;
        $usahaA = Usaha::factory()->create();
        $usahaB = Usaha::factory()->create();

        $desember = Carbon::create(2026, 12, 15);
        $januari = Carbon::create(2027, 1, 2);

        $nomor1 = $service->berikutnya($usahaA, $desember);
        $this->assertSame('INV/2026/12/0001', $nomor1);

        Invoice::factory()->create([
            'usaha_id' => $usahaA->id,
            'nomor_invoice' => $nomor1,
        ]);

        $nomor2 = $service->berikutnya($usahaA, $desember);
        $this->assertSame('INV/2026/12/0002', $nomor2);

        // Bulan baru reset ke 0001
        $nomorJanuari = $service->berikutnya($usahaA, $januari);
        $this->assertSame('INV/2027/01/0001', $nomorJanuari);

        // Usaha B tetap mulai dari 0001 di bulan Desember
        $nomorUsahaB = $service->berikutnya($usahaB, $desember);
        $this->assertSame('INV/2026/12/0001', $nomorUsahaB);
    }
}
