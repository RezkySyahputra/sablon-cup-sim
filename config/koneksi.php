<?php
// Modul Autentikasi & Konfigurasi - PIC: Dominicus Luis Filipe Saceira (23083000033)
// [AI] prompt: "Ubah koneksi PDO PHP native agar membaca host, nama database, user, dan password dari file .env (parse_ini_file) dan tidak menampilkan pesan error asli ke pengguna."
// Konfigurasi dibaca dari file .env (tidak di-commit). Bila .env tidak ada, dipakai nilai bawaan XAMPP.

$env = [];
$fileEnv = __DIR__ . '/../.env';
if (is_readable($fileEnv)) {
    $env = parse_ini_file($fileEnv, false, INI_SCANNER_RAW) ?: [];
}

$host   = $env['DB_HOST'] ?? 'localhost';
$dbname = $env['DB_NAME'] ?? 'sablon_db';
$user   = $env['DB_USER'] ?? 'root';
$pass   = $env['DB_PASS'] ?? '';

// Batas tidak aktif (detik) dipakai oleh config/auth.php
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
