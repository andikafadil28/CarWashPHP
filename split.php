<?php
include "Database/connect.php";
require_once "inc/split.php";
try {
    $parties = split_get_all($conn);
} catch (Throwable $e) {
    $parties = [];
}
$total_percent = array_sum(array_column(array_filter($parties, static fn($p) => (int) $p['aktif'] === 1), 'persentase'));
try {
    $taxStmt = mysqli_query($conn, "SELECT enabled, rate FROM tb_tax_setting WHERE id = 1");
    $taxSetting = $taxStmt ? mysqli_fetch_assoc($taxStmt) : null;
} catch (Throwable $e) {
    $taxSetting = null;
    error_log('Tax settings unavailable: ' . $e->getMessage());
}
?>
<div class="container-fluid py-4">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-dark text-white"><h5 class="mb-0">Pengaturan Pembagian Pendapatan</h5></div>
        <div class="card-body">
            <div class="alert alert-info">Persentase berlaku saat order baru ditambahkan. Bagian transaksi lama tetap mengikuti nominal tarif/snapshot sebelumnya. Total wajib 100%.</div>
            <?php if (!$parties): ?>
                <div class="alert alert-warning">Tabel pengaturan belum tersedia atau belum ada pihak aktif. Jalankan migration dan cek error koneksi/schema.</div>
            <?php else: ?>
                <form method="post" action="validate/validate_split_settings.php">
                    <?= csrf_field() ?>
                    <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Nama pihak</th><th style="width:200px">Persentase</th></tr></thead><tbody>
                    <?php foreach ($parties as $party): if (!(int) ($party['aktif'] ?? 1)) continue; ?>
                        <tr>
                            <td><input class="form-control" name="nama[]" maxlength="100" required value="<?= htmlspecialchars($party['nama'], ENT_QUOTES, 'UTF-8') ?>"></td>
                            <td><div class="input-group"><input class="form-control" type="number" name="persentase[]" min="0" max="100" step="0.01" required value="<?= htmlspecialchars((string) $party['persentase'], ENT_QUOTES, 'UTF-8') ?>"><span class="input-group-text">%</span></div><input type="hidden" name="id[]" value="<?= (int) $party['id'] ?>"></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody></table></div>
                    <p class="fw-semibold">Total saat ini: <?= number_format((float) $total_percent, 2) ?>%</p>
                    <button class="btn btn-primary" type="submit" name="save_split" value="1">Simpan Pembagian</button>
                </form>
                <div class="text-muted small mt-3">Skema transaksi saat ini mendukung dua pihak. Mengganti nama aman; menambah pihak memerlukan migrasi pembayaran yang lebih luas.</div>
            <?php endif; ?>
            <?php if (!$taxSetting): ?>
                <div class="alert alert-warning">Pengaturan PPN belum tersedia. Jalankan migration terbaru untuk membuat <code>tb_tax_setting</code>.</div>
            <?php else: ?>
                <hr class="my-4">
                <h6 class="fw-bold">Pengaturan PPN</h6>
                <form method="post" action="validate/validate_split_settings.php" class="row g-3 align-items-end">
                    <?= csrf_field() ?>
                    <input type="hidden" name="save_tax" value="1">
                    <div class="col-auto"><div class="form-check"><input class="form-check-input" type="checkbox" name="tax_enabled" value="1" id="tax_enabled" <?= (int) $taxSetting['enabled'] ? 'checked' : '' ?>><label class="form-check-label" for="tax_enabled">Gunakan PPN</label></div></div>
                    <div class="col-auto"><label for="tax_rate" class="form-label">Tarif PPN</label><div class="input-group"><input class="form-control" type="number" id="tax_rate" name="tax_rate" min="0" max="100" step="0.01" value="<?= htmlspecialchars((string) $taxSetting['rate'], ENT_QUOTES, 'UTF-8') ?>"><span class="input-group-text">%</span></div></div>
                    <div class="col-auto"><button class="btn btn-primary" type="submit">Simpan PPN</button></div>
                </form>
                <div class="text-muted small mt-2">PPN dihitung dari subtotal sebelum diskon. Pembayaran lama tidak berubah.</div>
            <?php endif; ?>
        </div>
    </div>
</div>
