<?php
include "Database/connect.php";

$kode = (string) ($_GET['kode_order'] ?? '');
$no_Kendaraan = $_GET['no_Kendaraan'] ?? '';
$customer = $_GET['pelanggan'] ?? '';
$diskon = max(0, (float) ($_GET['diskon'] ?? 0));
$order_is_paid = false;
$payment_order_id = (string) ($_GET['kode_order'] ?? '');
$payment_stmt = mysqli_prepare($conn, "SELECT 1 FROM tb_bayar WHERE id_bayar = ? AND status_pembayaran = 'Lunas' LIMIT 1");
mysqli_stmt_bind_param($payment_stmt, "s", $payment_order_id);
mysqli_stmt_execute($payment_stmt);
$order_is_paid = mysqli_stmt_get_result($payment_stmt)->num_rows > 0;
mysqli_stmt_close($payment_stmt);
$ukuran_Kendaraan = $_GET['ukuran_Kendaraan'] ?? $_GET['ukuran_K'] ?? '';
$jenis_Kendaraan = $_GET['jenis_Kendaraan'] ?? $_GET['Jenis_K'] ?? '';
$catatan = $_GET['catatan'] ?? '';
$waktu_order = $_GET['waktu_order'] ?? date('Y-m-d H:i:s');
$metode_pembayaran = '';
$result = [];
require_once "inc/split.php";
try {
    $split_parties = split_get_active($conn);
    $split_version = split_version($conn);
} catch (Throwable $e) {
    $split_parties = [];
    $split_version = 1;
    error_log($e->getMessage());
}
$paymentStmt = mysqli_prepare($conn, "SELECT metode_pembayaran FROM tb_bayar WHERE id_bayar = ? AND status_pembayaran = 'Lunas' LIMIT 1");
mysqli_stmt_bind_param($paymentStmt, 's', $kode);
mysqli_stmt_execute($paymentStmt);
$paymentRow = mysqli_fetch_assoc(mysqli_stmt_get_result($paymentStmt));
$metode_pembayaran = (string) ($paymentRow['metode_pembayaran'] ?? '');
mysqli_stmt_close($paymentStmt);

$header_stmt = mysqli_prepare($conn, "SELECT * FROM tb_order WHERE id_order = ? LIMIT 1");
mysqli_stmt_bind_param($header_stmt, 's', $kode);
mysqli_stmt_execute($header_stmt);
$order_header = mysqli_stmt_get_result($header_stmt);
if ($order_header && $header = mysqli_fetch_array($order_header, MYSQLI_ASSOC)) {
    $no_Kendaraan = $header['no_Kendaraan'] ?? $no_Kendaraan;
    $customer = $header['pelanggan'] ?? $customer;
    $ukuran_Kendaraan = $header['ukuran_Kendaraan'] ?? $ukuran_Kendaraan;
    $jenis_Kendaraan = $header['jenis_Kendaraan'] ?? $jenis_Kendaraan;
    $catatan = $header['catatan'] ?? $catatan;
    $waktu_order = $header['waktu_order'] ?? $waktu_order;
}

