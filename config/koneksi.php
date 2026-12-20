<?php
// Modul Autentikasi & Konfigurasi - PIC: Dominicus Luis Filipe Saceira (23083000033)
// [AI] prompt: "Ubah koneksi PDO PHP native agar membaca host, nama database, user, dan password dari file .env dan tidak menampilkan pesan error asli ke pengguna."
// [AI] prompt: "Ganti parse_ini_file dengan pembaca .env sederhana yang mengabaikan komentar # dan ; supaya tidak muncul warning syntax error."
// Konfigurasi dibaca dari file .env (tidak di-commit). Bila .env tidak ada, dipakai nilai bawaan XAMPP.

require_once __DIR__ . '/error.php'; // Tugas 9: error handler terpusat (log + pesan ramah)

$env = [];
$fileEnv = __DIR__ . '/../.env';
if (is_readable($fileEnv)) {
    // Pembaca .env sederhana: abaikan baris kosong dan komentar (# atau ;), format KUNCI=nilai
    foreach (file($fileEnv, FILE_IGNORE_NEW_LINES) as $baris) {
        $baris = trim($baris);
        if ($baris === '' || $baris[0] === '#' || $baris[0] === ';' || strpos($baris, '=') === false) {
            continue;
        }
        [$kunci, $nilai] = explode('=', $baris, 2);
        $env[trim($kunci)] = trim($nilai, " \t\"'");
    }
}

$host   = $env['DB_HOST'] ?? 'localhost';
$dbname = $env['DB_NAME'] ?? 'sablon_db';
$user   = $env['DB_USER'] ?? 'root';
$pass   = $env['DB_PASS'] ?? '';

// Batas tidak aktif (detik) dipakai oleh config/auth.php
// Hanya untuk demo Tugas 9: bila UJI_TRANSAKSI=1 di .env, pembuatan pesanan sengaja digagalkan
// di tengah transaksi untuk membuktikan ROLLBACK. Wajib 0 / dihapus di penggunaan nyata.
define('UJI_TRANSAKSI', ($env['UJI_TRANSAKSI'] ?? '0') === '1');

define('SESSION_TIMEOUT', (int)($env['SESSION_TIMEOUT'] ?? 1800));

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false, // prepared statement asli dari MySQL
    ]);
} catch (PDOException $e) {
    // Detail error hanya ke log server, bukan ke layar pengguna
    error_log('Koneksi database gagal: ' . $e->getMessage());
    http_response_code(500);
    die('Sistem sedang bermasalah. Silakan coba beberapa saat lagi.');
}
