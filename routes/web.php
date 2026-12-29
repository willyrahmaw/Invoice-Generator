<?php

use App\Enums\Role;
use App\Http\Controllers\BackupDataController;
use App\Http\Controllers\GantiUsahaController;
use App\Http\Controllers\InvoicePdfController;
use App\Http\Controllers\PenawaranPdfController;
use App\Http\Controllers\PublikInvoiceController;
use App\Http\Controllers\PublikPenawaranController;
use App\Http\Controllers\SuratJalanPdfController;
use App\Http\Controllers\VerifikasiEmailController;
use App\Livewire\Admin\AuditLog as AdminAuditLog;
use App\Livewire\Admin\BanIp as AdminBanIp;
use App\Livewire\Admin\Panel as AdminPanel;
use App\Livewire\Admin\PengaturanWebsite as AdminPengaturanWebsite;
use App\Livewire\Admin\Sistem as AdminSistem;
use App\Livewire\Admin\Visitor as AdminVisitor;
use App\Livewire\Auth\Daftar as AuthDaftar;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\LupaPassword;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Auth\VerifikasiEmail;
use App\Livewire\Dashboard\Index as DashboardIndex;
use App\Livewire\Invoice\Berulang as InvoiceBerulang;
use App\Livewire\Invoice\Daftar as InvoiceDaftar;
use App\Livewire\Invoice\Form as InvoiceForm;
use App\Livewire\Klien\Detail as KlienDetail;
use App\Livewire\Klien\Index as KlienIndex;
use App\Livewire\Onboarding\Index as OnboardingIndex;
use App\Livewire\Pengaturan\Akun as PengaturanAkun;
use App\Livewire\Pengaturan\Usaha as PengaturanUsaha;
use App\Livewire\Pengeluaran\Index as PengeluaranIndex;
use App\Livewire\Penawaran\Daftar as PenawaranDaftar;
use App\Livewire\Penawaran\Form as PenawaranForm;
use App\Livewire\Produk\Index as ProdukIndex;
use App\Livewire\SuratJalan\Daftar as SuratJalanDaftar;
use App\Livewire\SuratJalan\Form as SuratJalanForm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Halaman publik invoice untuk klien (tanpa login, dilindungi rate limit)
Route::middleware('throttle:60,1')->group(function (): void {
    Route::get('/i/{token}', [PublikInvoiceController::class, 'tampil'])->name('publik.invoice');
    Route::get('/i/{token}/pdf', [PublikInvoiceController::class, 'unduhPdf'])->name('publik.invoice.pdf');
    Route::get('/i/{token}/kuitansi', [PublikInvoiceController::class, 'unduhKuitansi'])->name('publik.invoice.kuitansi');

    Route::get('/q/{token}', [PublikPenawaranController::class, 'tampil'])->name('publik.penawaran');
    Route::get('/q/{token}/pdf', [PublikPenawaranController::class, 'unduhPdf'])->name('publik.penawaran.pdf');
});

Route::middleware('throttle:10,1')->group(function (): void {
    Route::post('/i/{token}/bukti', [PublikInvoiceController::class, 'uploadBukti'])->name('publik.invoice.bukti');
    Route::post('/q/{token}/respon', [PublikPenawaranController::class, 'respon'])->name('publik.penawaran.respon');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', Login::class)->name('login');
    Route::get('/daftar', AuthDaftar::class)->name('register');
    Route::get('/lupa-password', LupaPassword::class)->name('password.request');
    Route::get('/reset-password/{token}', ResetPassword::class)->name('password.reset');
});

Route::middleware(['auth', 'aktif'])->group(function (): void {
    Route::get('/email/verify', VerifikasiEmail::class)->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', VerifikasiEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');

    Route::middleware('verified')->group(function (): void {
        Route::get('/dashboard', DashboardIndex::class)->name('dashboard');
        Route::get('/pengaturan/akun', PengaturanAkun::class)->name('pengaturan.akun');

        Route::middleware('role:'.Role::PemilikUsaha->value.','.Role::Staf->value.','.Role::SuperAdmin->value)->group(function (): void {
            Route::middleware('role:'.Role::PemilikUsaha->value.','.Role::SuperAdmin->value)->group(function (): void {
                Route::get('/onboarding', OnboardingIndex::class)->name('onboarding');
            });

            Route::middleware('punya_usaha')->group(function (): void {
                Route::get('/invoice', InvoiceDaftar::class)->name('invoice.daftar');
                Route::get('/invoice/buat', InvoiceForm::class)->name('invoice.buat');
                Route::get('/invoice/berulang', InvoiceBerulang::class)->name('invoice.berulang');
                Route::get('/invoice/{invoice}/edit', InvoiceForm::class)->name('invoice.edit');
                Route::get('/invoice/{invoice:kode_unduh}/pdf', [InvoicePdfController::class, 'unduh'])->name('invoice.pdf');
                Route::get('/invoice/{invoice:kode_unduh}/kuitansi', [InvoicePdfController::class, 'kuitansi'])->name('invoice.kuitansi');
                Route::get('/invoice/{invoice:kode_unduh}/surat-jalan', [InvoicePdfController::class, 'suratJalan'])->name('invoice.surat-jalan');

                Route::get('/penawaran', PenawaranDaftar::class)->name('penawaran.daftar');
                Route::get('/penawaran/buat', PenawaranForm::class)->name('penawaran.buat');
                Route::get('/penawaran/{penawaran}/edit', PenawaranForm::class)->name('penawaran.edit');
                Route::get('/penawaran/{penawaran:kode_unduh}/pdf', [PenawaranPdfController::class, 'unduh'])->name('penawaran.pdf');

                Route::get('/surat-jalan', SuratJalanDaftar::class)->name('surat-jalan.daftar');
                Route::get('/surat-jalan/buat', SuratJalanForm::class)->name('surat-jalan.buat');
                Route::get('/surat-jalan/{suratJalan}/edit', SuratJalanForm::class)->name('surat-jalan.edit');
                Route::get('/surat-jalan/{suratJalan:token_publik}/pdf', [SuratJalanPdfController::class, 'unduh'])->name('surat-jalan.pdf');

                Route::get('/pengeluaran', PengeluaranIndex::class)->name('pengeluaran.index');
                Route::get('/produk', ProdukIndex::class)->name('produk.index');
                Route::get('/klien', KlienIndex::class)->name('klien.index');
                Route::get('/klien/{klien}', KlienDetail::class)->name('klien.detail');

                Route::middleware('role:'.Role::PemilikUsaha->value.','.Role::SuperAdmin->value)->group(function (): void {
                    Route::get('/pengaturan/usaha', PengaturanUsaha::class)->name('pengaturan.usaha');
                    Route::get('/pengaturan/backup/unduh', [BackupDataController::class, 'unduh'])
                        ->middleware('throttle:5,1')
                        ->name('pengaturan.backup.unduh');
                    Route::post('/usaha/ganti/{usaha}', GantiUsahaController::class)->name('usaha.ganti');
                });
            });
        });

        Route::middleware('role:'.Role::SuperAdmin->value)->group(function (): void {
            Route::get('/admin', AdminPanel::class)->name('admin.panel');
            Route::get('/admin/audit', AdminAuditLog::class)->name('admin.audit');
            Route::get('/admin/sistem', AdminSistem::class)->name('admin.sistem');
            Route::get('/admin/visitor', AdminVisitor::class)->name('admin.visitor');
            Route::get('/admin/ban-ip', AdminBanIp::class)->name('admin.ban-ip');
            Route::get('/admin/pengaturan-website', AdminPengaturanWebsite::class)->name('admin.pengaturan-website');
        });
    });
});
