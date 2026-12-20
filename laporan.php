<?php
// Modul Laporan - Tugas 9. Admin saja.
// [AI] prompt (Tugas 9): "Perbarui laporan.php PHP native PDO: validasi periode dari-sampai, tambah COUNT pesanan dan GROUP BY status produksi, dan fitur ekspor CSV (fputcsv, BOM UTF-8 untuk Excel) dengan filter periode yang sama; cegah CSV injection."
require 'config/auth.php';
wajib_role(['admin']);
require 'config/koneksi.php';

function tgl_valid(string $t): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $t);
    return $d && $d->format('Y-m-d') === $t;
}

$dari = trim($_GET['dari'] ?? date('Y-m-01'));
$sampai = trim($_GET['sampai'] ?? date('Y-m-d'));
$galat = '';
if (!tgl_valid($dari) || !tgl_valid($sampai)) {
    $galat = 'Format tanggal tidak valid. Periode dikembalikan ke bulan ini.';
    $dari = date('Y-m-01');
    $sampai = date('Y-m-d');
} elseif ($dari > $sampai) {
    $galat = 'Tanggal "Dari" tidak boleh lebih besar dari "Sampai". Periode dikembalikan ke bulan ini.';
    $dari = date('Y-m-01');
    $sampai = date('Y-m-d');
}

// 1) Pendapatan = SUM pembayaran (DP + pelunasan) pada periode, berdasarkan tgl_bayar
$stmt = $pdo->prepare("SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran WHERE tgl_bayar BETWEEN ? AND ?");
$stmt->execute([$dari, $sampai]);
$total_pendapatan = (int) $stmt->fetchColumn();

// 2) Jumlah dan nilai pesanan pada periode (berdasarkan tgl_pesan)
$stmt = $pdo->prepare("SELECT COUNT(*) AS jml, COALESCE(SUM(total_harga), 0) AS nilai FROM pesanan WHERE tgl_pesan BETWEEN ? AND ?");
$stmt->execute([$dari, $sampai]);
$ringkas = $stmt->fetch();
$jml_pesanan = (int) $ringkas['jml'];
$nilai_pesanan = (int) $ringkas['nilai'];

// 3) Jumlah pesanan per status produksi
$stmt = $pdo->prepare("SELECT status_produksi, COUNT(*) AS jml FROM pesanan WHERE tgl_pesan BETWEEN ? AND ? GROUP BY status_produksi ORDER BY jml DESC");
$stmt->execute([$dari, $sampai]);
$per_status = $stmt->fetchAll();

// 4) Omzet per produk
$stmt = $pdo->prepare(
    "SELECT pr.nama_produk, pr.jenis, SUM(dp.qty) AS total_qty, SUM(dp.subtotal) AS total_omzet
     FROM detail_pesanan dp
     JOIN produk pr ON dp.id_produk = pr.id_produk
     JOIN pesanan p ON dp.id_pesanan = p.id_pesanan
     WHERE p.tgl_pesan BETWEEN ? AND ?
     GROUP BY pr.id_produk, pr.nama_produk, pr.jenis
     ORDER BY total_omzet DESC"
);
$stmt->execute([$dari, $sampai]);
$omzet_produk = $stmt->fetchAll();

// Ekspor CSV (periode yang sama dengan tampilan)
if (($_GET['export'] ?? '') === 'csv' && $galat === '') {
    $aman = function ($v) { // cegah CSV injection saat dibuka di Excel
        $v = (string) $v;
        return ($v !== '' && strpos("=+-@", $v[0]) !== false) ? "'" . $v : $v;
    };
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan_' . $dari . '_sd_' . $sampai . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Laporan Sablon Plastik Cup', "Periode $dari s/d $sampai"]);
    fputcsv($out, ['Total pendapatan (SUM pembayaran)', $total_pendapatan]);
    fputcsv($out, ['Jumlah pesanan', $jml_pesanan]);
    fputcsv($out, ['Nilai seluruh pesanan', $nilai_pesanan]);
    fputcsv($out, []);
    fputcsv($out, ['Produk', 'Jenis', 'Total Qty', 'Total Omzet']);
    foreach ($omzet_produk as $o) {
        fputcsv($out, [$aman($o['nama_produk']), $aman($o['jenis']), $o['total_qty'], $o['total_omzet']]);
    }
    fclose($out);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Laporan</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="container">
    <h2>Laporan Pendapatan &amp; Omzet per Produk</h2>
    <a href="index.php">&larr; Kembali ke dashboard</a>

    <?php if ($galat): ?><p class="error" style="color:#c00;"><?= htmlspecialchars($galat) ?></p><?php endif; ?>

    <form method="get" class="inline-form" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
        <label>Dari</label>
        <input type="date" name="dari" value="<?= htmlspecialchars($dari) ?>">
        <label>Sampai</label>
        <input type="date" name="sampai" value="<?= htmlspecialchars($sampai) ?>">
        <button type="submit">Tampilkan</button>
        <a href="?dari=<?= urlencode($dari) ?>&amp;sampai=<?= urlencode($sampai) ?>&amp;export=csv">Ekspor CSV</a>
    </form>

    <h3>Ringkasan Periode <?= htmlspecialchars($dari) ?> s/d <?= htmlspecialchars($sampai) ?></h3>
    <table>
        <tr><th>Total pendapatan (DP + pelunasan)</th><td>Rp<?= number_format($total_pendapatan, 0, ',', '.') ?></td></tr>
        <tr><th>Jumlah pesanan</th><td><?= $jml_pesanan ?></td></tr>
        <tr><th>Nilai seluruh pesanan</th><td>Rp<?= number_format($nilai_pesanan, 0, ',', '.') ?></td></tr>
    </table>

    <h3>Pesanan per Status Produksi</h3>
    <table>
        <tr><th>Status</th><th>Jumlah</th></tr>
        <?php foreach ($per_status as $s): ?>
        <tr><td><?= htmlspecialchars($s['status_produksi']) ?></td><td><?= (int) $s['jml'] ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$per_status): ?><tr><td colspan="2">Belum ada pesanan pada periode ini.</td></tr><?php endif; ?>
    </table>

    <h3>Omzet per Produk</h3>
    <table>
        <tr><th>Produk</th><th>Jenis</th><th>Total Qty Terjual</th><th>Total Omzet</th></tr>
        <?php foreach ($omzet_produk as $o): ?>
        <tr>
            <td><?= htmlspecialchars($o['nama_produk']) ?></td>
            <td><?= htmlspecialchars($o['jenis']) ?></td>
            <td><?= (int) $o['total_qty'] ?></td>
            <td>Rp<?= number_format($o['total_omzet'], 0, ',', '.') ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$omzet_produk): ?><tr><td colspan="4">Belum ada transaksi pada periode ini.</td></tr><?php endif; ?>
    </table>
</div>
</body>
</html>
