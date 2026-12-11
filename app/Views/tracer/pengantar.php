<?php
$isSiswa    = $responden['kategori'] === 'siswa_aktif';
$namaTampil = $responden['nama_lengkap'] !== '' ? $responden['nama_lengkap'] : 'Responden (' . ($auth['nik'] ?? '') . ')';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= base_url('images/logo-smedaka.png') ?>">
    <title>Pengantar - Tracer Study SMK Pemuda Krian <?= esc($tahunSurvei) ?></title>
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
        .paper { border: 1px solid #e2e8f0; border-radius: 1rem; box-shadow: 0 8px 28px rgba(15, 23, 42, .06); }
        .paper p, .paper li { text-align: justify; line-height: 1.7; color: #334155; font-size: .95rem; }
        .paper ol { padding-left: 1.25rem; }
        .btn-navy { background: #13306b; color: #fff; font-weight: 700; border: 0; border-radius: .6rem; }
        .btn-navy:hover { background: #0f2557; color: #fff; }
    </style>
</head>
<body class="d-flex flex-column">

<?= view('tracer/_header_sekolah', [
    'tahunSurvei' => $tahunSurvei,
    'maxWidth'    => '960px',
    'rightText'   => $namaTampil,
    'showLogout'  => true,
]) ?>

<main class="container-fluid px-3 px-md-4 px-lg-5 py-4 py-md-5">
    <div class="card paper">
        <div class="card-body p-4 p-md-5">
            <h3 class="fw-bold text-center mb-4" style="color:#13306b;">Pengantar bagi <?= $isSiswa ? 'Siswa' : 'Alumni' ?> SMK</h3>

            <?php if ($isSiswa) : ?>
                <p>
                    Selamat, Anda terpilih sebagai responden dalam survei pemetaan rencana lulusan (<em>tracer study</em>) pendidikan vokasi
                    yang mengacu pada pedoman Direktorat Sekolah Menengah Kejuruan, Kementerian Pendidikan Dasar dan Menengah (Kemendikdasmen).
                </p>
            <?php else : ?>
                <p>
                    Selamat, Anda terpilih sebagai responden dalam survei penelusuran lulusan (<em>tracer study</em>) pendidikan vokasi
                    yang mengacu pada pedoman Direktorat Sekolah Menengah Kejuruan, Kementerian Pendidikan Dasar dan Menengah (Kemendikdasmen).
                </p>
            <?php endif; ?>

            <p class="fw-bold mb-1 mt-4" style="color:#13306b;">Tujuan dari tracer study adalah untuk:</p>
            <ol>
                <li>mengetahui keterserapan lulusan pendidikan vokasi ke dunia kerja atau melanjutkan pendidikan;</li>
                <li>mendapatkan informasi umpan balik dari lulusan untuk meningkatkan kualitas program pendidikan dan pelatihan vokasi;</li>
                <li>mendapatkan informasi tentang ketenagakerjaan dan dunia industri pada level lokal dan nasional;</li>
                <li>mendapatkan informasi kompetensi (<em>hard skills</em> dan <em>soft skills</em>) yang dibutuhkan industri lokal dan nasional;</li>
                <li>memetakan kinerja satuan pendidikan vokasi dalam pelaksanaan program pendidikan dan pelatihan vokasi.</li>
            </ol>

            <p class="mt-4">
                <?php if ($isSiswa) : ?>
                    Kami mengharapkan partisipasi Anda selaku calon lulusan pendidikan vokasi untuk memberikan data dan informasi terkait
                    rencana kegiatan Anda setelah lulus.
                <?php else : ?>
                    Kami mengharapkan partisipasi Anda selaku lulusan pendidikan vokasi untuk memberikan data dan informasi terkait
                    dengan kegiatan Anda setelah kelulusan.
                <?php endif; ?>
                Informasi yang diberikan sangat bermanfaat bagi Kementerian Pendidikan Dasar dan Menengah untuk perbaikan kebijakan terkait
                penyelenggaraan pendidikan vokasi di tingkat pusat dan daerah. Bagi SMK Pemuda Krian, tracer study bermanfaat sebagai dasar
                pertimbangan dalam perbaikan kurikulum dan sistem pembelajaran.
            </p>

            <p class="fw-bold mb-1 mt-4" style="color:#13306b;">Petunjuk Pengisian</p>
            <ol>
                <li>Isilah data identitas Anda dengan lengkap dan benar.</li>
                <li>Jawab pertanyaan-pertanyaan dalam instrumen ini dengan cara memilih atau meng-klik jawaban yang sesuai dengan keadaan sebenarnya.</li>
                <li>Aplikasi ini secara otomatis akan mengarahkan Anda pada bagian berikut setelah bagian sebelumnya selesai Anda isi.</li>
            </ol>

            <hr class="my-4">

            <form action="<?= site_url('mulai-survey') ?>" method="post" class="text-center">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-navy btn-lg px-5">MULAI SURVEY</button>
            </form>
        </div>
    </div>
</main>

<?= view('tracer/_footer_sekolah', ['tahunSurvei' => $tahunSurvei]) ?>

</body>
</html>
