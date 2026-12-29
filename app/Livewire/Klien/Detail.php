<?php

namespace App\Livewire\Klien;

use App\Enums\StatusInvoice;
use App\Models\Invoice;
use App\Models\Klien;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Detail & Riwayat Klien')]
class Detail extends Component
{
    use WithPagination;

    public Klien $klien;

    public string $filterStatus = '';

    public function mount(Klien $klien): void
    {
        $usaha = Auth::user()?->usaha;
        if (! $usaha || $klien->usaha_id !== $usaha->id) {
            abort(403);
        }

        $this->klien = $klien;
    }

    public function updatedFilterStatus(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $semuaInvoice = Invoice::where('klien_id', $this->klien->id)
            ->where('status', '!=', StatusInvoice::Batal->value)
            ->get();

        $totalTransaksi = (int) $semuaInvoice
            ->where('status', '!=', StatusInvoice::Draf)
            ->sum('total');

        $totalLunas = (int) $semuaInvoice
            ->where('status', StatusInvoice::Lunas)
            ->sum('total');

        $sisaTagihan = (int) $semuaInvoice
            ->where('status', StatusInvoice::BelumDibayar)
            ->sum(fn (Invoice $inv) => $inv->sisaTagihan());

        $jumlahInvoice = $semuaInvoice->count();

        $invoices = Invoice::query()
            ->where('klien_id', $this->klien->id)
            ->when($this->filterStatus === 'terlambat', function ($q) {
                $q->where('status', StatusInvoice::BelumDibayar->value)
                    ->whereDate('tanggal_jatuh_tempo', '<', now()->startOfDay());
            })
            ->when($this->filterStatus !== '' && $this->filterStatus !== 'terlambat', function ($q) {
                $q->where('status', $this->filterStatus);
            })
            ->latest('id')
            ->paginate(10);

        return view('livewire.klien.detail', [
            'invoices' => $invoices,
            'ringkasan' => [
                'total_transaksi' => $totalTransaksi,
                'total_lunas' => $totalLunas,
                'sisa_tagihan' => $sisaTagihan,
                'jumlah_invoice' => $jumlahInvoice,
            ],
        ]);
    }
}
