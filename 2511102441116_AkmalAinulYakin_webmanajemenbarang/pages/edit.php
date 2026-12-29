<?php
require_once '../config/koneksi.php';
cek_login();

$id_barang = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id_barang <= 0) {
    $_SESSION['pesan_error'] = 'ID barang tidak valid.';
    header('Location: dashboard.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM barang WHERE id_barang = ? LIMIT 1');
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
    $_SESSION['pesan_error'] = 'Anda tidak memiliki izin untuk mengedit barang ini.';
    header('Location: dashboard.php');
    exit;
}

$daftar_kategori = $pdo->query('SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC')->fetchAll();

$daftar_error  = [];
$kode_barang   = $barang['kode_barang'];
$nama_barang   = $barang['nama_barang'];
$id_kategori   = (int) $barang['id_kategori'];
$stok_minimum  = (string) $barang['stok_minimum'];
$satuan        = $barang['satuan'];
$lokasi_simpan = $barang['lokasi_simpan'] ?? '';
$deskripsi     = $barang['deskripsi'] ?? '';
$foto_lama     = $barang['foto'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode_barang   = strtoupper(trim($_POST['kode_barang'] ?? ''));
    $nama_barang   = trim($_POST['nama_barang'] ?? '');
    $id_kategori   = (int) ($_POST['id_kategori'] ?? 0);
    $min_input     = trim($_POST['stok_minimum'] ?? '0');
    $satuan        = trim($_POST['satuan'] ?? '');
    $lokasi_simpan = trim($_POST['lokasi_simpan'] ?? '');
    $deskripsi     = trim($_POST['deskripsi'] ?? '');
    $hapus_foto    = isset($_POST['hapus_foto']);
    $stok_minimum  = $min_input;

    if ($kode_barang === '') {
        $daftar_error[] = 'Kode barang wajib diisi.';
    } else {
        $cek_kode = $pdo->prepare('SELECT id_barang FROM barang WHERE kode_barang = ? AND id_barang != ? LIMIT 1');
        $cek_kode->execute([$kode_barang, $id_barang]);
        if ($cek_kode->fetch()) {
            $daftar_error[] = 'Kode barang sudah dipakai oleh data lain.';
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

    if (!ctype_digit($min_input)) {
        $daftar_error[] = 'Batas stok minimum harus berupa bilangan bulat 0 atau lebih.';
    }

    if ($satuan === '') {
        $daftar_error[] = 'Satuan barang wajib diisi.';
    }

    $stok_min_db = (int) $min_input;
    $status_baru = hitung_status_barang($barang['stok'], $stok_min_db);

    $foto_baru_terunggah = null;
    $foto_simpan = $foto_lama;

    if (empty($daftar_error)) {
        $hasil_upload = upload_foto($_FILES['foto'] ?? null);
        if (!$hasil_upload['status']) {
            $daftar_error[] = $hasil_upload['pesan'];
        } elseif ($hasil_upload['nama_file'] !== null) {
            $foto_baru_terunggah = $hasil_upload['nama_file'];
            $foto_simpan = $foto_baru_terunggah;
        } elseif ($hapus_foto) {
            $foto_simpan = null;
        }
    }

    if (empty($daftar_error)) {
        try {
            $update = $pdo->prepare(
                'UPDATE barang
                 SET kode_barang = ?, id_kategori = ?, nama_barang = ?, stok_minimum = ?,
                     satuan = ?, lokasi_simpan = ?, status = ?, deskripsi = ?, foto = ?
                 WHERE id_barang = ?'
            );
            $update->execute([
                $kode_barang,
                $id_kategori,
                $nama_barang,
                $stok_min_db,
                $satuan,
                $lokasi_simpan !== '' ? $lokasi_simpan : null,
                $status_baru,
                $deskripsi !== '' ? $deskripsi : null,
                $foto_simpan,
                $id_barang,
            ]);

            if ($foto_lama && ($foto_baru_terunggah !== null || $hapus_foto)) {
                hapus_file_foto($foto_lama);
            }

            $_SESSION['pesan_sukses'] = 'Perubahan data "' . $nama_barang . '" berhasil disimpan.';
            header('Location: dashboard.php');
            exit;
        } catch (PDOException $e) {
            hapus_file_foto($foto_baru_terunggah);
            $daftar_error[] = 'Perubahan gagal disimpan ke database.';
        }
    }
}

$ada_foto_lama = !empty($foto_lama) && is_file(__DIR__ . '/../assets/uploads/' . basename($foto_lama));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Barang - Inventaris Barang</title>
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
            <h1>Edit Data Barang</h1>
        </section>

        <section class="kartu-form">
            <div class="kotak-info-stok">
                Stok saat ini: <strong><?= (int) $barang['stok']; ?> <?= bersih($barang['satuan']); ?></strong>
                &mdash; Status: <strong><?= bersih($barang['status']); ?></strong>.
                Untuk menambah atau mengurangi jumlah stok agar tercatat di riwayat, gunakan
                <a href="stok.php?id=<?= (int) $id_barang; ?>"><strong>Halaman Stok Masuk/Keluar</strong></a>.
            </div>

            <?php if (!empty($daftar_error)): ?>
                <div class="alert alert-error">
                    <ul>
                        <?php foreach ($daftar_error as $err): ?>
                            <li><?= bersih($err); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="edit.php?id=<?= (int) $id_barang; ?>" enctype="multipart/form-data">
                <div class="baris-dua">
                    <div class="grup-input">
                        <label for="kode_barang">Kode Barang *</label>
                        <input type="text" id="kode_barang" name="kode_barang" value="<?= bersih($kode_barang); ?>" required>
                    </div>
                    <div class="grup-input">
                        <label for="id_kategori">Kategori *</label>
                        <select id="id_kategori" name="id_kategori" required>
                            <?php foreach ($daftar_kategori as $kat): ?>
                                <option value="<?= (int) $kat['id_kategori']; ?>" <?= $id_kategori === (int) $kat['id_kategori'] ? 'selected' : ''; ?>>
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

                <div class="baris-dua">
                    <div class="grup-input">
                        <label for="stok_minimum">Batas Stok Minimum *</label>
                        <input type="number" id="stok_minimum" name="stok_minimum" min="0" value="<?= bersih($stok_minimum); ?>" required>
                    </div>
                    <div class="grup-input">
                        <label for="satuan">Satuan *</label>
                        <input type="text" id="satuan" name="satuan" value="<?= bersih($satuan); ?>" required>
                    </div>
                </div>

                <div class="grup-input">
                    <label for="lokasi_simpan">Lokasi Penyimpanan</label>
                    <input type="text" id="lokasi_simpan" name="lokasi_simpan" value="<?= bersih($lokasi_simpan); ?>">
                </div>

                <div class="grup-input">
                    <label for="deskripsi">Deskripsi Singkat</label>
                    <textarea id="deskripsi" name="deskripsi" rows="3"><?= bersih($deskripsi); ?></textarea>
                </div>

                <div class="grup-input">
                    <label for="foto">Ganti Foto Barang (opsional, maks. 2 MB)</label>
                    <?php if ($ada_foto_lama): ?>
                        <img src="../assets/uploads/<?= bersih(basename($foto_lama)); ?>" alt="Foto saat ini" class="foto-saat-ini">
                        <label class="checkbox-label">
                            <input type="checkbox" name="hapus_foto" value="1">
                            Hapus foto saat ini tanpa mengganti gambar baru
                        </label>
                    <?php endif; ?>
                    <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png,.webp" style="margin-top: 8px;">
                    <img id="preview-gambar" class="preview-gambar" alt="Pratinjau foto baru">
                </div>

                <div class="tombol-form">
                    <button type="submit" class="btn btn-utama">Simpan Perubahan</button>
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