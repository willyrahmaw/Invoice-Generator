<?php

namespace App\Livewire\Pengaturan;

use App\Enums\Role;
use App\Enums\TemplateInvoice;
use App\Models\RekeningUsaha;
use App\Models\Usaha as UsahaModel;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Pengaturan Usaha')]
class Usaha extends Component
{
    use WithFileUploads;

    public string $tab = 'profil';

    public string $usahaBaruNama = '';

    public string $usahaBaruTelepon = '';

    public string $usahaBaruAlamat = '';

    public string $stafNama = '';

    public string $stafEmail = '';

    public string $stafPassword = '';

    public string $stafJabatan = 'Staf Kasir';

    public string $nama_usaha = '';

    public string $alamat = '';

    public string $telepon = '';

    public string $email = '';

    public ?string $logoExisting = null;

    /** @var TemporaryUploadedFile|null */
    public $logoUpload = null;

    public ?string $qrisExisting = null;

    /** @var TemporaryUploadedFile|null */
    public $qrisUpload = null;

    public string $nama_bank = '';

    public string $no_rekening = '';

    public string $atas_nama_rekening = '';

    public string $rekeningBaruBank = '';

    public string $rekeningBaruNomor = '';

    public string $rekeningBaruAtasNama = '';

    public string|float $tarif_pajak_default = 0;

    public string $catatan_default = '';

    public string $template_invoice = 'klasik-navy';

    public ?string $ttdExisting = null;

    public ?string $stempelExisting = null;

    /** @var TemporaryUploadedFile|null */
    public $stempelUpload = null;

    public string $modeTtd = 'simpan_lama';

    /** @var TemporaryUploadedFile|null */
    public $ttdUpload = null;

    public ?string $ttdDataUrl = null;

    public function mount(): void
    {
        $tabQuery = request()->query('tab');
        if (in_array($tabQuery, ['profil', 'rekening', 'dokumen', 'usaha', 'staf', 'backup'], true)) {
            $this->tab = $tabQuery;
        }

        $usaha = Auth::user()?->usaha;
        $this->authorize('update', $usaha);

        $this->nama_usaha = $usaha->nama_usaha;
        $this->alamat = (string) ($usaha->alamat ?? '');
        $this->telepon = (string) ($usaha->telepon ?? '');
        $this->email = (string) ($usaha->email ?? '');
        $this->logoExisting = $usaha->logo_path;
        $this->qrisExisting = $usaha->qris_path;
        $this->nama_bank = (string) ($usaha->nama_bank ?? '');
        $this->no_rekening = (string) ($usaha->no_rekening ?? '');
        $this->atas_nama_rekening = (string) ($usaha->atas_nama_rekening ?? '');
        $this->tarif_pajak_default = (float) $usaha->tarif_pajak_default;
        $this->catatan_default = (string) ($usaha->catatan_default ?? '');
        $this->template_invoice = $usaha->template_invoice ?: TemplateInvoice::KlasikNavy->value;
        $this->ttdExisting = $usaha->ttd_path;
        $this->stempelExisting = $usaha->stempel_path;
        $this->modeTtd = $usaha->ttd_path ? 'simpan_lama' : 'tanpa';

        if ($usaha->rekeningUsahas()->count() === 0 && ($usaha->nama_bank || $usaha->no_rekening)) {
            $usaha->rekeningUsahas()->create([
                'nama_bank' => (string) ($usaha->nama_bank ?? ''),
                'no_rekening' => (string) ($usaha->no_rekening ?? ''),
                'atas_nama_rekening' => $usaha->atas_nama_rekening ?: null,
                'is_utama' => true,
            ]);
        }
    }

    public function hapusLogo(): void
    {
        $usaha = Auth::user()?->usaha;
        $this->authorize('update', $usaha);

        if ($usaha->logo_path) {
            Storage::disk('public')->delete($usaha->logo_path);
            $qrisPath = $usaha->qris_path;
            if ($this->qrisUpload) {
                if ($qrisPath) {
                    Storage::disk('public')->delete($qrisPath);
                }
                $qrisPath = $this->qrisUpload->store('qris-usaha', 'public');
            }

            $usaha->update(['logo_path' => null]);
        }

        $this->logoExisting = null;
        $this->logoUpload = null;
        $this->dispatch('toast', type: 'success', message: 'Logo usaha dihapus.');
    }

