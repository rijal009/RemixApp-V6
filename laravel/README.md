# Inventa — Versi Laravel 11 (Modern Inventory Management)

Direktori ini berisi kode sumber lengkap aplikasi inventaris barang **Inventa** berbasis **Laravel 11** yang mempertahankan seluruh aturan bisnis program:

## Aturan Program yang Dipertahankan
1. **Tabel `barangs` dengan 8 Kolom Inti**: `nama_barang`, `model_barang`, `sn_barang`, `pengguna`, `gambar`, `qrcode`, `tanggal`, `status_barang` (`Tersedia`, `Digunakan`, `Perbaikan`, `Rusak`, `Hilang`).
2. **SN Barang Manual & Anti-Duplikat**: Input `sn_barang` wajib manual (tidak di-generate otomatis/acak) dan dijaga keunikannya melalui:
   - Pengecekan langsung via AJAX (`GET /barangs/check-sn`) sebelum simpan,
   - Validasi server-side case-insensitive pada `StoreBarangRequest` & `UpdateBarangRequest`,
   - Constraint `->unique()` di level database pada tabel `barangs`.
3. **Riwayat Perubahan Otomatis (`barang_histories`)**: Setiap perubahan `pengguna` atau `status_barang` dicatat secara atomik di dalam `DB::transaction()` beserta `tanggal_perubahan` dan `diubah_oleh`, lalu ditampilkan pada halaman detail barang (`barangs.show`).
4. **Pencarian Lanjutan Multi-Kolom**: Mendukung pencarian cepat dan filter terperinci berdasarkan `nama_barang`, `model_barang`, `sn_barang`, `pengguna`, dan `status_barang` dengan mode kecocokan `AND` (`Semua Kriteria`) atau `OR` (`Salah Satu`).
5. **Dashboard Grafik Batang**: Menampilkan distribusi jumlah barang berdasarkan status menggunakan Chart.js interaktif yang dapat diklik untuk memfilter daftar inventaris.
6. **Bagian Aksi Rapi Tanpa Menu "Digunakan"**: Kolom Aksi hanya menampilkan tombol **Detail**, **Ubah**, dan **Hapus**. Status tetap dapat diubah langsung dari dropdown status cepat atau halaman ubah barang.
7. **Ekspor CSV & Cetak Label QR**: Ekspor spreadsheet CSV (UTF-8 BOM) serta rendering QR Code otomatis via `simplesoftwareio/simple-qrcode`.
8. **Menu Login & 3 Level Pengguna (`Admin`, `Operator`, `Viewer`)**:
   - Autentikasi lengkap (`AuthController`, `auth/login.blade.php`) dengan matriks hak akses.
   - Akun pertama otomatis menjadi `Admin`, pendaftaran berikutnya default `Viewer` (least-privilege).
   - Middleware `EnsureUserRole` memproteksi rute tulis (`admin,operator`) dan hapus/kelola level (`admin`), serta halaman `Manajemen Level` (`UserRoleController`, `users/index.blade.php`).

## Cara Menjalankan di Lingkungan Lokal (PHP 8.2+ & Composer)
```bash
laravel new inventa-app
cd inventa-app
composer require simplesoftwareio/simple-qrcode laravel/breeze
php artisan breeze:install blade
# Salin folder app/, database/, resources/views/, dan routes/web.php dari direktori /laravel ini
php artisan storage:link
php artisan migrate
npm install && npm run build
php artisan serve
```
