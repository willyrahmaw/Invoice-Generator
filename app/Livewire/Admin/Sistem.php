<?php

namespace App\Livewire\Admin;

use App\Models\AdminAuditLog;
use App\Models\PengumumanSistem;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Sistem & Banner')]
class Sistem extends Component
{
    public string $judul = '';

    public string $pesan = '';

    public string $tipe = 'info';

    public bool $is_active = false;

    public function mount(): void
    {
        $banner = PengumumanSistem::latest('id')->first();
        if ($banner) {
            $this->judul = $banner->judul;
            $this->pesan = $banner->pesan;
            $this->tipe = $banner->tipe;
            $this->is_active = $banner->is_active;
        }
    }

    public function simpanPengumuman(): void
    {
        $validated = $this->validate([
            'judul' => ['required', 'string', 'max:150'],
            'pesan' => ['required', 'string', 'max:1000'],
            'tipe' => ['required', 'in:info,warning'],
        ], [
            'judul.required' => 'Judul pengumuman wajib diisi.',
            'pesan.required' => 'Isi pengumuman wajib diisi.',
        ]);

        $banner = PengumumanSistem::latest('id')->first() ?? new PengumumanSistem;
        $banner->fill([
            'judul' => $validated['judul'],
            'pesan' => $validated['pesan'],
            'tipe' => $validated['tipe'],
            'is_active' => $this->is_active,
            'updated_by' => Auth::id(),
        ]);
        $banner->save();

        AdminAuditLog::create([
            'admin_id' => Auth::id(),
            'aksi' => 'ubah_pengumuman',
            'catatan' => ($this->is_active ? 'Mengaktifkan' : 'Menonaktifkan')." banner: {$banner->judul}",
            'ip_address' => request()->ip(),
        ]);

        $this->dispatch('toast', type: 'success', message: 'Pengumuman sistem berhasil disimpan.');
    }

    public function retryJob(string $uuid): void
    {
        Artisan::call('queue:retry', ['id' => [$uuid]]);

        AdminAuditLog::create([
            'admin_id' => Auth::id(),
            'aksi' => 'retry_job',
            'catatan' => "Mencoba ulang antrean job {$uuid}",
            'ip_address' => request()->ip(),
        ]);

        $this->dispatch('toast', type: 'success', message: 'Antrean job dijadwalkan ulang.');
    }

    public function hapusFailedJob(string $uuid): void
    {
        if (Schema::hasTable('failed_jobs')) {
            DB::table('failed_jobs')->where('uuid', $uuid)->delete();
            $this->dispatch('toast', type: 'success', message: 'Log antrean gagal dihapus.');
        }
    }

    public function render()
    {
        $jobsPending = Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0;
        $failedJobs = Schema::hasTable('failed_jobs')
            ? DB::table('failed_jobs')->orderByDesc('failed_at')->take(10)->get()
            : collect();

        $files = Storage::disk('public')->allFiles();
        $totalBytes = 0;
        foreach ($files as $file) {
            $totalBytes += Storage::disk('public')->size($file);
        }

        return view('livewire.admin.sistem', [
            'jobsPending' => $jobsPending,
            'failedJobs' => $failedJobs,
            'jumlahFileStorage' => count($files),
            'ukuranStorageMb' => round($totalBytes / 1048576, 2),
        ]);
    }
}
