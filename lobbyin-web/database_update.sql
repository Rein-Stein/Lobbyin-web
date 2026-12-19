-- ============================================================
-- Lobbyin - UPDATE database lama (AMAN dijalankan berulang kali)
-- Cara: phpMyAdmin -> pilih database lobbyin_web -> tab Import -> pilih file ini.
-- Memperbaiki error: Unknown column 'catatan_penggunaan'
-- Tidak menghapus akun, ruangan, maupun riwayat booking.
-- ============================================================
USE lobbyin_web;

-- 1) Tambah kolom catatan_penggunaan jika belum ada
SET @ada := (SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ruangan' AND COLUMN_NAME = 'catatan_penggunaan');
SET @sql := IF(@ada = 0,
               'ALTER TABLE ruangan ADD COLUMN catatan_penggunaan VARCHAR(255) NULL AFTER fasilitas',
               'SELECT "kolom catatan_penggunaan sudah ada" AS info');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 2) Booking lama berstatus Pending dijadikan Disetujui (booking sekarang langsung terkonfirmasi)
UPDATE booking SET status = 'Disetujui' WHERE status = 'Pending';

-- 3) Lengkapi ruangan Gedung F sesuai denah (dilewati jika sudah ada)
INSERT IGNORE INTO ruangan (gedung_id, nama_ruangan, lantai, kapasitas, fasilitas)
SELECT g.id, v.nama, v.lantai, v.kap, v.fas
FROM gedung g
JOIN (
    SELECT 'GF-1.01' AS nama, 1 AS lantai, 40 AS kap, 'AC, LCD Proyektor, Whiteboard' AS fas UNION ALL
    SELECT 'GF-1.02', 1, 40, 'AC, LCD Proyektor' UNION ALL
    SELECT 'GF-2.01', 2, 60, 'AC, LCD Proyektor, Sound System' UNION ALL
    SELECT 'GF-2.02', 2, 60, 'AC, LCD Proyektor' UNION ALL
    SELECT 'GF-3.01', 3, 100, 'AC, LCD Proyektor, Sound System, Podium' UNION ALL
    SELECT 'GF-3.02', 3, 60, 'AC, LCD Proyektor, Whiteboard' UNION ALL
    SELECT 'GF-3.03', 3, 40, 'AC, LCD Proyektor' UNION ALL
    SELECT 'GF-3.04', 3, 40, 'AC, LCD Proyektor, Whiteboard'
) v
WHERE g.nama_gedung = 'Gedung F';

-- Foto ruangan (ilustrasi bawaan di assets/uploads/); hanya mengisi yang masih kosong
UPDATE ruangan SET foto = '3f9a1c7e2b4d8a60.jpg' WHERE nama_ruangan = 'GF-3.01' AND foto IS NULL;
UPDATE ruangan SET foto = 'b81d5e0a47c92f36.jpg' WHERE nama_ruangan = 'GG-1.01' AND foto IS NULL;
UPDATE ruangan SET foto = '7c20e4d9a1b53f88.jpg' WHERE nama_ruangan = 'GG-2.01' AND foto IS NULL;

-- ============================================================
-- Pembaruan v6: pembatalan booking oleh admin, denah yang bisa diedit, Lab sebagai ruangan
-- ============================================================
-- 4) Status booking baru: Dibatalkan (alasan disimpan di tanggapan_admin)
ALTER TABLE booking
  MODIFY status ENUM('Pending','Disetujui','Ditolak','Selesai','Dibatalkan') NOT NULL DEFAULT 'Disetujui';

-- 5) Tabel tata letak denah
CREATE TABLE IF NOT EXISTS denah_lantai (
  gedung_id  INT UNSIGNED NOT NULL,
  lantai     TINYINT UNSIGNED NOT NULL,
  ada_masuk  TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (gedung_id, lantai),
  CONSTRAINT fk_denah_lantai_gedung FOREIGN KEY (gedung_id) REFERENCES gedung(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS denah_sel (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gedung_id   INT UNSIGNED NOT NULL,
  lantai      TINYINT UNSIGNED NOT NULL,
  sisi        ENUM('kiri','kanan') NOT NULL,
  urutan      SMALLINT UNSIGNED NOT NULL,
  span        TINYINT UNSIGNED NOT NULL DEFAULT 1,
  tipe        ENUM('ruangan','fasilitas','kosong') NOT NULL DEFAULT 'kosong',
  label       VARCHAR(50) NULL,
  ikon        VARCHAR(20) NULL,
  ruangan_id  INT UNSIGNED NULL,
  KEY idx_denah (gedung_id, lantai, sisi, urutan),
  CONSTRAINT fk_denah_sel_gedung  FOREIGN KEY (gedung_id)  REFERENCES gedung(id)  ON DELETE CASCADE,
  CONSTRAINT fk_denah_sel_ruangan FOREIGN KEY (ruangan_id) REFERENCES ruangan(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 6) Lab Pemrograman & Lab Hardware menjadi ruangan yang bisa dibooking
INSERT IGNORE INTO ruangan (gedung_id, nama_ruangan, lantai, kapasitas, fasilitas)
SELECT g.id, v.nama, v.lantai, 30, v.fas
FROM gedung g
JOIN (
    SELECT 'Lab Pemrograman' AS nama, 1 AS lantai, 'AC, 30 Unit PC, LCD Proyektor, Jaringan LAN' AS fas UNION ALL
    SELECT 'Lab Hardware', 3, 'AC, Peralatan Praktikum Hardware, LCD Proyektor'
) v
WHERE g.nama_gedung = 'Gedung F';
