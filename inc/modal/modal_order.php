<!-- Modal tambah order -->
<div class="modal fade" id="ModalTambah" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title fs-5" id="staticBackdropLabel">Buat Transaksi Cuci Kendaraan</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form class="needs-validation" novalidate action="validate/validate_input_order.php" method="post">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <div class="form-floating">
                                <input type="text" class="form-control" id="floatingkodeorder" placeholder="" name="kode_order" value="<?php echo htmlspecialchars((string) ($_SESSION['new_order_code'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" readonly>
                                <label for="floatingkodeorder">Kode Order</label>
                                <div class="invalid-feedback">
                                    Masukan Kode Order
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="form-floating">
                                <input type="text" class="form-control" id="floatingmeja" placeholder="no kendaraan" name="no_Kendaraan" required>
                                <label for="floatingmeja">No Kendaraan</label>
                                <div class="invalid-feedback">
                                    Nomor Kendaraan tidak boleh kosong
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="form-floating">
                                <input type="text" class="form-control" id="floatingpelanggan" placeholder="nama pelanggan" name="pelanggan" required>
                                <label for="floatingpelanggan">Pelanggan</label>
                                <div class="invalid-feedback">
                                    Nama Pelanggan tidak boleh kosong
                                </div>
                            </div>
                        </div>

                    </div>
                    <div class="row g-3 mt-0">
                        <div class="col-12 col-md-6">
                                    <div class="form-floating">
                                <select class="form-select" aria-label="Default select example"
                                    name="ukuran_Kendaraan" id="ukuranKendaraanBaru" required>
                                    <option selected hidden value="">Pilih Ukuran Kendaraan</option>
                                    <option value="Besar">Besar</option>
                                    <option value="Sedang">Sedang</option>
                                    <option value="Kecil">Kecil</option>
                                </select>
                                <label for="ukuranKendaraanBaru">Ukuran Kendaraan</label>
                                <div class="invalid-feedback">
                                    Jenis Menu tidak boleh kosong
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="form-floating">
                                <select class="form-select" aria-label="Default select example"
                                    name="jenis_Kendaraan" id="jenisKendaraanBaru" required>
                                    <option selected hidden value="">Pilih Jenis Kendaraan</option>
                                    <option value="Mobil">Mobil</option>
                                    <option value="Motor">Motor</option>
                                </select>
                                <label for="jenisKendaraanBaru">Jenis Kendaraan</label>
                                <div class="invalid-feedback">
                                    Jenis Menu tidak boleh kosong
                                </div>
                            </div>
                        </div>

                    </div>
                    <div class="row g-3 mt-0">
                        <div class="col-12">
                            <div class="form-floating">
                                <input type="text" class="form-control" id="catatan" placeholder="Masukan Catatan Jika Ada" name="catatan">
                                <label for="catatan">Catatan</label>
                            </div>
                        </div>
                    </div>


                    <div class="modal-footer px-0 pb-0">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary" name="input_order_proses">Buat Order</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php
if (empty($result)) {
    echo "<div class='alert alert-warning'>Data tidak ditemukan</div>";
} else {
    foreach ($result as $row) {
?>
        <!-- Modal edit -->
        <div class="modal fade" id="ModalEdit<?php echo $row['id_order'] ?>" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-fullscreen-md-down">
                <div class="modal-content">
                    <div class="modal-header">
                        <h1 class="modal-title fs-5" id="staticBackdropLabel">Edit Order</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form class="needs-validation" novalidate action="validate/validate_edit_order.php" method="post">
                            <?= csrf_field() ?>
                            <div class="row mt-3">
                                <div class="col-lg-3">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="floatingkodeorder" placeholder="" name="kode_order" value="<?php echo $row['id_order'] ?>" readonly>
                                        <label for="floatingkodeorder">Kode Order</label>
                                        <div class="invalid-feedback">
                                            Masukan Kode Order
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-2">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="floatingNoKendaraan" placeholder="no kendaraan" name="no_Kendaraan" value="<?php echo $row['no_Kendaraan'] ?>" required>
                                        <label for="floatingNoKendaraan">No Kendaraan</label>
                                        <div class="invalid-feedback">
                                            Nomor Kendaraan tidak boleh kosong
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-5">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="floatingpelanggan" placeholder="nama pelanggan" name="pelanggan" value="<?php echo $row['pelanggan'] ?>" required>
                                        <label for="floatingpelanggan">Pelanggan</label>
                                        <div class="invalid-feedback">
                                            Nama Pelanggan tidak boleh kosong
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-2">
                                    <div class="form-floating">
                                        <select class="form-select" aria-label="Default select example" name="ukuran_Kendaraan" required>
                                            <option value="Besar" <?php echo ($row['ukuran_K'] == 'Besar') ? 'selected' : ''; ?>>Besar</option>
                                            <option value="Sedang" <?php echo ($row['ukuran_K'] == 'Sedang') ? 'selected' : ''; ?>>Sedang</option>
                                            <option value="Kecil" <?php echo ($row['ukuran_K'] == 'Kecil') ? 'selected' : ''; ?>>Kecil</option>
                                        </select>
                                        <label for="floatingUkuran">Kategori Ukuran</label>
                                        <div class="invalid-feedback">
                                            Ukuran Kendaraan tidak boleh kosong
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-lg-6">
                                    <div class="form-floating">
                                        <select class="form-select" aria-label="Default select example" name="jenis_Kendaraan" required>
                                            <option value="Mobil" <?php echo ($row['jenis_K'] == 'Mobil') ? 'selected' : ''; ?>>Mobil</option>
                                            <option value="Motor" <?php echo ($row['jenis_K'] == 'Motor') ? 'selected' : ''; ?>>Motor</option>
                                        </select>
                                        <label for="floatingJenis">Kategori Kendaraan</label>
                                        <div class="invalid-feedback">
                                            Jenis Kendaraan tidak boleh kosong
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="catatan" placeholder="Masukan Catatan Jika Ada" name="catatan" value="<?php echo $row['catatan'] ?>">
                                        <label for="catatan">Catatan</label>
                                    </div>
                                </div>
                            </div>


                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-primary" name="input_order_edit">Update Order</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal delete -->
        <div class="modal fade" id="ModalDelete<?php echo $row['id_order'] ?>" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-fullscreen-md-down">
                <div class="modal-content">
                    <div class="modal-header">
                        <h1 class="modal-title fs-5" id="staticBackdropLabel">Delete</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form class="needs-validation" novalidate action="validate/validate_delete_order.php" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_order" value="<?php echo $row['id_order'] ?>">

                            <div class="col-lg-12">

                                <h5>Apakah anda yakin ingin menghapus order atas nama <b><?php echo $row['pelanggan'] ?> dengan kode order <?php echo $row['id_order'] ?> ?</b></h5>


                            </div>


                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-danger" name="input_order_delete">Hapus Data</button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </div>
        <!-- End Modal delete -->
<?php
    }
}
?>
