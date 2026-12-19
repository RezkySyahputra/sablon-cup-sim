<?php
// Modul Autentikasi dan Manajemen Peran - PIC: Dominicus Luis Filipe Saceira (23083000033)
// [AI] prompt: "Buat halaman login PHP PDO dengan password_verify, pesan gagal generik, validasi isian di server, isian username tetap tampil saat gagal, dan session_regenerate_id."
// [AI] prompt: "Perbarui login agar memakai helper mulai_sesi() dari config/auth.php, menampilkan pesan sesi berakhir, dan tetap menjalankan password_verify walau username tidak ditemukan."
require 'config/koneksi.php';
require 'config/auth.php';

if (isset($_SESSION['id_user'])) {
    header('Location: index.php');
    exit;
}

$pesan = '';
$username = '';
if (isset($_GET['timeout'])) {
    $pesan = 'Sesi Anda berakhir karena tidak aktif. Silakan login kembali.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validasi isian (pesan spesifik)
    if ($username === '' || $password === '') {
        $pesan = 'Username dan password wajib diisi.';
    } elseif (mb_strlen($username) > 50 || mb_strlen($password) > 100) {
        $pesan = 'Username maksimal 50 karakter dan password maksimal 100 karakter.';
    } else {
        $stmt = $pdo->prepare('SELECT id_user, nama, password, role FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // Hash pembanding tetap diperiksa walau user tidak ada, agar waktu respons sama
        $hash = $user['password'] ?? '$2y$10$usesomesillystringforsalt1uYqXJf0kq3Q9QG8e9oWc8m2m1qk3gC';
        $benar = password_verify($password, $hash);

        if ($user && $benar) {
            mulai_sesi($user);
            header('Location: index.php');
            exit;
        }
        // Pesan generik: tidak membocorkan mana yang salah
        $pesan = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container" style="max-width:400px; margin-top:80px;">
    <h2>Login</h2>
    <p>Sistem Informasi Manajemen Pesanan Sablon Plastik Cup Kertas</p>

    <?php if ($pesan !== ''): ?>
        <p class="pesan pesan-error"><?= htmlspecialchars($pesan) ?></p>
    <?php endif; ?>

    <form method="post" autocomplete="off">
        <input type="text" name="username" placeholder="Username" maxlength="50" required style="width:100%" value="<?= htmlspecialchars($username) ?>">
        <input type="password" name="password" placeholder="Password" maxlength="100" required style="width:100%">
        <button type="submit" style="width:100%">Masuk</button>
    </form>
</div>
</body>
</html>
