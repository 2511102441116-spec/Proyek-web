<?php
require_once '../config/koneksi.php';

if (isset($_SESSION['id_pengguna'])) {
    header('Location: ../pages/dashboard.php');
    exit;
}

$daftar_error = [];
$sukses = '';
$nama_lengkap = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';

    if ($nama_lengkap === '') {
        $daftar_error[] = 'Nama lengkap wajib diisi.';
    }

    if ($username === '') {
        $daftar_error[] = 'Username wajib diisi.';
    } elseif (strlen($username) < 4 || !preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $daftar_error[] = 'Username minimal 4 karakter (huruf, angka, atau garis bawah).';
    }

    if (strlen($password) < 6) {
        $daftar_error[] = 'Password minimal 6 karakter.';
    }

    if ($password !== $konfirmasi) {
        $daftar_error[] = 'Konfirmasi password tidak sama.';
    }

    if (empty($daftar_error)) {
        $cek = $pdo->prepare('SELECT id_pengguna FROM pengguna WHERE username = ? LIMIT 1');
        $cek->execute([$username]);
        if ($cek->fetch()) {
            $daftar_error[] = 'Username sudah dipakai, silakan pilih username lain.';
        }
    }

    if (empty($daftar_error)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $simpan = $pdo->prepare(
            'INSERT INTO pengguna (nama_lengkap, username, password, role) VALUES (?, ?, ?, ?)'
        );
        $simpan->execute([$nama_lengkap, $username, $password_hash, 'user']);

        $sukses = 'Registrasi berhasil. Silakan login menggunakan akun barumu.';
        $nama_lengkap = '';
        $username = '';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Inventaris Barang</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header class="navbar">
        <div class="container navbar-isi">
            <a href="../index.php" class="logo">Inventaris Barang</a>
            <nav class="menu-nav">
                <a href="../index.php" class="btn btn-outline-terang btn-kecil">Katalog</a>
                <a href="login.php" class="btn btn-terang btn-kecil">Login</a>
            </nav>
        </div>
    </header>

    <main class="container halaman-auth">
        <section class="kartu-auth">
            <h1>Daftar Akun</h1>
            <p class="subjudul-auth">Buat akun petugas untuk mendata barang dan mutasi stok.</p>

            <?php if (!empty($daftar_error)): ?>
                <div class="alert alert-error">
                    <ul>
                        <?php foreach ($daftar_error as $err): ?>
                            <li><?= bersih($err); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($sukses !== ''): ?>
                <div class="alert alert-sukses">
                    <?= bersih($sukses); ?> <a href="login.php"><strong>Login di sini</strong></a>.
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php">
                <div class="grup-input">
                    <label for="nama_lengkap">Nama Lengkap</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?= bersih($nama_lengkap); ?>" required>
                </div>

                <div class="grup-input">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?= bersih($username); ?>" required>
                </div>

                <div class="grup-input">
                    <label for="password">Password (minimal 6 karakter)</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <div class="grup-input">
                    <label for="konfirmasi_password">Konfirmasi Password</label>
                    <input type="password" id="konfirmasi_password" name="konfirmasi_password" required>
                </div>

                <button type="submit" class="btn btn-utama btn-penuh">Daftar</button>
            </form>

            <p class="tautan-bawah">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
        </section>
    </main>

    <footer class="footer">
        <div class="container">Sistem Manajemen Inventaris Barang &copy; <?= date('Y'); ?></div>
    </footer>
</body>
</html>