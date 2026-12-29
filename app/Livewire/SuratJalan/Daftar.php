<?php

namespace App\Livewire\SuratJalan;

use App\Enums\StatusSuratJalan;
use App\Models\SuratJalan;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Surat Jalan')]
class Daftar extends Component
{
    use WithPagination;

    public string $cari = '';

    public string $filterStatus = '';

    public ?int $hapusId = null;

    public function updatedCari(): void
    {
        $this->resetPage();
    }

    public function updatedFilterStatus(): void
    {
        $this->resetPage();
    }

    public function ubahStatus(int $id, string $statusBaru): void
    {
        $usaha = Auth::user()?->usaha;
        $suratJalan = SuratJalan::where('usaha_id', $usaha->id)->findOrFail($id);
        $this->authorize('update', $suratJalan);

        $enum = StatusSuratJalan::tryFrom($statusBaru);
        if (! $enum) {
            return;
        }

        $suratJalan->update(['status' => $enum]);
        $this->dispatch('toast', type: 'success', message: 'Status surat jalan diubah menjadi '.$enum->label().'.');
    }

    public function bukaModalHapus(int $id): void
    {
        $usaha = Auth::user()?->usaha;
        $suratJalan = SuratJalan::where('usaha_id', $usaha->id)->findOrFail($id);
        $this->authorize('delete', $suratJalan);

        $this->hapusId = $suratJalan->id;
        $this->dispatch('open-modal', 'modal-hapus-sj');
    }

    public function konfirmasiHapus(): void
    {
        if (! $this->hapusId) {
            return;
        }

        $usaha = Auth::user()?->usaha;
        $suratJalan = SuratJalan::where('usaha_id', $usaha->id)->findOrFail($this->hapusId);
        $this->authorize('delete', $suratJalan);

        $suratJalan->delete();
        $this->hapusId = null;
        $this->dispatch('close-modal', 'modal-hapus-sj');
        $this->dispatch('toast', type: 'success', message: 'Surat jalan berhasil dihapus.');
    }

    public function render()
    {
        $usaha = Auth::user()?->usaha;

        $suratJalans = SuratJalan::query()
            ->with(['klien', 'invoice'])
            ->withCount('items')
            ->where('usaha_id', $usaha->id)
            ->when($this->cari !== '', function ($q) {
                $term = '%'.$this->cari.'%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('nomor_surat_jalan', 'like', $term)
                        ->orWhere('nama_ekspedisi', 'like', $term)
                        ->orWhere('no_resi_plat', 'like', $term)
                        ->orWhereHas('klien', fn ($k) => $k->where('nama', 'like', $term));
                });
            })
            ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus))
            ->latest('id')
            ->paginate(10);

        return view('livewire.surat-jalan.daftar', [
            'suratJalans' => $suratJalans,
        ]);
    }
}
