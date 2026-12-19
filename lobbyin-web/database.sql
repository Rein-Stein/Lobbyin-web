-- ============================================================
-- Lobbyin Web - Sistem Peminjaman Ruang Kelas
-- Import file ini lewat phpMyAdmin (tab Import) atau CLI:
--   mysql -u root < database.sql
-- ============================================================
CREATE DATABASE IF NOT EXISTS lobbyin_web
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lobbyin_web;

CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama_lengkap  VARCHAR(100) NOT NULL,
  username      VARCHAR(30)  NOT NULL UNIQUE,
  nim_nip       VARCHAR(30)  NOT NULL,
  password      VARCHAR(255) NOT NULL,           -- hasil password_hash()
  role          ENUM('admin','mahasiswa','dosen') NOT NULL DEFAULT 'mahasiswa',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS gedung (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama_gedung  VARCHAR(50) NOT NULL UNIQUE,
  keterangan   VARCHAR(150) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ruangan (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gedung_id     INT UNSIGNED NOT NULL,
  nama_ruangan  VARCHAR(50)  NOT NULL,
  lantai        TINYINT UNSIGNED NOT NULL DEFAULT 1,
  kapasitas     SMALLINT UNSIGNED NOT NULL DEFAULT 40,
  fasilitas     VARCHAR(150) NULL,
  catatan_penggunaan VARCHAR(255) NULL,
  foto          VARCHAR(100) NULL,                -- nama file di assets/uploads/
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ruangan_gedung (gedung_id, nama_ruangan),
  CONSTRAINT fk_ruangan_gedung FOREIGN KEY (gedung_id)
    REFERENCES gedung(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sesi (
  id           TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama_sesi    VARCHAR(20) NOT NULL,
  jam_mulai    TIME NOT NULL,
  jam_selesai  TIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS booking (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  ruangan_id       INT UNSIGNED NOT NULL,
  sesi_id          TINYINT UNSIGNED NOT NULL,
  tanggal          DATE NOT NULL,
  keperluan        VARCHAR(150) NOT NULL,
  status           ENUM('Pending','Disetujui','Ditolak','Selesai','Dibatalkan') NOT NULL DEFAULT 'Disetujui',
  tanggapan_admin  VARCHAR(255) NULL,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_cek_jadwal (ruangan_id, tanggal, sesi_id),
  CONSTRAINT fk_booking_user    FOREIGN KEY (user_id)    REFERENCES users(id)   ON DELETE CASCADE,
  CONSTRAINT fk_booking_ruangan FOREIGN KEY (ruangan_id) REFERENCES ruangan(id) ON DELETE CASCADE,
  CONSTRAINT fk_booking_sesi    FOREIGN KEY (sesi_id)    REFERENCES sesi(id)    ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Tata letak denah yang diedit admin (kosong = memakai tata letak bawaan)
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

-- ------------------------- DATA AWAL -------------------------
-- Akun demo:  admin / admin123   |   mahasiswa1 / user123
INSERT IGNORE INTO users (nama_lengkap, username, nim_nip, password, role) VALUES
('Administrator', 'admin',       'ADM-001',    '$2b$12$N.5ngXTRlDO4UVCW6IICtuOTSwhUKkNhI4nz5dh0FHqVOkgRmC.Ke', 'admin'),
('Mahasiswa Demo','mahasiswa1',  '2411102441001','$2b$12$BybVbQDAPIO70cjJH5DdDORfdUhkge2KhTO6JO/zku6xo8bfqu19C', 'mahasiswa');

INSERT IGNORE INTO gedung (nama_gedung, keterangan) VALUES
('Gedung F', 'Gedung perkuliahan utama'),
('Gedung G', 'Gedung laboratorium dan kelas praktikum');

INSERT IGNORE INTO sesi (nama_sesi, jam_mulai, jam_selesai) VALUES
('Sesi 1', '07:00:00', '09:30:00'),
('Sesi 2', '09:30:00', '12:00:00'),
('Sesi 3', '13:00:00', '15:30:00'),
('Sesi 4', '15:30:00', '18:00:00');

INSERT IGNORE INTO ruangan (gedung_id, nama_ruangan, lantai, kapasitas, fasilitas) VALUES
(1, 'GF-1.01', 1, 40, 'AC, LCD Proyektor, Whiteboard'),
(1, 'GF-1.02', 1, 40, 'AC, LCD Proyektor'),
(1, 'GF-2.01', 2, 60, 'AC, LCD Proyektor, Sound System'),
(1, 'GF-3.01', 3, 100, 'AC, LCD Proyektor, Sound System, Podium'),
(2, 'GG-1.01', 1, 30, 'AC, 30 Unit PC, LCD Proyektor'),
(2, 'GG-2.01', 2, 30, 'AC, 30 Unit PC, Jaringan LAN'),
(1, 'GF-2.02', 2, 60, 'AC, LCD Proyektor'),
(1, 'GF-3.02', 3, 60, 'AC, LCD Proyektor, Whiteboard'),
(1, 'GF-3.03', 3, 40, 'AC, LCD Proyektor'),
(1, 'GF-3.04', 3, 40, 'AC, LCD Proyektor, Whiteboard'),
(1, 'Lab Pemrograman', 1, 30, 'AC, 30 Unit PC, LCD Proyektor, Jaringan LAN'),
(1, 'Lab Hardware', 3, 30, 'AC, Peralatan Praktikum Hardware, LCD Proyektor');

-- Foto ruangan (ilustrasi bawaan di assets/uploads/); hanya mengisi yang masih kosong
UPDATE ruangan SET foto = '3f9a1c7e2b4d8a60.jpg' WHERE nama_ruangan = 'GF-3.01' AND foto IS NULL;
UPDATE ruangan SET foto = 'b81d5e0a47c92f36.jpg' WHERE nama_ruangan = 'GG-1.01' AND foto IS NULL;
UPDATE ruangan SET foto = '7c20e4d9a1b53f88.jpg' WHERE nama_ruangan = 'GG-2.01' AND foto IS NULL;

INSERT INTO booking (user_id, ruangan_id, sesi_id, tanggal, keperluan, status, tanggapan_admin) VALUES
(2, 1, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'Kuliah Pemrograman Web Dasar', 'Disetujui', 'Silakan gunakan ruangan sesuai jadwal.'),
(2, 3, 3, DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'Rapat himpunan mahasiswa', 'Disetujui', NULL);
