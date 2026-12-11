CREATE DATABASE IF NOT EXISTS got_ur_health_db
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE got_ur_health_db;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS alerts;
DROP TABLE IF EXISTS health_logs;
DROP TABLE IF EXISTS goals;
DROP TABLE IF EXISTS reference_ranges;
DROP TABLE IF EXISTS metric_types;
DROP TABLE IF EXISTS users;


CREATE TABLE users (
  user_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_lengkap VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  tanggal_lahir DATE NOT NULL,
  jenis_kelamin ENUM('L', 'P') NOT NULL COMMENT 'L = Laki-laki, P = Perempuan',
  tinggi_badan DECIMAL(5,2) NOT NULL COMMENT 'Dalam satuan cm',
  role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  status_akun ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;


CREATE TABLE metric_types (
  metric_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode_metrik VARCHAR(30) NOT NULL,
  nama_metrik VARCHAR(60) NOT NULL,
  satuan VARCHAR(20) NOT NULL,
  deskripsi VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (metric_id),
  UNIQUE KEY uq_metric_kode (kode_metrik)
) ENGINE=InnoDB;


CREATE TABLE reference_ranges (
  range_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  metric_id INT UNSIGNED NOT NULL,
  usia_min INT UNSIGNED NOT NULL DEFAULT 18,
  usia_maks INT UNSIGNED NOT NULL DEFAULT 120,
  jenis_kelamin ENUM('L', 'P', 'Semua') NOT NULL DEFAULT 'Semua',
  nilai_min DECIMAL(8,2) NOT NULL,
  nilai_maks DECIMAL(8,2) NOT NULL,
  sumber VARCHAR(120) NOT NULL COMMENT 'WHO atau Kemenkes RI',
  updated_by INT UNSIGNED DEFAULT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (range_id),
  KEY idx_ref_metric (metric_id),
  KEY idx_ref_updated_by (updated_by),
  CONSTRAINT fk_ref_metric FOREIGN KEY (metric_id) REFERENCES metric_types (metric_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_ref_admin FOREIGN KEY (updated_by) REFERENCES users (user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;


CREATE TABLE health_logs (
  log_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  metric_id INT UNSIGNED NOT NULL,
  nilai DECIMAL(8,2) NOT NULL,
  waktu_catat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  catatan VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (log_id),
  KEY idx_logs_user (user_id),
  KEY idx_logs_metric (metric_id),
  KEY idx_logs_waktu (waktu_catat),
  CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_logs_metric FOREIGN KEY (metric_id) REFERENCES metric_types (metric_id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;


CREATE TABLE goals (
  goal_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  metric_id INT UNSIGNED NOT NULL,
  judul_target VARCHAR(100) NOT NULL,
  nilai_target DECIMAL(8,2) NOT NULL,
  tanggal_mulai DATE NOT NULL,
  tanggal_selesai DATE NOT NULL,
  status ENUM('aktif', 'tercapai', 'dibatalkan') NOT NULL DEFAULT 'aktif',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (goal_id),
  KEY idx_goals_user (user_id),
  KEY idx_goals_metric (metric_id),
  CONSTRAINT fk_goals_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_goals_metric FOREIGN KEY (metric_id) REFERENCES metric_types (metric_id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;


CREATE TABLE alerts (
  alert_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  log_id INT UNSIGNED NOT NULL,
  range_id INT UNSIGNED NOT NULL,
  kategori ENUM('terlalu_rendah', 'terlalu_tinggi') NOT NULL,
  pesan TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (alert_id),
  KEY idx_alerts_user (user_id),
  KEY idx_alerts_log (log_id),
  KEY idx_alerts_range (range_id),
  CONSTRAINT fk_alerts_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_alerts_log FOREIGN KEY (log_id) REFERENCES health_logs (log_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_alerts_range FOREIGN KEY (range_id) REFERENCES reference_ranges (range_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;



INSERT INTO users (user_id, nama_lengkap, email, password_hash, tanggal_lahir, jenis_kelamin, tinggi_badan, role, status_akun) VALUES
(1, 'Administrator Sistem', 'admin@goturhealth.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '1995-05-10', 'L', 170.00, 'admin', 'aktif'),
(2, 'Rina Maharani', 'rina@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '1998-05-14', 'P', 165.00, 'user', 'aktif');


INSERT INTO metric_types (metric_id, kode_metrik, nama_metrik, satuan, deskripsi) VALUES
(1, 'WEIGHT', 'Berat Badan', 'kg', 'Berat badan harian (otomatis dikonversi ke IMT menggunakan tinggi badan profil)'),
(2, 'BMI', 'Indeks Massa Tubuh (IMT)', 'kg/m2', 'Hasil kalkulasi berat badan dibagi kuadrat tinggi badan dalam meter'),
(3, 'BP_SYS', 'Tekanan Darah Sistolik', 'mmHg', 'Tekanan darah saat jantung berkontraksi'),
(4, 'BP_DIA', 'Tekanan Darah Diastolik', 'mmHg', 'Tekanan darah saat jantung berelaksasi'),
(5, 'BG_FASTING', 'Gula Darah Puasa', 'mg/dL', 'Kadar glukosa darah setelah berpuasa minimal 8 jam'),
(6, 'SLEEP', 'Durasi Tidur', 'jam', 'Total durasi tidur harian'),
(7, 'WATER', 'Konsumsi Air', 'liter', 'Total konsumsi air minum harian');


INSERT INTO reference_ranges (metric_id, usia_min, usia_maks, jenis_kelamin, nilai_min, nilai_maks, sumber, updated_by) VALUES
(2, 18, 120, 'Semua', 18.50, 22.90, 'WHO Asia-Pacific', 1),
(3, 18, 120, 'Semua', 90.00, 120.00, 'WHO Hypertension Guideline', 1),
(4, 18, 120, 'Semua', 60.00, 80.00, 'WHO Hypertension Guideline', 1),
(5, 18, 120, 'Semua', 70.00, 99.00, 'WHO Diabetes Classification', 1),
(6, 18, 64,  'Semua', 7.00,  9.00,  'Kemenkes RI', 1),
(6, 65, 120, 'Semua', 7.00,  8.00,  'Kemenkes RI', 1),
(7, 18, 120, 'L',     2.50,  3.70,  'WHO & Kemenkes RI', 1),
(7, 18, 120, 'P',     2.00,  2.70,  'WHO & Kemenkes RI', 1);