    public function hapusQris(): void
    {
        $usaha = Auth::user()?->usaha;
        $this->authorize('update', $usaha);

        if ($usaha->qris_path) {
            Storage::disk('public')->delete($usaha->qris_path);
            $usaha->update(['qris_path' => null]);
        }

        $this->qrisExisting = null;
        $this->qrisUpload = null;
        $this->dispatch('toast', type: 'success', message: 'Gambar QRIS usaha dihapus.');
    }

    public function hapusStempel(): void
    {
        $usaha = Auth::user()?->usaha;
        $this->authorize('update', $usaha);

        if ($usaha->stempel_path) {
            Storage::disk('public')->delete($usaha->stempel_path);
            $usaha->update(['stempel_path' => null]);
        }

        $this->stempelExisting = null;
        $this->stempelUpload = null;
        $this->dispatch('toast', type: 'success', message: 'Stempel usaha dihapus.');
    }

    public function tambahRekening(): void
    {
        $usaha = Auth::user()?->usaha;
        $this->authorize('update', $usaha);

        $validated = $this->validate([
            'rekeningBaruBank' => ['required', 'string', 'max:100'],
            'rekeningBaruNomor' => ['required', 'string', 'max:100'],
            'rekeningBaruAtasNama' => ['nullable', 'string', 'max:255'],
        ], [
            'rekeningBaruBank.required' => 'Nama bank wajib diisi.',
            'rekeningBaruNomor.required' => 'Nomor rekening wajib diisi.',
        ]);

        $isUtama = $usaha->rekeningUsahas()->count() === 0;

        $usaha->rekeningUsahas()->create([
            'nama_bank' => $validated['rekeningBaruBank'],
            'no_rekening' => $validated['rekeningBaruNomor'],
            'atas_nama_rekening' => $validated['rekeningBaruAtasNama'] ?: null,
            'is_utama' => $isUtama,
        ]);

        if ($isUtama) {
            $this->sinkronRekeningUtama($usaha);
        }

        $this->reset(['rekeningBaruBank', 'rekeningBaruNomor', 'rekeningBaruAtasNama']);
        $this->dispatch('toast', type: 'success', message: 'Rekening bank berhasil ditambahkan.');
    }

    public function jadikanRekeningUtama(int $rekeningId): void
    {
        $usaha = Auth::user()?->usaha;
        $this->authorize('update', $usaha);

        $rekening = $usaha->rekeningUsahas()->findOrFail($rekeningId);
        $usaha->rekeningUsahas()->update(['is_utama' => false]);
        $rekening->update(['is_utama' => true]);

        $this->sinkronRekeningUtama($usaha);
        $this->dispatch('toast', type: 'success', message: 'Rekening utama diperbarui.');
    }

    public function hapusRekening(int $rekeningId): void
    {
        $usaha = Auth::user()?->usaha;
        $this->authorize('update', $usaha);

        $rekening = $usaha->rekeningUsahas()->findOrFail($rekeningId);
        $wasUtama = $rekening->is_utama;
        $rekening->delete();

        if ($wasUtama) {
            $pengganti = $usaha->rekeningUsahas()->first();
            if ($pengganti) {
                $pengganti->update(['is_utama' => true]);
            }
        }

        $this->sinkronRekeningUtama($usaha);
        $this->dispatch('toast', type: 'success', message: 'Rekening dihapus.');
    }

    private function sinkronRekeningUtama(\App\Models\Usaha $usaha): void
    {
        $utama = $usaha->rekeningUsahas()->where('is_utama', true)->first()
            ?? $usaha->rekeningUsahas()->first();

        $usaha->update([
            'nama_bank' => $utama?->nama_bank,
            'no_rekening' => $utama?->no_rekening,
            'atas_nama_rekening' => $utama?->atas_nama_rekening,
        ]);

        $this->nama_bank = (string) ($utama?->nama_bank ?? '');
        $this->no_rekening = (string) ($utama?->no_rekening ?? '');
        $this->atas_nama_rekening = (string) ($utama?->atas_nama_rekening ?? '');
    }

