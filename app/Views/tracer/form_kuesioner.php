<?php
$isSiswa     = $auth['peran'] === 'siswa';
$isNew       = (bool) $auth['is_new'];
$kunciNik    = $auth['metode'] === 'nik';
$tahunSurvei = $tahunSurvei ?? (int) date('Y');
$errors      = session()->getFlashdata('errors') ?? [];
$oldStatus   = old('status_utama', '');

$namaBulan      = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$tglTs          = strtotime($responden['tgl_lahir']);
$tglLahirTampil = date('j', $tglTs) . ' ' . $namaBulan[(int) date('n', $tglTs)] . ' ' . date('Y', $tglTs);
$nisnTampil     = ($responden['nisn'] !== '' && $responden['nisn'] !== $responden['nik']) ? $responden['nisn'] : '';

$teks = [
    'judul_status' => $isSiswa ? 'Rencana Utama Setelah Lulus' : 'Aktifitas Lulusan',
    'opsi_status'  => $isSiswa
        ? [
            'bekerja'        => 'Bekerja',
            'kuliah'         => 'Melanjutkan Kuliah',
            'wirausaha'      => 'Berwirausaha',
            'bekerja_kuliah' => 'Bekerja Sambil Kuliah',
            'belum_bekerja'  => 'Belum Menentukan',
        ]
        : [
            'bekerja'          => 'Bekerja',
            'kuliah'           => 'Melanjutkan Kuliah',
            'wirausaha'        => 'Berwirausaha',
            'bekerja_kuliah'   => 'Bekerja Sambil Kuliah',
            'wirausaha_kuliah' => 'Wirausaha Sambil Kuliah',
            'belum_bekerja'    => 'Belum Bekerja / Mencari Kerja',
        ],
];

$opsiJenisInstansi = [
    'Instansi pemerintah',
    'Lembaga internasional',
    'Lembaga Non-profit (contoh: yayasan/LSM)',
    'Lembaga profit (contoh: perusahaan swasta/BUMN/BUMD)',
    'Koperasi',
    'Usaha perorangan (contoh: toko sembako, warung makan, usaha fotokopi dll)',
    'Rumah tangga (contoh: asisten rumah tangga, sopir pribadi)',
];

$opsiSumberInfo = [
    'Melalui situs resmi pemerintah',
    'Melalui ikatan alumni',
    'Melalui layanan di BKK SMK',
    'Melalui industri yang menjadi mitra SMK',
    'Melalui tempat magang/Prakerin/PKL selama di SMK',
    'Melalui iklan di media cetak/online',
    'Melalui bursa kerja/pameran kerja/job fair',
    'Melalui dinas ketenagakerjaan/LPK setempat',
    'Melalui bantuan orang tua/famili/teman',
    'Melalui perusahaan/agen penyalur resmi tenaga kerja',
    'Melalui platform/situs pencarian kerja global',
    'Melalui program magang internasional atau badan sukarelawan dunia',
];

$oldSumberInfo = (array) old('sumber_info', []);

$opsiJabatan = [
    'Staf Administrasi',
    'Operator Produksi',
    'Teknisi / Mekanik',
    'IT Support / Programmer',
    'Marketing / Sales',
    'Resepsionis / Customer Service',
    'Pramuniaga / Kasir',
    'Kurir / Logistik',
    'Desainer Grafis / Konten Kreator',
    'Supervisor / Kepala Bagian',
    'Manager',
];

