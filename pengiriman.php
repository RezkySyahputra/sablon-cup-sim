<?php
// Modul Pengiriman dan Pengambilan Pesanan (Modul Tahap 2) - PIC: Iron Djerwi (23083000011)
// [AI] prompt: "Buat halaman CRUD pengiriman PHP native dengan PDO prepared statement untuk tabel pengiriman (id_pesanan, metode ambil/kirim, nama_penerima, no_hp_penerima, alamat_tujuan, tgl_rencana, status menunggu/dikirim/selesai, catatan). Akses hanya admin dan kasir, role dicek di server."
// [AI] prompt: "Tambahkan validasi di server: pesanan harus berstatus produksi selesai dan belum punya data pengiriman, nama penerima 3-100 karakter, no HP 10-13 angka diawali 08, alamat wajib 10-255 karakter jika dikirim, tanggal rencana valid tidak sebelum tanggal pesan dan maksimal 90 hari ke depan, status Dikirim hanya untuk metode kirim. Pesan error spesifik dan isian yang benar tetap tampil."
// [AI] prompt: "Pengiriman yang sudah berstatus selesai tidak boleh dihapus karena menjadi riwayat. Hapus lewat POST."
require 'config/auth.php';
wajib_role(['admin', 'kasir']);   // dicek di server pada setiap request
require 'config/koneksi.php';

const METODE = ['ambil' => 'Ambil sendiri', 'kirim' => 'Dikirim'];
const STATUS = ['menunggu' => 'Menunggu', 'dikirim' => 'Dikirim', 'selesai' => 'Selesai'];

// Mengembalikan daftar pesan error (kosong = valid). Semua aturan dicek di server.
function validasi_pengiriman(array $in, string $tgl_pesan, string $hari_ini): array {
    $err = [];

    if (!array_key_exists($in['metode'], METODE)) {
        $err[] = 'Metode harus dipilih: ambil sendiri atau dikirim.';
    }

    $nama = $in['nama_penerima'];
    if ($nama === '') {
        $err[] = 'Nama penerima wajib diisi.';
    } elseif (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
        $err[] = 'Nama penerima harus 3 sampai 100 karakter.';
    }

    $hp = $in['no_hp_penerima'];
    if ($hp === '') {
        $err[] = 'Nomor HP penerima wajib diisi.';
    } elseif (!preg_match('/^08[0-9]{8,11}$/', $hp)) {
        $err[] = 'Nomor HP penerima harus 10 sampai 13 angka dan diawali 08.';
    }

    if ($in['metode'] === 'kirim') {
        $al = $in['alamat_tujuan'];
        if ($al === '') {
            $err[] = 'Alamat tujuan wajib diisi untuk pesanan yang dikirim.';
        } elseif (mb_strlen($al) < 10 || mb_strlen($al) > 255) {
            $err[] = 'Alamat tujuan harus 10 sampai 255 karakter.';
        }
    }

    $tgl = $in['tgl_rencana'];
    if ($tgl === '') {
        $err[] = 'Tanggal rencana wajib diisi.';
    } else {
        $d = DateTime::createFromFormat('Y-m-d', $tgl);
        if (!$d || $d->format('Y-m-d') !== $tgl) {
            $err[] = 'Format tanggal rencana tidak valid (gunakan tahun-bulan-tanggal).';
        } elseif ($tgl < $tgl_pesan) {
            $err[] = 'Tanggal rencana tidak boleh sebelum tanggal pesan (' . $tgl_pesan . ').';
        } elseif ($tgl > date('Y-m-d', strtotime($hari_ini . ' +90 days'))) {
            $err[] = 'Tanggal rencana tidak boleh lebih dari 90 hari ke depan.';
        }
    }

    if (!array_key_exists($in['status'], STATUS)) {
        $err[] = 'Status harus dipilih: menunggu, dikirim, atau selesai.';
    } elseif ($in['status'] === 'dikirim' && $in['metode'] !== 'kirim') {
        $err[] = 'Status "Dikirim" hanya untuk pesanan yang dikirim, bukan ambil sendiri.';
    }

    if (mb_strlen($in['catatan']) > 255) {
        $err[] = 'Catatan maksimal 255 karakter.';
    }
    return $err;
}

