<?php

namespace App\Livewire\Invoice;

use App\Enums\StatusInvoice;
use App\Enums\TemplateInvoice;
use App\Enums\TipeDiskon;
use App\Models\Invoice;
use App\Models\InvoiceBerulang;
use App\Services\HitungInvoice;
use App\Services\NomorInvoice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Invoice Berulang')]
class Berulang extends Component
{
    use WithPagination;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public string $judul = '';

    public ?int $klien_id = null;

    public string $frekuensi = 'bulanan';

    public string $tanggal_berikutnya = '';

    public bool $otomatis_terbit = false;

    public string $template_invoice = 'klasik-navy';

    public string $catatan = '';

    /** @var array<int, array{deskripsi: string, jumlah: string|int|float, satuan: string, harga_satuan: string|int}> */
    public array $items = [];

    public function mount(): void
    {
        $usaha = Auth::user()?->usaha;
        $this->tanggal_berikutnya = now()->addMonth()->toDateString();
        $this->template_invoice = $usaha?->template_invoice ?: TemplateInvoice::KlasikNavy->value;
        $this->catatan = (string) ($usaha?->catatan_default ?? '');
        $this->items = [
            ['deskripsi' => '', 'jumlah' => 1, 'satuan' => 'paket', 'harga_satuan' => 0],
        ];
    }

    public function tambahItem(): void
    {
        $this->items[] = ['deskripsi' => '', 'jumlah' => 1, 'satuan' => 'paket', 'harga_satuan' => 0];
    }

