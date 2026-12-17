<?php
/**
 * Guard otorisasi untuk endpoint di folder validate/.
 * Pakai: include "../inc/auth.php"; lalu auth_require_admin() / auth_require_login();
 */

if (session_status() === PHP_SESSION_NONE) {
      session_start();
}

// Token untuk melindungi request yang mengubah state.
function csrf_token()
{
      if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
      }
      return $_SESSION['csrf_token'];
}

function csrf_field()
{
      return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_require()
{
      if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
                  http_response_code(403);
                  exit('Permintaan ditolak: token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
            }
      }
}

// Wajib sudah login (semua endpoint transaksional).
function auth_require_login()
{
      if (empty($_SESSION['username_kantin'])) {
            header('location:../login');
            exit();
      }
      csrf_require();
}

// Wajib level Admin (level 1).
function auth_require_admin()
{
      auth_require_login();
      if ((int) ($_SESSION['level_kantin'] ?? 0) !== 1) {
            echo "<script>alert('Akses ditolak: fitur ini hanya untuk Admin.'); window.location.href='../home';</script>";
            exit();
      }
}
