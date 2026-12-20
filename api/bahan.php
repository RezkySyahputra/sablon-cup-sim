<?php
// Endpoint API internal: data stok bahan (JSON) - PIC: Muh Rezky Syahputra (23083000023)
// [AI] prompt: "Buat endpoint PHP native yang mengembalikan JSON daftar bahan dengan pencarian nama dan filter status, memakai PDO prepared statement, serta status code yang tepat: 200, 400, 401, 403, 404, 422, dan 500."
// [AI] prompt: "Endpoint tidak boleh mengalihkan ke halaman login; kalau belum login atau role salah, kembalikan JSON 401 atau 403. Escape karakter % dan _ pada pencarian LIKE."
//
// Contoh pemakaian (dipanggil oleh stok_bahan.php lewat fetch):
//   GET api/bahan.php                       -> semua bahan
//   GET api/bahan.php?q=cup&status=menipis  -> cari nama "cup", hanya yang stoknya menipis
//   GET api/bahan.php?id=3                  -> satu bahan
require __DIR__ . '/../config/auth.php';
require __DIR__ . '/../config/koneksi.php';

function kirim_json(int $kode, array $isi): void {
    http_response_code($kode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($isi, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // Hanya metode GET
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        header('Allow: GET');
        kirim_json(405, ['status' => 'error', 'pesan' => 'Metode tidak diizinkan, gunakan GET.']);
    }

    // 401: belum login atau sesi habis (API tidak mengalihkan halaman, hanya memberi JSON)
    if (!isset($_SESSION['id_user'])) {
        kirim_json(401, ['status' => 'error', 'pesan' => 'Belum login. Silakan login terlebih dahulu.']);
    }
    $batas_idle = defined('SESSION_TIMEOUT') ? SESSION_TIMEOUT : 1800;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $batas_idle) {
        akhiri_sesi();
        kirim_json(401, ['status' => 'error', 'pesan' => 'Sesi berakhir. Silakan login kembali.']);
    }
    $_SESSION['last_activity'] = time();

    // 403: role tidak berhak (dicek di server pada setiap request)
    if (!in_array($_SESSION['role'], ['admin', 'produksi'], true)) {
        kirim_json(403, ['status' => 'error', 'pesan' => 'Peran Anda tidak berhak mengakses data ini.']);
    }

    $kolom = 'id_bahan, nama_bahan, satuan, stok, stok_minimal';
    $olah = function (array $r): array {
        return [
            'id_bahan'     => (int) $r['id_bahan'],
            'nama_bahan'   => $r['nama_bahan'],
            'satuan'       => $r['satuan'],
            'stok'         => (int) $r['stok'],
            'stok_minimal' => (int) $r['stok_minimal'],
            'status'       => (int) $r['stok'] <= (int) $r['stok_minimal'] ? 'menipis' : 'aman',
        ];
    };

    // Satu bahan: ?id=
    if (isset($_GET['id'])) {
        $id = (string) $_GET['id'];
        if (!ctype_digit($id) || (int) $id < 1) {
            kirim_json(400, ['status' => 'error', 'pesan' => 'Parameter id harus berupa angka bulat positif.']);
        }
        $stmt = $pdo->prepare("SELECT $kolom FROM bahan WHERE id_bahan = ?");
        $stmt->execute([(int) $id]);
        $baris = $stmt->fetch();
        if (!$baris) {
            kirim_json(404, ['status' => 'error', 'pesan' => 'Bahan dengan id ' . (int) $id . ' tidak ditemukan.']);
        }
        kirim_json(200, ['status' => 'ok', 'data' => $olah($baris)]);
    }

    // Daftar bahan: ?q= & ?status=
    $q = trim((string) ($_GET['q'] ?? ''));
    $status = (string) ($_GET['status'] ?? 'semua');
    $errors = [];
    if (mb_strlen($q) > 50) {
        $errors['q'] = 'Kata kunci maksimal 50 karakter.';
    }
    if (!in_array($status, ['semua', 'menipis', 'aman'], true)) {
        $errors['status'] = 'Status harus salah satu dari: semua, menipis, aman.';
    }
    if ($errors) {
        kirim_json(422, ['status' => 'error', 'pesan' => 'Parameter tidak valid.', 'errors' => $errors]);
    }

    $sql = "SELECT $kolom FROM bahan WHERE 1=1";
    $param = [];
    if ($q !== '') {
        // '!' dipakai sebagai karakter escape supaya % dan _ dari pengguna dianggap huruf biasa
        $sql .= " AND nama_bahan LIKE ? ESCAPE '!'";
        $param[] = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
    }
    if ($status === 'menipis') {
        $sql .= ' AND stok <= stok_minimal';
    } elseif ($status === 'aman') {
        $sql .= ' AND stok > stok_minimal';
    }
    $sql .= ' ORDER BY nama_bahan';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($param);
    $data = array_map($olah, $stmt->fetchAll());

    kirim_json(200, ['status' => 'ok', 'jumlah' => count($data), 'data' => $data]);
} catch (Throwable $e) {
    // Detail error hanya ke log server
    error_log('API bahan: ' . $e->getMessage());
    kirim_json(500, ['status' => 'error', 'pesan' => 'Terjadi kesalahan pada server.']);
}
