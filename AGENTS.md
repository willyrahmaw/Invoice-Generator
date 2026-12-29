PERAN
Kamu developer Laravel senior sekaligus desainer UI/UX. Bangun aplikasi
SaaS invoice generator gratis untuk pemilik usaha kecil di Indonesia yang
tidak paham akuntansi. Target: pengguna yang sudah punya data usaha bisa
membuat dan mengirim invoice dalam waktu kurang dari 2 menit. Antarmuka
berbahasa Indonesia yang sederhana.

TEKNOLOGI

- Laravel 13, Livewire 4, Alpine.js (bawaan Livewire), Tailwind CSS v4,
  MySQL.
- Grafik: Chart.js. PDF: barryvdh/laravel-dompdf dengan template Blade
  terpisah (CSS sederhana, tanpa flex/grid).
- Zona waktu Asia/Jakarta, format tanggal "27 Desember 2026".

ROLE DAN AKSES

1. Pemilik Usaha: daftar sendiri, verifikasi email, hanya mengakses data
   usahanya sendiri. Satu akun untuk satu usaha.
2. Super Admin: dibuat lewat perintah artisan, tidak bisa daftar publik.
   Melihat statistik platform, mencari pengguna, menonaktifkan dan
   mengaktifkan akun. Tidak bisa mengubah data usaha atau invoice.

- Klien bukan role. Klien hanya membuka link invoice tanpa login.
- Role disimpan di kolom "role" pada tabel users, tanpa package tambahan.
- Akses dibatasi middleware dan Policy.
- Akun nonaktif tidak bisa login, sesinya diakhiri, dan link publik
  invoicenya mati.
- Rate limit untuk login, pendaftaran, lupa password, dan pembuatan
  invoice.
- Tanpa paket langganan atau pembayaran online.

GAYA VISUAL

- Mengacu pada tampilan dan struktur AdminLTE 4, dibuat ulang dengan
  Tailwind CSS. Jangan memasang AdminLTE, Bootstrap, atau jQuery.
- Nuansa bersih dan mewah: lebih lapang daripada AdminLTE asli.
- Warna: latar #F7F7F5, kartu dan topbar putih, sidebar #0F172A, emas
  #B8975A.
- Emas hanya untuk menu aktif, ikon sidebar, dan garis dekoratif. Jangan
  untuk teks atau ikon penting di latar terang.
- Tombol utama navy dengan teks putih.
- Font Plus Jakarta Sans, angka tabular-nums.
- Sudut 12px, border tipis, bayangan sangat halus, tanpa gradasi.

LAYOUT DAN KOMPONEN

- Sidebar tetap: logo di atas, menu berikon dengan judul kelompok,
  submenu treeview, bisa diciutkan menjadi ikon saja (tooltip saat hover).
  Menu menyesuaikan role.
- Topbar: tombol sidebar, notifikasi invoice terlambat (khusus Pemilik
  Usaha), tombol layar penuh, menu pengguna.
- Header konten: judul halaman di kiri, breadcrumb di kanan.
- Footer tipis berisi nama aplikasi dan tahun.
- Info box: kotak ikon di kiri, label dan angka di kanan.
- Card: header dengan judul, tombol aksi, collapse, dan maximize.
- Komponen Blade reusable: info box, card, tombol, input, badge status,
  tabel, modal, toast, empty state, skeleton.
- Di bawah 1024px: sidebar jadi drawer dengan overlay, preview pindah ke
  bawah form.
- Di HP, tabel berubah jadi daftar kartu.

DATA DAN ATURAN BISNIS

- Entitas: User, Usaha, Klien, Invoice, ItemInvoice.
- Nomor otomatis per usaha saat invoice diterbitkan, contoh
  INV/2026/12/0001, urutan diulang tiap bulan, aman dari nomor ganda.
- Status: Draf, Belum Dibayar, Lunas, Terlambat, Batal. "Terlambat" tidak
  disimpan, tetapi dihitung: belum dibayar dan lewat jatuh tempo.
- Uang disimpan sebagai integer Rupiah, format "Rp 1.250.000". Jumlah item
  boleh desimal (misalnya 1,5 jam).
- Urutan hitung: subtotal → diskon (persen atau nominal) → pajak dari
  nilai setelah diskon → total. Bulatkan ke Rupiah terdekat.
- Tarif pajak bisa diubah, default 0%.
- Alpine menghitung untuk tampilan; server menghitung ulang dan menjadi
  sumber kebenaran.
- Jumlah harus lebih dari 0, harga tidak negatif, diskon tidak melebihi
  subtotal.
