-- Dummy data for local development. Safe to run repeatedly.
-- Demo login username: demo_kasir (password: demo123)
-- Change or remove this account before using a production database.

START TRANSACTION;

INSERT INTO `user` (`username`, `password`, `status`, `level`)
SELECT 'demo_kasir', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 1, 2
WHERE NOT EXISTS (SELECT 1 FROM `user` WHERE `username` = 'demo_kasir');

SET @demo_kasir_id = (SELECT `id` FROM `user` WHERE `username` = 'demo_kasir' LIMIT 1);

INSERT INTO `tb_tarif` (`nama_tarif`, `keterangan_tarif`, `bill_PT`, `bill_Karyawan`, `jenis_Kendaraan`, `ukuran_Kendaraan`, `status`)
SELECT seed.`nama_tarif`, seed.`keterangan_tarif`, seed.`bill_PT`, seed.`bill_Karyawan`, seed.`jenis_Kendaraan`, seed.`ukuran_Kendaraan`, 1
FROM (
    SELECT 'Cuci Reguler' AS `nama_tarif`, 'Cuci luar dan lap kering' AS `keterangan_tarif`, 24000 AS `bill_PT`, 10000 AS `bill_Karyawan`, 'Mobil' AS `jenis_Kendaraan`, 'Kecil' AS `ukuran_Kendaraan`
    UNION ALL SELECT 'Cuci Reguler', 'Cuci luar dan lap kering', 30000, 12000, 'Mobil', 'Sedang'
    UNION ALL SELECT 'Cuci Reguler', 'Cuci luar dan lap kering', 36000, 14000, 'Mobil', 'Besar'
    UNION ALL SELECT 'Cuci Reguler', 'Cuci luar dan lap kering', 12000, 5000, 'Motor', 'Kecil'
    UNION ALL SELECT 'Cuci Reguler', 'Cuci luar dan lap kering', 15000, 6000, 'Motor', 'Sedang'
    UNION ALL SELECT 'Cuci Reguler', 'Cuci luar dan lap kering', 18000, 7000, 'Motor', 'Besar'
    UNION ALL SELECT 'Wax Express', 'Wax cepat setelah pencucian', 32000, 13000, 'Mobil', 'Kecil'
    UNION ALL SELECT 'Wax Express', 'Wax cepat setelah pencucian', 40000, 16000, 'Mobil', 'Sedang'
    UNION ALL SELECT 'Wax Express', 'Wax cepat setelah pencucian', 48000, 19000, 'Mobil', 'Besar'
) AS seed
WHERE NOT EXISTS (
    SELECT 1 FROM `tb_tarif` t
    WHERE t.`nama_tarif` = seed.`nama_tarif`
      AND t.`jenis_Kendaraan` = seed.`jenis_Kendaraan`
      AND t.`ukuran_Kendaraan` = seed.`ukuran_Kendaraan`
);

SET @tarif_mobil_kecil = (SELECT `id` FROM `tb_tarif` WHERE `nama_tarif` = 'Cuci Reguler' AND `jenis_Kendaraan` = 'Mobil' AND `ukuran_Kendaraan` = 'Kecil' ORDER BY `id` DESC LIMIT 1);
SET @tarif_motor_kecil = (SELECT `id` FROM `tb_tarif` WHERE `nama_tarif` = 'Cuci Reguler' AND `jenis_Kendaraan` = 'Motor' AND `ukuran_Kendaraan` = 'Kecil' ORDER BY `id` DESC LIMIT 1);
SET @tarif_wax_mobil = (SELECT `id` FROM `tb_tarif` WHERE `nama_tarif` = 'Wax Express' AND `jenis_Kendaraan` = 'Mobil' AND `ukuran_Kendaraan` = 'Kecil' ORDER BY `id` DESC LIMIT 1);
SET @split_versi = COALESCE((SELECT `versi` FROM `tb_split_setting` WHERE `id` = 1), 1);

