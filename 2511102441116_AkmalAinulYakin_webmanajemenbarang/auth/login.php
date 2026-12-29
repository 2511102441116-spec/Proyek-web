<?php
require_once '../config/koneksi.php';

if (isset($_SESSION['id_pengguna'])) {
    header('Location: ../pages/dashboard.php');
    exit;
}

$error = '';
$info = '';
$username = '';

if (($_GET['pesan'] ?? '') === 'logout') {
    $info = 'Anda telah berhasil logout.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id_pengguna, nama_lengkap, username, password, role
             FROM pengguna
             WHERE username = ?
             LIMIT 1'
        );
        $stmt->execute([$username]);
        $pengguna = $stmt->fetch();

        if ($pengguna && password_verify($password, $pengguna['password'])) {
            session_regenerate_id(true);
            $_SESSION['id_pengguna']  = $pengguna['id_pengguna'];
            $_SESSION['nama_lengkap'] = $pengguna['nama_lengkap'];
            $_SESSION['username']     = $pengguna['username'];
            $_SESSION['role']         = $pengguna['role'];

            header('Location: ../pages/dashboard.php');
            exit;
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Inventaris Barang</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header class="navbar">
        <div class="container navbar-isi">
            <a href="../index.php" class="logo">Inventaris Barang</a>
            <nav class="menu-nav">
                <a href="../index.php" class="btn btn-outline-terang btn-kecil">Katalog</a>
                <a href="register.php" class="btn btn-terang btn-kecil">Daftar</a>
            </nav>
        </div>
    </header>

    <main class="container halaman-auth">
        <section class="kartu-auth">
            <h1>Login</h1>
            <p class="subjudul-auth">Masuk untuk mengelola inventaris dan mencatat stok.</p>

            <?php if ($info !== ''): ?>
                <div class="alert alert-info"><?= bersih($info); ?></div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?= bersih($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="grup-input">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?= bersih($username); ?>" required>
                </div>

                <div class="grup-input">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <button type="submit" class="btn btn-utama btn-penuh">Masuk</button>
            </form>

            <p class="tautan-bawah">Belum punya akun? <a href="register.php">Daftar di sini</a></p>
        </section>
    </main>

    <footer class="footer">
        <div class="container">Sistem Manajemen Inventaris Barang &copy; <?= date('Y'); ?></div>
    </footer>
</body>
</html>