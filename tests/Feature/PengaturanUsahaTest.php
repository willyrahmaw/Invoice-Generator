<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Pengaturan\Usaha as PengaturanUsaha;
use App\Models\Usaha;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PengaturanUsahaTest extends TestCase
{
    use RefreshDatabase;

    public function test_pemilik_usaha_dapat_memperbarui_profil_rekening_dan_logo(): void
    {
        $disk = Storage::fake('public');

        $user = User::factory()->create(['role' => Role::PemilikUsaha]);
        $usaha = Usaha::factory()->create(['user_id' => $user->id]);
        $logo = UploadedFile::fake()->image('logo.png', 200, 200);

        Livewire::actingAs($user)
            ->test(PengaturanUsaha::class)
            ->set('nama_usaha', 'Studio Baru')
            ->set('nama_bank', 'Mandiri')
            ->set('no_rekening', '9876543210')
            ->set('tarif_pajak_default', 11)
            ->set('logoUpload', $logo)
            ->call('simpan')
            ->assertHasNoErrors();

        $usaha->refresh();
        $this->assertSame('Studio Baru', $usaha->nama_usaha);
        $this->assertSame('Mandiri', $usaha->nama_bank);
        $this->assertSame('11.00', (string) $usaha->tarif_pajak_default);
        $this->assertNotNull($usaha->logo_path);
        $disk->assertExists($usaha->logo_path);
    }

    public function test_upload_logo_menolak_file_bukan_gambar_atau_lebih_dari_2mb(): void
    {
        $disk = Storage::fake('public');

        $user = User::factory()->create(['role' => Role::PemilikUsaha]);
        Usaha::factory()->create(['user_id' => $user->id]);
        $fileBesar = UploadedFile::fake()->create('besar.png', 3000, 'image/png');

        Livewire::actingAs($user)
            ->test(PengaturanUsaha::class)
            ->set('logoUpload', $fileBesar)
            ->call('simpan')
            ->assertHasErrors(['logoUpload']);
    }
}
