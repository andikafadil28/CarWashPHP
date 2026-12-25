<!-- Modal tambah item -->
<div class="modal fade" id="tambahItem" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
      aria-labelledby="staticBackdropLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-fullscreen-md-down">
            <div class="modal-content">
                  <div class="modal-header">
                        <h1 class="modal-title fs-5" id="staticBackdropLabel">Tambah Layanan</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                  </div>
                  <div class="modal-body">
                        <form class="needs-validation" novalidate action="validate/validate_order_item.php"
                              method="post">
                              <input type="hidden" name="input_order_item_proses" value="1">
                              <?= csrf_field() ?>
                              <input type="hidden" name="kode_order" value="<?php echo $kode ?>">
                              <input type="hidden" name="no_Kendaraan" value="<?php echo $no_Kendaraan ?>">
                              <input type="hidden" name="pelanggan" value="<?php echo $customer ?>">
                              <input type="hidden" name="catatan" value="<?php echo $catatan ?>">
                              <input type="hidden" name="jenis_Kendaraan" value="<?php echo $jenis_Kendaraan ?>">
                              <input type="hidden" name="ukuran_Kendaraan" value="<?php echo $ukuran_Kendaraan ?>">
                              <div id="order-item-rows" class="vstack gap-2 pt-2">
                                    <div class="row g-2 align-items-center order-item-row">
                                          <div class="col-12 col-md-7">
                                                <select class="form-select" name="items[0][menu]" required>
                                                      <option value="">Pilih layanan...</option>
                                                      <?php foreach ($menu_options as $value) { ?>
                                                            <option value="<?php echo (int) $value['id'] ?>"><?php echo htmlspecialchars($value['nama'], ENT_QUOTES, 'UTF-8') ?></option>
                                                      <?php } ?>
                                                </select>
                                          </div>
                                          <div class="col-8 col-md-3">
                                                <input type="number" class="form-control" name="items[0][jumlah]" min="1" value="1" aria-label="Jumlah" required>
                                          </div>
                                          <div class="col-4 col-md-2 d-grid">
                                                <button type="button" class="btn btn-outline-danger remove-order-item" aria-label="Hapus layanan" disabled>&times;</button>
                                          </div>
                                    </div>
                              </div>
                              <button type="button" class="btn btn-sm btn-outline-primary mt-3" id="add-order-item">+ Tambah layanan</button>
                              <div class="form-floating mt-3">
                                    <input type="text" class="form-control" id="catatan_order" placeholder="Catatan opsional" name="catatan_order">
                                    <label for="catatan_order">Catatan (opsional)</label>
                              </div>
                              <template id="order-item-row-template">
                                    <div class="row g-2 align-items-center order-item-row">
                                          <div class="col-12 col-md-7">
                                                <select class="form-select" required>
                                                      <option value="">Pilih layanan...</option>
                                                      <?php foreach ($menu_options as $value) { ?>
                                                            <option value="<?php echo (int) $value['id'] ?>"><?php echo htmlspecialchars($value['nama'], ENT_QUOTES, 'UTF-8') ?></option>
                                                      <?php } ?>
                                                </select>
                                          </div>
                                          <div class="col-8 col-md-3"><input type="number" class="form-control" min="1" value="1" aria-label="Jumlah" required></div>
                                          <div class="col-4 col-md-2 d-grid"><button type="button" class="btn btn-outline-danger remove-order-item" aria-label="Hapus layanan">&times;</button></div>
                                    </div>
                              </template>
                              <script>
                                    (() => {
                                          const modal = document.getElementById('tambahItem');
                                          const rows = document.getElementById('order-item-rows');
                                          const template = document.getElementById('order-item-row-template');
                                          let nextIndex = 1;
                                          document.getElementById('add-order-item').addEventListener('click', () => {
                                                const row = template.content.firstElementChild.cloneNode(true);
                                                row.querySelector('select').name = `items[${nextIndex}][menu]`;
                                                row.querySelector('input').name = `items[${nextIndex}][jumlah]`;
                                                nextIndex++;
                                                rows.appendChild(row);
                                                row.querySelector('select').focus();
                                                updateRemoveButtons();
                                          });
                                          rows.addEventListener('click', event => {
                                                if (event.target.closest('.remove-order-item')) {
                                                      event.target.closest('.order-item-row').remove();
                                                      updateRemoveButtons();
                                                }
                                          });
                                          function updateRemoveButtons() {
                                                rows.querySelectorAll('.remove-order-item').forEach(button => button.disabled = rows.children.length === 1);
                                          }
                                          modal.addEventListener('hidden.bs.modal', () => {
                                                while (rows.children.length > 1) rows.lastElementChild.remove();
                                                rows.querySelector('select').value = '';
                                                rows.querySelector('input').value = '1';
                                                nextIndex = 1;
                                                updateRemoveButtons();
                                          });
                                    })();
                              </script>

                              <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary"
                                          data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary">Simpan layanan</button>
                              </div>
                        </form>
                  </div>
            </div>
      </div>
