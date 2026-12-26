<?php
// Modul Stok Bahan (Modul Tahap 2) - PIC: Muh Rezky Syahputra (23083000023)
// [AI] prompt: "Buatkan halaman CRUD stok bahan baku PHP native dengan PDO prepared statement untuk tabel bahan (nama_bahan, satuan, stok, stok_minimal), hanya untuk role admin dan produksi."
// [AI] prompt: "Tambahkan validasi di server: nama wajib 3-100 karakter dan unik, satuan harus dari daftar yang diizinkan, stok dan stok minimal harus angka bulat 0 sampai 1.000.000, pesan error spesifik, dan isian yang benar tetap tampil. Beri penanda Menipis bila stok <= stok minimal."
require 'config/auth.php';
wajib_role(['admin', 'produksi']);   // dicek di server pada setiap request
require 'config/koneksi.php';

$daftar_satuan = ['pcs', 'lembar', 'roll', 'botol', 'kg', 'liter'];
const BATAS_ANGKA = 1000000;

// Mengembalikan daftar pesan error (kosong = valid)
function validasi_bahan(array $in, array $satuan_ok): array {
    $err = [];
    $nama = $in['nama_bahan'];
    if ($nama === '') {
        $err[] = 'Nama bahan wajib diisi.';
    } elseif (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
        $err[] = 'Nama bahan harus 3 sampai 100 karakter.';
    }
    if (!in_array($in['satuan'], $satuan_ok, true)) {
        $err[] = 'Satuan harus dipilih dari daftar: ' . implode(', ', $satuan_ok) . '.';
    }
    foreach (['stok' => 'Stok', 'stok_minimal' => 'Stok minimal'] as $k => $label) {
        $v = $in[$k];
        if ($v === '') {
            $err[] = "$label wajib diisi.";
        } elseif (!ctype_digit($v) || (int) $v > BATAS_ANGKA) {
            $err[] = "$label harus berupa angka bulat 0 sampai 1.000.000.";
        }
    }
    return $err;
}

$kosong = ['id_bahan' => 0, 'nama_bahan' => '', 'satuan' => '', 'stok' => '', 'stok_minimal' => ''];
$form = $kosong;
$errors = [];
$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? 'simpan';

    if ($aksi === 'hapus') {
        $stmt = $pdo->prepare('DELETE FROM bahan WHERE id_bahan = ?');
        $stmt->execute([(int) ($_POST['id_bahan'] ?? 0)]);
        $pesan = $stmt->rowCount() > 0 ? 'Bahan berhasil dihapus.' : 'Bahan tidak ditemukan.';
    } else {
        $form = [
            'id_bahan'     => (int) ($_POST['id_bahan'] ?? 0),
            'nama_bahan'   => trim($_POST['nama_bahan'] ?? ''),
            'satuan'       => $_POST['satuan'] ?? '',
            'stok'         => trim($_POST['stok'] ?? ''),
            'stok_minimal' => trim($_POST['stok_minimal'] ?? ''),
        ];
        $errors = validasi_bahan($form, $daftar_satuan);

        if (!$errors) {
            // Cek duplikasi nama (kecuali dirinya sendiri saat ubah)
            $cek = $pdo->prepare('SELECT COUNT(*) FROM bahan WHERE nama_bahan = ? AND id_bahan <> ?');
            $cek->execute([$form['nama_bahan'], $form['id_bahan']]);
            if ($cek->fetchColumn() > 0) {
                $errors[] = 'Bahan "' . $form['nama_bahan'] . '" sudah terdaftar.';
            }
        }

        if (!$errors) {
            $data = [$form['nama_bahan'], $form['satuan'], (int) $form['stok'], (int) $form['stok_minimal']];
            if ($form['id_bahan'] > 0) {
                $pdo->prepare('UPDATE bahan SET nama_bahan = ?, satuan = ?, stok = ?, stok_minimal = ? WHERE id_bahan = ?')
                    ->execute([...$data, $form['id_bahan']]);
                $pesan = 'Data bahan berhasil diubah.';
            } else {
                $pdo->prepare('INSERT INTO bahan (nama_bahan, satuan, stok, stok_minimal) VALUES (?, ?, ?, ?)')
                    ->execute($data);
                $pesan = 'Bahan berhasil ditambahkan.';
            }
            $form = $kosong;
        }
    }
}

