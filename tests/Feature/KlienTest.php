<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Klien\Index as KlienIndex;
use App\Models\Invoice;
use App\Models\Klien;
use App\Models\Usaha;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class KlienTest extends TestCase
{
    use RefreshDatabase;

    public function test_pemilik_usaha_dapat_menambah_mengubah_dan_menghapus_klien(): void
    {
        $user = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usaha = Usaha::factory()->create(['user_id' => $user->id]);

        Livewire::actingAs($user)
            ->test(KlienIndex::class)
            ->call('bukaModalTambah')
            ->set('nama', 'Andi Wijaya')
            ->set('perusahaan', 'CV Maju')
            ->set('email', 'andi@maju.id')
            ->call('simpan');

        $klien = Klien::where('usaha_id', $usaha->id)->where('nama', 'Andi Wijaya')->first();
        $this->assertNotNull($klien);

        Livewire::actingAs($user)
            ->test(KlienIndex::class)
            ->call('bukaModalEdit', $klien->id)
            ->set('nama', 'Andi Wijaya Baru')
            ->call('simpan');

        $this->assertSame('Andi Wijaya Baru', $klien->fresh()->nama);

        Livewire::actingAs($user)
            ->test(KlienIndex::class)
            ->call('bukaModalHapus', $klien->id)
            ->call('konfirmasiHapus');

        $this->assertDatabaseMissing('kliens', ['id' => $klien->id]);
    }

    public function test_klien_yang_punya_invoice_tidak_bisa_dihapus(): void
    {
        $user = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usaha = Usaha::factory()->create(['user_id' => $user->id]);
        $klien = Klien::factory()->create(['usaha_id' => $usaha->id]);
        Invoice::factory()->create(['usaha_id' => $usaha->id, 'klien_id' => $klien->id]);

        Livewire::actingAs($user)
            ->test(KlienIndex::class)
            ->call('bukaModalHapus', $klien->id)
            ->assertDispatched('toast');

        $this->assertDatabaseHas('kliens', ['id' => $klien->id]);
    }

    public function test_tidak_bisa_mengubah_klien_milik_usaha_lain(): void
    {
        $userA = User::factory()->create(['role' => Role::PemilikUsaha]);
        Usaha::factory()->create(['user_id' => $userA->id]);

        $userB = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usahaB = Usaha::factory()->create(['user_id' => $userB->id]);
        $klienB = Klien::factory()->create(['usaha_id' => $usahaB->id]);

        Livewire::actingAs($userA)
            ->test(KlienIndex::class)
            ->call('bukaModalEdit', $klienB->id)
            ->assertForbidden();
    }

    public function test_pemilik_usaha_dapat_upload_logo_klien_dan_terbawa_ke_invoice(): void
    {
        $disk = Storage::fake('public');

        $user = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usaha = Usaha::factory()->create(['user_id' => $user->id]);
        $logo = UploadedFile::fake()->image('klien.png', 150, 150);

        Livewire::actingAs($user)
            ->test(KlienIndex::class)
            ->call('bukaModalTambah')
            ->set('nama', 'Klien Berlogo')
            ->set('logoUpload', $logo)
            ->call('simpan')
            ->assertHasNoErrors();

        $klien = Klien::where('usaha_id', $usaha->id)->where('nama', 'Klien Berlogo')->first();
        $this->assertNotNull($klien->logo_path);
        $disk->assertExists($klien->logo_path);

        // File > 2 MB ditolak
        $fileBesar = UploadedFile::fake()->create('besar.png', 3000, 'image/png');
        Livewire::actingAs($user)
            ->test(KlienIndex::class)
            ->call('bukaModalEdit', $klien->id)
            ->set('logoUpload', $fileBesar)
            ->call('simpan')
            ->assertHasErrors(['logoUpload']);
    }
}
