<?php
// Modul Data Master Pelanggan dan Produk - PIC: Muh Rezky Syahputra (23083000023)
// [AI] prompt: "Buatkan halaman kelola data produk (tambah, tampil, hapus) PHP native dengan PDO prepared statement dan validasi input"
// [AI] prompt: "Tambahkan fitur ubah data produk (form terisi data lama, simpan perubahan, tombol batal) pada halaman produk.php PHP native dengan PDO"
require 'config/auth.php';
wajib_role(['admin', 'kasir']);
require 'config/koneksi.php';

$edit = null; // data produk yang sedang diubah (null = form tambah)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id_produk'] ?? 0);
    $nama_produk = trim($_POST['nama_produk']);
    $jenis = trim($_POST['jenis']);
    $harga = (int) $_POST['harga'];
    if ($nama_produk === '' || $harga <= 0) {
        $pesan = "Nama produk wajib diisi dan harga harus lebih dari 0.";
        if ($id > 0) {
            $edit = ['id_produk' => $id, 'nama_produk' => $nama_produk, 'jenis' => $jenis, 'harga' => $harga];
        }
    } elseif ($id > 0) {
        // Ubah data produk yang sudah ada
        $pdo->prepare("UPDATE produk SET nama_produk = ?, jenis = ?, harga = ? WHERE id_produk = ?")
            ->execute([$nama_produk, $jenis, $harga, $id]);
        $pesan = "Data produk berhasil diubah.";
    } else {
        $pdo->prepare("INSERT INTO produk (nama_produk, jenis, harga) VALUES (?, ?, ?)")
            ->execute([$nama_produk, $jenis, $harga]);
        $pesan = "Produk berhasil ditambahkan.";
    }
}

// Buka form ubah: ?ubah=ID
if ($edit === null && isset($_GET['ubah'])) {
    $stmt = $pdo->prepare("SELECT * FROM produk WHERE id_produk = ?");
    $stmt->execute([(int) $_GET['ubah']]);
    $edit = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($edit === null) {
        $pesan = "Produk yang akan diubah tidak ditemukan.";
    }
}

// Hapus produk
if (isset($_GET['hapus'])) {
    $id_hapus = (int) $_GET['hapus'];
    try {
        $pdo->prepare("DELETE FROM produk WHERE id_produk = ?")->execute([$id_hapus]);
        $pesan = "Produk berhasil dihapus.";
    } catch (PDOException $e) {
        $pesan = "Produk tidak bisa dihapus karena sudah pernah dipakai di pesanan. Hapus/ubah pesanan terkait terlebih dahulu jika tetap ingin menghapusnya.";
    }
}

$daftar = $pdo->query("SELECT * FROM produk ORDER BY nama_produk")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Kelola Produk</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="container">
    <h2>Kelola Produk</h2>
    <a href="index.php">&larr; Kembali ke dashboard</a>

    <?php if (!empty($pesan)): ?><p class="pesan"><?= htmlspecialchars($pesan) ?></p><?php endif; ?>

    <table>
        <tr><th>Nama Produk</th><th>Jenis</th><th>Harga</th><th>Aksi</th></tr>
        <?php foreach ($daftar as $d): ?>
        <tr>
            <td><?= htmlspecialchars($d['nama_produk']) ?></td>
            <td><?= htmlspecialchars($d['jenis']) ?></td>
            <td>Rp<?= number_format($d['harga'], 0, ',', '.') ?></td>
            <td>
                <a href="?ubah=<?= $d['id_produk'] ?>">Ubah</a> |
                <a class="btn-hapus" href="?hapus=<?= $d['id_produk'] ?>" onclick="return confirm('Yakin hapus produk ini?');">Hapus</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>

    <h3><?= $edit ? 'Ubah Produk' : 'Tambah Produk' ?></h3>
    <form method="post">
        <?php if ($edit): ?><input type="hidden" name="id_produk" value="<?= (int) $edit['id_produk'] ?>"><?php endif; ?>
        <input type="text" name="nama_produk" placeholder="Nama produk (mis. Cup Plastik 16oz Sablon)" value="<?= htmlspecialchars($edit['nama_produk'] ?? '') ?>" required>
        <input type="text" name="jenis" placeholder="Jenis (mis. Cup Plastik, Cup Kertas, Tutup Cup)" value="<?= htmlspecialchars($edit['jenis'] ?? '') ?>">
        <input type="number" name="harga" placeholder="Harga per unit" min="1" value="<?= htmlspecialchars((string) ($edit['harga'] ?? '')) ?>" required>
        <button type="submit"><?= $edit ? 'Simpan Perubahan' : 'Simpan' ?></button>
        <?php if ($edit): ?><a href="produk.php">Batal</a><?php endif; ?>
    </form>
</div>
</body>
</html>
