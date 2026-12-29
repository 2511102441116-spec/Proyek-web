<?php
require_once '../config/koneksi.php';
cek_login();

$adalah_admin = ($_SESSION['role'] ?? '') === 'admin';
$id_login     = (int) $_SESSION['id_pengguna'];

$pesan_sukses = $_SESSION['pesan_sukses'] ?? '';
$pesan_error  = $_SESSION['pesan_error'] ?? '';
unset($_SESSION['pesan_sukses'], $_SESSION['pesan_error']);

$id_terpilih  = isset($_GET['id']) && $_GET['id'] !== '' ? (int) $_GET['id'] : 0;
$jenis_filter = $_GET['jenis'] ?? '';
if (!in_array($jenis_filter, ['Masuk', 'Keluar'], true)) {
    $jenis_filter = '';
}

// Dropdown barang hanya menampilkan barang yang boleh dikelola pengguna
if ($adalah_admin) {
    $daftar_barang = $pdo->query(
        'SELECT id_barang, kode_barang, nama_barang, stok, satuan, status
         FROM barang
         ORDER BY nama_barang ASC'
    )->fetchAll();
} else {
    $stmt_brg = $pdo->prepare(
        'SELECT id_barang, kode_barang, nama_barang, stok, satuan, status
         FROM barang
         WHERE id_pengguna = ?
         ORDER BY nama_barang ASC'
    );
    $stmt_brg->execute([$id_login]);
    $daftar_barang = $stmt_brg->fetchAll();
}

$daftar_error = [];
$jenis_form   = 'Masuk';
$jumlah_form  = '';
$keterangan   = '';

