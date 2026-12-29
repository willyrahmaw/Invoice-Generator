<?php

namespace App\Livewire\Penawaran;

use App\Enums\StatusPenawaran;
use App\Enums\TemplateInvoice;
use App\Enums\TipeDiskon;
use App\Models\ItemPenawaran;
use App\Models\Klien;
use App\Models\Penawaran;
use App\Models\Produk;
use App\Models\User;
use App\Services\HitungInvoice;
use App\Services\NomorPenawaran;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Buat / Edit Penawaran Harga')]
class Form extends Component
{
    public ?int $penawaranId = null;

    public ?int $klien_id = null;

    public ?int $rekening_usaha_id = null;

    public string $tanggal_penawaran = '';

    public string $berlaku_hingga = '';

    public string $tipe_diskon = 'nominal';

    public string|int|float $nilai_diskon = 0;

    public string|int|float $tarif_pajak = 0;

    public string $catatan = '';

    public string $template_invoice = 'klasik-navy';

    /** @var array<int, array{deskripsi: string, jumlah: string|int|float, satuan: string, harga_satuan: string|int}> */
    public array $items = [];

    public function mount(?Penawaran $penawaran = null): void
    {
        /** @var User $user */
        $user = Auth::user();
        $usaha = $user->usaha;

        if ($penawaran && $penawaran->exists) {
            $this->authorize('update', $penawaran);
            $penawaran->load('items');

            $this->penawaranId = $penawaran->id;
            $this->klien_id = $penawaran->klien_id;
            $this->rekening_usaha_id = $penawaran->rekening_usaha_id;
            $this->tanggal_penawaran = $penawaran->tanggal_penawaran?->toDateString() ?? now()->toDateString();
            $this->berlaku_hingga = $penawaran->berlaku_hingga?->toDateString() ?? now()->addDays(14)->toDateString();
            $this->tipe_diskon = $penawaran->tipe_diskon->value;
            $this->nilai_diskon = (float) $penawaran->nilai_diskon;
            $this->tarif_pajak = (float) $penawaran->tarif_pajak;
            $this->catatan = (string) ($penawaran->catatan ?? '');
            $this->template_invoice = $penawaran->template_invoice ?: ($usaha?->template_invoice ?? TemplateInvoice::KlasikNavy->value);

            $this->items = $penawaran->items->map(fn ($item) => [
                'deskripsi' => $item->deskripsi,
                'jumlah' => (float) $item->jumlah,
                'satuan' => (string) ($item->satuan ?? ''),
                'harga_satuan' => (int) $item->harga_satuan,
            ])->all();
        } else {
            $rekeningUtama = $usaha->rekeningUsahas()->where('is_utama', true)->first()
                ?? $usaha->rekeningUsahas()->first();
            $this->rekening_usaha_id = $rekeningUtama?->id;

            $this->tanggal_penawaran = now()->toDateString();
            $this->berlaku_hingga = now()->addDays(14)->toDateString();
            $this->tarif_pajak = (float) ($usaha->tarif_pajak_default ?? 0);
            $this->catatan = (string) ($usaha->catatan_default ?? '');
            $this->template_invoice = $usaha->template_invoice ?: TemplateInvoice::KlasikNavy->value;
            $this->items = [
                ['deskripsi' => '', 'jumlah' => 1, 'satuan' => 'paket', 'harga_satuan' => 0],
            ];
        }
    }

    public function tambahItem(): void
    {
        $this->items[] = ['deskripsi' => '', 'jumlah' => 1, 'satuan' => 'paket', 'harga_satuan' => 0];
    }

