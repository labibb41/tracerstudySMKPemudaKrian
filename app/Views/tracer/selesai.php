<?php
$namaSelesai     = session()->getFlashdata('nama_selesai');
$kategoriSelesai = session()->getFlashdata('kategori_selesai');
$tahunSurvei     = session()->getFlashdata('tahun_survei') ?? date('Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= base_url('images/logo-smedaka.png') ?>">
    <title>Terima Kasih - Tracer Study SMK Pemuda Krian</title>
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
        .success-card { border: 1px solid #e2e8f0; border-radius: 1rem; box-shadow: 0 12px 32px rgba(15, 23, 42, .07); }
        .success-icon {
            width: 76px; height: 76px; border-radius: 50%; display: inline-flex; align-items: center;
            justify-content: center; background: #dcfce7; color: #16a34a; font-size: 2.3rem;
        }
        .btn-navy { background: #13306b; color: #fff; font-weight: 700; border: 0; border-radius: .65rem; }
        .btn-navy:hover { background: #0f2557; color: #fff; }
    </style>
</head>
<body class="d-flex flex-column">

<?= view('tracer/_header_sekolah', ['tahunSurvei' => $tahunSurvei, 'maxWidth' => '960px']) ?>

<main class="container-fluid my-auto px-3 px-md-4 px-lg-5 py-4 py-md-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-10 col-lg-7 col-xl-6">
            <div class="card success-card text-center p-4 p-md-5">
                <div class="card-body">
                    <div class="success-icon mb-4">
                        <i class="bi bi-check-lg"></i>
                    </div>

                    <span class="badge rounded-pill text-bg-success px-3 py-2 mb-3">
                        Survei Tahun <?= esc($tahunSurvei) ?> Berhasil Tersimpan
                    </span>

                    <h3 class="fw-bold mb-3" style="color:#13306b;">
                        Terima Kasih<?= $namaSelesai ? ', ' . esc($namaSelesai) : '' ?>!
                    </h3>

                    <p class="text-secondary small mb-4" style="line-height:1.65;">
                        <?php if ($kategoriSelesai === 'siswa_aktif') : ?>
                            Data pemetaan rencana karir dan studi lanjut Anda telah berhasil direkam. Semoga sukses dalam menempuh kelulusan dan meraih rencana terbaik Anda!
                        <?php else : ?>
                            Jawaban kuesioner penelusuran tamatan (Tracer Study) Anda telah berhasil tersimpan. Kontribusi Anda sangat berarti bagi peningkatan kualitas pembelajaran dan layanan BKK SMK Pemuda Krian.
                        <?php endif; ?>
                    </p>

                    <div class="bg-light rounded-3 p-3 border text-start small text-muted mb-4">
                        <div class="d-flex align-items-start gap-2">
                            <i class="bi bi-info-circle-fill text-primary mt-1"></i>
                            <div>
                                Anda telah tercatat menyelesaikan pengisian Tracer Study untuk periode tahun <strong><?= esc($tahunSurvei) ?></strong>.
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <a href="<?= site_url('bursa-karir') ?>" class="btn btn-warning fw-bold py-2 text-dark">
                            <i class="bi bi-briefcase-fill me-1"></i> Buka Bursa Karir &amp; Info Lowongan Kerja <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                        <a href="<?= site_url('/') ?>" class="btn btn-navy py-2">
                            <i class="bi bi-house-door-fill me-1"></i> Kembali ke Portal Alumni
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?= view('tracer/_footer_sekolah', ['tahunSurvei' => $tahunSurvei]) ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
