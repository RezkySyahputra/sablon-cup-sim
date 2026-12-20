# Sistem Informasi Manajemen Pesanan Sablon Plastik Cup Kertas

Aplikasi web untuk mencatat pelanggan, produk, pesanan, pembayaran, dan status produksi pada usaha sablon plastik cup dan cup kertas (klien: Bapak Yaafi Ramadan, A.Md.).

Tugas Proyek Sistem Informasi Terapan (MK54), Kelas 7A1, Kelompok 3, Universitas Merdeka Malang.
Dosen pengampu: Dr. Ahmad Rofiqul Muslikh, S.Kom., M.Kom.

## Anggota dan modul (Tahap 1, Tugas 7)

| Anggota | NIM | Modul | Halaman dan fitur |
|---|---|---|---|
| Dominicus Luis Filipe Saceira (PJM) | 23083000033 | Autentikasi dan manajemen peran | `login.php`, `logout.php`, `index.php` (dashboard), `pengguna.php` (tambah, tampil, ubah, hapus pengguna dan role) |
| Muh Rezky Syahputra | 23083000023 | Data master pelanggan dan produk | `pelanggan.php`, `produk.php` (tambah, tampil, ubah, hapus) |
| Imbran Doni Muar | 23083000034 | Transaksi pesanan dan pembayaran | `pesanan.php` (buat pesanan dengan banyak item dan DP, tampil, ubah, hapus), `pembayaran.php` (pelunasan dan sisa tagihan) |
| Iron Djerwi | 23083000011 | Status produksi dan laporan | `produksi.php` (ubah status), `catatan_produksi.php` (tambah, tampil, ubah, hapus catatan produksi), `laporan.php` (pendapatan dan omzet per produk) |

## Teknologi

- PHP native (tanpa framework) dengan PDO dan prepared statement
- MySQL / MariaDB (XAMPP, phpMyAdmin)
- HTML dan CSS (`style.css`), Apache sebagai web server lokal
- Password disimpan dengan `password_hash` (bcrypt), hak akses dicek per halaman lewat `config/auth.php`

Padanan istilah arsitektur: route = file PHP per halaman, controller = blok PHP di bagian atas file, model = query PDO, view = HTML di bagian bawah file.

## Cara menjalankan

1. Pasang XAMPP, lalu jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
2. Salin folder proyek ke `C:\xampp\htdocs\sablon-cup-sim`.
3. Buka `http://localhost/phpmyadmin`, lalu buka tab **Import** dan impor file berikut secara berurutan:
   1. `Tugas6_Kelompok3.sql` (membuat database `sablon_db`, tabel, trigger, view, dan data contoh)
   2. `Tugas7_catatan_produksi.sql` (membuat tabel `catatan_produksi`)
   3. `Tugas8_pemasok.sql`, `Tugas8_stok_bahan.sql`, `Tugas8_pengiriman.sql` (tabel Modul Tahap 2)
   4. `Tugas8_pembayaran.sql` (menambah kolom bukti transfer pada tabel `pembayaran`)
4. Salin `.env.example` menjadi `.env`, lalu sesuaikan jika password MySQL Anda tidak kosong (lihat bagian Konfigurasi). Jika `.env` tidak ada, aplikasi memakai pengaturan bawaan XAMPP.
5. Pastikan folder `uploads/` dapat ditulis (bawaan XAMPP sudah bisa) dan ekstensi PHP `fileinfo` aktif (bawaan XAMPP aktif).
6. Buka `http://localhost/sablon-cup-sim/login.php`.

Catatan: kalau `Tugas6_Kelompok3.sql` diimpor ulang, jalankan dulu `DROP TABLE IF EXISTS catatan_produksi;` di tab SQL, lalu impor `Tugas7_catatan_produksi.sql` lagi sesudahnya.

## Akun contoh (hanya untuk pengembangan lokal)

| Username | Role | Password |
|---|---|---|
| admin | admin | password123 |
| kasir1, kasir2 | kasir | password123 |
| produksi1, produksi2 | produksi | password123 |

Hak akses: admin dapat membuka semua halaman, kasir untuk pelanggan, produk, pesanan, pembayaran, dan pengiriman, produksi untuk status dan catatan produksi serta stok bahan. Halaman pengguna dan pemasok hanya untuk admin.

## Konfigurasi database

Koneksi ada di `config/koneksi.php` dan membaca pengaturan dari berkas `.env` (host, nama database, user, password, batas waktu sesi). Berkas `.env` masuk `.gitignore` dan **tidak pernah di-commit**; yang di-commit hanya contohnya, `.env.example`. Tanpa `.env`, aplikasi memakai pengaturan bawaan XAMPP (host `localhost`, user `root`, tanpa password, database `sablon_db`). Jangan meng-commit password database asli.

## Alur Git

