<?php
if (empty($_SESSION["username_kantin"])) {
    header('location:login');
}

include_once "inc/auth.php";
include "Database/connect.php";
$stmt_user = mysqli_prepare($conn, "SELECT * FROM user WHERE username = ? LIMIT 1");
mysqli_stmt_bind_param($stmt_user, "s", $_SESSION["username_kantin"]);
mysqli_stmt_execute($stmt_user);
$query = mysqli_stmt_get_result($stmt_user);
$hasil = mysqli_fetch_array($query);
mysqli_stmt_close($stmt_user);
?>
<?php include 'head.php'; ?>


<body id="page-top" class="sidebar-toggled">

      <!-- Page Wrapper -->
      <div id="wrapper">

            <!-- Sidebar -->
            <?php include 'sidebar.php'; ?>

            <!-- Content Wrapper -->
            <div id="content-wrapper" class="d-flex flex-column">

                  <!-- Main Content -->
                  <div id="content">

                        <!-- Topbar -->
                        <?php include 'head.php'; ?>
                        <?php include 'navbar.php'; ?>
                        <!-- End of Topbar -->
                        <div class="row mb-5">
                              <?php
                              include $page;
                              ?>
                        </div>
                        <!-- Conten -->

                        <!-- Footer -->
                        <footer class="sticky-footer bg-white">
                              <div class="container my-auto">
                                    <div class="copyright text-center my-auto">
                                          <span>&copy; <?php echo date('Y'); ?> Carwash App. Semua hak dilindungi.</span>
                                    </div>
                              </div>
                        </footer>
                        <?php include 'footerJS.php'; ?>
                        <!-- End of Footer -->

                  </div>
                  <!-- End of Content Wrapper -->

            </div>
            <!-- End of Page Wrapper -->

            <!-- Scroll to Top Button-->
            <a class="scroll-to-top rounded" href="#page-top">
                  <i class="fas fa-angle-up"></i>
            </a>

            <!-- Logout Modal-->


            


      <script>
            if ('serviceWorker' in navigator && (location.protocol === 'https:' || ['localhost', '127.0.0.1'].includes(location.hostname))) {
                  window.addEventListener('load', () => navigator.serviceWorker.register('service-worker.js').catch(() => {}));
            }
      </script>
</body>

</html>
