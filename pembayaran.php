<?php
// Modul Pembayaran lengkap + unggah bukti transfer (Modul Tahap 2)
// PIC: Imbran Doni Muar (23083000034)
// [AI] prompt: "Buat ulang pembayaran.php PHP native dengan PDO prepared statement: tambah, ubah, dan hapus pembayaran untuk tabel pembayaran (id_pesanan, jumlah_bayar, jenis dp/pelunasan, tgl_bayar). Akses admin dan kasir; hapus hanya admin. Role dicek di server."
// [AI] prompt: "Tambahkan validasi di server: jumlah wajib angka bulat lebih dari 0 dan tidak boleh melebihi sisa tagihan pesanan, jenis hanya dp atau pelunasan, tanggal bayar format valid, tidak di masa depan, dan tidak sebelum tanggal pesan. Pesan error spesifik dan isian yang benar tetap tampil."
// [AI] prompt: "Tambahkan unggah bukti transfer (opsional): whitelist ekstensi jpg, jpeg, png, pdf; cek MIME asli dengan finfo; maksimal 2 MB; nama file acak dengan random_bytes; simpan di folder khusus uploads/bukti yang tidak bisa diakses langsung; simpan path dan metadata di database; file hanya ditampilkan lewat skrip setelah cek role."
require 'config/auth.php';
wajib_role(['admin', 'kasir']);   // dicek di server pada setiap request
require 'config/koneksi.php';

const BUKTI_DIR   = __DIR__ . '/uploads/bukti/';
const BUKTI_MAKS  = 2097152; // 2 MB
// Whitelist: ekstensi => MIME asli yang diizinkan
const BUKTI_IZIN  = [
    'jpg'  => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png'  => ['image/png'],
    'pdf'  => ['application/pdf'],
];

// Siapkan folder unggahan; .htaccess menolak akses langsung lewat URL.
function siapkan_folder_bukti(): bool {
    if (!is_dir(BUKTI_DIR) && !@mkdir(BUKTI_DIR, 0755, true)) {
        return false;
    }
    $ht = BUKTI_DIR . '.htaccess';
    if (!is_file($ht)) {
        @file_put_contents($ht, "Require all denied\n");
    }
    return is_dir(BUKTI_DIR) && is_writable(BUKTI_DIR);
}

function rupiah(int $n): string {
    return 'Rp ' . number_format($n, 0, ',', '.');
}

// Data pesanan + sisa tagihan. $kecuali = id_bayar yang sedang diubah (tidak dihitung).
function ambil_pesanan(PDO $pdo, int $id_pesanan, int $kecuali = 0): ?array {
    $stmt = $pdo->prepare(
        'SELECT p.id_pesanan, p.tgl_pesan, p.total_harga, pl.nama AS nama_pelanggan,
                p.total_harga - COALESCE((SELECT SUM(b.jumlah_bayar) FROM pembayaran b
                                          WHERE b.id_pesanan = p.id_pesanan AND b.id_bayar <> ?), 0) AS sisa
         FROM pesanan p JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
         WHERE p.id_pesanan = ?'
    );
    $stmt->execute([$kecuali, $id_pesanan]);
    $r = $stmt->fetch();
    return $r ?: null;
}

// Validasi isian pembayaran. Mengembalikan daftar pesan error (kosong = valid).
function validasi_pembayaran(array $in, int $sisa, string $tgl_pesan, string $hari_ini): array {
    $err = [];

    $jumlah = $in['jumlah_bayar'];
    if ($jumlah === '') {
        $err[] = 'Jumlah bayar wajib diisi.';
    } elseif (!ctype_digit($jumlah) || strlen($jumlah) > 10) {
        $err[] = 'Jumlah bayar harus berupa angka bulat tanpa titik atau huruf.';
    } elseif ((int) $jumlah < 1) {
        $err[] = 'Jumlah bayar harus lebih dari 0.';
    } elseif ((int) $jumlah > $sisa) {
        $err[] = 'Jumlah bayar (' . rupiah((int) $jumlah) . ') melebihi sisa tagihan ' . rupiah($sisa) . '.';
    }

    if (!in_array($in['jenis'], ['dp', 'pelunasan'], true)) {
        $err[] = 'Jenis pembayaran harus dipilih: dp atau pelunasan.';
    }

    // [AI] prompt (Tugas 10, BUG-02): "Pembayaran jenis pelunasan diterima walau jumlahnya jauh lebih kecil dari sisa tagihan. Tambahkan validasi di server: jenis pelunasan hanya boleh bila jumlah sama dengan sisa tagihan; pembayaran sebagian harus memakai jenis dp. Pesan error jelas."
    if ($in['jenis'] === 'pelunasan' && ctype_digit($jumlah) && (int) $jumlah >= 1 && (int) $jumlah <= $sisa && (int) $jumlah !== $sisa) {
        $err[] = 'Pelunasan harus sama dengan sisa tagihan (' . rupiah($sisa) . '). Untuk pembayaran sebagian, pilih jenis DP.';
    }

    $tgl = $in['tgl_bayar'];
    if ($tgl === '') {
        $err[] = 'Tanggal bayar wajib diisi.';
    } else {
        $d = DateTime::createFromFormat('Y-m-d', $tgl);
        if (!$d || $d->format('Y-m-d') !== $tgl) {
            $err[] = 'Format tanggal bayar tidak valid (gunakan tahun-bulan-tanggal).';
        } elseif ($tgl > $hari_ini) {
            $err[] = 'Tanggal bayar tidak boleh di masa depan.';
        } elseif ($tgl < $tgl_pesan) {
            $err[] = 'Tanggal bayar tidak boleh sebelum tanggal pesan (' . $tgl_pesan . ').';
        }
    }
    return $err;
}

