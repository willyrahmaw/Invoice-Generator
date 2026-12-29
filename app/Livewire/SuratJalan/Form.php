<?php

namespace App\Livewire\SuratJalan;

use App\Enums\StatusInvoice;
use App\Enums\StatusSuratJalan;
use App\Models\Invoice;
use App\Models\ItemSuratJalan;
use App\Models\Klien;
use App\Models\Produk;
use App\Models\SuratJalan;
use App\Services\NomorSuratJalan;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Buat / Edit Surat Jalan')]
class Form extends Component
{
    public ?int $suratJalanId = null;

    public ?int $invoice_id = null;

    public ?int $klien_id = null;

    public string $tanggal_kirim = '';

    public bool $pakai_kurir = false;

    public string $nama_ekspedisi = '';

    public string $nama_kurir = '';

    public string $no_resi_plat = '';

    public string $alamat_tujuan = '';

    public string $catatan = '';

    /** @var array<int, array{deskripsi: string, jumlah: string|int|float, satuan: string, keterangan: string}> */
    public array $items = [];

    public function mount(?SuratJalan $suratJalan = null): void
    {
        $usaha = Auth::user()?->usaha;

        if ($suratJalan && $suratJalan->exists) {
            $this->authorize('update', $suratJalan);
            $suratJalan->load('items');

            $this->suratJalanId = $suratJalan->id;
            $this->invoice_id = $suratJalan->invoice_id;
            $this->klien_id = $suratJalan->klien_id;
            $this->tanggal_kirim = $suratJalan->tanggal_kirim?->toDateString() ?? now()->toDateString();
            $this->pakai_kurir = (bool) $suratJalan->pakai_kurir;
            $this->nama_ekspedisi = (string) ($suratJalan->nama_ekspedisi ?? '');
            $this->nama_kurir = (string) ($suratJalan->nama_kurir ?? '');
            $this->no_resi_plat = (string) ($suratJalan->no_resi_plat ?? '');
            $this->alamat_tujuan = (string) ($suratJalan->alamat_tujuan ?? '');
            $this->catatan = (string) ($suratJalan->catatan ?? '');

            $this->items = $suratJalan->items->map(fn ($item) => [
                'deskripsi' => $item->deskripsi,
                'jumlah' => (float) $item->jumlah,
                'satuan' => (string) ($item->satuan ?? ''),
                'keterangan' => (string) ($item->keterangan ?? ''),
            ])->all();
        } else {
            $this->tanggal_kirim = now()->toDateString();
            $this->items = [
                ['deskripsi' => '', 'jumlah' => 1, 'satuan' => 'pcs', 'keterangan' => ''],
            ];

            $invoiceQuery = request()->integer('invoice_id');
            if ($invoiceQuery) {
                $this->muatDariInvoice($invoiceQuery);
            }
        }
    }

    public function updatedInvoiceId($value): void
    {
        if ($value) {
            $this->muatDariInvoice((int) $value);
        }
    }

    public function updatedKlienId($value): void
    {
        $usaha = Auth::user()?->usaha;
        if ($value && $this->alamat_tujuan === '') {
            $klien = Klien::where('usaha_id', $usaha->id)->find((int) $value);
            if ($klien?->alamat) {
                $this->alamat_tujuan = $klien->alamat;
            }
        }
    }

    public function muatDariInvoice(int $invoiceId): void
    {
        $usaha = Auth::user()?->usaha;
        $invoice = Invoice::with(['items', 'klien'])
            ->where('usaha_id', $usaha->id)
            ->find($invoiceId);

        if (! $invoice) {
            return;
        }

        $this->invoice_id = $invoice->id;
        $this->klien_id = $invoice->klien_id;
        $this->alamat_tujuan = (string) ($invoice->klien?->alamat ?? ($invoice->snapshot_klien['alamat'] ?? ''));

        if ($invoice->items->isNotEmpty()) {
            $this->items = $invoice->items->map(fn ($item) => [
                'deskripsi' => $item->deskripsi,
                'jumlah' => (float) $item->jumlah,
                'satuan' => (string) ($item->satuan ?? 'pcs'),
                'keterangan' => '',
            ])->all();
        }
    }

    public function tambahItem(): void
    {
        $this->items[] = ['deskripsi' => '', 'jumlah' => 1, 'satuan' => 'pcs', 'keterangan' => ''];
    }

    public function tambahDariKatalog(int $produkId): void
    {
        $usaha = Auth::user()?->usaha;
        $produk = Produk::where('usaha_id', $usaha->id)->findOrFail($produkId);

        $itemBaru = [
            'deskripsi' => $produk->nama,
            'jumlah' => 1,
            'satuan' => (string) ($produk->satuan ?? 'pcs'),
            'keterangan' => '',
        ];

        if (count($this->items) === 1 && trim((string) ($this->items[0]['deskripsi'] ?? '')) === '') {
            $this->items[0] = $itemBaru;
        } else {
            $this->items[] = $itemBaru;
        }
    }