INSERT INTO `tb_order` (`id_order`, `kasir`, `pelanggan`, `jenis_Kendaraan`, `ukuran_Kendaraan`, `no_Kendaraan`, `catatan`)
SELECT 990000000001, @demo_kasir_id, 'Budi Santoso', 'Mobil', 'Kecil', 'B 1234 DMY', 'Order dummy belum dibayar'
WHERE NOT EXISTS (SELECT 1 FROM `tb_order` WHERE `id_order` = 990000000001);

INSERT INTO `tb_order` (`id_order`, `kasir`, `pelanggan`, `jenis_Kendaraan`, `ukuran_Kendaraan`, `no_Kendaraan`, `catatan`)
SELECT 990000000002, @demo_kasir_id, 'Siti Aminah', 'Motor', 'Kecil', 'B 5678 DMY', 'Order dummy sudah dibayar'
WHERE NOT EXISTS (SELECT 1 FROM `tb_order` WHERE `id_order` = 990000000002);

INSERT INTO `tb_list_order` (`kode_order`, `tarif`, `jumlah`, `catatan_order`, `status`, `harga_satuan`, `nominal_pt`, `nominal_karyawan`, `versi_split`)
SELECT 990000000001, t.`id`, 1, '', '0', t.`bill_PT` + t.`bill_Karyawan`, t.`bill_PT`, t.`bill_Karyawan`, @split_versi
FROM `tb_tarif` t
WHERE t.`id` = @tarif_mobil_kecil
  AND NOT EXISTS (SELECT 1 FROM `tb_list_order` WHERE `kode_order` = 990000000001 AND `tarif` = t.`id`);

INSERT INTO `tb_list_order` (`kode_order`, `tarif`, `jumlah`, `catatan_order`, `status`, `harga_satuan`, `nominal_pt`, `nominal_karyawan`, `versi_split`)
SELECT 990000000002, t.`id`, 1, 'Tolong hati-hati dengan spion', 'Lunas', t.`bill_PT` + t.`bill_Karyawan`, t.`bill_PT`, t.`bill_Karyawan`, @split_versi
FROM `tb_tarif` t
WHERE t.`id` = @tarif_motor_kecil
  AND NOT EXISTS (SELECT 1 FROM `tb_list_order` WHERE `kode_order` = 990000000002 AND `tarif` = t.`id`);

INSERT INTO `tb_list_order` (`kode_order`, `tarif`, `jumlah`, `catatan_order`, `status`, `harga_satuan`, `nominal_pt`, `nominal_karyawan`, `versi_split`)
SELECT 990000000002, t.`id`, 1, '', 'Lunas', t.`bill_PT` + t.`bill_Karyawan`, t.`bill_PT`, t.`bill_Karyawan`, @split_versi
FROM `tb_tarif` t
WHERE t.`id` = @tarif_wax_mobil
  AND NOT EXISTS (SELECT 1 FROM `tb_list_order` WHERE `kode_order` = 990000000002 AND `tarif` = t.`id`);

INSERT INTO `tb_bayar` (`id_bayar`, `nominal_uang`, `jumlah_bayar`, `ppn`, `nominal_pt`, `nominal_karyawan`, `diskon`, `kode_order_bayar`)
SELECT 990000000002,
       totals.subtotal,
       totals.subtotal,
       0,
       totals.nominal_pt,
       totals.nominal_karyawan,
       0,
       990000000002
FROM (
    SELECT SUM(lo.`harga_satuan` * lo.`jumlah`) AS subtotal,
           SUM(lo.`nominal_pt` * lo.`jumlah`) AS nominal_pt,
           SUM(lo.`nominal_karyawan` * lo.`jumlah`) AS nominal_karyawan
    FROM `tb_list_order` lo
    WHERE lo.`kode_order` = 990000000002
) AS totals
WHERE totals.subtotal IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM `tb_bayar` WHERE `id_bayar` = 990000000002);

COMMIT;
