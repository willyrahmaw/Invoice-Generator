<?php

namespace App\Livewire\Penawaran;

use App\Enums\StatusPenawaran;
use App\Models\Penawaran;
use App\Services\KonversiPenawaranKeInvoice;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Penawaran Harga')]
class Daftar extends Component
{
    use WithPagination;

    public string $cari = '';

    public string $filterStatus = '';

    public ?int $hapusId = null;

    public ?int $bagikanId = null;

    public string $linkPublik = '';

    public bool $publikAktif = true;

    public function updatedCari(): void
    {
        $this->resetPage();
    }

    public function updatedFilterStatus(): void
    {
        $this->resetPage();
    }

    public function jadikanInvoice(int $id, KonversiPenawaranKeInvoice $konverter)
    {
        $usaha = Auth::user()?->usaha;
        $penawaran = Penawaran::where('usaha_id', $usaha->id)->findOrFail($id);
        $this->authorize('update', $penawaran);

        $invoice = $konverter->konversi($penawaran);

        session()->flash('toast', [
            'type' => 'success',
            'message' => 'Penawaran berhasil dikonversi menjadi draf invoice. Silakan periksa lalu terbitkan.',
        ]);

        return $this->redirect(route('invoice.edit', $invoice), navigate: false);
    }

    public function tandaiDitolak(int $id): void
    {
        $usaha = Auth::user()?->usaha;
        $penawaran = Penawaran::where('usaha_id', $usaha->id)->findOrFail($id);
        $this->authorize('update', $penawaran);

        if ($penawaran->invoice_id) {
            $this->dispatch('toast', type: 'error', message: 'Penawaran yang sudah menjadi invoice tidak dapat ditolak.');

            return;
        }

        $penawaran->update(['status' => StatusPenawaran::Ditolak]);
        $this->dispatch('toast', type: 'success', message: 'Status penawaran diubah menjadi Ditolak.');
    }

    public function bukaModalBagikan(int $id): void
    {
        $usaha = Auth::user()?->usaha;
        $penawaran = Penawaran::where('usaha_id', $usaha->id)->findOrFail($id);
        $this->authorize('view', $penawaran);

        if ($penawaran->status === StatusPenawaran::Draf || ! $penawaran->token_publik) {
            $this->dispatch('toast', type: 'error', message: 'Penawaran draf belum dapat dibagikan. Terbitkan/kirim terlebih dahulu.');

            return;
        }

        $this->bagikanId = $penawaran->id;
        $this->publikAktif = (bool) $penawaran->publik_aktif;
        $this->linkPublik = route('publik.penawaran', $penawaran->token_publik);
        $this->dispatch('open-modal', 'modal-bagikan-penawaran');
    }

    public function togglePublikAktif(): void
    {
        if (! $this->bagikanId) {
            return;
        }

        $usaha = Auth::user()?->usaha;
        $penawaran = Penawaran::where('usaha_id', $usaha->id)->findOrFail($this->bagikanId);
        $this->authorize('update', $penawaran);

        $penawaran->update(['publik_aktif' => ! $penawaran->publik_aktif]);
        $this->publikAktif = (bool) $penawaran->publik_aktif;

        $this->dispatch('toast', type: 'success', message: $this->publikAktif ? 'Link publik penawaran diaktifkan.' : 'Link publik penawaran dinonaktifkan.');
    }

    public function bukaModalHapus(int $id): void
    {
        $usaha = Auth::user()?->usaha;
        $penawaran = Penawaran::where('usaha_id', $usaha->id)->findOrFail($id);
        $this->authorize('delete', $penawaran);

        $this->hapusId = $penawaran->id;
        $this->dispatch('open-modal', 'modal-hapus-penawaran');
    }

    public function konfirmasiHapus(): void
    {
        if (! $this->hapusId) {
            return;
        }

        $usaha = Auth::user()?->usaha;
        $penawaran = Penawaran::where('usaha_id', $usaha->id)->findOrFail($this->hapusId);
        $this->authorize('delete', $penawaran);

        if ($penawaran->status !== StatusPenawaran::Draf) {
            $this->dispatch('toast', type: 'error', message: 'Hanya penawaran draf yang dapat dihapus.');
            $this->dispatch('close-modal', 'modal-hapus-penawaran');

            return;
        }

        $penawaran->delete();
        $this->hapusId = null;
        $this->dispatch('close-modal', 'modal-hapus-penawaran');
        $this->dispatch('toast', type: 'success', message: 'Draf penawaran dihapus.');
    }

    public function render()
    {
        $usaha = Auth::user()?->usaha;

        $penawarans = Penawaran::query()
            ->with(['klien', 'invoice'])
            ->where('usaha_id', $usaha->id)
            ->when($this->cari !== '', function ($q) {
                $term = '%'.$this->cari.'%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('nomor_penawaran', 'like', $term)
                        ->orWhereHas('klien', fn ($k) => $k->where('nama', 'like', $term));
                });
            })
            ->when($this->filterStatus === 'kedaluwarsa', function ($q) {
                $q->where('status', StatusPenawaran::Terkirim->value)
                    ->whereDate('berlaku_hingga', '<', now()->startOfDay());
            })
            ->when($this->filterStatus !== '' && $this->filterStatus !== 'kedaluwarsa', function ($q) {
                $q->where('status', $this->filterStatus);
            })
            ->latest('id')
            ->paginate(10);

        return view('livewire.penawaran.daftar', [
            'penawarans' => $penawarans,
        ]);
    }
}