    public function hapusItem(int $index): void
    {
        if (count($this->items) <= 1) {
            return;
        }

        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function simpan(NomorSuratJalan $nomorSuratJalan)
    {
        $usaha = Auth::user()?->usaha;

        $validated = $this->validate([
            'klien_id' => ['required', Rule::exists('kliens', 'id')->where('usaha_id', $usaha->id)],
            'invoice_id' => ['nullable', Rule::exists('invoices', 'id')->where('usaha_id', $usaha->id)],
            'tanggal_kirim' => ['required', 'date'],
            'pakai_kurir' => ['boolean'],
            'nama_ekspedisi' => ['nullable', 'string', 'max:100'],
            'nama_kurir' => ['nullable', 'string', 'max:100'],
            'no_resi_plat' => ['nullable', 'string', 'max:100'],
            'alamat_tujuan' => ['nullable', 'string', 'max:1000'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.deskripsi' => ['required', 'string', 'max:255'],
            'items.*.jumlah' => ['required', 'numeric', 'gt:0'],
            'items.*.satuan' => ['nullable', 'string', 'max:50'],
            'items.*.keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'klien_id.required' => 'Pilih penerima / klien terlebih dahulu.',
            'tanggal_kirim.required' => 'Tanggal kirim wajib diisi.',
            'items.*.deskripsi.required' => 'Nama barang/jasa wajib diisi.',
            'items.*.jumlah.gt' => 'Jumlah harus lebih dari 0.',
        ]);

        $suratJalan = DB::transaction(function () use ($usaha, $validated, $nomorSuratJalan): SuratJalan {
            if ($this->suratJalanId) {
                $sj = SuratJalan::lockForUpdate()->findOrFail($this->suratJalanId);
                $this->authorize('update', $sj);
            } else {
                $sj = new SuratJalan;
                $sj->usaha_id = $usaha->id;
                $sj->status = StatusSuratJalan::MenungguKirim;
                $sj->nomor_surat_jalan = $nomorSuratJalan->berikutnya(
                    $usaha,
                    Carbon::parse($validated['tanggal_kirim'])
                );
            }

            $klien = Klien::where('usaha_id', $usaha->id)->find($validated['klien_id']);

            $sj->invoice_id = $validated['invoice_id'] ?: null;
            $sj->klien_id = $klien?->id;
            $sj->tanggal_kirim = $validated['tanggal_kirim'];
            $sj->pakai_kurir = (bool) $this->pakai_kurir;
            $sj->nama_ekspedisi = $this->pakai_kurir ? ($validated['nama_ekspedisi'] ?: null) : null;
            $sj->nama_kurir = $this->pakai_kurir ? ($validated['nama_kurir'] ?: null) : null;
            $sj->no_resi_plat = $this->pakai_kurir ? ($validated['no_resi_plat'] ?: null) : null;
            $sj->alamat_tujuan = $validated['alamat_tujuan'] ?: $klien?->alamat;
            $sj->catatan = $validated['catatan'] ?: null;
            $sj->ttd_path = $usaha->ttd_path;
            $sj->stempel_path = $usaha->stempel_path;

            $sj->snapshot_usaha = [
                'nama_usaha' => $usaha->nama_usaha,
                'nama_pemilik' => $usaha->user?->name,
                'alamat' => $usaha->alamat,
                'telepon' => $usaha->telepon,
                'email' => $usaha->email,
                'logo_path' => $usaha->logo_path,
                'stempel_path' => $usaha->stempel_path,
            ];

            $sj->snapshot_klien = $klien ? [
                'nama' => $klien->nama,
                'perusahaan' => $klien->perusahaan,
                'telepon' => $klien->telepon,
                'alamat' => $sj->alamat_tujuan ?: $klien->alamat,
            ] : null;

            $sj->save();
            $sj->items()->delete();

            foreach ($validated['items'] as $idx => $item) {
                ItemSuratJalan::create([
                    'surat_jalan_id' => $sj->id,
                    'deskripsi' => $item['deskripsi'],
                    'jumlah' => (float) $item['jumlah'],
                    'satuan' => $item['satuan'] ?: null,
                    'keterangan' => $item['keterangan'] ?: null,
                    'urutan' => $idx,
                ]);
            }

            return $sj;
        });

        session()->flash('toast', [
            'type' => 'success',
            'message' => 'Surat Jalan '.$suratJalan->nomor_surat_jalan.' berhasil disimpan.',
        ]);

        return $this->redirect(route('surat-jalan.daftar'), navigate: false);
    }

    public function render()
    {
        $usaha = Auth::user()?->usaha;

        $daftarInvoice = Invoice::where('usaha_id', $usaha->id)
            ->whereNotIn('status', [StatusInvoice::Draf->value, StatusInvoice::Batal->value])
            ->with('klien')
            ->latest('id')
            ->limit(50)
            ->get();

        return view('livewire.surat-jalan.form', [
            'daftarKlien' => $usaha->kliens()->orderBy('nama')->get(),
            'daftarProduk' => $usaha->produks()->orderBy('nama')->get(),
            'daftarInvoice' => $daftarInvoice,
            'isEdit' => $this->suratJalanId !== null,
        ]);
    }
}
