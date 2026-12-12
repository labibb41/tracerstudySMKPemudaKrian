<?php
$tahunSurvei = $tahunSurvei ?? (int) date('Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= base_url('images/logo-smedaka.png') ?>">
    <title>Panel Admin BKK - SMK Pemuda Krian</title>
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

<?= view('tracer/_header_sekolah', [
    'tahunSurvei' => $tahunSurvei,
    'maxWidth'    => '1180px',
    'rightText'   => $user['nama_lengkap'],
]) ?>

<main class="container-fluid px-3 px-md-4 px-lg-5 py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h3 class="fw-bold mb-0" style="color:#13306b;">Panel Admin BKK &amp; Rekap Tracer Study</h3>
            <small class="text-muted">Kelola lowongan Bursa Karir serta pantau responden tahun <?= esc($tahunSurvei) ?>.</small>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= site_url('bursa-karir') ?>" class="btn btn-outline-primary btn-sm" target="_blank">
                <i class="bi bi-eye me-1"></i> Lihat Bursa Karir
            </a>
            <button type="button" class="btn btn-navy btn-sm" id="btnTambahLoker">
                <i class="bi bi-plus-lg me-1"></i> Tambah Lowongan
            </button>
            <a href="<?= site_url('admin/logout') ?>" class="btn btn-outline-danger btn-sm">
                <i class="bi bi-box-arrow-right me-1"></i> Logout
            </a>
        </div>
    </div>

    <?php if (session()->getFlashdata('success')) : ?>
        <div class="alert alert-success small py-2"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger small py-2"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <!-- Ringkasan -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3">
                <div class="small text-muted">Lowongan Kerja Aktif</div>
                <div class="h3 fw-800 mb-0" style="color:#13306b;"><?= esc($stats['loker_aktif']) ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3">
                <div class="small text-muted">Responden Mengisi Tracer (<?= esc($tahunSurvei) ?>)</div>
                <div class="h3 fw-800 text-success mb-0"><?= esc($stats['sudah_isi_tracer']) ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3">
                <div class="small text-muted">Total Master Siswa &amp; Alumni</div>
                <div class="h3 fw-800 text-secondary mb-0"><?= esc($stats['total_responden']) ?></div>
            </div>
        </div>
    </div>

    <!-- Tab Kelola Loker & Rekap Tracer -->
    <ul class="nav nav-tabs mb-3" role="tablist">
        <li class="nav-item">
            <button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-loker" type="button">
                <i class="bi bi-briefcase me-1"></i> Kelola Lowongan Kerja (<?= count($lowongan) ?>)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-semibold" id="btnTabRekap" data-bs-toggle="tab" data-bs-target="#tab-rekap" type="button">
                <i class="bi bi-people me-1"></i> Rekap Pengisian Tracer (<?= count($rekapTracer) ?>)
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <!-- Tab 1: Loker -->
        <div class="tab-pane fade show active" id="tab-loker">
            <div class="mb-2">
                <input type="text" class="form-control form-control-sm" id="cariAdminLoker"
                       placeholder="Cari cepat lowongan (posisi, perusahaan, lokasi, jurusan)...">
            </div>
            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small" id="tabelAdminLoker">
                        <thead class="table-light">
                            <tr>
                                <th>Poster</th>
                                <th>Posisi &amp; Perusahaan</th>
                                <th>Lokasi &amp; Jurusan</th>
                                <th>Kontak / Link</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lowongan as $row) : ?>
                                <tr>
                                    <td style="width:70px;">
                                        <?php if (! empty($row['poster_gambar'])) : ?>
                                            <img src="<?= base_url($row['poster_gambar']) ?>" alt="Poster" class="rounded" style="width:54px;height:54px;object-fit:cover;">
                                        <?php else : ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="fw-bold"><?= esc($row['judul_posisi']) ?></div>
                                        <div class="text-muted"><?= esc($row['nama_perusahaan']) ?></div>
                                    </td>
                                    <td>
                                        <div><?= esc($row['lokasi']) ?></div>
                                        <span class="badge text-bg-light border text-dark"><?= esc($row['kategori_jurusan']) ?></span>
                                    </td>
                                    <td>
                                        <?php if (! empty($row['kontak_wa'])) : ?><div>WA: <?= esc($row['kontak_wa']) ?></div><?php endif; ?>
                                        <?php if (! empty($row['link_lamar'])) : ?><div class="text-truncate" style="max-width:180px;">Link: <?= esc($row['link_lamar']) ?></div><?php endif; ?>
                                        <?php if (! empty($row['email_lamar'])) : ?><div>Email: <?= esc($row['email_lamar']) ?></div><?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $row['status'] === 'aktif' ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                            <?= esc(strtoupper($row['status'])) ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex flex-wrap justify-content-end gap-1">
                                            <button type="button" class="btn btn-outline-primary btn-sm btn-edit"
                                                    data-row="<?= esc(json_encode($row)) ?>">Edit</button>
                                            <form action="<?= site_url('admin/bursa-karir/status/' . $row['id']) ?>" method="post" class="d-inline">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline-warning btn-sm">
                                                    <?= $row['status'] === 'aktif' ? 'Tutup' : 'Aktifkan' ?>
                                                </button>
                                            </form>
                                            <?php if ($user['role'] === 'admin_bkk') : ?>
                                                <form action="<?= site_url('admin/bursa-karir/hapus/' . $row['id']) ?>" method="post" class="d-inline"
                                                      onsubmit="return confirm('Hapus lowongan ini?')">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tab 2: Rekap Tracer -->
        <div class="tab-pane fade" id="tab-rekap">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="btn-group btn-group-sm" role="group" id="rekapKatFilter">
                    <button type="button" class="btn btn-navy active" data-kat="">Semua</button>
                    <button type="button" class="btn btn-outline-secondary" data-kat="alumni">Alumni</button>
                    <button type="button" class="btn btn-outline-secondary" data-kat="siswa_aktif">Siswa Aktif</button>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2 ms-auto">
                    <input type="text" class="form-control form-control-sm" style="width:220px;" id="cariAdminRekap"
                           placeholder="Cari nama, NISN, jurusan...">

                    <?php if (! empty($syncCfg['webhook_url'])) : ?>
                        <form action="<?= site_url('admin/sync/push-all') ?>" method="post" class="d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-primary btn-sm fw-semibold" title="Kirim semua data rekap yang ada di web ke Google Spreadsheet">
                                <i class="bi bi-cloud-upload me-1"></i> Kirim ke Sheets
                            </button>
                        </form>
                        <form action="<?= site_url('admin/sync/pull') ?>" method="post" class="d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-success btn-sm fw-semibold" title="Tarik perubahan manual dari Google Spreadsheet">
                                <i class="bi bi-arrow-repeat me-1"></i> Update dari Sheets
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if (! empty($syncCfg['spreadsheet_url'])) : ?>
                        <a href="<?= esc($syncCfg['spreadsheet_url']) ?>" target="_blank" rel="noopener"
                           class="btn btn-success btn-sm fw-semibold">
                            <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i> Lihat di Spreadsheet
                        </a>
                    <?php endif; ?>

                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="bi bi-download me-1"></i> CSV
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?= site_url('admin/sync/export/alumni') ?>">Export Rekap Alumni</a></li>
                            <li><a class="dropdown-item" href="<?= site_url('admin/sync/export/siswa') ?>">Export Rekap Siswa</a></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small" id="tabelAdminRekap">
                        <thead class="table-light">
                            <tr>
                                <th>NISN / Kunci</th>
                                <th>Nama Lengkap</th>
                                <th>Kategori &amp; Jurusan</th>
                                <th>Tahun / Kelas</th>
                                <th>Status / Rencana</th>
                                <th>Rincian Aktivitas / Rencana</th>
                                <th>Umpan Balik (Tahap 3)</th>
                                <th>No. WA</th>
                                <th class="text-end">Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($rekapTracer === []) : ?>
                                <tr><td colspan="9" class="text-center text-muted py-4">Belum ada responden yang mengisi tahun <?= esc($tahunSurvei) ?>.</td></tr>
                            <?php else : ?>
                                <?php foreach ($rekapTracer as $r) : ?>
                                    <?php $dl = $r['detail_lengkap'] ?? []; ?>
                                    <tr data-kategori="<?= esc($r['kategori']) ?>">
                                        <td><?= esc($r['nisn']) ?></td>
                                        <td class="fw-semibold">
                                            <div><?= esc($r['nama_lengkap']) ?></div>
                                            <small class="text-muted fw-normal"><?= esc($r['created_at']) ?></small>
                                        </td>
                                        <td>
                                            <span class="badge <?= $r['kategori'] === 'siswa_aktif' ? 'text-bg-primary' : 'text-bg-success' ?>">
                                                <?= $r['kategori'] === 'siswa_aktif' ? 'Siswa Aktif' : 'Alumni' ?>
                                            </span>
                                            <div class="text-muted"><?= esc($r['nama_jurusan'] ?? '-') ?></div>
                                        </td>
                                        <td><?= esc($r['kategori'] === 'siswa_aktif' ? ($r['kelas'] ?: 'XII (' . $r['tahun_lulus'] . ')') : $r['tahun_lulus']) ?></td>
                                        <td><span class="badge text-bg-dark"><?= esc($r['status_utama']) ?></span></td>
                                        <td style="min-width:250px;">
                                            <?php if (! empty($dl['bekerja'])) : ?>
                                                <div class="mb-1">
                                                    <span class="badge text-bg-primary">Bekerja</span>
                                                    <strong><?= esc($dl['bekerja']['nama_perusahaan']) ?></strong> &bull;
                                                    <?= esc($dl['bekerja']['jabatan']) ?>
                                                    <span class="text-muted">(<?= esc($dl['bekerja']['keselarasan_jurusan']) ?>)</span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (! empty($dl['kuliah'])) : ?>
                                                <div class="mb-1">
                                                    <span class="badge text-bg-info text-dark">Kuliah</span>
                                                    <strong><?= esc($dl['kuliah']['nama_kampus']) ?></strong> &bull;
                                                    <?= esc($dl['kuliah']['jenjang'] . ' ' . $dl['kuliah']['program_studi']) ?>
                                                    <span class="text-muted">(<?= esc($dl['kuliah']['keselarasan_jurusan']) ?>)</span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (! empty($dl['wirausaha'])) : ?>
                                                <div class="mb-1">
                                                    <span class="badge text-bg-success">Wirausaha</span>
                                                    <strong><?= esc($dl['wirausaha']['nama_usaha']) ?></strong> &bull;
                                                    <?= esc($dl['wirausaha']['bidang_usaha']) ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (! empty($dl['rencana_siswa'])) : ?>
                                                <?php $rs = $dl['rencana_siswa']; ?>
                                                <?php if (! empty($rs['bidang_kerja_minat'])) : ?>
                                                    <div class="mb-1"><span class="badge text-bg-primary">Rencana Kerja</span> <?= esc($rs['bidang_kerja_minat']) ?><?= ! empty($rs['target_perusahaan']) ? ' (' . esc($rs['target_perusahaan']) . ')' : '' ?></div>
                                                <?php endif; ?>
                                                <?php if (! empty($rs['target_prodi'])) : ?>
                                                    <div class="mb-1"><span class="badge text-bg-info text-dark">Rencana Kuliah</span> <?= esc($rs['target_nama_kampus'] ?: $rs['target_jenis_kampus']) ?> &bull; <?= esc($rs['target_prodi']) ?></div>
                                                <?php endif; ?>
                                                <?php if (! empty($rs['bidang_usaha_minat'])) : ?>
                                                    <div class="mb-1"><span class="badge text-bg-success">Rencana Usaha</span> <?= esc($rs['bidang_usaha_minat']) ?></div>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            <?php if ($r['status_utama'] === 'belum_bekerja') : ?>
                                                <div class="text-muted"><?= esc($r['alasan_belum'] ?: 'Belum ada alasan') ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td style="min-width:170px;">
                                            <?php if (($dl['rata_umpan'] ?? null) !== null) : ?>
                                                <span class="badge text-bg-warning text-dark">Rata-rata: <?= esc($dl['rata_umpan']) ?> / 4</span>
                                            <?php else : ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                            <?php if (! empty($dl['saran_sekolah'])) : ?>
                                                <div class="text-muted text-truncate mt-1" style="max-width:190px;" title="<?= esc($dl['saran_sekolah']) ?>">
                                                    "<?= esc($dl['saran_sekolah']) ?>"
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= esc($r['no_wa'] ?? '-') ?></td>
                                        <td class="text-end">
                                            <button type="button" class="btn btn-outline-primary btn-sm btn-detail-rekap"
                                                    data-rekap="<?= esc(json_encode($r)) ?>">
                                                <i class="bi bi-eye"></i> Detail
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Modal Tambah / Edit Loker -->
<div class="modal fade" id="modalLoker" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="<?= site_url('admin/bursa-karir/simpan') ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="f_id" value="0">
                <div class="modal-header text-white" style="background:#13306b;">
                    <h5 class="modal-title fw-bold" id="modalLokerTitle">Tambah Lowongan Kerja</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Judul Posisi *</label>
                            <input type="text" class="form-control" name="judul_posisi" id="f_judul" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nama Perusahaan *</label>
                            <input type="text" class="form-control" name="nama_perusahaan" id="f_perusahaan" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Lokasi Penempatan *</label>
                            <input type="text" class="form-control" name="lokasi" id="f_lokasi" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Kategori Jurusan *</label>
                            <select class="form-select" name="kategori_jurusan" id="f_jurusan" required>
                                <option value="Semua Jurusan">Semua Jurusan</option>
                                <?php foreach ($jurusan as $j) : ?>
                                    <option value="<?= esc($j['nama_jurusan']) ?>"><?= esc($j['nama_jurusan']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Pendidikan Minimal</label>
                            <select class="form-select" name="pendidikan_min" id="f_pend">
                                <option value="">-- Pilih Pendidikan Minimal --</option>
                                <option value="Tidak Ada Batasan / Umum">Tidak Ada Batasan / Umum</option>
                                <option value="Min. SMP / Sederajat">Min. SMP / Sederajat</option>
                                <option value="Min. SMA / SMK Sederajat">Min. SMA / SMK Sederajat</option>
                                <option value="Min. D1 / D2">Min. D1 / D2</option>
                                <option value="Min. D3">Min. D3</option>
                                <option value="Min. D4 / S1">Min. D4 / S1</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Gaji / Benefit</label>
                            <select class="form-select" name="gaji" id="f_gaji">
                                <option value="">-- Pilih Gaji / Benefit --</option>
                                <option value="Kompetitif">Kompetitif</option>
                                <option value="Sesuai UMR / UMK Setempat">Sesuai UMR / UMK Setempat</option>
                                <option value="< Rp 2.000.000">&lt; Rp 2.000.000</option>
                                <option value="Rp 2.000.000 - Rp 3.500.000">Rp 2.000.000 - Rp 3.500.000</option>
                                <option value="Rp 3.500.000 - Rp 5.000.000">Rp 3.500.000 - Rp 5.000.000</option>
                                <option value="> Rp 5.000.000">&gt; Rp 5.000.000</option>
                                <option value="Gaji Mingguan + BPJS">Gaji Mingguan + BPJS</option>
                                <option value="Lainnya">Lainnya (tuliskan)...</option>
                            </select>
                            <input type="text" class="form-control form-control-sm mt-2 d-none" name="gaji_lainnya" id="f_gaji_lainnya"
                                   maxlength="100" placeholder="Tuliskan gaji / benefit lainnya">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">WhatsApp HRD</label>
                            <input type="text" class="form-control" name="kontak_wa" id="f_wa" placeholder="081234567890">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Link Lamar</label>
                            <input type="url" class="form-control" name="link_lamar" id="f_link" placeholder="https://...">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Email HRD</label>
                            <input type="email" class="form-control" name="email_lamar" id="f_email">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Upload Poster Loker (JPG/PNG/WEBP maks. 3MB)</label>
                            <input type="file" class="form-control" name="poster_gambar" id="f_poster" accept="image/*">
                            <div class="alert alert-danger py-2 px-3 small mt-2 mb-0 d-none d-flex align-items-center gap-2" id="f_poster_err" role="alert">
                                <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                                <span id="f_poster_err_text">Ukuran gambar melebihi batas maksimal 3 MB.</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Status *</label>
                            <select class="form-select" name="status" id="f_status" required>
                                <option value="aktif">Aktif</option>
                                <option value="tutup">Tutup</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Persyaratan &amp; Kualifikasi *</label>
                            <textarea class="form-control" name="deskripsi_syarat" id="f_syarat" rows="4" required></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-navy px-4">Simpan Lowongan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Detail Lengkap Rekap Jawaban -->
<div class="modal fade" id="modalDetailRekap" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header text-white" style="background:#13306b;">
                <h5 class="modal-title fw-bold" id="detailRekapTitle">Detail Jawaban Tracer Study</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 small" id="detailRekapBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Peringatan Ukuran File -->
<div class="modal fade" id="modalPeringatanFile" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg" style="border-radius:.9rem;overflow:hidden;">
            <div class="modal-header text-white py-2 border-0" style="background:#dc2626;">
                <h6 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle-fill me-1"></i> File Terlalu Besar</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-4">
                <p class="small text-secondary mb-3" id="modalPeringatanFileText"></p>
                <button type="button" class="btn btn-navy btn-sm px-4" data-bs-dismiss="modal">Mengerti</button>
            </div>
        </div>
    </div>
</div>

<?= view('tracer/_footer_sekolah', ['tahunSurvei' => $tahunSurvei]) ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = new bootstrap.Modal(document.getElementById('modalLoker'));

    const selGaji     = document.getElementById('f_gaji');
    const txtGaji     = document.getElementById('f_gaji_lainnya');
    const inpPoster   = document.getElementById('f_poster');
    const errPoster   = document.getElementById('f_poster_err');
    const errPostTxt  = document.getElementById('f_poster_err_text');
    const modalWarnEl = document.getElementById('modalPeringatanFile');
    const modalWarn   = modalWarnEl ? new bootstrap.Modal(modalWarnEl) : null;
    const maxBytes    = 3 * 1024 * 1024; // 3 MB sesuai batas server

    if (inpPoster) {
        inpPoster.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (file && file.size > maxBytes) {
                const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
                const msg = 'Ukuran file poster (' + sizeMb + ' MB) terlalu besar! Maksimal yang diperbolehkan adalah 3 MB. Silakan kompres gambar terlebih dahulu.';
                errPostTxt.textContent = msg;
                errPoster.classList.remove('d-none');
                if (modalWarn) {
                    document.getElementById('modalPeringatanFileText').textContent = msg;
                    modalWarn.show();
                }
                this.value = '';
            } else {
                errPoster.classList.add('d-none');
            }
        });
    }
    function syncGajiLainnya() {
        const isLain = selGaji.value === 'Lainnya';
        txtGaji.classList.toggle('d-none', !isLain);
        txtGaji.required = isLain;
        if (!isLain) txtGaji.value = '';
    }
    selGaji.addEventListener('change', syncGajiLainnya);

    document.getElementById('btnTambahLoker').addEventListener('click', function () {
        document.getElementById('modalLokerTitle').textContent = 'Tambah Lowongan Kerja';
        document.getElementById('f_id').value = '0';
        ['f_judul', 'f_perusahaan', 'f_lokasi', 'f_pend', 'f_gaji', 'f_gaji_lainnya', 'f_wa', 'f_link', 'f_email', 'f_syarat'].forEach(id => {
            document.getElementById(id).value = '';
        });
        document.getElementById('f_jurusan').value = 'Semua Jurusan';
        document.getElementById('f_status').value = 'aktif';
        syncGajiLainnya();
        modal.show();
    });

    document.querySelectorAll('.btn-edit').forEach(btn => {
        btn.addEventListener('click', function () {
            const d = JSON.parse(this.dataset.row);
            document.getElementById('modalLokerTitle').textContent = 'Edit Lowongan Kerja';
            document.getElementById('f_id').value         = d.id;
            document.getElementById('f_judul').value      = d.judul_posisi || '';
            document.getElementById('f_perusahaan').value = d.nama_perusahaan || '';
            document.getElementById('f_lokasi').value     = d.lokasi || '';
            document.getElementById('f_jurusan').value    = d.kategori_jurusan || 'Semua Jurusan';

            const selPend = document.getElementById('f_pend');
            const pendVal = d.pendidikan_min || '';
            if (pendVal && !Array.from(selPend.options).some(o => o.value === pendVal)) {
                selPend.add(new Option(pendVal, pendVal));
            }
            selPend.value = pendVal;

            const gajiVal = d.gaji || '';
            if (gajiVal && !Array.from(selGaji.options).some(o => o.value === gajiVal)) {
                selGaji.value = 'Lainnya';
                syncGajiLainnya();
                txtGaji.value = gajiVal;
            } else {
                selGaji.value = gajiVal;
                syncGajiLainnya();
            }

            document.getElementById('f_wa').value         = d.kontak_wa || '';
            document.getElementById('f_link').value       = d.link_lamar || '';
            document.getElementById('f_email').value      = d.email_lamar || '';
            document.getElementById('f_status').value     = d.status || 'aktif';
            document.getElementById('f_syarat').value     = d.deskripsi_syarat || '';
            modal.show();
        });
    });

    function bindTableFilter(inputId, tableId) {
        const input = document.getElementById(inputId);
        const table = document.getElementById(tableId);
        if (!input || !table) return;
        input.addEventListener('input', function () {
            const kw = this.value.trim().toLowerCase();
            table.querySelectorAll('tbody tr').forEach(tr => {
                tr.classList.toggle('d-none', kw !== '' && !tr.textContent.toLowerCase().includes(kw));
            });
        });
    }
    bindTableFilter('cariAdminLoker', 'tabelAdminLoker');

    // Tetap di tab Rekap Pengisian Tracer setelah sync/update dari Sheets
    const activeTabFlash = <?= json_encode((string) session()->getFlashdata('active_tab')) ?>;
    if (activeTabFlash === 'rekap' || window.location.hash === '#rekap') {
        const btnRekap = document.getElementById('btnTabRekap');
        if (btnRekap) {
            bootstrap.Tab.getOrCreateInstance(btnRekap).show();
        }
    }

    // Filter Rekap Tracer (Kategori + Kata Kunci)
    let activeKat = '';
    const inputRekap = document.getElementById('cariAdminRekap');
    const tableRekap = document.getElementById('tabelAdminRekap');
    function filterRekap() {
        if (!tableRekap) return;
        const kw = (inputRekap ? inputRekap.value : '').trim().toLowerCase();
        tableRekap.querySelectorAll('tbody tr').forEach(tr => {
            if (!tr.dataset.kategori) return;
            const matchKat = activeKat === '' || tr.dataset.kategori === activeKat;
            const matchKw  = kw === '' || tr.textContent.toLowerCase().includes(kw);
            tr.classList.toggle('d-none', !(matchKat && matchKw));
        });
    }
    if (inputRekap) inputRekap.addEventListener('input', filterRekap);
    document.querySelectorAll('#rekapKatFilter button').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('#rekapKatFilter button').forEach(b => {
                b.classList.remove('btn-navy', 'active');
                b.classList.add('btn-outline-secondary');
            });
            this.classList.remove('btn-outline-secondary');
            this.classList.add('btn-navy', 'active');
            activeKat = this.dataset.kat || '';
            filterRekap();
        });
    });

    const btnCopyGs = document.getElementById('btnCopyGs');
    if (btnCopyGs) {
        btnCopyGs.addEventListener('click', function () {
            const kode = document.getElementById('kodeAppsScript').textContent;
            navigator.clipboard.writeText(kode).then(() => {
                btnCopyGs.textContent = 'Tersalin!';
                setTimeout(() => { btnCopyGs.textContent = 'Salin Kode'; }, 2000);
            });
        });
    }

    // Modal Detail Rekap Jawaban (Step 1, Step 2 terpisah, Step 3 Umpan Balik 1-15)
    const modalRekapEl = document.getElementById('modalDetailRekap');
    if (modalRekapEl) {
        const modalRekap = new bootstrap.Modal(modalRekapEl);
        const bodyEl     = document.getElementById('detailRekapBody');
        const titleEl    = document.getElementById('detailRekapTitle');

        function addCard(title, rows) {
            const card = document.createElement('div');
            card.className = 'card border mb-3';
            const hdr = document.createElement('div');
            hdr.className = 'card-header fw-bold text-white py-2';
            hdr.style.background = '#13306b';
            hdr.textContent = title;
            card.appendChild(hdr);

            const tbl = document.createElement('table');
            tbl.className = 'table table-sm mb-0';
            const tb = document.createElement('tbody');
            rows.forEach(([k, v]) => {
                if (v === null || v === undefined || v === '') return;
                const tr = document.createElement('tr');
                const td1 = document.createElement('td');
                td1.className = 'text-muted fw-semibold';
                td1.style.width = '40%';
                td1.textContent = k;
                const td2 = document.createElement('td');
                td2.textContent = String(v);
                tr.appendChild(td1);
                tr.appendChild(td2);
                tb.appendChild(tr);
            });
            tbl.appendChild(tb);
            card.appendChild(tbl);
            bodyEl.appendChild(card);
        }

        document.querySelectorAll('.btn-detail-rekap').forEach(btn => {
            btn.addEventListener('click', function () {
                const r  = JSON.parse(this.dataset.rekap);
                const dl = r.detail_lengkap || {};
                titleEl.textContent = 'Detail Jawaban — ' + (r.nama_lengkap || '');
                bodyEl.textContent  = '';

                addCard('Tahap 1: Data Diri & Domisili', [
                    ['NISN / Kunci', r.nisn],
                    ['NIK', r.nik || '-'],
                    ['Nama Lengkap', r.nama_lengkap],
                    ['Kategori', r.kategori === 'siswa_aktif' ? 'Siswa Aktif' : 'Alumni'],
                    ['Jurusan', r.nama_jurusan || '-'],
                    ['Tahun Lulus / Kelas', r.kategori === 'siswa_aktif' ? (r.kelas || r.tahun_lulus) : r.tahun_lulus],
                    ['No. WA / Email', (r.no_wa || '-') + ' / ' + (r.email || '-')],
                    ['Domisili', [r.kabupaten, r.provinsi].filter(Boolean).join(', ') || '-'],
                    ['Status / Rencana Utama', r.status_utama],
                ]);

                if (dl.bekerja) {
                    const b = dl.bekerja;
                    addCard('Tahap 2: Form 1 - Lulusan Bekerja', [
                        ['Bekerja Sebelum Lulus', b.bekerja_sebelum_lulus],
                        ['Mulai Kerja', b.bulan_tahun_kerja],
                        ['Lokasi Kerja', b.lokasi_kerja],
                        ['Nama Perusahaan', b.nama_perusahaan],
                        ['Jabatan / Posisi', b.jabatan],
                        ['Jenis Instansi', b.jenis_instansi],
                        ['Atasan Langsung', [b.nama_atasan, b.jabatan_atasan, b.kontak_atasan].filter(Boolean).join(' • ') || '-'],
                        ['Jam Kerja / Minggu', (b.jam_kerja_minggu || '-') + ' jam'],
                        ['Rentang Gaji', b.rentang_gaji],
                        ['Ganti Pekerjaan', b.frekuensi_ganti_kerja],
                        ['Sumber Info', b.sumber_info],
                        ['Keselarasan Jurusan', b.keselarasan_jurusan],
                        ['Kebutuhan Keahlian SMK', b.kebutuhan_keahlian],
                        ['Kesesuaian Pendidikan', b.kesesuaian_pendidikan],
                    ]);
                }
                if (dl.kuliah) {
                    const k = dl.kuliah;
                    addCard('Tahap 2: Form 2 - Lulusan Kuliah', [
                        ['Nama Kampus', k.nama_kampus],
                        ['Status & Jenjang', k.status_kampus + ' • ' + k.jenjang],
                        ['Program Studi', k.program_studi],
                        ['Jalur Masuk', k.jalur_masuk || '-'],
                        ['Keselarasan Jurusan', k.keselarasan_jurusan],
                    ]);
                }
                if (dl.wirausaha) {
                    const w = dl.wirausaha;
                    addCard('Tahap 2: Form 3 - Lulusan Wirausaha', [
                        ['Nama Usaha', w.nama_usaha],
                        ['Bidang Usaha', w.bidang_usaha],
                        ['Kepemilikan', w.kepemilikan],
                        ['Punya NIB', w.punya_nib],
                        ['Tahun Mulai & Karyawan', (w.tahun_mulai || '-') + ' (' + (w.jumlah_karyawan || 0) + ' karyawan)'],
                        ['Rentang Omzet', w.rentang_omzet || '-'],
                        ['Keselarasan Jurusan', w.keselarasan_jurusan],
                    ]);
                }
                if (dl.rencana_siswa) {
                    const rs = dl.rencana_siswa;
                    addCard('Tahap 2: Pemetaan Rencana Siswa', [
                        ['Bidang Kerja Diminati', rs.bidang_kerja_minat],
                        ['Target Perusahaan', rs.target_perusahaan],
                        ['Preferensi Lokasi', rs.preferensi_lokasi],
                        ['Siap Disalurkan BKK?', rs.siap_salur_bkk],
                        ['Kesiapan Berkas', rs.kesiapan_berkas],
                        ['Target Jenis Kampus', rs.target_jenis_kampus],
                        ['Target Kampus & Prodi', [rs.target_nama_kampus, rs.target_prodi].filter(Boolean).join(' — ')],
                        ['Keselarasan Kuliah', rs.keselarasan_kuliah],
                        ['Rencana Jalur/Biaya', rs.rencana_jalur_biaya],
                        ['Bidang & Konsep Usaha', [rs.bidang_usaha_minat, rs.rencana_nama_usaha].filter(Boolean).join(' — ')],
                        ['Status Usaha', rs.status_usaha_saat_ini],
                    ]);
                }
                if (r.status_utama === 'belum_bekerja') {
                    addCard('Tahap 2: Form 4 - Belum Bekerja / Belum Menentukan', [
                        ['Alasan', r.alasan_belum || '-'],
                        ['Bersedia Dihubungi BK?', r.bersedia_dihubungi_bk || '-'],
                    ]);
                }

                const ubRows = [];
                if (dl.rata_umpan !== null && dl.rata_umpan !== undefined) {
                    ubRows.push(['Rata-rata Skor', dl.rata_umpan + ' / 4']);
                }
                if (dl.umpan_balik) {
                    Object.keys(dl.umpan_balik).forEach(no => {
                        const item = dl.umpan_balik[no];
                        ubRows.push(['(' + no + ') ' + item.aspek, item.label + ' (' + item.skor + ')']);
                    });
                }
                ubRows.push(['Saran untuk Sekolah', dl.saran_sekolah || '-']);
                addCard('Tahap 3: Umpan Balik Sekolah (15 Aspek)', ubRows);

                modalRekap.show();
            });
        });
    }
});
</script>
</body>
</html>
