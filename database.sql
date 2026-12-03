-- --------------------------------------------------------
-- Database: inventa_db
-- Skrip SQL untuk Aplikasi Inventa (Manajemen Inventaris & Aset)
-- Kompatibel dengan MySQL / MariaDB (Laragon / XAMPP)
-- Menggunakan DROP TABLE & REPLACE INTO agar aman dijalankan berulang kali
-- --------------------------------------------------------

CREATE DATABASE IF NOT EXISTS `inventa_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `inventa_db`;

-- --------------------------------------------------------
-- 1. Tabel Kategori Barang
-- --------------------------------------------------------
DROP TABLE IF EXISTS `inventory_categories`;
CREATE TABLE `inventory_categories` (
  `id` VARCHAR(64) NOT NULL PRIMARY KEY,
  `kode_kategori` VARCHAR(32) NOT NULL,
  `nama_kategori` VARCHAR(128) NOT NULL,
  `keterangan` TEXT DEFAULT NULL,
  `aktif` TINYINT(1) DEFAULT 1,
  `urutan` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

REPLACE INTO `inventory_categories` (`id`, `kode_kategori`, `nama_kategori`, `keterangan`, `aktif`, `urutan`) VALUES
('cat_ht', 'HT', 'Handy Talky (HT)', 'Perangkat komunikasi radio genggam', 1, 1),
('cat_rep', 'REP', 'Repeater', 'Perangkat penguat sinyal radio', 1, 2),
('cat_exc', 'EXC', 'Exciter', 'Perangkat pemancar utama', 1, 3),
('cat_ant', 'ANT', 'Antenna', 'Perangkat pemancar/penerima gelombang radio', 1, 4),
('cat_btr', 'BTR', 'Battery & Power', 'Perangkat catu daya dan baterai cadangan', 1, 5),
('cat_acc', 'ACC', 'Aksesori & Lainnya', 'Perangkat pendukung dan aksesori pendukung', 1, 6);

-- --------------------------------------------------------
-- 2. Tabel Status Barang
-- --------------------------------------------------------
DROP TABLE IF EXISTS `inventory_statuses`;
CREATE TABLE `inventory_statuses` (
  `id` VARCHAR(64) NOT NULL PRIMARY KEY,
  `nama_status` VARCHAR(64) NOT NULL,
  `warna` VARCHAR(32) NOT NULL DEFAULT 'blue',
  `ikon` VARCHAR(64) NOT NULL DEFAULT 'CheckCircle',
  `deskripsi` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

REPLACE INTO `inventory_statuses` (`id`, `nama_status`, `warna`, `ikon`, `deskripsi`) VALUES
('status_ready', 'Ready', 'emerald', 'CheckCircle', 'Barang tersedia dan siap digunakan di gudang'),
('status_deployed', 'Terpasang', 'blue', 'Radio', 'Barang sedang terpasang dan beroperasi di lapangan'),
('status_maintenance', 'Perbaikan', 'amber', 'Wrench', 'Barang sedang dalam perbaikan atau pemeliharaan'),
('status_broken', 'Rusak', 'rose', 'AlertTriangle', 'Barang mengalami kerusakan berat dan tidak dapat digunakan'),
('status_retired', 'Non-Aktif', 'slate', 'Archive', 'Barang sudah pensiun atau dihapus dari inventaris');

-- --------------------------------------------------------
-- 3. Tabel Item Inventaris / Barang
-- --------------------------------------------------------
DROP TABLE IF EXISTS `inventory_items`;
CREATE TABLE `inventory_items` (
  `id` VARCHAR(64) NOT NULL PRIMARY KEY,
  `kode_barang` VARCHAR(128) NOT NULL UNIQUE,
  `nama_barang` VARCHAR(255) NOT NULL,
  `model_barang` VARCHAR(255) NOT NULL,
  `sn_barang` VARCHAR(128) DEFAULT NULL,
  `status_barang` VARCHAR(64) NOT NULL DEFAULT 'Ready',
  `pengguna` VARCHAR(255) DEFAULT NULL,
  `lokasi` VARCHAR(255) DEFAULT NULL,
  `keterangan` TEXT DEFAULT NULL,
  `images` JSON DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

REPLACE INTO `inventory_items` (`id`, `kode_barang`, `nama_barang`, `model_barang`, `sn_barang`, `status_barang`, `pengguna`, `lokasi`, `keterangan`) VALUES
('item_1', 'HT-001', 'Handy Talky Motorola', 'Motorola GP328', 'SN8839201', 'Ready', 'Tim Lapangan A', 'Gudang Utama', 'Kondisi mulus lengkap dengan antena dan baterai cadangan.'),
('item_2', 'REP-001', 'Repeater Kenwood', 'Kenwood TKR-750', 'SN9928102', 'Terpasang', 'Stasiun Pemancar Kota', 'Tower RRI', 'Beroperasi normal pada frekuensi VHF.'),
('item_3', 'EXC-001', 'Exciter Broadcast', 'RVR Elettronica TX50', 'SN1122334', 'Perbaikan', 'Tim Teknik', 'Bengkel Elektronik', 'Pergantian komponen power amplifier.');

-- --------------------------------------------------------
-- 4. Tabel Pengguna (Users)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `uid` VARCHAR(128) NOT NULL PRIMARY KEY,
  `email` VARCHAR(160) NOT NULL UNIQUE,
  `display_name` VARCHAR(120) NOT NULL,
  `role` VARCHAR(32) NOT NULL DEFAULT 'viewer',
  `is_active` TINYINT(1) DEFAULT 1,
  `department` VARCHAR(120) DEFAULT NULL,
  `job_title` VARCHAR(120) DEFAULT NULL,
  `location` VARCHAR(120) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

REPLACE INTO `users` (`uid`, `email`, `display_name`, `role`, `is_active`, `department`, `job_title`) VALUES
('admin_root', 'muhrijal.ittpknm@gmail.com', 'Administrator Utama', 'admin', 1, 'IT & Inventaris', 'System Administrator');
