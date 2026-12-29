<?php

namespace App\Livewire\Pengeluaran;

use App\Models\Pengeluaran;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Catatan Pengeluaran')]
class Index extends Component
{
    use WithPagination;

    public string $cari = '';

    public string $filterKategori = '';

    public ?int $editingId = null;

    public ?int $hapusId = null;

    public string $kategori = 'Operasional';

    public string $deskripsi = '';

    public string $tanggal = '';

    public string|int $nominal = '';

    public string $catatan = '';

    public function mount(): void
    {
        $this->tanggal = now()->toDateString();
    }

    public function updatedCari(): void
    {
        $this->resetPage();
    }

    public function updatedFilterKategori(): void
    {
        $this->resetPage();
    }

    public function bukaModalTambah(): void
    {
        $this->resetValidation();
        $this->reset(['editingId', 'deskripsi', 'nominal', 'catatan']);
        $this->kategori = 'Operasional';
        $this->tanggal = now()->toDateString();
        $this->dispatch('open-modal', 'modal-form-pengeluaran');
    }

    public function bukaModalEdit(int $id): void
    {
        $usaha = Auth::user()?->usaha;
        $item = Pengeluaran::where('usaha_id', $usaha->id)->findOrFail($id);
        $this->authorize('update', $item);

        $this->resetValidation();
        $this->editingId = $item->id;
        $this->kategori = $item->kategori;
        $this->deskripsi = $item->deskripsi;
        $this->tanggal = $item->tanggal?->toDateString() ?? now()->toDateString();
        $this->nominal = (int) $item->nominal;
        $this->catatan = (string) ($item->catatan ?? '');

        $this->dispatch('open-modal', 'modal-form-pengeluaran');
    }

    public function simpan(): void
    {
        $usaha = Auth::user()?->usaha;

        $validated = $this->validate([
            'kategori' => ['required', 'string', Rule::in(Pengeluaran::daftarKategori())],
            'deskripsi' => ['required', 'string', 'max:255'],
            'tanggal' => ['required', 'date'],
            'nominal' => ['required', 'integer', 'min:1'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'kategori.required' => 'Kategori pengeluaran wajib dipilih.',
            'deskripsi.required' => 'Deskripsi pengeluaran wajib diisi.',
            'tanggal.required' => 'Tanggal pengeluaran wajib diisi.',
            'nominal.required' => 'Nominal pengeluaran wajib diisi.',
            'nominal.min' => 'Nominal pengeluaran harus lebih dari Rp 0.',
        ]);

        if ($this->editingId) {
            $item = Pengeluaran::where('usaha_id', $usaha->id)->findOrFail($this->editingId);
            $this->authorize('update', $item);
            $item->update($validated);
            $pesan = 'Catatan pengeluaran berhasil diperbarui.';
        } else {
            Pengeluaran::create([
                ...$validated,
                'usaha_id' => $usaha->id,
            ]);
            $pesan = 'Pengeluaran baru berhasil dicatat.';
        }

        $this->dispatch('close-modal', 'modal-form-pengeluaran');
        $this->dispatch('toast', type: 'success', message: $pesan);
    }

    public function bukaModalHapus(int $id): void
    {
        $usaha = Auth::user()?->usaha;
        $item = Pengeluaran::where('usaha_id', $usaha->id)->findOrFail($id);
        $this->authorize('delete', $item);

        $this->hapusId = $item->id;
        $this->dispatch('open-modal', 'modal-hapus-pengeluaran');
    }

    public function konfirmasiHapus(): void
    {
        if (! $this->hapusId) {
            return;
        }

        $usaha = Auth::user()?->usaha;
        $item = Pengeluaran::where('usaha_id', $usaha->id)->findOrFail($this->hapusId);
        $this->authorize('delete', $item);

        $item->delete();
        $this->hapusId = null;
        $this->dispatch('close-modal', 'modal-hapus-pengeluaran');
        $this->dispatch('toast', type: 'success', message: 'Catatan pengeluaran dihapus.');
    }

    public function render()
    {
        $user = Auth::user();
        $usaha = $user?->usaha;

        $bulanIni = (int) Pengeluaran::where('usaha_id', $usaha->id)
            ->whereYear('tanggal', now()->year)
            ->whereMonth('tanggal', now()->month)
            ->sum('nominal');

        $tahunIni = (int) Pengeluaran::where('usaha_id', $usaha->id)
            ->whereYear('tanggal', now()->year)
            ->sum('nominal');

        $totalCatatan = Pengeluaran::where('usaha_id', $usaha->id)->count();

        $pengeluarans = Pengeluaran::query()
            ->where('usaha_id', $usaha->id)
            ->when($this->cari !== '', function ($q) {
                $term = '%'.$this->cari.'%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('deskripsi', 'like', $term)
                        ->orWhere('catatan', 'like', $term);
                });
            })
            ->when($this->filterKategori !== '', fn ($q) => $q->where('kategori', $this->filterKategori))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(10);

        return view('livewire.pengeluaran.index', [
            'pengeluarans' => $pengeluarans,
            'daftarKategori' => Pengeluaran::daftarKategori(),
            'bisaHapus' => ! $user?->isStaf(),
            'ringkasan' => [
                'bulan_ini' => $bulanIni,
                'tahun_ini' => $tahunIni,
                'total_catatan' => $totalCatatan,
            ],
        ]);
    }
}
