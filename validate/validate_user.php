<?php
session_start();
include("../inc/auth.php");
auth_require_admin();

include("../Database/connect.php");
$username = $_POST["username"] ?? "";
$password = $_POST["password"] ?? "";
$level = filter_input(INPUT_POST, "level", FILTER_VALIDATE_INT);

$password_hash = password_hash($password, PASSWORD_DEFAULT);
if (isset($_POST['input_user_proses'])) {
        if ($username === "" || $password === "" || !$level) {
                echo "<script>alert('Data user tidak valid'); window.location.href='../user';</script>";
                exit();
        }
        $stmt_cek = mysqli_prepare($conn, "SELECT 1 FROM user WHERE username = ?");
        mysqli_stmt_bind_param($stmt_cek, "s", $username);
        mysqli_stmt_execute($stmt_cek);
        $select_query = mysqli_stmt_get_result($stmt_cek);
        if (mysqli_num_rows($select_query) > 0) {
                mysqli_stmt_close($stmt_cek);
                echo "<script>alert('Username sudah terdaftar'); window.location.href='../user';</script>";
                exit();
        }
        mysqli_stmt_close($stmt_cek);

        $stmt = mysqli_prepare($conn, "INSERT INTO user (username, password, level, status) VALUES (?, ?, ?, 1)");
        mysqli_stmt_bind_param($stmt, "ssi", $username, $password_hash, $level);
        $query = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        if ($query) {
                echo "<script>alert('User berhasil ditambahkan'); window.location.href='../user';</script>";
        } else {
                echo "<script>alert('Gagal menambahkan user'); window.location.href='../user';</script>";
        }
}
