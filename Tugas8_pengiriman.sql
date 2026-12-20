-- Tugas 8 - Modul Pengiriman dan Pengambilan Pesanan (PIC: Iron Djerwi)
-- Aman dijalankan ulang. Jalankan lewat phpMyAdmin: pilih database sablon_db > tab SQL > tempel > Go.
-- Satu pesanan hanya boleh punya satu data pengiriman (UNIQUE id_pesanan).

CREATE TABLE IF NOT EXISTS pengiriman (
    id_pengiriman  INT AUTO_INCREMENT,
    id_pesanan     INT          NOT NULL,
    metode         ENUM('ambil', 'kirim') NOT NULL,
    nama_penerima  VARCHAR(100) NOT NULL,
    no_hp_penerima VARCHAR(15)  NOT NULL,
    alamat_tujuan  VARCHAR(255) NULL COMMENT 'wajib jika metode = kirim',
    tgl_rencana    DATE         NOT NULL,
    status         ENUM('menunggu', 'dikirim', 'selesai') NOT NULL DEFAULT 'menunggu',
    catatan        VARCHAR(255) NULL,
    CONSTRAINT pk_pengiriman        PRIMARY KEY (id_pengiriman),
    CONSTRAINT uq_pengiriman_pesanan UNIQUE (id_pesanan),
    CONSTRAINT fk_pengiriman_pesanan FOREIGN KEY (id_pesanan)
        REFERENCES pesanan (id_pesanan) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;
