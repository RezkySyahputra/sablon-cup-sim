<?php
// Modul Autentikasi dan Manajemen Peran - PIC: Dominicus Luis Filipe Saceira (23083000033)
// [AI] prompt: "Buatkan halaman kelola pengguna (tambah, tampil, ubah, hapus) PHP native dengan PDO, password_hash, dan pilihan role admin/kasir/produksi, hanya untuk admin"
require 'config/auth.php';
wajib_role(['admin']);
require 'config/koneksi.php';

$daftar_role = ['admin', 'kasir', 'produksi'];
$edit = null; // data pengguna yang sedang diubah (null = form tambah)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? 'simpan';

    if ($aksi === 'hapus') {
        // Hapus pengguna (lewat POST). Akun yang sedang dipakai tidak boleh dihapus.
        $id_hapus = (int) ($_POST['id_user'] ?? 0);
        if ($id_hapus === (int) $_SESSION['id_user']) {
            $pesan = "Akun yang sedang dipakai login tidak bisa dihapus.";
        } else {
            try {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id_user = ?");
                $stmt->execute([$id_hapus]);
                $pesan = $stmt->rowCount() > 0 ? "Pengguna berhasil dihapus." : "Pengguna tidak ditemukan.";
            } catch (PDOException $e) {
                $pesan = "Pengguna tidak bisa dihapus karena sudah mencatat pesanan.";
            }
        }
    } else {
        $id = (int) ($_POST['id_user'] ?? 0);
        $nama = trim($_POST['nama'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? '';

        if ($nama === '' || $username === '') {
            $pesan = "Nama dan username wajib diisi.";
        } elseif (!in_array($role, $daftar_role, true)) {
            $pesan = "Role tidak valid.";
        } elseif ($id === 0 && $password === '') {
            $pesan = "Password wajib diisi untuk pengguna baru.";
        } elseif ($password !== '' && strlen($password) < 6) {
            $pesan = "Password minimal 6 karakter.";
        } else {
            try {
                if ($id > 0) {
                    // Ubah pengguna; password hanya diganti kalau kolomnya diisi
                    if ($password !== '') {
                        $pdo->prepare("UPDATE users SET nama = ?, username = ?, role = ?, password = ? WHERE id_user = ?")
                            ->execute([$nama, $username, $role, password_hash($password, PASSWORD_DEFAULT), $id]);
                    } else {
                        $pdo->prepare("UPDATE users SET nama = ?, username = ?, role = ? WHERE id_user = ?")
                            ->execute([$nama, $username, $role, $id]);
                    }
                    $pesan = "Data pengguna berhasil diubah.";
                } else {
                    $pdo->prepare("INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, ?)")
                        ->execute([$nama, $username, password_hash($password, PASSWORD_DEFAULT), $role]);
                    $pesan = "Pengguna berhasil ditambahkan.";
                }
            } catch (PDOException $e) {
                // Kode 23000 = pelanggaran constraint (username sudah dipakai)
                $pesan = $e->getCode() === '23000' ? "Username sudah dipakai pengguna lain." : "Gagal menyimpan pengguna.";
                if ($id > 0) {
                    $edit = ['id_user' => $id, 'nama' => $nama, 'username' => $username, 'role' => $role];
                }
            }
            // Kalau gagal pada mode tambah, form dikosongkan
        }
        if ($edit === null && $id > 0 && isset($pesan) && strpos($pesan, 'berhasil') === false) {
            $edit = ['id_user' => $id, 'nama' => $nama, 'username' => $username, 'role' => $role];
        }
    }
}

// Buka form ubah: ?ubah=ID
if ($edit === null && isset($_GET['ubah'])) {
    $stmt = $pdo->prepare("SELECT id_user, nama, username, role FROM users WHERE id_user = ?");
    $stmt->execute([(int) $_GET['ubah']]);
    $edit = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($edit === null) {
        $pesan = "Pengguna yang akan diubah tidak ditemukan.";
    }
}

$daftar = $pdo->query("SELECT id_user, nama, username, role FROM users ORDER BY role, nama")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Kelola Pengguna</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="container">
    <h2>Kelola Pengguna</h2>
    <a href="index.php">&larr; Kembali ke dashboard</a>

    <?php if (!empty($pesan)): ?><p class="pesan"><?= htmlspecialchars($pesan) ?></p><?php endif; ?>

    <table>
        <tr><th>Nama</th><th>Username</th><th>Role</th><th>Aksi</th></tr>
        <?php foreach ($daftar as $d): ?>
        <tr>
            <td><?= htmlspecialchars($d['nama']) ?></td>
            <td><?= htmlspecialchars($d['username']) ?></td>
            <td><?= htmlspecialchars($d['role']) ?></td>
            <td style="display:flex; gap:8px; align-items:center;">
                <a href="?ubah=<?= $d['id_user'] ?>">Ubah</a> |
                <form method="post" style="display:inline; margin:0;" onsubmit="return confirm('Yakin hapus pengguna ini?');">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id_user" value="<?= $d['id_user'] ?>">
                    <button type="submit" class="btn-hapus">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>

    <h3><?= $edit ? 'Ubah Pengguna' : 'Tambah Pengguna' ?></h3>
    <form method="post">
        <?php if ($edit): ?><input type="hidden" name="id_user" value="<?= (int) $edit['id_user'] ?>"><?php endif; ?>
        <input type="text" name="nama" placeholder="Nama lengkap" value="<?= htmlspecialchars($edit['nama'] ?? '') ?>" required>
        <input type="text" name="username" placeholder="Username" value="<?= htmlspecialchars($edit['username'] ?? '') ?>" required>
        <input type="password" name="password" placeholder="<?= $edit ? 'Password baru (kosongkan jika tidak diganti)' : 'Password (min. 6 karakter)' ?>" <?= $edit ? '' : 'required' ?>>
        <select name="role" required>
            <?php foreach ($daftar_role as $r): ?>
                <option value="<?= $r ?>" <?= ($edit['role'] ?? '') === $r ? 'selected' : '' ?>><?= $r ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit"><?= $edit ? 'Simpan Perubahan' : 'Simpan' ?></button>
        <?php if ($edit): ?><a href="pengguna.php">Batal</a><?php endif; ?>
    </form>
</div>
</body>
</html>