    public function simpan(): void
    {
        $usaha = Auth::user()?->usaha;
        $this->authorize('update', $usaha);

        $validated = $this->validate([
            'nama_usaha' => ['required', 'string', 'max:255'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'telepon' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'logoUpload' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'qrisUpload' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'nama_bank' => ['nullable', 'string', 'max:100'],
            'no_rekening' => ['nullable', 'string', 'max:100'],
            'atas_nama_rekening' => ['nullable', 'string', 'max:255'],
            'tarif_pajak_default' => ['required', 'numeric', 'min:0', 'max:100'],
            'catatan_default' => ['nullable', 'string', 'max:2000'],
            'template_invoice' => ['required', Rule::in(array_column(TemplateInvoice::cases(), 'value'))],
            'ttdUpload' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'stempelUpload' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
        ], [
            'nama_usaha.required' => 'Nama usaha wajib diisi.',
            'email.email' => 'Format email usaha tidak valid.',
            'logoUpload.mimes' => 'Logo harus berformat PNG atau JPG.',
            'logoUpload.max' => 'Ukuran logo maksimal 2 MB.',
            'qrisUpload.mimes' => 'QRIS harus berformat PNG atau JPG.',
            'qrisUpload.max' => 'Ukuran gambar QRIS maksimal 2 MB.',
            'ttdUpload.mimes' => 'Tanda tangan harus berformat PNG atau JPG.',
            'ttdUpload.max' => 'Ukuran file tanda tangan maksimal 2 MB.',
            'stempelUpload.mimes' => 'Stempel harus berformat PNG atau JPG.',
            'stempelUpload.max' => 'Ukuran file stempel maksimal 2 MB.',
        ]);

        $logoPath = $usaha->logo_path;
        if ($this->logoUpload) {
            if ($logoPath) {
                Storage::disk('public')->delete($logoPath);
            }
            $logoPath = $this->logoUpload->store('logo-usaha', 'public');
        }

        $ttdPath = $usaha->ttd_path;
        if ($this->modeTtd === 'tanpa') {
            $ttdPath = null;
        } elseif ($this->modeTtd === 'upload' && $this->ttdUpload) {
            $ttdPath = $this->ttdUpload->store('ttd-usaha', 'public');
        } elseif ($this->modeTtd === 'gambar' && $this->ttdDataUrl && str_starts_with($this->ttdDataUrl, 'data:image/png;base64,')) {
            $binary = base64_decode(substr($this->ttdDataUrl, strlen('data:image/png;base64,')), true);
            if ($binary !== false) {
                $ttdPath = 'ttd-usaha/'.Str::uuid().'.png';
                Storage::disk('public')->put($ttdPath, $binary);
            }
        }

        $qrisPath = $usaha->qris_path;
        if ($this->qrisUpload) {
            if ($qrisPath) {
                Storage::disk('public')->delete($qrisPath);
            }
            $qrisPath = $this->qrisUpload->store('qris-usaha', 'public');
        }

        $stempelPath = $usaha->stempel_path;
        if ($this->stempelUpload) {
            if ($stempelPath) {
                Storage::disk('public')->delete($stempelPath);
            }
            $stempelPath = $this->stempelUpload->store('stempel-usaha', 'public');
        }

        $usaha->update([
            'nama_usaha' => $validated['nama_usaha'],
            'alamat' => $validated['alamat'] ?: null,
            'telepon' => $validated['telepon'] ?: null,
            'email' => $validated['email'] ?: null,
            'logo_path' => $logoPath,
            'qris_path' => $qrisPath,
            'nama_bank' => $validated['nama_bank'] ?: null,
            'no_rekening' => $validated['no_rekening'] ?: null,
            'atas_nama_rekening' => $validated['atas_nama_rekening'] ?: null,
            'tarif_pajak_default' => (float) $validated['tarif_pajak_default'],
            'catatan_default' => $validated['catatan_default'] ?: null,
            'template_invoice' => $validated['template_invoice'],
            'ttd_path' => $ttdPath,
            'stempel_path' => $stempelPath,
        ]);

        // Pastikan rekening utama di tabel rekening_usahas ikut sinkron
        if ($validated['nama_bank'] || $validated['no_rekening']) {
            $utama = $usaha->rekeningUsahas()->where('is_utama', true)->first();
            if ($utama) {
                $utama->update([
                    'nama_bank' => $validated['nama_bank'] ?: '',
                    'no_rekening' => $validated['no_rekening'] ?: '',
                    'atas_nama_rekening' => $validated['atas_nama_rekening'] ?: null,
                ]);
            } else {
                $usaha->rekeningUsahas()->create([
                    'nama_bank' => $validated['nama_bank'] ?: '',
                    'no_rekening' => $validated['no_rekening'] ?: '',
                    'atas_nama_rekening' => $validated['atas_nama_rekening'] ?: null,
                    'is_utama' => true,
                ]);
            }
        }

        $this->logoExisting = $logoPath;
        $this->qrisExisting = $qrisPath;
        $this->ttdExisting = $ttdPath;
        $this->stempelExisting = $stempelPath;
        $this->logoUpload = null;
        $this->qrisUpload = null;
        $this->ttdUpload = null;
        $this->stempelUpload = null;
        if ($ttdPath) {
            $this->modeTtd = 'simpan_lama';
        }

        $this->dispatch('toast', type: 'success', message: 'Pengaturan usaha berhasil disimpan.');
    }

    public function buatUsahaBaru(): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $validated = $this->validate([
            'usahaBaruNama' => ['required', 'string', 'max:255'],
            'usahaBaruTelepon' => ['nullable', 'string', 'max:50'],
            'usahaBaruAlamat' => ['nullable', 'string', 'max:1000'],
        ], [
            'usahaBaruNama.required' => 'Nama usaha baru wajib diisi.',
        ]);

        $usahaBaru = UsahaModel::create([
            'user_id' => $user->id,
            'nama_usaha' => $validated['usahaBaruNama'],
            'telepon' => $validated['usahaBaruTelepon'] ?: null,
            'alamat' => $validated['usahaBaruAlamat'] ?: null,
            'template_invoice' => TemplateInvoice::KlasikNavy->value,
        ]);

        $user->update(['usaha_aktif_id' => $usahaBaru->id]);
        $this->reset(['usahaBaruNama', 'usahaBaruTelepon', 'usahaBaruAlamat']);

        session()->flash('toast', [
            'type' => 'success',
            'message' => 'Usaha "'.$usahaBaru->nama_usaha.'" berhasil dibuat dan diaktifkan.',
        ]);

        $this->redirect(route('pengaturan.usaha', ['tab' => 'profil']), navigate: false);
    }

