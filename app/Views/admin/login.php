<?php
$tahunSurvei = $tahunSurvei ?? (int) date('Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= base_url('images/logo-smedaka.png') ?>">
    <title>Login Admin BKK - SMK Pemuda Krian</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; background: #f4f7fb; min-height: 100vh; }
        .smedaka-topbar { background: #141c2f; color: #f8fafc; font-size: .8rem; }
        .smedaka-emblem {
            width: 38px; height: 38px; border-radius: .65rem; background: #13306b; color: #eab308;
            display: inline-flex; align-items: center; justify-content: center; font-size: 1.2rem;
        }
        .fw-800 { font-weight: 800; }
        .btn-navy { background: #13306b; color: #fff; font-weight: 700; border: 0; }
        .btn-navy:hover { background: #0f2557; color: #fff; }
    </style>
</head>
<body class="d-flex flex-column">

<?= view('tracer/_header_sekolah', ['tahunSurvei' => $tahunSurvei, 'maxWidth' => '960px']) ?>

<main class="container-fluid my-auto px-3 px-md-4 px-lg-5 py-4 py-md-5">
    <div class="row justify-content-center">
        <div class="col-12 col-sm-9 col-md-6 col-lg-5 col-xl-4">
            <div class="card border-0 shadow-sm p-2" style="border-radius:1rem;">
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <span class="badge text-bg-warning mb-2">Portal Pengelola BKK</span>
                        <h4 class="fw-bold mb-1" style="color:#13306b;">Login Pengelola BKK</h4>
                        <p class="small text-muted mb-0">Kelola lowongan kerja &amp; pantau rekap Tracer Study.</p>
                    </div>

                    <?php if (session()->getFlashdata('error')) : ?>
                        <div class="alert alert-danger small py-2"><?= esc(session()->getFlashdata('error')) ?></div>
                    <?php endif; ?>
                    <?php if (session()->getFlashdata('success')) : ?>
                        <div class="alert alert-success small py-2"><?= esc(session()->getFlashdata('success')) ?></div>
                    <?php endif; ?>

                    <form action="<?= site_url('admin/login') ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Username</label>
                            <input type="text" class="form-control" name="username" value="<?= esc((string) session()->getFlashdata('username_lama')) ?>" required autofocus autocomplete="username">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Password</label>
                            <input type="password" class="form-control" name="password" required autocomplete="current-password">
                        </div>
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" name="remember" id="rememberMe" value="1">
                            <label class="form-check-label small text-secondary" for="rememberMe">
                                Ingat saya (tetap masuk selama 30 hari)
                            </label>
                        </div>
                        <button type="submit" class="btn btn-navy w-100 py-2">Masuk Panel BKK</button>
                    </form>

                    <div class="text-center mt-3">
                        <a href="<?= site_url('/') ?>" class="small text-secondary text-decoration-none">
                            <i class="bi bi-arrow-left me-1"></i> Kembali ke Portal Alumni
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?= view('tracer/_footer_sekolah', ['tahunSurvei' => $tahunSurvei]) ?>

</body>
</html>
