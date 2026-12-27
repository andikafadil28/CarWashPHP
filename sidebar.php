<?php
$sidebarPage = basename((string) ($page ?? ''));
$sidebarUsername = (string) ($hasil['username'] ?? $_SESSION['username_kantin'] ?? 'Pengguna');
$sidebarRole = (int) ($hasil['level'] ?? $_SESSION['level_kantin'] ?? 0) === 1 ? 'Administrator' : 'Kasir';
$sidebarInitial = strtoupper(substr($sidebarUsername, 0, 1));
?>
<style>
    #accordionSidebar.carwash-sidebar {
        position: sticky;
        top: 0;
        align-self: flex-start;
        height: 100vh;
        overflow-y: auto;
        overflow-x: hidden;
        scrollbar-width: thin;
    }
    #accordionSidebar.carwash-sidebar { background: linear-gradient(180deg, #084298 0%, #0b5ed7 52%, #0dcaf0 100%); }
    .carwash-sidebar .sidebar-brand { min-height: 4.5rem; letter-spacing: .02em; }
    .carwash-sidebar .sidebar-logo { width: 36px; height: 36px; border-radius: 9px; background: rgba(255,255,255,.16); padding: 5px; }
    .carwash-sidebar .sidebar-user { display: flex; align-items: center; gap: 10px; margin: 0 12px 14px; padding: 10px; border: 1px solid rgba(255,255,255,.15); border-radius: 8px; background: rgba(9,30,70,.18); color: #fff; }
    .carwash-sidebar .sidebar-user-avatar { width: 34px; height: 34px; flex: 0 0 34px; display: grid; place-items: center; border-radius: 50%; background: rgba(255,255,255,.2); font-weight: 700; }
    .carwash-sidebar .sidebar-user-info { min-width: 0; line-height: 1.25; }
    .carwash-sidebar .sidebar-user-name { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: .8rem; font-weight: 700; }
    .carwash-sidebar .sidebar-user-role { display: block; margin-top: 3px; color: rgba(255,255,255,.7); font-size: .7rem; }
    .carwash-sidebar .sidebar-heading { padding: 10px 18px 5px; color: rgba(255,255,255,.62); font-size: .64rem; letter-spacing: .06em; text-transform: uppercase; }
    .carwash-sidebar .nav-item .nav-link { margin: 2px 9px; padding: .72rem .8rem; border-radius: 7px; }
    .carwash-sidebar .nav-item .nav-link i { width: 1.25rem; margin-right: .55rem; text-align: center; }
    .carwash-sidebar .nav-item.active .nav-link, .carwash-sidebar .nav-item .nav-link:hover { background: rgba(255,255,255,.17); color: #fff; }
    .carwash-sidebar .nav-item.active .nav-link { box-shadow: inset 3px 0 #63d7b0; font-weight: 700; }
    .carwash-sidebar .nav-item.active .nav-link i, .carwash-sidebar .nav-item .nav-link:hover i { color: #fff; }
    .carwash-sidebar .nav-item .collapse .collapse-inner,
    .carwash-sidebar .nav-item .collapsing .collapse-inner { width: 10rem !important; min-width: 0 !important; max-width: 100% !important; box-sizing: border-box; overflow: hidden; }
    .carwash-sidebar .nav-item .collapse .collapse-inner .collapse-item,
    .carwash-sidebar .nav-item .collapsing .collapse-inner .collapse-item { display: block; width: 100%; box-sizing: border-box; margin: 0; padding: .5rem .75rem; white-space: normal !important; overflow-wrap: anywhere; word-break: normal; line-height: 1.35; }
    .carwash-sidebar .sidebar-divider { margin: .55rem 1rem; border-top-color: rgba(255,255,255,.18); }
    #accordionSidebar.carwash-sidebar.toggled { width: 0 !important; min-width: 0 !important; flex: 0 0 0 !important; overflow: hidden !important; }
    .carwash-sidebar.toggled .sidebar-user { justify-content: center; margin-left: 8px; margin-right: 8px; padding: 7px 0; border-color: transparent; background: transparent; }
    .carwash-sidebar.toggled .sidebar-user-info, .carwash-sidebar.toggled .sidebar-heading { display: none; }
    .carwash-sidebar.toggled .nav-item .nav-link { margin-left: 8px; margin-right: 8px; padding-left: .5rem; padding-right: .5rem; text-align: center; }
    .carwash-sidebar.toggled .nav-item .nav-link i { width: auto; margin: 0; font-size: 1rem; }
    .carwash-sidebar.toggled .nav-item .nav-link span { display: none !important; }
    @media (max-width: 767.98px) { .carwash-sidebar .sidebar-user { margin-top: 8px; } }
</style>

<ul class="navbar-nav sidebar sidebar-dark accordion toggled carwash-sidebar" id="accordionSidebar">
    <a class="sidebar-brand d-flex align-items-center justify-content-center" href="home" aria-label="Carwash App, Beranda">
        <span class="sidebar-brand-icon"><img class="sidebar-logo" src="assets/brand/carwash-logo.svg" alt=""></span>
        <span class="sidebar-brand-text mx-2">Carwash App</span>
    </a>
    <li class="sidebar-user" title="<?php echo htmlspecialchars($sidebarUsername . ' · ' . $sidebarRole, ENT_QUOTES, 'UTF-8') ?>">
        <span class="sidebar-user-avatar" aria-hidden="true"><?php echo htmlspecialchars($sidebarInitial, ENT_QUOTES, 'UTF-8') ?></span>
        <span class="sidebar-user-info"><span class="sidebar-user-name"><?php echo htmlspecialchars($sidebarUsername, ENT_QUOTES, 'UTF-8') ?></span><span class="sidebar-user-role"><?php echo htmlspecialchars($sidebarRole, ENT_QUOTES, 'UTF-8') ?></span></span>
    </li>

    <li class="sidebar-heading">Menu Utama</li>
    <li class="nav-item <?php echo $sidebarPage === 'home.php' ? 'active' : '' ?>">
        <a class="nav-link" href="home" <?php echo $sidebarPage === 'home.php' ? 'aria-current="page"' : '' ?>><i class="bi bi-house-door"></i><span>Beranda</span></a>
    </li>
    <li class="nav-item <?php echo in_array($sidebarPage, ['order.php', 'order_item.php', 'menu.php', 'pelanggan.php'], true) ? 'active' : '' ?>">
        <a class="nav-link <?php echo in_array($sidebarPage, ['order.php', 'order_item.php', 'menu.php', 'pelanggan.php'], true) ? '' : 'collapsed' ?>" href="#" data-toggle="collapse" data-target="#collapseOrder" aria-expanded="<?php echo in_array($sidebarPage, ['order.php', 'order_item.php', 'menu.php', 'pelanggan.php'], true) ? 'true' : 'false' ?>" aria-controls="collapseOrder"><i class="bi bi-car-front"></i><span>Transaksi & Layanan</span></a>
        <div id="collapseOrder" class="collapse <?php echo in_array($sidebarPage, ['order.php', 'order_item.php', 'menu.php', 'pelanggan.php'], true) ? 'show' : '' ?>" data-parent="#accordionSidebar">
            <div class="collapse-inner bg-white rounded py-2">
                <a class="collapse-item <?php echo $sidebarPage === 'order.php' || $sidebarPage === 'order_item.php' ? 'active' : '' ?>" href="order">Order Cuci Baru</a>
                <a class="collapse-item <?php echo $sidebarPage === 'menu.php' ? 'active' : '' ?>" href="menu">Daftar Layanan</a>
                <a class="collapse-item <?php echo $sidebarPage === 'pelanggan.php' ? 'active' : '' ?>" href="pelanggan">Pelanggan & Kendaraan</a>
            </div>
        </div>
    </li>

    <li class="sidebar-heading">Laporan & Analisis</li>
    <li class="nav-item <?php echo $sidebarPage === 'laporan.php' ? 'active' : '' ?>">
        <a class="nav-link <?php echo $sidebarPage === 'laporan.php' ? '' : 'collapsed' ?>" href="#" data-toggle="collapse" data-target="#collapseReport" aria-expanded="<?php echo $sidebarPage === 'laporan.php' ? 'true' : 'false' ?>" aria-controls="collapseReport"><i class="bi bi-bar-chart-line"></i><span>Laporan Carwash</span></a>
        <div id="collapseReport" class="collapse <?php echo $sidebarPage === 'laporan.php' ? 'show' : '' ?>" data-parent="#accordionSidebar">
            <div class="collapse-inner bg-white rounded py-2"><a class="collapse-item <?php echo $sidebarPage === 'laporan.php' ? 'active' : '' ?>" href="laporan">Pendapatan Detail</a></div>
        </div>
    </li>

    <?php if ((int) ($hasil['level'] ?? 0) === 1): ?>
        <li class="sidebar-heading">Sistem</li>
        <li class="nav-item <?php echo $sidebarPage === 'user.php' || $sidebarPage === 'split.php' ? 'active' : '' ?>">
            <a class="nav-link <?php echo $sidebarPage === 'user.php' || $sidebarPage === 'split.php' ? '' : 'collapsed' ?>" href="#" data-toggle="collapse" data-target="#collapseSettings" aria-expanded="<?php echo $sidebarPage === 'user.php' || $sidebarPage === 'split.php' ? 'true' : 'false' ?>" aria-controls="collapseSettings"><i class="bi bi-gear"></i><span>Pengaturan Sistem</span></a>
            <div id="collapseSettings" class="collapse <?php echo $sidebarPage === 'user.php' || $sidebarPage === 'split.php' ? 'show' : '' ?>" data-parent="#accordionSidebar">
                <div class="collapse-inner bg-white rounded py-2"><a class="collapse-item <?php echo $sidebarPage === 'user.php' ? 'active' : '' ?>" href="user">Manajemen User</a><a class="collapse-item <?php echo $sidebarPage === 'split.php' ? 'active' : '' ?>" href="split">Pembagian Pendapatan</a></div>
            </div>
        </li>
    <?php endif; ?>

</ul>