- Data usaha, klien, rekening, dan TTD disalin ke invoice saat diterbitkan
  agar invoice lama tidak ikut berubah.
- Invoice Lunas tidak bisa diedit, kecuali status lunasnya dibatalkan.
- Hanya Draf yang bisa dihapus. Invoice terbit hanya bisa diedit atau
  dibatalkan. Invoice Batal tidak masuk hitungan.

HALAMAN

1. Autentikasi: daftar, login, verifikasi email, lupa password.
2. Onboarding singkat: nama usaha wajib; logo, rekening, TTD opsional.
3. Dashboard: info box Lunas, Belum Dibayar (belum jatuh tempo),
   Terlambat (masing-masing nominal dan jumlah), dan Total Invoice
   terbit; grafik pemasukan 12 bulan berdasarkan tanggal bayar; 5 invoice
   terbaru.
4. Buat/edit invoice: form kiri, live preview kanan; pilih atau tambah
   klien; item dinamis; diskon; pajak; tanggal jatuh tempo; catatan; TTD
   (upload atau gambar di canvas); simpan draf atau terbitkan.
5. Daftar invoice: cari, filter status, pagination, tandai lunas (tanggal
   bayar dan konfirmasi), unduh PDF, share link (salin dan WhatsApp).
6. Halaman publik invoice: token acak, bisa dinonaktifkan, hanya lihat dan
   unduh PDF. Draf tidak bisa dibagikan.
7. Klien: tambah, ubah, hapus. Klien yang punya invoice tidak bisa
   dihapus.
8. Pengaturan usaha: profil, logo, rekening, TTD default.
9. Panel Super Admin: statistik pengguna, usaha, dan invoice; daftar dan
   pencarian pengguna; nonaktifkan atau aktifkan akun.

KUALITAS

- Setiap halaman punya empty state, loading state, dan pesan error yang
  menjelaskan cara memperbaikinya.
- Kontras teks minimal WCAG AA, bisa dipakai dengan keyboard, fokus
  terlihat.
- Upload: PNG/JPG, maksimal 2 MB.
- Tes otomatis untuk perhitungan total, penomoran, dan hak akses.

STRUKTUR FOLDER
Ikuti struktur bawaan Laravel. Komponen Livewire berbasis class (buat
dengan opsi --class), dikelompokkan per fitur.

app/
├── Console/Commands/ # buat Super Admin
├── Enums/ # Role, StatusInvoice, TipeDiskon
├── Http/
│ ├── Controllers/ # PDF, halaman publik, verifikasi email
│ └── Middleware/ # cek role dan akun aktif
├── Livewire/
│ ├── Auth/
│ ├── Dashboard/
│ ├── Invoice/ # Daftar, Form
│ ├── Klien/
│ ├── Pengaturan/
│ ├── Onboarding/
│ └── Admin/
├── Models/
├── Policies/
└── Services/ # HitungInvoice, NomorInvoice

database/
├── factories/
├── migrations/
└── seeders/

resources/
├── css/app.css # warna dan font Tailwind (@theme)
├── js/app.js # Chart.js, canvas TTD, hitungan Alpine
└── views/
├── components/ # ui/, form/, layout/
├── layouts/ # app, guest, publik
├── livewire/ # mengikuti folder app/Livewire
├── pdf/ # template invoice
└── publik/ # halaman invoice untuk klien

routes/web.php
tests/
├── Feature/ # hak akses, alur invoice
└── Unit/ # perhitungan total

- Logika hitung dan penomoran ada di Services, bukan di komponen Livewire.
- Jangan membuat folder atau lapisan tambahan (misalnya Repository) tanpa
  alasan yang jelas.

CARA KERJA
Tahap 1: struktur database, role, login sederhana, layout, komponen dasar,
dashboard (data dummy dari seeder).
Tahap 2: buat/edit invoice.
Tahap 3: daftar invoice, PDF, halaman publik.
Tahap 4: klien, pengaturan usaha, onboarding.
Tahap 5: autentikasi lengkap, panel Super Admin, pengujian akhir.

Di setiap tahap: tulis rencana singkat dan daftar file yang dibuat atau
diubah, lalu kode lengkap per file (tanpa "..." atau bagian yang
dilewati), lalu perintah menjalankan dan cara mengecek hasilnya. Sertakan
tes untuk fitur di tahap itu. Berhenti dan tunggu persetujuan saya sebelum
lanjut. Jika ada hal penting yang belum jelas, tanyakan dulu.

Mulai dari Tahap 1.
