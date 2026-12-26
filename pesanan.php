<?php
// Modul Transaksi Pesanan dan Pembayaran - PIC: Imbran Doni Muar (23083000034)
// [AI] prompt (Tugas 9): "Pada transaksi pembuatan pesanan, tolak produk yang tidak ada (lempar exception agar ROLLBACK), catat error ke log lewat catat_log(), dan tampilkan pesan ramah tanpa pesan teknis. Tambahkan titik uji UJI_TRANSAKSI untuk mensimulasikan kegagalan setelah INSERT detail."
// [AI] prompt: "Tambahkan fitur ubah (pelanggan dan tanggal pesan) dan hapus pesanan pada pesanan.php PHP native dengan PDO; pesanan yang sudah punya pembayaran tidak boleh dihapus"
require 'config/auth.php';
wajib_role(['admin', 'kasir']);
require 'config/koneksi.php';

$edit = null; // data pesanan yang sedang diubah (null = form pesanan baru)

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    // Hapus pesanan (lewat POST). Pesanan yang sudah punya pembayaran tidak boleh dihapus.
    $id_hapus = (int) ($_POST['id_pesanan'] ?? 0);
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM pembayaran WHERE id_pesanan = ?");
    $stmt->execute([$id_hapus]);
    if ((int) $stmt->fetchColumn() > 0) {
        $pesan = "Pesanan #$id_hapus tidak bisa dihapus karena sudah memiliki catatan pembayaran.";
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM pesanan WHERE id_pesanan = ?");
            $stmt->execute([$id_hapus]);
            $pesan = $stmt->rowCount() > 0 ? "Pesanan #$id_hapus berhasil dihapus." : "Pesanan tidak ditemukan.";
        } catch (PDOException $e) {
            $pesan = "Pesanan tidak bisa dihapus.";
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'ubah') {
    // Ubah pelanggan dan tanggal pesan
    $id = (int) ($_POST['id_pesanan'] ?? 0);
    $id_pelanggan = (int) ($_POST['id_pelanggan'] ?? 0);
    $tgl = trim($_POST['tgl_pesan'] ?? '');
    $tgl_valid = DateTime::createFromFormat('Y-m-d', $tgl);
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM pelanggan WHERE id_pelanggan = ?");
    $stmt->execute([$id_pelanggan]);
    if (!$tgl_valid || $tgl_valid->format('Y-m-d') !== $tgl) {
        $pesan = "Tanggal pesan tidak valid.";
    } elseif ((int) $stmt->fetchColumn() === 0) {
        $pesan = "Pelanggan tidak ditemukan.";
    } else {
        $stmt = $pdo->prepare("UPDATE pesanan SET id_pelanggan = ?, tgl_pesan = ? WHERE id_pesanan = ?");
        $stmt->execute([$id_pelanggan, $tgl, $id]);
        $pesan = "Pesanan #$id berhasil diubah.";
    }
    if (strpos($pesan, 'berhasil') === false) {
        $edit = ['id_pesanan' => $id, 'id_pelanggan' => $id_pelanggan, 'tgl_pesan' => $tgl];
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_pelanggan = (int) $_POST['id_pelanggan'];
    $produk_ids = $_POST['produk_id'] ?? [];
    $qtys = $_POST['qty'] ?? [];
    $dp = (int) ($_POST['dp'] ?? 0);

    // Susun item yang valid (produk dipilih & qty > 0)
    $items = [];
    foreach ($produk_ids as $i => $pid) {
        $pid = (int) $pid;
        $qty = (int) ($qtys[$i] ?? 0);
        if ($pid > 0 && $qty > 0) {
            $items[] = ['id_produk' => $pid, 'qty' => $qty];
        }
    }

    if ($id_pelanggan <= 0 || empty($items)) {
        $pesan = "Pilih pelanggan dan minimal satu produk dengan jumlah lebih dari 0.";
    } else {
        $pdo->beginTransaction();
        try {
            // Hitung total dari harga produk saat ini
            $total = 0;
            $detail_final = [];
            foreach ($items as $it) {
                $stmt = $pdo->prepare("SELECT harga FROM produk WHERE id_produk = ?");
                $stmt->execute([$it['id_produk']]);
                $produk = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$produk) {
                    // Produk tidak ada: batalkan seluruh pesanan, jangan lewati diam-diam
                    throw new RuntimeException('Produk #' . $it['id_produk'] . ' tidak ditemukan');
                }
                $subtotal = $produk['harga'] * $it['qty'];
                $total += $subtotal;
                $detail_final[] = ['id_produk' => $it['id_produk'], 'qty' => $it['qty'], 'subtotal' => $subtotal];
            }

            if ($dp < 0 || $dp > $total) {
                throw new InvalidArgumentException('DP tidak boleh negatif atau melebihi total pesanan (Rp' . number_format($total, 0, ',', '.') . ').');
            }

            $stmt = $pdo->prepare(
                "INSERT INTO pesanan (id_pelanggan, id_user, tgl_pesan, status_produksi, total_harga)
                 VALUES (?, ?, ?, 'antre', ?)"
            );
            $stmt->execute([$id_pelanggan, $_SESSION['id_user'], date('Y-m-d'), $total]);
            $id_pesanan = $pdo->lastInsertId();

            $stmt = $pdo->prepare("INSERT INTO detail_pesanan (id_pesanan, id_produk, qty, subtotal) VALUES (?, ?, ?, ?)");
            foreach ($detail_final as $d) {
                $stmt->execute([$id_pesanan, $d['id_produk'], $d['qty'], $d['subtotal']]);
            }

            // Titik uji demo: gagal setelah pesanan + detail masuk, sebelum pembayaran DP dan COMMIT
            if (UJI_TRANSAKSI) {
                throw new RuntimeException('Kegagalan sengaja (UJI_TRANSAKSI=1) setelah INSERT detail_pesanan');
            }

            if ($dp > 0) {
                $pdo->prepare("INSERT INTO pembayaran (id_pesanan, jumlah_bayar, jenis, tgl_bayar) VALUES (?, ?, 'dp', ?)")
                    ->execute([$id_pesanan, $dp, date('Y-m-d')]);
            }

            $pdo->commit();
            $pesan = "Pesanan berhasil dibuat. Total: Rp" . number_format($total, 0, ',', '.') . ", DP diterima: Rp" . number_format($dp, 0, ',', '.');
        } catch (InvalidArgumentException $e) {
            $pdo->rollBack();
            $pesan = $e->getMessage(); // pesan validasi buatan sendiri, aman ditampilkan
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack(); // tidak ada data setengah jadi
            }
            catat_log('TRANSAKSI-PESANAN-GAGAL (rollback)', $e); // detail hanya di log
            $pesan = "Pesanan belum dapat disimpan. Tidak ada data yang tersimpan, silakan coba lagi.";
        }
    }
}

