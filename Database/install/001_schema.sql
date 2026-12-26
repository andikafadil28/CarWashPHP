-- Empty CarWashApp schema for fresh installations.
-- Create/select database `carwashapp` before importing this file.

CREATE TABLE `user` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `status` int NOT NULL DEFAULT 1,
  `level` int NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `tb_tarif` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama_tarif` varchar(100) NOT NULL,
  `keterangan_tarif` varchar(500) NOT NULL,
  `bill_PT` double NOT NULL,
  `bill_Karyawan` double NOT NULL,
  `jenis_Kendaraan` varchar(100) NOT NULL,
  `ukuran_Kendaraan` varchar(100) NOT NULL,
  `status` int NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `tb_order` (
  `id_order` bigint NOT NULL,
  `kasir` bigint NOT NULL,
  `pelanggan` varchar(50) NOT NULL,
  `jenis_Kendaraan` varchar(100) NOT NULL,
  `ukuran_kendaraan` varchar(100) NOT NULL,
  `no_Kendaraan` varchar(50) NOT NULL,
  `waktu_order` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `catatan` varchar(250) NOT NULL,
  `id_kendaraan` bigint DEFAULT NULL,
  PRIMARY KEY (`id_order`),
  KEY `kasir` (`kasir`),
  CONSTRAINT `fk_order_kasir` FOREIGN KEY (`kasir`) REFERENCES `user` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `tb_pelanggan` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pelanggan_nama` (`nama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `tb_kendaraan` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `id_pelanggan` bigint NOT NULL,
  `no_kendaraan` varchar(50) NOT NULL,
  `jenis_kendaraan` varchar(100) NOT NULL,
  `ukuran_kendaraan` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kendaraan_nomor` (`no_kendaraan`),
  CONSTRAINT `fk_kendaraan_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `tb_pelanggan` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE `tb_order`
  ADD CONSTRAINT `fk_order_kendaraan` FOREIGN KEY (`id_kendaraan`) REFERENCES `tb_kendaraan` (`id`) ON DELETE SET NULL;

CREATE TABLE `tb_list_order` (
  `id_list_order` bigint NOT NULL AUTO_INCREMENT,
  `tarif` int NOT NULL,
  `kode_order` bigint NOT NULL,
  `jumlah` int NOT NULL,
  `catatan_order` varchar(255) NOT NULL,
  `status` varchar(255) NOT NULL,
  `harga_satuan` decimal(12,2) DEFAULT NULL,
  `nominal_pt` decimal(12,2) DEFAULT NULL,
  `nominal_karyawan` decimal(12,2) DEFAULT NULL,
  `versi_split` int DEFAULT NULL,
  PRIMARY KEY (`id_list_order`),
  KEY `tarif` (`tarif`),
  KEY `kode_order` (`kode_order`),
  CONSTRAINT `fk_list_order_tarif` FOREIGN KEY (`tarif`) REFERENCES `tb_tarif` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_list_order_order` FOREIGN KEY (`kode_order`) REFERENCES `tb_order` (`id_order`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `tb_bayar` (
  `id_bayar` bigint NOT NULL,
  `nominal_uang` double NOT NULL,
  `jumlah_bayar` double NOT NULL,
  `ppn` double NOT NULL DEFAULT 0,
  `nominal_pt` double NOT NULL,
  `nominal_karyawan` double NOT NULL,
  `diskon` double NOT NULL DEFAULT 0,
  `waktu_bayar` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `kode_order_bayar` bigint NOT NULL,
  `metode_pembayaran` varchar(30) NOT NULL DEFAULT 'Tunai',
  `status_pembayaran` varchar(20) NOT NULL DEFAULT 'Lunas',
  `alasan_koreksi` varchar(500) DEFAULT NULL,
  `dikoreksi_oleh` bigint DEFAULT NULL,
  PRIMARY KEY (`id_bayar`),
  KEY `kode_order_bayar` (`kode_order_bayar`),
  CONSTRAINT `fk_bayar_order` FOREIGN KEY (`kode_order_bayar`) REFERENCES `tb_order` (`id_order`),
  CONSTRAINT `fk_bayar_koreksi_user` FOREIGN KEY (`dikoreksi_oleh`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `tb_audit_log` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `actor_id` bigint DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `entity_type` varchar(50) NOT NULL,
  `entity_id` varchar(100) NOT NULL,
  `old_data` json DEFAULT NULL,
  `new_data` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_entity` (`entity_type`, `entity_id`),
  KEY `idx_audit_created_at` (`created_at`),
  CONSTRAINT `fk_audit_actor` FOREIGN KEY (`actor_id`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `tb_split_pihak` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `persentase` decimal(5,2) NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  CONSTRAINT `chk_split_pihak_persentase` CHECK (`persentase` >= 0 AND `persentase` <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `tb_split_setting` (
  `id` tinyint NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  `versi` int NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  CONSTRAINT `chk_split_setting_id` CHECK (`id` = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `tb_split_history` (
  `versi` int NOT NULL,
  `id_pihak` int NOT NULL,
  `nama` varchar(100) NOT NULL,
  `persentase` decimal(5,2) NOT NULL,
  `mulai_berlaku` datetime NOT NULL,
  `diubah_oleh` bigint DEFAULT NULL,
  PRIMARY KEY (`versi`, `id_pihak`),
  KEY `idx_split_history_mulai` (`mulai_berlaku`),
  CONSTRAINT `fk_split_history_pihak` FOREIGN KEY (`id_pihak`) REFERENCES `tb_split_pihak` (`id`),
  CONSTRAINT `fk_split_history_user` FOREIGN KEY (`diubah_oleh`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `tb_tax_setting` (
  `id` tinyint NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT 0,
  `rate` decimal(5,2) NOT NULL DEFAULT 11.00,
  PRIMARY KEY (`id`),
  CONSTRAINT `chk_tax_setting_id` CHECK (`id` = 1),
  CONSTRAINT `chk_tax_setting_rate` CHECK (`rate` >= 0 AND `rate` <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `user` (`id`, `username`, `password`, `status`, `level`)
VALUES (1, 'admin', '$2y$10$MXuPM0yqLT5p7arSV4rJzOTEc7w0U6RhRFqB.vN..V.Ca1Tl.rwaO', 1, 1);

INSERT INTO `tb_split_setting` (`id`, `enabled`, `versi`) VALUES (1, 1, 1);
INSERT INTO `tb_split_pihak` (`nama`, `persentase`) VALUES ('PT', 70.59), ('Karyawan', 29.41);
INSERT INTO `tb_split_history` (`versi`, `id_pihak`, `nama`, `persentase`, `mulai_berlaku`, `diubah_oleh`)
SELECT 1, `id`, `nama`, `persentase`, CURRENT_TIMESTAMP, 1 FROM `tb_split_pihak` WHERE `aktif` = 1;
INSERT INTO `tb_tax_setting` (`id`, `enabled`, `rate`) VALUES (1, 0, 11.00);

-- Default password: admin. Change it immediately after first login.
