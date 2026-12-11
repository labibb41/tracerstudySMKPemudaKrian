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
    'rightText'   => $user['nama_lengkap'] . ' (' . $user['role'] . ')',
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
            <button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-rekap" type="button">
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
                    <?php else : ?>
                        <button type="button" class="btn btn-success btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalSyncSheet">
                            <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i> Lihat di Spreadsheet
                        </button>
                    <?php endif; ?>

                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalSyncSheet" title="Pengaturan Spreadsheet">
                        <i class="bi bi-gear-fill"></i>
                    </button>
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
                                <th>Keterangan Hasil</th>
                                <th>No. WA</th>
                                <th>Waktu Isi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($rekapTracer === []) : ?>
                                <tr><td colspan="8" class="text-center text-muted py-4">Belum ada responden yang mengisi tahun <?= esc($tahunSurvei) ?>.</td></tr>
                            <?php else : ?>
                                <?php foreach ($rekapTracer as $r) : ?>
                                    <tr data-kategori="<?= esc($r['kategori']) ?>">
                                        <td><?= esc($r['nisn']) ?></td>
                                        <td class="fw-semibold"><?= esc($r['nama_lengkap']) ?></td>
                                        <td>
                                            <span class="badge <?= $r['kategori'] === 'siswa_aktif' ? 'text-bg-primary' : 'text-bg-success' ?>">
                                                <?= $r['kategori'] === 'siswa_aktif' ? 'Siswa Aktif' : 'Alumni' ?>
                                            </span>
                                            <div class="text-muted"><?= esc($r['nama_jurusan']) ?></div>
                                        </td>
                                        <td><?= esc($r['kategori'] === 'siswa_aktif' ? ($r['kelas'] ?: 'XII (' . $r['tahun_lulus'] . ')') : $r['tahun_lulus']) ?></td>
                                        <td><span class="badge text-bg-dark"><?= esc($r['status_utama']) ?></span></td>
                                        <td style="min-width:240px;"><?= esc($r['keterangan_hasil'] ?? '-') ?></td>
                                        <td><?= esc($r['no_wa'] ?? '-') ?></td>
                                        <td><?= esc($r['created_at']) ?></td>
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
                            <input type="text" class="form-control" name="pendidikan_min" id="f_pend" placeholder="Min. SMK / Sederajat">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Gaji / Benefit</label>
                            <input type="text" class="form-control" name="gaji" id="f_gaji" placeholder="Rp 2 - 4 Juta / UMR">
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
                            <input type="file" class="form-control" name="poster_gambar" accept="image/*">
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

<!-- Modal Pengaturan & Link Google Spreadsheet -->
<div class="modal fade" id="modalSyncSheet" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header text-white" style="background:#13306b;">
                <h5 class="modal-title fw-bold"><i class="bi bi-file-earmark-spreadsheet-fill text-warning me-2"></i>Integrasi Google Spreadsheet</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form action="<?= site_url('admin/sync/settings') ?>" method="post" class="mb-3">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Link Google Spreadsheet (untuk tombol "Lihat di Spreadsheet")</label>
                        <input type="url" class="form-control form-control-sm" name="spreadsheet_url"
                               placeholder="https://docs.google.com/spreadsheets/d/..."
                               value="<?= esc($syncCfg['spreadsheet_url'] ?? '') ?>">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">URL Web App Google Apps Script (untuk sync otomatis)</label>
                            <input type="url" class="form-control form-control-sm" name="webhook_url"
                                   placeholder="https://script.google.com/macros/s/..../exec"
                                   value="<?= esc($syncCfg['webhook_url'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Sync Secret</label>
                            <input type="text" class="form-control form-control-sm" name="sync_secret"
                                   value="<?= esc($syncCfg['sync_secret'] ?? 'smedaka_sync_2026') ?>">
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <?php if ($user['role'] === 'admin_bkk') : ?>
                            <button type="submit" class="btn btn-navy btn-sm">Simpan Link &amp; Pengaturan</button>
                        <?php endif; ?>
                        <?php if (! empty($syncCfg['spreadsheet_url'])) : ?>
                            <a href="<?= esc($syncCfg['spreadsheet_url']) ?>" target="_blank" rel="noopener" class="btn btn-success btn-sm">
                                <i class="bi bi-box-arrow-up-right me-1"></i> Buka Spreadsheet
                            </a>
                        <?php endif; ?>
                    </div>
                </form>

                <div class="border-top pt-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <div class="d-flex flex-wrap gap-2">
                        <form action="<?= site_url('admin/sync/push-all') ?>" method="post" class="d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-primary btn-sm">Kirim Semua Data ke Sheets</button>
                        </form>
                        <a href="<?= site_url('admin/sync/export/alumni') ?>" class="btn btn-outline-success btn-sm">CSV Alumni</a>
                        <a href="<?= site_url('admin/sync/export/siswa') ?>" class="btn btn-outline-secondary btn-sm">CSV Siswa</a>
                    </div>
                    <small class="text-muted"><?= esc($syncCfg['last_sync_status'] ?? '') ?></small>
                </div>

                <details class="mt-3">
                    <summary class="small fw-semibold text-primary" style="cursor:pointer;">Lihat Kode Google Apps Script (Code.gs) 2 Arah</summary>
                    <div class="mt-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm mb-2" id="btnCopyGs">Salin Kode</button>
                        <pre class="bg-dark text-light p-3 rounded small mb-0" id="kodeAppsScript" style="max-height:220px;overflow:auto;">const SECRET = '<?= esc($syncCfg['sync_secret'] ?? 'smedaka_sync_2026') ?>';