// Buka form ubah: ?ubah=ID
if ($edit === null && isset($_GET['ubah'])) {
    $stmt = $pdo->prepare("SELECT id_pesanan, id_pelanggan, tgl_pesan FROM pesanan WHERE id_pesanan = ?");
    $stmt->execute([(int) $_GET['ubah']]);
    $edit = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($edit === null) {
        $pesan = "Pesanan yang akan diubah tidak ditemukan.";
    }
}

$daftar_pelanggan = $pdo->query("SELECT * FROM pelanggan ORDER BY nama")->fetchAll(PDO::FETCH_ASSOC);
$daftar_produk = $pdo->query("SELECT * FROM produk ORDER BY nama_produk")->fetchAll(PDO::FETCH_ASSOC);

$sql = "SELECT p.id_pesanan, pl.nama AS nama_pelanggan, p.tgl_pesan, p.status_produksi, p.total_harga,
        COALESCE(SUM(b.jumlah_bayar), 0) AS sudah_dibayar
        FROM pesanan p
        JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
        LEFT JOIN pembayaran b ON b.id_pesanan = p.id_pesanan
        GROUP BY p.id_pesanan
        ORDER BY p.tgl_pesan DESC, p.id_pesanan DESC";
$daftar_pesanan = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Pesanan</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="container">
    <h2>Pesanan</h2>
    <a href="index.php">&larr; Kembali ke dashboard</a>

    <?php if (!empty($pesan)): ?><p class="pesan"><?= htmlspecialchars($pesan) ?></p><?php endif; ?>

    <table>
        <tr><th>No</th><th>Pelanggan</th><th>Tgl Pesan</th><th>Status</th><th>Total</th><th>Dibayar</th><th>Aksi</th></tr>
        <?php foreach ($daftar_pesanan as $ps): ?>
        <tr>
            <td>#<?= $ps['id_pesanan'] ?></td>
            <td><?= htmlspecialchars($ps['nama_pelanggan']) ?></td>
            <td><?= htmlspecialchars($ps['tgl_pesan']) ?></td>
            <td><?= htmlspecialchars($ps['status_produksi']) ?></td>
            <td>Rp<?= number_format($ps['total_harga'], 0, ',', '.') ?></td>
            <td>Rp<?= number_format($ps['sudah_dibayar'], 0, ',', '.') ?></td>
            <td style="display:flex; gap:8px; align-items:center;">
                <a href="?ubah=<?= $ps['id_pesanan'] ?>">Ubah</a> |
                <form method="post" style="display:inline; margin:0;" onsubmit="return confirm('Yakin hapus pesanan ini?');">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id_pesanan" value="<?= $ps['id_pesanan'] ?>">
                    <button type="submit" class="btn-hapus">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>

    <?php if ($edit): ?>
    <h3>Ubah Pesanan #<?= (int) $edit['id_pesanan'] ?></h3>
    <form method="post">
        <input type="hidden" name="aksi" value="ubah">
        <input type="hidden" name="id_pesanan" value="<?= (int) $edit['id_pesanan'] ?>">
        <label>Pelanggan</label>
        <select name="id_pelanggan" required>
            <?php foreach ($daftar_pelanggan as $pl): ?>
                <option value="<?= $pl['id_pelanggan'] ?>" <?= (int) $edit['id_pelanggan'] === (int) $pl['id_pelanggan'] ? 'selected' : '' ?>><?= htmlspecialchars($pl['nama']) ?></option>
            <?php endforeach; ?>
        </select>
        <label>Tanggal pesan</label>
        <input type="date" name="tgl_pesan" value="<?= htmlspecialchars($edit['tgl_pesan']) ?>" required>
        <button type="submit">Simpan Perubahan</button>
        <a href="pesanan.php">Batal</a>
    </form>
    <?php else: ?>
    <h3>Buat Pesanan Baru</h3>
    <form method="post">
        <label>Pelanggan</label>
        <select name="id_pelanggan" required>
            <option value="">-- Pilih pelanggan --</option>
            <?php foreach ($daftar_pelanggan as $pl): ?>
                <option value="<?= $pl['id_pelanggan'] ?>"><?= htmlspecialchars($pl['nama']) ?></option>
            <?php endforeach; ?>
        </select>

        <p style="width:100%; margin-bottom:0;">Item pesanan (isi minimal 1 baris):</p>
        <?php for ($i = 0; $i < 3; $i++): ?>
        <div style="display:flex; gap:8px; width:100%;">
            <select name="produk_id[]" style="flex:2">
                <option value="">-- Pilih produk --</option>
                <?php foreach ($daftar_produk as $pr): ?>
                    <option value="<?= $pr['id_produk'] ?>"><?= htmlspecialchars($pr['nama_produk']) ?> (Rp<?= number_format($pr['harga'], 0, ',', '.') ?>)</option>
                <?php endforeach; ?>
            </select>
            <input type="number" name="qty[]" placeholder="Jumlah" min="0" style="flex:1">
        </div>
        <?php endfor; ?>

        <label>Pembayaran DP (opsional)</label>
        <input type="number" name="dp" placeholder="Jumlah DP diterima" min="0">

        <button type="submit">Simpan Pesanan</button>
    </form>
    <?php endif; ?>
</div>
</body>
</html>
