-- Large deterministic demo dataset. Run after all schema migrations.
-- Demo login: demo_kasir / demo123
-- Adds tagged records only; it does not delete or rewrite regular business data.

START TRANSACTION;

INSERT INTO `user` (`username`, `password`, `status`, `level`)
VALUES ('demo_kasir', '$2y$10$2Twp3s.dv5BX67u.rnmJl.FkwruauKp1tk1kgcFe38res.v.Pp3Iq', 1, 2)
ON DUPLICATE KEY UPDATE `password` = VALUES(`password`), `status` = 1, `level` = 2;

SET @demo_kasir_id = (SELECT `id` FROM `user` WHERE `username` = 'demo_kasir' LIMIT 1);
SET @demo_admin_id = (SELECT `id` FROM `user` WHERE `level` = 1 ORDER BY `id` LIMIT 1);
SET @demo_split_version = COALESCE((SELECT `versi` FROM `tb_split_setting` WHERE `id` = 1), 1);
SET @demo_pt_percent = COALESCE((SELECT `persentase` FROM `tb_split_pihak` WHERE `aktif` = 1 ORDER BY `id` LIMIT 1), 50);
SET @demo_tax_enabled = COALESCE((SELECT `enabled` FROM `tb_tax_setting` WHERE `id` = 1), 0);
SET @demo_tax_rate = COALESCE((SELECT `rate` FROM `tb_tax_setting` WHERE `id` = 1), 0);

CREATE TEMPORARY TABLE `_demo_numbers` (`n` INT NOT NULL PRIMARY KEY);
INSERT INTO `_demo_numbers` (`n`)
SELECT ones.`n` + tens.`n` * 10 + hundreds.`n` * 100 + 1
FROM (SELECT 0 AS `n` UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) ones
CROSS JOIN (SELECT 0 AS `n` UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) tens
CROSS JOIN (SELECT 0 AS `n` UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) hundreds
WHERE ones.`n` + tens.`n` * 10 + hundreds.`n` * 100 < 120;

INSERT INTO `tb_pelanggan` (`nama`)
SELECT CONCAT('Demo Pelanggan ', LPAD(n.`n`, 3, '0'))
FROM `_demo_numbers` n
WHERE n.`n` <= 40
  AND NOT EXISTS (SELECT 1 FROM `tb_pelanggan` p WHERE p.`nama` = CONCAT('Demo Pelanggan ', LPAD(n.`n`, 3, '0')));

INSERT INTO `tb_kendaraan` (`id_pelanggan`, `no_kendaraan`, `jenis_kendaraan`, `ukuran_kendaraan`)
SELECT p.`id`, CONCAT('B ', LPAD(1000 + n.`n`, 4, '0'), IF(MOD(n.`n`, 2) = 0, ' DMO', ' VMO')),
       IF(n.`n` <= 24, 'Mobil', 'Motor'),
       CASE MOD(n.`n`, 3) WHEN 0 THEN 'Kecil' WHEN 1 THEN 'Sedang' ELSE 'Besar' END
FROM `_demo_numbers` n
JOIN `tb_pelanggan` p ON p.`nama` = CONCAT('Demo Pelanggan ', LPAD(n.`n`, 3, '0'))
WHERE n.`n` <= 40
  AND NOT EXISTS (SELECT 1 FROM `tb_kendaraan` v WHERE v.`no_kendaraan` = CONCAT('B ', LPAD(1000 + n.`n`, 4, '0'), IF(MOD(n.`n`, 2) = 0, ' DMO', ' VMO')));

INSERT INTO `tb_tarif` (`nama_tarif`, `keterangan_tarif`, `bill_PT`, `bill_Karyawan`, `jenis_Kendaraan`, `ukuran_Kendaraan`, `status`)
SELECT seed.`nama_tarif`, seed.`keterangan_tarif`,
       ROUND(seed.`harga` * @demo_pt_percent / 100, 2),
       seed.`harga` - ROUND(seed.`harga` * @demo_pt_percent / 100, 2),
       seed.`jenis_Kendaraan`, seed.`ukuran_Kendaraan`, 1