function ensureSheet(ss, name, headers) {
  let sh = ss.getSheetByName(name);
  if (!sh) { sh = ss.insertSheet(name); sh.appendRow(headers); sh.getRange(1,1,1,headers.length).setFontWeight('bold'); }
  return sh;
}
function upsertByNisn(sh, headers, obj) {
  const nisn = String(obj.NISN || obj.nisn || ''); if (!nisn) return;
  const vals = sh.getDataRange().getValues();
  const row = headers.map(h => obj[h] !== undefined ? obj[h] : '');
  for (let i = 1; i &lt; vals.length; i++) {
    if (String(vals[i][0]) === nisn) { sh.getRange(i+1,1,1,headers.length).setValues([row]); return; }
  }
  sh.appendRow(row);
}
function sheetToObjs(ss, name) {
  const sh = ss.getSheetByName(name); if (!sh) return [];
  const d = sh.getDataRange().getValues(); const h = d[0] || []; const out = [];
  for (let i = 1; i &lt; d.length; i++) { const o = {}; h.forEach((k,idx)=>o[k]=d[i][idx]); out.push(o); }
  return out;
}
function doPost(e) {
  const p = JSON.parse(e.postData.contents);
  if (p.secret !== SECRET) return ContentService.createTextOutput(JSON.stringify({ok:false})).setMimeType(ContentService.MimeType.JSON);
  const ss = SpreadsheetApp.getActiveSpreadsheet();
  const hAlumni = ['NISN','Nama Lengkap','Jurusan','Tahun Lulus','No. WA','Status Utama','Keterangan Hasil','Jabatan / Prodi / Bidang','Kesesuaian Jurusan','Waktu Isi'];
  const hSiswa  = ['NISN','Nama Lengkap','Jurusan','Kelas / Angkatan','No. WA','Rencana Setelah Lulus','Target Pekerjaan / Perusahaan','Lokasi Kerja','Target Kampus','Target Jurusan Kuliah','Siap Disalurkan BKK?','Waktu Isi'];
  const shA = ensureSheet(ss, 'Rekap_Alumni', hAlumni);
  const shS = ensureSheet(ss, 'Rekap_Siswa', hSiswa);
  if (p.action === 'upsert') {
    if (p.rekap_tab === 'Rekap_Alumni' &amp;&amp; p.rekap_row) upsertByNisn(shA, hAlumni, p.rekap_row);
    if (p.rekap_tab === 'Rekap_Siswa' &amp;&amp; p.rekap_row) upsertByNisn(shS, hSiswa, p.rekap_row);
  } else if (p.action === 'sync_all') {
    (p.rekap_alumni || []).forEach(r => upsertByNisn(shA, hAlumni, r));
    (p.rekap_siswa || []).forEach(r => upsertByNisn(shS, hSiswa, r));
  }
  return ContentService.createTextOutput(JSON.stringify({ok:true})).setMimeType(ContentService.MimeType.JSON);
}
function doGet(e) {
  if ((e.parameter.secret || '') !== SECRET) return ContentService.createTextOutput(JSON.stringify({ok:false})).setMimeType(ContentService.MimeType.JSON);
  const ss = SpreadsheetApp.getActiveSpreadsheet();
  return ContentService.createTextOutput(JSON.stringify({
    ok: true,
    rekap_alumni: sheetToObjs(ss, 'Rekap_Alumni'),
    rekap_siswa: sheetToObjs(ss, 'Rekap_Siswa')
  })).setMimeType(ContentService.MimeType.JSON);
}</pre>
                    </div>
                </details>
            </div>
        </div>
    </div>
</div>

<?= view('tracer/_footer_sekolah', ['tahunSurvei' => $tahunSurvei]) ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = new bootstrap.Modal(document.getElementById('modalLoker'));

    document.getElementById('btnTambahLoker').addEventListener('click', function () {
        document.getElementById('modalLokerTitle').textContent = 'Tambah Lowongan Kerja';
        document.getElementById('f_id').value = '0';
        ['f_judul', 'f_perusahaan', 'f_lokasi', 'f_pend', 'f_gaji', 'f_wa', 'f_link', 'f_email', 'f_syarat'].forEach(id => {
            document.getElementById(id).value = '';
        });
        document.getElementById('f_jurusan').value = 'Semua Jurusan';
        document.getElementById('f_status').value = 'aktif';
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
            document.getElementById('f_pend').value       = d.pendidikan_min || '';
            document.getElementById('f_gaji').value       = d.gaji || '';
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
});
</script>
</body>
</html>
