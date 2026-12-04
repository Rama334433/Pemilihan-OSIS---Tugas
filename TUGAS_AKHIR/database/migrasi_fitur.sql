-- ============================================================
-- Migrasi fitur tambahan (foto paslon, visi/misi, status voting)
-- Jalankan : mysql -u root pemilihan_osis < database/migrasi_fitur.sql
-- Aman dijalankan berulang di MariaDB (IF NOT EXISTS / INSERT IGNORE)
-- ============================================================

USE pemilihan_osis;

ALTER TABLE `paslon`
  ADD COLUMN IF NOT EXISTS `foto` varchar(255) DEFAULT NULL AFTER `nama_wakil`,
  ADD COLUMN IF NOT EXISTS `visi` text DEFAULT NULL AFTER `foto`,
  ADD COLUMN IF NOT EXISTS `misi` text DEFAULT NULL AFTER `visi`;

CREATE TABLE IF NOT EXISTS `pengaturan` (
  `id` tinyint(4) NOT NULL,
  `voting_buka` tinyint(1) NOT NULL DEFAULT 1,
  `hasil_final` tinyint(1) NOT NULL DEFAULT 0,
  `diperbarui` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `pengaturan` (`id`, `voting_buka`, `hasil_final`, `diperbarui`)
VALUES (1, 1, 0, NULL);
