<style>
      .carwash-topbar {
            position: sticky;
            top: 0;
            z-index: 1050;
            background: #ffffff;
            border-bottom: 1px solid #d7efff;
            box-shadow: 0 10px 28px rgba(8, 66, 152, .08) !important;
      }

      .carwash-topbar .btn-link,
      .carwash-topbar .nav-link {
            color: #0b5ed7;
      }

      .carwash-topbar .img-profile {
            object-fit: contain;
      }
</style>

<nav class="navbar navbar-expand navbar-light topbar mb-4 shadow carwash-topbar">

      <!-- Sidebar Toggle (Topbar) -->
      <button id="sidebarToggleTop" class="btn btn-link rounded-circle mr-3" type="button" aria-label="Buka atau tutup navigasi" title="Buka atau tutup navigasi">
            <i class="bi bi-list fs-4"></i>
      </button>

     

      <!-- Topbar Navbar -->
      <ul class="navbar-nav ml-auto">

            <!-- Nav Item - Search Dropdown (Visible Only XS) -->
            <li class="nav-item dropdown no-arrow d-sm-none">
                  <a class="nav-link dropdown-toggle" href="#" id="searchDropdown" role="button" data-toggle="dropdown"
                        aria-haspopup="true" aria-expanded="false">
                        <i class="fas fa-search fa-fw"></i>
                  </a>
                  <!-- Dropdown - Messages -->
                  <div class="dropdown-menu dropdown-menu-right p-3 shadow animated--grow-in"
                        aria-labelledby="searchDropdown">
                        <form class="form-inline mr-auto w-100 navbar-search">
                              <div class="input-group">
                                    <input type="text" class="form-control bg-light border-0 small"
                                              placeholder="Cari..." aria-label="Cari"
                                          aria-describedby="basic-addon2">
                                    <div class="input-group-append">
                                          <button class="btn btn-primary" type="button">
                                                <i class="fas fa-search fa-sm"></i>
                                          </button>
                                    </div>
                              </div>
                        </form>
                  </div>
            </li>

            <!-- Nav Item - Alerts -->
            

            <div class="topbar-divider d-none d-sm-block"></div>

            <!-- Nav Item - User Information -->
            <li class="nav-item dropdown no-arrow">
                  <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-toggle="dropdown"
                        aria-haspopup="true" aria-expanded="false">
                        <span
                              class="mr-2 d-none d-lg-inline text-gray-600 small"><?php echo $hasil['username']; ?></span>
                        <img class="img-profile rounded-circle bg-primary p-1" src="assets/brand/carwash-logo.svg">
                  </a>
                  <!-- Dropdown - User Information -->
                  <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in"
                        aria-labelledby="userDropdown">
                        
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="#" data-toggle="modal" data-target="#logoutModal">
                              <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>
                              Keluar
                        </a>
                  </div>
            </li>

      </ul>
      <div class="modal fade" id="logoutModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
            aria-hidden="true">
            <div class="modal-dialog" role="document">
                  <div class="modal-content">
                        <div class="modal-header">
                  <h5 class="modal-title" id="exampleModalLabel">Keluar dari sistem?</h5>
                  <button class="close" type="button" data-dismiss="modal" aria-label="Tutup">
                                    <span aria-hidden="true">×</span>
                              </button>
                        </div>
            <div class="modal-body">Pilih <strong>Keluar</strong> untuk mengakhiri sesi Anda.
                        </div>
                        <div class="modal-footer">
                  <button class="btn btn-secondary" type="button" data-dismiss="modal">Batal</button>
                              <form action="logout" method="post" class="m-0">
                                    <?= csrf_field() ?>
                                        <button class="btn btn-primary" type="submit">Keluar</button>
                              </form>
                        </div>
                  </div>
            </div>
      </div>

</nav>