FROM (
    SELECT '[DEMO] Cuci Reguler' AS `nama_tarif`, 'Cuci luar dan lap kering - data demo' AS `keterangan_tarif`, 35000 AS `harga`, 'Mobil' AS `jenis_Kendaraan`, 'Kecil' AS `ukuran_Kendaraan`
    UNION ALL SELECT '[DEMO] Cuci Reguler', 'Cuci luar dan lap kering - data demo', 45000, 'Mobil', 'Sedang'
    UNION ALL SELECT '[DEMO] Cuci Reguler', 'Cuci luar dan lap kering - data demo', 55000, 'Mobil', 'Besar'
    UNION ALL SELECT '[DEMO] Cuci Reguler', 'Cuci luar dan lap kering - data demo', 18000, 'Motor', 'Kecil'
    UNION ALL SELECT '[DEMO] Cuci Reguler', 'Cuci luar dan lap kering - data demo', 22000, 'Motor', 'Sedang'
    UNION ALL SELECT '[DEMO] Cuci Reguler', 'Cuci luar dan lap kering - data demo', 26000, 'Motor', 'Besar'
    UNION ALL SELECT '[DEMO] Wax Express', 'Wax cepat setelah pencucian - data demo', 55000, 'Mobil', 'Kecil'
    UNION ALL SELECT '[DEMO] Wax Express', 'Wax cepat setelah pencucian - data demo', 70000, 'Mobil', 'Sedang'
    UNION ALL SELECT '[DEMO] Wax Express', 'Wax cepat setelah pencucian - data demo', 85000, 'Mobil', 'Besar'
    UNION ALL SELECT '[DEMO] Wax Express', 'Wax cepat setelah pencucian - data demo', 30000, 'Motor', 'Kecil'
    UNION ALL SELECT '[DEMO] Wax Express', 'Wax cepat setelah pencucian - data demo', 36000, 'Motor', 'Sedang'
    UNION ALL SELECT '[DEMO] Wax Express', 'Wax cepat setelah pencucian - data demo', 42000, 'Motor', 'Besar'
    UNION ALL SELECT '[DEMO] Interior Detail', 'Pembersihan detail interior - data demo', 80000, 'Mobil', 'Kecil'
    UNION ALL SELECT '[DEMO] Interior Detail', 'Pembersihan detail interior - data demo', 95000, 'Mobil', 'Sedang'
    UNION ALL SELECT '[DEMO] Interior Detail', 'Pembersihan detail interior - data demo', 110000, 'Mobil', 'Besar'
    UNION ALL SELECT '[DEMO] Poles Bodi', 'Poles bodi motor - data demo', 45000, 'Motor', 'Kecil'
    UNION ALL SELECT '[DEMO] Poles Bodi', 'Poles bodi motor - data demo', 55000, 'Motor', 'Sedang'
    UNION ALL SELECT '[DEMO] Poles Bodi', 'Poles bodi motor - data demo', 65000, 'Motor', 'Besar'
) seed
WHERE NOT EXISTS (
    SELECT 1 FROM `tb_tarif` t
    WHERE t.`nama_tarif` = seed.`nama_tarif`
      AND t.`jenis_Kendaraan` = seed.`jenis_Kendaraan`
      AND t.`ukuran_Kendaraan` = seed.`ukuran_Kendaraan`
);

INSERT INTO `tb_order` (`id_order`, `kasir`, `pelanggan`, `jenis_Kendaraan`, `ukuran_Kendaraan`, `no_Kendaraan`, `waktu_order`, `catatan`, `id_kendaraan`)
SELECT 991000000000 + n.`n`, @demo_kasir_id, p.`nama`, v.`jenis_kendaraan`, v.`ukuran_kendaraan`, v.`no_kendaraan`,
       DATE_SUB(DATE_SUB(NOW(), INTERVAL MOD(n.`n` * 17, 180) DAY), INTERVAL MOD(n.`n` * 29, 1440) MINUTE),
       CASE MOD(n.`n`, 7) WHEN 0 THEN 'Demo: pelanggan menunggu di lokasi' WHEN 1 THEN 'Demo: prioritas kaca dan spion' ELSE '' END,
       v.`id`
