<?php
require_once '../config/koneksi.php';
cek_login();

$daftar_kategori = $pdo->query('SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC')->fetchAll();

$daftar_error  = [];
$kode_barang   = '';
$nama_barang   = '';
$id_kategori   = '';
$stok          = '0';
$stok_minimum  = '5';
$satuan        = 'Unit';
$lokasi_simpan = '';
$deskripsi     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode_barang   = strtoupper(trim($_POST['kode_barang'] ?? ''));
    $nama_barang   = trim($_POST['nama_barang'] ?? '');
    $id_kategori   = (int) ($_POST['id_kategori'] ?? 0);
    $stok_input    = trim($_POST['stok'] ?? '0');
    $min_input     = trim($_POST['stok_minimum'] ?? '5');
    $satuan        = trim($_POST['satuan'] ?? 'Unit');
    $lokasi_simpan = trim($_POST['lokasi_simpan'] ?? '');
    $deskripsi     = trim($_POST['deskripsi'] ?? '');
    $stok          = $stok_input;
    $stok_minimum  = $min_input;

    if ($kode_barang === '') {
        $daftar_error[] = 'Kode barang wajib diisi.';
    } else {
        $cek_kode = $pdo->prepare('SELECT id_barang FROM barang WHERE kode_barang = ? LIMIT 1');
        $cek_kode->execute([$kode_barang]);
        if ($cek_kode->fetch()) {
            $daftar_error[] = 'Kode barang sudah digunakan, silakan pakai kode lain.';
        }
    }

    if ($nama_barang === '') {
        $daftar_error[] = 'Nama barang wajib diisi.';
    }

    $cek_kat = $pdo->prepare('SELECT id_kategori FROM kategori WHERE id_kategori = ? LIMIT 1');
    $cek_kat->execute([$id_kategori]);
    if (!$cek_kat->fetch()) {
        $daftar_error[] = 'Pilih kategori barang yang valid.';
    }

    if (!ctype_digit($stok_input)) {
        $daftar_error[] = 'Stok awal harus berupa bilangan bulat 0 atau lebih.';
    }
    if (!ctype_digit($min_input)) {
        $daftar_error[] = 'Stok minimum harus berupa bilangan bulat 0 atau lebih.';
    }

    if ($satuan === '') {
        $daftar_error[] = 'Satuan barang wajib diisi (contoh: Unit, Pcs, Rim).';
    }

    $stok_db = (int) $stok_input;
    $stok_min_db = (int) $min_input;
    $status_otomatis = hitung_status_barang($stok_db, $stok_min_db);

    $nama_foto = null;
    if (empty($daftar_error)) {
        $hasil_upload = upload_foto($_FILES['foto'] ?? null);
        if (!$hasil_upload['status']) {
            $daftar_error[] = $hasil_upload['pesan'];
        } else {
            $nama_foto = $hasil_upload['nama_file'];
        }
    }

    if (empty($daftar_error)) {
        try {
            // Transaksi agar insert barang dan riwayat stok awal selalu sinkron
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO barang (kode_barang, id_kategori, id_pengguna, nama_barang, stok, stok_minimum, satuan, lokasi_simpan, status, deskripsi, foto)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $kode_barang,
                $id_kategori,
                $_SESSION['id_pengguna'],
                $nama_barang,
                $stok_db,
                $stok_min_db,
                $satuan,
                $lokasi_simpan !== '' ? $lokasi_simpan : null,
                $status_otomatis,
                $deskripsi !== '' ? $deskripsi : null,
                $nama_foto,
            ]);

            $id_barang_baru = (int) $pdo->lastInsertId();

            if ($stok_db > 0) {
                $riwayat = $pdo->prepare(
                    'INSERT INTO riwayat_stok (id_barang, id_pengguna, jenis, jumlah, stok_sebelum, stok_sesudah, keterangan)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $riwayat->execute([
                    $id_barang_baru,
                    $_SESSION['id_pengguna'],
                    'Masuk',
                    $stok_db,
                    0,
                    $stok_db,
                    'Stok awal saat barang ditambahkan',
                ]);
            }

            $pdo->commit();

            $_SESSION['pesan_sukses'] = 'Barang "' . $nama_barang . '" berhasil ditambahkan dengan status ' . $status_otomatis . '.';
            header('Location: dashboard.php');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            hapus_file_foto($nama_foto);
            $daftar_error[] = 'Data barang gagal disimpan ke database.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Barang - Inventaris Barang</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header class="navbar">
        <div class="container navbar-isi">
            <a href="../index.php" class="logo">Inventaris Barang</a>
            <nav class="menu-nav">
                <a href="dashboard.php" class="btn btn-outline-terang btn-kecil">Dashboard</a>
                <a href="../auth/logout.php" class="btn btn-terang btn-kecil">Logout</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <section class="kepala-halaman">
            <h1>Tambah Barang Baru</h1>
        </section>

        <section class="kartu-form">
            <?php if (!empty($daftar_error)): ?>
                <div class="alert alert-error">
                    <ul>
                        <?php foreach ($daftar_error as $err): ?>
                            <li><?= bersih($err); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="tambah.php" enctype="multipart/form-data">
                <div class="baris-dua">
                    <div class="grup-input">
                        <label for="kode_barang">Kode Barang *</label>
                        <input type="text" id="kode_barang" name="kode_barang" placeholder="Contoh: BRG-007" value="<?= bersih($kode_barang); ?>" required>
                    </div>
                    <div class="grup-input">
                        <label for="id_kategori">Kategori *</label>
                        <select id="id_kategori" name="id_kategori" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($daftar_kategori as $kat): ?>
                                <option value="<?= (int) $kat['id_kategori']; ?>" <?= (int) $id_kategori === (int) $kat['id_kategori'] ? 'selected' : ''; ?>>
                                    <?= bersih($kat['nama_kategori']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="grup-input">
                    <label for="nama_barang">Nama Barang *</label>
                    <input type="text" id="nama_barang" name="nama_barang" value="<?= bersih($nama_barang); ?>" required>
                </div>

                <div class="baris-tiga">
                    <div class="grup-input">
                        <label for="stok">Stok Awal *</label>
                        <input type="number" id="stok" name="stok" min="0" value="<?= bersih($stok); ?>" required>
                    </div>
                    <div class="grup-input">
                        <label for="stok_minimum">Batas Stok Minimum *</label>
                        <input type="number" id="stok_minimum" name="stok_minimum" min="0" value="<?= bersih($stok_minimum); ?>" required>
                    </div>
                    <div class="grup-input">
                        <label for="satuan">Satuan *</label>
                        <input type="text" id="satuan" name="satuan" placeholder="Unit / Pcs / Rim" value="<?= bersih($satuan); ?>" required>
                    </div>
                </div>

                <p class="teks-redup" style="margin-bottom: 14px;">
                    Status ketersediaan dihitung otomatis: <strong>Habis</strong> (stok 0), <strong>Menipis</strong> (stok kurang dari atau sama dengan batas minimum), atau <strong>Tersedia</strong>.
                </p>

                <div class="grup-input">
                    <label for="lokasi_simpan">Lokasi Penyimpanan</label>
                    <input type="text" id="lokasi_simpan" name="lokasi_simpan" placeholder="Contoh: Rak Gudang A2" value="<?= bersih($lokasi_simpan); ?>">
                </div>

                <div class="grup-input">
                    <label for="deskripsi">Deskripsi Singkat</label>
                    <textarea id="deskripsi" name="deskripsi" rows="3"><?= bersih($deskripsi); ?></textarea>
                </div>

                <div class="grup-input">
                    <label for="foto">Foto Barang (JPG/PNG/WEBP, maks. 2 MB)</label>
                    <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png,.webp">
                    <img id="preview-gambar" class="preview-gambar" alt="Pratinjau foto baru">
                </div>

                <div class="tombol-form">
                    <button type="submit" class="btn btn-utama">Simpan Barang</button>
                    <a href="dashboard.php" class="btn btn-sekunder">Batal</a>
                </div>
            </form>
        </section>
    </main>

    <footer class="footer">
        <div class="container">Sistem Manajemen Inventaris Barang &copy; <?= date('Y'); ?></div>
    </footer>

    <script src="../assets/js/script.js"></script>
</body>
</html>