</div>
<!-- Modal tambah addon -->
<div class="modal fade" id="tambahAddon" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
      aria-labelledby="staticBackdropLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-fullscreen-md-down">
            <div class="modal-content">
                  <div class="modal-header">
                        <h1 class="modal-title fs-5" id="staticBackdropLabel">Tambah Layanan Tambahan</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                  </div>
                  <div class="modal-body">
                        <form class="needs-validation" novalidate action="validate/validate_order_item.php"
                              method="post">
                              <input type="hidden" name="input_addon_proses" value="1">
                              <?= csrf_field() ?>
                              <input type="hidden" name="kode_order" value="<?php echo $kode ?>">
                              <input type="hidden" name="no_Kendaraan" value="<?php echo $no_Kendaraan ?>">
                              <input type="hidden" name="pelanggan" value="<?php echo $customer ?>">
                              <input type="hidden" name="catatan" value="<?php echo $catatan ?>">
                              <input type="hidden" name="jenis_Kendaraan" value="<?php echo $jenis_Kendaraan ?>">
                              <input type="hidden" name="ukuran_Kendaraan" value="<?php echo $ukuran_Kendaraan ?>">
                              <div class="row mt-3">
                                    <div class="col-lg-6">
                                          <div class="form-floating mb-3">
                                                <select class="form-select select2" name="menu" id="menu-pilihan-addon"
                                                      data-placeholder="Pilih Layanan" style="width:100%">
                                                      <option value=""></option>
                                                      <?php
                                                      foreach ($menu_options as $value) {
                                                      ?>
                                                            <option value="<?php echo $value['id'] ?>">
                                                                  <?php echo $value['nama'] ?>
                                                            </option>
                                                      <?php
                                                      }
                                                      ?>
                                                </select>

                                          </div>
                                    </div>
                              </div>

                              <div class="row mb-3">
                                    <div class="col-lg-4">
                                          <div class="form-floating">
                                                <input type="number" class="form-control" id="floatingJumlahAddon"
                                                      placeholder="Masukan Jumlah" name="jumlah" required>
                                                <label for="floatingJumlahAddon">Jumlah Layanan</label>
                                                <div class="invalid-feedback">
                                                      Jumlah tidak boleh kosong
                                                </div>
                                          </div>
                                    </div>
                              </div>

                              <script>
                                    (function($) {
                                          $(function() {
                                                function initAddonSelect($modal) {
                                                      var $sel = $modal.find('#menu-pilihan-addon');
                                                      if ($sel.length && !$sel.hasClass('select2-initialized')) {
                                                            $sel.select2({
                                                                  placeholder: $sel.data('placeholder') || 'Pilih Layanan',
                                                                  allowClear: true,
                                                                  width: '100%',
                                                                  dropdownParent: $modal.find('.modal-content')
                                                            });
                                                            $sel.addClass('select2-initialized');
                                                      }
                                                }

                                                $('#tambahAddon').on('shown.bs.modal', function() {
                                                      initAddonSelect($(this));
                                                });

                                                initAddonSelect($('#tambahAddon'));
                                          });
                                    })(jQuery);
                              </script>
                              <div class="row mb-3">
                                    <div class="col">
                                          <div class="form-floating">
                                                <input type="text" class="form-control" id="catatan_order_addon"
                                                      placeholder="Masukan Keterangan" name="catatan_order">
                                                <label for="catatan_order_addon">Catatan</label>
                                          </div>
                                    </div>
                              </div>

                              <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary"
                                          data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary"
                                          name="input_addon_proses">Simpan</button>
                              </div>
                        </form>
                  </div>
            </div>
      </div>