- `main`: versi stabil (tidak ada commit langsung)
- `dev`: gabungan pekerjaan semua anggota
- satu branch per fitur atau anggota (contoh: `fitur/auth-session`, `fitur/modul-pemasok`, `fitur/modul-stok-bahan`)
- semua kode masuk ke `dev` lewat **pull request** yang ditinjau minimal satu anggota lain (komentar atau approve terlihat di PR)
- pesan commit memakai awalan `feat:`, `fix:`, atau `docs:`; setiap anggota commit dari akun GitHub sendiri

## Modul Tahap 2 (Tugas 8)

Setiap anggota membangun satu modul kedua dengan CRUD penuh, validasi di server, dan query berparameter.

| Anggota | Modul tahap 2 | File | Role yang boleh | Validasi utama |
|---|---|---|---|---|
| Dominicus Luis Filipe Saceira | Pemasok | `pemasok.php`, `Tugas8_pemasok.sql` | admin | nama 3-100 karakter dan unik, no. HP `08` + 10-13 angka, email opsional valid, alamat maksimal 255 |
| Muh Rezky Syahputra | Stok Bahan | `stok_bahan.php`, `api/bahan.php`, `Tugas8_stok_bahan.sql` | admin, produksi | nama 3-100 dan unik, satuan dari daftar, stok dan stok minimal bulat 0-1.000.000 |
| Imbran Doni Muar | Pembayaran lengkap dan bukti transfer | `pembayaran.php`, `Tugas8_pembayaran.sql` | admin, kasir (hapus: admin) | jumlah 1 sampai sisa tagihan, jenis dp/pelunasan, tanggal tidak di masa depan dan tidak sebelum tanggal pesan, bukti JPG/PNG/PDF maks. 2 MB |
| Iron Djerwi | Pengiriman dan pengambilan pesanan | `pengiriman.php`, `Tugas8_pengiriman.sql` | admin, kasir | pesanan harus selesai produksi dan belum punya pengiriman, nama penerima 3-100, no. HP, alamat wajib jika dikirim, tanggal rencana maksimal 90 hari ke depan |

### Pekerjaan kelompok

| Fitur | Penanggung jawab | Berkas |
|---|---|---|
| Autentikasi: login, logout, password ter-hash (bcrypt), pesan gagal login generik, sesi dengan ID acak, batas waktu sesi, logout menghapus sesi | Luis | `login.php`, `logout.php`, `config/auth.php` |
| Hak akses berbasis role (admin, kasir, produksi), dicek di server pada setiap permintaan, kode 403 untuk role yang salah | Luis | `config/auth.php` (`wajib_login`, `wajib_role`) |
| Konfigurasi rahasia lewat `.env` dan `.gitignore` | Luis | `config/koneksi.php`, `.env.example`, `.gitignore` |
| Unggah berkas: bukti transfer (whitelist ekstensi, cek MIME asli, batas 2 MB, nama acak, folder khusus `uploads/bukti/`, metadata di database) | Imbran | `pembayaran.php` |
| Endpoint JSON internal `api/bahan.php` yang dipakai halaman Stok Bahan (pencarian dan filter), kode status 200, 400, 401, 403, 404, 405, 422, 500 | Rezky | `api/bahan.php`, `stok_bahan.php` |
| Formulir dengan validasi server lengkap dan pesan error spesifik | Iron (juga seluruh modul di atas) | `pengiriman.php` |
| Dokumentasi README tahap 2 | Iron | `README.md` |

### Endpoint JSON

`GET api/bahan.php` (harus login sebagai admin atau produksi)

| Parameter | Fungsi |
|---|---|
| `q` | cari nama bahan (maksimal 50 karakter) |
| `status` | `semua`, `menipis`, atau `aman` |
| `id` | ambil satu bahan |

| Kode | Arti |
|---|---|
| 200 | berhasil |
| 400 | parameter `id` tidak valid |
| 401 | belum login atau sesi habis |
| 403 | role tidak berhak |
| 404 | bahan tidak ditemukan |
| 405 | metode selain GET |
| 422 | parameter `q` atau `status` tidak valid |
| 500 | kesalahan server (pesan umum, detail hanya di log) |

### Keamanan

- Semua query memakai prepared statement.
- Password disimpan dengan `password_hash` dan diperiksa dengan `password_verify`; pesan gagal login sama untuk username salah maupun password salah.
- Berkas unggahan disimpan di `uploads/bukti/` dengan nama acak, folder dilindungi `.htaccess`, dan hanya dapat dilihat lewat `pembayaran.php?bukti=ID` setelah pengecekan role. Isi folder tidak di-commit (`uploads/*` ada di `.gitignore`).
- Pada halaman yang hanya untuk role tertentu, akses tanpa login dialihkan ke halaman login dan akses dengan role salah ditolak dengan kode 403.

## Penggunaan AI

Bagian kode yang dibantu AI diberi komentar `// [AI] prompt: "..."` di atasnya. Setiap anggota dapat menjelaskan seluruh kode secara lisan.

## Pengujian

Pengujian manual (kasus normal dan kasus batas) dicatat di dokumen catatan uji Tugas 7 yang dikumpulkan bersama tugas ini.