$opsiJamKerja = [
    '15' => 'Kurang dari 20 jam / minggu (± 15 jam)',
    '25' => '20 - 30 jam / minggu (± 25 jam)',
    '35' => '31 - 39 jam / minggu (± 35 jam)',
    '40' => '40 jam / minggu (Standar Full-Time)',
    '45' => '41 - 48 jam / minggu (± 45 jam)',
    '55' => 'Lebih dari 48 jam / minggu (± 55 jam)',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= base_url('images/logo-smedaka.png') ?>">
    <title>Kuesioner Tracer Study SMK Pemuda Krian <?= esc($tahunSurvei) ?></title>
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
        .step-tabs { display: flex; flex-wrap: nowrap; border: 1px solid #cbd5e1; border-radius: .5rem; overflow: hidden; background: #fff; box-shadow: 0 2px 8px rgba(15,23,42,.04); }
        .step-tab {
            flex: 1; padding: .7rem .35rem; text-align: center; font-size: clamp(.7rem, 1.8vw, .84rem); font-weight: 700;
            color: #13306b; background: #fff; border: 0; border-right: 1px solid #cbd5e1; cursor: pointer;
            transition: all .15s ease;
        }
        .step-tab:last-child { border-right: 0; }
        .step-tab.active { background: #13306b; color: #fff; border-bottom: 3px solid #eab308; }
        .step-tab:hover:not(.active) { background: #f1f5f9; }

        .banner-dark { background: #141c2f; color: #fff; padding: .7rem 1rem; border-radius: .45rem; font-weight: 700; font-size: .85rem; letter-spacing: .03em; border-left: 4px solid #eab308; }
        .panel-blue { border: 1px solid #dbe3ee; border-radius: .55rem; background: #fff; overflow: hidden; box-shadow: 0 4px 14px rgba(15,23,42,.04); }
        .panel-blue-header { background: #13306b; color: #fff; padding: .7rem 1rem; font-weight: 700; font-size: .9rem; }
        .q-item { padding: .9rem 0; border-bottom: 1px solid #eef2f6; }
        .q-item:last-child { border-bottom: 0; padding-bottom: 0; }
        .q-title { font-weight: 600; font-size: .92rem; color: #1e293b; margin-bottom: .35rem; }
        .q-hint { font-size: .8rem; color: #64748b; margin-bottom: .45rem; }
        .form-control[readonly] { background: #f1f5f9; }
        .btn-navy { background: #13306b; color: #fff; font-weight: 700; border: 0; }
        .btn-navy:hover { background: #0f2557; color: #fff; }
    </style>
</head>
<body class="d-flex flex-column">

<?= view('tracer/_header_sekolah', [
    'tahunSurvei' => $tahunSurvei,
    'maxWidth'    => '1000px',
    'rightText'   => $isSiswa ? 'Siswa Aktif' : 'Alumni SMK',
    'showLogout'  => true,
]) ?>

<main class="container-fluid px-3 px-md-4 px-lg-5 py-3 py-md-4">
    <!-- Progress Bar Dinamis -->
    <div class="d-flex justify-content-between align-items-center small mb-1">
        <span class="fw-semibold text-secondary" id="progressLabel">Langkah 1 dari 3: Data <?= $isSiswa ? 'Siswa' : 'Lulusan' ?></span>
        <span class="fw-bold" style="color:#13306b;" id="progressPercent">33%</span>
    </div>
    <div class="progress mb-3" style="height: 7px;">
        <div class="progress-bar" id="progressBar" role="progressbar" style="width: 33%; background-color:#13306b;" aria-valuenow="33" aria-valuemin="0" aria-valuemax="100"></div>
    </div>

    <!-- 3 Step Header Tabs -->
    <div class="step-tabs mb-3" role="tablist">
        <button type="button" class="step-tab active" data-step="1">STEP 1 - DATA <?= $isSiswa ? 'SISWA' : 'LULUSAN' ?></button>
        <button type="button" class="step-tab" data-step="2">STEP 2 - DETAIL AKTIVITAS</button>
        <button type="button" class="step-tab" data-step="3">STEP 3 - UMPAN BALIK</button>
    </div>

    <?php if (session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger small shadow-sm" role="alert">
            <div class="fw-bold"><i class="bi bi-exclamation-octagon-fill me-1"></i> <?= esc(session()->getFlashdata('error')) ?></div>
            <?php if (! empty($errors)) : ?>
                <ul class="mb-0 mt-2 ps-3">
                    <?php foreach ($errors as $err) : ?><li><?= esc($err) ?></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <form action="<?= site_url('simpan-kuesioner') ?>" method="post" id="formTracer" novalidate>
        <?= csrf_field() ?>

        <!-- =============================================================== -->
        <!-- STEP 1: DATA LULUSAN & AKTIVITAS UTAMA                          -->
        <!-- =============================================================== -->
        <div class="step-pane" id="step-1">
            <div class="banner-dark mb-3">
                DAPODIK <?= $isSiswa ? 'SISWA' : 'ALUMNI' ?> - DATA UMUM (<?= esc($tahunSurvei) ?>)
            </div>

            <!-- Identitas Pokok -->
            <div class="panel-blue mb-3">
                <div class="panel-blue-header">IDENTITAS <?= $isSiswa ? 'SISWA' : 'LULUSAN' ?></div>
                <div class="p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">NISN</label>
                            <?php if ($isNew) : ?>
                                <input type="text" class="form-control" name="nisn" inputmode="numeric" maxlength="10"
                                       placeholder="Opsional, isi 10 digit jika ingat" value="<?= esc(old('nisn')) ?>">
                            <?php else : ?>
                                <input type="text" class="form-control" value="<?= esc($nisnTampil !== '' ? $nisnTampil : '-') ?>" readonly>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">NIK <?= $kunciNik ? '' : '<span class="text-muted fw-normal">(opsional)</span>' ?></label>
                            <?php if ($kunciNik) : ?>
                                <input type="text" class="form-control" value="<?= esc($auth['nik']) ?>" readonly>
                            <?php else : ?>
                                <input type="text" class="form-control" name="nik" inputmode="numeric" maxlength="16"
                                       placeholder="16 digit NIK" value="<?= esc(old('nik', $responden['nik'] ?? '')) ?>">
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nama_lengkap" maxlength="150" required
                                   placeholder="Nama sesuai ijazah" value="<?= esc(old('nama_lengkap', $responden['nama_lengkap'])) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Jenis Kelamin <span class="text-danger">*</span></label>
                            <?php $jk = old('jenis_kelamin', $responden['jenis_kelamin']); ?>
                            <select class="form-select" name="jenis_kelamin" required>
                                <option value="">-- Pilih --</option>
                                <option value="L" <?= $jk === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                                <option value="P" <?= $jk === 'P' ? 'selected' : '' ?>>Perempuan</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Tanggal Lahir</label>
                            <input type="text" class="form-control" value="<?= esc($tglLahirTampil) ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Kompetensi Keahlian / Jurusan <span class="text-danger">*</span></label>
                            <?php $idJur = (string) old('id_jurusan', (string) $responden['id_jurusan']); ?>
                            <select class="form-select" name="id_jurusan" required>
                                <option value="">-- Pilih Jurusan --</option>
                                <?php foreach ($jurusan as $j) : ?>
                                    <option value="<?= esc($j['id']) ?>" <?= $idJur === (string) $j['id'] ? 'selected' : '' ?>>
                                        <?= esc($j['nama_jurusan']) ?> (<?= esc($j['kode_jurusan']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small"><?= $isSiswa ? 'Target Tahun Lulus' : 'Tahun Lulus' ?> <span class="text-danger">*</span></label>
                            <?php if ($kunciTahun) : ?>
                                <input type="text" class="form-control" value="<?= esc($responden['tahun_lulus']) ?>" readonly>
                            <?php else : ?>
                                <?php $th = (string) old('tahun_lulus', (string) $responden['tahun_lulus']); ?>
                                <select class="form-select" name="tahun_lulus" required>
                                    <option value="">-- Pilih --</option>
                                    <?php foreach ($opsiTahun as $t) : ?>
                                        <option value="<?= $t ?>" <?= $th === (string) $t ? 'selected' : '' ?>><?= $t ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </div>
                        <?php if ($isSiswa) : ?>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small">Kelas / Angkatan</label>
                                <input type="text" class="form-control" name="kelas" maxlength="50"
                                       placeholder="Contoh: XII AK 1 / XII MM 2"
                                       value="<?= esc(old('kelas', $responden['kelas'] ?? '')) ?>">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Update Data Pribadi -->
            <div class="panel-blue mb-3">
                <div class="panel-blue-header">UPDATE DATA PRIBADI</div>
                <div class="p-3 p-md-4">
                    <div class="row g-3">
                        <?php if (! $isSiswa) : ?>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Status Perkawinan <span class="text-danger">*</span></label>
                            <?php $stKawin = old('status_perkawinan', $responden['status_perkawinan'] ?: 'Belum Menikah'); ?>
                            <select class="form-select" name="status_perkawinan" required>
                                <?php foreach (['Belum Menikah', 'Menikah', 'Cerai Hidup', 'Cerai Mati'] as $opt) : ?>
                                    <option value="<?= esc($opt) ?>" <?= $stKawin === $opt ? 'selected' : '' ?>><?= esc($opt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Tempat tinggal sekarang - Negara <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="negara" maxlength="100" required
                                   value="<?= esc(old('negara', $responden['negara'] ?: 'Indonesia')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Tempat tinggal sekarang - Provinsi <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="provinsi" maxlength="100" required
                                   placeholder="Contoh: Prov. Jawa Timur" value="<?= esc(old('provinsi', $responden['provinsi'] ?? '')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Tempat tinggal sekarang - Kab/Kota <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="kabupaten" maxlength="100" required
                                   placeholder="Contoh: Kab. Malang" value="<?= esc(old('kabupaten', $responden['kabupaten'] ?? '')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Email</label>
                            <input type="email" class="form-control" name="email" maxlength="100"
                                   placeholder="contoh: nama.email@gmail.com" value="<?= esc(old('email', $responden['email'] ?? '')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">No. HP/WhatsApp <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="no_wa" inputmode="tel" maxlength="20" required
                                   placeholder="contoh: 081234567890" value="<?= esc(old('no_wa', $responden['no_wa'] ?? '')) ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Aktifitas Lulusan -->
            <div class="panel-blue mb-3">
                <div class="panel-blue-header"><?= esc($teks['judul_status']) ?> <span class="text-warning">*</span></div>
                <div class="p-3 p-md-4">
                    <div class="row g-2">
                        <?php foreach ($teks['opsi_status'] as $val => $label) : ?>
                            <div class="col-md-6">
                                <div class="form-check p-2 px-3 border rounded bg-light-subtle">
                                    <input class="form-check-input status-radio ms-0 me-2" type="radio"
                                           name="status_utama" id="status_<?= esc($val) ?>" value="<?= esc($val) ?>"
                                           <?= ($oldStatus === $val) ? 'checked' : '' ?> required>
                                    <label class="form-check-label fw-semibold small" for="status_<?= esc($val) ?>">
                                        <?= esc($label) ?>
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="d-grid d-sm-flex justify-content-sm-end gap-2">
                <button type="button" class="btn btn-navy px-4 py-2 btn-next" data-next="2">
                    Simpan dan lanjut <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </div>
        </div>

        <!-- =============================================================== -->
        <!-- STEP 2: DETAIL AKTIVITAS                                        -->
        <!-- =============================================================== -->
        <div class="step-pane d-none" id="step-2">

            <?php if ($isSiswa) : ?>
            <!-- FORM SISWA AKTIF A: PEMETAAN RENCANA KERJA -->
            <div class="panel-blue mb-3 d-none" id="blok_siswa_kerja">
                <div class="panel-blue-header">Form 1 - Pemetaan Rencana Kerja Siswa (<?= esc($tahunSurvei) ?>)</div>
                <div class="p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Bidang / Sektor Pekerjaan yang Diminati <span class="text-danger">*</span></label>
                            <?php $oldBidang = old('siswa_bidang_kerja'); ?>
                            <select class="form-select" name="siswa_bidang_kerja" data-required="true">
                                <option value="">-- Pilih Bidang Pekerjaan --</option>
                                <?php foreach (['Manufaktur / Industri', 'Akuntansi / Keuangan / Admin Perkantoran', 'Multimedia / Desain Grafis / IT', 'Retail / Marketing / Penjualan', 'F&B / Kuliner / Perhotelan', 'Logistik / Gudang / Operasional', 'Lainnya'] as $opt) : ?>
                                    <option value="<?= esc($opt) ?>" <?= $oldBidang === $opt ? 'selected' : '' ?>><?= esc($opt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Target Perusahaan / Tempat Kerja yang Diinginkan</label>
                            <input type="text" class="form-control" name="siswa_target_pt" maxlength="150"
                                   placeholder="Contoh: PT Petrokimia Gresik, PT Astra, Polygon, dll."
                                   value="<?= esc(old('siswa_target_pt')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Preferensi Lokasi Kerja <span class="text-danger">*</span></label>
                            <?php $oldLok = old('siswa_lokasi_kerja'); ?>
                            <select class="form-select" name="siswa_lokasi_kerja" data-required="true">
                                <option value="">-- Pilih Lokasi --</option>
                                <?php foreach (['Sekitar Krian / Sidoarjo', 'Surabaya / Gresik / Mojokerto', 'Luar Kota / Luar Provinsi', 'Program Magang Luar Negeri (Jepang/dll)'] as $opt) : ?>
                                    <option value="<?= esc($opt) ?>" <?= $oldLok === $opt ? 'selected' : '' ?>><?= esc($opt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Kesediaan Disalurkan BKK Sekolah? <span class="text-danger">*</span></label>
                            <?php $oldSiap = old('siswa_siap_bkk'); ?>
                            <div class="mt-1">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="siswa_siap_bkk" id="siap_ya" value="Ya" <?= $oldSiap === 'Ya' ? 'checked' : '' ?> data-required="true">
                                    <label class="form-check-label small" for="siap_ya">Ya, bersedia dihubungi BKK jika ada lowongan sesuai minat</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="siswa_siap_bkk" id="siap_tidak" value="Tidak" <?= $oldSiap === 'Tidak' ? 'checked' : '' ?> data-required="true">
                                    <label class="form-check-label small" for="siap_tidak">Mencari mandiri</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Kesiapan Berkas Lamaran Saat Ini <span class="text-muted fw-normal">(opsional)</span></label>
                            <?php $oldBerkas = (array) old('siswa_berkas', []); ?>
                            <div class="d-flex flex-wrap gap-3">
                                <?php foreach (['CV / Daftar Riwayat Hidup', 'Surat Lamaran Kerja', 'Sertifikat PKL / Kompetensi'] as $i => $b) : ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="siswa_berkas[]" id="berkas_<?= $i ?>"
                                               value="<?= esc($b) ?>" <?= in_array($b, $oldBerkas, true) ? 'checked' : '' ?>>
                                        <label class="form-check-label small" for="berkas_<?= $i ?>"><?= esc($b) ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FORM SISWA AKTIF B: PEMETAAN RENCANA KULIAH -->
            <div class="panel-blue mb-3 d-none" id="blok_siswa_kuliah">
                <div class="panel-blue-header">Form 2 - Pemetaan Rencana Studi Lanjut / Kuliah (<?= esc($tahunSurvei) ?>)</div>
                <div class="p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Target Jenis Kampus <span class="text-danger">*</span></label>
                            <?php $oldJK = old('siswa_jenis_kampus'); ?>
                            <select class="form-select" name="siswa_jenis_kampus" data-required="true">
                                <option value="">-- Pilih Jenis Kampus --</option>
                                <?php foreach (['PTN / Politeknik Negeri', 'PTS (Swasta)', 'Sekolah Kedinasan', 'Masih Mempertimbangkan'] as $opt) : ?>
                                    <option value="<?= esc($opt) ?>" <?= $oldJK === $opt ? 'selected' : '' ?>><?= esc($opt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Nama Kampus Tujuan</label>
                            <input type="text" class="form-control" name="siswa_nama_kampus" maxlength="150"
                                   placeholder="Contoh: PENS, ITS, Unesa, Polinema, UMSIDA, dll."
                                   value="<?= esc(old('siswa_nama_kampus')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Jurusan / Program Studi Tujuan <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="siswa_prodi" maxlength="100"
                                   placeholder="Contoh: Akuntansi, Desain Komunikasi Visual, Manajemen"
                                   value="<?= esc(old('siswa_prodi')) ?>" data-required="true">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Kesesuaian dengan Jurusan SMK <span class="text-danger">*</span></label>
                            <?php $oldSK = old('siswa_selaras_kuliah'); ?>
                            <select class="form-select" name="siswa_selaras_kuliah" data-required="true">
                                <option value="">-- Pilih --</option>
                                <option value="Linear (Sesuai Jurusan SMK)" <?= $oldSK === 'Linear (Sesuai Jurusan SMK)' ? 'selected' : '' ?>>Linear (Sesuai Jurusan SMK)</option>
                                <option value="Lintas Jurusan" <?= $oldSK === 'Lintas Jurusan' ? 'selected' : '' ?>>Lintas Jurusan</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Rencana Jalur / Biaya Kuliah <span class="text-danger">*</span></label>
                            <?php $oldJB = old('siswa_jalur_biaya'); ?>
                            <select class="form-select" name="siswa_jalur_biaya" data-required="true">
                                <option value="">-- Pilih --</option>
                                <?php foreach (['SNBP / SNBT', 'Jalur Mandiri', 'Beasiswa / KIP-Kuliah', 'Biaya Sendiri / Sambil Kerja'] as $opt) : ?>
                                    <option value="<?= esc($opt) ?>" <?= $oldJB === $opt ? 'selected' : '' ?>><?= esc($opt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FORM SISWA AKTIF C: PEMETAAN RENCANA WIRAUSAHA -->
            <div class="panel-blue mb-3 d-none" id="blok_siswa_wirausaha">
                <div class="panel-blue-header">Form 3 - Pemetaan Rencana Wirausaha (<?= esc($tahunSurvei) ?>)</div>
                <div class="p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Bidang Usaha yang Diminati <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="siswa_bidang_usaha" maxlength="100"
                                   placeholder="Contoh: Kuliner, Jasa Desain/Foto, Toko Online, Akuntansi Jasa"
                                   value="<?= esc(old('siswa_bidang_usaha')) ?>" data-required="true">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Rencana Nama / Konsep Usaha</label>
                            <input type="text" class="form-control" name="siswa_nama_usaha" maxlength="150"
                                   placeholder="Tuliskan rencana nama atau gambaran usaha"
                                   value="<?= esc(old('siswa_nama_usaha')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Status Usaha Saat Ini <span class="text-danger">*</span></label>
                            <?php $oldSU = old('siswa_status_usaha'); ?>
                            <select class="form-select" name="siswa_status_usaha" data-required="true">
                                <option value="">-- Pilih --</option>
                                <option value="Sudah mulai dirintis" <?= $oldSU === 'Sudah mulai dirintis' ? 'selected' : '' ?>>Sudah mulai dirintis</option>
                                <option value="Baru rencana" <?= $oldSU === 'Baru rencana' ? 'selected' : '' ?>>Baru rencana</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            <?php else : ?>
            <!-- BLOK BEKERJA (16 Pertanyaan Resmi Kemendikdasmen) -->
            <div class="panel-blue mb-3 d-none" id="blok_bekerja">
                <div class="panel-blue-header">
                    Form 1 - Lulusan Bekerja (<?= esc($tahunSurvei) ?>)
                </div>
                <div class="p-3 p-md-4">

                    <!-- 1 -->
                    <div class="q-item">
                        <div class="q-title">1. Apakah Anda telah bekerja sebelum lulus SMK? <span class="text-danger">*</span></div>
                        <?php $oldSebelum = old('bekerja_sebelum_lulus'); ?>
                        <?php foreach (['Ya', 'Tidak'] as $opt) : ?>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="bekerja_sebelum_lulus" id="bsl_<?= $opt ?>"
                                       value="<?= $opt ?>" <?= ($oldSebelum === $opt) ? 'checked' : '' ?> data-required="true">
                                <label class="form-check-label small" for="bsl_<?= $opt ?>"><?= $opt ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- 2 -->
                    <div class="q-item">
                        <div class="q-title">2. Kapan Anda mendapatkan pekerjaan yang pertama kali setelah lulus SMK? <span class="text-danger">*</span></div>
                        <div class="q-hint">Pilih bulan dan tahun mulai bekerja.</div>
                        <input type="month" class="form-control" style="max-width: 240px;" name="bulan_tahun_kerja"
                               value="<?= esc(old('bulan_tahun_kerja')) ?>" data-required="true">
                    </div>

                    <!-- 3 -->
                    <div class="q-item">
                        <div class="q-title">3. Dimana lokasi tempat Anda bekerja? <span class="text-danger">*</span></div>
                        <?php $oldLokasi = old('lokasi_kerja'); ?>
                        <?php foreach (['Dalam Negeri', 'Luar Negeri'] as $i => $opt) : ?>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="lokasi_kerja" id="lok_<?= $i ?>"
                                       value="<?= $opt ?>" <?= ($oldLokasi === $opt) ? 'checked' : '' ?> data-required="true">
                                <label class="form-check-label small" for="lok_<?= $i ?>"><?= $opt ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- 4 -->
                    <div class="q-item">
                        <div class="q-title">4. Apa nama pekerjaan/jabatan/posisi Anda di tempat kerja saat ini? <span class="text-danger">*</span></div>
                        <div class="q-hint">Pilih posisi yang paling sesuai, atau pilih "Lainnya" untuk menuliskan secara spesifik.</div>
                        <?php $oldJabatan = old('jabatan'); ?>
                        <select class="form-select" id="select_jabatan" name="jabatan" data-required="true">
                            <option value="">-- Pilih Pekerjaan / Jabatan --</option>
                            <?php foreach ($opsiJabatan as $opt) : ?>
                                <option value="<?= esc($opt) ?>" <?= ($oldJabatan === $opt) ? 'selected' : '' ?>><?= esc($opt) ?></option>
                            <?php endforeach; ?>
                            <option value="Lainnya" <?= ($oldJabatan === 'Lainnya') ? 'selected' : '' ?>>Lainnya (tuliskan)...</option>
                        </select>
                        <input type="text" class="form-control mt-2 <?= ($oldJabatan === 'Lainnya') ? '' : 'd-none' ?>"
                               id="jabatan_lainnya" name="jabatan_lainnya" maxlength="100"
                               placeholder="Tuliskan nama pekerjaan/jabatan Anda" value="<?= esc(old('jabatan_lainnya')) ?>">
                    </div>

                    <!-- 5 -->
                    <div class="q-item">
                        <div class="q-title">5. Apa nama tempat Anda bekerja? <span class="text-danger">*</span></div>
                        <div class="q-hint">Contoh: PT ABCDEF atau CV KLMN.</div>
                        <input type="text" class="form-control" name="nama_perusahaan" maxlength="150"
                               placeholder="Tuliskan nama perusahaan/instansi" value="<?= esc(old('nama_perusahaan')) ?>" data-required="true">
                    </div>

                    <!-- 6 -->
                    <div class="q-item">
                        <div class="q-title">6. Nama atasan langsung di tempat bekerja</div>
                        <div class="q-hint">
                            Keterangan: Mohon mengisi dengan nama lengkap untuk keperluan penilaian lulusan SMK oleh atasan.
                            Identitas atasan Anda akan dijaga kerahasiaannya &amp; hanya digunakan untuk kepentingan Tracer Study.
                        </div>
                        <input type="text" class="form-control" name="nama_atasan" maxlength="150"
                               placeholder="Nama lengkap atasan langsung (opsional)" value="<?= esc(old('nama_atasan')) ?>">
                    </div>

                    <!-- 7 -->
                    <div class="q-item">
                        <div class="q-title">7. Jabatan/Posisi atasan langsung</div>
                        <div class="q-hint">Contoh: Supervisor, Manajer, Kepala Bagian, dll.</div>
                        <input type="text" class="form-control" name="jabatan_atasan" maxlength="100"
                               placeholder="Jabatan atasan langsung (opsional)" value="<?= esc(old('jabatan_atasan')) ?>">
                    </div>

                    <!-- 8 -->
                    <div class="q-item">
                        <div class="q-title">8. Email/nomor kontak atasan langsung (tidak wajib)</div>
                        <div class="q-hint">Contoh: 081xxxxxxx atau email@perusahaan.com</div>
                        <input type="text" class="form-control" name="kontak_atasan" maxlength="100"
                               placeholder="Email atau nomor kontak atasan (opsional)" value="<?= esc(old('kontak_atasan')) ?>">
                    </div>

                    <!-- 9 -->
                    <div class="q-item">
                        <div class="q-title">9. Apa jenis instansi/lembaga/perusahaan/tempat Anda bekerja? <span class="text-danger">*</span></div>
                        <?php $oldInstansi = old('jenis_instansi'); ?>
                        <?php foreach ($opsiJenisInstansi as $i => $opt) : ?>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="jenis_instansi" id="inst_<?= $i ?>"
                                       value="<?= esc($opt) ?>" <?= ($oldInstansi === $opt) ? 'checked' : '' ?> data-required="true">
                                <label class="form-check-label small" for="inst_<?= $i ?>"><?= esc($opt) ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- 10 -->
                    <div class="q-item">
                        <div class="q-title">10. Berapa rata-rata jam kerja Anda per minggu? <span class="text-danger">*</span></div>
                        <?php $oldJam = (string) old('jam_kerja_minggu', ''); ?>
                        <select class="form-select" style="max-width: 340px;" id="select_jam_kerja" name="jam_kerja_minggu" data-required="true">
                            <option value="">-- Pilih Rata-rata Jam Kerja --</option>
                            <?php foreach ($opsiJamKerja as $val => $lbl) : ?>
                                <option value="<?= esc($val) ?>" <?= ($oldJam === (string) $val) ? 'selected' : '' ?>><?= esc($lbl) ?></option>
                            <?php endforeach; ?>
                            <option value="Lainnya" <?= ($oldJam === 'Lainnya') ? 'selected' : '' ?>>Lainnya (isi jumlah jam)...</option>
                        </select>
                        <div class="input-group mt-2 <?= ($oldJam === 'Lainnya') ? '' : 'd-none' ?>" id="wrap_jam_lainnya" style="max-width: 240px;">
                            <input type="number" class="form-control" id="jam_kerja_lainnya" name="jam_kerja_lainnya" min="1" max="168"
                                   placeholder="40" value="<?= esc(old('jam_kerja_lainnya')) ?>">
                            <span class="input-group-text small">jam / minggu</span>
                        </div>
                    </div>

                    <!-- 11 -->
                    <div class="q-item">
                        <div class="q-title">11. Berapa gaji/upah Anda dalam sebulan (dalam rupiah)? <span class="text-danger">*</span></div>
                        <div class="q-hint">(Gaji/upah juga termasuk fasilitas/uang yang dibayarkan dalam tempat kerja)</div>
                        <?php $oldGaji = old('rentang_gaji'); ?>
                        <?php foreach (['Lebih dari 1,2 UMP', 'Kurang dari atau sama dengan 1,2 UMP'] as $i => $opt) : ?>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="rentang_gaji" id="gaji_<?= $i ?>"
                                       value="<?= esc($opt) ?>" <?= ($oldGaji === $opt) ? 'checked' : '' ?> data-required="true">
                                <label class="form-check-label small" for="gaji_<?= $i ?>"><?= esc($opt) ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- 12 -->
                    <div class="q-item">
                        <div class="q-title">12. Berapa kali Anda ganti pekerjaan sejak Anda lulus dari SMK? <span class="text-danger">*</span></div>
                        <?php $oldFrek = old('frekuensi_ganti_kerja'); ?>
                        <?php foreach (['Belum pernah', 'Satu kali', 'Dua kali', 'Tiga kali atau lebih'] as $i => $opt) : ?>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="frekuensi_ganti_kerja" id="frek_<?= $i ?>"
                                       value="<?= esc($opt) ?>" <?= ($oldFrek === $opt) ? 'checked' : '' ?> data-required="true">
                                <label class="form-check-label small" for="frek_<?= $i ?>"><?= esc($opt) ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- 13 -->
                    <div class="q-item">
                        <div class="q-title">13. Darimana Anda mendapatkan informasi pekerjaan pertama kali? <span class="text-danger">*</span></div>
                        <div class="q-hint">Boleh memilih lebih dari satu.</div>
                        <?php foreach ($opsiSumberInfo as $i => $opt) : ?>
                            <div class="form-check">
                                <input class="form-check-input sumber-cb" type="checkbox" name="sumber_info[]"
                                       id="sumber_<?= $i ?>" value="<?= esc($opt) ?>"
                                       <?= in_array($opt, $oldSumberInfo, true) ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="sumber_<?= $i ?>"><?= esc($opt) ?></label>
                            </div>
                        <?php endforeach; ?>
                        <div class="form-check mt-1">
                            <input class="form-check-input sumber-cb" type="checkbox" name="sumber_info[]"
                                   id="sumber_lainnya_cb" value="Lainnya"
                                   <?= in_array('Lainnya', $oldSumberInfo, true) ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="sumber_lainnya_cb">Lainnya, tuliskan ...</label>
                        </div>
                        <input type="text" class="form-control form-control-sm mt-2 <?= in_array('Lainnya', $oldSumberInfo, true) ? '' : 'd-none' ?>"
                               id="sumber_info_lainnya" name="sumber_info_lainnya" maxlength="150"
                               placeholder="Tuliskan sumber informasi lainnya" value="<?= esc(old('sumber_info_lainnya')) ?>">
                    </div>

                    <!-- 14 -->
                    <div class="q-item">
                        <div class="q-title">14. Bagaimana kesesuaian pekerjaan Anda sekarang dengan program/kompetensi keahlian Anda di SMK? <span class="text-danger">*</span></div>
                        <?php $oldSelaras = old('keselarasan_kerja'); ?>
                        <?php foreach (['Tidak sesuai', 'Sesuai'] as $i => $opt) : ?>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="keselarasan_kerja" id="sel_<?= $i ?>"
                                       value="<?= esc($opt) ?>" <?= ($oldSelaras === $opt) ? 'checked' : '' ?> data-required="true">
                                <label class="form-check-label small" for="sel_<?= $i ?>"><?= esc($opt) ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- 15 -->
                    <div class="q-item">
                        <div class="q-title">15. Apakah keahlian yang Anda peroleh/pelajari di SMK dibutuhkan untuk pekerjaan Anda saat ini? <span class="text-danger">*</span></div>
                        <?php $oldButuh = old('kebutuhan_keahlian'); ?>
                        <?php foreach (['Tidak dibutuhkan', 'Kurang dibutuhkan', 'Sangat dibutuhkan'] as $i => $opt) : ?>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="kebutuhan_keahlian" id="bth_<?= $i ?>"
                                       value="<?= esc($opt) ?>" <?= ($oldButuh === $opt) ? 'checked' : '' ?> data-required="true">
                                <label class="form-check-label small" for="bth_<?= $i ?>"><?= esc($opt) ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- 16 -->
                    <div class="q-item">
                        <div class="q-title">16. Tingkat pendidikan apa yang paling tepat/sesuai untuk pekerjaan Anda saat ini? <span class="text-danger">*</span></div>
                        <?php $oldPend = old('kesesuaian_pendidikan'); ?>
                        <?php foreach ([
                            'Lebih rendah dari SMK (SD/SMP)',
                            'Tingkat yang sama (SMK/Sederajat)',
                            'Lebih tinggi dari SMK (Perguruan Tinggi)',
                        ] as $i => $opt) : ?>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="kesesuaian_pendidikan" id="pend_<?= $i ?>"
                                       value="<?= esc($opt) ?>" <?= ($oldPend === $opt) ? 'checked' : '' ?> data-required="true">
                                <label class="form-check-label small" for="pend_<?= $i ?>"><?= esc($opt) ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>

                </div>
            </div>

            <!-- BLOK KULIAH -->
            <div class="panel-blue mb-3 d-none" id="blok_kuliah">
                <div class="panel-blue-header">
                    Form 2 - Lulusan Melanjutkan Kuliah (<?= esc($tahunSurvei) ?>)
                </div>
                <div class="p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small"><?= $isSiswa ? 'Nama Perguruan Tinggi Tujuan' : 'Nama Perguruan Tinggi / Kampus' ?> <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nama_kampus" maxlength="150"
                                   placeholder="Contoh: Politeknik Negeri Malang" value="<?= esc(old('nama_kampus')) ?>" data-required="true">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small">Status Kampus <span class="text-danger">*</span></label>
                            <?php $oldStK = old('status_kampus'); ?>
                            <select class="form-select" name="status_kampus" data-required="true">
                                <option value="">-- Pilih --</option>
                                <option value="PTN" <?= $oldStK === 'PTN' ? 'selected' : '' ?>>PTN (Negeri)</option>
                                <option value="PTS" <?= $oldStK === 'PTS' ? 'selected' : '' ?>>PTS (Swasta)</option>
                                <option value="Kedinasan" <?= $oldStK === 'Kedinasan' ? 'selected' : '' ?>>Kedinasan</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small">Jenjang <span class="text-danger">*</span></label>
                            <?php $oldJenjang = old('jenjang'); ?>
                            <select class="form-select" name="jenjang" data-required="true">
                                <option value="">-- Pilih --</option>
                                <?php foreach (['D1', 'D2', 'D3', 'D4', 'S1'] as $j) : ?>
                                    <option value="<?= $j ?>" <?= $oldJenjang === $j ? 'selected' : '' ?>><?= $j ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Program Studi <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="program_studi" maxlength="100"
                                   placeholder="Contoh: Teknik Informatika" value="<?= esc(old('program_studi')) ?>" data-required="true">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Jalur Masuk</label>
                            <?php $oldJalur = old('jalur_masuk'); ?>
                            <select class="form-select" name="jalur_masuk">
                                <option value="">-- Pilih --</option>
                                <?php foreach (['SNBP / Jalur Prestasi', 'SNBT / UTBK', 'Jalur Mandiri', 'KIP-Kuliah / Beasiswa', 'PMDK / Vokasi Industri'] as $opt) : ?>
                                    <option value="<?= esc($opt) ?>" <?= $oldJalur === $opt ? 'selected' : '' ?>><?= esc($opt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Keselarasan dengan Jurusan SMK <span class="text-danger">*</span></label>
                            <?php $oldSK = old('keselarasan_kuliah'); ?>
                            <select class="form-select" name="keselarasan_kuliah" data-required="true">
                                <option value="">-- Pilih --</option>
                                <?php foreach (['Sangat Selaras', 'Selaras', 'Kurang Selaras', 'Tidak Selaras'] as $opt) : ?>
                                    <option value="<?= esc($opt) ?>" <?= $oldSK === $opt ? 'selected' : '' ?>><?= esc($opt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- BLOK WIRAUSAHA -->
            <div class="panel-blue mb-3 d-none" id="blok_wirausaha">
                <div class="panel-blue-header">
                    Form 3 - Lulusan Berwirausaha (<?= esc($tahunSurvei) ?>)
                </div>
                <div class="p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Nama Usaha / Brand <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nama_usaha" maxlength="150"
                                   placeholder="Contoh: Berkah Jaya Teknik" value="<?= esc(old('nama_usaha')) ?>" data-required="true">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Bidang Usaha <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="bidang_usaha" maxlength="100"
                                   placeholder="Contoh: Jasa Servis / Kuliner / IT" value="<?= esc(old('bidang_usaha')) ?>" data-required="true">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Status Kepemilikan <span class="text-danger">*</span></label>
                            <?php $oldKep = old('kepemilikan'); ?>
                            <select class="form-select" name="kepemilikan" data-required="true">
                                <option value="">-- Pilih --</option>
                                <?php foreach (['Milik Sendiri', 'Usaha Bersama / Kemitraan', 'Usaha Keluarga'] as $opt) : ?>
                                    <option value="<?= esc($opt) ?>" <?= $oldKep === $opt ? 'selected' : '' ?>><?= esc($opt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Kepemilikan NIB <span class="text-danger">*</span></label>
                            <?php $oldNib = old('punya_nib'); ?>
                            <select class="form-select" name="punya_nib" data-required="true">
                                <option value="">-- Pilih --</option>
                                <option value="Ya" <?= $oldNib === 'Ya' ? 'selected' : '' ?>>Ya</option>
                                <option value="Tidak" <?= $oldNib === 'Tidak' ? 'selected' : '' ?>>Tidak</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Tahun Mulai Usaha</label>
                            <input type="number" class="form-control" name="tahun_mulai" min="2000" max="<?= date('Y') + 5 ?>"
                                   placeholder="<?= date('Y') ?>" value="<?= esc(old('tahun_mulai')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Jumlah Karyawan</label>
                            <input type="number" class="form-control" name="jumlah_karyawan" min="0" value="<?= esc(old('jumlah_karyawan', '0')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Rata-rata Omzet per Bulan</label>
                            <?php $oldOmzet = old('rentang_omzet'); ?>
                            <select class="form-select" name="rentang_omzet">
                                <option value="">-- Pilih --</option>
                                <?php foreach (['< Rp 2.500.000', 'Rp 2.500.000 - Rp 5.000.000', 'Rp 5.000.000 - Rp 15.000.000', '> Rp 15.000.000'] as $opt) : ?>
                                    <option value="<?= esc($opt) ?>" <?= $oldOmzet === $opt ? 'selected' : '' ?>><?= esc($opt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small">Keselarasan dengan Jurusan SMK <span class="text-danger">*</span></label>
                            <?php $oldSU = old('keselarasan_usaha'); ?>
                            <select class="form-select" name="keselarasan_usaha" data-required="true">
                                <option value="">-- Pilih --</option>
                                <?php foreach (['Sangat Selaras', 'Selaras', 'Kurang Selaras', 'Tidak Selaras'] as $opt) : ?>
                                    <option value="<?= esc($opt) ?>" <?= $oldSU === $opt ? 'selected' : '' ?>><?= esc($opt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- BLOK BELUM BEKERJA / BELUM MENENTUKAN RENCANA -->
            <div class="panel-blue mb-3 d-none" id="blok_belum_bekerja">
                <div class="panel-blue-header">
                    <?= $isSiswa ? 'Form 4 - Belum Menentukan Rencana (' . esc($tahunSurvei) . ')' : 'Form 4 - Lulusan Belum Bekerja (' . esc($tahunSurvei) . ')' ?>
                </div>
                <div class="p-3 p-md-4">
                    <?php
                    $opsiAlasanBelum = $isSiswa
                        ? [
                            'Masih bingung memilih antara bekerja, kuliah, atau wirausaha',
                            'Masih menunggu hasil seleksi / informasi lowongan atau kampus',
                            'Belum mengetahui potensi dan minat karir diri sendiri',
                            'Pertimbangan biaya / kondisi keluarga',
                        ]
                        : [
                            'Belum ada panggilan / masih dalam proses seleksi lamaran',
                            'Lowongan yang tersedia belum sesuai dengan jurusan atau keahlian',
                            'Persyaratan pengalaman kerja atau kualifikasi belum terpenuhi',
                            'Lokasi kerja terlalu jauh / kendala transportasi',
                            'Sedang mengikuti pelatihan, kursus, atau persiapan tes (CPNS/BUMN/dll)',
                        ];
                    $oldAlasanBelum = old('alasan_belum', '');
                    ?>

                    <div class="q-item">
                        <div class="q-title">
                            <?= $isSiswa
                                ? 'Mengapa Anda belum menentukan rencana setelah lulus SMK?'
                                : 'Apa alasan utama Anda saat ini belum mendapatkan pekerjaan?' ?>
                            <span class="text-danger">*</span>
                        </div>
                        <div class="q-hint">Pilih salah satu alasan yang paling sesuai, atau pilih "Lainnya" untuk menuliskan sendiri.</div>

                        <?php foreach ($opsiAlasanBelum as $i => $opt) : ?>
                            <div class="form-check">
                                <input class="form-check-input alasan-belum-radio" type="radio"
                                       name="alasan_belum" id="ab_<?= $i ?>" value="<?= esc($opt) ?>"
                                       <?= ($oldAlasanBelum === $opt) ? 'checked' : '' ?> data-required="true">
                                <label class="form-check-label small" for="ab_<?= $i ?>"><?= esc($opt) ?></label>
                            </div>
                        <?php endforeach; ?>

                        <div class="form-check">
                            <input class="form-check-input alasan-belum-radio" type="radio"
                                   name="alasan_belum" id="ab_lainnya" value="Lainnya"
                                   <?= ($oldAlasanBelum === 'Lainnya') ? 'checked' : '' ?> data-required="true">
                            <label class="form-check-label small" for="ab_lainnya">Lainnya (tuliskan alasan sendiri)...</label>
                        </div>

                        <input type="text" class="form-control mt-2 <?= ($oldAlasanBelum === 'Lainnya') ? '' : 'd-none' ?>"
                               id="alasan_belum_lainnya" name="alasan_belum_lainnya" maxlength="200"
                               placeholder="Tuliskan alasan Anda di sini..." value="<?= esc(old('alasan_belum_lainnya')) ?>">
                    </div>

                    <?php if (! $isSiswa) : ?>
                    <div class="q-item">
                        <div class="q-title">Keterangan / Kendala Tambahan <span class="text-muted fw-normal">(opsional)</span></div>
                        <input type="text" class="form-control" name="alasan_belum_detail" maxlength="200"
                               placeholder="Tuliskan kendala atau bidang pekerjaan yang sedang Anda cari..."
                               value="<?= esc(old('alasan_belum_detail')) ?>">
                    </div>
                    <?php endif; ?>

                    <div class="q-item">
                        <div class="form-check p-3 rounded border bg-light">
                            <input class="form-check-input ms-0 me-2" type="checkbox" name="bersedia_dihubungi_bk"
                                   id="cb_bk" value="Ya" <?= old('bersedia_dihubungi_bk', 'Ya') === 'Ya' ? 'checked' : '' ?>>
                            <label class="form-check-label small fw-semibold" for="cb_bk">
                                <?= $isSiswa
                                    ? 'Saya bersedia dihubungi pihak BK / BKK SMK Pemuda Krian untuk bimbingan dan bantuan perencanaan karir.'
                                    : 'Saya bersedia dihubungi pihak BK / BKK SMK Pemuda Krian untuk bantuan informasi dan penyaluran kerja.' ?>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-grid d-sm-flex justify-content-sm-between gap-2">
                <button type="button" class="btn btn-success px-4 py-2 fw-semibold btn-prev" data-prev="1">Kembali</button>
                <button type="button" class="btn btn-navy px-4 py-2 btn-next" data-next="3">Simpan dan lanjut</button>
            </div>
        </div>

        <!-- =============================================================== -->
        <!-- STEP 3: UMPAN BALIK (15 PERTANYAAN OBJEKTIF)                    -->
        <!-- =============================================================== -->
        <div class="step-pane d-none" id="step-3">
            <div class="panel-blue mb-3">
                <div class="panel-blue-header">Umpan Balik</div>
                <div class="p-3 p-md-4">
                    <p class="fw-bold small text-dark mb-3">
                        Tingkat kualitas pendidikan yang Anda dapatkan di SMK dibandingkan dengan kebutuhan di dunia kerja/usaha, terkait hal-hal berikut (1 - 15):
                    </p>

                    <?php $oldUmpan = (array) old('umpan_balik', []); ?>
                    <?php foreach ($aspekUmpan as $no => $labelAspek) : ?>
                        <?php $oldSkor = (string) ($oldUmpan[$no] ?? ''); ?>
                        <div class="q-item">
                            <div class="q-title">(<?= $no ?>) <?= esc($labelAspek) ?> <span class="text-danger">*</span></div>
                            <?php foreach ($skalaUmpan as $skor => $ket) : ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio"
                                           name="umpan_balik[<?= $no ?>]"
                                           id="ub_<?= $no ?>_<?= $skor ?>"
                                           value="<?= $skor ?>"
                                           <?= ($oldSkor === (string) $skor) ? 'checked' : '' ?> required>
                                    <label class="form-check-label small" for="ub_<?= $no ?>_<?= $skor ?>">
                                        <?= esc($ket) ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>

                    <div class="q-item">
                        <div class="q-title">Saran &amp; Masukan untuk Pengembangan SMK Pemuda Krian</div>
                        <textarea class="form-control" name="saran_sekolah" rows="3"
                                  placeholder="Tuliskan saran terkait pembelajaran praktik, PKL, atau layanan BKK..."><?= esc(old('saran_sekolah')) ?></textarea>
                    </div>
                </div>
            </div>

            <div class="d-grid d-sm-flex justify-content-sm-between gap-2">
                <button type="button" class="btn btn-success px-4 py-2 fw-semibold btn-prev" data-prev="2">Kembali</button>
                <button type="submit" class="btn btn-navy px-4 py-2">
                    <i class="bi bi-send-check-fill me-1"></i> Simpan &amp; Selesaikan Survey
                </button>
            </div>
        </div>
    </form>
</main>

<?= view('tracer/_footer_sekolah', ['tahunSurvei' => $tahunSurvei]) ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const stepTabs  = document.querySelectorAll('.step-tab');
    const stepPanes = document.querySelectorAll('.step-pane');
    let currentStep = 1;

    const IS_SISWA = <?= $isSiswa ? 'true' : 'false' ?>;
    const blok = IS_SISWA
        ? {
            bekerja:   document.getElementById('blok_siswa_kerja'),
            kuliah:    document.getElementById('blok_siswa_kuliah'),
            wirausaha: document.getElementById('blok_siswa_wirausaha'),
            belum:     document.getElementById('blok_belum_bekerja'),
        }
        : {
            bekerja:   document.getElementById('blok_bekerja'),
            kuliah:    document.getElementById('blok_kuliah'),
            wirausaha: document.getElementById('blok_wirausaha'),
            belum:     document.getElementById('blok_belum_bekerja'),
        };

    function setBlokState(el, visible) {
        if (!el) return;
        el.classList.toggle('d-none', !visible);
        el.querySelectorAll('input, select, textarea').forEach(function (ctrl) {
            ctrl.disabled = !visible;
            if (ctrl.dataset.required === 'true') {
                ctrl.required = visible;
            }
        });
    }

    function updateActivityBlocks() {
        const checked = document.querySelector('.status-radio:checked');
        const val = checked ? checked.value : '';

        setBlokState(blok.bekerja,   val === 'bekerja' || val === 'bekerja_kuliah');
        setBlokState(blok.kuliah,    val === 'kuliah' || val === 'bekerja_kuliah' || val === 'wirausaha_kuliah');
        setBlokState(blok.wirausaha, val === 'wirausaha' || val === 'wirausaha_kuliah');
        setBlokState(blok.belum,     val === 'belum_bekerja');
    }

    function validateStep(stepNum) {
        const pane = document.getElementById('step-' + stepNum);
        if (!pane) return true;

        // Cek input HTML5 yang aktif pada step ini
        const fields = pane.querySelectorAll('input:not(:disabled), select:not(:disabled), textarea:not(:disabled)');
        for (const field of fields) {
            if (!field.checkValidity()) {
                field.reportValidity();
                return false;
            }
        }

        // Cek khusus checkbox sumber_info[] pada Step 2 jika blok_bekerja Alumni aktif
        if (!IS_SISWA && stepNum === 2 && blok.bekerja && !blok.bekerja.classList.contains('d-none')) {
            const cbs = blok.bekerja.querySelectorAll('.sumber-cb:checked');
            if (cbs.length === 0) {
                alert('Pilih minimal satu sumber informasi pekerjaan pertama kali (Pertanyaan no. 13).');
                return false;
            }
            const lainCb = document.getElementById('sumber_lainnya_cb');
            const lainTxt = document.getElementById('sumber_info_lainnya');
            if (lainCb.checked && lainTxt.value.trim() === '') {
                lainTxt.focus();
                alert('Harap tuliskan sumber informasi pekerjaan lainnya.');
                return false;
            }
        }

        return true;
    }

    function goToStep(stepNum) {
        currentStep = stepNum;
        stepPanes.forEach(p => p.classList.toggle('d-none', p.id !== 'step-' + stepNum));
        stepTabs.forEach(t => t.classList.toggle('active', Number(t.dataset.step) === stepNum));

        const pctMap = { 1: 33, 2: 67, 3: 100 };
        const lblMap = {
            1: 'Langkah 1 dari 3: Data <?= $isSiswa ? 'Siswa' : 'Lulusan' ?>',
            2: 'Langkah 2 dari 3: Detail Aktivitas',
            3: 'Langkah 3 dari 3: Umpan Balik'
        };
        const pct = pctMap[stepNum] || 33;
        const bar = document.getElementById('progressBar');
        const lbl = document.getElementById('progressLabel');
        const txt = document.getElementById('progressPercent');
        if (bar) { bar.style.width = pct + '%'; bar.setAttribute('aria-valuenow', pct); }
        if (lbl) { lbl.textContent = lblMap[stepNum] || ''; }
        if (txt) { txt.textContent = pct + '%'; }

        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    stepTabs.forEach(tab => tab.addEventListener('click', function () {
        const target = Number(this.dataset.step);
        if (target > currentStep) {
            for (let s = currentStep; s < target; s++) {
                if (!validateStep(s)) return;
            }
        }
        goToStep(target);
    }));

    document.querySelectorAll('.btn-next').forEach(btn => btn.addEventListener('click', function () {
        const next = Number(this.dataset.next);
        if (validateStep(currentStep)) {
            goToStep(next);
        }
    }));

    document.querySelectorAll('.btn-prev').forEach(btn => btn.addEventListener('click', function () {
        goToStep(Number(this.dataset.prev));
    }));

    document.querySelectorAll('.status-radio').forEach(r => r.addEventListener('change', updateActivityBlocks));

    // Toggle input teks "Lainnya" pada checkbox sumber informasi pekerjaan
    const lainCb  = document.getElementById('sumber_lainnya_cb');
    const lainTxt = document.getElementById('sumber_info_lainnya');
    if (lainCb && lainTxt) {
        lainCb.addEventListener('change', function () {
            lainTxt.classList.toggle('d-none', !this.checked);
            if (!this.checked) lainTxt.value = '';
        });
    }

    // Toggle input teks "Lainnya" pada Form 4 alasan belum menentukan / belum bekerja
    const txtAlasanLain = document.getElementById('alasan_belum_lainnya');
    function syncAlasanLainnya() {
        if (!txtAlasanLain) return;
        const checked = document.querySelector('.alasan-belum-radio:checked');
        const isLain  = Boolean(checked && checked.value === 'Lainnya' && !checked.disabled);
        txtAlasanLain.classList.toggle('d-none', !isLain);
        txtAlasanLain.required = isLain;
        if (!isLain) txtAlasanLain.value = '';
    }
    document.querySelectorAll('.alasan-belum-radio').forEach(r => r.addEventListener('change', syncAlasanLainnya));

    // Toggle input teks "Lainnya" pada dropdown jabatan (No. 4)
    const selJabatan = document.getElementById('select_jabatan');
    const txtJabatan = document.getElementById('jabatan_lainnya');
    if (selJabatan && txtJabatan) {
        const syncJabatan = () => {
            const isLain = selJabatan.value === 'Lainnya';
            txtJabatan.classList.toggle('d-none', !isLain);
            txtJabatan.required = isLain && !selJabatan.disabled;
            if (!isLain) txtJabatan.value = '';
        };
        selJabatan.addEventListener('change', syncJabatan);
        syncJabatan();
    }

    // Toggle input angka "Lainnya" pada dropdown jam kerja (No. 10)
    const selJam     = document.getElementById('select_jam_kerja');
    const wrapJam    = document.getElementById('wrap_jam_lainnya');
    const txtJam     = document.getElementById('jam_kerja_lainnya');
    if (selJam && wrapJam && txtJam) {
        const syncJam = () => {
            const isLain = selJam.value === 'Lainnya';
            wrapJam.classList.toggle('d-none', !isLain);
            txtJam.required = isLain && !selJam.disabled;
            if (!isLain) txtJam.value = '';
        };
        selJam.addEventListener('change', syncJam);
        syncJam();
    }

    // Jika ada error dari server saat submit, arahkan otomatis ke step pertama yang punya field bermasalah
    updateActivityBlocks();
    syncAlasanLainnya();
    <?php if (! empty($errors)) : ?>
        const firstErrName = <?= json_encode((string) array_key_first($errors)) ?>;
        const errEl = document.querySelector('[name="' + firstErrName + '"], [name="' + firstErrName + '[]"]');
        if (errEl) {
            const errPane = errEl.closest('.step-pane');
            if (errPane) {
                goToStep(Number(errPane.id.replace('step-', '')));
            }
        }
    <?php endif; ?>
});
</script>
</body>
</html>
