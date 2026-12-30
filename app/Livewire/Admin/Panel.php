<?php

namespace App\Livewire\Admin;

use App\Enums\Role;
use App\Enums\StatusInvoice;
use App\Models\AdminAuditLog;
use App\Models\Invoice;
use App\Models\Usaha;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.app')]
#[Title('Kelola Pengguna')]
class Panel extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $cari = '';

    #[Url(as: 'status')]
    public string $filterAktif = '';

    #[Url(as: 'verifikasi')]
    public string $filterVerifikasi = '';

    #[Url(as: 'onboarding')]
    public string $filterOnboarding = '';

    public ?int $selectedUserId = null;

    public string $alasanNonaktif = '';

    /** @var array<int, int|string> */
    public array $selectedIds = [];

    public bool $selectAll = false;

    public string $bulkAlasan = '';

    /** @var array<string, mixed>|null */
    public ?array $detailPengguna = null;

    public function updatedCari(): void
    {
        $this->reset(['selectedIds', 'selectAll']);
        $this->resetPage();
    }

    public function updatedFilterAktif(): void
    {
        $this->reset(['selectedIds', 'selectAll']);
        $this->resetPage();
    }

    public function updatedFilterVerifikasi(): void
    {
        $this->reset(['selectedIds', 'selectAll']);
        $this->resetPage();
    }

    public function updatedFilterOnboarding(): void
    {
        $this->reset(['selectedIds', 'selectAll']);
        $this->resetPage();
    }

    public function updatedSelectAll(bool $value): void
    {
        if ($value) {
            $this->selectedIds = $this->bangunQuery()
                ->paginate(10)
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->all();
        } else {
            $this->selectedIds = [];
        }
    }

    public function bukaBulkNonaktif(): void
    {
        if (count($this->selectedIds) === 0) {
            $this->dispatch('toast', type: 'warning', message: 'Pilih minimal satu pengguna terlebih dahulu.');

            return;
        }

        $this->bulkAlasan = '';
        $this->dispatch('open-modal', 'modal-bulk-nonaktif');
    }

    public function konfirmasiBulkNonaktif(): void
    {
        $ids = array_map('intval', $this->selectedIds);
        $targets = User::where('role', Role::PemilikUsaha)->whereIn('id', $ids)->get();

        if ($targets->isEmpty()) {
            $this->dispatch('close-modal', 'modal-bulk-nonaktif');

            return;
        }

        $alasan = trim($this->bulkAlasan) ?: null;

        $targetIds = $targets->pluck('id');

        User::where('role', Role::PemilikUsaha)
            ->whereIn('id', $targetIds)
            ->update([
                'is_active' => false,
                'alasan_nonaktif' => $alasan,
            ]);

        \Illuminate\Support\Facades\DB::table(config('session.table', 'sessions'))
            ->whereIn('user_id', $targetIds)
            ->delete();

        $daftarEmail = $targets->pluck('email')->implode(', ');
        AdminAuditLog::create([
            'admin_id' => Auth::id(),
            'aksi' => 'bulk_nonaktifkan_akun',
            'catatan' => "Menonaktifkan {$targets->count()} akun ({$daftarEmail})".($alasan ? " | Alasan: {$alasan}" : ''),
            'ip_address' => request()->ip(),
        ]);

        $this->reset(['selectedIds', 'selectAll', 'bulkAlasan']);
        $this->dispatch('close-modal', 'modal-bulk-nonaktif');
        $this->dispatch('toast', type: 'success', message: "{$targets->count()} akun berhasil dinonaktifkan.");
    }

    public function bulkAktifkan(): void
    {
        $ids = array_map('intval', $this->selectedIds);
        $targets = User::where('role', Role::PemilikUsaha)->whereIn('id', $ids)->get();

        if ($targets->isEmpty()) {
            $this->dispatch('toast', type: 'warning', message: 'Pilih minimal satu pengguna terlebih dahulu.');

            return;
        }

        User::where('role', Role::PemilikUsaha)
            ->whereIn('id', $targets->pluck('id'))
            ->update([
                'is_active' => true,
                'alasan_nonaktif' => null,
            ]);

        $daftarEmail = $targets->pluck('email')->implode(', ');
        AdminAuditLog::create([
            'admin_id' => Auth::id(),
            'aksi' => 'bulk_aktifkan_akun',
            'catatan' => "Mengaktifkan {$targets->count()} akun ({$daftarEmail})",
            'ip_address' => request()->ip(),
        ]);

        $this->reset(['selectedIds', 'selectAll']);
        $this->dispatch('toast', type: 'success', message: "{$targets->count()} akun berhasil diaktifkan.");
    }

    public function bulkKirimVerifikasi(): void
    {
        $ids = array_map('intval', $this->selectedIds);
        $targets = User::where('role', Role::PemilikUsaha)
            ->whereIn('id', $ids)
            ->whereNull('email_verified_at')
            ->get();

        if ($targets->isEmpty()) {
            $this->dispatch('toast', type: 'warning', message: 'Tidak ada akun terpilih yang belum terverifikasi.');

            return;
        }

        foreach ($targets as $target) {
            $target->sendEmailVerificationNotification();
        }

        $daftarEmail = $targets->pluck('email')->implode(', ');
        AdminAuditLog::create([
            'admin_id' => Auth::id(),
            'aksi' => 'bulk_kirim_verifikasi',
            'catatan' => "Kirim ulang verifikasi ke {$targets->count()} akun ({$daftarEmail})",
            'ip_address' => request()->ip(),
        ]);

        $this->reset(['selectedIds', 'selectAll']);
        $this->dispatch('toast', type: 'success', message: "Email verifikasi dikirim ke {$targets->count()} akun.");
    }

    public function bukaDetail(int $userId): void
    {
        $target = User::with(['usaha.kliens', 'usaha.invoices'])
            ->where('role', Role::PemilikUsaha)
            ->findOrFail($userId);

        $usaha = $target->usaha;
        $invoices = $usaha?->invoices ?? collect();

        $this->detailPengguna = [
            'id' => $target->id,
            'name' => $target->name,
            'email' => $target->email,
            'is_active' => $target->is_active,
            'alasan_nonaktif' => $target->alasan_nonaktif,
            'email_verified_at' => $target->email_verified_at?->translatedFormat('d F Y H:i'),
            'created_at' => $target->created_at?->translatedFormat('d F Y H:i'),
            'last_login_at' => $target->last_login_at?->translatedFormat('d F Y H:i') ?? 'Belum pernah',
            'nama_usaha' => $usaha?->nama_usaha ?? 'Belum onboarding',
            'jumlah_klien' => $usaha?->kliens->count() ?? 0,
            'inv_draf' => $invoices->where('status', StatusInvoice::Draf)->count(),
            'inv_belum' => $invoices->where('status', StatusInvoice::BelumDibayar)->count(),
            'inv_lunas' => $invoices->where('status', StatusInvoice::Lunas)->count(),
            'inv_batal' => $invoices->where('status', StatusInvoice::Batal)->count(),
        ];

        $this->dispatch('open-modal', 'modal-detail-pengguna');
    }

    public function bukaKonfirmasiStatus(int $userId): void
    {
        $target = User::findOrFail($userId);

        if ($target->isSuperAdmin()) {
            $this->dispatch('toast', type: 'error', message: 'Akun Super Admin tidak dapat diubah dari panel ini.');

            return;
        }

        $this->selectedUserId = $target->id;
        $this->alasanNonaktif = '';
        $this->dispatch('open-modal', 'modal-konfirmasi-status');
    }

    public function konfirmasiToggleStatus(): void
    {
        if (! $this->selectedUserId) {
            return;
        }

        $this->toggleStatus($this->selectedUserId, $this->alasanNonaktif ?: null);
        $this->dispatch('close-modal', 'modal-konfirmasi-status');
    }

    public function toggleStatus(int $userId, ?string $alasan = null): void
    {
        $target = User::findOrFail($userId);

        if ($target->isSuperAdmin()) {
            $this->dispatch('toast', type: 'error', message: 'Akun Super Admin tidak dapat diubah dari panel ini.');

            return;
        }

        $statusBaru = ! $target->is_active;

        $target->update([
            'is_active' => $statusBaru,
            'alasan_nonaktif' => $statusBaru ? null : $alasan,
        ]);

        if (! $statusBaru) {
            \Illuminate\Support\Facades\DB::table(config('session.table', 'sessions'))
                ->where('user_id', $target->id)
                ->delete();
        }

        AdminAuditLog::create([
            'admin_id' => Auth::id(),
            'target_user_id' => $target->id,
            'aksi' => $statusBaru ? 'aktifkan_akun' : 'nonaktifkan_akun',
            'catatan' => $statusBaru ? 'Akun diaktifkan kembali' : ($alasan ?: 'Dinonaktifkan oleh Super Admin'),
            'ip_address' => request()->ip(),
        ]);

        $statusText = $statusBaru ? 'diaktifkan' : 'dinonaktifkan';
        $this->dispatch('toast', type: 'success', message: "Akun {$target->name} berhasil {$statusText}.");
    }

    public function kirimUlangVerifikasi(int $userId): void
    {
        $target = User::where('role', Role::PemilikUsaha)->findOrFail($userId);

        if ($target->hasVerifiedEmail()) {
            $this->dispatch('toast', type: 'warning', message: 'Email pengguna ini sudah terverifikasi.');

            return;
        }

        $target->sendEmailVerificationNotification();

        AdminAuditLog::create([
            'admin_id' => Auth::id(),
            'target_user_id' => $target->id,
            'aksi' => 'kirim_ulang_verifikasi',
            'catatan' => "Kirim ulang email verifikasi ke {$target->email}",
            'ip_address' => request()->ip(),
        ]);

        $this->dispatch('toast', type: 'success', message: "Email verifikasi dikirim ulang ke {$target->email}.");
    }

    public function kirimResetPassword(int $userId): void
    {
        $target = User::where('role', Role::PemilikUsaha)->findOrFail($userId);

        Password::sendResetLink(['email' => $target->email]);

        AdminAuditLog::create([
            'admin_id' => Auth::id(),
            'target_user_id' => $target->id,
            'aksi' => 'kirim_reset_password',
            'catatan' => "Kirim tautan reset password ke {$target->email}",
            'ip_address' => request()->ip(),
        ]);

        $this->dispatch('toast', type: 'success', message: "Tautan reset kata sandi dikirim ke {$target->email}.");
    }

    public function eksporCsv(): StreamedResponse
    {
        $rows = $this->bangunQuery()->get();
        $namaFile = 'daftar-pengguna-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar terbaca rapi di Excel
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Nama', 'Email', 'Nama Usaha', 'Status Akun', 'Verifikasi Email', 'Tanggal Daftar', 'Login Terakhir']);

            foreach ($rows as $row) {
                fputcsv($out, array_map([\App\Services\KeamananHelper::class, 'bersihkanSelCsv'], [
                    $row->name,
                    $row->email,
                    $row->usaha?->nama_usaha ?? 'Belum onboarding',
                    $row->is_active ? 'Aktif' : 'Nonaktif',
                    $row->email_verified_at ? 'Terverifikasi' : 'Belum',
                    $row->created_at?->format('Y-m-d H:i') ?? '-',
                    $row->last_login_at?->format('Y-m-d H:i') ?? 'Belum pernah',
                ]));
            }

            fclose($out);
        }, $namaFile, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function bangunQuery(): Builder
    {
        $query = User::query()
            ->with('usaha')
            ->where('role', Role::PemilikUsaha)
            ->latest('id');

        if ($this->cari !== '') {
            $kata = '%'.trim($this->cari).'%';
            $query->where(function (Builder $q) use ($kata): void {
                $q->where('name', 'like', $kata)
                    ->orWhere('email', 'like', $kata)
                    ->orWhereHas('usaha', fn (Builder $qu) => $qu->where('nama_usaha', 'like', $kata));
            });
        }

        if ($this->filterAktif === 'aktif') {
            $query->where('is_active', true);
        } elseif ($this->filterAktif === 'nonaktif') {
            $query->where('is_active', false);
        }

        if ($this->filterVerifikasi === 'terverifikasi') {
            $query->whereNotNull('email_verified_at');
        } elseif ($this->filterVerifikasi === 'belum') {
            $query->whereNull('email_verified_at');
        }

        if ($this->filterOnboarding === 'sudah') {
            $query->whereHas('usaha');
        } elseif ($this->filterOnboarding === 'belum') {
            $query->whereDoesntHave('usaha');
        }

        return $query;
    }

    public function render()
    {
        return view('livewire.admin.panel', [
            'totalPengguna' => User::where('role', Role::PemilikUsaha)->count(),
            'totalUsaha' => Usaha::count(),
            'totalInvoiceTerbit' => Invoice::whereNotIn('status', [StatusInvoice::Draf, StatusInvoice::Batal])->count(),
            'penggunas' => $this->bangunQuery()->paginate(10),
        ]);
    }
}
