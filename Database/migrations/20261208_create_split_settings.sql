CREATE TABLE IF NOT EXISTS tb_split_pihak (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    persentase DECIMAL(5,2) NOT NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT chk_split_pihak_persentase CHECK (persentase >= 0 AND persentase <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tb_split_setting (
    id TINYINT NOT NULL PRIMARY KEY,
    versi INT NOT NULL DEFAULT 1,
    CONSTRAINT chk_split_setting_id CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tb_tax_setting (
    id TINYINT NOT NULL PRIMARY KEY,
    enabled TINYINT(1) NOT NULL DEFAULT 0,
    rate DECIMAL(5,2) NOT NULL DEFAULT 11.00,
    CONSTRAINT chk_tax_setting_id CHECK (id = 1),
    CONSTRAINT chk_tax_setting_rate CHECK (rate >= 0 AND rate <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO tb_tax_setting (id, enabled, rate) VALUES (1, 0, 11.00);

INSERT IGNORE INTO tb_split_setting (id, versi) VALUES (1, 1);
SET @split_seed_pct = COALESCE(
    (SELECT ROUND(bill_PT / NULLIF(bill_PT + bill_Karyawan, 0) * 100, 2) FROM tb_tarif ORDER BY id LIMIT 1),
    50.00
);
INSERT INTO tb_split_pihak (nama, persentase)
SELECT 'PT', @split_seed_pct WHERE NOT EXISTS (SELECT 1 FROM tb_split_pihak);
INSERT INTO tb_split_pihak (nama, persentase)
SELECT 'Karyawan', 100 - @split_seed_pct WHERE (SELECT COUNT(*) FROM tb_split_pihak) = 1;

ALTER TABLE tb_list_order
    ADD COLUMN harga_satuan DECIMAL(12,2) NULL,
    ADD COLUMN nominal_pt DECIMAL(12,2) NULL,
    ADD COLUMN nominal_karyawan DECIMAL(12,2) NULL,
    ADD COLUMN versi_split INT NULL;

-- PPN per pembayaran sudah tersimpan di tb_bayar.ppn; setting baru default off.
