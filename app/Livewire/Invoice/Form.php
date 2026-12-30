<?php

namespace App\Livewire\Invoice;

use App\Enums\StatusInvoice;
use App\Enums\TemplateInvoice;
use App\Enums\TipeDiskon;
use App\Models\Invoice;
use App\Models\Klien;
use App\Models\Produk;
use App\Models\Usaha;
use App\Models\User;
use App\Services\HitungInvoice;
use App\Services\NomorInvoice;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Buat Invoice')]
class Form extends Component
{
    use WithFileUploads;

    public ?int $invoiceId = null;

    public ?int $klien_id = null;

    public ?int $rekening_usaha_id = null;

    public string $tanggal_terbit = '';

    public string $tanggal_jatuh_tempo = '';

    public string $tipe_diskon = 'nominal';

    public string|int|float $nilai_diskon = 0;

    public string|int|float $tarif_pajak = 0;

    public string $catatan = '';

    public string $template_invoice = 'klasik-navy';

    /** @var array<int, array{deskripsi: string, jumlah: string|int|float, satuan: string, harga_satuan: string|int}> */
    public array $items = [];

    public string $modeTtd = 'tanpa';

    /** @var TemporaryUploadedFile|null */
    public $ttdUpload = null;

    public ?string $ttdDataUrl = null;

    #[\Livewire\Attributes\Locked]
    public ?string $ttdExistingPath = null;

    // Quick-add klien
    public string $klienBaruNama = '';

    public string $klienBaruJenisKelamin = '';

    public string $klienBaruPerusahaan = '';

    public string $klienBaruEmail = '';

    public string $klienBaruTelepon = '';

    public string $klienBaruAlamat = '';

    /** @var TemporaryUploadedFile|null */
    public $klienBaruLogo = null;

    public function mount(?Invoice $invoice = null): void
    {
        /** @var User $user */
        $user = Auth::user();

        if ($invoice && $invoice->exists) {
            $this->authorize('update', $invoice);
            $invoice->load('items');

            $this->invoiceId = $invoice->id;
            $this->klien_id = $invoice->klien_id;
            $this->rekening_usaha_id = $invoice->rekening_usaha_id;
            $this->tanggal_terbit = $invoice->tanggal_terbit?->toDateString() ?? now()->toDateString();
            $this->tanggal_jatuh_tempo = $invoice->tanggal_jatuh_tempo?->toDateString() ?? now()->addDays(14)->toDateString();
            $this->tipe_diskon = $invoice->tipe_diskon->value;
            $this->nilai_diskon = (float) $invoice->nilai_diskon;
            $this->tarif_pajak = (float) $invoice->tarif_pajak;
            $this->catatan = (string) ($invoice->catatan ?? '');
            $this->template_invoice = $invoice->template_invoice ?: ($invoice->usaha?->template_invoice ?? TemplateInvoice::KlasikNavy->value);
            $this->ttdExistingPath = $invoice->ttd_path;
            $this->modeTtd = $invoice->ttd_path ? 'default' : 'tanpa';

            $this->items = $invoice->items->map(fn ($item) => [
                'deskripsi' => $item->deskripsi,
                'jumlah' => (float) $item->jumlah,
                'satuan' => (string) ($item->satuan ?? ''),
                'harga_satuan' => (int) $item->harga_satuan,
            ])->all();
        } else {
            $this->authorize('create', Invoice::class);
            $usaha = $user->usaha;

            $klienQuery = request()->integer('klien_id');
            if ($klienQuery && Klien::where('usaha_id', $usaha->id)->where('id', $klienQuery)->exists()) {
                $this->klien_id = $klienQuery;
            }

            $rekeningUtama = $usaha->rekeningUsahas()->where('is_utama', true)->first()
                ?? $usaha->rekeningUsahas()->first();
            $this->rekening_usaha_id = $rekeningUtama?->id;

            $this->tanggal_terbit = now()->toDateString();
            $this->tanggal_jatuh_tempo = now()->addDays(14)->toDateString();
            $this->tarif_pajak = (float) ($usaha->tarif_pajak_default ?? 0);
            $this->catatan = (string) ($usaha->catatan_default ?? '');
            $this->template_invoice = $usaha->template_invoice ?: TemplateInvoice::KlasikNavy->value;
            $this->ttdExistingPath = $usaha->ttd_path;
            $this->modeTtd = $usaha->ttd_path ? 'default' : 'tanpa';
            $this->items = [
                ['deskripsi' => '', 'jumlah' => 1, 'satuan' => 'paket', 'harga_satuan' => 0],
            ];
        }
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

        // Jika hanya ada 1 baris kosong, ganti baris kosong tersebut
        if (count($this->items) === 1 && trim((string) ($this->items[0]['deskripsi'] ?? '')) === '') {
            $this->items[0] = $itemBaru;
        } else {
            $this->items[] = $itemBaru;
        }
    }

