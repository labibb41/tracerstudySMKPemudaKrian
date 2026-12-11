<?php
$tahunSurvei    = $tahunSurvei ?? (int) date('Y');
$tahunLulusBaru = $tahunLulusBaru ?? ((int) date('Y') - 1);
$oldPeran       = old('peran', 'alumni');
$oldMetode      = old('metode', 'nisn');
$namaBulan      = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= base_url('images/logo-smedaka.png') ?>">
    <title>Masuk - Tracer Study SMK Pemuda Krian <?= esc($tahunSurvei) ?></title>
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
        .login-shell { width: 100%; border-radius: 1.15rem; overflow: hidden; box-shadow: 0 18px 45px rgba(15, 23, 42, .10); border: 1px solid #e2e8f0; }
        .panel-hero { background: linear-gradient(155deg, #141c2f 0%, #13306b 55%, #1d4ed8 100%); color: #fff; }
        .panel-hero .eyebrow { color: #eab308; font-weight: 700; letter-spacing: .12em; font-size: .74rem; }
        .panel-hero h1 { font-weight: 800; line-height: 1.2; }
        .safe-box { background: rgba(255, 255, 255, .08); border: 1px solid rgba(255, 255, 255, .18); border-radius: .85rem; }
        .step-label { font-size: .74rem; letter-spacing: .12em; font-weight: 700; color: #64748b; }
        .role-tabs { background: #f1f5f9; border-radius: .85rem; padding: .3rem; }
        .role-tabs .btn { border: 0; border-radius: .65rem; font-weight: 600; color: #475569; font-size: .9rem; }
        .role-tabs .btn.active { background: #fff; color: #13306b; box-shadow: 0 2px 8px rgba(15, 23, 42, .08); }
        .method-btn { border: 1.5px solid #e2e8f0; border-radius: .65rem; font-weight: 600; color: #334155; background: #fff; font-size: .9rem; }
        .method-btn.active { border-color: #13306b; background: #eff6ff; color: #13306b; }
        .info-note { background: #f1f5f9; border-radius: .6rem; font-size: .84rem; color: #475569; }
        .btn-navy { background: #13306b; color: #fff; font-weight: 700; border-radius: .7rem; border: 0; }
        .btn-navy:hover { background: #0f2557; color: #fff; }
        .form-control, .form-select { border-radius: .6rem; }
    </style>
</head>
<body class="d-flex flex-column">

<?= view('tracer/_header_sekolah', ['tahunSurvei' => $tahunSurvei, 'maxWidth' => '1040px']) ?>

<main class="container-fluid my-auto px-3 px-md-4 px-lg-5 py-3 py-md-5">
    <div class="login-shell row g-0 bg-white">
        <!-- Panel kiri -->
        <div class="col-lg-5 panel-hero p-4 p-md-5 d-flex flex-column">
            <div class="eyebrow mb-2">TRACER STUDY SMEDAKA &bull; <?= esc($tahunSurvei) ?></div>
            <h1 class="h2 mb-3">Selamat datang kembali, alumni &amp; siswa SMK Pemuda Krian.</h1>
            <p class="opacity-75 small mb-4" style="line-height:1.65;">
                Partisipasi Anda membantu sekolah menyelaraskan kurikulum kejuruan, sarana praktik, dan penyaluran kerja Bursa Kerja Khusus (BKK) dengan kebutuhan dunia industri.
            </p>

            <div class="safe-box p-3 mt-auto">
                <div class="fw-bold mb-1" style="color:#eab308;"><i class="bi bi-shield-check me-1"></i> Data Anda aman</div>
                <small class="opacity-75">Seluruh jawaban tidak dipublikasikan &amp; dilindungi sesuai UU Perlindungan Data Pribadi.</small>
            </div>
        </div>

        <!-- Panel kanan -->
        <div class="col-lg-7 p-4 p-md-5">
            <div class="step-label mb-1">LANGKAH AWAL</div>
            <h3 class="fw-bold mb-1" style="color:#13306b;">Pilih peran &amp; masuk</h3>
            <p class="text-muted small mb-4">Tiap peran punya metode login yang berbeda.</p>

            <!-- Tab peran -->
            <div class="role-tabs d-flex gap-1 mb-4" role="tablist">
                <button type="button" class="btn flex-fill py-2 role-btn" data-peran="alumni"><i class="bi bi-person me-1"></i> Alumni</button>
                <button type="button" class="btn flex-fill py-2 role-btn" data-peran="siswa"><i class="bi bi-mortarboard me-1"></i> SMK (Siswa Aktif)</button>
            </div>

            <?php if (session()->getFlashdata('error')) : ?>
                <div class="alert alert-danger d-flex gap-2 small py-2" role="alert">
                    <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                    <div><?= esc(session()->getFlashdata('error')) ?></div>
                </div>
            <?php endif; ?>

            <form action="<?= site_url('cek-data') ?>" method="post" id="formLogin" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="peran" id="inputPeran" value="<?= esc($oldPeran) ?>">
                <input type="hidden" name="metode" id="inputMetode" value="<?= esc($oldMetode) ?>">

                <div class="row g-2 mb-3" id="metodeWrap">
                    <div class="col-6">
                        <button type="button" class="btn method-btn w-100 py-2" data-metode="nisn">Login pakai NISN</button>
                    </div>
                    <div class="col-6">
                        <button type="button" class="btn method-btn w-100 py-2" data-metode="nik">Login pakai NIK</button>
                    </div>
                </div>

                <div class="mb-3" id="fieldNisn">
                    <label for="nisn" class="form-label fw-semibold small">NISN <span class="text-muted fw-normal">(10 digit)</span></label>
                    <input type="text" class="form-control" id="nisn" name="nisn"
                           inputmode="numeric" maxlength="10" pattern="\d{10}" placeholder="Masukkan 10 digit NISN"
                           value="<?= esc(old('nisn')) ?>">
                </div>

                <div class="mb-3 d-none" id="fieldNik">
                    <label for="nik" class="form-label fw-semibold small">NIK <span class="text-muted fw-normal">(16 digit sesuai KTP/KK)</span></label>
                    <input type="text" class="form-control" id="nik" name="nik"
                           inputmode="numeric" maxlength="16" pattern="\d{16}" placeholder="Masukkan 16 digit NIK"
                           value="<?= esc(old('nik')) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Tanggal Lahir</label>
                    <div class="row g-2">
                        <div class="col-3">
                            <select class="form-select" name="lahir_tgl" aria-label="Tanggal">
                                <option value="">Tgl</option>
                                <?php for ($d = 1; $d <= 31; $d++) : ?>
                                    <option value="<?= $d ?>" <?= ((string) old('lahir_tgl') === (string) $d) ? 'selected' : '' ?>><?= $d ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-5">
                            <select class="form-select" name="lahir_bln" aria-label="Bulan">
                                <option value="">Bulan</option>
                                <?php foreach ($namaBulan as $num => $bln) : ?>
                                    <option value="<?= $num ?>" <?= ((string) old('lahir_bln') === (string) $num) ? 'selected' : '' ?>><?= $bln ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-4">
                            <select class="form-select" name="lahir_thn" aria-label="Tahun">
                                <option value="">Tahun</option>
                                <?php for ($y = (int) date('Y') - 12; $y >= 1970; $y--) : ?>
                                    <option value="<?= $y ?>" <?= ((string) old('lahir_thn') === (string) $y) ? 'selected' : '' ?>><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="info-note p-2 px-3 mb-4" id="infoNote"></div>

                <button type="submit" class="btn btn-navy w-100 py-2 fs-6">
                    Masuk &amp; Mulai Survey <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </form>
        </div>
    </div>
</main>

<?= view('tracer/_footer_sekolah', ['tahunSurvei' => $tahunSurvei]) ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const TAHUN_LULUS_BARU = <?= (int) $tahunLulusBaru ?>;
    const inputPeran  = document.getElementById('inputPeran');
    const inputMetode = document.getElementById('inputMetode');
    const metodeWrap  = document.getElementById('metodeWrap');
    const fieldNisn   = document.getElementById('fieldNisn');
    const fieldNik    = document.getElementById('fieldNik');
    const infoNote    = document.getElementById('infoNote');

    const info = {
        alumni_nisn: '<i class="bi bi-info-circle me-1"></i> Hanya untuk lulusan tahun ' + TAHUN_LULUS_BARU + '.',
        alumni_nik:  '<i class="bi bi-info-circle me-1"></i> Untuk lulusan tahun ' + (TAHUN_LULUS_BARU - 1) + ' ke bawah (lulus lebih dari 1 tahun). Jika belum terdaftar, lengkapi data diri setelah pengantar.',
        siswa_nisn:  '<i class="bi bi-info-circle me-1"></i> Untuk siswa SMK tingkat akhir yang terdaftar di sekolah.'
    };

    function render() {
        const peran  = inputPeran.value;
        let metode   = inputMetode.value;

        document.querySelectorAll('.role-btn').forEach(b => b.classList.toggle('active', b.dataset.peran === peran));

        if (peran === 'siswa') { metode = 'nisn'; inputMetode.value = 'nisn'; }
        metodeWrap.classList.toggle('d-none', peran !== 'alumni');
        document.querySelectorAll('.method-btn').forEach(b => b.classList.toggle('active', b.dataset.metode === metode));

        const pakaiNik = metode === 'nik';
        fieldNisn.classList.toggle('d-none', pakaiNik);
        fieldNik.classList.toggle('d-none', !pakaiNik);
        document.getElementById('nisn').disabled = pakaiNik;
        document.getElementById('nik').disabled  = !pakaiNik;

        infoNote.innerHTML = info[peran + '_' + metode];
    }

    document.querySelectorAll('.role-btn').forEach(b => b.addEventListener('click', function () {
        inputPeran.value = this.dataset.peran;
        render();
    }));
    document.querySelectorAll('.method-btn').forEach(b => b.addEventListener('click', function () {
        inputMetode.value = this.dataset.metode;
        render();
    }));
    document.querySelectorAll('#nisn, #nik').forEach(el => el.addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '');
    }));

    render();
});
</script>
</body>
</html>
