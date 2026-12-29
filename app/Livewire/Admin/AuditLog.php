<?php

namespace App\Livewire\Admin;

use App\Enums\Role;
use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Log Aktivitas & Daftar Admin')]
class AuditLog extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $cari = '';

    #[Url(as: 'aksi')]
    public string $filterAksi = '';

    public function updatedCari(): void
    {
        $this->resetPage();
    }

    public function updatedFilterAksi(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $query = AdminAuditLog::with(['admin', 'targetUser'])
            ->latest('id');

        if ($this->cari !== '') {
            $kata = '%'.trim($this->cari).'%';
            $query->where(function (Builder $q) use ($kata): void {
                $q->where('catatan', 'like', $kata)
                    ->orWhereHas('admin', fn (Builder $qa) => $qa->where('name', 'like', $kata)->orWhere('email', 'like', $kata))
                    ->orWhereHas('targetUser', fn (Builder $qt) => $qt->where('name', 'like', $kata)->orWhere('email', 'like', $kata));
            });
        }

        if ($this->filterAksi !== '') {
            $query->where('aksi', $this->filterAksi);
        }

        $superAdmins = User::where('role', Role::SuperAdmin)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'is_active', 'last_login_at', 'created_at']);

        return view('livewire.admin.audit-log', [
            'logs' => $query->paginate(15),
            'superAdmins' => $superAdmins,
        ]);
    }
}