FROM `_demo_numbers` n
JOIN `tb_kendaraan` v ON v.`no_kendaraan` = CONCAT('B ', LPAD(1000 + MOD(n.`n` - 1, 40) + 1, 4, '0'), IF(MOD(MOD(n.`n` - 1, 40) + 1, 2) = 0, ' DMO', ' VMO'))
JOIN `tb_pelanggan` p ON p.`id` = v.`id_pelanggan`
WHERE NOT EXISTS (SELECT 1 FROM `tb_order` o WHERE o.`id_order` = 991000000000 + n.`n`);

INSERT INTO `tb_list_order` (`kode_order`, `tarif`, `jumlah`, `catatan_order`, `status`, `harga_satuan`, `nominal_pt`, `nominal_karyawan`, `versi_split`)
SELECT o.`id_order`, t.`id`, 1, '', IF(MOD(o.`id_order` - 991000000000, 10) BETWEEN 1 AND 8, 'Lunas', '0'),
       t.`bill_PT` + t.`bill_Karyawan`, t.`bill_PT`, t.`bill_Karyawan`, @demo_split_version
FROM `tb_order` o
JOIN `tb_tarif` t ON t.`nama_tarif` = '[DEMO] Cuci Reguler'
                  AND t.`jenis_Kendaraan` = o.`jenis_Kendaraan` AND t.`ukuran_Kendaraan` = o.`ukuran_Kendaraan`
WHERE o.`id_order` BETWEEN 991000000001 AND 991000000120
  AND NOT EXISTS (SELECT 1 FROM `tb_list_order` li WHERE li.`kode_order` = o.`id_order` AND li.`tarif` = t.`id`);

INSERT INTO `tb_list_order` (`kode_order`, `tarif`, `jumlah`, `catatan_order`, `status`, `harga_satuan`, `nominal_pt`, `nominal_karyawan`, `versi_split`)
SELECT o.`id_order`, t.`id`, 1, IF(MOD(o.`id_order`, 2) = 0, 'Demo: tambah wax', ''), IF(MOD(o.`id_order` - 991000000000, 10) BETWEEN 1 AND 8, 'Lunas', '0'),
       t.`bill_PT` + t.`bill_Karyawan`, t.`bill_PT`, t.`bill_Karyawan`, @demo_split_version
FROM `tb_order` o
JOIN `tb_tarif` t ON t.`nama_tarif` = IF(o.`jenis_Kendaraan` = 'Mobil', '[DEMO] Wax Express', '[DEMO] Poles Bodi')
                  AND t.`jenis_Kendaraan` = o.`jenis_Kendaraan` AND t.`ukuran_Kendaraan` = o.`ukuran_Kendaraan`
WHERE o.`id_order` BETWEEN 991000000001 AND 991000000120 AND MOD(o.`id_order`, 2) = 0
  AND NOT EXISTS (SELECT 1 FROM `tb_list_order` li WHERE li.`kode_order` = o.`id_order` AND li.`tarif` = t.`id`);

INSERT INTO `tb_list_order` (`kode_order`, `tarif`, `jumlah`, `catatan_order`, `status`, `harga_satuan`, `nominal_pt`, `nominal_karyawan`, `versi_split`)
SELECT o.`id_order`, t.`id`, 1, 'Demo: layanan tambahan', IF(MOD(o.`id_order` - 991000000000, 10) BETWEEN 1 AND 8, 'Lunas', '0'),
       t.`bill_PT` + t.`bill_Karyawan`, t.`bill_PT`, t.`bill_Karyawan`, @demo_split_version
FROM `tb_order` o
JOIN `tb_tarif` t ON t.`nama_tarif` = '[DEMO] Interior Detail'
                  AND t.`jenis_Kendaraan` = o.`jenis_Kendaraan` AND t.`ukuran_Kendaraan` = o.`ukuran_Kendaraan`
