# Sistem Informasi Manajemen Pesanan Sablon Plastik Cup Kertas

Aplikasi web untuk mencatat pelanggan, produk, pesanan, pembayaran, dan status produksi pada usaha sablon plastik cup dan cup kertas (klien: Bapak Yaafi Ramadan, A.Md.).

Tugas Proyek Sistem Informasi Terapan (MK54), Kelas 7A1, Kelompok 3, Universitas Merdeka Malang.
Dosen pengampu: Dr. Ahmad Rofiqul Muslikh, S.Kom., M.Kom.

## Anggota dan modul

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
4. Buka `http://localhost/sablon-cup-sim/login.php`.

Catatan: kalau `Tugas6_Kelompok3.sql` diimpor ulang, jalankan dulu `DROP TABLE IF EXISTS catatan_produksi;` di tab SQL, lalu impor `Tugas7_catatan_produksi.sql` lagi sesudahnya.

## Akun contoh (hanya untuk pengembangan lokal)

| Username | Role | Password |
|---|---|---|
| admin | admin | password123 |
| kasir1, kasir2 | kasir | password123 |
| produksi1, produksi2 | produksi | password123 |

Hak akses: admin dapat membuka semua halaman, kasir untuk pelanggan, produk, pesanan, dan pembayaran, produksi untuk status dan catatan produksi.

## Konfigurasi database

Koneksi ada di `config/koneksi.php` dan memakai pengaturan bawaan XAMPP (host `localhost`, user `root`, tanpa password, database `sablon_db`). Tidak ada kunci rahasia di repositori ini. Jangan meng-commit password database asli.

## Alur Git

- `main`: versi stabil
- `dev`: gabungan pekerjaan semua anggota
- branch fitur per anggota, digabung ke `dev` lewat pull request
- Pesan commit memakai awalan `feat:`, `fix:`, atau `docs:`

## Penggunaan AI

Bagian kode yang dibantu AI diberi komentar `// [AI] prompt: "..."` di atasnya. Setiap anggota dapat menjelaskan seluruh kode secara lisan.

## Pengujian

Pengujian manual (kasus normal dan kasus batas) dicatat di dokumen catatan uji Tugas 7 yang dikumpulkan bersama tugas ini.
