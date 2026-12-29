<?php
require_once '../config/koneksi.php';
cek_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$id_barang = isset($_POST['id_barang']) ? (int) $_POST['id_barang'] : 0;
if ($id_barang <= 0) {
    $_SESSION['pesan_error'] = 'ID barang tidak valid.';
    header('Location: dashboard.php');
    exit;
}

$stmt = $pdo->prepare('SELECT id_pengguna, nama_barang, foto FROM barang WHERE id_barang = ? LIMIT 1');
$stmt->execute([$id_barang]);
$barang = $stmt->fetch();

if (!$barang) {
    $_SESSION['pesan_error'] = 'Data barang tidak ditemukan.';
    header('Location: dashboard.php');
    exit;
}

$adalah_admin = ($_SESSION['role'] ?? '') === 'admin';
$pemilik_data = (int) ($barang['id_pengguna'] ?? 0) === (int) $_SESSION['id_pengguna'];
if (!$adalah_admin && !$pemilik_data) {
    $_SESSION['pesan_error'] = 'Anda tidak memiliki izin untuk menghapus barang ini.';
    header('Location: dashboard.php');
    exit;
}

// Foreign key riwayat_stok memakai ON DELETE CASCADE sehingga riwayat ikut terhapus
$hapus = $pdo->prepare('DELETE FROM barang WHERE id_barang = ?');
$hapus->execute([$id_barang]);

hapus_file_foto($barang['foto']);

$_SESSION['pesan_sukses'] = 'Barang "' . $barang['nama_barang'] . '" beserta riwayat stoknya berhasil dihapus.';
header('Location: dashboard.php');
exit;