
## Pengujian dan Perbaikan (Tugas 10) - versi v1.0-rc1

Versi ini adalah *release candidate* hasil pengujian sistem v0.9. Kasus uji, bug log, dan hasil regresi dicatat di Google Sheets (tautan dikumpulkan bersama laporan Tugas 10); ringkasannya ada di laporan PDF `Tugas10_Kelompok3.pdf`.

### Cara menjalankan

Sama dengan bagian "Menjalankan sistem dari nol" pada Tugas 9: salin proyek ke `C:\xampp\htdocs\sablon-cup-sim`, salin `.env.example` menjadi `.env`, impor `database/sablon_db_lengkap.sql` lewat phpMyAdmin, lalu buka `http://localhost/sablon-cup-sim/`. Pastikan `UJI_TRANSAKSI=0` di `.env` untuk pemakaian normal.

### Akun uji

| Role | Username | Password |
|---|---|---|
| admin | `admin` | `password123` |
| kasir | `kasir1`, `kasir2` | `password123` |
| produksi | `produksi1`, `produksi2` | `password123` |

### Ringkasan pengujian

- 36 kasus uji (nilai batas, negatif, keamanan, fungsional, alur utama end-to-end) dijalankan pada sistem sendiri, 26-27 Desember 2026.
- Uji keamanan dasar: SQL injection (login dan pencarian), XSS, akses tanpa login, role salah, unggah berkas palsu.
- Bug ditemukan: 4 (2 Major, 2 Minor).

### Perbaikan

| Bug | Tingkat | Perbaikan | Commit / PR |
|---|---|---|---|
| BUG-02 | Major | Pelunasan wajib sama dengan sisa tagihan (pembayaran sebagian memakai jenis DP) | `3592f8a`, PR #32 |
| BUG-04 | Major | Hapus pelanggan diubah dari tautan GET ke form POST | `494cccf`, PR #31 |

### Masalah yang diketahui (known issues)

| Bug | Tingkat | Keterangan |
|---|---|---|
| BUG-01 | Minor | Halaman 403 dan halaman gagal koneksi database tampil sebagai teks polos tanpa gaya sistem |
| BUG-03 | Minor | Pesan gagal pada form Pesanan tampil berwarna hijau seperti pesan sukses |

Batasan lain: uji kegunaan dengan pengguna di luar kelompok (SUS) belum dilaksanakan; `fputcsv` pada ekspor CSV menampilkan peringatan deprecated pada PHP versi baru.
