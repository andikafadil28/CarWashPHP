<?php
session_start();
include("../inc/auth.php");
auth_require_admin();

include("../Database/connect.php");
$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
$username = $_POST["username"] ?? "";
$password = $_POST["password"] ?? "";
$level = filter_input(INPUT_POST, "level", FILTER_VALIDATE_INT);

$password_hash = password_hash($password, PASSWORD_DEFAULT);
if (isset($_POST['input_user_edit'])) {
        if (!$id || $username === "" || $password === "" || !$level) {
                echo "<script>alert('Data user tidak valid'); window.location.href='../user';</script>";
                exit();
        }
        $stmt = mysqli_prepare($conn, "UPDATE user SET username = ?, password = ?, level = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssii", $username, $password_hash, $level, $id);
        $query = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        if ($query) {
                echo "<script>alert('User berhasil Di Update'); window.location.href='../user';</script>";
        } else {
                echo "<script>alert('Gagal Mengupdate user'); window.location.href='../user';</script>";
        }
}
