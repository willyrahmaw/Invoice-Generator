<?php

namespace App\Livewire\Admin;

use App\Models\AdminAuditLog;
use App\Models\BannedIp;
use App\Models\VisitorLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Log Pengunjung & IP')]
class Visitor extends Component
{
    use WithPagination;

    public string $cari = '';

    public string $filterPerangkat = '';

    public string $tab = 'visitor';

    public function updatedCari(): void
    {
        $this->resetPage();
    }

    public function updatedFilterPerangkat(): void
    {
        $this->resetPage();
    }

    public function banIp(string $ip, string $alasan = 'Diblokir manual oleh administrator.'): void
    {
        BannedIp::ban($ip, $alasan, 'manual');

        AdminAuditLog::create([
            'admin_id' => Auth::id(),
            'aksi' => 'ban_ip',
            'catatan' => 'Memblokir IP '.$ip.': '.$alasan,
        ]);

        $this->dispatch('toast', type: 'success', message: "IP {$ip} berhasil diblokir.");
    }

    public function unbanIp(int $bannedId): void
    {
        $record = BannedIp::findOrFail($bannedId);
        $ip = $record->ip_address;
        $record->delete();

        RateLimiter::clear('daftar:'.$ip);

        AdminAuditLog::create([
            'admin_id' => Auth::id(),
            'aksi' => 'unban_ip',
            'catatan' => 'Membuka blokir (Unban) IP '.$ip,
        ]);

        $this->dispatch('toast', type: 'success', message: "Blokir IP {$ip} telah dibuka (Unban).");
    }

    public function bersihkanLogLama(): void
    {
        $jumlah = VisitorLog::where('created_at', '<', now()->subDays(30))->delete();
        $this->dispatch('toast', type: 'success', message: "{$jumlah} log pengunjung (> 30 hari) telah dibersihkan.");
    }

    public function eksporCsv()
    {
        $logs = $this->buatQuery()->limit(2000)->get();
        $namaFile = 'log-pengunjung-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($logs): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Waktu',
                'IP Address',
                'Perangkat',
                'OS / Platform',
                'Browser',
                'Path',
                'Pengguna',
                'User-Agent',
            ], ';');

            foreach ($logs as $log) {
                /** @var VisitorLog $log */
                fputcsv($handle, array_map([\App\Services\KeamananHelper::class, 'bersihkanSelCsv'], [
                    $log->created_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') ?? '-',
                    $log->ip_address,
                    $log->perangkat ?? '-',
                    $log->platform ?? '-',
                    $log->browser ?? '-',
                    $log->path,
                    $log->user?->name ?? 'Tamu',
                    $log->user_agent ?? '-',
                ]), ';');
            }

            fclose($handle);
        }, $namaFile, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function buatQuery(): Builder
    {
        return VisitorLog::query()
            ->with('user')
            ->when($this->cari !== '', function (Builder $q): void {
                $term = '%'.trim($this->cari).'%';
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('ip_address', 'like', $term)
                        ->orWhere('path', 'like', $term)
                        ->orWhere('user_agent', 'like', $term)
                        ->orWhere('browser', 'like', $term)
                        ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', $term));
                });
            })
            ->when($this->filterPerangkat !== '', fn (Builder $q) => $q->where('perangkat', $this->filterPerangkat))
            ->latest('id');
    }

    public function render()
    {
        $hariIni = now()->startOfDay();

        $bannedIps = BannedIp::query()
            ->when($this->cari !== '', function (Builder $q): void {
                $term = '%'.trim($this->cari).'%';
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('ip_address', 'like', $term)
                        ->orWhere('alasan', 'like', $term);
                });
            })
            ->latest('banned_at')
            ->get();

        return view('livewire.admin.visitor', [
            'logs' => $this->buatQuery()->paginate(15),
            'bannedIps' => $bannedIps,
            'daftarIpTerblokir' => BannedIp::pluck('ip_address')->all(),
            'ringkasan' => [
                'kunjungan_hari_ini' => VisitorLog::where('created_at', '>=', $hariIni)->count(),
                'ip_unik_hari_ini' => VisitorLog::where('created_at', '>=', $hariIni)->distinct('ip_address')->count('ip_address'),
                'total_kunjungan' => VisitorLog::count(),
                'total_ip_diblokir' => BannedIp::count(),
            ],
        ]);
    }
}
