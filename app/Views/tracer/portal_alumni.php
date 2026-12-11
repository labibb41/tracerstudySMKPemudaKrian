<?php
$tahunSurvei = $tahunSurvei ?? (int) date('Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= base_url('images/logo-smedaka.png') ?>">
    <title>Portal Alumni &amp; BKK - SMK Pemuda Krian</title>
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
        .hero-banner {
            background: linear-gradient(135deg, #141c2f 0%, #13306b 65%, #1d4ed8 100%);
            color: #fff; border-radius: 1.15rem; position: relative; overflow: hidden;
        }
        .menu-card {
            border: 1px solid #e2e8f0; border-radius: 1.1rem; background: #fff;
            box-shadow: 0 10px 28px rgba(15, 23, 42, .06);
            transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
        }
        .menu-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 36px rgba(19, 48, 107, .12);
            border-color: #13306b;
        }
        .menu-icon {
            width: 58px; height: 58px; border-radius: .9rem;
            display: inline-flex; align-items: center; justify-content: center; font-size: 1.6rem;
        }
        .btn-navy { background: #13306b; color: #fff; font-weight: 700; border: 0; border-radius: .65rem; }
        .btn-navy:hover { background: #0f2557; color: #fff; }
        .btn-gold { background: #eab308; color: #141c2f; font-weight: 700; border: 0; border-radius: .65rem; }
        .btn-gold:hover { background: #ca8a04; color: #fff; }
    </style>
</head>
<body class="d-flex flex-column">

<?= view('tracer/_header_sekolah', [
    'tahunSurvei'  => $tahunSurvei,
    'maxWidth'     => '1060px',
    'showAdminBtn' => true,
]) ?>

<main class="container-fluid my-auto px-3 px-md-4 px-lg-5 py-4 py-md-5">
    <!-- Hero Portal Alumni -->
    <div class="hero-banner p-4 p-md-5 mb-4 shadow-sm">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="badge rounded-pill px-3 py-2 mb-3" style="background:rgba(234,179,8,.18); color:#fde047;">
                    <i class="bi bi-stars me-1"></i> Portal Resmi Alumni &amp; BKK SMK Pemuda Krian
                </span>
                <h1 class="h2 fw-800 mb-2">Layanan Alumni, Study Tracer &amp; Bursa Karir</h1>
                <p class="mb-0 opacity-75 small" style="line-height:1.7;">
                    Silakan pilih layanan di bawah ini. Untuk mengakses informasi lengkap lowongan kerja mitra industri BKK SMK Pemuda Krian,
                    siswa tingkat akhir dan alumni diharapkan mengisi <strong>Study Tracer SMK Pemuda</strong> tahun <?= esc($tahunSurvei) ?> terlebih dahulu.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <div class="d-inline-block text-start p-3 rounded-3" style="background:rgba(255,255,255,.09); border:1px solid rgba(255,255,255,.16);">
                    <div class="small opacity-75">Status Akses Bursa Karir Anda:</div>
                    <?php if ($unlocked) : ?>
                        <div class="fw-bold text-warning mt-1"><i class="bi bi-unlock-fill me-1"></i> Terbuka Penuh</div>
                    <?php else : ?>
                        <div class="fw-bold text-white mt-1"><i class="bi bi-lock-fill text-warning me-1"></i> Perlu Isi / Verifikasi Tracer</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- 2 Menu Utama Halaman Alumni -->
    <div class="row g-4">
        <!-- Menu 1: Bursa Karir -->
        <div class="col-md-6">
            <div class="menu-card p-4 p-md-5 h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <span class="menu-icon" style="background:#fef3c7; color:#b45309;">
                        <i class="bi bi-briefcase-fill"></i>
                    </span>
                    <span class="badge text-bg-warning fw-semibold">
                        <?= esc($totalLoker) ?> Lowongan Aktif
                    </span>
                </div>
                <h3 class="h4 fw-bold mb-2" style="color:#13306b;">1. Bursa Karir &amp; Info Lowongan Kerja</h3>
                <p class="text-secondary small mb-4" style="line-height:1.65;">
                    Temukan berbagai informasi lowongan kerja terbaru dari perusahaan dan mitra industri BKK SMK Pemuda Krian lengkap dengan poster, kualifikasi, dan kontak HRD.
                </p>
                <div class="mt-auto">
                    <a href="<?= site_url('bursa-karir') ?>" class="btn btn-gold w-100 py-2">
                        Buka Bursa Karir <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Menu 2: Study Tracer SMK Pemuda -->
        <div class="col-md-6">
            <div class="menu-card p-4 p-md-5 h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <span class="menu-icon" style="background:#dbeafe; color:#13306b;">
                        <i class="bi bi-clipboard2-check-fill"></i>
                    </span>
                    <span class="badge text-bg-primary fw-semibold">
                        <?= esc($totalPartisipan ?? 0) ?> Partisipan <?= esc($tahunSurvei) ?>
                    </span>
                </div>
                <h3 class="h4 fw-bold mb-2" style="color:#13306b;">2. Study Tracer SMK Pemuda</h3>
                <p class="text-secondary small mb-4" style="line-height:1.65;">
                    Penelusuran alumni (lulusan baru via NISN &amp; alumni &gt; 1 tahun via NIK) serta pemetaan rencana lulusan siswa kelas XII sesuai standar Kemendikdasmen.
                </p>
                <div class="mt-auto">
                    <a href="<?= site_url('tracer') ?>" class="btn btn-navy w-100 py-2">
                        Isi Study Tracer Sekarang <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</main>

<?= view('tracer/_footer_sekolah', ['tahunSurvei' => $tahunSurvei]) ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
