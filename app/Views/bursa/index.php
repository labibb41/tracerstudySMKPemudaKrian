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
            border: 1px solid #e2e8f0; border-radius: .85rem; overflow: hidden; background: #fff;
            box-shadow: 0 4px 14px rgba(15, 23, 42, .05);
            transition: transform .18s ease, box-shadow .18s ease;
        }
        .loker-card:hover { transform: translateY(-2px); box-shadow: 0 10px 22px rgba(19, 48, 107, .10); }
        .poster-wrap {
            position: relative; width: 100%; height: 145px; background: #0f172a; overflow: hidden; cursor: pointer;
        }
        @media (min-width: 992px) {
            .poster-wrap { height: 170px; }
        }
        .poster-wrap img { width: 100%; height: 100%; object-fit: contain; transition: transform .25s ease; }
        .poster-wrap:hover img { transform: scale(1.03); }
        .syarat-clamp {
            display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
            overflow: hidden; line-height: 1.4; min-height: 2.8em;
        }
        .btn-lamar-row .btn { font-size: 1rem; padding: .38rem .5rem; flex: 1 1 0; display: inline-flex; align-items: center; justify-content: center; }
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

    <!-- Grid Kartu Lowongan Kompak (2 kolom di HP, 3 di Tablet, 5 sejajar di Laptop/Desktop) -->
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 row-cols-xl-5 g-2 g-md-3" id="gridLoker">
        <?php foreach ($lowongan as $item) : ?>
            <div class="col loker-col"
                 data-search="<?= esc(strtolower($item['judul_posisi'] . ' ' . $item['nama_perusahaan'] . ' ' . $item['lokasi'] . ' ' . $item['deskripsi_syarat'])) ?>"
                 data-jurusan="<?= esc($item['kategori_jurusan']) ?>"
                 data-lokasi="<?= esc($item['lokasi']) ?>">
                <div class="loker-card h-100 d-flex flex-column">
                    <div class="poster-wrap <?= $unlocked ? 'btn-detail' : '' ?>"
                         <?php if ($unlocked) : ?>
                             data-title="<?= esc($item['judul_posisi']) ?>"
                             data-company="<?= esc($item['nama_perusahaan']) ?>"
                             data-lokasi="<?= esc($item['lokasi']) ?>"
                             data-gaji="<?= esc($item['gaji'] ?? '-') ?>"
                             data-jurusan="<?= esc($item['kategori_jurusan']) ?>"
                             data-pend="<?= esc($item['pendidikan_min'] ?? '-') ?>"
                             data-syarat="<?= esc($item['deskripsi_syarat']) ?>"
                             data-wa="<?= esc($item['kontak_wa'] ?? '') ?>"
                             data-link="<?= esc($item['link_lamar'] ?? '') ?>"
                             data-email="<?= esc($item['email_lamar'] ?? '') ?>"
                             data-img="<?= ! empty($item['poster_gambar']) ? base_url($item['poster_gambar']) : '' ?>"
                         <?php endif; ?>>
                        <?php if (! empty($item['poster_gambar'])) : ?>
                            <img src="<?= base_url($item['poster_gambar']) ?>" alt="<?= esc($item['judul_posisi']) ?>"
                                 class="<?= $unlocked ? '' : 'blur-locked' ?>">
                        <?php else : ?>
                            <div class="w-100 h-100 d-flex align-items-center justify-content-center text-white-50">
                                <i class="bi bi-building fs-2"></i>
                            </div>
                        <?php endif; ?>

                        <?php if (! $unlocked) : ?>
                            <div class="lock-overlay">
                                <i class="bi bi-lock-fill fs-4 text-warning mb-1"></i>
                                <div class="fw-bold" style="font-size:.75rem;">Terkunci</div>
                            </div>
                        <?php else : ?>
                            <span class="badge bg-dark bg-opacity-75 position-absolute bottom-0 end-0 m-1" style="font-size:.68rem;">
                                <i class="bi bi-arrows-fullscreen me-1"></i>Detail
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="p-2 p-md-3 d-flex flex-column flex-grow-1">
                        <div class="mb-1">
                            <span class="badge text-bg-primary text-truncate mw-100" style="font-size:.68rem;"><?= esc($item['kategori_jurusan']) ?></span>
                        </div>

                        <h6 class="fw-bold mb-0 text-truncate" style="color:#13306b; font-size:.88rem;" title="<?= esc($item['judul_posisi']) ?>">
                            <?= esc($item['judul_posisi']) ?>
                        </h6>
                        <div class="fw-semibold text-dark text-truncate mb-1" style="font-size:.78rem;" title="<?= esc($item['nama_perusahaan']) ?>">
                            <?= esc($item['nama_perusahaan']) ?>
                        </div>

                        <div class="text-muted text-truncate mb-2" style="font-size:.73rem;" title="<?= esc($item['lokasi']) ?>">
                            <i class="bi bi-geo-alt-fill text-danger me-1"></i><?= esc($item['lokasi']) ?>
                        </div>

                        <?php if ($unlocked) : ?>
                            <div class="text-secondary border-top pt-2 mb-2 syarat-clamp" style="font-size:.74rem;">
                                <?= esc(str_replace(["\r\n", "\n"], ' • ', $item['deskripsi_syarat'])) ?>
                            </div>

                            <div class="mt-auto d-flex gap-1 btn-lamar-row">
                                <?php if (! empty($item['kontak_wa'])) : ?>
                                    <a href="https://wa.me/<?= esc($item['kontak_wa']) ?>?text=<?= rawurlencode('Halo, saya alumni/siswa SMK Pemuda Krian bermaksud melamar posisi ' . $item['judul_posisi']) ?>"
                                       target="_blank" rel="noopener" class="btn btn-success" title="Lamar via WhatsApp" aria-label="WhatsApp">
                                        <i class="bi bi-whatsapp"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if (! empty($item['link_lamar'])) : ?>
                                    <a href="<?= esc($item['link_lamar']) ?>" target="_blank" rel="noopener" class="btn btn-navy" title="Lamar via Link Karir" aria-label="Link Karir">
                                        <i class="bi bi-link-45deg fs-5 lh-1"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if (! empty($item['email_lamar'])) : ?>
                                    <a href="mailto:<?= esc($item['email_lamar']) ?>?subject=<?= rawurlencode('Lamaran ' . $item['judul_posisi'] . ' - Alumni SMK Pemuda Krian') ?>"
                                       class="btn btn-outline-danger" title="Lamar via Email (<?= esc($item['email_lamar']) ?>)" aria-label="Email">
                                        <i class="bi bi-envelope-fill"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php else : ?>
                            <div class="text-secondary border-top pt-2 mb-2 blur-locked syarat-clamp" style="font-size:.74rem;">
                                Persyaratan &amp; kontak HRD tersedia setelah mengisi Study Tracer.
                            </div>
                            <div class="mt-auto">
                                <button type="button" class="btn btn-gold btn-sm w-100 py-1" style="font-size:.76rem;" data-bs-toggle="modal" data-bs-target="#modalGateTracer">
                                    <i class="bi bi-lock-fill me-1"></i> Buka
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

