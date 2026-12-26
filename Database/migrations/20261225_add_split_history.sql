CREATE TABLE IF NOT EXISTS tb_split_history (
    versi INT NOT NULL,
    id_pihak INT NOT NULL,
    nama VARCHAR(100) NOT NULL,
    persentase DECIMAL(5,2) NOT NULL,
    mulai_berlaku DATETIME NOT NULL,
    diubah_oleh BIGINT NULL,
    PRIMARY KEY (versi, id_pihak),
    KEY idx_split_history_mulai (mulai_berlaku),
    CONSTRAINT fk_split_history_pihak FOREIGN KEY (id_pihak) REFERENCES tb_split_pihak (id),
    CONSTRAINT fk_split_history_user FOREIGN KEY (diubah_oleh) REFERENCES user (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO tb_split_history (versi, id_pihak, nama, persentase, mulai_berlaku, diubah_oleh)
SELECT ss.versi, sp.id, sp.nama, sp.persentase, CURRENT_TIMESTAMP, NULL
FROM tb_split_setting ss
JOIN tb_split_pihak sp ON sp.aktif = 1
WHERE NOT EXISTS (
    SELECT 1 FROM tb_split_history h
    WHERE h.versi = ss.versi AND h.id_pihak = sp.id
);
