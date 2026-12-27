<?php
include_once "inc/auth.php";
if (!empty($_SESSION["username_kantin"])) {
    header('location:home');
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Login aplikasi Carwash">
    <title>Login - Carwash</title>
    <link rel="icon" type="image/svg+xml" href="assets/brand/carwash-logo.svg">
    <link href="assets/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="css/theme-kantin.css" rel="stylesheet">
    <link href="sign-in.css" rel="stylesheet">
    <meta name="theme-color" content="#0B5ED7">
    <style>
        body.login-page { min-height: 100vh; padding: 24px; background: #edf2f7; color: #202833; }
        .login-shell { width: min(100%, 995px); }
        .login-card { display: grid; grid-template-columns: minmax(0, 1.44fr) minmax(340px, 1fr); min-height: 520px; overflow: hidden; border: 1px solid #e0e5ea; border-radius: 18px; background: #fff; box-shadow: 0 18px 46px rgba(22, 40, 60, .13); }
        .login-hero { position: relative; min-height: 520px; padding: clamp(28px, 5vw, 52px); overflow: hidden; color: #fff; background: linear-gradient(145deg, #102654 0%, #123f8a 49%, #087db0 100%); }
        .login-hero::after { position: absolute; right: -100px; bottom: -135px; width: 340px; height: 340px; content: ""; border: 42px solid rgba(255,255,255,.08); border-radius: 50%; pointer-events: none; }
        .brand-mark { width: 64px; height: 64px; padding: 9px; border-radius: 12px; background: #fff; }
        .login-hero-content, .login-hero-footer { position: relative; z-index: 1; }
        .login-hero-title { font-size: clamp(2.1rem, 4vw, 2.8rem); font-weight: 800; }
        .login-copy { max-width: 25rem; color: rgba(255,255,255,.83); }
        .login-visual { position: absolute; right: 8%; bottom: 12%; display: grid; place-items: center; width: 185px; height: 140px; color: rgba(255,255,255,.78); font-size: 6rem; }
        .login-form-panel { display: flex; align-items: center; padding: 34px 38px; background: #fff; }
        .form-signin { width: 100%; max-width: none; padding: 0; }
        .form-signin .form-control { min-height: 48px; border-color: #cfd6de; border-radius: 7px; }
        .form-signin .form-control:focus { border-color: #6e9fe0; box-shadow: 0 0 0 .2rem rgba(11,94,215,.14); }
        .login-page .text-primary { color: #205a9e !important; }
        .login-page .btn-primary { background-color: #0b5ed7 !important; border-color: #0b5ed7 !important; }
        .login-page .btn-primary:hover, .login-page .btn-primary:focus { background-color: #084db3 !important; border-color: #084db3 !important; }
        .login-button { min-height: 48px; border-radius: 7px; font-weight: 700; }
        .password-input-group { display: flex; flex-wrap: nowrap; align-items: stretch; }
        .password-input-group .form-control { width: 1%; min-width: 0; height: 48px; min-height: 48px; flex: 1 1 auto; border-radius: 7px 0 0 7px !important; }
        .password-toggle { display: grid; width: 44px; min-width: 44px; height: 48px; flex: 0 0 44px; place-items: center; padding: 0; border-color: #cfd6de; border-radius: 0 7px 7px 0 !important; color: #677383; }
        .password-field .invalid-feedback.d-block { display: block; }
        .login-help { border-top: 1px solid #e7eaee; }
        @media (max-width: 767.98px) {
            body.login-page { padding: 14px; }
            .login-card { display: block; border-radius: 10px; }
            .login-hero { min-height: 210px; padding: 24px; }
            .login-hero-title { margin-bottom: 6px !important; font-size: 1.75rem; }
            .login-hero-footer, .login-visual { display: none; }
            .login-form-panel { padding: 28px 24px; }
        }
    </style>
</head>

<body class="login-page d-flex align-items-center justify-content-center py-4">
    <main class="login-shell">
        <div class="login-card">
            <section class="login-hero d-flex flex-column justify-content-between">
                <div class="login-hero-content">
                    <img class="brand-mark mb-4" src="assets/brand/carwash-logo.svg" alt="Carwash">
                    <h1 class="login-hero-title mb-2">CARWASH APP</h1>
                    <h2 class="h5 fw-semibold mb-2">Manajemen operasional carwash</h2>
                    <p class="login-copy mb-0">Kelola transaksi, pelanggan, layanan, dan laporan operasional dari satu tempat.</p>
                </div>
                <div class="login-visual" aria-hidden="true"><i class="bi bi-car-front-fill"></i></div>
                <p class="login-hero-footer mb-0 small text-white-50">Aplikasi operasional carwash · <?php echo date('Y') ?></p>
            </section>

            <section class="login-form-panel">
                <form class="form-signin needs-validation" novalidate action="validate/validate_login.php" method="post">
                    <?= csrf_field() ?>
                    <p class="text-primary fw-semibold small mb-2">Selamat datang kembali</p>
                    <h2 class="h3 mb-2 fw-bold">Masuk ke Sistem</h2>
                    <p class="text-body-secondary mb-3">Masuk dengan akun pegawai atau kasir.</p>

                    <div class="mb-2">
                        <label for="loginUsername" class="form-label fw-semibold">ID Pegawai / Username</label>
                        <input name="username" type="text" class="form-control" id="loginUsername" placeholder="Masukkan ID pegawai" autocomplete="username" autofocus required>
                        <div class="invalid-feedback">
                            ID pegawai wajib diisi.
                        </div>
                    </div>

                    <div class="mb-2">
                        <label for="loginPassword" class="form-label fw-semibold">Password</label>
                        <div class="input-group password-input-group">
                            <input name="password" type="password" class="form-control" id="loginPassword" placeholder="Masukkan password" autocomplete="current-password" required>
                            <button class="btn password-toggle" type="button" id="toggleLoginPassword" aria-label="Tampilkan password" title="Tampilkan password"><i class="bi bi-eye"></i></button>
                        </div>
                        <div class="invalid-feedback" id="loginPasswordFeedback">Password wajib diisi.</div>
                    </div>

                    <button class="btn btn-primary login-button w-100 mt-3" type="submit" name="submit_validate" value="isi">
                        Masuk ke Dashboard <i class="bi bi-arrow-right ms-1"></i>
                    </button>

                    <div class="login-help mt-3 pt-3">
                        <p class="small text-body-secondary mb-2">Bantuan masuk: hubungi administrator.</p>
                        <p class="small text-body-secondary mb-0">&copy; <?php echo date('Y'); ?> Carwash App. Hak cipta dilindungi.</p>
                    </div>
                </form>
            </section>
        </div>
    </main>

    <script src="assets/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (() => {
            'use strict';

            const forms = document.querySelectorAll('.needs-validation');

            const passwordInput = document.getElementById('loginPassword');
            const passwordToggle = document.getElementById('toggleLoginPassword');
            const passwordFeedback = document.getElementById('loginPasswordFeedback');
            passwordToggle.addEventListener('click', () => {
                const isVisible = passwordInput.type === 'text';
                passwordInput.type = isVisible ? 'password' : 'text';
                passwordToggle.setAttribute('aria-label', isVisible ? 'Tampilkan password' : 'Sembunyikan password');
                passwordToggle.title = isVisible ? 'Tampilkan password' : 'Sembunyikan password';
                passwordToggle.innerHTML = `<i class="bi bi-eye${isVisible ? '' : '-slash'}"></i>`;
            });
            passwordInput.addEventListener('input', () => {
                if (passwordInput.validity.valid) passwordFeedback.classList.remove('d-block');
            });

            Array.from(forms).forEach(form => {
                form.addEventListener('submit', event => {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }

                    passwordFeedback.classList.toggle('d-block', !passwordInput.validity.valid);

                    form.classList.add('was-validated');
                }, false);
            });
        })();
    </script>
</body>

</html>
