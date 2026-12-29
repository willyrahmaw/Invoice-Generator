<?php

namespace App\Livewire\Onboarding;

use App\Models\Usaha;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.guest')]
#[Title('Lengkapi Profil Usaha')]
class Index extends Component
{
    use WithFileUploads;

    public string $nama_usaha = '';

    /** @var TemporaryUploadedFile|null */
    public $logoUpload = null;

    public string $nama_bank = '';

    public string $no_rekening = '';

    public string $atas_nama_rekening = '';

    public string $modeTtd = 'tanpa';

    /** @var TemporaryUploadedFile|null */
    public $ttdUpload = null;

    public ?string $ttdDataUrl = null;

    public function mount(): void
    {
        if (Auth::user()?->usaha) {
            $this->redirectRoute('dashboard', navigate: false);
        }
    }

    public function simpan(): void
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->usaha) {
            $this->redirectRoute('dashboard', navigate: false);

            return;
        }

        $validated = $this->validate([
            'nama_usaha' => ['required', 'string', 'max:255'],
            'logoUpload' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'nama_bank' => ['nullable', 'string', 'max:100'],
            'no_rekening' => ['nullable', 'string', 'max:100'],
            'atas_nama_rekening' => ['nullable', 'string', 'max:255'],
            'ttdUpload' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
        ], [
            'nama_usaha.required' => 'Nama usaha wajib diisi untuk memulai.',
            'logoUpload.mimes' => 'Logo harus berformat PNG atau JPG.',
            'logoUpload.max' => 'Ukuran logo maksimal 2 MB.',
            'ttdUpload.mimes' => 'Tanda tangan harus berformat PNG atau JPG.',
            'ttdUpload.max' => 'Ukuran file tanda tangan maksimal 2 MB.',
        ]);

        $logoPath = $this->logoUpload
            ? $this->logoUpload->store('logo-usaha', 'public')
            : null;

        $ttdPath = null;
        if ($this->modeTtd === 'upload' && $this->ttdUpload) {
            $ttdPath = $this->ttdUpload->store('ttd-usaha', 'public');
        } elseif ($this->modeTtd === 'gambar' && $this->ttdDataUrl && str_starts_with($this->ttdDataUrl, 'data:image/png;base64,')) {
            $binary = base64_decode(substr($this->ttdDataUrl, strlen('data:image/png;base64,')), true);
            if ($binary !== false) {
                $ttdPath = 'ttd-usaha/'.Str::uuid().'.png';
                Storage::disk('public')->put($ttdPath, $binary);
            }
        }

        Usaha::create([
            'user_id' => $user->id,
            'nama_usaha' => $validated['nama_usaha'],
            'logo_path' => $logoPath,
            'nama_bank' => $validated['nama_bank'] ?: null,
            'no_rekening' => $validated['no_rekening'] ?: null,
            'atas_nama_rekening' => $validated['atas_nama_rekening'] ?: null,
            'ttd_path' => $ttdPath,
            'tarif_pajak_default' => 0,
        ]);

        session()->flash('toast', ['type' => 'success', 'message' => 'Profil usaha berhasil disimpan. Selamat datang!']);
        $this->redirectRoute('dashboard', navigate: false);
    }

    public function render()
    {
        return view('livewire.onboarding.index');
    }
}