WHERE o.`id_order` BETWEEN 991000000001 AND 991000000120
  AND o.`jenis_Kendaraan` = 'Mobil' AND MOD(o.`id_order`, 5) = 0
  AND NOT EXISTS (SELECT 1 FROM `tb_list_order` li WHERE li.`kode_order` = o.`id_order` AND li.`tarif` = t.`id`);

INSERT INTO `tb_bayar` (`id_bayar`, `nominal_uang`, `jumlah_bayar`, `ppn`, `nominal_pt`, `nominal_karyawan`, `diskon`, `waktu_bayar`, `kode_order_bayar`, `metode_pembayaran`, `status_pembayaran`, `alasan_koreksi`, `dikoreksi_oleh`)
SELECT totals.`id_order`,
       IF(totals.`metode` = 'Tunai', CEILING(totals.`grand_total` / 10000) * 10000, totals.`grand_total`),
       totals.`grand_total`, totals.`ppn`, totals.`net_pt`, totals.`net_employee`, totals.`diskon`,
       DATE_ADD(totals.`waktu_order`, INTERVAL 15 MINUTE), totals.`id_order`, totals.`metode`,
       IF(MOD(totals.`id_order` - 991000000000, 10) = 9, 'Dibatalkan', 'Lunas'),
       IF(MOD(totals.`id_order` - 991000000000, 10) = 9, 'Demo: simulasi koreksi transaksi', NULL),
       IF(MOD(totals.`id_order` - 991000000000, 10) = 9, @demo_admin_id, NULL)
FROM (
    SELECT o.`id_order`, o.`waktu_order`,
           SUM(li.`harga_satuan` * li.`jumlah`) AS `subtotal`,
           IF(MOD(o.`id_order`, 4) = 0, 3000, 0) AS `diskon`,
           IF(@demo_tax_enabled = 1, ROUND(SUM(li.`harga_satuan` * li.`jumlah`) * @demo_tax_rate / 100, 2), 0) AS `ppn`,
           SUM(li.`nominal_pt` * li.`jumlah`) AS `total_pt`,
           SUM(li.`nominal_karyawan` * li.`jumlah`) AS `total_employee`,
           ELT(MOD(o.`id_order`, 4) + 1, 'Tunai', 'Transfer', 'QRIS', 'Kartu') AS `metode`,
           (SUM(li.`harga_satuan` * li.`jumlah`) - IF(MOD(o.`id_order`, 4) = 0, 3000, 0)
             + IF(@demo_tax_enabled = 1, ROUND(SUM(li.`harga_satuan` * li.`jumlah`) * @demo_tax_rate / 100, 2), 0)) AS `grand_total`,
           ROUND(SUM(li.`nominal_pt` * li.`jumlah`) *
             (SUM(li.`harga_satuan` * li.`jumlah`) - IF(MOD(o.`id_order`, 4) = 0, 3000, 0)) /
             SUM(li.`harga_satuan` * li.`jumlah`), 2) AS `net_pt`,
           (SUM(li.`harga_satuan` * li.`jumlah`) - IF(MOD(o.`id_order`, 4) = 0, 3000, 0)) -
             ROUND(SUM(li.`nominal_pt` * li.`jumlah`) *
             (SUM(li.`harga_satuan` * li.`jumlah`) - IF(MOD(o.`id_order`, 4) = 0, 3000, 0)) /
             SUM(li.`harga_satuan` * li.`jumlah`), 2) AS `net_employee`
    FROM `tb_order` o
    JOIN `tb_list_order` li ON li.`kode_order` = o.`id_order`
    WHERE o.`id_order` BETWEEN 991000000001 AND 991000000120
      AND MOD(o.`id_order` - 991000000000, 10) BETWEEN 1 AND 9
    GROUP BY o.`id_order`, o.`waktu_order`
) totals
WHERE NOT EXISTS (SELECT 1 FROM `tb_bayar` b WHERE b.`id_bayar` = totals.`id_order`);

DROP TEMPORARY TABLE `_demo_numbers`;
COMMIT;

-- Expected: 40 demo vehicles, 120 demo orders, 3 services per order at most,
-- 12 unpaid orders, 12 canceled payments, and 96 active paid orders.