    public function tambahItem(): void
    {
        $this->items[] = [
            'deskripsi' => '',
            'jumlah' => 1,
            'satuan' => 'paket',
            'harga_satuan' => 0,
        ];
    }

    public function hapusItem(int $index): void
    {
        if (count($this->items) <= 1) {
            $this->dispatch('toast', type: 'warning', message: 'Invoice harus memiliki minimal 1 item.');

            return;
        }

        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function simpanKlienBaru(): void
    {
        $usaha = Auth::user()?->usaha;

        $validated = $this->validate([
            'klienBaruNama' => ['required', 'string', 'max:255'],
            'klienBaruJenisKelamin' => ['nullable', 'in:L,P'],
            'klienBaruPerusahaan' => ['nullable', 'string', 'max:255'],
            'klienBaruEmail' => ['nullable', 'email', 'max:255'],
            'klienBaruTelepon' => ['nullable', 'string', 'max:50'],
            'klienBaruAlamat' => ['nullable', 'string', 'max:1000'],
            'klienBaruLogo' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
        ], [
            'klienBaruNama.required' => 'Nama klien wajib diisi.',
            'klienBaruEmail.email' => 'Format email klien tidak valid.',
            'klienBaruLogo.mimes' => 'Logo klien harus berformat PNG atau JPG.',
            'klienBaruLogo.max' => 'Ukuran logo klien maksimal 2 MB.',
        ]);

        $logoPath = $this->klienBaruLogo
            ? $this->klienBaruLogo->store('logo-klien', 'public')
            : null;

        $klien = Klien::create([
            'usaha_id' => $usaha->id,
            'nama' => $validated['klienBaruNama'],
            'jenis_kelamin' => ($validated['klienBaruJenisKelamin'] ?? '') !== '' ? $validated['klienBaruJenisKelamin'] : null,
            'perusahaan' => $validated['klienBaruPerusahaan'] ?: null,
            'email' => $validated['klienBaruEmail'] ?: null,
            'telepon' => $validated['klienBaruTelepon'] ?: null,
            'alamat' => $validated['klienBaruAlamat'] ?: null,
            'logo_path' => $logoPath,
        ]);

        $this->klien_id = $klien->id;
        $this->reset(['klienBaruNama', 'klienBaruJenisKelamin', 'klienBaruPerusahaan', 'klienBaruEmail', 'klienBaruTelepon', 'klienBaruAlamat', 'klienBaruLogo']);
        $this->dispatch('close-modal', 'modal-klien-baru');
        $this->dispatch('toast', type: 'success', message: "Klien \"{$klien->nama}\" berhasil ditambahkan.");
    }

    public function simpanDraf(HitungInvoice $hitungInvoice, NomorInvoice $nomorInvoice): void
    {
        $this->simpanInvoice(terbitkan: false, hitungInvoice: $hitungInvoice, nomorInvoice: $nomorInvoice);
    }

    public function terbitkan(HitungInvoice $hitungInvoice, NomorInvoice $nomorInvoice): void
    {
        $this->simpanInvoice(terbitkan: true, hitungInvoice: $hitungInvoice, nomorInvoice: $nomorInvoice);
    }

    private function simpanInvoice(bool $terbitkan, HitungInvoice $hitungInvoice, NomorInvoice $nomorInvoice): void
    {
        /** @var User $user */
        $user = Auth::user();
        $usaha = $user->usaha;

        if (! $this->invoiceId) {
            $throttleKey = 'buat-invoice:'.$user->id;
            if (RateLimiter::tooManyAttempts($throttleKey, 20)) {
                $detik = RateLimiter::availableIn($throttleKey);
                $this->dispatch('toast', type: 'error', message: "Terlalu banyak pembuatan invoice. Coba lagi dalam {$detik} detik.");

                return;
            }
            RateLimiter::hit($throttleKey, 60);
        }

        $rules = [
            'klien_id' => [
                $terbitkan ? 'required' : 'nullable',
                Rule::exists('kliens', 'id')->where('usaha_id', $usaha->id),
            ],
            'tanggal_terbit' => [$terbitkan ? 'required' : 'nullable', 'date'],
            'tanggal_jatuh_tempo' => [
                $terbitkan ? 'required' : 'nullable',
                'date',
                ...($this->tanggal_terbit ? ['after_or_equal:tanggal_terbit'] : []),
            ],
            'tipe_diskon' => ['required', Rule::in([TipeDiskon::Nominal->value, TipeDiskon::Persen->value])],
            'nilai_diskon' => ['required', 'numeric', 'min:0'],
            'tarif_pajak' => ['required', 'numeric', 'min:0', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'template_invoice' => ['required', Rule::in(array_column(TemplateInvoice::cases(), 'value'))],
            'items' => ['required', 'array', 'min:1'],
            'items.*.deskripsi' => ['required', 'string', 'max:255'],
            'items.*.jumlah' => ['required', 'numeric', 'gt:0'],
            'items.*.satuan' => ['nullable', 'string', 'max:50'],
            'items.*.harga_satuan' => ['required', 'integer', 'min:0'],
            'ttdUpload' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
        ];

        $messages = [
            'klien_id.required' => 'Pilih klien terlebih dahulu sebelum menerbitkan invoice.',
            'tanggal_terbit.required' => 'Tanggal terbit wajib diisi.',
            'tanggal_jatuh_tempo.required' => 'Tanggal jatuh tempo wajib diisi.',
            'tanggal_jatuh_tempo.after_or_equal' => 'Tanggal jatuh tempo tidak boleh sebelum tanggal terbit.',
            'items.*.deskripsi.required' => 'Deskripsi item wajib diisi.',
            'items.*.jumlah.gt' => 'Jumlah item harus lebih dari 0.',
            'items.*.harga_satuan.min' => 'Harga satuan tidak boleh negatif.',
            'ttdUpload.mimes' => 'Tanda tangan harus berformat PNG atau JPG.',
            'ttdUpload.max' => 'Ukuran file tanda tangan maksimal 2 MB.',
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

            return;
        }

        $ttdPath = $this->prosesTandaTangan($usaha, $invoiceExist ?? null);

        $invoice = DB::transaction(function () use ($terbitkan, $usaha, $hasilHitung, $nomorInvoice, $ttdPath): Invoice {
            if ($this->invoiceId) {
                $invoice = Invoice::lockForUpdate()->findOrFail($this->invoiceId);
                $this->authorize('update', $invoice);
            } else {
                $invoice = new Invoice;
                $invoice->usaha_id = $usaha->id;
                $invoice->status = StatusInvoice::Draf;
            }

            $klien = $this->klien_id ? Klien::where('usaha_id', $usaha->id)->find($this->klien_id) : null;
            $rekeningDipilih = $this->rekening_usaha_id
                ? $usaha->rekeningUsahas()->find($this->rekening_usaha_id)
                : ($usaha->rekeningUsahas()->where('is_utama', true)->first() ?? $usaha->rekeningUsahas()->first());

            $invoice->klien_id = $klien?->id;
            $invoice->rekening_usaha_id = $rekeningDipilih?->id;
            $invoice->tanggal_terbit = $this->tanggal_terbit ?: null;
            $invoice->tanggal_jatuh_tempo = $this->tanggal_jatuh_tempo ?: null;
            $invoice->tipe_diskon = TipeDiskon::from($this->tipe_diskon);
            $invoice->nilai_diskon = (float) $this->nilai_diskon;
            $invoice->tarif_pajak = (float) $this->tarif_pajak;
            $invoice->subtotal = $hasilHitung['subtotal'];
            $invoice->jumlah_diskon = $hasilHitung['jumlah_diskon'];
            $invoice->jumlah_pajak = $hasilHitung['jumlah_pajak'];
            $invoice->total = $hasilHitung['total'];
            $invoice->catatan = $this->catatan ?: null;
            $invoice->ttd_path = $ttdPath;
            $invoice->stempel_path = $usaha->stempel_path;
            $invoice->template_invoice = $this->template_invoice;

            if ($terbitkan) {
                if ($invoice->status === StatusInvoice::Draf) {
                    $invoice->status = StatusInvoice::BelumDibayar;
                }

                if (! $invoice->nomor_invoice) {
                    $invoice->nomor_invoice = $nomorInvoice->berikutnya(
                        $usaha,
                        Carbon::parse($this->tanggal_terbit)
                    );
                }

                if (! $invoice->token_publik) {
                    $invoice->token_publik = Str::random(32);
                    $invoice->publik_aktif = true;
                }

                $invoice->snapshot_usaha = [
                    'nama_usaha' => $usaha->nama_usaha,
                    'nama_pemilik' => $usaha->user?->name,
                    'alamat' => $usaha->alamat,
                    'telepon' => $usaha->telepon,
                    'email' => $usaha->email,
                    'logo_path' => $usaha->logo_path,
                    'stempel_path' => $usaha->stempel_path,
                ];

                $invoice->snapshot_klien = $klien ? [
                    'nama' => $klien->nama,
                    'jenis_kelamin' => $klien->jenis_kelamin,
                    'perusahaan' => $klien->perusahaan,
                    'email' => $klien->email,
                    'telepon' => $klien->telepon,
                    'alamat' => $klien->alamat,
                    'logo_path' => $klien->logo_path,
                ] : null;

                $invoice->snapshot_rekening = [
                    'nama_bank' => $rekeningDipilih?->nama_bank ?? $usaha->nama_bank,
                    'no_rekening' => $rekeningDipilih?->no_rekening ?? $usaha->no_rekening,
                    'atas_nama_rekening' => $rekeningDipilih?->atas_nama_rekening ?? $usaha->atas_nama_rekening,
                    'qris_path' => $usaha->qris_path,
                ];
            }

            $invoice->save();

            $invoice->items()->delete();
            foreach ($hasilHitung['items'] as $itemData) {
                $invoice->items()->create($itemData);
            }

            return $invoice;
        });

        $pesan = $terbitkan
            ? "Invoice {$invoice->nomor_invoice} berhasil diterbitkan."
            : 'Draf invoice berhasil disimpan.';

        session()->flash('toast', ['type' => 'success', 'message' => $pesan]);

        $this->redirectRoute('invoice.daftar', navigate: false);
    }

    private function prosesTandaTangan(Usaha $usaha, ?Invoice $invoice = null): ?string
    {
        if ($this->modeTtd === 'tanpa') {
            return null;
        }

        if ($this->modeTtd === 'upload' && $this->ttdUpload) {
            return $this->ttdUpload->store('ttd-invoice', 'public');
        }

        if ($this->modeTtd === 'gambar' && $this->ttdDataUrl) {
            $path = \App\Services\KeamananHelper::simpanTtdBase64($this->ttdDataUrl, 'ttd-invoice');
            if ($path !== null) {
                return $path;
            }
        }

        if ($this->modeTtd === 'default') {
            return $invoice?->ttd_path ?? $usaha->ttd_path;
        }

        return $invoice?->ttd_path;
    }

    public function render()
    {
        $usaha = Auth::user()?->usaha;
        $daftarKlien = $usaha->kliens()->orderBy('nama')->get();
        $daftarProduk = $usaha->produks()->orderBy('nama')->get();
        $daftarRekening = $usaha->rekeningUsahas()->get();

        return view('livewire.invoice.form', [
            'usaha' => $usaha,
            'daftarKlien' => $daftarKlien,
            'daftarProduk' => $daftarProduk,
            'daftarRekening' => $daftarRekening,
            'isEdit' => $this->invoiceId !== null,
        ]);
    }
}
