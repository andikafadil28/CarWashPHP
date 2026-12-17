<?php
session_start();
include("../inc/auth.php");
csrf_require();

include("../Database/connect.php");
$username = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";
$now = time();
$window = 15 * 60;
$maxAttempts = 5;

// Ponytail: throttle is per PHP session; upgrade to shared DB/cache limiter for multi-server deployments.
if (!isset($_SESSION['login_attempts']) || !is_array($_SESSION['login_attempts'])) {
      $_SESSION['login_attempts'] = [];
}
$_SESSION['login_attempts'] = array_values(array_filter(
      $_SESSION['login_attempts'],
      static fn($attempt) => is_int($attempt) && $attempt > $now - $window
));

if (isset($_POST['submit_validate'])) {
      if (count($_SESSION['login_attempts']) >= $maxAttempts) {
            http_response_code(429);
            exit('Terlalu banyak percobaan login. Coba lagi dalam 15 menit.');
      }

      $stmt = mysqli_prepare($conn, "SELECT id, username, password, level FROM user WHERE username = ? LIMIT 1");
      mysqli_stmt_bind_param($stmt, "s", $username);
      mysqli_stmt_execute($stmt);
      $result = mysqli_stmt_get_result($stmt);
      $hasil = mysqli_fetch_assoc($result);
      mysqli_stmt_close($stmt);

      $passwordValid = $hasil && (
            password_verify($password, $hasil['password']) ||
            password_verify(htmlentities($password), $hasil['password'])
      );
      if ($passwordValid) {
            session_regenerate_id(true);
            unset($_SESSION['login_attempts']);
            $_SESSION['username_kantin'] = $hasil['username'];
            $_SESSION['level_kantin'] = $hasil['level'];
            $_SESSION['id_kantin'] = $hasil['id'];
            unset($_SESSION['nama_toko_kantin']);
            header('location:../home');
            exit();
      }

      $_SESSION['login_attempts'][] = $now;
      ?>
      <script>
            alert('Username atau password anda salah');
            window.location = '../login';
      </script>
      <?php
}
?>