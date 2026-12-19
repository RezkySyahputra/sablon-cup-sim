<?php
// Modul Pemasok (Modul Tahap 2) - PIC: Dominicus Luis Filipe Saceira (23083000033)
// [AI] prompt: "Buatkan halaman CRUD pemasok PHP native dengan PDO prepared statement untuk tabel pemasok (nama_pemasok, no_hp, email, alamat), hanya untuk role admin."
// [AI] prompt: "Tambahkan validasi di server: nama wajib 3-100 karakter dan tidak boleh kembar, no HP 10-13 angka diawali 08, email opsional dengan format valid, alamat maksimal 255 karakter. Pesan error harus spesifik dan isian yang sudah benar tetap tampil."
require 'config/auth.php';
wajib_role(['admin']);          // dicek di server pada setiap request
require 'config/koneksi.php';

// Mengembalikan daftar pesan error (kosong = valid). Semua aturan dicek di server.
function validasi_pemasok(array $in): array {
    $err = [];
    $nama = $in['nama_pemasok'];
    $hp = $in['no_hp'];
    $email = $in['email'];
    $alamat = $in['alamat'];

    if ($nama === '') {
        $err[] = 'Nama pemasok wajib diisi.';
    } elseif (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
        $err[] = 'Nama pemasok harus 3 sampai 100 karakter.';
    }
    if ($hp === '') {
        $err[] = 'Nomor HP wajib diisi.';
    } elseif (!preg_match('/^08[0-9]{8,11}$/', $hp)) {
        $err[] = 'Nomor HP harus 10 sampai 13 angka dan diawali 08.';
    }
    if ($email !== '') {
        if (mb_strlen($email) > 100) {
            $err[] = 'Email maksimal 100 karakter.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $err[] = 'Format email tidak valid (contoh: nama@domain.com).';
        }
    }
    if (mb_strlen($alamat) > 255) {
        $err[] = 'Alamat maksimal 255 karakter.';
    }
    return $err;
}

$errors = [];
$pesan = '';
$form = ['id_pemasok' => 0, 'nama_pemasok' => '', 'no_hp' => '', 'email' => '', 'alamat' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? 'simpan';

    if ($aksi === 'hapus') {
        // Hapus lewat POST (bukan link GET)
        $id = (int) ($_POST['id_pemasok'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM pemasok WHERE id_pemasok = ?');
        $stmt->execute([$id]);
        $pesan = $stmt->rowCount() > 0 ? 'Pemasok berhasil dihapus.' : 'Pemasok tidak ditemukan.';
    } else {
        $form = [
            'id_pemasok'   => (int) ($_POST['id_pemasok'] ?? 0),
            'nama_pemasok' => trim($_POST['nama_pemasok'] ?? ''),
            'no_hp'        => trim($_POST['no_hp'] ?? ''),
            'email'        => trim($_POST['email'] ?? ''),
            'alamat'       => trim($_POST['alamat'] ?? ''),
        ];
        $errors = validasi_pemasok($form);

        if (!$errors) {
            // Cek duplikasi nama (kecuali dirinya sendiri saat ubah)
            $cek = $pdo->prepare('SELECT COUNT(*) FROM pemasok WHERE nama_pemasok = ? AND id_pemasok <> ?');
            $cek->execute([$form['nama_pemasok'], $form['id_pemasok']]);
            if ($cek->fetchColumn() > 0) {
                $errors[] = 'Nama pemasok "' . $form['nama_pemasok'] . '" sudah terdaftar.';
            }
        }

        if (!$errors) {
            $email = $form['email'] === '' ? null : $form['email'];
            $alamat = $form['alamat'] === '' ? null : $form['alamat'];
            if ($form['id_pemasok'] > 0) {
                $stmt = $pdo->prepare('UPDATE pemasok SET nama_pemasok = ?, no_hp = ?, email = ?, alamat = ? WHERE id_pemasok = ?');
                $stmt->execute([$form['nama_pemasok'], $form['no_hp'], $email, $alamat, $form['id_pemasok']]);
                $pesan = 'Data pemasok berhasil diubah.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO pemasok (nama_pemasok, no_hp, email, alamat) VALUES (?, ?, ?, ?)');
                $stmt->execute([$form['nama_pemasok'], $form['no_hp'], $email, $alamat]);
                $pesan = 'Pemasok berhasil ditambahkan.';
            }
            $form = ['id_pemasok' => 0, 'nama_pemasok' => '', 'no_hp' => '', 'email' => '', 'alamat' => ''];
        }
    }
}

// Buka form ubah: ?ubah=ID
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['ubah'])) {
    $stmt = $pdo->prepare('SELECT id_pemasok, nama_pemasok, no_hp, COALESCE(email, "") AS email, COALESCE(alamat, "") AS alamat FROM pemasok WHERE id_pemasok = ?');
    $stmt->execute([(int) $_GET['ubah']]);
    $baris = $stmt->fetch();
    if ($baris) {
        $form = $baris;
    } else {
        $pesan = 'Pemasok yang akan diubah tidak ditemukan.';
    }
}

