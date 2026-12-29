<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Onboarding\Index as OnboardingIndex;
use App\Models\Usaha;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_pemilik_usaha_tanpa_usaha_diarahkan_ke_onboarding(): void
    {
        $user = User::factory()->create(['role' => Role::PemilikUsaha]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('onboarding'));

        $this->actingAs($user)
            ->get(route('klien.index'))
            ->assertRedirect(route('onboarding'));
    }

    public function test_onboarding_dapat_diselesaikan_hanya_dengan_nama_usaha(): void
    {
        $user = User::factory()->create(['role' => Role::PemilikUsaha]);

        Livewire::actingAs($user)
            ->test(OnboardingIndex::class)
            ->set('nama_usaha', 'Warung Kopi Nusantara')
            ->call('simpan')
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('usahas', [
            'user_id' => $user->id,
            'nama_usaha' => 'Warung Kopi Nusantara',
        ]);
    }

    public function test_pemilik_yang_sudah_punya_usaha_diarahkan_ke_dashboard_saat_buka_onboarding(): void
    {
        $user = User::factory()->create(['role' => Role::PemilikUsaha]);
        Usaha::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('onboarding'))
            ->assertRedirect(route('dashboard'));
    }
}
