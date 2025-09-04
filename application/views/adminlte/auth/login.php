<?php
/*
============================================
Dosya: login.php
Konum: /application/views/adminlte/auth/login.php
Açıklama: Professional Login Page
============================================
*/
defined('BASEPATH') OR exit('No direct script access allowed');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= $this->security->get_csrf_hash() ?>">
    <title><?= $title ?? 'Kadim Mentörlük Portal' ?></title>

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?= base_url('assets/img/favicon.ico') ?>">
    
    <!-- Google Font -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/plugins/fontawesome-free/css/all.min.css') ?>">
    <!-- AdminLTE -->
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/dist/css/adminlte.min.css') ?>">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= base_url('assets/css/auth.css') ?>">
</head>
<body class="hold-transition login-page">

<!-- Login Container -->
<div class="login-box">
    <!-- Logo -->
    <div class="login-logo">
        <a href="<?= base_url() ?>">
            <img src="https://kadimmentorluk.com/assets/kadim/images/kadimarkaplans%C4%B1z-2.png" alt="Kadim Mentörlük" class="login-logo-img" style="filter: none;">
        </a>
    </div>

    <!-- Login Card -->
    <div class="card login-card">
        <div class="card-body login-card-body">
            <p class="login-box-msg">
                <i class="fas fa-sign-in-alt mr-2"></i>
                Güvenli Oturum Açma
            </p>

            <!-- Alert Messages -->
            <div id="alert-container">
                <?php if(isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    <?= $error ?>
                    <button type="button" class="close" data-dismiss="alert">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <?php endif; ?>
                
                <?php if(isset($success)): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle mr-2"></i>
                    <?= $success ?>
                    <button type="button" class="close" data-dismiss="alert">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <?php endif; ?>
            </div>

            <!-- Login Form -->
            <form id="loginForm" novalidate>
                <!-- CSRF Token -->
                <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                
                <!-- Email Input -->
                <div class="input-group mb-3">
                    <input type="email" 
                           class="form-control" 
                           id="email" 
                           name="email" 
                           placeholder="Email adresiniz"
                           autocomplete="username"
                           required
                           maxlength="150">
                    <div class="input-group-append">
                        <div class="input-group-text">
                            <span class="fas fa-envelope"></span>
                        </div>
                    </div>
                    <div class="invalid-feedback" id="email-error"></div>
                </div>

                <!-- Password Input -->
                <div class="input-group mb-3">
                    <input type="password" 
                           class="form-control" 
                           id="password" 
                           name="password" 
                           placeholder="Şifreniz"
                           autocomplete="current-password"
                           required
                           maxlength="255">
                    <div class="input-group-append">
                        <div class="input-group-text toggle-password" data-target="#password">
                            <span class="fas fa-eye" id="password-toggle-icon"></span>
                        </div>
                    </div>
                    <div class="invalid-feedback" id="password-error"></div>
                </div>

                <!-- Remember Me & Submit Row -->
                <div class="row">
                    <div class="col-7">
                        <div class="icheck-primary">
                            <input type="checkbox" id="remember_me" name="remember_me" value="1">
                            <label for="remember_me">
                                <small>30 gün beni hatırla</small>
                            </label>
                        </div>
                    </div>
                    <div class="col-5">
                        <button type="submit" id="loginBtn" class="btn btn-primary btn-block">
                            <span id="loginBtnText">
                                <i class="fas fa-sign-in-alt mr-1"></i> Giriş
                            </span>
                            <span id="loginSpinner" class="d-none">
                                <i class="fas fa-spinner fa-spin mr-1"></i> Giriş...
                            </span>
                        </button>
                    </div>
                </div>
            </form>

            <!-- Additional Links -->
            <div class="auth-links mt-3">
                <p class="mb-2">
                    <a href="<?= base_url('auth/forgot_password') ?>" class="text-primary">
                        <i class="fas fa-key mr-1"></i> Şifremi unuttum
                    </a>
                </p>
                
                <!-- Contact Support -->
                <p class="mb-0">
                    <small class="text-muted">
                        Sorun mu yaşıyorsunuz? 
                        <a href="mailto:destek@kadimmentorluk.com" class="text-primary">Destek ekibi</a>
                    </small>
                </p>
            </div>

            <?php if(ENVIRONMENT === 'development'): ?>
            <!-- Demo Accounts (Development Only) -->
            <div class="demo-accounts mt-4 p-3 bg-light rounded">
                <h6 class="text-muted mb-2">
                    <i class="fas fa-code mr-1"></i> Demo Hesapları
                </h6>
                <div class="row">
                    <div class="col-12">
                        <small>
                            <strong>Öğrenci:</strong> student@test.com<br>
                            <strong>Mentor:</strong> mentor@test.com<br>
                            <strong>Admin:</strong> admin@test.com<br>
                            <strong>Şifre:</strong> 123456 (hepsi)
                        </small>
                    </div>
                </div>
                <div class="mt-2">
                    <button type="button" class="btn btn-sm btn-outline-primary demo-fill" data-email="student@test.com">Öğrenci</button>
                    <button type="button" class="btn btn-sm btn-outline-success demo-fill" data-email="mentor@test.com">Mentor</button>
                    <button type="button" class="btn btn-sm btn-outline-warning demo-fill" data-email="admin@test.com">Admin</button>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <div class="login-footer text-center mt-4">
        <small class="text-muted">
            © <?= date('Y') ?> 
            <a href="<?= base_url() ?>" class="text-muted">Kadim Mentörlük</a>. 
            Tüm hakları saklıdır.
        </small>
        <br>
        <small class="text-muted mt-1 d-block">
            <i class="fas fa-shield-alt mr-1"></i>
            Güvenli bağlantı ile korunmaktasınız
        </small>
    </div>
</div>

<!-- Scripts -->
<script src="<?= base_url('assets/adminlte/plugins/jquery/jquery.min.js') ?>"></script>
<script src="<?= base_url('assets/adminlte/plugins/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= base_url('assets/adminlte/dist/js/adminlte.min.js') ?>"></script>

<!-- Global Variables for JS -->
<script>
const baseURL = '<?= base_url() ?>';
const csrfTokenName = '<?= $this->security->get_csrf_token_name() ?>';
const csrfHash = '<?= $this->security->get_csrf_hash() ?>';
</script>

<!-- Authentication JS -->
<script src="<?= base_url('assets/js/auth.js') ?>"></script>

</body>
</html> 