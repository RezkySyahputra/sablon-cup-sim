-- Tugas 8 - Modul Pemasok (PIC: Dominicus Luis Filipe Saceira)
-- Jalankan di phpMyAdmin pada database sablon_db (tab SQL).
CREATE TABLE IF NOT EXISTS pemasok (
    id_pemasok   INT AUTO_INCREMENT PRIMARY KEY,
    nama_pemasok VARCHAR(100) NOT NULL,
    no_hp        VARCHAR(15)  NOT NULL,
    email        VARCHAR(100) NULL,
    alamat       VARCHAR(255) NULL,
    UNIQUE KEY uq_pemasok_nama (nama_pemasok)
) ENGINE=InnoDB;
