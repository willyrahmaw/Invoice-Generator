<?php

namespace App\Livewire\Admin;

use App\Models\AdminAuditLog;
use App\Models\BannedIp;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Manajemen IP Terblokir')]
class BanIp extends Component
{
    use WithPagination;

    public string $cari = '';

    public string $filterSumber = '';

    public string $ipBaru = '';

    public string $alasanBaru = '';

    public function updatedCari(): void
    {
        $this->resetPage();
    }

    public function updatedFilterSumber(): void
    {
        $this->resetPage();
    }

    public function banManual(): void
    {
        $validated = $this->validate([
            'ipBaru' => ['required', 'ip'],
            'alasanBaru' => ['required', 'string', 'max:255'],
        ], [
            'ipBaru.required' => 'Alamat IP wajib diisi.',
            'ipBaru.ip' => 'Format alamat IP tidak valid (contoh: 103.21.45.67).',
            'alasanBaru.required' => 'Alasan pemblokiran wajib diisi.',
        ]);

        BannedIp::ban($validated['ipBaru'], $validated['alasanBaru'], 'manual');

        AdminAuditLog::create([
            'admin_id' => Auth::id(),
            'aksi' => 'ban_ip',
            'catatan' => 'Memblokir IP '.$validated['ipBaru'].': '.$validated['alasanBaru'],
        ]);

        $this->reset(['ipBaru', 'alasanBaru']);
        $this->dispatch('toast', type: 'success', message: "IP {$validated['ipBaru']} berhasil diblokir.");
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

    public function render()
    {
        $bannedIps = BannedIp::query()
            ->when($this->cari !== '', function (Builder $q): void {
                $term = '%'.trim($this->cari).'%';
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('ip_address', 'like', $term)
                        ->orWhere('alasan', 'like', $term)
                        ->orWhere('user_agent', 'like', $term);
                });
            })
            ->when($this->filterSumber !== '', fn (Builder $q) => $q->where('sumber', $this->filterSumber))
            ->latest('banned_at')
            ->paginate(15);

        return view('livewire.admin.ban-ip', [
            'bannedIps' => $bannedIps,
            'ringkasan' => [
                'total' => BannedIp::count(),
                'scripting' => BannedIp::where('sumber', 'scripting_attack')->count(),
                'register' => BannedIp::where('sumber', 'register_abuse')->count(),
                'manual' => BannedIp::where('sumber', 'manual')->count(),
            ],
        ]);
    }
}
