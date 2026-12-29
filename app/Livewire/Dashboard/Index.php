<?php

namespace App\Livewire\Dashboard;

use App\Enums\Role;
use App\Enums\StatusInvoice;
use App\Models\Invoice;
use App\Models\Usaha;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dashboard')]
class Index extends Component
{
    public string $rentangGrafik = '12_bulan';

    public string $tipeGrafik = 'bar';

    public string $tabInvoice = 'terbaru';

    public function mount(): void
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->isPemilikUsaha() && ! $user->usaha) {
            $this->redirectRoute('onboarding', navigate: false);
        }
    }

    public function setRentangGrafik(string $rentang): void
    {
        $this->rentangGrafik = in_array($rentang, ['6_bulan', '12_bulan', 'tahun_ini'], true)
            ? $rentang
            : '12_bulan';

        $this->kirimUpdateGrafik();
    }

    public function setTipeGrafik(string $tipe): void
    {
        $this->tipeGrafik = in_array($tipe, ['bar', 'line'], true) ? $tipe : 'bar';

        $this->kirimUpdateGrafik();
    }

    public function tandaiLunasCepat(int $invoiceId): void
    {
        $usaha = Auth::user()?->usaha;
        if (! $usaha) {
            return;
        }

        $invoice = Invoice::where('usaha_id', $usaha->id)->findOrFail($invoiceId);

        if ($invoice->status !== StatusInvoice::BelumDibayar) {
            return;
        }

        $invoice->update([
            'status' => StatusInvoice::Lunas,
            'tanggal_bayar' => today()->toDateString(),
            'total_dibayar' => $invoice->total,
        ]);

        $this->dispatch('toast', type: 'success', message: "Invoice {$invoice->nomor_invoice} ditandai lunas.");
        $this->kirimUpdateGrafik();
    }

    private function kirimUpdateGrafik(): void
    {
        $usaha = Auth::user()?->usaha;
        if (! $usaha) {
            return;
        }

        [$labels, $data, $dataPengeluaran] = $this->hitungDataGrafik($usaha);
        $this->dispatch('update-grafik-pemasukan', labels: $labels, data: $data, dataPengeluaran: $dataPengeluaran, tipe: $this->tipeGrafik);
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, int>, 2: array<int, int>}
     */
    private function hitungDataGrafik(Usaha $usaha): array
    {
        $jumlahBulan = match ($this->rentangGrafik) {
            '6_bulan' => 6,
            'tahun_ini' => (int) now()->month,
            default => 12,
        };

        $mulaiBulan = now()->subMonths($jumlahBulan - 1)->startOfMonth();

        $invoiceLunas = $usaha->invoices()
            ->where('status', StatusInvoice::Lunas)
            ->whereNotNull('tanggal_bayar')
            ->whereDate('tanggal_bayar', '>=', $mulaiBulan->toDateString())
            ->get(['tanggal_bayar', 'total']);

        $perBulan = $invoiceLunas->groupBy(
            fn (Invoice $inv) => Carbon::parse($inv->tanggal_bayar)->format('Y-m')
        );

        $pengeluarans = $usaha->pengeluarans()
            ->whereDate('tanggal', '>=', $mulaiBulan->toDateString())
            ->get(['tanggal', 'nominal'])
            ->groupBy(fn ($p) => Carbon::parse($p->tanggal)->format('Y-m'));

        $labelBulan = [];
        $dataPemasukan = [];
        $dataPengeluaran = [];

        for ($i = $jumlahBulan - 1; $i >= 0; $i--) {
            $bulan = now()->subMonths($i);
            $kunci = $bulan->format('Y-m');
            $labelBulan[] = $bulan->translatedFormat('M Y');
            $dataPemasukan[] = (int) ($perBulan->get($kunci)?->sum('total') ?? 0);
            $dataPengeluaran[] = (int) ($pengeluarans->get($kunci)?->sum('nominal') ?? 0);
        }

        return [$labelBulan, $dataPemasukan, $dataPengeluaran];
    }

    public function render()
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->isSuperAdmin()) {
            $pemilikQuery = User::where('role', Role::PemilikUsaha);
            $totalPengguna = (clone $pemilikQuery)->count();
            $akunAktif = (clone $pemilikQuery)->where('is_active', true)->count();
            $akunNonaktif = (clone $pemilikQuery)->where('is_active', false)->count();
            $belumVerifikasi = (clone $pemilikQuery)->whereNull('email_verified_at')->count();
            $terverifikasi = (clone $pemilikQuery)->whereNotNull('email_verified_at')->count();
            $totalUsaha = Usaha::count();
            $usahaDenganInvoiceTerbit = Usaha::whereHas('invoices', function ($q): void {
                $q->whereNotIn('status', [StatusInvoice::Draf, StatusInvoice::Batal]);
            })->count();
            $totalInvoicePlatform = Invoice::whereNotIn('status', [StatusInvoice::Draf, StatusInvoice::Batal])->count();

            $mulaiBulan = now()->subMonths(11)->startOfMonth();
            $pengguna12Bulan = (clone $pemilikQuery)
                ->whereDate('created_at', '>=', $mulaiBulan->toDateString())
                ->get(['created_at'])
                ->groupBy(fn (User $u) => $u->created_at->format('Y-m'));

            $invoice12Bulan = Invoice::whereNotIn('status', [StatusInvoice::Draf, StatusInvoice::Batal])
                ->whereNotNull('tanggal_terbit')
                ->whereDate('tanggal_terbit', '>=', $mulaiBulan->toDateString())
                ->get(['tanggal_terbit'])
                ->groupBy(fn (Invoice $inv) => Carbon::parse($inv->tanggal_terbit)->format('Y-m'));

            $labelBulanAdmin = [];
            $dataPenggunaBaru = [];
            $dataInvoiceTerbit = [];

            for ($i = 11; $i >= 0; $i--) {
                $bulan = now()->subMonths($i);
                $kunci = $bulan->format('Y-m');
                $labelBulanAdmin[] = $bulan->translatedFormat('M Y');
                $dataPenggunaBaru[] = (int) ($pengguna12Bulan->get($kunci)?->count() ?? 0);
                $dataInvoiceTerbit[] = (int) ($invoice12Bulan->get($kunci)?->count() ?? 0);
            }

            $topUsaha = Usaha::withCount([
                'invoices as invoice_terbit_count' => fn ($q) => $q->whereNotIn('status', [StatusInvoice::Draf, StatusInvoice::Batal]),
            ])
                ->orderByDesc('invoice_terbit_count')
                ->take(5)
                ->get(['id', 'nama_usaha']);

            return view('livewire.dashboard.index', [
                'isSuperAdmin' => true,
                'totalPengguna' => $totalPengguna,
                'akunAktif' => $akunAktif,
                'akunNonaktif' => $akunNonaktif,
                'belumVerifikasi' => $belumVerifikasi,
                'totalUsaha' => $totalUsaha,
                'totalInvoicePlatform' => $totalInvoicePlatform,
                'funnel' => [
                    'daftar' => $totalPengguna,
                    'verifikasi' => $terverifikasi,
                    'onboarding' => $totalUsaha,
                    'invoice_pertama' => $usahaDenganInvoiceTerbit,
                ],
                'labelBulanAdmin' => $labelBulanAdmin,
                'dataPenggunaBaru' => $dataPenggunaBaru,
                'dataInvoiceTerbit' => $dataInvoiceTerbit,
                'topUsaha' => $topUsaha,
            ]);
        }

        $usaha = $user->usaha;

        if (! $usaha) {
            return view('livewire.dashboard.index', [
                'isSuperAdmin' => false,
                'usaha' => null,
                'ringkasan' => [
                    'lunas_nominal' => 0,
                    'lunas_jumlah' => 0,
                    'belum_dibayar_nominal' => 0,
                    'belum_dibayar_jumlah' => 0,
                    'terlambat_nominal' => 0,
                    'terlambat_jumlah' => 0,
                    'total_terbit_jumlah' => 0,
                    'total_terbit_nominal' => 0,
                ],
                'labelBulan' => [],
                'dataPemasukan' => [],
                'dataPengeluaran' => [],
                'invoiceTerbaru' => collect(),
                'rasioLunas' => 0,
            ]);
        }

        $lunasQuery = $usaha->invoices()->where('status', StatusInvoice::Lunas);
        $belumJatuhTempoQuery = $usaha->invoices()->belumJatuhTempo();
        $terlambatQuery = $usaha->invoices()->terlambat();
        $terbitQuery = $usaha->invoices()->whereNotIn('status', [StatusInvoice::Draf, StatusInvoice::Batal]);

        $lunasJumlah = (int) $lunasQuery->count();
        $totalTerbitJumlah = (int) $terbitQuery->count();
        $rasioLunas = $totalTerbitJumlah > 0 ? (int) round(($lunasJumlah / $totalTerbitJumlah) * 100) : 0;

        $pemasukanBulanIni = (int) $usaha->invoices()
            ->where('status', StatusInvoice::Lunas)
            ->whereNotNull('tanggal_bayar')
            ->whereYear('tanggal_bayar', now()->year)
            ->whereMonth('tanggal_bayar', now()->month)
            ->sum('total');

        $pengeluaranBulanIni = (int) $usaha->pengeluarans()
            ->whereYear('tanggal', now()->year)
            ->whereMonth('tanggal', now()->month)
            ->sum('nominal');

        $ringkasan = [
            'lunas_nominal' => (int) $lunasQuery->sum('total'),
            'lunas_jumlah' => $lunasJumlah,
            'belum_dibayar_nominal' => (int) $belumJatuhTempoQuery->sum('total'),
            'belum_dibayar_jumlah' => (int) $belumJatuhTempoQuery->count(),
            'terlambat_nominal' => (int) $terlambatQuery->sum('total'),
            'terlambat_jumlah' => (int) $terlambatQuery->count(),
            'total_terbit_jumlah' => $totalTerbitJumlah,
            'total_terbit_nominal' => (int) $terbitQuery->sum('total'),
            'pemasukan_bulan_ini' => $pemasukanBulanIni,
            'pengeluaran_bulan_ini' => $pengeluaranBulanIni,
            'laba_bersih_bulan_ini' => $pemasukanBulanIni - $pengeluaranBulanIni,
        ];

        [$labelBulan, $dataPemasukan, $dataPengeluaran] = $this->hitungDataGrafik($usaha);

        $invoiceQuery = $usaha->invoices()->with('klien');
        if ($this->tabInvoice === 'perlu_tindakan') {
            $invoiceQuery->where('status', StatusInvoice::BelumDibayar)->orderBy('tanggal_jatuh_tempo');
        } else {
            $invoiceQuery->latest('id');
        }

        $invoiceTerbaru = $invoiceQuery->take(5)->get();

        return view('livewire.dashboard.index', [
            'isSuperAdmin' => false,
            'usaha' => $usaha,
            'ringkasan' => $ringkasan,
            'labelBulan' => $labelBulan,
            'dataPemasukan' => $dataPemasukan,
            'dataPengeluaran' => $dataPengeluaran,
            'invoiceTerbaru' => $invoiceTerbaru,
            'rasioLunas' => $rasioLunas,
        ]);
    }
}