    public function tambahDariKatalog(int $produkId): void
    {
        $usaha = Auth::user()?->usaha;
        $produk = Produk::where('usaha_id', $usaha->id)->findOrFail($produkId);

        $itemBaru = [
            'deskripsi' => $produk->nama,
            'jumlah' => 1,
            'satuan' => (string) ($produk->satuan ?? 'paket'),
            'harga_satuan' => (int) $produk->harga_satuan,
        ];

        if (count($this->items) === 1 && trim((string) ($this->items[0]['deskripsi'] ?? '')) === '' && (int) ($this->items[0]['harga_satuan'] ?? 0) === 0) {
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

    public function simpanDraf(HitungInvoice $hitungInvoice, NomorPenawaran $nomorPenawaran)
    {
        return $this->simpanPenawaran(false, $hitungInvoice, $nomorPenawaran);
    }

    public function terbitkan(HitungInvoice $hitungInvoice, NomorPenawaran $nomorPenawaran)
    {
        return $this->simpanPenawaran(true, $hitungInvoice, $nomorPenawaran);
    }

    private function simpanPenawaran(bool $terbitkan, HitungInvoice $hitungInvoice, NomorPenawaran $nomorPenawaran)
    {
        $usaha = Auth::user()?->usaha;

        $rules = [
            'klien_id' => $terbitkan
                ? ['required', Rule::exists('kliens', 'id')->where('usaha_id', $usaha->id)]
                : ['nullable', Rule::exists('kliens', 'id')->where('usaha_id', $usaha->id)],
            'tanggal_penawaran' => ['required', 'date'],
            'berlaku_hingga' => ['required', 'date', 'after_or_equal:tanggal_penawaran'],
            'tipe_diskon' => ['required', Rule::in(['nominal', 'persen'])],
            'nilai_diskon' => ['required', 'numeric', 'min:0'],
            'tarif_pajak' => ['required', 'numeric', 'min:0', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'template_invoice' => ['required', Rule::in(array_column(TemplateInvoice::cases(), 'value'))],
            'items' => ['required', 'array', 'min:1'],
            'items.*.deskripsi' => ['required', 'string', 'max:255'],
            'items.*.jumlah' => ['required', 'numeric', 'gt:0'],
            'items.*.satuan' => ['nullable', 'string', 'max:50'],
            'items.*.harga_satuan' => ['required', 'integer', 'min:0'],
        ];

        $messages = [
            'klien_id.required' => 'Pilih klien terlebih dahulu sebelum menerbitkan penawaran.',
            'tanggal_penawaran.required' => 'Tanggal penawaran wajib diisi.',
            'berlaku_hingga.required' => 'Tanggal berlaku hingga wajib diisi.',
            'berlaku_hingga.after_or_equal' => 'Tanggal berlaku hingga tidak boleh sebelum tanggal penawaran.',
            'items.*.deskripsi.required' => 'Deskripsi item wajib diisi.',
            'items.*.jumlah.gt' => 'Jumlah item harus lebih dari 0.',
            'items.*.harga_satuan.min' => 'Harga satuan tidak boleh negatif.',
        ];

        $this->validate($rules, $messages);

        try {
            $hasilHitung = $hitungInvoice->hitung(
                items: $this->items,
                tipeDiskon: TipeDiskon::from($this->tipe_diskon),
                nilaiDiskon: (float) $this->nilai_diskon,
                tarifPajak: (float) $this->tarif_pajak,
            );
        } catch (InvalidArgumentException $e) {
            $this->addError('nilai_diskon', $e->getMessage());
            $this->dispatch('toast', type: 'error', message: $e->getMessage());

            return null;
        }

        $penawaran = DB::transaction(function () use ($terbitkan, $usaha, $hasilHitung, $nomorPenawaran): Penawaran {
            if ($this->penawaranId) {
                $penawaran = Penawaran::lockForUpdate()->findOrFail($this->penawaranId);
                $this->authorize('update', $penawaran);
            } else {
                $penawaran = new Penawaran;
                $penawaran->usaha_id = $usaha->id;
                $penawaran->status = StatusPenawaran::Draf;
            }

            $klien = $this->klien_id ? Klien::where('usaha_id', $usaha->id)->find($this->klien_id) : null;
            $rekeningDipilih = $this->rekening_usaha_id
                ? $usaha->rekeningUsahas()->find($this->rekening_usaha_id)
                : ($usaha->rekeningUsahas()->where('is_utama', true)->first() ?? $usaha->rekeningUsahas()->first());

            $penawaran->klien_id = $klien?->id;
            $penawaran->rekening_usaha_id = $rekeningDipilih?->id;
            $penawaran->tanggal_penawaran = $this->tanggal_penawaran;
            $penawaran->berlaku_hingga = $this->berlaku_hingga;
            $penawaran->tipe_diskon = TipeDiskon::from($this->tipe_diskon);
            $penawaran->nilai_diskon = (float) $this->nilai_diskon;
            $penawaran->tarif_pajak = (float) $this->tarif_pajak;
            $penawaran->subtotal = $hasilHitung['subtotal'];
            $penawaran->jumlah_diskon = $hasilHitung['jumlah_diskon'];
            $penawaran->jumlah_pajak = $hasilHitung['jumlah_pajak'];
            $penawaran->total = $hasilHitung['total'];
            $penawaran->catatan = $this->catatan ?: null;
            $penawaran->template_invoice = $this->template_invoice;
            $penawaran->ttd_path = $usaha->ttd_path;
            $penawaran->stempel_path = $usaha->stempel_path;

            if ($terbitkan) {
                if ($penawaran->status === StatusPenawaran::Draf) {
                    $penawaran->status = StatusPenawaran::Terkirim;
                }

                if (! $penawaran->nomor_penawaran) {
                    $penawaran->nomor_penawaran = $nomorPenawaran->berikutnya(
                        $usaha,
                        Carbon::parse($this->tanggal_penawaran)
                    );
                }

                if (! $penawaran->token_publik) {
                    $penawaran->token_publik = Str::random(32);
                    $penawaran->publik_aktif = true;
                }

                $penawaran->snapshot_usaha = [
                    'nama_usaha' => $usaha->nama_usaha,
                    'nama_pemilik' => $usaha->user?->name,
                    'alamat' => $usaha->alamat,
                    'telepon' => $usaha->telepon,
                    'email' => $usaha->email,
                    'logo_path' => $usaha->logo_path,
                    'stempel_path' => $usaha->stempel_path,
                ];

                $penawaran->snapshot_klien = $klien ? [
                    'nama' => $klien->nama,
                    'perusahaan' => $klien->perusahaan,
                    'email' => $klien->email,
                    'telepon' => $klien->telepon,
                    'alamat' => $klien->alamat,
                    'logo_path' => $klien->logo_path,
                ] : null;

                $penawaran->snapshot_rekening = [
                    'nama_bank' => $rekeningDipilih?->nama_bank ?? $usaha->nama_bank,
                    'no_rekening' => $rekeningDipilih?->no_rekening ?? $usaha->no_rekening,
                    'atas_nama_rekening' => $rekeningDipilih?->atas_nama_rekening ?? $usaha->atas_nama_rekening,
                    'qris_path' => $usaha->qris_path,
                ];
            }

            $penawaran->save();
            $penawaran->items()->delete();

            foreach ($hasilHitung['items'] as $idx => $item) {
                ItemPenawaran::create([
                    'penawaran_id' => $penawaran->id,
                    'deskripsi' => $item['deskripsi'],
                    'jumlah' => $item['jumlah'],
                    'satuan' => $item['satuan'],
                    'harga_satuan' => $item['harga_satuan'],
                    'subtotal' => $item['subtotal'],
                    'urutan' => $idx,
                ]);
            }

            return $penawaran;
        });

        session()->flash('toast', [
            'type' => 'success',
            'message' => $terbitkan
                ? 'Penawaran '.$penawaran->nomor_penawaran.' berhasil diterbitkan.'
                : 'Draf penawaran berhasil disimpan.',
        ]);

        return $this->redirect(route('penawaran.daftar'), navigate: false);
    }

    public function render()
    {
        $usaha = Auth::user()?->usaha;

        return view('livewire.penawaran.form', [
            'usaha' => $usaha,
            'daftarKlien' => $usaha->kliens()->orderBy('nama')->get(),
            'daftarProduk' => $usaha->produks()->orderBy('nama')->get(),
            'daftarRekening' => $usaha->rekeningUsahas()->get(),
            'isEdit' => $this->penawaranId !== null,
        ]);
    }
}