// Buka form ubah: ?ubah=ID
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['ubah'])) {
    $stmt = $pdo->prepare('SELECT id_bahan, nama_bahan, satuan, stok, stok_minimal FROM bahan WHERE id_bahan = ?');
    $stmt->execute([(int) $_GET['ubah']]);
    $baris = $stmt->fetch();
    if ($baris) {
        $form = $baris;
    } else {
        $pesan = 'Bahan yang akan diubah tidak ditemukan.';
    }
}

$daftar = $pdo->query('SELECT id_bahan, nama_bahan, satuan, stok, stok_minimal FROM bahan ORDER BY nama_bahan')->fetchAll();
$sedang_ubah = (int) $form['id_bahan'] > 0;
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Stok Bahan</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="container">
    <h2>Stok Bahan</h2>
    <a href="index.php">&larr; Kembali ke dashboard</a>

    <?php if ($pesan !== ''): ?><p class="pesan"><?= htmlspecialchars($pesan) ?></p><?php endif; ?>
    <?php foreach ($errors as $e): ?><p class="pesan pesan-error"><?= htmlspecialchars($e) ?></p><?php endforeach; ?>

    <!-- Pencarian tanpa memuat ulang halaman: memanggil endpoint JSON api/bahan.php -->
    <div style="display:flex; gap:8px; margin:12px 0;">
        <input type="text" id="cari" placeholder="Cari nama bahan..." maxlength="60" autocomplete="off">
        <select id="filter-status">
            <option value="semua">Semua status</option>
            <option value="menipis">Menipis</option>
            <option value="aman">Aman</option>
        </select>
    </div>
    <p id="info-cari" class="pesan" hidden></p>

    <table>
        <thead><tr><th>Nama Bahan</th><th>Satuan</th><th>Stok</th><th>Stok Minimal</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody id="isi-tabel">
        <?php if (!$daftar): ?><tr><td colspan="6">Belum ada data bahan.</td></tr><?php endif; ?>
        <?php foreach ($daftar as $d): ?>
        <tr>
            <td><?= htmlspecialchars($d['nama_bahan']) ?></td>
            <td><?= htmlspecialchars($d['satuan']) ?></td>
            <td><?= number_format((int) $d['stok'], 0, ',', '.') ?></td>
            <td><?= number_format((int) $d['stok_minimal'], 0, ',', '.') ?></td>
            <td><?= (int) $d['stok'] <= (int) $d['stok_minimal'] ? 'Menipis' : 'Aman' ?></td>
            <td style="display:flex; gap:8px; align-items:center;">
                <a href="?ubah=<?= (int) $d['id_bahan'] ?>">Ubah</a> |
                <form method="post" style="display:inline; margin:0;" onsubmit="return confirm('Yakin hapus bahan ini?');">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id_bahan" value="<?= (int) $d['id_bahan'] ?>">
                    <button type="submit" class="btn-hapus">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h3><?= $sedang_ubah ? 'Ubah Bahan' : 'Tambah Bahan' ?></h3>
    <!-- novalidate: supaya yang tampil adalah pesan validasi dari SERVER, bukan dari browser -->
    <form method="post" novalidate>
        <?php if ($sedang_ubah): ?><input type="hidden" name="id_bahan" value="<?= (int) $form['id_bahan'] ?>"><?php endif; ?>
        <input type="text" name="nama_bahan" placeholder="Nama bahan" maxlength="120" value="<?= htmlspecialchars($form['nama_bahan']) ?>">
        <select name="satuan">
            <option value="">-- Pilih satuan --</option>
            <?php foreach ($daftar_satuan as $s): ?>
                <option value="<?= $s ?>" <?= $form['satuan'] === $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="stok" placeholder="Stok" inputmode="numeric" value="<?= htmlspecialchars((string) $form['stok']) ?>">
        <input type="text" name="stok_minimal" placeholder="Stok minimal" inputmode="numeric" value="<?= htmlspecialchars((string) $form['stok_minimal']) ?>">
        <button type="submit"><?= $sedang_ubah ? 'Simpan Perubahan' : 'Simpan' ?></button>
        <?php if ($sedang_ubah): ?><a href="stok_bahan.php">Batal</a><?php endif; ?>
    </form>