$hari_ini = date('Y-m-d');
$errors = [];
$pesan = '';
$kosong = ['id_pengiriman' => 0, 'id_pesanan' => 0, 'metode' => '', 'nama_penerima' => '', 'no_hp_penerima' => '',
           'alamat_tujuan' => '', 'tgl_rencana' => $hari_ini, 'status' => 'menunggu', 'catatan' => ''];
$form = $kosong;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? 'simpan';

    if ($aksi === 'hapus') {
        $id = (int) ($_POST['id_pengiriman'] ?? 0);
        $s = $pdo->prepare('SELECT status FROM pengiriman WHERE id_pengiriman = ?');
        $s->execute([$id]);
        $st = $s->fetchColumn();
        if ($st === false) {
            $pesan = 'Data pengiriman tidak ditemukan.';
        } elseif ($st === 'selesai') {
            $errors[] = 'Pengiriman berstatus selesai tidak bisa dihapus karena menjadi riwayat.';
        } else {
            $stmt = $pdo->prepare('DELETE FROM pengiriman WHERE id_pengiriman = ?');
            $stmt->execute([$id]);
            $pesan = 'Data pengiriman berhasil dihapus.';
        }
    } else {
        $form = [
            'id_pengiriman'  => (int) ($_POST['id_pengiriman'] ?? 0),
            'id_pesanan'     => (int) ($_POST['id_pesanan'] ?? 0),
            'metode'         => trim($_POST['metode'] ?? ''),
            'nama_penerima'  => trim($_POST['nama_penerima'] ?? ''),
            'no_hp_penerima' => trim($_POST['no_hp_penerima'] ?? ''),
            'alamat_tujuan'  => trim($_POST['alamat_tujuan'] ?? ''),
            'tgl_rencana'    => trim($_POST['tgl_rencana'] ?? ''),
            'status'         => trim($_POST['status'] ?? ''),
            'catatan'        => trim($_POST['catatan'] ?? ''),
        ];

        if ($form['id_pengiriman'] > 0) {
            // Mode ubah: pesanan diambil dari database, bukan dari kiriman form
            $s = $pdo->prepare('SELECT id_pesanan FROM pengiriman WHERE id_pengiriman = ?');
            $s->execute([$form['id_pengiriman']]);
            $idp = $s->fetchColumn();
            if ($idp === false) {
                $errors[] = 'Data pengiriman yang akan diubah tidak ditemukan.';
            } else {
                $form['id_pesanan'] = (int) $idp;
            }
        }

        $ps = null;
        if (!$errors) {
            if ($form['id_pesanan'] < 1) {
                $errors[] = 'Pesanan wajib dipilih.';
            } else {
                $s = $pdo->prepare('SELECT id_pesanan, tgl_pesan, status_produksi FROM pesanan WHERE id_pesanan = ?');
                $s->execute([$form['id_pesanan']]);
                $ps = $s->fetch();
                if (!$ps) {
                    $errors[] = 'Pesanan yang dipilih tidak ditemukan.';
                } else {
                    if ($form['id_pengiriman'] === 0 && $ps['status_produksi'] !== 'selesai') {
                        $errors[] = 'Pesanan #' . $ps['id_pesanan'] . ' belum selesai diproduksi (status: ' . $ps['status_produksi'] . ').';
                    }
                    $c = $pdo->prepare('SELECT COUNT(*) FROM pengiriman WHERE id_pesanan = ? AND id_pengiriman <> ?');
                    $c->execute([$form['id_pesanan'], $form['id_pengiriman']]);
                    if ($c->fetchColumn() > 0) {
                        $errors[] = 'Pesanan #' . $ps['id_pesanan'] . ' sudah memiliki data pengiriman.';
                    }
                }
            }
        }
        if ($ps) {
            $errors = array_merge($errors, validasi_pengiriman($form, $ps['tgl_pesan'], $hari_ini));
        }

        if (!$errors) {
            $alamat = $form['metode'] === 'kirim' ? $form['alamat_tujuan'] : null;
            $catatan = $form['catatan'] === '' ? null : $form['catatan'];
            try {
                if ($form['id_pengiriman'] > 0) {
                    $stmt = $pdo->prepare('UPDATE pengiriman SET metode = ?, nama_penerima = ?, no_hp_penerima = ?, alamat_tujuan = ?, tgl_rencana = ?, status = ?, catatan = ? WHERE id_pengiriman = ?');
                    $stmt->execute([$form['metode'], $form['nama_penerima'], $form['no_hp_penerima'], $alamat, $form['tgl_rencana'], $form['status'], $catatan, $form['id_pengiriman']]);
                    $pesan = 'Data pengiriman berhasil diubah.';
                } else {
                    $stmt = $pdo->prepare('INSERT INTO pengiriman (id_pesanan, metode, nama_penerima, no_hp_penerima, alamat_tujuan, tgl_rencana, status, catatan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                    $stmt->execute([$form['id_pesanan'], $form['metode'], $form['nama_penerima'], $form['no_hp_penerima'], $alamat, $form['tgl_rencana'], $form['status'], $catatan]);
                    $pesan = 'Data pengiriman berhasil ditambahkan.';
                }
                $form = $kosong;
            } catch (PDOException $e) {
                error_log('pengiriman.php: ' . $e->getMessage());
                $errors[] = 'Data gagal disimpan karena gangguan sistem. Silakan coba lagi.';
            }
        }
    }
}