// Validasi berkas bukti (opsional). Hasil: ['ada'=>bool, 'err'=>[], 'ext'=>, 'mime'=>, 'ukuran'=>, 'asli'=>]
function validasi_bukti(?array $f): array {
    $h = ['ada' => false, 'err' => [], 'ext' => '', 'mime' => '', 'ukuran' => 0, 'asli' => ''];
    if ($f === null || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $h; // tidak mengunggah: boleh
    }
    $h['ada'] = true;
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
        $h['err'][] = 'Ukuran bukti transfer maksimal 2 MB.';
        return $h;
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        $h['err'][] = 'Unggah bukti transfer gagal. Silakan pilih file dan coba lagi.';
        return $h;
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        $h['err'][] = 'Berkas bukti transfer tidak valid.';
        return $h;
    }
    if ($f['size'] > BUKTI_MAKS) {
        $h['err'][] = 'Ukuran bukti transfer maksimal 2 MB.';
        return $h;
    }
    if ($f['size'] < 1) {
        $h['err'][] = 'Berkas bukti transfer kosong.';
        return $h;
    }
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!isset(BUKTI_IZIN[$ext])) {
        $h['err'][] = 'Tipe file bukti tidak diizinkan. Gunakan JPG, JPEG, PNG, atau PDF.';
        return $h;
    }
    // Cek isi file yang sebenarnya, bukan hanya nama atau tipe kiriman browser
    $fi = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $fi->file($f['tmp_name']);
    if (!in_array($mime, BUKTI_IZIN[$ext], true)) {
        $h['err'][] = 'Isi file tidak sesuai ekstensinya. Hanya gambar JPG/PNG atau dokumen PDF asli yang diterima.';
        return $h;
    }
    $h['ext'] = $ext;
    $h['mime'] = $mime;
    $h['ukuran'] = (int) $f['size'];
    $h['asli'] = mb_substr(preg_replace('/[^A-Za-z0-9._ -]/', '_', basename($f['name'])), 0, 150);
    return $h;
}

function hapus_berkas_bukti(?string $nama): void {
    if ($nama && preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|pdf)$/', $nama)) {
        @unlink(BUKTI_DIR . $nama);
    }
}

$hari_ini = date('Y-m-d');
$adalah_admin = ($_SESSION['role'] ?? '') === 'admin';

