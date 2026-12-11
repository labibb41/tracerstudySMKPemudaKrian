<!-- Top Info Bar (Tema SMK Pemuda Krian) -->
<div class="smedaka-topbar py-2">
    <div class="container-fluid px-3 px-md-4 px-lg-5 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2 gap-sm-3 small">
            <span><i class="bi bi-telephone-fill text-warning me-1"></i> Call : 0856 0471 9990</span>
            <span class="d-none d-sm-inline text-white-50">|</span>
            <span class="text-truncate"><i class="bi bi-envelope-fill text-warning me-1"></i> Email : smkpemudakakrian@gmail.com</span>
        </div>
        <div class="small text-white-50 d-none d-md-block">
            Portal Tracer Study &amp; BKK &bull; <?= esc($tahunSurvei ?? date('Y')) ?>
        </div>
    </div>
</div>

<!-- Main School Navbar -->
<nav class="navbar bg-white border-bottom shadow-sm py-2">
    <div class="container-fluid px-3 px-md-4 px-lg-5">
        <a class="navbar-brand d-flex align-items-center gap-2 text-decoration-none" href="<?= site_url('/') ?>">
            <img src="<?= base_url('images/logo-smedaka.png') ?>" alt="Logo SMK Pemuda Krian" class="flex-shrink-0"
                 style="height: 42px; width: auto; object-fit: contain; background: transparent;">
            <span class="lh-sm">
                <span class="d-block fw-800 fs-6" style="color:#13306b; letter-spacing:.02em;">
                    SMK <span style="color:#eab308;">PEMUDA</span> KRIAN
                </span>
                <small class="d-block text-muted" style="font-size:.7rem;">Islamic Progressive School &bull; Tracer Study</small>
            </span>
        </a>

        <div class="d-flex align-items-center gap-2">
            <?php if (! empty($rightText)) : ?>
                <span class="small text-muted d-none d-sm-inline me-1">
                    <i class="bi bi-person-circle me-1"></i><?= esc($rightText) ?>
                </span>
            <?php endif; ?>
            <?php if (! empty($showAdminBtn)) : ?>
                <a href="<?= site_url('admin/login') ?>" class="btn btn-sm fw-semibold px-3 shadow-sm"
                   style="background:#13306b; color:#fff; border-radius:.55rem;">
                    <i class="bi bi-shield-lock-fill text-warning me-1"></i>
                    <span class="d-none d-sm-inline">Login Admin / Operator BKK</span>
                    <span class="d-sm-none">Admin BKK</span>
                </a>
            <?php endif; ?>
            <?php if (! empty($showLogout)) : ?>
                <a href="<?= site_url('ganti-responden') ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-box-arrow-left me-1"></i><span class="d-none d-sm-inline">Keluar</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</nav>
