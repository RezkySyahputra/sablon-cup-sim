-- =====================================================================
-- Tugas 7 - Tabel tambahan: catatan_produksi
-- PIC   : Iron Djerwi (23083000011)
-- Modul : Status Produksi dan Laporan
-- Cara pakai: jalankan SETELAH Tugas6_Kelompok3.sql (phpMyAdmin > pilih sablon_db > tab SQL/Import).
-- Catatan : kalau Tugas6_Kelompok3.sql diimpor ulang, jalankan dulu
--           DROP TABLE IF EXISTS catatan_produksi;
--           (tabel ini mengacu ke pesanan, sehingga pesanan tidak bisa di-DROP selama tabel ini masih ada).
-- =====================================================================
-- [AI] prompt: "Buat CREATE TABLE catatan_produksi dengan FK ke pesanan (ON DELETE CASCADE) dan users (ON DELETE RESTRICT), kolom catatan tidak boleh kosong"
USE sablon_db;

DROP TABLE IF EXISTS catatan_produksi;

CREATE TABLE catatan_produksi (
    id_catatan INT AUTO_INCREMENT,
    id_pesanan INT          NOT NULL,
    id_user    INT          NOT NULL COMMENT 'petugas yang menulis catatan',
    catatan    VARCHAR(255) NOT NULL,
    tgl_catat  DATE         NOT NULL,
    CONSTRAINT pk_catatan_produksi PRIMARY KEY (id_catatan),
    CONSTRAINT fk_catatan_pesanan  FOREIGN KEY (id_pesanan)
        REFERENCES pesanan (id_pesanan) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_catatan_user     FOREIGN KEY (id_user)
        REFERENCES users (id_user) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;
