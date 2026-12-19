<?php
// Modul Status Produksi dan Laporan - PIC: Iron Djerwi (23083000011)
// [AI] prompt: "Buatkan halaman catatan produksi per pesanan (tambah, tampil, ubah, hapus) PHP native dengan PDO prepared statement dan validasi di backend, untuk role admin dan produksi"
require 'config/auth.php';
wajib_role(['admin', 'produksi']);
require 'config/koneksi.php';

$edit = null; // catatan yang sedang diubah (null = form tambah)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? 'simpan';

    if ($aksi === 'hapus') {
        // Hapus catatan (lewat POST)
        $id_hapus = (int) ($_POST['id_catatan'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM catatan_produksi WHERE id_catatan = ?");
        $stmt->execute([$id_hapus]);
        $pesan = $stmt->rowCount() > 0 ? "Catatan berhasil dihapus." : "Catatan tidak ditemukan.";
    } else {
        $id = (int) ($_POST['id_catatan'] ?? 0);
        $id_pesanan = (int) ($_POST['id_pesanan'] ?? 0);
        $catatan = trim($_POST['catatan'] ?? '');

        if ($catatan === '') {
            $pesan = "Catatan wajib diisi.";
        } elseif (mb_strlen($catatan) > 255) {
            $pesan = "Catatan maksimal 255 karakter.";
        } else {
            if ($id > 0) {
                // Ubah isi catatan
                $stmt = $pdo->prepare("UPDATE catatan_produksi SET catatan = ? WHERE id_catatan = ?");
                $stmt->execute([$catatan, $id]);
                $pesan = "Catatan berhasil diubah.";
            } else {
                // Tambah catatan: pesanan harus ada
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM pesanan WHERE id_pesanan = ?");
                $stmt->execute([$id_pesanan]);
                if ((int) $stmt->fetchColumn() === 0) {
                    $pesan = "Pilih pesanan yang valid.";
                } else {
                    $pdo->prepare("INSERT INTO catatan_produksi (id_pesanan, id_user, catatan, tgl_catat) VALUES (?, ?, ?, ?)")
                        ->execute([$id_pesanan, $_SESSION['id_user'], $catatan, date('Y-m-d')]);
                    $pesan = "Catatan berhasil ditambahkan.";
                }
            }
        }
        if (isset($pesan) && strpos($pesan, 'berhasil') === false && $id > 0) {
            $edit = ['id_catatan' => $id, 'catatan' => $catatan];
        }
    }
}

// Buka form ubah: ?ubah=ID
if ($edit === null && isset($_GET['ubah'])) {
    $stmt = $pdo->prepare("SELECT id_catatan, catatan FROM catatan_produksi WHERE id_catatan = ?");
    $stmt->execute([(int) $_GET['ubah']]);
    $edit = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($edit === null) {
        $pesan = "Catatan yang akan diubah tidak ditemukan.";
    }
}

$daftar_pesanan = $pdo->query(
    "SELECT p.id_pesanan, pl.nama AS nama_pelanggan, p.status_produksi
     FROM pesanan p JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
     ORDER BY p.id_pesanan DESC"
)->fetchAll(PDO::FETCH_ASSOC);

$daftar = $pdo->query(
    "SELECT c.id_catatan, c.id_pesanan, pl.nama AS nama_pelanggan, c.catatan, c.tgl_catat, u.nama AS nama_petugas
     FROM catatan_produksi c
     JOIN pesanan p ON c.id_pesanan = p.id_pesanan
     JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
     JOIN users u ON c.id_user = u.id_user
     ORDER BY c.id_catatan DESC"
)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Catatan Produksi</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="container">
    <h2>Catatan Produksi</h2>
    <a href="index.php">&larr; Kembali ke dashboard</a> | <a href="produksi.php">Status Produksi</a>

    <?php if (!empty($pesan)): ?><p class="pesan"><?= htmlspecialchars($pesan) ?></p><?php endif; ?>

    <table>
        <tr><th>Pesanan</th><th>Pelanggan</th><th>Catatan</th><th>Tanggal</th><th>Petugas</th><th>Aksi</th></tr>
        <?php foreach ($daftar as $d): ?>
        <tr>
            <td>#<?= $d['id_pesanan'] ?></td>
            <td><?= htmlspecialchars($d['nama_pelanggan']) ?></td>
            <td><?= htmlspecialchars($d['catatan']) ?></td>
            <td><?= htmlspecialchars($d['tgl_catat']) ?></td>
            <td><?= htmlspecialchars($d['nama_petugas']) ?></td>
            <td style="display:flex; gap:8px; align-items:center;">
                <a href="?ubah=<?= $d['id_catatan'] ?>">Ubah</a> |
                <form method="post" style="display:inline; margin:0;" onsubmit="return confirm('Yakin hapus catatan ini?');">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id_catatan" value="<?= $d['id_catatan'] ?>">
                    <button type="submit" class="btn-hapus">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($daftar)): ?>
        <tr><td colspan="6">Belum ada catatan produksi.</td></tr>
        <?php endif; ?>
    </table>

    <h3><?= $edit ? 'Ubah Catatan' : 'Tambah Catatan' ?></h3>
    <form method="post">
        <?php if ($edit): ?>
            <input type="hidden" name="id_catatan" value="<?= (int) $edit['id_catatan'] ?>">
        <?php else: ?>
            <select name="id_pesanan" required>
                <option value="">-- Pilih pesanan --</option>
                <?php foreach ($daftar_pesanan as $p): ?>
                    <option value="<?= $p['id_pesanan'] ?>">#<?= $p['id_pesanan'] ?> - <?= htmlspecialchars($p['nama_pelanggan']) ?> (<?= htmlspecialchars($p['status_produksi']) ?>)</option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <input type="text" name="catatan" placeholder="Catatan produksi (maks. 255 karakter)" maxlength="255" value="<?= htmlspecialchars($edit['catatan'] ?? '') ?>" required style="flex:2">
        <button type="submit"><?= $edit ? 'Simpan Perubahan' : 'Simpan' ?></button>
        <?php if ($edit): ?><a href="catatan_produksi.php">Batal</a><?php endif; ?>
    </form>
</div>
</body>
</html>