// Buka form ubah: ?ubah=ID
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['ubah'])) {
    $stmt = $pdo->prepare('SELECT id_pengiriman, id_pesanan, metode, nama_penerima, no_hp_penerima, COALESCE(alamat_tujuan, "") AS alamat_tujuan, tgl_rencana, status, COALESCE(catatan, "") AS catatan FROM pengiriman WHERE id_pengiriman = ?');
    $stmt->execute([(int) $_GET['ubah']]);
    $baris = $stmt->fetch();
    if ($baris) {
        $form = $baris;
        $form['id_pengiriman'] = (int) $form['id_pengiriman'];
        $form['id_pesanan'] = (int) $form['id_pesanan'];
    } else {
        $pesan = 'Data pengiriman yang akan diubah tidak ditemukan.';
    }
}
$sedang_ubah = (int) $form['id_pengiriman'] > 0;

$daftar = $pdo->query(
    'SELECT g.id_pengiriman, g.id_pesanan, g.metode, g.nama_penerima, g.alamat_tujuan, g.tgl_rencana, g.status, pl.nama AS nama_pelanggan
     FROM pengiriman g JOIN pesanan p ON p.id_pesanan = g.id_pesanan JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
     ORDER BY g.tgl_rencana DESC, g.id_pengiriman DESC'
)->fetchAll();