// ---- Tampilkan bukti: hanya lewat skrip ini, setelah cek role di atas ----
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['bukti'])) {
    $stmt = $pdo->prepare('SELECT bukti_file, bukti_mime, bukti_nama_asli FROM pembayaran WHERE id_bayar = ?');
    $stmt->execute([(int) $_GET['bukti']]);
    $b = $stmt->fetch();
    $path = ($b && $b['bukti_file'] && preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|pdf)$/', $b['bukti_file']))
        ? BUKTI_DIR . $b['bukti_file'] : '';
    if ($path === '' || !is_file($path)) {
        http_response_code(404);
        die('Bukti transfer tidak ditemukan.');
    }
    header('Content-Type: ' . $b['bukti_mime']);
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: inline; filename="' . str_replace('"', '', $b['bukti_nama_asli']) . '"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}

$errors = [];
$pesan = '';
$form = ['id_bayar' => 0, 'id_pesanan' => 0, 'jumlah_bayar' => '', 'jenis' => '', 'tgl_bayar' => $hari_ini];
$bukti_lama = null; // nama berkas bukti pada data yang sedang diubah

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Jika ukuran kiriman melebihi batas PHP, $_POST kosong sama sekali
    if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $errors[] = 'Ukuran data yang dikirim terlalu besar. Bukti transfer maksimal 2 MB.';
    } else {
        $aksi = $_POST['aksi'] ?? 'simpan';

        if ($aksi === 'hapus') {
            if (!$adalah_admin) {
                http_response_code(403);
                $errors[] = 'Hanya admin yang boleh menghapus pembayaran.';
            } else {
                $id = (int) ($_POST['id_bayar'] ?? 0);
                $s = $pdo->prepare('SELECT bukti_file FROM pembayaran WHERE id_bayar = ?');
                $s->execute([$id]);
                $lama = $s->fetchColumn();
                $stmt = $pdo->prepare('DELETE FROM pembayaran WHERE id_bayar = ?');
                $stmt->execute([$id]);
                if ($stmt->rowCount() > 0) {
                    hapus_berkas_bukti($lama ?: null);
                    $pesan = 'Pembayaran berhasil dihapus.';
                } else {
                    $pesan = 'Pembayaran tidak ditemukan.';
                }
            }
        } else {
            $form = [
                'id_bayar'     => (int) ($_POST['id_bayar'] ?? 0),
                'id_pesanan'   => (int) ($_POST['id_pesanan'] ?? 0),
                'jumlah_bayar' => trim($_POST['jumlah_bayar'] ?? ''),
                'jenis'        => trim($_POST['jenis'] ?? ''),
                'tgl_bayar'    => trim($_POST['tgl_bayar'] ?? ''),
            ];
            $ps = null;
            if ($form['id_bayar'] > 0) {
                // Mode ubah: pesanan diambil dari database, bukan dari kiriman form
                $s = $pdo->prepare('SELECT id_pesanan, bukti_file FROM pembayaran WHERE id_bayar = ?');
                $s->execute([$form['id_bayar']]);
                $lama = $s->fetch();
                if (!$lama) {
                    $errors[] = 'Pembayaran yang akan diubah tidak ditemukan.';
                } else {
                    $form['id_pesanan'] = (int) $lama['id_pesanan'];
                    $bukti_lama = $lama['bukti_file'];
                }
            }
            if (!$errors) {
                if ($form['id_pesanan'] < 1) {
                    $errors[] = 'Pesanan wajib dipilih.';
                } else {
                    $ps = ambil_pesanan($pdo, $form['id_pesanan'], $form['id_bayar']);
                    if (!$ps) {
                        $errors[] = 'Pesanan yang dipilih tidak ditemukan.';
                    } elseif ((int) $ps['sisa'] <= 0) {
                        $errors[] = 'Pesanan #' . $ps['id_pesanan'] . ' sudah lunas, tidak bisa menerima pembayaran baru.';
                    }
                }
            }
            $bukti = validasi_bukti($_FILES['bukti'] ?? null);
            if ($ps && (int) $ps['sisa'] > 0) {
                $errors = array_merge($errors, validasi_pembayaran($form, (int) $ps['sisa'], $ps['tgl_pesan'], $hari_ini));
            }
            $errors = array_merge($errors, $bukti['err']);

            $nama_baru = null;
            if (!$errors && $bukti['ada']) {
                if (!siapkan_folder_bukti()) {
                    $errors[] = 'Folder penyimpanan bukti tidak dapat dibuat atau ditulis. Hubungi admin.';
                } else {
                    $nama_baru = bin2hex(random_bytes(16)) . '.' . $bukti['ext'];
                    if (!move_uploaded_file($_FILES['bukti']['tmp_name'], BUKTI_DIR . $nama_baru)) {
                        $errors[] = 'Bukti transfer gagal disimpan. Silakan coba lagi.';
                        $nama_baru = null;
                    }
                }
            }

            if (!$errors) {
                try {
                    if ($form['id_bayar'] > 0) {
                        if ($nama_baru !== null) {
                            $stmt = $pdo->prepare('UPDATE pembayaran SET jumlah_bayar = ?, jenis = ?, tgl_bayar = ?, bukti_file = ?, bukti_nama_asli = ?, bukti_mime = ?, bukti_ukuran = ? WHERE id_bayar = ?');
                            $stmt->execute([(int) $form['jumlah_bayar'], $form['jenis'], $form['tgl_bayar'], $nama_baru, $bukti['asli'], $bukti['mime'], $bukti['ukuran'], $form['id_bayar']]);
                            hapus_berkas_bukti($bukti_lama); // ganti bukti: berkas lama dibuang
                        } else {
                            $stmt = $pdo->prepare('UPDATE pembayaran SET jumlah_bayar = ?, jenis = ?, tgl_bayar = ? WHERE id_bayar = ?');
                            $stmt->execute([(int) $form['jumlah_bayar'], $form['jenis'], $form['tgl_bayar'], $form['id_bayar']]);
                        }
                        $pesan = 'Pembayaran berhasil diubah.';
                    } else {
                        $stmt = $pdo->prepare('INSERT INTO pembayaran (id_pesanan, jumlah_bayar, jenis, tgl_bayar, bukti_file, bukti_nama_asli, bukti_mime, bukti_ukuran) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                        $stmt->execute([
                            $form['id_pesanan'], (int) $form['jumlah_bayar'], $form['jenis'], $form['tgl_bayar'],
                            $nama_baru, $nama_baru ? $bukti['asli'] : null, $nama_baru ? $bukti['mime'] : null, $nama_baru ? $bukti['ukuran'] : null,
                        ]);
                        $pesan = 'Pembayaran berhasil disimpan.';
                    }
                    $form = ['id_bayar' => 0, 'id_pesanan' => 0, 'jumlah_bayar' => '', 'jenis' => '', 'tgl_bayar' => $hari_ini];
                } catch (PDOException $e) {
                    hapus_berkas_bukti($nama_baru); // database gagal: jangan tinggalkan berkas yatim
                    error_log('pembayaran.php: ' . $e->getMessage());
                    $errors[] = 'Data gagal disimpan karena gangguan sistem. Silakan coba lagi.';
                }
            }
        }
    }
}

