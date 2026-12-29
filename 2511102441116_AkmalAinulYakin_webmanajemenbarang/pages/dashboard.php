<?php
require_once '../config/koneksi.php';
cek_login();

$pesan_sukses = $_SESSION['pesan_sukses'] ?? '';
$pesan_error  = $_SESSION['pesan_error'] ?? '';
unset($_SESSION['pesan_sukses'], $_SESSION['pesan_error']);

// Statistik inventaris
$total_barang   = (int) $pdo->query('SELECT COUNT(*) FROM barang')->fetchColumn();
$total_tersedia = (int) $pdo->query("SELECT COUNT(*) FROM barang WHERE status = 'Tersedia'")->fetchColumn();
$total_menipis  = (int) $pdo->query("SELECT COUNT(*) FROM barang WHERE status = 'Menipis'")->fetchColumn();
$total_habis    = (int) $pdo->query("SELECT COUNT(*) FROM barang WHERE status = 'Habis'")->fetchColumn();

// Ambil parameter pencarian dan filter
$kata_kunci    = trim($_GET['cari'] ?? '');
$id_kategori   = isset($_GET['kategori']) && $_GET['kategori'] !== '' ? (int) $_GET['kategori'] : 0;
$status_filter = $_GET['status'] ?? '';
$status_valid  = ['Tersedia', 'Menipis', 'Habis'];
if (!in_array($status_filter, $status_valid, true)) {
    $status_filter = '';
}

$daftar_kategori = $pdo->query('SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC')->fetchAll();

$sql = 'SELECT b.id_barang, b.id_pengguna, b.kode_barang, b.nama_barang,
               b.stok, b.stok_minimum, b.satuan, b.lokasi_simpan, b.status, b.foto,
               k.nama_kategori, p.nama_lengkap AS nama_penginput
        FROM barang b
        INNER JOIN kategori k ON b.id_kategori = k.id_kategori
        LEFT JOIN pengguna p ON b.id_pengguna = p.id_pengguna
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

$adalah_admin = ($_SESSION['role'] ?? '') === 'admin';
$id_login = (int) $_SESSION['id_pengguna'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Inventaris Barang</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header class="navbar">
        <div class="container navbar-isi">
            <a href="../index.php" class="logo">Inventaris Barang</a>
            <nav class="menu-nav">
                <span class="info-user">
                    <?= bersih($_SESSION['nama_lengkap']); ?> (<?= bersih($_SESSION['role']); ?>)
                </span>
                <a href="stok.php" class="btn btn-outline-terang btn-kecil">Stok &amp; Riwayat</a>
                <a href="../index.php" class="btn btn-outline-terang btn-kecil">Katalog</a>
                <a href="../auth/logout.php" class="btn btn-terang btn-kecil">Logout</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <section class="kepala-halaman">
            <h1>Dashboard Inventaris Barang</h1>
            <div class="aksi-header">
                <a href="stok.php" class="btn btn-sekunder">Catat Stok Masuk/Keluar</a>
                <a href="tambah.php" class="btn btn-utama">+ Tambah Barang</a>
            </div>
        </section>

        <?php if ($pesan_sukses !== ''): ?>
            <div class="alert alert-sukses"><?= bersih($pesan_sukses); ?></div>
        <?php endif; ?>

        <?php if ($pesan_error !== ''): ?>
            <div class="alert alert-error"><?= bersih($pesan_error); ?></div>
        <?php endif; ?>

        <section class="grid-statistik">
            <article class="kartu-stat">
                <p class="label-stat">Total Jenis Barang</p>
                <p class="angka-stat"><?= $total_barang; ?></p>
            </article>
            <article class="kartu-stat">
                <p class="label-stat">Tersedia</p>
                <p class="angka-stat angka-sukses"><?= $total_tersedia; ?></p>
            </article>
            <article class="kartu-stat">
                <p class="label-stat">Stok Menipis</p>
                <p class="angka-stat angka-peringatan"><?= $total_menipis; ?></p>
            </article>
            <article class="kartu-stat">
                <p class="label-stat">Habis</p>
                <p class="angka-stat angka-bahaya"><?= $total_habis; ?></p>
            </article>
        </section>

        <section class="bar-filter">
            <form method="GET" action="dashboard.php" class="form-filter">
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
                <button type="submit" class="btn btn-utama">Filter</button>
                <a href="dashboard.php" class="btn btn-sekunder">Reset</a>
            </form>
        </section>

        <section class="tabel-responsif">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Foto</th>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                        <th>Lokasi</th>
                        <th>Status</th>
                        <th>Penginput</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($daftar_barang)): ?>
                        <tr>
                            <td colspan="10" style="text-align: center;">Belum ada data barang yang sesuai.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; ?>
                        <?php foreach ($daftar_barang as $barang): ?>
                            <?php
                            $nama_foto = $barang['foto'] ?? '';
                            $ada_foto = $nama_foto !== '' && is_file(__DIR__ . '/../assets/uploads/' . basename($nama_foto));
                            $bisa_kelola = $adalah_admin || ((int) ($barang['id_pengguna'] ?? 0) === $id_login);
                            $kelas_status = kelas_badge_status($barang['status']);
                            ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td>
                                    <?php if ($ada_foto): ?>
                                        <img src="../assets/uploads/<?= bersih(basename($nama_foto)); ?>" alt="Foto <?= bersih($barang['nama_barang']); ?>" class="thumb-tabel">
                                    <?php else: ?>
                                        <div class="thumb-kosong">Kosong</div>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= bersih($barang['kode_barang']); ?></strong></td>
                                <td><?= bersih($barang['nama_barang']); ?></td>
                                <td><span class="badge badge-kategori"><?= bersih($barang['nama_kategori']); ?></span></td>
                                <td>
                                    <strong><?= (int) $barang['stok']; ?></strong> <?= bersih($barang['satuan']); ?><br>
                                    <span class="teks-redup">Min: <?= (int) $barang['stok_minimum']; ?></span>
                                </td>
                                <td><?= bersih($barang['lokasi_simpan'] ?: '-'); ?></td>
                                <td><span class="badge <?= bersih($kelas_status); ?>"><?= bersih($barang['status']); ?></span></td>
                                <td><?= bersih($barang['nama_penginput'] ?: 'Data Awal'); ?></td>
                                <td>
                                    <?php if ($bisa_kelola): ?>
                                        <div class="aksi-grup">
                                            <a href="stok.php?id=<?= (int) $barang['id_barang']; ?>" class="btn btn-utama btn-kecil">Stok</a>
                                            <a href="edit.php?id=<?= (int) $barang['id_barang']; ?>" class="btn btn-sekunder btn-kecil">Edit</a>
                                            <form method="POST" action="hapus.php" class="form-hapus" data-nama="<?= bersih($barang['nama_barang']); ?>">
                                                <input type="hidden" name="id_barang" value="<?= (int) $barang['id_barang']; ?>">
                                                <button type="submit" class="btn btn-bahaya btn-kecil">Hapus</button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <span class="teks-redup">Hanya lihat</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>

    <footer class="footer">
        <div class="container">Sistem Manajemen Inventaris Barang &copy; <?= date('Y'); ?></div>
    </footer>

    <script src="../assets/js/script.js"></script>
</body>
</html>