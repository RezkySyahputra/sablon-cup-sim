<?php
// Penanganan error terpusat - Tugas 9 (PIC integrator putaran 1: Rezky)
// [AI] prompt: "Buat file PHP native yang menangkap semua exception dan error fatal, mencatat detailnya ke logs/app.log, dan menampilkan halaman pesan ramah tanpa stack trace atau isi query kepada pengguna."
// Dipakai lewat config/koneksi.php, jadi otomatis aktif di semua halaman.

date_default_timezone_set('Asia/Jakarta'); // XAMPP bawaan Europe/Berlin: jam log dan tanggal pesanan jadi salah
ini_set('display_errors', '0');          // jangan pernah tampilkan error ke layar
ini_set('log_errors', '0');              // pencatatan dilakukan sendiri di bawah
error_reporting(E_ALL);

/** Catat detail teknis ke logs/app.log (tidak di-commit, lihat .gitignore). */
function catat_log(string $konteks, Throwable|string $e): void
{
    $dir = __DIR__ . '/../logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $isi = $e instanceof Throwable
        ? get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine()
        : $e;
    $baris = sprintf("[%s] %s | user=%s | %s\n", date('Y-m-d H:i:s'), $konteks,
        $_SESSION['id_user'] ?? '-', str_replace(["\r", "\n"], ' ', $isi));
    @file_put_contents($dir . '/app.log', $baris, FILE_APPEND | LOCK_EX);
}

function tampil_error_ramah(): void
{
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Terjadi Kendala</title>'
       . '<link rel="stylesheet" href="style.css"></head><body><div class="container">'
       . '<h2>Maaf, terjadi kendala pada sistem</h2>'
       . '<p>Permintaan Anda belum dapat diproses. Data Anda aman. Silakan coba lagi, '
       . 'atau hubungi admin bila masalah berlanjut.</p>'
       . '<p><a href="index.php">&larr; Kembali ke dashboard</a></p></div></body></html>';
}

set_exception_handler(function (Throwable $e) {
    catat_log('EXCEPTION', $e);
    tampil_error_ramah();
});

set_error_handler(function ($no, $str, $file, $line) {
    if (!(error_reporting() & $no)) {
        return false;
    }
    catat_log('PHP-ERROR', "$str @ " . basename($file) . ":$line");
    return true; // sudah ditangani, tidak ditampilkan
});

register_shutdown_function(function () {
    $e = error_get_last();
    if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        catat_log('FATAL', $e['message'] . ' @ ' . basename($e['file']) . ':' . $e['line']);
        tampil_error_ramah();
    }
});