<!-- Modal Detail & Poster Full -->
<div class="modal fade" id="modalPoster" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header text-white py-2" style="background:#13306b;">
                <h6 class="modal-title fw-bold" id="modalPosterTitle">Detail Lowongan</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <div class="row g-3 align-items-start">
                    <div class="col-md-6 text-center bg-dark rounded p-2" id="modalPosterImgWrap">
                        <img src="" id="modalPosterImg" class="img-fluid rounded" style="max-height: 68vh;" alt="Poster Lowongan">
                    </div>
                    <div class="col-md-6 small d-flex flex-column" id="modalPosterInfo">
                        <div class="fw-bold fs-6 text-dark mb-1" id="mCompany"></div>
                        <div class="text-muted mb-2" id="mLokasi"></div>
                        <div class="mb-2"><span class="badge text-bg-primary me-1" id="mJurusan"></span><span class="badge text-bg-light border text-dark" id="mPend"></span></div>
                        <div class="mb-3 text-success fw-semibold" id="mGaji"></div>
                        <div class="border-top pt-3 mb-3 flex-grow-1">
                            <div class="fw-bold text-dark mb-2">Persyaratan &amp; Kualifikasi:</div>
                            <ul class="list-unstyled mb-0 text-secondary" id="mSyarat" style="text-align: justify; line-height: 1.6;"></ul>
                        </div>
                        <div class="border-top pt-3 d-grid gap-2" id="mActions"></div>
                    </div>
                </div>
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

    // Helper aman: ikon + teks via DOM (tanpa innerHTML pada data dari database -> cegah XSS)
    function setIconText(el, iconClass, text) {
        el.textContent = '';
        const i = document.createElement('i');
        i.className = iconClass;
        el.appendChild(i);
        el.appendChild(document.createTextNode(' ' + text));
    }
    function urlHttpAman(u) {
        try { const p = new URL(u); return p.protocol === 'https:' || p.protocol === 'http:'; } catch (e) { return false; }
    }

    const posterModalEl = document.getElementById('modalPoster');
    if (posterModalEl) {
        const posterModal = new bootstrap.Modal(posterModalEl);
        document.querySelectorAll('.btn-detail').forEach(el => {
            el.addEventListener('click', function () {
                const d = this.dataset;
                document.getElementById('modalPosterTitle').textContent = d.title;
                document.getElementById('mCompany').textContent = d.company;
                setIconText(document.getElementById('mLokasi'), 'bi bi-geo-alt-fill text-danger me-1', d.lokasi);
                document.getElementById('mJurusan').textContent = d.jurusan;
                document.getElementById('mPend').textContent = d.pend;
                setIconText(document.getElementById('mGaji'), 'bi bi-cash-stack me-1', d.gaji);

                // Format syarat per baris menjadi daftar poin yang rapi dan rata
                const syaratEl = document.getElementById('mSyarat');
                syaratEl.innerHTML = '';
                (d.syarat || '').split(/\r?\n/).map(s => s.trim()).filter(Boolean).forEach(line => {
                    const li = document.createElement('li');
                    li.className = 'd-flex align-items-start gap-2 mb-1';
                    const icon = document.createElement('i');
                    icon.className = 'bi bi-check-circle-fill text-success mt-1 flex-shrink-0';
                    const span = document.createElement('span');
                    span.textContent = line;
                    li.appendChild(icon);
                    li.appendChild(span);
                    syaratEl.appendChild(li);
                });

                // Tombol lamaran di dalam modal detail
                const actionsEl = document.getElementById('mActions');
                actionsEl.innerHTML = '';
                if (d.wa) {
                    const a = document.createElement('a');
                    a.href = 'https://wa.me/' + encodeURIComponent(d.wa) + '?text=' + encodeURIComponent('Halo, saya alumni/siswa SMK Pemuda Krian bermaksud melamar posisi ' + d.title);
                    a.target = '_blank';
                    a.rel = 'noopener';
                    a.className = 'btn btn-success btn-sm fw-semibold';
                    a.innerHTML = '<i class="bi bi-whatsapp me-1"></i> Lamar via WhatsApp';
                    actionsEl.appendChild(a);
                }
                if (d.link && urlHttpAman(d.link)) {
                    const a = document.createElement('a');
                    a.href = d.link;
                    a.target = '_blank';
                    a.rel = 'noopener';
                    a.className = 'btn btn-navy btn-sm';
                    a.innerHTML = '<i class="bi bi-box-arrow-up-right me-1"></i> Lamar via Link Karir';
                    actionsEl.appendChild(a);
                }
                if (d.email) {
                    const a = document.createElement('a');
                    a.href = 'mailto:' + encodeURIComponent(d.email) + '?subject=' + encodeURIComponent('Lamaran ' + d.title + ' - Alumni SMK Pemuda Krian');
                    a.className = 'btn btn-outline-primary btn-sm';
                    setIconText(a, 'bi bi-envelope me-1', 'Lamar via Email (' + d.email + ')');
                    actionsEl.appendChild(a);
                }

                const imgWrap = document.getElementById('modalPosterImgWrap');
                const imgEl   = document.getElementById('modalPosterImg');
                if (d.img) {
                    imgEl.src = d.img;
                    imgWrap.classList.remove('d-none');
                } else {
                    imgWrap.classList.add('d-none');
                }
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