// Pesanan yang sudah selesai produksi dan belum punya data pengiriman
$siap = $pdo->query(
    "SELECT p.id_pesanan, pl.nama AS nama_pelanggan FROM pesanan p JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
     WHERE p.status_produksi = 'selesai' AND NOT EXISTS (SELECT 1 FROM pengiriman g WHERE g.id_pesanan = p.id_pesanan)
     ORDER BY p.id_pesanan"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Pengiriman</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="container">
    <h2>Pengiriman dan Pengambilan Pesanan</h2>
    <a href="index.php">&larr; Kembali ke dashboard</a>

    <?php if ($pesan !== ''): ?><p class="pesan"><?= htmlspecialchars($pesan) ?></p><?php endif; ?>
    <?php foreach ($errors as $e): ?><p class="pesan pesan-error"><?= htmlspecialchars($e) ?></p><?php endforeach; ?>

    <table>
        <tr><th>Pesanan</th><th>Pelanggan</th><th>Metode</th><th>Penerima</th><th>Tujuan</th><th>Tgl Rencana</th><th>Status</th><th>Aksi</th></tr>
        <?php if (!$daftar): ?><tr><td colspan="8">Belum ada data pengiriman.</td></tr><?php endif; ?>
        <?php foreach ($daftar as $d): ?>
        <tr>
            <td>#<?= (int) $d['id_pesanan'] ?></td>
            <td><?= htmlspecialchars($d['nama_pelanggan']) ?></td>
            <td><?= htmlspecialchars(METODE[$d['metode']] ?? $d['metode']) ?></td>
            <td><?= htmlspecialchars($d['nama_penerima']) ?></td>
            <td><?= htmlspecialchars($d['alamat_tujuan'] ?? '-') ?></td>
            <td><?= htmlspecialchars($d['tgl_rencana']) ?></td>
            <td><?= htmlspecialchars(STATUS[$d['status']] ?? $d['status']) ?></td>
            <td style="display:flex; gap:8px; align-items:center;">
                <a href="?ubah=<?= (int) $d['id_pengiriman'] ?>">Ubah</a> |
                <form method="post" style="display:inline; margin:0;" onsubmit="return confirm('Yakin hapus data pengiriman ini?');">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id_pengiriman" value="<?= (int) $d['id_pengiriman'] ?>">
                    <button type="submit" class="btn-hapus">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>

    <h3><?= $sedang_ubah ? 'Ubah Pengiriman' : 'Tambah Pengiriman' ?></h3>
    <!-- novalidate: supaya yang tampil adalah pesan validasi dari SERVER, bukan dari browser -->
    <form method="post" novalidate>
        <?php if ($sedang_ubah): ?>
            <input type="hidden" name="id_pengiriman" value="<?= (int) $form['id_pengiriman'] ?>">
            <p>Pesanan #<?= (int) $form['id_pesanan'] ?></p>
        <?php else: ?>
            <select name="id_pesanan">
                <option value="0">-- Pilih pesanan (produksi selesai) --</option>
                <?php foreach ($siap as $p): ?>
                <option value="<?= (int) $p['id_pesanan'] ?>" <?= (int) $form['id_pesanan'] === (int) $p['id_pesanan'] ? 'selected' : '' ?>>
                    #<?= (int) $p['id_pesanan'] ?> - <?= htmlspecialchars($p['nama_pelanggan']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <select name="metode">
            <option value="">-- Metode --</option>
            <?php foreach (METODE as $k => $v): ?>
            <option value="<?= $k ?>" <?= $form['metode'] === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="nama_penerima" placeholder="Nama penerima" maxlength="120" value="<?= htmlspecialchars($form['nama_penerima']) ?>">
        <input type="text" name="no_hp_penerima" placeholder="No. HP penerima (08...)" maxlength="20" value="<?= htmlspecialchars($form['no_hp_penerima']) ?>">
        <input type="text" name="alamat_tujuan" placeholder="Alamat tujuan (wajib jika dikirim)" maxlength="300" value="<?= htmlspecialchars($form['alamat_tujuan']) ?>">
        <input type="date" name="tgl_rencana" value="<?= htmlspecialchars($form['tgl_rencana']) ?>">
        <select name="status">
            <?php foreach (STATUS as $k => $v): ?>
            <option value="<?= $k ?>" <?= $form['status'] === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="catatan" placeholder="Catatan (opsional)" maxlength="300" value="<?= htmlspecialchars($form['catatan']) ?>">
        <button type="submit"><?= $sedang_ubah ? 'Simpan Perubahan' : 'Simpan' ?></button>
        <?php if ($sedang_ubah): ?><a href="pengiriman.php">Batal</a><?php endif; ?>
    </form>
</div>
</body>
</html>