    public function hapusItem(int $index): void
    {
        if (count($this->items) <= 1) {
            return;
        }
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function bukaModalTambah(): void
    {
        $this->authorize('create', InvoiceBerulang::class);
        $usaha = Auth::user()?->usaha;

        $this->reset(['editingId', 'judul', 'klien_id', 'otomatis_terbit']);
        $this->frekuensi = 'bulanan';
        $this->tanggal_berikutnya = now()->addMonth()->toDateString();
        $this->template_invoice = $usaha->template_invoice ?: TemplateInvoice::KlasikNavy->value;
        $this->catatan = (string) ($usaha->catatan_default ?? '');
        $this->items = [
            ['deskripsi' => '', 'jumlah' => 1, 'satuan' => 'paket', 'harga_satuan' => 0],
        ];
        $this->resetValidation();
        $this->dispatch('open-modal', 'modal-form-berulang');
    }

    public function bukaModalEdit(int $id): void
    {
        $jadwal = InvoiceBerulang::findOrFail($id);
        $this->authorize('update', $jadwal);

        $this->editingId = $jadwal->id;
        $this->judul = $jadwal->judul;
        $this->klien_id = $jadwal->klien_id;
        $this->frekuensi = $jadwal->frekuensi;
        $this->tanggal_berikutnya = $jadwal->tanggal_berikutnya->toDateString();
        $this->otomatis_terbit = $jadwal->otomatis_terbit;
        $this->template_invoice = $jadwal->template_invoice;
        $this->catatan = (string) ($jadwal->catatan ?? '');
        $this->items = $jadwal->items_json;
        $this->resetValidation();
        $this->dispatch('open-modal', 'modal-form-berulang');
    }

    public function simpan(): void
    {
        $usaha = Auth::user()?->usaha;

        $validated = $this->validate([
            'judul' => ['required', 'string', 'max:255'],
            'klien_id' => ['required', Rule::exists('kliens', 'id')->where('usaha_id', $usaha->id)],
            'frekuensi' => ['required', Rule::in(['mingguan', 'bulanan'])],
            'tanggal_berikutnya' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'template_invoice' => ['nullable', 'string', Rule::in(array_column(TemplateInvoice::cases(), 'value'))],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.deskripsi' => ['required', 'string', 'max:255'],
            'items.*.jumlah' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'items.*.satuan' => ['nullable', 'string', 'max:50'],
            'items.*.harga_satuan' => ['required', 'integer', 'min:0', 'max:100000000000'],
        ], [
            'judul.required' => 'Nama jadwal wajib diisi.',
            'klien_id.required' => 'Pilih klien terlebih dahulu.',
            'items.*.deskripsi.required' => 'Deskripsi item wajib diisi.',
            'items.*.jumlah.gt' => 'Jumlah item harus lebih dari 0.',
        ]);

        $data = [
            'usaha_id' => $usaha->id,
            'klien_id' => $validated['klien_id'],
            'judul' => $validated['judul'],
            'frekuensi' => $validated['frekuensi'],
            'tanggal_berikutnya' => $validated['tanggal_berikutnya'],
            'otomatis_terbit' => $this->otomatis_terbit,
            'template_invoice' => $this->template_invoice,
            'catatan' => $validated['catatan'] ?: null,
            'items_json' => $validated['items'],
        ];

        if ($this->editingId) {
            $jadwal = InvoiceBerulang::findOrFail($this->editingId);
            $this->authorize('update', $jadwal);
            $jadwal->update($data);
            $pesan = 'Jadwal invoice berulang diperbarui.';
        } else {
            $this->authorize('create', InvoiceBerulang::class);
            InvoiceBerulang::create($data);
            $pesan = 'Jadwal invoice berulang dibuat.';
        }

        $this->dispatch('close-modal', 'modal-form-berulang');
        $this->dispatch('toast', type: 'success', message: $pesan);
    }

    public function toggleAktif(int $id): void
    {
        $jadwal = InvoiceBerulang::findOrFail($id);
        $this->authorize('update', $jadwal);

        $jadwal->update(['is_active' => ! $jadwal->is_active]);
        $this->dispatch('toast', type: 'success', message: $jadwal->is_active ? 'Jadwal diaktifkan.' : 'Jadwal dijeda.');
    }

    public function jalankanSekarang(int $id, HitungInvoice $hitungInvoice, NomorInvoice $nomorInvoice): void
    {
        $jadwal = InvoiceBerulang::with(['usaha', 'klien'])->findOrFail($id);
        $this->authorize('update', $jadwal);

        $usaha = $jadwal->usaha;
        $klien = $jadwal->klien;

        $invoice = DB::transaction(function () use ($jadwal, $usaha, $klien, $hitungInvoice, $nomorInvoice): Invoice {
            $hasil = $hitungInvoice->hitung(
                items: $jadwal->items_json,
                tipeDiskon: TipeDiskon::Nominal,
                nilaiDiskon: 0,
                tarifPajak: (float) $usaha->tarif_pajak_default,
            );

            $tanggalTerbit = today();
            $terbitkan = $jadwal->otomatis_terbit;

            $inv = Invoice::create([
                'usaha_id' => $usaha->id,
                'klien_id' => $klien->id,
                'nomor_invoice' => $terbitkan ? $nomorInvoice->berikutnya($usaha, $tanggalTerbit) : null,
                'status' => $terbitkan ? StatusInvoice::BelumDibayar : StatusInvoice::Draf,
                'tanggal_terbit' => $tanggalTerbit->toDateString(),
                'tanggal_jatuh_tempo' => $tanggalTerbit->copy()->addDays(14)->toDateString(),
                'token_publik' => $terbitkan ? Str::random(32) : null,
                'publik_aktif' => true,
                'tipe_diskon' => TipeDiskon::Nominal,
                'nilai_diskon' => 0,
                'tarif_pajak' => (float) $usaha->tarif_pajak_default,
                'subtotal' => $hasil['subtotal'],
                'jumlah_diskon' => $hasil['jumlah_diskon'],
                'jumlah_pajak' => $hasil['jumlah_pajak'],
                'total' => $hasil['total'],
                'catatan' => $jadwal->catatan ?: $usaha->catatan_default,
                'ttd_path' => $usaha->ttd_path,
                'template_invoice' => $jadwal->template_invoice ?: $usaha->template_invoice,
                'snapshot_usaha' => $terbitkan ? [
                    'nama_usaha' => $usaha->nama_usaha,
                    'nama_pemilik' => $usaha->user?->name,
                    'alamat' => $usaha->alamat,
                    'telepon' => $usaha->telepon,
                    'email' => $usaha->email,
                    'logo_path' => $usaha->logo_path,
                ] : null,
                'snapshot_klien' => $terbitkan ? [
                    'nama' => $klien->nama,
                    'perusahaan' => $klien->perusahaan,
                    'email' => $klien->email,
                    'telepon' => $klien->telepon,
                    'alamat' => $klien->alamat,
                    'logo_path' => $klien->logo_path,
                ] : null,
                'snapshot_rekening' => $terbitkan ? [
                    'nama_bank' => $usaha->nama_bank,
                    'no_rekening' => $usaha->no_rekening,
                    'atas_nama_rekening' => $usaha->atas_nama_rekening,
                    'qris_path' => $usaha->qris_path,
                ] : null,
            ]);

            foreach ($hasil['items'] as $itemData) {
                $inv->items()->create($itemData);
            }

            $jadwal->update(['terakhir_dibuat_pada' => now()]);

            return $inv;
        });

        $pesan = $invoice->nomor_invoice
            ? "Invoice {$invoice->nomor_invoice} berhasil diterbitkan."
            : 'Draf invoice baru berhasil dibuat.';

        $this->dispatch('toast', type: 'success', message: $pesan);
    }

    public function bukaModalHapus(int $id): void
    {
        $jadwal = InvoiceBerulang::findOrFail($id);
        $this->authorize('delete', $jadwal);
        $this->deletingId = $jadwal->id;
        $this->dispatch('open-modal', 'modal-hapus-berulang');
    }

    public function konfirmasiHapus(): void
    {
        $jadwal = InvoiceBerulang::findOrFail((int) $this->deletingId);
        $this->authorize('delete', $jadwal);
        $jadwal->delete();
        $this->dispatch('close-modal', 'modal-hapus-berulang');
        $this->dispatch('toast', type: 'success', message: 'Jadwal invoice berulang dihapus.');
    }

    public function render()
    {
        $usaha = Auth::user()?->usaha;

        return view('livewire.invoice.berulang', [
            'jadwals' => $usaha->invoiceBerulangs()->with('klien')->latest('id')->paginate(10),
            'daftarKlien' => $usaha->kliens()->orderBy('nama')->get(),
        ]);
    }
}