// Buka form ubah: ?ubah=ID
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['ubah'])) {
    $stmt = $pdo->prepare('SELECT id_bayar, id_pesanan, jumlah_bayar, jenis, tgl_bayar, bukti_file FROM pembayaran WHERE id_bayar = ?');
    $stmt->execute([(int) $_GET['ubah']]);
    $baris = $stmt->fetch();
    if ($baris) {
        $bukti_lama = $baris['bukti_file'];
        unset($baris['bukti_file']);
        $form = array_map('strval', $baris);
        $form['id_bayar'] = (int) $form['id_bayar'];
        $form['id_pesanan'] = (int) $form['id_pesanan'];
    } else {
        $pesan = 'Pembayaran yang akan diubah tidak ditemukan.';
    }
}
$sedang_ubah = (int) $form['id_bayar'] > 0;

// Pada mode ubah dan setelah error, ambil data bukti yang tersimpan untuk ditampilkan
if ($sedang_ubah && $bukti_lama === null) {
    $s = $pdo->prepare('SELECT bukti_file FROM pembayaran WHERE id_bayar = ?');
    $s->execute([$form['id_bayar']]);
    $bukti_lama = $s->fetchColumn() ?: null;
}
$pesanan_ubah = $sedang_ubah ? ambil_pesanan($pdo, (int) $form['id_pesanan'], (int) $form['id_bayar']) : null;

// Riwayat pembayaran
$riwayat = $pdo->query(
    'SELECT b.id_bayar, b.id_pesanan, b.jumlah_bayar, b.jenis, b.tgl_bayar, b.bukti_file, b.bukti_nama_asli, pl.nama AS nama_pelanggan
     FROM pembayaran b JOIN pesanan p ON p.id_pesanan = b.id_pesanan JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
     ORDER BY b.tgl_bayar DESC, b.id_bayar DESC'
)->fetchAll();

