<?php
// Menu navigasi bersama - Tugas 9, putaran integrasi 2 (integrator: Luis)
// [AI] prompt (Tugas 9): "Buat menu navigasi bersama PHP native yang tampil otomatis di semua halaman modul setelah login: menu hanya menampilkan halaman yang boleh diakses peran pengguna, menandai halaman aktif, menampilkan nama dan peran, dan tombol keluar. Pasang lewat output buffering agar tidak perlu mengedit setiap halaman, dan jangan menyentuh respons JSON, CSV, atau berkas."
// Dipasang dari wajib_login() di config/auth.php, jadi tiap halaman yang sudah memanggil
// wajib_login() / wajib_role() otomatis mendapat menu yang sama.

// Daftar menu: berkas => [label, peran yang boleh]. Harus sama dengan wajib_role() di tiap halaman.
function daftar_menu(): array
{
    return [
        'index.php'            => ['Dashboard',        ['admin', 'kasir', 'produksi']],
        'pelanggan.php'        => ['Pelanggan',        ['admin', 'kasir']],
        'produk.php'           => ['Produk',           ['admin', 'kasir']],
        'pesanan.php'          => ['Pesanan',          ['admin', 'kasir']],
        'pembayaran.php'       => ['Pembayaran',       ['admin', 'kasir']],
        'pengiriman.php'       => ['Pengiriman',       ['admin', 'kasir']],
        'produksi.php'         => ['Status Produksi',  ['admin', 'produksi']],
        'catatan_produksi.php' => ['Catatan Produksi', ['admin', 'produksi']],
        'stok_bahan.php'       => ['Stok Bahan',       ['admin', 'produksi']],
        'pemasok.php'          => ['Pemasok',          ['admin']],
        'laporan.php'          => ['Laporan',          ['admin']],
        'pengguna.php'         => ['Pengguna',         ['admin']],
    ];
}

function html_menu(): string
{
    $role = $_SESSION['role'] ?? '';
    $aktif = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

    $out = '<style>'
         . '.navbar{max-width:900px;margin:0 auto 14px;background:#1c1c1c;border-radius:8px;padding:10px 14px;'
         . 'display:flex;flex-wrap:wrap;gap:6px 14px;align-items:center;border-bottom:3px solid #ffc400}'
         . '.navbar a{color:#f5f5f5;text-decoration:none;font-size:14px;padding:3px 6px;border-radius:4px}'
         . '.navbar a:hover{background:#333}.navbar a.aktif{background:#ffc400;color:#000;font-weight:bold}'
         . '.navbar .kanan{margin-left:auto;font-size:13px;color:#ccc}'
         . '</style><nav class="navbar">';
    foreach (daftar_menu() as $berkas => [$label, $boleh]) {
        if (in_array($role, $boleh, true)) {
            $out .= '<a href="' . $h($berkas) . '"' . ($berkas === $aktif ? ' class="aktif"' : '') . '>' . $h($label) . '</a>';
        }
    }
    $out .= '<span class="kanan">' . $h($_SESSION['nama'] ?? '') . ' (' . $h($role) . ') &middot; <a href="logout.php">Keluar</a></span></nav>';
    return $out;
}

// Pasang menu ke halaman HTML saja (yang punya <body>). JSON, CSV, dan berkas tidak punya
// <body>, jadi tidak tersentuh. Dashboard (index.php) sudah punya sapaan sendiri, dilewati.
function pasang_nav(): void
{
    static $terpasang = false;
    if ($terpasang || basename($_SERVER['SCRIPT_NAME'] ?? '') === 'index.php') {
        return;
    }
    $terpasang = true;
    ob_start(function (string $isi): string {
        // Lewati respons yang bukan HTML (JSON, CSV, berkas): cek header Content-Type yang sudah diset
        foreach (headers_list() as $header) {
            if (stripos($header, 'Content-Type:') === 0 && stripos($header, 'text/html') === false) {
                return $isi;
            }
        }
        if (stripos($isi, '<body') === false) {
            return $isi;
        }
        return preg_replace('/<body[^>]*>/i', '$0' . html_menu_escape(), $isi, 1) ?? $isi;
    });
}

// preg_replace memakai $ dan \ khusus pada penggantian; amankan teks menu.
function html_menu_escape(): string
{
    return strtr(html_menu(), ['\\' => '\\\\', '$' => '\\$']);
}