// Proses pencatatan stok masuk atau stok keluar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_barang_post = (int) ($_POST['id_barang'] ?? 0);
    $jenis_form     = $_POST['jenis'] ?? 'Masuk';
    $jumlah_input   = trim($_POST['jumlah'] ?? '');
    $keterangan     = trim($_POST['keterangan'] ?? '');
    $id_terpilih    = $id_barang_post;
    $jumlah_form    = $jumlah_input;

    if ($id_barang_post <= 0) {
        $daftar_error[] = 'Pilih barang terlebih dahulu.';
    }
    if (!in_array($jenis_form, ['Masuk', 'Keluar'], true)) {
        $daftar_error[] = 'Jenis transaksi harus Masuk atau Keluar.';
    }
    if (!ctype_digit($jumlah_input) || (int) $jumlah_input <= 0) {
        $daftar_error[] = 'Jumlah harus berupa bilangan bulat lebih dari 0.';
    }

    if (empty($daftar_error)) {
        $jumlah = (int) $jumlah_input;

        try {
            $pdo->beginTransaction();

            // Kunci baris barang sementara agar stok akurat
            $stmt_cek = $pdo->prepare(
                'SELECT id_barang, id_pengguna, nama_barang, stok, stok_minimum, satuan
                 FROM barang
                 WHERE id_barang = ?
                 LIMIT 1
                 FOR UPDATE'
            );
            $stmt_cek->execute([$id_barang_post]);
            $barang = $stmt_cek->fetch();

            if (!$barang) {
                $pdo->rollBack();
                $daftar_error[] = 'Data barang tidak ditemukan.';
            } elseif (!$adalah_admin && (int) ($barang['id_pengguna'] ?? 0) !== $id_login) {
                $pdo->rollBack();
                $daftar_error[] = 'Anda tidak memiliki izin mengubah stok barang ini.';
            } else {
                $stok_sebelum = (int) $barang['stok'];

                if ($jenis_form === 'Keluar' && $jumlah > $stok_sebelum) {
                    $pdo->rollBack();
                    $daftar_error[] = 'Stok keluar melebihi jumlah tersedia (' . $stok_sebelum . ' ' . $barang['satuan'] . ').';
                } else {
                    $stok_sesudah = ($jenis_form === 'Masuk')
                        ? $stok_sebelum + $jumlah
                        : $stok_sebelum - $jumlah;

                    $status_baru = hitung_status_barang($stok_sesudah, $barang['stok_minimum']);

                    // Update stok dan status ketersediaan barang
                    $upd = $pdo->prepare('UPDATE barang SET stok = ?, status = ? WHERE id_barang = ?');
                    $upd->execute([$stok_sesudah, $status_baru, $id_barang_post]);

                    // Simpan catatan ke tabel riwayat_stok
                    $ins = $pdo->prepare(
                        'INSERT INTO riwayat_stok (id_barang, id_pengguna, jenis, jumlah, stok_sebelum, stok_sesudah, keterangan)
                         VALUES (?, ?, ?, ?, ?, ?, ?)'
                    );
                    $ins->execute([
                        $id_barang_post,
                        $id_login,
                        $jenis_form,
                        $jumlah,
                        $stok_sebelum,
                        $stok_sesudah,
                        $keterangan !== '' ? $keterangan : null,
                    ]);

                    $pdo->commit();

                    $_SESSION['pesan_sukses'] = 'Stok ' . $jenis_form . ' sebanyak ' . $jumlah . ' ' . $barang['satuan'] .
                        ' untuk "' . $barang['nama_barang'] . '" berhasil dicatat. Stok kini: ' . $stok_sesudah . ' (' . $status_baru . ').';
                    header('Location: stok.php?id=' . $id_barang_post);
                    exit;
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $daftar_error[] = 'Transaksi stok gagal disimpan ke database.';
        }
    }
}

// Ambil riwayat mutasi stok terbaru (maksimal 50 baris terakhir)
$sql_riwayat = 'SELECT r.id_riwayat, r.jenis, r.jumlah, r.stok_sebelum, r.stok_sesudah,
                       r.keterangan, r.tanggal,
                       b.kode_barang, b.nama_barang, b.satuan,
                       p.nama_lengkap AS nama_petugas
                FROM riwayat_stok r
                INNER JOIN barang b ON r.id_barang = b.id_barang
                LEFT JOIN pengguna p ON r.id_pengguna = p.id_pengguna
                WHERE 1=1';
$params_riwayat = [];

if (!$adalah_admin) {
    $sql_riwayat .= ' AND b.id_pengguna = ?';
    $params_riwayat[] = $id_login;
}

if ($id_terpilih > 0) {
    $sql_riwayat .= ' AND r.id_barang = ?';
    $params_riwayat[] = $id_terpilih;
}

if ($jenis_filter !== '') {
    $sql_riwayat .= ' AND r.jenis = ?';
    $params_riwayat[] = $jenis_filter;
}

$sql_riwayat .= ' ORDER BY r.tanggal DESC, r.id_riwayat DESC LIMIT 50';

$stmt_riwayat = $pdo->prepare($sql_riwayat);
$stmt_riwayat->execute($params_riwayat);
$daftar_riwayat = $stmt_riwayat->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stok Masuk/Keluar - Inventaris Barang</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header class="navbar">
        <div class="container navbar-isi">
            <a href="../index.php" class="logo">Inventaris Barang</a>
            <nav class="menu-nav">
                <a href="dashboard.php" class="btn btn-outline-terang btn-kecil">Dashboard</a>
                <a href="../index.php" class="btn btn-outline-terang btn-kecil">Katalog</a>
                <a href="../auth/logout.php" class="btn btn-terang btn-kecil">Logout</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <section class="kepala-halaman">
            <h1>Pencatatan Stok Masuk &amp; Keluar</h1>
            <a href="dashboard.php" class="btn btn-sekunder">Kembali ke Dashboard</a>
        </section>

        <?php if ($pesan_sukses !== ''): ?>
            <div class="alert alert-sukses"><?= bersih($pesan_sukses); ?></div>
        <?php endif; ?>

        <?php if ($pesan_error !== ''): ?>
            <div class="alert alert-error"><?= bersih($pesan_error); ?></div>
        <?php endif; ?>

        <section class="kartu-form kartu-form-lebar">
            <h2 class="judul-seksi">Catat Transaksi Stok Baru</h2>

            <?php if (empty($daftar_barang)): ?>
                <div class="alert alert-info">
                    Belum ada barang yang dapat Anda kelola. Tambahkan barang terlebih dahulu di menu
                    <a href="tambah.php"><strong>Tambah Barang</strong></a>.
                </div>
            <?php else: ?>
                <?php if (!empty($daftar_error)): ?>
                    <div class="alert alert-error">
                        <ul>
                            <?php foreach ($daftar_error as $err): ?>
                                <li><?= bersih($err); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="stok.php">
                    <div class="baris-tiga">
                        <div class="grup-input">
                            <label for="id_barang">Pilih Barang *</label>
                            <select id="id_barang" name="id_barang" required>
                                <option value="">-- Pilih Barang --</option>
                                <?php foreach ($daftar_barang as $item): ?>
                                    <option value="<?= (int) $item['id_barang']; ?>" <?= $id_terpilih === (int) $item['id_barang'] ? 'selected' : ''; ?>>
                                        <?= bersih($item['kode_barang']); ?> - <?= bersih($item['nama_barang']); ?> (Stok: <?= (int) $item['stok']; ?> <?= bersih($item['satuan']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="grup-input">
                            <label for="jenis">Jenis Transaksi *</label>
                            <select id="jenis" name="jenis" required>
                                <option value="Masuk" <?= $jenis_form === 'Masuk' ? 'selected' : ''; ?>>Stok Masuk (+)</option>
                                <option value="Keluar" <?= $jenis_form === 'Keluar' ? 'selected' : ''; ?>>Stok Keluar (-)</option>
                            </select>
                        </div>

                        <div class="grup-input">
                            <label for="jumlah">Jumlah *</label>
                            <input type="number" id="jumlah" name="jumlah" min="1" value="<?= bersih($jumlah_form); ?>" required>
                        </div>
                    </div>

                    <div class="grup-input">
                        <label for="keterangan">Keterangan / Alasan</label>
                        <input type="text" id="keterangan" name="keterangan" maxlength="255" placeholder="Contoh: Pembelian baru / restock" value="<?= bersih($keterangan); ?>">
                    </div>

                    <button type="submit" class="btn btn-utama">Simpan Transaksi Stok</button>
                </form>
            <?php endif; ?>
        </section>

        <section class="bagian-tabel">
            <div class="kepala-halaman" style="margin-bottom: 12px;">
                <h2 class="judul-seksi" style="margin-bottom: 0;">Riwayat Mutasi Stok (50 Terbaru)</h2>
            </div>

            <div class="bar-filter" style="margin-bottom: 14px;">
                <form method="GET" action="stok.php" class="form-filter">
                    <select name="id">
                        <option value="">Semua Barang</option>
                        <?php foreach ($daftar_barang as $item): ?>
                            <option value="<?= (int) $item['id_barang']; ?>" <?= $id_terpilih === (int) $item['id_barang'] ? 'selected' : ''; ?>>
                                <?= bersih($item['kode_barang']); ?> - <?= bersih($item['nama_barang']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="jenis">
                        <option value="">Semua Jenis</option>
                        <option value="Masuk" <?= $jenis_filter === 'Masuk' ? 'selected' : ''; ?>>Stok Masuk</option>
                        <option value="Keluar" <?= $jenis_filter === 'Keluar' ? 'selected' : ''; ?>>Stok Keluar</option>
                    </select>
                    <button type="submit" class="btn btn-utama">Filter Riwayat</button>
                    <a href="stok.php" class="btn btn-sekunder">Reset</a>
                </form>
            </div>

            <div class="tabel-responsif">
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Barang</th>
                            <th>Jenis</th>
                            <th>Jumlah</th>
                            <th>Perubahan Stok</th>
                            <th>Keterangan</th>
                            <th>Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($daftar_riwayat)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center;">Belum ada riwayat transaksi stok.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftar_riwayat as $row): ?>
                                <?php
                                $kelas_jenis = $row['jenis'] === 'Masuk' ? 'badge-tersedia' : 'badge-habis';
                                $tanda = $row['jenis'] === 'Masuk' ? '+' : '-';
                                ?>
                                <tr>
                                    <td><?= bersih(date('d/m/Y H:i', strtotime($row['tanggal']))); ?></td>
                                    <td>
                                        <strong><?= bersih($row['nama_barang']); ?></strong><br>
                                        <span class="teks-redup"><?= bersih($row['kode_barang']); ?></span>
                                    </td>
                                    <td><span class="badge <?= bersih($kelas_jenis); ?>"><?= bersih($row['jenis']); ?></span></td>
                                    <td><strong><?= $tanda . (int) $row['jumlah']; ?></strong> <?= bersih($row['satuan']); ?></td>
                                    <td><?= (int) $row['stok_sebelum']; ?> &rarr; <strong><?= (int) $row['stok_sesudah']; ?></strong></td>
                                    <td><?= bersih($row['keterangan'] ?: '-'); ?></td>
                                    <td><?= bersih($row['nama_petugas'] ?: 'Data Awal'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="container">Sistem Manajemen Inventaris Barang &copy; <?= date('Y'); ?></div>
    </footer>

    <script src="../assets/js/script.js"></script>
</body>
</html>