</div>
<!-- Modal bayar -->

<?php
if (empty($result)) {
      echo "<div class='alert alert-warning'>Data tidak ditemukan</div>";
} else {
      foreach ($result as $row) {
?>
            <!-- Modal edit -->
            <div class="modal fade" id="ModalEdit<?php echo $row['id_list_order'] ?>" tabindex="-1"
                  aria-labelledby="staticBackdropLabel" aria-hidden="true">
                  <div class="modal-dialog modal-xl modal-fullscreen-md-down">
                        <div class="modal-content">
                              <div class="modal-header">
                                    <h1 class="modal-title fs-5" id="staticBackdropLabel">Edit Item</h1>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                              </div>
                              <div class="modal-body">
                                    <form class="needs-validation" novalidate action="validate/validate_edit_order_item.php"
                                          method="post">
                                          <?= csrf_field() ?>
                                          <input type="hidden" name="id_list_order" value="<?php echo $row['id_list_order'] ?>">
                                          <input type="hidden" name="kode_order" value="<?php echo $kode ?>">
                                          <input type="hidden" name="no_Kendaraan" value="<?php echo $no_Kendaraan ?>">
                                          <input type="hidden" name="pelanggan" value="<?php echo $customer ?>">
                                          <input type="hidden" name="catatan" value="<?php echo $catatan ?>">
                                          <input type="hidden" name="jenis_Kendaraan" value="<?php echo $jenis_Kendaraan ?>">
                                          <input type="hidden" name="ukuran_Kendaraan" value="<?php echo $ukuran_Kendaraan ?>">
                                          <div class="row mt-3">
                                                <div class="col-lg-6">
                                                      <div class="form-floating mb-3">
                                                            <select class="form-select" name="menu" id="">
                                                                  <option selected hidden value="">Pilih Layanan</option>
                                                                  <?php
                                                                  foreach ($menu_options as $value) {
                                                                        if ($row['menu'] == $value['id']) {
                                                                              echo "<option selected value='" . $value['id'] . "'>" . $value['nama'] . "</option>";
                                                                        } else {
                                                                              echo "<option value='" . $value['id'] . "'>" . $value['nama'] . "</option>";
                                                                        }
                                                                  ?>
                                                                  <?php
                                                                  }
                                                                  ?>
                                                            </select>
                                                            <label for="menu">Menu Makanan/Minuman</label>
                                                            <div class="invalid-feedback">
                                                                  Pilih Layanan
                                                            </div>
                                                      </div>
                                                </div>
                                                <div class="col-lg-4">
                                                      <div class="form-floating">
                                                            <input type="number" class="form-control" id="floatingJumlahEdit"
                                                                  placeholder="Masukan Jumlah" name="jumlah"
                                                                  value="<?php echo $row['jumlah'] ?>" required>
                                                            <label for="floatingJumlahEdit">Jumlah Porsi</label>
                                                            <div class="invalid-feedback">
                                                                  Jumlah tidak boleh kosong
                                                            </div>
                                                      </div>
                                                </div>
                                          </div>
                                          <div class="row mb-3">
                                                <div class="col">
                                                      <div class="form-floating">
                                                            <input type="text" class="form-control" id="catatan_order"
                                                                  placeholder="Masukan Keterangan" name="catatan_order"
                                                                  value="<?php echo $row['catatan_order'] ?>">
                                                            <label for="catatan_order_edit">Catatan</label>
                                                      </div>
                                                </div>

                                          </div>
                                          <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary"
                                                      data-bs-dismiss="modal">Close</button>
                                                <button type="submit" class="btn btn-primary" name="edit_order_item">Simpan</button>
                                          </div>
                                    </form>
                              </div>
                        </div>
                  </div>
            </div>



            <!-- Modal delete -->
            <?php if (!$order_is_paid): ?>
            <div class="modal fade" id="ModalDelete<?php echo $row['id_list_order'] ?>" tabindex="-1"
                  aria-labelledby="staticBackdropLabel" aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                              <div class="modal-header">
                                    <h1 class="modal-title fs-5" id="staticBackdropLabel">Hapus Item</h1>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                              </div>
                              <div class="modal-body">
                                    <p>Apakah Anda yakin ingin menghapus item ini?</p>
                                    <form action="validate/validate_delete_order_item.php" method="post">
                                          <?= csrf_field() ?>
                                          <input type="hidden" name="id_list_order" value="<?php echo $row['id_list_order'] ?>">
                                          <input type="hidden" name="kode_order" value="<?php echo $kode ?>">
                                          <input type="hidden" name="no_Kendaraan" value="<?php echo $no_Kendaraan ?>">
                                          <input type="hidden" name="pelanggan" value="<?php echo $customer ?>">
                                          <input type="hidden" name="catatan" value="<?php echo $catatan ?>">
                                          <input type="hidden" name="jenis_Kendaraan" value="<?php echo $jenis_Kendaraan ?>">
                                          <input type="hidden" name="ukuran_Kendaraan" value="<?php echo $ukuran_Kendaraan ?>">
                                          <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary"
                                                      data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-danger" name="delete_order_item">Hapus</button>
                                          </div>
                                    </form>
                              </div>
                        </div>
                  </div>
            </div>




<?php endif; ?>
<?php
      }
      ?>
      <?php if (!$order_is_paid): ?>
      <!-- Modal bayar -->
      <div class="modal fade" id="bayar" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
            aria-labelledby="staticBackdropLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-fullscreen-md-down">
                  <div class="modal-content">
                        <div class="modal-header">
                              <h1 class="modal-title fs-5" id="staticBackdropLabel">Pembayaran Layanan Cuci</h1>
                              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                              <div class="table-responsive">
                                    <table class="table table-hover">
                                          <thead>
                                                <tr>
                                                      <th scope="col">Layanan</th>
                                                      <th scope="col">Harga</th>
                                                      <th scope="col">Qty</th>
                                                      <th scope="col">Catatan</th>
                                                      <th scope="col">Total</th>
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
                                                            <td><?php echo $row['catatan_order'] ?></td>
                                                            <td>
                                                                  <?php
                                                                  if (isset($row['jenis_menu']) && (int)$row['jenis_menu'] === 3) {
                                                                        echo number_format($row['harganyanon'], 0, ',', '.');
                                                                  } else {
                                                                        echo number_format($row['harganya'], 0, ',', '.');
                                                                  }
                                                                  ?>
                                                            </td>
                                                      </tr>
                                                <?php
                                                }
                                                ?>
                                                <tr>
                                                      <td class="fw-bold" colspan="4">
                                                            Total Harga
                                                      </td>
                                                      <td class="fw-bold">
                                                            <?php
                                                            $total = 0;
                                                            $total2 = 0;
                                                            $total3 = 0;
                                                            foreach ($result as $row) {
                                                                  if (isset($row['jenis_menu']) && (int)$row['jenis_menu'] === 3) {
                                                                        $total += $row['harganyanon'];
                                                                  } else {
                                                                        $total += $row['harganya'];
                                                                        $total3 += $row['ppn_pajak'];
                                                                  }
                                                                  $total2 += $row['harganya_toko'];
                                                            }
                                                            echo number_format($total, 0, ',', '.');
                                                            ?>
                                                      </td>

                                                </tr>

                                                <tr>
                                                      <td colspan="4" class="fw-bold">
                                                            Grand Total
                                                      </td>
                                                      <td class="fw-bold">
                                                            <?php
                                                            // Ambil nilai diskon nominal dari input user jika ada, jika tidak pakai 0
                                                            $diskon_nominal = min($total, max(0, (float) ($_POST['diskon_nominal'] ?? $diskon)));
                                                            $grand_total = $total - $diskon_nominal;
                                                            ?>

                                                            <div>Diskon:
                                                                  -<?php echo number_format($diskon_nominal, 0, ',', '.'); ?>
                                                            </div>
                                                            <div>Total Harga:
                                                                  <?php echo number_format($grand_total, 0, ',', '.'); ?>
                                                            </div>
                                                            <?php
                                                            $taxResult = mysqli_query($conn, "SELECT enabled, rate FROM tb_tax_setting WHERE id = 1");
                                                             $taxSetting = $taxResult ? mysqli_fetch_assoc($taxResult) : null;
                                                             $ppn = $taxSetting && (int) $taxSetting['enabled'] === 1 ? round($total * (float) $taxSetting['rate'] / 100, 2) : 0;
                                                             $grand_total = $total - $diskon_nominal + $ppn;
                                                            // $grand_total += $ppn;
                                                            ?>
                                                            <?php if ($ppn > 0): ?><div>PPN <?= htmlspecialchars((string) $taxSetting['rate'], ENT_QUOTES, 'UTF-8') ?>%: <?php echo number_format($ppn, 0, ',', '.'); ?></div><?php endif; ?>
                                                            <div class="fw-bold">Grand Total:
                                                                  <?php echo number_format($grand_total, 0, ',', '.'); ?>
                                                            </div>
                                                      </td>
                                                </tr>
                                          </tbody>
                                    </table>

                              </div>
                              <span class="text-danger fs-h fw-semibold">Apakah anda yakin ingin melakukan pembayaran?</span>
                              <form class="needs-validation" novalidate action="validate/validate_bayar.php" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="kode_order" value="<?php echo $kode ?>">
                                    <input type="hidden" name="no_Kendaraan" value="<?php echo $no_Kendaraan ?>">
                                    <input type="hidden" name="pelanggan" value="<?php echo $customer ?>">
                                    <input type="hidden" name="catatan" value="<?php echo $catatan ?>">
                                    <input type="hidden" name="jenis_Kendaraan" value="<?php echo $jenis_Kendaraan ?>">
                                    <input type="hidden" name="ukuran_Kendaraan" value="<?php echo $ukuran_Kendaraan ?>">
                                    <input type="hidden" name="total_bayar" value="<?php echo $total ?>">
                                    <input type="hidden" name="grand_total" value="<?php echo $grand_total ?>">
                                    <input type="hidden" name="diskon" value="<?php echo $diskon_nominal ?>">
                                    <input type="hidden" name="harga_toko" value="<?php echo $total2 ?>">
                                    <input type="hidden" name="ppn" value="<?php echo $ppn ?>">
                                    <div class="row mt-3">
                                          <!-- <div class="col-lg-6">
                                                    <div class="form-floating mb-3">
                                                        <input type="text" class="form-control" id="total_bayar" placeholder="Total Bayar" name="total_bayar" value="<?php echo number_format($total, 0, ',', '.') ?>" readonly>
                                                        <label for="total_bayar">Total Bayar</label>
                                                    </div>
                                                </div> -->
                                          <div class="col-lg-12">
                                                <div class="form-floating mb-3">
                                                      <input type="number" class="form-control" id="bayar"
                                                            value="<?php echo $grand_total ?>"
                                                            placeholder="<?php echo $grand_total ?>" name="bayar" required>
                                                      <label for="bayar">Jumlah Bayar</label>
                                                      <div class="invalid-feedback">
                                                            Jumlah bayar tidak boleh kosong
                                                      </div>
                                                </div>
                                          </div>
                                    </div>
                                    <div class="modal-footer">
                                          <button type="button" class="btn btn-secondary"
                                                data-bs-dismiss="modal">Close</button>
                                          <button type="submit" class="btn btn-success" name="proses_bayar">Bayar</button>

                                    </div>
                              </form>
                        </div>
                  </div>
            </div>
      </div>
<?php endif; ?>

<?php
}
?>
