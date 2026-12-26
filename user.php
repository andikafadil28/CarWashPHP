<?php
include "Database/connect.php";
$users = [];
$userQuery = mysqli_query($conn, "SELECT id, username, level, status FROM user ORDER BY id ASC");
if ($userQuery) {
    while ($user = mysqli_fetch_assoc($userQuery)) $users[] = $user;
} else {
    error_log('User management query failed: ' . mysqli_error($conn));
}

function userLevelLabel(int $level): string
{
    return match ($level) {
        1 => 'Admin',
        2 => 'Kasir',
        default => 'Tidak diketahui',
    };
}
?>
<div class="container-fluid py-3" id="user-management">
    <section class="user-management-panel">
        <header class="user-management-header">
            <div class="d-flex align-items-center gap-3">
                <span class="user-management-icon"><i class="bi bi-people"></i></span>
                <div><h1 class="h5 fw-bold mb-1">Manajemen Pengguna</h1><div class="d-flex flex-wrap align-items-center gap-2"><p class="text-muted small mb-0">Kelola akun kasir, admin, dan hak akses sistem carwash.</p><span class="badge rounded-pill bg-light text-secondary"><?php echo count($users) ?> User Terdaftar</span></div></div>
            </div>
            <button class="btn btn-success" type="button" data-bs-toggle="modal" data-bs-target="#addUserModal"><i class="bi bi-plus-lg me-1"></i>Tambah User</button>
        </header>

        <div class="user-management-body">
            <div class="user-toolbar">
                <div class="input-group user-search"><span class="input-group-text"><i class="bi bi-search"></i></span><input id="userSearch" type="search" class="form-control" placeholder="Cari nama, username, atau level..."></div>
                <select id="userLevelFilter" class="form-select user-level-filter" aria-label="Filter level pengguna"><option value="">Semua Level</option><option value="Admin">Admin</option><option value="Kasir">Kasir</option></select>
                <button id="userFilterReset" class="btn btn-link text-secondary" type="button">Reset</button>
            </div>

            <div class="table-responsive user-table-wrap">
                <table class="table align-middle mb-0" id="table_user">
                    <thead><tr><th scope="col">ID</th><th scope="col">User & Nama</th><th scope="col">Level User</th><th scope="col">Status</th><th scope="col" class="text-end">Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($users as $user): $levelLabel = userLevelLabel((int) $user['level']); $isActive = (int) $user['status'] === 1; $isCurrentUser = (string) $user['username'] === (string) ($_SESSION['username_kantin'] ?? ''); ?>
                        <tr>
                            <td><?php echo (int) $user['id'] ?></td>
                            <td><div class="d-flex align-items-center gap-2"><span class="user-avatar" aria-hidden="true"><?php echo htmlspecialchars(strtoupper(substr((string) $user['username'], 0, 1)), ENT_QUOTES, 'UTF-8') ?></span><div><strong class="d-block"><?php echo htmlspecialchars((string) $user['username'], ENT_QUOTES, 'UTF-8') ?></strong><small class="text-muted"><?php echo $isCurrentUser ? 'Akun Anda' : $levelLabel ?></small></div></div></td>
                            <td><span class="badge rounded-pill <?php echo (int) $user['level'] === 1 ? 'text-bg-primary' : 'text-bg-success' ?>"><?php echo htmlspecialchars($levelLabel, ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><span class="badge rounded-pill <?php echo $isActive ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><i class="bi bi-circle-fill me-1 user-status-dot"></i><?php echo $isActive ? 'Aktif' : 'Nonaktif' ?></span></td>
                            <td><div class="d-flex justify-content-end gap-1">
                                <button class="btn btn-sm btn-outline-primary" type="button" aria-label="Lihat pengguna" title="Lihat pengguna" data-bs-toggle="modal" data-bs-target="#viewUser<?php echo (int) $user['id'] ?>"><i class="bi bi-eye"></i></button>
                                <button class="btn btn-sm btn-outline-warning" type="button" aria-label="Edit pengguna" title="Edit pengguna" data-bs-toggle="modal" data-bs-target="#editUser<?php echo (int) $user['id'] ?>"><i class="bi bi-pencil"></i></button>
                                <button class="btn btn-sm btn-outline-danger" type="button" aria-label="Hapus pengguna" title="Hapus pengguna" data-bs-toggle="modal" data-bs-target="#deleteUser<?php echo (int) $user['id'] ?>" <?php echo $isCurrentUser ? 'disabled' : '' ?>><i class="bi bi-trash3"></i></button>
                            </div></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if (!$users): ?><div class="user-empty-state"><i class="bi bi-people fs-3 d-block mb-2"></i>Belum ada pengguna terdaftar.</div><?php endif; ?>
            </div>
            <?php if ($userQuery === false): ?><div class="alert alert-warning mt-3 mb-0">Daftar pengguna belum dapat dimuat.</div><?php endif; ?>
        </div>
    </section>
</div>

<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5 fw-bold" id="addUserTitle">Tambah Pengguna</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <form class="needs-validation" novalidate action="validate/validate_user.php" method="post">
            <?= csrf_field() ?>
            <div class="modal-body"><div class="mb-3"><label class="form-label" for="newUsername">Username</label><input class="form-control" id="newUsername" name="username" maxlength="100" autocomplete="off" required></div><div class="mb-3"><label class="form-label" for="newPassword">Password</label><input class="form-control" id="newPassword" name="password" type="password" autocomplete="new-password" required></div><div><label class="form-label" for="newUserLevel">Level pengguna</label><select class="form-select" id="newUserLevel" name="level" required><option value="">Pilih level</option><option value="1">Admin</option><option value="2">Kasir</option></select></div></div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-success" name="input_user_proses">Tambah User</button></div>
        </form>
    </div></div>
</div>

<?php foreach ($users as $user): $userId = (int) $user['id']; $levelLabel = userLevelLabel((int) $user['level']); $isCurrentUser = (string) $user['username'] === (string) ($_SESSION['username_kantin'] ?? ''); ?>
<div class="modal fade" id="viewUser<?php echo $userId ?>" tabindex="-1" aria-labelledby="viewUserTitle<?php echo $userId ?>" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="viewUserTitle<?php echo $userId ?>">Detail Pengguna</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div><div class="modal-body"><dl class="row mb-0"><dt class="col-4">ID</dt><dd class="col-8"><?php echo $userId ?></dd><dt class="col-4">Username</dt><dd class="col-8"><?php echo htmlspecialchars((string) $user['username'], ENT_QUOTES, 'UTF-8') ?></dd><dt class="col-4">Level</dt><dd class="col-8"><?php echo htmlspecialchars($levelLabel, ENT_QUOTES, 'UTF-8') ?></dd><dt class="col-4">Status</dt><dd class="col-8"><?php echo (int) $user['status'] === 1 ? 'Aktif' : 'Nonaktif' ?></dd></dl></div></div></div></div>
<div class="modal fade" id="editUser<?php echo $userId ?>" tabindex="-1" aria-labelledby="editUserTitle<?php echo $userId ?>" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="editUserTitle<?php echo $userId ?>">Edit Pengguna</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div><form class="needs-validation" novalidate action="validate/validate_edit.php" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?php echo $userId ?>"><div class="modal-body"><div class="mb-3"><label class="form-label" for="editUsername<?php echo $userId ?>">Username</label><input class="form-control" id="editUsername<?php echo $userId ?>" name="username" maxlength="100" value="<?php echo htmlspecialchars((string) $user['username'], ENT_QUOTES, 'UTF-8') ?>" required></div><div class="mb-3"><label class="form-label" for="editPassword<?php echo $userId ?>">Password baru</label><input class="form-control" id="editPassword<?php echo $userId ?>" name="password" type="password" autocomplete="new-password" placeholder="Kosongkan jika tidak ingin mengganti password"></div><div><label class="form-label" for="editLevel<?php echo $userId ?>">Level pengguna</label><select class="form-select" id="editLevel<?php echo $userId ?>" name="level" required><option value="1" <?php echo (int) $user['level'] === 1 ? 'selected' : '' ?>>Admin</option><option value="2" <?php echo (int) $user['level'] === 2 ? 'selected' : '' ?>>Kasir</option></select></div></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-success" type="submit" name="input_user_edit">Simpan Perubahan</button></div></form></div></div></div>
<div class="modal fade" id="deleteUser<?php echo $userId ?>" tabindex="-1" aria-labelledby="deleteUserTitle<?php echo $userId ?>" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="deleteUserTitle<?php echo $userId ?>">Hapus Pengguna</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div><form action="validate/validate_delete.php" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?php echo $userId ?>"><div class="modal-body">Hapus pengguna <strong><?php echo htmlspecialchars((string) $user['username'], ENT_QUOTES, 'UTF-8') ?></strong>? Tindakan ini tidak dapat dibatalkan.</div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-danger" type="submit" name="input_user_delete" <?php echo $isCurrentUser ? 'disabled' : '' ?>>Hapus User</button></div></form></div></div></div>
<?php endforeach; ?>

<style>
    #user-management .user-management-panel { overflow: hidden; border: 1px solid #e0e5e9; border-radius: 9px; background: #fff; box-shadow: 0 2px 8px rgba(20,35,50,.06); }
    #user-management .user-management-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 18px 20px; border-bottom: 1px solid #e5e9ed; }
    #user-management .user-management-icon { width: 44px; height: 44px; display: grid; place-items: center; border-radius: 8px; background: #e9f1ff; color: #285a9b; font-size: 1.2rem; }
    #user-management .user-management-body { padding: 18px 20px; }
    #user-management .user-toolbar { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; }
    #user-management .user-search { max-width: 500px; }
    #user-management .user-level-filter { width: 235px; }
    #user-management .user-table-wrap { overflow: hidden; border: 1px solid #e0e5e9; border-radius: 8px; }
    #user-management .table thead th { padding: 12px 14px; background: #f7f8fa; color: #56616e; font-size: .75rem; text-transform: uppercase; white-space: nowrap; }
    #user-management .table tbody td { padding: 12px 14px; border-color: #edf0f2; }
    #user-management .table tbody tr:last-child td { border-bottom: 0; }
    #user-management .user-avatar { width: 36px; height: 36px; flex: 0 0 36px; display: grid; place-items: center; border-radius: 50%; background: #f0f2f5; color: #3d4754; font-weight: 700; }
    #user-management .user-status-dot { font-size: .45rem; vertical-align: 2px; }
    #user-management .user-empty-state { padding: 35px 12px; color: #6c757d; text-align: center; }
    #user-management .dataTables_wrapper .dataTables_filter { display: none; }
    #user-management .dataTables_wrapper .dataTables_length, #user-management .dataTables_wrapper .dataTables_info, #user-management .dataTables_wrapper .dataTables_paginate { padding-top: 14px; }
    @media (max-width: 767.98px) { #user-management .user-management-header { align-items: flex-start; flex-direction: column; padding: 14px; } #user-management .user-management-header > .btn { width: 100%; } #user-management .user-management-body { padding: 14px; } #user-management .user-toolbar { align-items: stretch; flex-wrap: wrap; } #user-management .user-search, #user-management .user-level-filter { width: 100%; max-width: none; } }
</style>
<script>
    (() => {
        const tableElement = document.getElementById('table_user');
        if (!tableElement || typeof DataTable === 'undefined') return;
        const table = new DataTable(tableElement, { pageLength: 10, order: [[0, 'asc']], language: { emptyTable: 'Belum ada pengguna terdaftar.', info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ user', infoEmpty: 'Tidak ada user untuk ditampilkan', lengthMenu: '_MENU_ user per halaman', paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }, zeroRecords: 'Pengguna tidak ditemukan.' } });
        const search = document.getElementById('userSearch');
        const level = document.getElementById('userLevelFilter');
        search.addEventListener('input', () => table.search(search.value).draw());
        level.addEventListener('change', () => table.column(2).search(level.value ? `^${level.value}$` : '', true, false).draw());
        document.getElementById('userFilterReset').addEventListener('click', () => { search.value = ''; level.value = ''; table.search('').columns().search('').draw(); search.focus(); });
        document.querySelectorAll('#user-management .needs-validation').forEach(form => form.addEventListener('submit', event => { if (!form.checkValidity()) { event.preventDefault(); event.stopPropagation(); } form.classList.add('was-validated'); }));
    })();
</script>
