<?php
// Modul Autentikasi & Hak Akses - PIC: Dominicus Luis Filipe Saceira (23083000033)
// [AI] prompt: "Buat helper session PHP yang aman: cookie httponly dan samesite, timeout tidak aktif, session_regenerate_id saat login, logout yang menghapus session dan cookie, serta fungsi wajib_login dan wajib_role yang dicek di server dengan kode 403."
// Panggil require 'config/auth.php' di baris paling atas halaman yang butuh login.

require_once __DIR__ . '/nav.php'; // Tugas 9: menu bersama untuk semua halaman

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,          // hilang saat browser ditutup
        'path'     => '/',
        'httponly' => true,       // tidak bisa dibaca JavaScript
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Dipanggil sekali setelah username & password terbukti benar.
function mulai_sesi(array $user): void {
    session_regenerate_id(true); // ID baru -> mencegah session fixation
    $_SESSION['id_user']       = $user['id_user'];
    $_SESSION['nama']          = $user['nama'];
    $_SESSION['role']          = $user['role'];
    $_SESSION['last_activity'] = time();
}

// Hapus data session, cookie, dan session di server.
function akhiri_sesi(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $c = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $c['path'], $c['domain'], $c['secure'], $c['httponly']);
    }
    session_destroy();
}

function wajib_login(): void {
    // Batas tidak aktif: nilai dari .env (lewat koneksi.php), bawaan 30 menit
    $batas_idle = defined('SESSION_TIMEOUT') ? SESSION_TIMEOUT : 1800;
    if (!isset($_SESSION['id_user'])) {
        header('Location: login.php');
        exit;
    }
    // Timeout: terlalu lama tidak ada aktivitas -> logout otomatis
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $batas_idle) {
        akhiri_sesi();
        header('Location: login.php?timeout=1');
        exit;
    }
    $_SESSION['last_activity'] = time();
    pasang_nav(); // menu seragam di semua modul (tidak untuk JSON/CSV/berkas)
}

// Contoh: wajib_role(['admin', 'kasir']) -> hanya admin & kasir yang boleh akses.
// Pengecekan di SERVER pada setiap request, bukan hanya menyembunyikan menu.
function wajib_role(array $role_diizinkan): void {
    wajib_login();
    if (!in_array($_SESSION['role'], $role_diizinkan, true)) {
        http_response_code(403);
        die('Akses ditolak. Halaman ini hanya untuk peran: ' . implode(', ', $role_diizinkan));
    }
}
