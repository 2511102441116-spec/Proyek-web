# Sistem Manajemen Inventaris Barang

Aplikasi web sederhana untuk mendata barang inventaris, mengelola kategori, memantau status ketersediaan otomatis (`Tersedia`, `Menipis`, `Habis`), serta mencatat riwayat stok masuk dan stok keluar. Proyek ini dibangun dengan pendekatan *Human Made* menggunakan kode native tanpa framework untuk tugas mata kuliah Pemrograman Web Dasar.

## Teknologi yang Digunakan
- HTML5 semantik
- CSS3 Native (Flexbox, CSS Grid, responsif)
- PHP Native dengan PDO
- MySQL / MariaDB
- JavaScript Native (minimal: konfirmasi hapus, pratinjau foto, dan placeholder dinamis)

## Fitur Utama
- Registrasi pengguna baru (role default: `user`)
- Login dan logout dengan PHP Session (`password_hash()` & `password_verify()`)
- Proteksi halaman berbasis session dan pembatasan hak akses (`admin` vs pemilik barang)
- Dashboard statistik (Total Jenis Barang, Tersedia, Menipis, Habis)
- CRUD lengkap data barang (Tambah, Tampil, Edit, Hapus via `POST`)
- Pencatatan **Stok Masuk & Keluar** menggunakan transaksi PDO dan riwayat mutasi stok
- Status ketersediaan otomatis berdasarkan perbandingan `stok` terhadap `stok_minimum`
- Pencarian SQL `LIKE` (kode barang, nama barang, lokasi) serta filter kategori dan status
- Upload foto barang dengan validasi ekstensi, MIME type, dan batas ukuran 2 MB
- Prepared Statements (cegah SQL Injection) dan `htmlspecialchars()` (cegah XSS)

## Cara Instalasi
1. Salin folder `webmanajemenbarang` ke `C:\xampp\htdocs\` (XAMPP) atau `C:\laragon\www\` (Laragon).
2. Pastikan ekstensi `pdo_mysql` dan `fileinfo` aktif di file `php.ini`.
3. Jalankan layanan **Apache** dan **MySQL**.

## Cara Membuat dan Mengimpor Database
1. Buka `http://localhost/phpmyadmin`.
2. Klik menu **Import**, pilih file `database.sql` dari folder `webmanajemenbarang`.
3. Klik **Go / Kirim**. Database `db_inventaris` beserta tabel `pengguna`, `kategori`, `barang`, dan `riwayat_stok` akan dibuat beserta data contoh.

## Cara Menjalankan Website & Akun Demo Admin
1. Jalankan inisialisasi akun admin satu kali di:
   `http://localhost/webmanajemenbarang/setup_admin.php`
2. Kredensial demo lokal:
   - **Username:** `admin`
   - **Password:** `admin123`
3. **Penting:** Segera **hapus file `setup_admin.php`** setelah akun admin terbentuk.
4. Akses halaman utama di `http://localhost/webmanajemenbarang/`.

## Catatan Pengujian
Fitur perlu diuji secara manual melalui localhost (registrasi, login/logout, proteksi akses, CRUD, stok masuk/keluar melebihi saldo, perubahan status otomatis, pencarian/filter, dan upload foto). Akun demo di atas hanya ditujukan untuk pengujian lokal.