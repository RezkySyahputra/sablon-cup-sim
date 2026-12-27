<?php
// [AI] prompt: "Buatkan halaman kelola data pelanggan (tambah, tampil, hapus) PHP native dengan PDO prepared statement dan validasi input"
// [AI] prompt: "Tambahkan fitur ubah data pelanggan (form terisi data lama, simpan perubahan, tombol batal) pada halaman pelanggan.php PHP native dengan PDO"
// Modul Data Master Pelanggan dan Produk - PIC: Muh Rezky Syahputra (23083000023)
require 'config/auth.php';
wajib_role(['admin', 'kasir']);
require 'config/koneksi.php';

$edit = null; // data pelanggan yang sedang diubah (null = form tambah)

// [AI] prompt (Tugas 10, BUG-04): "Penghapusan pelanggan memakai tautan GET (?hapus=ID) sehingga bisa dipicu hanya dengan membuka URL (rentan CSRF). Ubah menjadi form method POST dengan tombol Hapus dan konfirmasi, seperti modul pemasok, dan hapus penanganan GET."
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    $id_hapus = (int) ($_POST['id_pelanggan'] ?? 0);
    try {
        $pdo->prepare("DELETE FROM pelanggan WHERE id_pelanggan = ?")->execute([$id_hapus]);
        $pesan = "Pelanggan berhasil dihapus.";
    } catch (PDOException $e) {
        $pesan = "Pelanggan tidak bisa dihapus karena sudah pernah dipakai di pesanan. Hapus/ubah pesanan terkait terlebih dahulu jika tetap ingin menghapusnya.";
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id_pelanggan'] ?? 0);
    $nama = trim($_POST['nama']);
    $no_hp = trim($_POST['no_hp']);
    if ($nama === '') {
        $pesan = "Nama pelanggan wajib diisi.";
        if ($id > 0) {
            $edit = ['id_pelanggan' => $id, 'nama' => $nama, 'no_hp' => $no_hp];
        }
    } elseif ($id > 0) {
        // Ubah data pelanggan yang sudah ada
        $pdo->prepare("UPDATE pelanggan SET nama = ?, no_hp = ? WHERE id_pelanggan = ?")->execute([$nama, $no_hp, $id]);
        $pesan = "Data pelanggan berhasil diubah.";
    } else {
        $pdo->prepare("INSERT INTO pelanggan (nama, no_hp) VALUES (?, ?)")->execute([$nama, $no_hp]);
        $pesan = "Pelanggan berhasil ditambahkan.";
    }
}

// Buka form ubah: ?ubah=ID
if ($edit === null && isset($_GET['ubah'])) {
    $stmt = $pdo->prepare("SELECT * FROM pelanggan WHERE id_pelanggan = ?");
    $stmt->execute([(int) $_GET['ubah']]);
    $edit = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($edit === null) {
        $pesan = "Pelanggan yang akan diubah tidak ditemukan.";
    }
}

$daftar = $pdo->query("SELECT * FROM pelanggan ORDER BY nama")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Kelola Pelanggan</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="container">
    <h2>Kelola Pelanggan</h2>
    <a href="index.php">&larr; Kembali ke dashboard</a>

    <?php if (!empty($pesan)): ?><p class="pesan"><?= htmlspecialchars($pesan) ?></p><?php endif; ?>

    <table>
        <tr><th>Nama</th><th>No. HP</th><th>Aksi</th></tr>
        <?php foreach ($daftar as $d): ?>
        <tr>
            <td><?= htmlspecialchars($d['nama']) ?></td>
            <td><?= htmlspecialchars($d['no_hp']) ?></td>
            <td>
                <a href="?ubah=<?= $d['id_pelanggan'] ?>">Ubah</a> |
                <form method="post" style="display:inline; margin:0;" onsubmit="return confirm('Yakin hapus pelanggan ini?');">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id_pelanggan" value="<?= (int) $d['id_pelanggan'] ?>">
                    <button type="submit" class="btn-hapus">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>

    <h3><?= $edit ? 'Ubah Pelanggan' : 'Tambah Pelanggan' ?></h3>
    <form method="post">
        <?php if ($edit): ?><input type="hidden" name="id_pelanggan" value="<?= (int) $edit['id_pelanggan'] ?>"><?php endif; ?>
        <input type="text" name="nama" placeholder="Nama pelanggan" value="<?= htmlspecialchars($edit['nama'] ?? '') ?>" required>
        <input type="text" name="no_hp" placeholder="No. HP" value="<?= htmlspecialchars($edit['no_hp'] ?? '') ?>">
        <button type="submit"><?= $edit ? 'Simpan Perubahan' : 'Simpan' ?></button>
        <?php if ($edit): ?><a href="pelanggan.php">Batal</a><?php endif; ?>
    </form>
</div>
</body>
</html>