</div>

<script>
// [AI] prompt: "Tambahkan JavaScript fetch ke api/bahan.php untuk mencari bahan saat mengetik (debounce), menampilkan pesan error sesuai status code 401/403/422/500, dan merender baris tabel tanpa innerHTML."
(function () {
    const kotakCari = document.getElementById('cari');
    const filter = document.getElementById('filter-status');
    const isi = document.getElementById('isi-tabel');
    const info = document.getElementById('info-cari');
    let tunda = null;

    function tampilInfo(teks) {
        info.textContent = teks;
        info.hidden = teks === '';
    }

    function sel(teks) {
        const td = document.createElement('td');
        td.textContent = teks;
        return td;
    }

    function barisBahan(b) {
        const tr = document.createElement('tr');
        tr.appendChild(sel(b.nama_bahan));
        tr.appendChild(sel(b.satuan));
        tr.appendChild(sel(b.stok.toLocaleString('id-ID')));
        tr.appendChild(sel(b.stok_minimal.toLocaleString('id-ID')));
        tr.appendChild(sel(b.status === 'menipis' ? 'Menipis' : 'Aman'));

        const aksi = document.createElement('td');
        aksi.style.cssText = 'display:flex; gap:8px; align-items:center;';
        const ubah = document.createElement('a');
        ubah.href = '?ubah=' + b.id_bahan;
        ubah.textContent = 'Ubah';
        aksi.appendChild(ubah);
        aksi.appendChild(document.createTextNode(' | '));

        const form = document.createElement('form');
        form.method = 'post';
        form.style.cssText = 'display:inline; margin:0;';
        form.addEventListener('submit', function (e) {
            if (!confirm('Yakin hapus bahan ini?')) e.preventDefault();
        });
        [['aksi', 'hapus'], ['id_bahan', b.id_bahan]].forEach(function (p) {
            const h = document.createElement('input');
            h.type = 'hidden'; h.name = p[0]; h.value = p[1];
            form.appendChild(h);
        });
        const tombol = document.createElement('button');
        tombol.type = 'submit'; tombol.className = 'btn-hapus'; tombol.textContent = 'Hapus';
        form.appendChild(tombol);
        aksi.appendChild(form);
        tr.appendChild(aksi);
        return tr;
    }

    async function cari() {
        const params = new URLSearchParams({ q: kotakCari.value.trim(), status: filter.value });
        try {
            const res = await fetch('api/bahan.php?' + params.toString(), {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            });
            const json = await res.json();

            if (res.status === 200) {
                isi.replaceChildren();
                if (json.data.length === 0) {
                    const tr = document.createElement('tr');
                    const td = sel('Tidak ada bahan yang cocok.');
                    td.colSpan = 6;
                    tr.appendChild(td);
                    isi.appendChild(tr);
                } else {
                    json.data.forEach(function (b) { isi.appendChild(barisBahan(b)); });
                }
                tampilInfo('Menampilkan ' + json.jumlah + ' bahan.');
            } else if (res.status === 401) {
                tampilInfo('Sesi berakhir. Silakan login kembali.');
            } else if (res.status === 403) {
                tampilInfo('Anda tidak berhak mengakses data ini.');
            } else if (res.status === 422) {
                tampilInfo(Object.values(json.errors || {}).join(' ') || json.pesan);
            } else {
                tampilInfo('Terjadi kesalahan pada server (kode ' + res.status + ').');
            }
        } catch (err) {
            tampilInfo('Tidak dapat menghubungi server.');
        }
    }

    kotakCari.addEventListener('input', function () {
        clearTimeout(tunda);
        tunda = setTimeout(cari, 300); // debounce: tunggu 0,3 detik setelah berhenti mengetik
    });
    filter.addEventListener('change', cari);
})();
</script>
</body>
</html>
