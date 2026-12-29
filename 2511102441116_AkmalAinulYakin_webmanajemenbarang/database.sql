-- Database untuk Sistem Manajemen Inventaris Barang (webmanajemenbarang)
CREATE DATABASE IF NOT EXISTS db_inventaris
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE db_inventaris;

-- Tabel 1: Pengguna sistem (admin dan user)
CREATE TABLE IF NOT EXISTS pengguna (
    id_pengguna INT AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel 2: Kategori barang
CREATE TABLE IF NOT EXISTS kategori (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(60) NOT NULL UNIQUE,
    deskripsi VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

-- Tabel 3: Data master barang inventaris
CREATE TABLE IF NOT EXISTS barang (
    id_barang INT AUTO_INCREMENT PRIMARY KEY,
    kode_barang VARCHAR(30) NOT NULL UNIQUE,
    id_kategori INT NOT NULL,
    id_pengguna INT DEFAULT NULL,
    nama_barang VARCHAR(150) NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    stok_minimum INT NOT NULL DEFAULT 5,
    satuan VARCHAR(30) NOT NULL DEFAULT 'Unit',
    lokasi_simpan VARCHAR(100) DEFAULT NULL,
    status ENUM('Tersedia', 'Menipis', 'Habis') NOT NULL DEFAULT 'Tersedia',
    deskripsi TEXT DEFAULT NULL,
    foto VARCHAR(255) DEFAULT NULL,
    dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    diubah_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_barang_kategori
        FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_barang_pengguna
        FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- Tabel 4: Riwayat pencatatan stok masuk dan stok keluar
CREATE TABLE IF NOT EXISTS riwayat_stok (
    id_riwayat INT AUTO_INCREMENT PRIMARY KEY,
    id_barang INT NOT NULL,
    id_pengguna INT DEFAULT NULL,
    jenis ENUM('Masuk', 'Keluar') NOT NULL,
    jumlah INT NOT NULL,
    stok_sebelum INT NOT NULL,
    stok_sesudah INT NOT NULL,
    keterangan VARCHAR(255) DEFAULT NULL,
    tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_riwayat_barang
        FOREIGN KEY (id_barang) REFERENCES barang(id_barang)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT fk_riwayat_pengguna
        FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- Data contoh kategori (ID 1 sampai 4 saat tabel masih kosong)
INSERT INTO kategori (nama_kategori, deskripsi) VALUES
('Elektronik', 'Perangkat komputer, layar, dan alat listrik.'),
('Alat Tulis Kantor', 'Kertas, spidol, pulpen, dan perlengkapan administrasi.'),
('Perabotan', 'Meja, kursi, rak, dan lemari penyimpanan.'),
('Perlengkapan Kebersihan', 'Sabun, tisu, cairan pembersih, dan alat kebersihan.');

-- Data contoh barang inventaris (status menyesuaikan stok dan stok_minimum)
INSERT INTO barang (kode_barang, id_kategori, id_pengguna, nama_barang, stok, stok_minimum, satuan, lokasi_simpan, status, deskripsi, foto) VALUES
('BRG-001', 1, NULL, 'Proyektor LCD', 6, 2, 'Unit', 'Ruang Rapat A', 'Tersedia', 'Proyektor HDMI untuk keperluan presentasi dan rapat.', NULL),
('BRG-002', 1, NULL, 'Keyboard Kabel USB', 3, 5, 'Unit', 'Rak Gudang B1', 'Menipis', 'Keyboard standar cadangan untuk komputer kerja.', NULL),
('BRG-003', 2, NULL, 'Kertas HVS A4 80gsm', 15, 5, 'Rim', 'Lemari ATK 1', 'Tersedia', 'Kertas cetak ukuran A4 untuk kebutuhan administrasi.', NULL),
('BRG-004', 2, NULL, 'Spidol Boardmarker Hitam', 0, 4, 'Pcs', 'Lemari ATK 2', 'Habis', 'Spidol papan tulis yang dapat diisi ulang.', NULL),
('BRG-005', 3, NULL, 'Kursi Lipat Besi', 20, 5, 'Unit', 'Gudang Utama', 'Tersedia', 'Kursi lipat tambahan untuk ruang kegiatan.', NULL),
('BRG-006', 4, NULL, 'Sabun Cuci Tangan 500ml', 2, 3, 'Botol', 'Rak Kebersihan', 'Menipis', 'Sabun cair pencuci tangan untuk area wastafel.', NULL);

-- Data contoh riwayat stok masuk dan keluar (sesuai saldo akhir masing-masing barang)
INSERT INTO riwayat_stok (id_barang, id_pengguna, jenis, jumlah, stok_sebelum, stok_sesudah, keterangan) VALUES
(1, NULL, 'Masuk', 6, 0, 6, 'Stok awal inventaris'),
(2, NULL, 'Masuk', 5, 0, 5, 'Stok awal inventaris'),
(2, NULL, 'Keluar', 2, 5, 3, 'Dipakai untuk komputer ruang kerja'),
(3, NULL, 'Masuk', 15, 0, 15, 'Pembelian bulanan ATK'),
(4, NULL, 'Masuk', 4, 0, 4, 'Stok awal inventaris'),
(4, NULL, 'Keluar', 4, 4, 0, 'Distribusi ke ruang kelas'),
(5, NULL, 'Masuk', 20, 0, 20, 'Pengadaan ruang seminar'),
(6, NULL, 'Masuk', 2, 0, 2, 'Stok awal inventaris');

-- Catatan: Jalankan http://localhost/webmanajemenbarang/setup_admin.php satu kali
-- setelah impor untuk membuat akun demo admin (admin / admin123).