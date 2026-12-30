<?php

namespace App\Livewire\Klien;

use App\Enums\StatusInvoice;
use App\Models\Klien;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Daftar Klien')]
class Index extends Component
{
    use WithFileUploads, WithPagination;

    #[Url(as: 'q')]
    public string $cari = '';

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public string $nama = '';

    public string $jenis_kelamin = '';

    public string $perusahaan = '';

    public string $email = '';

    public string $telepon = '';

    public string $alamat = '';

    public ?string $logoExisting = null;

    /** @var TemporaryUploadedFile|null */
    public $logoUpload = null;

    public function updatedCari(): void
    {
        $this->resetPage();
    }

    public function bukaModalTambah(): void
    {
        $this->authorize('create', Klien::class);
        $this->reset(['editingId', 'nama', 'jenis_kelamin', 'perusahaan', 'email', 'telepon', 'alamat', 'logoExisting', 'logoUpload']);
        $this->resetValidation();
        $this->dispatch('open-modal', 'modal-form-klien');
    }

    public function bukaModalEdit(int $id): void
    {
        $klien = Klien::findOrFail($id);
        $this->authorize('update', $klien);

        $this->editingId = $klien->id;
        $this->nama = $klien->nama;
        $this->jenis_kelamin = (string) ($klien->jenis_kelamin ?? '');
        $this->perusahaan = (string) ($klien->perusahaan ?? '');
        $this->email = (string) ($klien->email ?? '');
        $this->telepon = (string) ($klien->telepon ?? '');
        $this->alamat = (string) ($klien->alamat ?? '');
        $this->logoExisting = $klien->logo_path;
        $this->logoUpload = null;
        $this->resetValidation();

        $this->dispatch('open-modal', 'modal-form-klien');
    }

    public function hapusLogoKlien(): void
    {
        if (! $this->editingId) {
            $this->logoUpload = null;

            return;
        }

        $klien = Klien::findOrFail($this->editingId);
        $this->authorize('update', $klien);

        if ($klien->logo_path) {
            Storage::disk('public')->delete($klien->logo_path);
            $klien->update(['logo_path' => null]);
        }

        $this->logoExisting = null;
        $this->logoUpload = null;
        $this->dispatch('toast', type: 'success', message: 'Logo klien dihapus.');
    }

    public function simpan(): void
    {
        $usaha = Auth::user()?->usaha;

        $validated = $this->validate([
            'nama' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'perusahaan' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:50'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'logoUpload' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
        ], [
            'nama.required' => 'Nama klien wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'logoUpload.mimes' => 'Logo klien harus berformat PNG atau JPG.',
            'logoUpload.max' => 'Ukuran logo klien maksimal 2 MB.',
        ]);

        if ($this->editingId) {
            $klien = Klien::findOrFail($this->editingId);
            $this->authorize('update', $klien);

            $logoPath = $klien->logo_path;
            if ($this->logoUpload) {
                if ($logoPath) {
                    Storage::disk('public')->delete($logoPath);
                }
                $logoPath = $this->logoUpload->store('logo-klien', 'public');
            }

            $klien->update([
                'nama' => $validated['nama'],
                'jenis_kelamin' => ($validated['jenis_kelamin'] ?? '') !== '' ? $validated['jenis_kelamin'] : null,
                'perusahaan' => $validated['perusahaan'] ?: null,
                'email' => $validated['email'] ?: null,
                'telepon' => $validated['telepon'] ?: null,
                'alamat' => $validated['alamat'] ?: null,
                'logo_path' => $logoPath,
            ]);

            $pesan = 'Data klien berhasil diperbarui.';
        } else {
            $this->authorize('create', Klien::class);

            $logoPath = $this->logoUpload
                ? $this->logoUpload->store('logo-klien', 'public')
                : null;

            Klien::create([
                'usaha_id' => $usaha->id,
                'nama' => $validated['nama'],
                'jenis_kelamin' => ($validated['jenis_kelamin'] ?? '') !== '' ? $validated['jenis_kelamin'] : null,
                'perusahaan' => $validated['perusahaan'] ?: null,
                'email' => $validated['email'] ?: null,
                'telepon' => $validated['telepon'] ?: null,
                'alamat' => $validated['alamat'] ?: null,
                'logo_path' => $logoPath,
            ]);

            $pesan = 'Klien baru berhasil ditambahkan.';
        }

        $this->reset('logoUpload');

        $this->dispatch('close-modal', 'modal-form-klien');
        $this->dispatch('toast', type: 'success', message: $pesan);
    }

    public function bukaModalHapus(int $id): void
    {
        $klien = Klien::findOrFail($id);
        $this->authorize('view', $klien);

        if ($klien->invoices()->exists()) {
            $this->dispatch('toast', type: 'warning', message: 'Klien tidak dapat dihapus karena sudah memiliki invoice.');

            return;
        }

        $this->deletingId = $klien->id;
        $this->dispatch('open-modal', 'modal-hapus-klien');
    }

    public function konfirmasiHapus(): void
    {
        $klien = Klien::findOrFail((int) $this->deletingId);
        $this->authorize('delete', $klien);

        if ($klien->logo_path) {
            Storage::disk('public')->delete($klien->logo_path);
        }

        $klien->delete();

        $this->dispatch('close-modal', 'modal-hapus-klien');
        $this->dispatch('toast', type: 'success', message: 'Klien berhasil dihapus.');
    }

    public function render()
    {
        $usaha = Auth::user()?->usaha;

        $query = $usaha->kliens()
            ->withCount('invoices')
            ->withSum(['invoices as total_lunas_sum' => fn (Builder $q) => $q->where('status', StatusInvoice::Lunas)], 'total')
            ->withSum(['invoices as total_belum_sum' => fn (Builder $q) => $q->where('status', StatusInvoice::BelumDibayar)], 'total')
            ->orderBy('nama');

        if ($this->cari !== '') {
            $kata = '%'.trim($this->cari).'%';
            $query->where(function (Builder $q) use ($kata): void {
                $q->where('nama', 'like', $kata)
                    ->orWhere('perusahaan', 'like', $kata)
                    ->orWhere('email', 'like', $kata)
                    ->orWhere('telepon', 'like', $kata);
            });
        }

        $lunasQuery = $usaha->invoices()->where('status', StatusInvoice::Lunas);
        $belumQuery = $usaha->invoices()->belumJatuhTempo();
        $terlambatQuery = $usaha->invoices()->terlambat();

        return view('livewire.klien.index', [
            'kliens' => $query->paginate(10),
            'ringkasanKlien' => [
                'total_klien' => (int) $usaha->kliens()->count(),
                'lunas_nominal' => (int) $lunasQuery->sum('total'),
                'lunas_jumlah' => (int) $lunasQuery->count(),
                'belum_nominal' => (int) $belumQuery->sum('total'),
                'belum_jumlah' => (int) $belumQuery->count(),
                'terlambat_nominal' => (int) $terlambatQuery->sum('total'),
                'terlambat_jumlah' => (int) $terlambatQuery->count(),
            ],
        ]);
    }
}
