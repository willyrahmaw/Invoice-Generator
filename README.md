# InvoiceUsaha — Generator Invoice SaaS untuk UMKM Indonesia

Aplikasi SaaS pembuat invoice berbahasa Indonesia yang dirancang untuk pemilik usaha kecil di Indonesia agar dapat membuat, mengelola, dan mengirimkan invoice dalam hitungan menit tanpa perlu memahami akuntansi.

## Teknologi

- **Backend**: Laravel 13, PHP 8.2+
- **Frontend**: Livewire 4, Alpine.js (bawaan Livewire), Tailwind CSS v4
- **Grafik & PDF**: Chart.js, `barryvdh/laravel-dompdf`
- **Database**: MySQL / SQLite
- **Zona Waktu**: `Asia/Jakarta`

## Fitur Utama

### Pemilik Usaha & Staf
- **Dashboard Interaktif**: Ringkasan info box (Lunas, Belum Dibayar, Terlambat, Total Invoice), grafik pemasukan vs pengeluaran 12 bulan, dan 5 invoice terbaru.
- **Buat & Edit Invoice**: Form dengan Live Preview langsung, **30 pilihan template & 6 tata letak** (`klasik`, `eksekutif`, `modern-split`, `minimalis`, `kreatif-kartu`, `korporat-grid`), item dinamis (kuantitas desimal), diskon (persen/nominal), pajak, tanda tangan digital (upload atau gambar di canvas), stempel usaha, multi-rekening, dan QRIS statis.
- **Pembayaran Bertahap (DP / Cicilan)**: Catat pembayaran sebagian dengan tombol isi cepat (**DP 30%**, **DP 50%**, **Lunasi Sisa**), riwayat pembayaran otomatis tampil di halaman publik & PDF, serta **Kuitansi PDF** otomatis saat invoice berstatus Lunas.
- **Produktivitas**: Duplikat invoice, katalog Produk/Jasa, **Invoice Berulang** otomatis (`invoice:proses-berulang`), **Penawaran Harga** (`/q/{token}` dengan persetujuan klien & konversi 1-klik ke Invoice), **Surat Jalan** (`/surat-jalan`), **Pengeluaran Usaha**, dan **Manajemen Klien** (termasuk logo klien dan jenis kelamin untuk sapaan WhatsApp otomatis Bapak/Ibu).
- **Multi-Usaha, Staf, & Backup**: Satu pemilik dapat mengelola lebih dari satu usaha, mengundang akun Staf dengan hak akses terbatas, mengekspor rekap CSV, dan mengunduh **Backup Data `.zip`** (berisi seluruh file upload & laporan CSV).
- **Bagikan via Link & WhatsApp**: Tautan publik aman dengan token acak yang dapat diaktifkan/dinonaktifkan, tombol salin instan, dan pesan WhatsApp otomatis dengan sapaan klien.

### Pengalaman Klien (Tanpa Login)
- **Halaman Publik Invoice (`/i/{token}`)**: Lihat rincian tagihan, riwayat pembayaran, salin nomor rekening & sisa tagihan 1-klik, lihat QRIS, unggah bukti transfer, dan unduh PDF Invoice atau Kuitansi.
- **Halaman Publik Penawaran (`/q/{token}`)**: Tinjau penawaran harga, unduh PDF, dan setujui atau tolak penawaran secara langsung.

### Panel Super Admin
- **Statistik Platform & Kelola Pengguna**: Pantau total pengguna, usaha, dan invoice; cari pengguna; aktif/nonaktifkan akun (satuan maupun massal); kirim ulang verifikasi atau tautan reset kata sandi; ekspor CSV.
- **Keamanan & Audit**: Log aktivitas admin (`AdminAuditLog`), pengumuman sistem global, log pengunjung (`VisitorLog`), daftar ban/unban IP (otomatis & manual), dan pengaturan identitas website.
- **Keamanan Aplikasi**: Middleware `KeamananAplikasi`, `PastikanAktif`, `CekRole`, pembatasan domain email resmi saat pendaftaran (`EmailResmi`), OTP reset kata sandi berlaku 10 menit, dan otorisasi berbasis Laravel Policy.

## Instalasi & Menjalankan Secara Lokal

1. **Clone & instal dependensi**
   ```bash
   composer install
   npm install
   ```

2. **Konfigurasi environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan koneksi database dan konfigurasi SMTP (`MAIL_*`) di `.env`.

3. **Migrasi database & storage link**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

4. **Build asset & jalankan server**
   ```bash
   npm run build
   php artisan serve
   ```

## Perintah Artisan Penting

- **Membuat akun Super Admin**:
  ```bash
  php artisan admin:buat
  ```
- **Memproses jadwal invoice berulang yang jatuh tempo**:
  ```bash
  php artisan invoice:proses-berulang
  ```

## Pengujian & Screenshot Modul

- **Menjalankan seluruh automated test**:
  ```bash
  php artisan test
  ```
- **Mengambil screenshot seluruh modul** (memerlukan Chrome/Edge terpasang):
  ```bash
  npm run screenshot
  # Tambah --mobile untuk ukuran mobile, atau --owner-email / --owner-password untuk akun tertentu
  npm run screenshot -- --mobile --owner-email=email@anda.com --owner-password=katasandi
  ```
