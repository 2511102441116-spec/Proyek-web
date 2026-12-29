<?php
// Aktifkan session jika belum berjalan
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Konfigurasi koneksi database MySQL lokal
$host        = 'localhost';
$nama_db     = 'db_inventaris';
$username_db = 'root';
$password_db = '';

try {
    $dsn = "mysql:host=$host;dbname=$nama_db;charset=utf8mb4";
    $pdo = new PDO($dsn, $username_db, $password_db, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    die('Koneksi database gagal. Pastikan MySQL aktif dan database db_inventaris sudah diimpor.');
}

// Helper mencegah XSS saat menampilkan teks ke HTML
function bersih($teks)
{
    return htmlspecialchars((string) ($teks ?? ''), ENT_QUOTES, 'UTF-8');
}

// Helper proteksi halaman berdasarkan session login
function cek_login($url_login = '../auth/login.php')
{
    if (!isset($_SESSION['id_pengguna'])) {
        header("Location: $url_login");
        exit;
    }
}

// Menentukan status ketersediaan otomatis berdasarkan stok dan stok minimum
function hitung_status_barang($stok, $stok_minimum)
{
    $stok = (int) $stok;
    $stok_minimum = (int) $stok_minimum;

    if ($stok <= 0) {
        return 'Habis';
    }
    if ($stok <= $stok_minimum) {
        return 'Menipis';
    }
    return 'Tersedia';
}

// Menentukan nama class CSS badge untuk setiap status barang
function kelas_badge_status($status)
{
    if ($status === 'Tersedia') {
        return 'badge-tersedia';
    }
    if ($status === 'Menipis') {
        return 'badge-menipis';
    }
    return 'badge-habis';
}

// Validasi dan upload foto barang (JPG/JPEG/PNG/WEBP, maksimal 2 MB)
function upload_foto($file)
{
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['status' => true, 'nama_file' => null, 'pesan' => ''];
    }

    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['status' => false, 'nama_file' => null, 'pesan' => 'Ukuran foto melebihi batas unggahan server.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['status' => false, 'nama_file' => null, 'pesan' => 'Terjadi kesalahan saat mengunggah foto.'];
    }

    // Batas ukuran file: 2 MB
    $batas_ukuran = 2 * 1024 * 1024;
    if ($file['size'] > $batas_ukuran) {
        return ['status' => false, 'nama_file' => null, 'pesan' => 'Ukuran foto maksimal 2 MB.'];
    }

    // Validasi ekstensi file
    $ekstensi_diizinkan = ['jpg', 'jpeg', 'png', 'webp'];
    $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ekstensi, $ekstensi_diizinkan, true)) {
        return ['status' => false, 'nama_file' => null, 'pesan' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.'];
    }

    // Validasi isi asli (MIME type) - pastikan extension=fileinfo aktif di php.ini
    $mime_diizinkan = ['image/jpeg', 'image/png', 'image/webp'];
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime_asli = $finfo->file($file['tmp_name']);
        if (!in_array($mime_asli, $mime_diizinkan, true)) {
            return ['status' => false, 'nama_file' => null, 'pesan' => 'File yang diunggah bukan gambar valid.'];
        }
    }

    $folder_tujuan = __DIR__ . '/../assets/uploads/';
    if (!is_dir($folder_tujuan)) {
        mkdir($folder_tujuan, 0755, true);
    }

    $nama_baru = uniqid('brg_', true) . '.' . $ekstensi;
    if (!move_uploaded_file($file['tmp_name'], $folder_tujuan . $nama_baru)) {
        return ['status' => false, 'nama_file' => null, 'pesan' => 'Gagal menyimpan foto ke folder uploads.'];
    }

    return ['status' => true, 'nama_file' => $nama_baru, 'pesan' => ''];
}

// Menghapus file foto lama dari server jika ada
function hapus_file_foto($nama_file)
{
    if (empty($nama_file)) {
        return;
    }

    $lokasi = __DIR__ . '/../assets/uploads/' . basename($nama_file);
    if (is_file($lokasi)) {
        unlink($lokasi);
    }
}