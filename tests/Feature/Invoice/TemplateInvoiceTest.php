<?php

namespace Tests\Feature\Invoice;

use App\Enums\Role;
use App\Enums\TemplateInvoice;
use App\Livewire\Invoice\Form;
use App\Livewire\Pengaturan\Usaha as PengaturanUsaha;
use App\Models\Invoice;
use App\Models\Klien;
use App\Models\Usaha;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TemplateInvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_tersedia_tepat_30_template_gaya_invoice(): void
    {
        $cases = TemplateInvoice::cases();
        $this->assertCount(30, $cases);

        $tataLetaks = [];
        foreach ($cases as $case) {
            $konfig = $case->konfigurasi();
            $this->assertArrayHasKey('nama', $konfig);
            $this->assertArrayHasKey('utama', $konfig);
            $this->assertArrayHasKey('aksen', $konfig);
            $this->assertArrayHasKey('tata_letak', $konfig);
            $tataLetaks[] = $konfig['tata_letak'];
        }

        $this->assertCount(6, array_unique($tataLetaks));
    }

    public function test_pemilik_usaha_dapat_memilih_template_default_dan_template_per_invoice(): void
    {
        $user = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usaha = Usaha::factory()->create(['user_id' => $user->id]);
        $klien = Klien::factory()->create(['usaha_id' => $usaha->id]);

        Livewire::actingAs($user)
            ->test(PengaturanUsaha::class)
            ->set('template_invoice', TemplateInvoice::EleganEmas->value)
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame(TemplateInvoice::EleganEmas->value, $usaha->fresh()->template_invoice);

        Livewire::actingAs($user)
            ->test(Form::class)
            ->assertSet('template_invoice', TemplateInvoice::EleganEmas->value)
            ->set('template_invoice', TemplateInvoice::ModernTeal->value)
            ->set('klien_id', $klien->id)
            ->set('items', [
                ['deskripsi' => 'Jasa Desain', 'jumlah' => 1, 'satuan' => 'paket', 'harga_satuan' => 500_000],
            ])
            ->call('terbitkan')
            ->assertRedirect(route('invoice.daftar'));

        $invoice = Invoice::where('usaha_id', $usaha->id)->first();
        $this->assertSame(TemplateInvoice::ModernTeal->value, $invoice->template_invoice);

        $this->get(route('publik.invoice', $invoice->token_publik))->assertOk();
        $this->get(route('publik.invoice.pdf', $invoice->token_publik))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