$daftar = $pdo->query('SELECT id_pemasok, nama_pemasok, no_hp, email, alamat FROM pemasok ORDER BY nama_pemasok')->fetchAll();
$sedang_ubah = (int) $form['id_pemasok'] > 0;
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Kelola Pemasok</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="container">
    <h2>Kelola Pemasok</h2>
    <a href="index.php">&larr; Kembali ke dashboard</a>

    <?php if ($pesan !== ''): ?><p class="pesan"><?= htmlspecialchars($pesan) ?></p><?php endif; ?>
    <?php foreach ($errors as $e): ?><p class="pesan pesan-error"><?= htmlspecialchars($e) ?></p><?php endforeach; ?>

    <table>
        <tr><th>Nama Pemasok</th><th>No. HP</th><th>Email</th><th>Alamat</th><th>Aksi</th></tr>
        <?php if (!$daftar): ?><tr><td colspan="5">Belum ada data pemasok.</td></tr><?php endif; ?>
        <?php foreach ($daftar as $d): ?>
        <tr>
            <td><?= htmlspecialchars($d['nama_pemasok']) ?></td>
            <td><?= htmlspecialchars($d['no_hp']) ?></td>
            <td><?= htmlspecialchars($d['email'] ?? '-') ?></td>
            <td><?= htmlspecialchars($d['alamat'] ?? '-') ?></td>
            <td style="display:flex; gap:8px; align-items:center;">
                <a href="?ubah=<?= (int) $d['id_pemasok'] ?>">Ubah</a> |
                <form method="post" style="display:inline; margin:0;" onsubmit="return confirm('Yakin hapus pemasok ini?');">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id_pemasok" value="<?= (int) $d['id_pemasok'] ?>">
                    <button type="submit" class="btn-hapus">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>

    <h3><?= $sedang_ubah ? 'Ubah Pemasok' : 'Tambah Pemasok' ?></h3>
    <!-- novalidate: supaya yang tampil adalah pesan validasi dari SERVER, bukan dari browser -->
    <form method="post" novalidate>
        <?php if ($sedang_ubah): ?><input type="hidden" name="id_pemasok" value="<?= (int) $form['id_pemasok'] ?>"><?php endif; ?>
        <input type="text" name="nama_pemasok" placeholder="Nama pemasok" maxlength="120" value="<?= htmlspecialchars($form['nama_pemasok']) ?>">
        <input type="text" name="no_hp" placeholder="No. HP (contoh: 081234567890)" maxlength="20" value="<?= htmlspecialchars($form['no_hp']) ?>">
        <input type="text" name="email" placeholder="Email (opsional)" maxlength="120" value="<?= htmlspecialchars($form['email']) ?>">
        <input type="text" name="alamat" placeholder="Alamat (opsional)" maxlength="300" value="<?= htmlspecialchars($form['alamat']) ?>">
        <button type="submit"><?= $sedang_ubah ? 'Simpan Perubahan' : 'Simpan' ?></button>
        <?php if ($sedang_ubah): ?><a href="pemasok.php">Batal</a><?php endif; ?>
    </form>
</div>
</body>
</html>