    public function aktifkanUsaha(int $usahaId): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $target = UsahaModel::where('user_id', $user->id)->findOrFail($usahaId);
        $user->update(['usaha_aktif_id' => $target->id]);

        session()->flash('toast', [
            'type' => 'success',
            'message' => 'Beralih ke usaha: '.$target->nama_usaha,
        ]);

        $this->redirect(route('pengaturan.usaha', ['tab' => 'usaha']), navigate: false);
    }

    public function tambahStaf(): void
    {
        $usaha = Auth::user()?->usaha;
        $this->authorize('update', $usaha);

        $validated = $this->validate([
            'stafNama' => ['required', 'string', 'max:255'],
            'stafEmail' => ['required', 'email', 'max:255', 'unique:users,email'],
            'stafPassword' => ['required', 'string', 'min:8'],
            'stafJabatan' => ['required', 'string', 'max:100'],
        ], [
            'stafNama.required' => 'Nama staf wajib diisi.',
            'stafEmail.required' => 'Email staf wajib diisi.',
            'stafEmail.email' => 'Format email tidak valid.',
            'stafEmail.unique' => 'Email sudah terdaftar di sistem.',
            'stafPassword.required' => 'Kata sandi awal staf wajib diisi.',
            'stafPassword.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $stafUser = User::create([
            'name' => $validated['stafNama'],
            'email' => $validated['stafEmail'],
            'password' => Hash::make($validated['stafPassword']),
            'role' => Role::Staf,
            'usaha_aktif_id' => $usaha->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $usaha->stafs()->attach($stafUser->id, [
            'jabatan' => $validated['stafJabatan'],
        ]);

        $this->reset(['stafNama', 'stafEmail', 'stafPassword']);
        $this->stafJabatan = 'Staf Kasir';
        $this->dispatch('toast', type: 'success', message: 'Akun staf '.$stafUser->name.' berhasil ditambahkan.');
    }

    public function hapusStaf(int $userId): void
    {
        $usaha = Auth::user()?->usaha;
        $this->authorize('update', $usaha);

        $usaha->stafs()->detach($userId);

        $staf = User::find($userId);
        if ($staf && $staf->isStaf()) {
            $staf->update([
                'usaha_aktif_id' => null,
                'is_active' => false,
            ]);
        }

        $this->dispatch('toast', type: 'success', message: 'Akses staf telah dicabut.');
    }

    public function render()
    {
        $user = Auth::user();
        $usaha = $user?->usaha;

        return view('livewire.pengaturan.usaha', [
            'daftarRekening' => $usaha ? $usaha->rekeningUsahas()->get() : collect(),
            'daftarUsaha' => $user ? $user->usahas()->get() : collect(),
            'daftarStaf' => $usaha ? $usaha->stafs()->get() : collect(),
            'usahaAktif' => $usaha,
        ]);
    }
}
