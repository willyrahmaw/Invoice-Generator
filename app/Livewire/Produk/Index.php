<?php

namespace App\Livewire\Produk;

use App\Models\Produk;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Produk & Jasa')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $cari = '';

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public string $nama = '';

    public string $satuan = 'paket';

    public string|int $harga_satuan = 0;

    public string $deskripsi = '';

    public function updatedCari(): void
    {
        $this->resetPage();
    }

    public function bukaModalTambah(): void
    {
        $this->authorize('create', Produk::class);
        $this->reset(['editingId', 'nama', 'deskripsi']);
        $this->satuan = 'paket';
        $this->harga_satuan = 0;
        $this->resetValidation();
        $this->dispatch('open-modal', 'modal-form-produk');
    }

    public function bukaModalEdit(int $id): void
    {
        $produk = Produk::findOrFail($id);
        $this->authorize('update', $produk);

        $this->editingId = $produk->id;
        $this->nama = $produk->nama;
        $this->satuan = (string) ($produk->satuan ?? '');
        $this->harga_satuan = $produk->harga_satuan;
        $this->deskripsi = (string) ($produk->deskripsi ?? '');
        $this->resetValidation();
        $this->dispatch('open-modal', 'modal-form-produk');
    }

    public function simpan(): void
    {
        $usaha = Auth::user()?->usaha;

        $validated = $this->validate([
            'nama' => ['required', 'string', 'max:255'],
            'satuan' => ['nullable', 'string', 'max:50'],
            'harga_satuan' => ['required', 'integer', 'min:0'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
        ], [
            'nama.required' => 'Nama produk atau jasa wajib diisi.',
            'harga_satuan.min' => 'Harga satuan tidak boleh negatif.',
        ]);

        if ($this->editingId) {
            $produk = Produk::findOrFail($this->editingId);
            $this->authorize('update', $produk);

            $produk->update([
                'nama' => $validated['nama'],
                'satuan' => $validated['satuan'] ?: null,
                'harga_satuan' => (int) $validated['harga_satuan'],
                'deskripsi' => $validated['deskripsi'] ?: null,
            ]);
            $pesan = 'Produk/jasa berhasil diperbarui.';
        } else {
            $this->authorize('create', Produk::class);

            Produk::create([
                'usaha_id' => $usaha->id,
                'nama' => $validated['nama'],
                'satuan' => $validated['satuan'] ?: null,
                'harga_satuan' => (int) $validated['harga_satuan'],
                'deskripsi' => $validated['deskripsi'] ?: null,
            ]);
            $pesan = 'Produk/jasa baru berhasil ditambahkan.';
        }

        $this->dispatch('close-modal', 'modal-form-produk');
        $this->dispatch('toast', type: 'success', message: $pesan);
    }

    public function bukaModalHapus(int $id): void
    {
        $produk = Produk::findOrFail($id);
        $this->authorize('delete', $produk);

        $this->deletingId = $produk->id;
        $this->dispatch('open-modal', 'modal-hapus-produk');
    }

    public function konfirmasiHapus(): void
    {
        $produk = Produk::findOrFail((int) $this->deletingId);
        $this->authorize('delete', $produk);

        $produk->delete();

        $this->dispatch('close-modal', 'modal-hapus-produk');
        $this->dispatch('toast', type: 'success', message: 'Produk/jasa berhasil dihapus.');
    }

    public function render()
    {
        $usaha = Auth::user()?->usaha;

        $query = $usaha->produks()->orderBy('nama');

        if ($this->cari !== '') {
            $kata = '%'.trim($this->cari).'%';
            $query->where(function (Builder $q) use ($kata): void {
                $q->where('nama', 'like', $kata)
                    ->orWhere('deskripsi', 'like', $kata);
            });
        }

        return view('livewire.produk.index', [
            'produks' => $query->paginate(10),
        ]);
    }
}