$query = mysqli_query($conn, "SELECT
    tb_order.*,
    tb_order.jenis_Kendaraan AS jenis_K,
    tb_order.ukuran_Kendaraan AS ukuran_K,
    user.username,
    tb_list_order.*,
    tb_list_order.tarif AS menu,
    tb_tarif.nama_tarif AS nama,
    tb_tarif.nama_tarif,
    tb_tarif.keterangan_tarif,
    COALESCE(tb_list_order.harga_satuan, tb_tarif.bill_PT + tb_tarif.bill_Karyawan) AS harga_jual,
    COALESCE(tb_list_order.harga_satuan, tb_tarif.bill_PT + tb_tarif.bill_Karyawan) AS harga,
    (COALESCE(tb_list_order.harga_satuan, tb_tarif.bill_PT + tb_tarif.bill_Karyawan) * tb_list_order.jumlah) AS harganya,
    COALESCE(tb_list_order.harga_satuan, tb_tarif.bill_PT + tb_tarif.bill_Karyawan) AS harga_satuan,
    COALESCE(tb_list_order.nominal_pt, tb_tarif.bill_PT) * tb_list_order.jumlah AS harganya_pt,
    COALESCE(tb_list_order.nominal_karyawan, tb_tarif.bill_Karyawan) * tb_list_order.jumlah AS harganya_karyawan,
    COALESCE(tb_list_order.nominal_karyawan, tb_tarif.bill_Karyawan) * tb_list_order.jumlah AS harganya_toko,
    COALESCE(tb_list_order.nominal_karyawan, tb_tarif.bill_Karyawan) * tb_list_order.jumlah AS harganyanon,
    0 AS ppn_pajak,
    tb_bayar.id_bayar
FROM tb_order
LEFT JOIN user ON user.id = tb_order.kasir
LEFT JOIN tb_list_order ON tb_list_order.kode_order = tb_order.id_order
LEFT JOIN tb_tarif ON tb_tarif.id = tb_list_order.tarif
LEFT JOIN tb_bayar ON tb_bayar.id_bayar = tb_order.id_order AND tb_bayar.status_pembayaran = 'Lunas'
WHERE tb_order.id_order = '$kode'
ORDER BY tb_list_order.id_list_order ASC");

$jenis_Kendaraan_sql = mysqli_real_escape_string($conn, $jenis_Kendaraan);
$ukuran_Kendaraan_sql = mysqli_real_escape_string($conn, $ukuran_Kendaraan);
$set_menu = mysqli_query($conn, "SELECT tb_tarif.id, tb_tarif.nama_tarif AS nama, tb_tarif.bill_PT + tb_tarif.bill_Karyawan AS harga
FROM tb_tarif
WHERE tb_tarif.jenis_Kendaraan = '$jenis_Kendaraan_sql'
AND tb_tarif.ukuran_Kendaraan = '$ukuran_Kendaraan_sql'
AND tb_tarif.status = 1");
$menu_options = [];
if ($set_menu) {
    while ($menu_record = mysqli_fetch_array($set_menu, MYSQLI_ASSOC)) {
        $menu_options[] = $menu_record;
    }
}

if (!$query) {
    error_log('Order detail query failed: ' . mysqli_error($conn));
    http_response_code(500);
    die('Detail order tidak dapat dimuat saat ini. Coba lagi nanti.');
}

while ($record = mysqli_fetch_array($query, MYSQLI_ASSOC)) {
    if (!empty($record['id_list_order'])) {
        $result[] = $record;
    }
}
$total = 0;
foreach ($result as $row) {
    $total += (isset($row['jenis_menu']) && (int) $row['jenis_menu'] === 3)
        ? (float) $row['harganyanon']
        : (float) $row['harganya'];
}
$diskon_nominal = min($total, max(0, (float) ($_POST['diskon_nominal'] ?? $diskon)));
$taxResult = mysqli_query($conn, "SELECT enabled, rate FROM tb_tax_setting WHERE id = 1");
$taxSetting = $taxResult ? mysqli_fetch_assoc($taxResult) : null;
$ppn = $taxSetting && (int) $taxSetting['enabled'] === 1 ? round($total * (float) $taxSetting['rate'] / 100, 2) : 0;
$grand_total = $total - $diskon_nominal + $ppn;
?>

<!-- Conten -->
<div class="container-fluid px-0 px-md-3" id="transaction-detail">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <h5 class="mb-0 fw-bold"><i class="bi bi-receipt me-2"></i>Detail Transaksi <span class="badge rounded-pill bg-light text-dark ms-1">#<?php echo htmlspecialchars((string) $kode, ENT_QUOTES, 'UTF-8') ?></span></h5>
            <a href="order" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali ke transaksi</a>
        </div>
        <div class="card-body p-3 p-md-4">
            <?php if (($_GET['paid'] ?? '') === '1' && $order_is_paid): ?>
                <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center gap-3" role="status">
                    <div><strong>Pembayaran berhasil.</strong><br><span>Kembalian: Rp <?php echo number_format(max(0, (float) ($_GET['change'] ?? 0)), 0, ',', '.') ?></span></div>
                    <button type="button" class="btn btn-success" onclick="printStruk()"><i class="bi bi-printer me-1"></i>Cetak struk</button>
                </div>
            <?php endif; ?>
            <?php if (($_GET['payment_cancelled'] ?? '') === '1'): ?><div class="alert alert-warning" role="status">Pembayaran dibatalkan dan order dibuka kembali.</div><?php endif; ?>
            <div class="row g-2 mb-4">
                <div class="col-6 col-lg-3"><div class="border rounded p-2 h-100"><div class="small text-muted"><i class="bi bi-car-front me-1"></i>No. Kendaraan</div><strong><?php echo htmlspecialchars((string) $no_Kendaraan, ENT_QUOTES, 'UTF-8') ?></strong><small class="d-block text-muted mt-1"><?php echo htmlspecialchars((string) ($jenis_Kendaraan . ' / ' . $ukuran_Kendaraan), ENT_QUOTES, 'UTF-8') ?></small></div></div>
                <div class="col-6 col-lg-3"><div class="border rounded p-2 h-100"><div class="small text-muted">Pelanggan</div><strong><?php echo htmlspecialchars((string) $customer, ENT_QUOTES, 'UTF-8') ?></strong></div></div>
                <div class="col-6 col-lg-2"><div class="border rounded p-2 h-100"><div class="small text-muted"><i class="bi bi-card-text me-1"></i>Catatan</div><span><?php echo htmlspecialchars((string) ($catatan !== '' ? $catatan : '-'), ENT_QUOTES, 'UTF-8') ?></span></div></div>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h6 class="mb-0 fw-bold">Layanan dalam order</h6>
                <?php if (!$order_is_paid): ?><button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#tambahItem"><i class="bi bi-plus-lg me-1"></i>Tambah layanan</button><?php endif; ?>
            </div>
            <div class="row mt-0">
                    <?php
                    if (!$order_is_paid) include "inc/modal/modal_order_item.php";
                    ?>
                    <?php
                    if (empty($result)) {
                    } else {
                    ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th scope="col">Layanan</th>
                                        <th scope="col">Tarif</th>
                                        <th scope="col">Jumlah</th>
                                        <th scope="col">Total</th>
                                        <th scope="col">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php

                                    foreach ($result as $row) {
                                    ?>
                                        <tr>
                                            <td><?php echo $row['nama'] ?></td>
                                            <td>
                                                <?php
                                                if (isset($row['jenis_menu']) && (int)$row['jenis_menu'] === 3) {
                                                    echo number_format(($row['harga'] + $row['pajak']), 0, ',', '.');
                                                } else {
                                                    echo number_format($row['harga_jual'], 0, ',', '.');
                                                }
                                                ?>
                                            </td>
                                            <td><?php echo $row['jumlah'] ?></td>
                                            <td>
                                                <?php
                                                if (isset($row['jenis_menu']) && (int)$row['jenis_menu'] === 3) {
                                                    echo number_format($row['harganyanon'], 0, ',', '.');
                                                } else {
                                                    echo number_format($row['harganya'], 0, ',', '.');
                                                }
                                                ?>
                                            </td>
                                            <td>
                                                <div class="d-flex">
                                                    <?php
                                                    if (!$order_is_paid && $_SESSION["level_kantin"] == 1) {

                                                    ?>
                                                        <button class="btn btn-warning btn-sm me-2" data-bs-toggle="modal" data-bs-target="#ModalEdit<?php echo $row['id_list_order'] ?>"> <i class="bi bi-pencil-fill"></i></button>
                                                        <button class="btn btn-danger btn-sm me-2" data-bs-toggle="modal" data-bs-target="#ModalDelete<?php echo $row['id_list_order'] ?>"> <i class="bi bi-trash-fill"></i></button>
                                                    <?php
                                                    } elseif (!$order_is_paid) {
                                                    ?>
                                                        <button class="btn btn-warning btn-sm me-2" data-bs-toggle="modal" data-bs-target="#ModalEdit<?php echo $row['id_list_order'] ?>"> <i class="bi bi-pencil-fill"></i></button>
                                                        <button class="btn btn-danger btn-sm me-2" data-bs-toggle="modal" data-bs-target="#ModalDelete<?php echo $row['id_list_order'] ?>"> <i class="bi bi-trash-fill"></i></button>
                                                    <?php
                                                    }
                                                    ?>


                                                </div>

                                            </td>
                                        </tr>
                                    <?php
                                    }
                                    ?>
                                    <tr>
                                        <td class="fw-bold" colspan="3">
                                            Total Harga
                                        </td>
                                        <td class="fw-bold">
                                            <?php
                                            echo number_format($total, 0, ',', '.');
                                            ?>
                                        </td>

                                    </tr>

                                    <tr>
                                        <td colspan="3" class="fw-bold">
                                            Grand Total
                                        </td>
                                        <td class="fw-bold">
                                            <?php
                                            ?>
                                            <form method="post" action="">
                                                <div class="mb-2">
                                                    <label for="diskon_nominal" class="form-label">Diskon (Rp)</label>
                                                    <input type="number" min="0" max="<?php echo $total; ?>" step="1" name="diskon_nominal" id="diskon_nominal" class="form-control form-control-sm d-inline-block" style="width:120px;" value="<?php echo htmlspecialchars((string) $diskon_nominal, ENT_QUOTES, 'UTF-8'); ?>" onchange="this.form.submit()">
                                                </div>
                                            </form>
                                            <div>Diskon: -<?php echo number_format($diskon_nominal, 0, ',', '.'); ?></div>
                                            <?php
                                            // $ppn = $grand_total * 0.11;
                                            // $grand_total += $ppn;
                                            ?>
                                            <?php if ($ppn > 0): ?><div>PPN <?= htmlspecialchars((string) $taxSetting['rate'], ENT_QUOTES, 'UTF-8') ?>%: <?= number_format($ppn, 0, ',', '.') ?></div><?php endif; ?>
                                            <div class="fw-bold">Grand Total: <?php echo number_format($grand_total, 0, ',', '.'); ?></div>

                                        </td>
                                    </tr>
                                </tbody>
                            </table>

                        </div>
                    <?php
                    }
                    ?>
                    <div>
                        <?php
                        if ($_SESSION["level_kantin"] == 1) {
                        ?>
                            <?php if (!$order_is_paid): ?>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahItem"><i class="bi bi-plus-square-dotted"></i> Tambah layanan</button>
                                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#bayar"><i class="bi bi-cash-coin"></i> Bayar</button>
                            <?php endif; ?>
                            <?php if ($order_is_paid): ?><button class="btn btn-info" onclick="printStruk()"><i class="bi bi-printer"></i> Print Struk</button><?php endif; ?>
                            <?php if ($order_is_paid): ?>
                                <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelPayment"><i class="bi bi-receipt-cutoff me-1"></i>Batalkan pembayaran</button>
                            <?php endif; ?>
                        <?php
                        } else {
                            // Cek apakah sudah bayar (id_bayar tidak kosong pada salah satu item)
                            $sudah_bayar = false;
                            if (!empty($result)) {
                                foreach ($result as $row) {
                                    if (!empty($row['id_bayar'])) {
                                        $sudah_bayar = true;
                                        break;
                                    }
                                }
                            }
                        ?>
                            <?php if (!$order_is_paid): ?>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahItem"><i class="bi bi-plus-square-dotted"></i> Tambah layanan</button>
                                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#bayar"><i class="bi bi-cash-coin"></i> Bayar</button>
                            <?php endif; ?>
                            <button class="btn btn-info<?php echo $order_is_paid ? '' : ' disabled'; ?>" onclick="if(<?php echo $order_is_paid ? 'true' : 'false'; ?>) printStruk()"><i class="bi bi-printer"></i> Print Struk</button>
                        <?php
                        }
                        ?>

                    </div>
                </div>
            </div>
        </div>
    </div>

<style>
    #transaction-detail > .card { width: 100%; margin: 0; border: 1px solid #dfe4e8; border-radius: 10px; box-shadow: 0 2px 8px rgba(25, 40, 55, .06); }
    #transaction-detail > .card > .card-header { background: #fff; padding: 15px 20px; border-bottom: 1px solid #e5e9ed; }
    #transaction-detail .card-body { padding: 20px 24px !important; }
    #transaction-detail .card-body > .row.g-2 > div > .border { min-height: 78px; padding: 12px !important; border-color: #e1e5e9 !important; border-radius: 8px !important; background: #fff; }
    #transaction-detail .card-body > .row.g-2 .small.text-muted { margin-bottom: 4px; }
    #transaction-detail .card-body > .d-flex.mb-2 { margin-top: 22px; }
    #transaction-detail .table-responsive { border: 1px solid #e1e5e9; border-radius: 8px; }
    #transaction-detail .table { margin-bottom: 0; }
    #transaction-detail .table thead th { background: #f7f8fa; color: #59616d; font-size: .74rem; text-transform: uppercase; white-space: nowrap; border-bottom: 1px solid #e1e5e9; }
    #transaction-detail .table th, #transaction-detail .table td { padding: 12px 14px; vertical-align: middle; }
    #transaction-detail .table tbody tr:last-child td { background: #fbfcfd; }
    #transaction-detail .table tbody tr:last-child td:last-child { min-width: 260px; }
    #transaction-detail .table tbody tr:last-child td form { margin-top: 10px; }
    #transaction-detail .table tbody tr:last-child td form .form-label { font-size: .85rem; }
    #transaction-detail .row.mt-0 > div:last-child { position: sticky; bottom: 0; z-index: 4; display: flex; justify-content: flex-end; gap: 8px; padding: 12px 0; margin-top: 12px; border-top: 1px solid #e1e5e9; background: rgba(255,255,255,.97); }
    @media (max-width: 767.98px) {
        #transaction-detail { padding-right: .5rem; padding-left: .5rem; }
        #transaction-detail .card-body { padding: 12px !important; }
        #transaction-detail > .card > .card-header { padding: 12px; }
        #transaction-detail > .card > .card-header h5 { min-width: 0; font-size: 1rem; overflow-wrap: anywhere; }
        #transaction-detail > .card > .card-header .btn { flex: 0 0 auto; }
        #transaction-detail .card-body > .row.g-2 > div { min-width: 0; }
        #transaction-detail .card-body > .row.g-2 > div > .border { overflow-wrap: anywhere; }
        #transaction-detail .table-responsive { overflow-x: auto; }
        #transaction-detail .table { min-width: 560px; }
        #transaction-detail .table tbody tr:last-child td:last-child { min-width: 260px; }
        #transaction-detail .row.mt-0 > div:last-child { position: sticky; bottom: 0; flex-wrap: wrap; justify-content: stretch; padding: 10px 0; }
        #transaction-detail .row.mt-0 > div:last-child .btn { flex: 1 1 140px; }
    }
</style>
    <?php if ($order_is_paid && (int) ($_SESSION['level_kantin'] ?? 0) === 1): ?>
    <div class="modal fade" id="cancelPayment" tabindex="-1" aria-labelledby="cancelPaymentTitle" aria-hidden="true">
        <div class="modal-dialog"><div class="modal-content">
            <div class="modal-header"><h2 class="modal-title fs-5" id="cancelPaymentTitle">Batalkan pembayaran</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <form method="post" action="validate/validate_cancel_payment.php">
                <?= csrf_field() ?>
                <input type="hidden" name="kode_order" value="<?php echo htmlspecialchars((string) $kode, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="modal-body"><div class="alert alert-warning small">Pembayaran akan ditandai batal dan order bisa dibayar ulang. Tindakan ini dicatat di audit log.</div><label for="cancelReason" class="form-label">Alasan pembatalan</label><textarea class="form-control" id="cancelReason" name="alasan_koreksi" rows="3" maxlength="500" required></textarea></div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kembali</button><button class="btn btn-danger" type="submit">Batalkan pembayaran</button></div>
            </form>
        </div></div>
    </div>
    <?php endif; ?>


    <div id="strukContent" style="display: none;">

        <style>
            @page { size: 58mm auto; margin: 2mm; }
            #struk_body { width: 54mm; font: 11px/1.35 'Courier New', monospace; color: #000; }
            #struk_body h2 { text-align: center; margin: 3px 0; font-size: 14px; font-weight: 700; }
            #struk_body table { width: 100%; font-size: 11px; margin: 5px 0; border-collapse: collapse; }
            #struk_body th, #struk_body td { border: 0; padding: 1px 0; vertical-align: top; }
            #struk_body .text-center { text-align: center; }
            #struk_body .text-right { text-align: right; }
            #struk_body .separator { border-top: 1px dashed #000; margin: 5px 0; }
            #struk_body .grand-total-line { border-top: 1px solid #000; padding-top: 5px; margin-top: 5px; font-size: 14px; }
            #struk_body .small-detail { font-size: 10px; font-weight: 400; }
            #struk_body .receipt-meta { overflow-wrap: anywhere; }
        </style>

        <div id="struk_body" class="container">
            <h2 class="text-center">Carwash Demo</h2>
            <h2 class="text-center">Struk Pembayaran</h2>

            <div class="separator"></div>

            <div class="receipt-meta">Waktu: <?php echo htmlspecialchars((string) $waktu_order, ENT_QUOTES, 'UTF-8') ?></div>
            <div class="receipt-meta">Order: <?php echo htmlspecialchars((string) $kode, ENT_QUOTES, 'UTF-8') ?></div>
            <div class="receipt-meta">Kendaraan: <?php echo htmlspecialchars((string) $no_Kendaraan, ENT_QUOTES, 'UTF-8') ?> · <?php echo htmlspecialchars((string) $jenis_Kendaraan, ENT_QUOTES, 'UTF-8') ?> / <?php echo htmlspecialchars((string) $ukuran_Kendaraan, ENT_QUOTES, 'UTF-8') ?></div>
            <div class="receipt-meta">Pelanggan: <?php echo htmlspecialchars((string) $customer, ENT_QUOTES, 'UTF-8') ?></div>
            <?php if ($metode_pembayaran !== ''): ?><div class="receipt-meta">Metode bayar: <?php echo htmlspecialchars($metode_pembayaran, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <?php if ($catatan !== ''): ?><div class="receipt-meta">Catatan: <?php echo htmlspecialchars((string) $catatan, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

            <div class="separator"></div>

            <table>
                <thead>
                    <tr>
                        <th style="width: 55%;">Layanan</th>
                        <th class="text-center" style="width: 10%;">Qty</th>
                        <th class="text-right" style="width: 35%;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    foreach ($result as $row) {
                        $harga_unit = number_format($row['harga_jual'], 0, ',', '.');
                        $total_item = number_format($row['harganya'], 0, ',', '.');
                    ?>
                        <tr>
                            <td colspan="1">
                                <?php echo $row['nama']; ?>
                            </td>
                            <td class="text-center">
                                <?php echo $row['jumlah']; ?>
                            </td>
                            <td class="text-right">
                                <?php echo $total_item; ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="small-detail">
                                @ <?php echo $harga_unit; ?>
                            </td>
                            <td colspan="2" class="small-detail">
                                <?php echo (!empty($row['catatan_order']) ? 'Catatan: ' . $row['catatan_order'] : ''); ?>
                            </td>
                        </tr>
                    <?php
                    }
                    ?>
                </tbody>
            </table>

            <div class="separator"></div>

            <div class="text-right">
                <div>Diskon: -<?php echo number_format($diskon_nominal, 0, ',', '.'); ?></div>
                <div>Subtotal: Rp <?php echo number_format($total, 0, ',', '.') ?></div>
                <?php if ($ppn > 0): ?><div>PPN: Rp <?php echo number_format($ppn, 0, ',', '.') ?></div><?php endif; ?>
                <h3 class="grand-total-line">Total bayar: Rp <?php echo number_format($grand_total, 0, ',', '.') ?></h3>

            </div>
            <div class="text-center small-detail" style="margin-top: 10px;font-weight: bold;">
                Rincian pembayaran
            </div>
            <div class="text-center small-detail" style="margin-top: 10px;font-weight: bold;">
                TERIMA KASIH ATAS KUNJUNGAN ANDA!
            </div>

        </div>
    </div>



    <script>
        function printStruk() {
            const printFrame = document.createElement('iframe');
            printFrame.style.cssText = 'position:fixed;width:0;height:0;border:0;right:0;bottom:0';
            document.body.appendChild(printFrame);
            const printDocument = printFrame.contentDocument;
            printDocument.open();
            printDocument.write('<!doctype html><html><head><meta charset="utf-8"><title>Struk</title></head><body>' + document.getElementById('strukContent').innerHTML + '</body></html>');
            printFrame.onload = () => {
                printFrame.contentWindow.focus();
                printFrame.contentWindow.print();
                printFrame.contentWindow.onafterprint = () => printFrame.remove();
            };
            printDocument.close();
        }
    </script>
    <script>
        $(document).ready(function() {
            $('#menu-pilihan').select2({
                // Opsi untuk placeholder, akan muncul di kotak pencarian
                placeholder: 'Ketik nama layanan...',
                allowClear: true // Memungkinkan pengguna untuk menghapus pilihan
            });
        });
    </script>


    <script>
        (() => {
            'use strict'

            // Fetch all the forms we want to apply custom Bootstrap validation styles to
            const forms = document.querySelectorAll('.needs-validation')

            // Loop over them and prevent submission
            Array.from(forms).forEach(form => {
                form.addEventListener('submit', event => {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }

                    form.classList.add('was-validated')
                }, false)
            })
        })()
    </script>
    <style>
        .logo-struk {
            width: 5px;
            height: auto;
        }
    </style>

    <style>
        /* Include the CSS here or link to an external stylesheet */
        .card {
            border: 1px solid #ccc;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            width: 97%;
            /* Example width for the card */
            margin: 20px;
            display: flex;
            flex-direction: column;
        }

        .card-header {
            background-color: #f0f0f0;
            padding: 10px 15px;
            border-bottom: 1px solid #eee;
            font-weight: bold;
        }

        .card-body-scrollable {
            overflow-x: auto;
            /* Adds horizontal scrollbar when content overflows */
            padding: 15px;
            /* white-space: nowrap; /* Uncomment if you want text to stay on one line */
        }

        .long-content {
            min-width: 800px;
            /* Ensure content is wide enough to trigger scroll */
            /* Adjust this value based on your content's natural width */
        }
    </style>
