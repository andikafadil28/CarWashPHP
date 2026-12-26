CREATE TABLE IF NOT EXISTS tb_pelanggan (
    id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_pelanggan_nama (nama)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS tb_kendaraan (
    id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_pelanggan BIGINT NOT NULL,
    no_kendaraan VARCHAR(50) NOT NULL,
    jenis_kendaraan VARCHAR(100) NOT NULL,
    ukuran_kendaraan VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_kendaraan_nomor (no_kendaraan),
    CONSTRAINT fk_kendaraan_pelanggan FOREIGN KEY (id_pelanggan) REFERENCES tb_pelanggan (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE tb_order ADD COLUMN id_kendaraan BIGINT NULL;
ALTER TABLE tb_order ADD CONSTRAINT fk_order_kendaraan FOREIGN KEY (id_kendaraan) REFERENCES tb_kendaraan (id) ON DELETE SET NULL;
ALTER TABLE tb_bayar ADD COLUMN metode_pembayaran VARCHAR(30) NOT NULL DEFAULT 'Tunai';
ALTER TABLE tb_bayar ADD COLUMN status_pembayaran VARCHAR(20) NOT NULL DEFAULT 'Lunas';
ALTER TABLE tb_bayar ADD COLUMN alasan_koreksi VARCHAR(500) NULL;
ALTER TABLE tb_bayar ADD COLUMN dikoreksi_oleh BIGINT NULL;
ALTER TABLE tb_bayar ADD CONSTRAINT fk_bayar_koreksi_user FOREIGN KEY (dikoreksi_oleh) REFERENCES user (id) ON DELETE SET NULL;

INSERT INTO tb_pelanggan (nama)
SELECT DISTINCT TRIM(pelanggan) FROM tb_order WHERE TRIM(pelanggan) <> '';

INSERT INTO tb_kendaraan (id_pelanggan, no_kendaraan, jenis_kendaraan, ukuran_kendaraan)
SELECT p.id, TRIM(o.no_Kendaraan), o.jenis_Kendaraan, o.ukuran_Kendaraan
FROM tb_order o
JOIN tb_pelanggan p ON p.nama = TRIM(o.pelanggan)
JOIN (SELECT MAX(id_order) AS id_order FROM tb_order GROUP BY TRIM(no_Kendaraan)) newest ON newest.id_order = o.id_order
WHERE TRIM(o.no_Kendaraan) <> '';

UPDATE tb_order o
JOIN tb_kendaraan v ON v.no_kendaraan = TRIM(o.no_Kendaraan)
SET o.id_kendaraan = v.id;

CREATE TABLE IF NOT EXISTS tb_audit_log (
    id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    actor_id BIGINT NULL,
    action VARCHAR(50) NOT NULL,
    entity_type VARCHAR(50) NOT NULL,
    entity_id VARCHAR(100) NOT NULL,
    old_data JSON NULL,
    new_data JSON NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_entity (entity_type, entity_id),
    KEY idx_audit_created_at (created_at),
    CONSTRAINT fk_audit_actor FOREIGN KEY (actor_id) REFERENCES user (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
