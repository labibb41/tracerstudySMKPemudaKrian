<?php
$tahunSurvei = $tahunSurvei ?? (int) date('Y');
$errorVerif  = session()->getFlashdata('error_verif');
$lokasiList  = $lokasiList ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= base_url('images/logo-smedaka.png') ?>">
    <title>Bursa Karir &amp; Lowongan Kerja - SMK Pemuda Krian</title>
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
        .loker-card {
            border: 1px solid #e2e8f0; border-radius: .95rem; overflow: hidden; background: #fff;
            box-shadow: 0 6px 20px rgba(15, 23, 42, .05);
            transition: transform .18s ease, box-shadow .18s ease;
        }
        .loker-card:hover { transform: translateY(-3px); box-shadow: 0 12px 28px rgba(19, 48, 107, .10); }
        .poster-wrap {
            position: relative; width: 100%; aspect-ratio: 3 / 4; background: #0f172a; overflow: hidden;
        }
        .poster-wrap img { width: 100%; height: 100%; object-fit: contain; transition: transform .25s ease; }
        .poster-wrap:hover img { transform: scale(1.02); }
        .blur-locked { filter: blur(8px); user-select: none; pointer-events: none; }
        .lock-overlay {
            position: absolute; inset: 0; background: rgba(20, 28, 47, .62);
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            color: #fff; text-align: center; padding: 1rem;
        }
        .btn-navy { background: #13306b; color: #fff; font-weight: 700; border: 0; }
        .btn-navy:hover { background: #0f2557; color: #fff; }
        .btn-gold { background: #eab308; color: #141c2f; font-weight: 700; border: 0; }
        .btn-gold:hover { background: #ca8a04; color: #fff; }
    </style>
</head>
<body class="d-flex flex-column">

<?= view('tracer/_header_sekolah', [
    'tahunSurvei' => $tahunSurvei,
    'fullWidth'   => true,
    'rightText'   => $unlocked ? ($namaAkses ?: 'Akses Terbuka') : 'Mode Preview',
]) ?>

<main class="container-fluid px-3 px-lg-5 py-4">
    <!-- Breadcrumb & Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a href="<?= site_url('/') ?>" class="small text-decoration-none text-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Portal Alumni
            </a>
            <h2 class="fw-800 mt-1 mb-0" style="color:#13306b;">Bursa Karir &amp; Info Lowongan Kerja</h2>
            <p class="text-muted small mb-0">Informasi lowongan kerja resmi BKK SMK Pemuda Krian (SMEDAKA).</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <?php if (! $unlocked) : ?>
                <button type="button" class="btn btn-gold px-4 py-2" data-bs-toggle="modal" data-bs-target="#modalGateTracer">
                    <i class="bi bi-unlock-fill me-1"></i> Buka Akses Penuh Loker
                </button>
            <?php else : ?>
                <span class="badge text-bg-success px-3 py-2 fs-6 fw-semibold">
                    <i class="bi bi-check-circle-fill me-1"></i> Akses Penuh Aktif
                </span>
            <?php endif; ?>
        </div>
    </div>

    <?php if (session()->getFlashdata('success')) : ?>
        <div class="alert alert-success small shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-1"></i> <?= esc(session()->getFlashdata('success')) ?>
        </div>
    <?php endif; ?>

    <?php if (! $unlocked) : ?>
        <div class="alert alert-warning border-0 shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div class="small">
                <strong><i class="bi bi-lock-fill me-1"></i> Detail Persyaratan &amp; Kontak HRD Masih Terkunci.</strong>
                Silakan isi <strong>Study Tracer SMK Pemuda <?= esc($tahunSurvei) ?></strong> terlebih dahulu (atau verifikasi NISN/NIK jika sudah mengisi).
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-dark fw-semibold" data-bs-toggle="modal" data-bs-target="#modalGateTracer">
                    Verifikasi NISN/NIK
                </button>
                <a href="<?= site_url('tracer') ?>" class="btn btn-sm btn-navy">
                    Isi Study Tracer
                </a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Filter Dinamis Real-time -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <div class="row g-2 align-items-center">
                <div class="col-lg-5">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" class="form-control" id="filterKeyword"
                               placeholder="Cari posisi, perusahaan, atau syarat..." value="<?= esc($keyword) ?>">
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <select class="form-select" id="filterJurusan">
                        <option value="">Semua Jurusan</option>
                        <?php foreach ($jurusan as $j) : ?>
                            <option value="<?= esc($j['nama_jurusan']) ?>" <?= ($filterJurusan === $j['nama_jurusan']) ? 'selected' : '' ?>>
                                <?= esc($j['nama_jurusan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 col-lg-2">
                    <select class="form-select" id="filterLokasi">
                        <option value="">Semua Lokasi</option>
                        <?php foreach ($lokasiList as $lok) : ?>
                            <option value="<?= esc($lok) ?>"><?= esc($lok) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-2 d-flex align-items-center justify-content-between gap-2">
                    <span class="small text-muted" id="counterLoker">
                        <strong><?= count($lowongan) ?></strong> lowongan
                    </span>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnResetFilter">Reset</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Grid Kartu Lowongan Full-Width (1 / 2 / 3 / 4 kolom responsif) -->
    <div class="row g-4" id="gridLoker">
        <?php foreach ($lowongan as $item) : ?>
            <div class="col-12 col-sm-6 col-lg-4 col-xl-3 loker-col"
                 data-search="<?= esc(strtolower($item['judul_posisi'] . ' ' . $item['nama_perusahaan'] . ' ' . $item['lokasi'] . ' ' . $item['deskripsi_syarat'])) ?>"
                 data-jurusan="<?= esc($item['kategori_jurusan']) ?>"
                 data-lokasi="<?= esc($item['lokasi']) ?>">
                <div class="loker-card h-100 d-flex flex-column">
                    <div class="poster-wrap">
                        <?php if (! empty($item['poster_gambar'])) : ?>
                            <img src="<?= base_url($item['poster_gambar']) ?>" alt="<?= esc($item['judul_posisi']) ?>"
                                 class="<?= $unlocked ? '' : 'blur-locked' ?>">
                        <?php else : ?>
                            <div class="w-100 h-100 d-flex align-items-center justify-content-center text-white-50">
                                <i class="bi bi-building fs-1"></i>
                            </div>
                        <?php endif; ?>

                        <?php if (! $unlocked) : ?>
                            <div class="lock-overlay">
                                <i class="bi bi-lock-fill fs-2 text-warning mb-2"></i>
                                <div class="fw-bold small">Poster &amp; Kontak Terkunci</div>
                                <small class="opacity-75">Isi Study Tracer untuk membuka</small>
                            </div>
                        <?php elseif (! empty($item['poster_gambar'])) : ?>
                            <button type="button" class="btn btn-sm btn-light position-absolute bottom-0 end-0 m-2 shadow-sm btn-zoom"
                                    data-img="<?= base_url($item['poster_gambar']) ?>"
                                    data-title="<?= esc($item['judul_posisi'] . ' - ' . $item['nama_perusahaan']) ?>">
                                <i class="bi bi-arrows-fullscreen me-1"></i> Perbesar
                            </button>
                        <?php endif; ?>
                    </div>

                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <div class="d-flex flex-wrap gap-1 mb-2">
                            <span class="badge text-bg-primary"><?= esc($item['kategori_jurusan']) ?></span>
                            <?php if (! empty($item['pendidikan_min'])) : ?>
                                <span class="badge text-bg-light border text-secondary"><?= esc($item['pendidikan_min']) ?></span>
                            <?php endif; ?>
                        </div>

                        <h5 class="fw-bold mb-1 fs-6" style="color:#13306b;"><?= esc($item['judul_posisi']) ?></h5>
                        <div class="fw-semibold text-dark small mb-2"><?= esc($item['nama_perusahaan']) ?></div>

                        <div class="small text-muted mb-2">
                            <div><i class="bi bi-geo-alt-fill text-danger me-1"></i> <?= esc($item['lokasi']) ?></div>
                            <?php if (! empty($item['gaji'])) : ?>
                                <div><i class="bi bi-cash-stack text-success me-1"></i> <?= esc($item['gaji']) ?></div>
                            <?php endif; ?>
                        </div>

                        <?php if ($unlocked) : ?>
                            <div class="small text-secondary border-top pt-2 mb-3" style="white-space: pre-line; line-height:1.5;">
                                <?= esc($item['deskripsi_syarat']) ?>
                            </div>

                            <div class="mt-auto d-grid gap-2">
                                <?php if (! empty($item['kontak_wa'])) : ?>
                                    <a href="https://wa.me/<?= esc($item['kontak_wa']) ?>?text=<?= rawurlencode('Halo, saya alumni/siswa SMK Pemuda Krian bermaksud melamar posisi ' . $item['judul_posisi']) ?>"
                                       target="_blank" rel="noopener" class="btn btn-success btn-sm fw-semibold">
                                        <i class="bi bi-whatsapp me-1"></i> Lamar via WhatsApp
                                    </a>
                                <?php endif; ?>
                                <?php if (! empty($item['link_lamar'])) : ?>
                                    <a href="<?= esc($item['link_lamar']) ?>" target="_blank" rel="noopener" class="btn btn-navy btn-sm">
                                        <i class="bi bi-box-arrow-up-right me-1"></i> Lamar via Link Karir
                                    </a>
                                <?php endif; ?>
                                <?php if (! empty($item['email_lamar'])) : ?>
                                    <a href="mailto:<?= esc($item['email_lamar']) ?>?subject=<?= rawurlencode('Lamaran ' . $item['judul_posisi'] . ' - Alumni SMK Pemuda Krian') ?>"
                                       class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-envelope me-1"></i> <?= esc($item['email_lamar']) ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php else : ?>
                            <div class="small text-secondary border-top pt-2 mb-3 blur-locked">
                                Persyaratan lengkap, kontak WhatsApp HRD, serta tautan pendaftaran resmi tersedia setelah mengisi Study Tracer.
                            </div>
                            <div class="mt-auto">
                                <button type="button" class="btn btn-gold btn-sm w-100" data-bs-toggle="modal" data-bs-target="#modalGateTracer">
                                    <i class="bi bi-lock-fill me-1"></i> Buka Info &amp; Cara Lamar
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Pesan Kosong Dinamis -->
    <div class="card border-0 shadow-sm p-5 text-center text-muted <?= $lowongan === [] ? '' : 'd-none' ?>" id="emptyLoker">
        <i class="bi bi-briefcase fs-1 mb-2"></i>
        <p class="mb-0">Tidak ada lowongan kerja aktif yang sesuai dengan filter Anda.</p>
    </div>
</main>

<!-- Modal Gerbang Tracer Study (Saat Terkunci) -->
<?php if (! $unlocked) : ?>
<div class="modal fade" id="modalGateTracer" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius:1rem; overflow:hidden;">
            <div class="modal-header text-white border-0" style="background:#13306b;">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-clipboard2-check-fill text-warning me-2"></i>Wajib Isi Study Tracer Terlebih Dahulu
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <p class="small text-secondary mb-3" style="line-height:1.65;">
                    Untuk melihat detail persyaratan, poster ukuran penuh, dan nomor WhatsApp / link lamaran BKK SMK Pemuda Krian, silakan isi <strong>Study Tracer tahun <?= esc($tahunSurvei) ?></strong> terlebih dahulu.
                </p>

                <a href="<?= site_url('tracer') ?>" class="btn btn-navy w-100 py-2 mb-4">
                    Isi Study Tracer Sekarang <i class="bi bi-arrow-right ms-1"></i>
                </a>

                <div class="border-top pt-3">
                    <div class="fw-bold small mb-2" style="color:#13306b;">Sudah mengisi Study Tracer tahun <?= esc($tahunSurvei) ?>?</div>
                    <p class="small text-muted mb-2">Masukkan NISN (10 digit) atau NIK (16 digit) Anda untuk membuka akses Bursa Karir:</p>

                    <?php if ($errorVerif) : ?>
                        <div class="alert alert-danger small py-2 mb-2"><?= esc($errorVerif) ?></div>
                    <?php endif; ?>

                    <form action="<?= site_url('bursa-karir/verifikasi') ?>" method="post" class="d-flex gap-2">
                        <?= csrf_field() ?>
                        <input type="text" class="form-control" name="identitas" inputmode="numeric" maxlength="16"
                               placeholder="NISN (10 digit) / NIK (16 digit)" required>
                        <button type="submit" class="btn btn-gold px-3 flex-shrink-0">Buka</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal Lightbox Poster -->
<div class="modal fade" id="modalPoster" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 bg-dark text-white">
            <div class="modal-header border-secondary py-2">
                <h6 class="modal-title fw-semibold" id="modalPosterTitle">Poster Lowongan</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center p-2">
                <img src="" id="modalPosterImg" class="img-fluid rounded" style="max-height: 85vh;" alt="Poster Lowongan">
            </div>
        </div>
    </div>
</div>

<?= view('tracer/_footer_sekolah', ['tahunSurvei' => $tahunSurvei]) ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    <?php if (! $unlocked) : ?>
        const gateModal = new bootstrap.Modal(document.getElementById('modalGateTracer'));
        gateModal.show();
    <?php endif; ?>

    const posterModalEl = document.getElementById('modalPoster');
    if (posterModalEl) {
        const posterModal = new bootstrap.Modal(posterModalEl);
        document.querySelectorAll('.btn-zoom').forEach(btn => {
            btn.addEventListener('click', function () {
                document.getElementById('modalPosterImg').src = this.dataset.img;
                document.getElementById('modalPosterTitle').textContent = this.dataset.title;
                posterModal.show();
            });
        });
    }

    // Filter Dinamis Real-Time tanpa reload
    const elKeyword = document.getElementById('filterKeyword');
    const elJurusan = document.getElementById('filterJurusan');
    const elLokasi  = document.getElementById('filterLokasi');
    const elCounter = document.getElementById('counterLoker');
    const elEmpty   = document.getElementById('emptyLoker');
    const cards     = document.querySelectorAll('.loker-col');

    function applyFilter() {
        const kw  = (elKeyword.value || '').trim().toLowerCase();
        const jur = elJurusan.value;
        const lok = elLokasi.value;
        let visibleCount = 0;

        cards.forEach(card => {
            const matchKw  = kw === '' || card.dataset.search.includes(kw);
            const matchJur = jur === '' || card.dataset.jurusan === jur || card.dataset.jurusan === 'Semua Jurusan';
            const matchLok = lok === '' || card.dataset.lokasi === lok;
            const show     = matchKw && matchJur && matchLok;

            card.classList.toggle('d-none', !show);
            if (show) visibleCount++;
        });

        elCounter.innerHTML = '<strong>' + visibleCount + '</strong> lowongan';
        elEmpty.classList.toggle('d-none', visibleCount > 0);
    }

    elKeyword.addEventListener('input', applyFilter);
    elJurusan.addEventListener('change', applyFilter);
    elLokasi.addEventListener('change', applyFilter);
    document.getElementById('btnResetFilter').addEventListener('click', function () {
        elKeyword.value = '';
        elJurusan.value = '';
        elLokasi.value  = '';
        applyFilter();
    });

    applyFilter();
});
</script>
</body>
</html>
