<?php

namespace Tests\Feature;

use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_halaman_error_403_404_419_500_memiliki_gambar_berbeda(): void
    {
        $this->view('errors.403')
            ->assertSee('Akses Ditolak')
            ->assertSee('images/errors/403.jpg');

        $this->view('errors.404')
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('images/errors/404.jpg');

        $this->view('errors.419')
            ->assertSee('Sesi Halaman Kedaluwarsa')
            ->assertSee('images/errors/419.jpg');

        $this->view('errors.500')
            ->assertSee('Terjadi Gangguan pada Server')
            ->assertSee('images/errors/500.jpg');
    }
}
