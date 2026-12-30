<?php

namespace App\Livewire\Admin;

use App\Models\AdminAuditLog;
use App\Models\PengaturanWebsite as PengaturanWebsiteModel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Pengaturan Website')]
class PengaturanWebsite extends Component
{
    use WithFileUploads;

    public string $nama_aplikasi = '';

    public string $tagline = '';

    public string $email_admin = '';

    public string $telepon_admin = '';

    public string $whatsapp_admin = '';

    public string $alamat_kantor = '';

    public string $footer_teks = '';

    public bool $registrasi_terbuka = true;

    public ?string $logoExisting = null;

    /** @var TemporaryUploadedFile|null */
    public $logoUpload = null;

    public function mount(): void
    {
        $web = PengaturanWebsiteModel::first();

        $this->nama_aplikasi = $web?->nama_aplikasi ?: config('app.name', 'InvoiceUsaha');
        $this->tagline = (string) ($web?->tagline ?? 'Pembuatan invoice sederhana untuk usaha kecil Indonesia');
        $this->email_admin = (string) ($web?->email_admin ?? '');
        $this->telepon_admin = (string) ($web?->telepon_admin ?? '');
        $this->whatsapp_admin = (string) ($web?->whatsapp_admin ?? '');
        $this->alamat_kantor = (string) ($web?->alamat_kantor ?? '');
        $this->footer_teks = (string) ($web?->footer_teks ?? '');
        $this->registrasi_terbuka = $web ? (bool) $web->registrasi_terbuka : true;
        $this->logoExisting = $web?->logo_path;
    }

    public function hapusLogo(): void
    {
        $web = PengaturanWebsiteModel::first();
        if ($web && $web->logo_path) {
            Storage::disk('public')->delete($web->logo_path);
            $web->update(['logo_path' => null]);
            PengaturanWebsiteModel::segarkanCache();
        }

        $this->logoExisting = null;
        $this->logoUpload = null;
        $this->dispatch('toast', type: 'success', message: 'Logo website dihapus.');
    }

    public function simpan(): void
    {
        $validated = $this->validate([
            'nama_aplikasi' => ['required', 'string', 'max:100'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'email_admin' => ['nullable', 'email', 'max:255'],
            'telepon_admin' => ['nullable', 'string', 'max:50'],
            'whatsapp_admin' => ['nullable', 'string', 'max:50'],
            'alamat_kantor' => ['nullable', 'string', 'max:500'],
            'footer_teks' => ['nullable', 'string', 'max:255'],
            'registrasi_terbuka' => ['boolean'],
            'logoUpload' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ], [
            'nama_aplikasi.required' => 'Nama website / aplikasi wajib diisi.',
            'email_admin.email' => 'Format email admin tidak valid.',
            'logoUpload.mimes' => 'Logo harus berformat PNG, JPG, atau WEBP.',
            'logoUpload.max' => 'Ukuran logo maksimal 2 MB.',
        ]);

        $web = PengaturanWebsiteModel::first() ?? new PengaturanWebsiteModel;

        $logoPath = $web->logo_path;
        if ($this->logoUpload) {
            if ($logoPath) {
                Storage::disk('public')->delete($logoPath);
            }
            $logoPath = $this->logoUpload->store('logo-website', 'public');
        }

        $web->fill([
            'nama_aplikasi' => $validated['nama_aplikasi'],
            'tagline' => $validated['tagline'] ?: null,
            'email_admin' => $validated['email_admin'] ?: null,
            'telepon_admin' => $validated['telepon_admin'] ?: null,
            'whatsapp_admin' => $validated['whatsapp_admin'] ?: null,
            'alamat_kantor' => $validated['alamat_kantor'] ?: null,
            'footer_teks' => $validated['footer_teks'] ?: null,
            'registrasi_terbuka' => (bool) $this->registrasi_terbuka,
            'logo_path' => $logoPath,
        ])->save();

        PengaturanWebsiteModel::segarkanCache();

        AdminAuditLog::create([
            'admin_id' => Auth::id(),
            'aksi' => 'ubah_pengaturan_website',
            'catatan' => 'Memperbarui pengaturan website: '.$web->nama_aplikasi,
        ]);

        $this->logoExisting = $logoPath;
        $this->logoUpload = null;

        session()->flash('toast', [
            'type' => 'success',
            'message' => 'Pengaturan website berhasil disimpan.',
        ]);

        $this->redirect(route('admin.pengaturan-website'), navigate: false);
    }

    public function render()
    {
        return view('livewire.admin.pengaturan-website');
    }
}