// Pesanan yang masih punya sisa tagihan (untuk pilihan pada form tambah)
$belum_lunas = $pdo->query(
    'SELECT t.id_pesanan, t.nama_pelanggan, t.sisa FROM (
        SELECT p.id_pesanan, pl.nama AS nama_pelanggan,
               p.total_harga - COALESCE((SELECT SUM(b.jumlah_bayar) FROM pembayaran b WHERE b.id_pesanan = p.id_pesanan), 0) AS sisa
        FROM pesanan p JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
     ) t WHERE t.sisa > 0 ORDER BY t.id_pesanan'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Pembayaran</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="container">
    <h2>Pembayaran</h2>
    <a href="index.php">&larr; Kembali ke dashboard</a>

    <?php if ($pesan !== ''): ?><p class="pesan"><?= htmlspecialchars($pesan) ?></p><?php endif; ?>
    <?php foreach ($errors as $e): ?><p class="pesan pesan-error"><?= htmlspecialchars($e) ?></p><?php endforeach; ?>

    <table>
        <tr><th>Pesanan</th><th>Pelanggan</th><th>Tanggal</th><th>Jenis</th><th>Jumlah</th><th>Bukti</th><th>Aksi</th></tr>
        <?php if (!$riwayat): ?><tr><td colspan="7">Belum ada pembayaran.</td></tr><?php endif; ?>
        <?php foreach ($riwayat as $r): ?>
        <tr>
            <td>#<?= (int) $r['id_pesanan'] ?></td>
            <td><?= htmlspecialchars($r['nama_pelanggan']) ?></td>
            <td><?= htmlspecialchars($r['tgl_bayar']) ?></td>
            <td><?= htmlspecialchars($r['jenis']) ?></td>
            <td><?= rupiah((int) $r['jumlah_bayar']) ?></td>
            <td>
                <?php if ($r['bukti_file']): ?>
                    <a href="?bukti=<?= (int) $r['id_bayar'] ?>" target="_blank">Lihat</a>
                <?php else: ?>-<?php endif; ?>
            </td>
            <td style="display:flex; gap:8px; align-items:center;">
                <a href="?ubah=<?= (int) $r['id_bayar'] ?>">Ubah</a>
                <?php if ($adalah_admin): ?>
                | <form method="post" style="display:inline; margin:0;" onsubmit="return confirm('Yakin hapus pembayaran ini?');">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id_bayar" value="<?= (int) $r['id_bayar'] ?>">
                    <button type="submit" class="btn-hapus">Hapus</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>

    <h3><?= $sedang_ubah ? 'Ubah Pembayaran' : 'Catat Pembayaran' ?></h3>
    <!-- novalidate: supaya yang tampil adalah pesan validasi dari SERVER, bukan dari browser -->
    <form method="post" enctype="multipart/form-data" novalidate>
        <?php if ($sedang_ubah): ?>
            <input type="hidden" name="id_bayar" value="<?= (int) $form['id_bayar'] ?>">
            <p>Pesanan #<?= (int) $form['id_pesanan'] ?><?= $pesanan_ubah ? ' - ' . htmlspecialchars($pesanan_ubah['nama_pelanggan']) . ' (sisa tagihan maksimal ' . rupiah((int) $pesanan_ubah['sisa']) . ')' : '' ?></p>
        <?php else: ?>
            <select name="id_pesanan">
                <option value="0">-- Pilih pesanan --</option>
                <?php foreach ($belum_lunas as $p): ?>
                <option value="<?= (int) $p['id_pesanan'] ?>" <?= (int) $form['id_pesanan'] === (int) $p['id_pesanan'] ? 'selected' : '' ?>>
                    #<?= (int) $p['id_pesanan'] ?> - <?= htmlspecialchars($p['nama_pelanggan']) ?> (sisa <?= rupiah((int) $p['sisa']) ?>)
                </option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <input type="text" name="jumlah_bayar" inputmode="numeric" placeholder="Jumlah bayar (angka)" maxlength="12" value="<?= htmlspecialchars($form['jumlah_bayar']) ?>">
        <select name="jenis">
            <option value="">-- Jenis --</option>
            <option value="dp" <?= $form['jenis'] === 'dp' ? 'selected' : '' ?>>DP</option>
            <option value="pelunasan" <?= $form['jenis'] === 'pelunasan' ? 'selected' : '' ?>>Pelunasan</option>
        </select>
        <input type="date" name="tgl_bayar" max="<?= $hari_ini ?>" value="<?= htmlspecialchars($form['tgl_bayar']) ?>">
        <label style="display:block; margin:8px 0;">Bukti transfer (opsional, JPG/PNG/PDF maks. 2 MB):
            <input type="file" name="bukti" accept=".jpg,.jpeg,.png,.pdf">
        </label>
        <?php if ($sedang_ubah && $bukti_lama): ?>
            <p>Bukti saat ini: <a href="?bukti=<?= (int) $form['id_bayar'] ?>" target="_blank">Lihat</a>. Pilih file baru hanya jika ingin menggantinya.</p>
        <?php endif; ?>
        <button type="submit"><?= $sedang_ubah ? 'Simpan Perubahan' : 'Simpan' ?></button>
        <?php if ($sedang_ubah): ?><a href="pembayaran.php">Batal</a><?php endif; ?>
    </form>
</div>
</body>
</html>
