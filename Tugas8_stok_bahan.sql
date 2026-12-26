-- Tugas 8 - Modul Stok Bahan (PIC: Muh Rezky Syahputra)
-- Jalankan di phpMyAdmin pada database sablon_db (tab SQL).
CREATE TABLE IF NOT EXISTS bahan (
    id_bahan     INT AUTO_INCREMENT PRIMARY KEY,
    nama_bahan   VARCHAR(100) NOT NULL,
    satuan       ENUM('pcs','lembar','roll','botol','kg','liter') NOT NULL,
    stok         INT NOT NULL DEFAULT 0,
    stok_minimal INT NOT NULL DEFAULT 0,
    UNIQUE KEY uq_bahan_nama (nama_bahan)
) ENGINE=InnoDB;
