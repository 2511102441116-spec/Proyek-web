<?php
require_once 'config/koneksi.php';

$kata_kunci    = trim($_GET['cari'] ?? '');
$id_kategori   = isset($_GET['kategori']) && $_GET['kategori'] !== '' ? (int) $_GET['kategori'] : 0;
$status_filter = $_GET['status'] ?? '';
$status_valid  = ['Tersedia', 'Menipis', 'Habis'];
if (!in_array($status_filter, $status_valid, true)) {
    $status_filter = '';
}

$daftar_kategori = $pdo->query('SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC')->fetchAll();

// Query JOIN tabel barang dan kategori
$sql = 'SELECT b.id_barang, b.kode_barang, b.nama_barang, b.stok, b.stok_minimum,
               b.satuan, b.lokasi_simpan, b.status, b.deskripsi, b.foto,
               k.nama_kategori
        FROM barang b
        INNER JOIN kategori k ON b.id_kategori = k.id_kategori
        WHERE 1=1';
$params = [];

if ($kata_kunci !== '') {
    $sql .= ' AND (b.kode_barang LIKE ? OR b.nama_barang LIKE ? OR b.lokasi_simpan LIKE ?)';
    $pola = '%' . $kata_kunci . '%';
    $params[] = $pola;
    $params[] = $pola;
    $params[] = $pola;
}

if ($id_kategori > 0) {
    $sql .= ' AND b.id_kategori = ?';
    $params[] = $id_kategori;
}

if ($status_filter !== '') {
    $sql .= ' AND b.status = ?';
    $params[] = $status_filter;
}

$sql .= ' ORDER BY b.id_barang DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$daftar_barang = $stmt->fetchAll();

$sudah_login = isset($_SESSION['id_pengguna']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Inventaris Barang</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="navbar">
        <div class="container navbar-isi">
            <a href="index.php" class="logo">Inventaris Barang</a>
            <nav class="menu-nav">
                <?php if ($sudah_login): ?>
                    <span class="info-user">Halo, <?= bersih($_SESSION['nama_lengkap']); ?></span>
                    <a href="pages/dashboard.php" class="btn btn-terang btn-kecil">Dashboard</a>
                    <a href="pages/stok.php" class="btn btn-outline-terang btn-kecil">Stok Masuk/Keluar</a>
                    <a href="auth/logout.php" class="btn btn-outline-terang btn-kecil">Logout</a>
                <?php else: ?>
                    <a href="auth/login.php" class="btn btn-outline-terang btn-kecil">Login</a>
                    <a href="auth/register.php" class="btn btn-terang btn-kecil">Daftar</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="container">
        <section class="hero-kecil">
            <h1>Daftar Ketersediaan Barang Inventaris</h1>
            <p>Pantau jumlah stok, lokasi penyimpanan, kategori, serta status ketersediaan barang secara cepat.</p>
        </section>

        <section class="bar-filter">
            <form method="GET" action="index.php" class="form-filter">
                <input type="text" name="cari" placeholder="Cari kode, nama barang, atau lokasi..." value="<?= bersih($kata_kunci); ?>">
                <select name="kategori">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($daftar_kategori as $kat): ?>
                        <option value="<?= (int) $kat['id_kategori']; ?>" <?= $id_kategori === (int) $kat['id_kategori'] ? 'selected' : ''; ?>>
                            <?= bersih($kat['nama_kategori']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="status">
                    <option value="">Semua Status</option>
                    <?php foreach ($status_valid as $st): ?>
                        <option value="<?= bersih($st); ?>" <?= $status_filter === $st ? 'selected' : ''; ?>>
                            <?= bersih($st); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-utama">Cari</button>
                <a href="index.php" class="btn btn-sekunder">Reset</a>
            </form>
        </section>

        <section>
            <?php if (empty($daftar_barang)): ?>
                <div class="kotak-kosong">
                    Tidak ada barang yang cocok dengan pencarian atau filter yang dipilih.
                </div>
            <?php else: ?>
                <div class="grid-barang">
                    <?php foreach ($daftar_barang as $barang): ?>
                        <?php
                        $nama_foto = $barang['foto'] ?? '';
                        $ada_foto = $nama_foto !== '' && is_file(__DIR__ . '/assets/uploads/' . basename($nama_foto));
                        $kelas_status = kelas_badge_status($barang['status']);
                        ?>
                        <article class="kartu-barang">
                            <?php if ($ada_foto): ?>
                                <img src="assets/uploads/<?= bersih(basename($nama_foto)); ?>" alt="Foto <?= bersih($barang['nama_barang']); ?>" class="foto-barang">
                            <?php else: ?>
                                <div class="foto-kosong">Tanpa Foto</div>
                            <?php endif; ?>

                            <div class="isi-kartu">
                                <span class="kode-label"><?= bersih($barang['kode_barang']); ?></span>
                                <h2><?= bersih($barang['nama_barang']); ?></h2>
                                <p class="meta-barang">
                                    Stok: <strong><?= (int) $barang['stok']; ?> <?= bersih($barang['satuan']); ?></strong>
                                    (min. <?= (int) $barang['stok_minimum']; ?>)
                                </p>
                                <?php if (!empty($barang['lokasi_simpan'])): ?>
                                    <p class="meta-barang">Lokasi: <?= bersih($barang['lokasi_simpan']); ?></p>
                                <?php endif; ?>
                                <?php if (!empty($barang['deskripsi'])): ?>
                                    <p class="deskripsi-singkat"><?= bersih($barang['deskripsi']); ?></p>
                                <?php endif; ?>

                                <div class="baris-badge">
                                    <span class="badge badge-kategori"><?= bersih($barang['nama_kategori']); ?></span>
                                    <span class="badge <?= bersih($kelas_status); ?>"><?= bersih($barang['status']); ?></span>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer class="footer">
        <div class="container">Sistem Manajemen Inventaris Barang &copy; <?= date('Y'); ?> &mdash; Tugas Pemrograman Web Dasar</div>
    </footer>
</body>
</html>