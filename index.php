<?php
session_start();
if (isset($_GET['x']) && $_GET['x'] == 'home') {
    $page = "home.php";
    include "main.php";
} elseif (isset($_GET['x']) && $_GET['x'] == 'menu') {
    $page = 'menu.php';
    include "main.php";
} elseif (isset($_GET['x']) && $_GET['x'] == 'order') {
    $page = 'order.php';
    include "main.php";
} elseif (isset($_GET['x']) && $_GET['x'] == 'orderitem') {
    $page = 'order_item.php';
    include "main.php";
} elseif (isset($_GET['x']) && $_GET['x'] === 'split') {
    if (($_SESSION['level_kantin'] ?? null) == 1) {
        $page = 'split.php';
        include "main.php";
    } else {
        http_response_code(403);
        exit('Forbidden');
    }
} elseif (isset($_GET['x']) && $_GET['x'] == 'user') {
    if ($_SESSION["level_kantin"] == 1) {
        $page = 'user.php';
        include "main.php";
    } else {
        $page = "home.php";
        include "main.php";
    }
} elseif (isset($_GET['x']) && $_GET['x'] == 'kios') {
    if ($_SESSION["level_kantin"] == 1) {
        $page = 'kios.php';
        include "main.php";
    } else {
        $page = "home.php";
        include "main.php";
    }
} elseif (isset($_GET['x']) && $_GET['x'] == 'laporan') {
    $page = 'laporan.php';
    include "main.php";
} elseif (isset($_GET['x']) && $_GET['x'] === 'pelanggan') {
    $page = 'pelanggan.php';
    include "main.php";
} elseif (isset($_GET['x']) && $_GET['x'] === 'login') {
    include "login.php";
} elseif (isset($_GET['x']) && $_GET['x'] === 'logout') {
    include "validate/validate_logout.php";
} elseif (in_array($_GET['x'] ?? '', ['history', 'laporanrs', 'laporantoko', 'rekapmenurs', 'rekaprs', 'rekapkeuangan', 'rekapkeuanganmenu'], true)) {
    http_response_code(404);
    include "404.html";
} else {
    include "main.php";
}
