<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Sinkronisasi 2 Arah Web <-> Google Spreadsheet (3 Tab: Rekap_Alumni, Rekap_Siswa, Master_NISN).
 * Menggunakan NISN sebagai kunci unik anti-duplikat.
 */
class GoogleSheetsSync
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    public function getSettings(): array
    {
        $cfg = config('GoogleSheets');
        $row = $this->db->table('pengaturan_sync')->orderBy('id', 'ASC')->get()->getRowArray() ?? [];

        $sheetUrl   = trim((string) ($cfg->spreadsheetUrl ?? '')) ?: ($row['spreadsheet_url'] ?? null);
        $webhookUrl = trim((string) ($cfg->webhookUrl ?? '')) ?: ($row['webhook_url'] ?? null);
        $secret     = trim((string) ($cfg->syncSecret ?? '')) ?: ($row['sync_secret'] ?? '');

        return [
            'id'               => (int) ($row['id'] ?? 1),
            'spreadsheet_url'  => $sheetUrl,
            'webhook_url'      => $webhookUrl,
            'sync_secret'      => $secret,
            'last_sync_at'     => $row['last_sync_at'] ?? null,
            'last_sync_status' => $row['last_sync_status'] ?? 'Belum dikonfigurasi',
        ];
    }

    /**
     * Arah 1 (Real-time): Web -> Google Spreadsheet untuk 1 responden.
     */
    public function pushResponden(string $nisn): bool
    {
        $cfg = $this->getSettings();
        if (empty($cfg['webhook_url'])) {
            return false;
        }

        $master = $this->buildMasterRow($nisn);
        if ($master === null) {
            return false;
        }

        $rekap = $this->buildRekapRow($nisn);

        $payload = [
            'action'    => 'upsert',
            'secret'    => (string) ($cfg['sync_secret'] ?? ''),
            'master'    => $master,
            'rekap_tab' => $rekap['tab'] ?? null,
            'rekap_row' => $rekap['row'] ?? null,
        ];

        $res = $this->postJson((string) $cfg['webhook_url'], $payload);
        $this->catatStatus($res['ok'] ? 'Push real-time berhasil (' . $nisn . ')' : 'Push gagal: ' . $res['message']);

        return $res['ok'];
    }

    /**
     * Kirim semua data Master_NISN, Rekap_Alumni, dan Rekap_Siswa ke Spreadsheet.
     */
    public function pushAll(): array
    {
        $cfg = $this->getSettings();
        if (empty($cfg['webhook_url'])) {
            return ['ok' => false, 'message' => 'URL Webhook Google Apps Script belum diisi.'];
        }

        $tahun = date('Y');

        $masters = [];
        $allResp = $this->db->table('responden r')
            ->select('r.nisn')
            ->get()
            ->getResultArray();
        foreach ($allResp as $r) {
            $m = $this->buildMasterRow($r['nisn']);
            if ($m !== null) {
                $masters[] = $m;
            }
        }

        $alumniRows = [];
        $siswaRows  = [];
        $jawaban    = $this->db->table('tracer_jawaban t')
            ->select('t.nisn, r.kategori')
            ->join('responden r', 'r.nisn = t.nisn')
            ->where('t.tahun_survei', $tahun)
            ->orderBy('t.created_at', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($jawaban as $j) {
            $rekap = $this->buildRekapRow($j['nisn'], $tahun);
            if ($rekap !== null) {
                if ($rekap['tab'] === 'Rekap_Alumni') {
                    $alumniRows[] = $rekap['row'];
                } else {
                    $siswaRows[] = $rekap['row'];
                }
            }
        }

        $res = $this->postJson((string) $cfg['webhook_url'], [
            'action'       => 'sync_all',
            'secret'       => (string) ($cfg['sync_secret'] ?? ''),
            'master_nisn'  => $masters,
            'rekap_alumni' => $alumniRows,
            'rekap_siswa'  => $siswaRows,
        ]);

        $msg = $res['ok']
            ? 'Data berhasil masuk sheet (' . count($alumniRows) . ' alumni, ' . count($siswaRows) . ' siswa)'
            : 'Gagal mengirim ke sheet: ' . $res['message'];

        $this->catatStatus($msg);

        return ['ok' => $res['ok'], 'message' => $msg];
    }

    /**
     * Arah 2: Tarik data dari Google Spreadsheet -> Database Web (Master_NISN).
     */
    public function pullFromSheets(): array
    {
        $cfg = $this->getSettings();
        if (empty($cfg['webhook_url'])) {
            return ['ok' => false, 'message' => 'URL Webhook Google Apps Script belum diisi.'];
        }

        $url = rtrim((string) $cfg['webhook_url'], '?&');
        $sep = str_contains($url, '?') ? '&' : '?';
        $url .= $sep . 'action=pull&secret=' . urlencode((string) ($cfg['sync_secret'] ?? ''));

        $res = $this->getJson($url);
        if (! $res['ok']) {
            $this->catatStatus('Tarik data gagal: ' . $res['message']);

            return ['ok' => false, 'message' => $res['message']];
        }

        $data        = $res['data'];
        $masters     = (array) ($data['master_nisn'] ?? []);
        $alumniRows  = (array) ($data['rekap_alumni'] ?? []);
        $siswaRows   = (array) ($data['rekap_siswa'] ?? []);

        $countMaster = $this->upsertMasterRows($masters);
        $countRekap  = $this->upsertRekapFromSheets($alumniRows, $siswaRows);

        $msg = 'Sinkronisasi berhasil: ' . $countRekap . ' data rekap & ' . $countMaster . ' master diperbarui dari Spreadsheet.';
        $this->catatStatus($msg);

        return ['ok' => true, 'message' => $msg, 'count' => $countRekap + $countMaster];
    }

    /**
     * Terapkan perubahan manual dari tab Rekap_Alumni & Rekap_Siswa ke database web.
     */
    public function upsertRekapFromSheets(array $alumniRows, array $siswaRows): int
    {
        $tahun       = date('Y');
        $now         = date('Y-m-d H:i:s');
        $updated     = 0;
        $validStatus = ['bekerja', 'kuliah', 'wirausaha', 'bekerja_kuliah', 'wirausaha_kuliah', 'belum_bekerja'];

        foreach (array_merge($alumniRows, $siswaRows) as $row) {
            $nisn = preg_replace('/\D/', '', (string) ($row['NISN'] ?? $row['nisn'] ?? ''));
            if ($nisn === '') {
                continue;
            }

            $resp = $this->db->table('responden')->where('nisn', $nisn)->get()->getRowArray();
            if (! $resp) {
                continue;
            }

            $nama = trim((string) ($row['Nama Lengkap'] ?? $row['nama_lengkap'] ?? ''));
            $noWa = trim((string) ($row['No. WA'] ?? $row['no_wa'] ?? ''));

            $updResp = ['sumber_update' => 'sheets', 'updated_at' => $now];
            if ($nama !== '') {
                $updResp['nama_lengkap'] = $nama;
            }
            if ($noWa !== '') {
                $updResp['no_wa'] = $noWa;
            }
            if (isset($row['Kelas / Angkatan']) && trim((string) $row['Kelas / Angkatan']) !== '') {
                $updResp['kelas'] = trim((string) $row['Kelas / Angkatan']);
            }
            $this->db->table('responden')->where('nisn', $nisn)->update($updResp);

            $statusBaru = trim((string) ($row['Status Utama'] ?? $row['Rencana Setelah Lulus'] ?? ''));
            if ($statusBaru !== '' && in_array($statusBaru, $validStatus, true)) {
                $jawaban = $this->db->table('tracer_jawaban')
                    ->where('nisn', $nisn)
                    ->where('tahun_survei', $tahun)
                    ->get()
                    ->getRowArray();

                if ($jawaban) {
                    $this->db->table('tracer_jawaban')->where('id', $jawaban['id'])->update([
                        'status_utama'  => $statusBaru,
                        'sumber_update' => 'sheets',
                        'updated_at'    => $now,
                    ]);
                }
            }

            $updated++;
        }

        return $updated;
    }

    /**
     * Upsert baris Master_NISN ke tabel `responden` dengan kunci unik `nisn`.
     */
    public function upsertMasterRows(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        // Peta jurusan by nama atau kode
        $jurusanMap = [];
        foreach ($this->db->table('jurusan')->get()->getResultArray() as $j) {
            $jurusanMap[strtolower(trim($j['nama_jurusan']))] = (int) $j['id'];
            $jurusanMap[strtolower(trim($j['kode_jurusan']))] = (int) $j['id'];
        }
        $defaultJurusanId = reset($jurusanMap) ?: 1;

        $synced = 0;
        $now    = date('Y-m-d H:i:s');

        foreach ($rows as $row) {
            $nisn = preg_replace('/\D/', '', (string) ($row['nisn'] ?? $row['NISN'] ?? ''));
            $nama = trim((string) ($row['nama'] ?? $row['nama_lengkap'] ?? $row['Nama'] ?? ''));
            if ($nisn === '' || $nama === '') {
                continue;
            }

            $katRaw   = strtolower(trim((string) ($row['kategori'] ?? $row['Kategori'] ?? 'alumni')));
            $kategori = str_contains($katRaw, 'siswa') ? 'siswa_aktif' : 'alumni';

            $jurRaw = strtolower(trim((string) ($row['jurusan'] ?? $row['Jurusan'] ?? '')));
            $idJur  = $jurusanMap[$jurRaw] ?? $defaultJurusanId;

            $thKelasRaw = trim((string) ($row['tahun_lulus_kelas'] ?? $row['Tahun Lulus / Kelas'] ?? $row['tahun_lulus'] ?? ''));
            $tahunLulus = (int) preg_replace('/\D/', '', $thKelasRaw);
            if ($tahunLulus < 1990 || $tahunLulus > 2100) {
                $tahunLulus = $kategori === 'siswa_aktif' ? ((int) date('Y') + 1) : ((int) date('Y') - 1);
            }
            $kelas = $kategori === 'siswa_aktif' && ! ctype_digit($thKelasRaw) ? $thKelasRaw : null;

            $noWa = trim((string) ($row['no_wa'] ?? $row['No. WA'] ?? ''));
            $jk   = strtoupper(trim((string) ($row['jenis_kelamin'] ?? 'L')));
            if (! in_array($jk, ['L', 'P'], true)) {
                $jk = 'L';
            }

            $tglLahir = trim((string) ($row['tgl_lahir'] ?? '2006-01-01'));
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglLahir)) {
                $tglLahir = '2006-01-01';
            }

            $existing = $this->db->table('responden')->where('nisn', $nisn)->get()->getRowArray();
            if ($existing) {
                $update = [
                    'nama_lengkap'  => $nama,
                    'kategori'      => $kategori,
                    'id_jurusan'    => $idJur,
                    'tahun_lulus'   => $tahunLulus,
                    'no_wa'         => $noWa !== '' ? $noWa : $existing['no_wa'],
                    'sumber_update' => 'sheets',
                    'updated_at'    => $now,
                ];
                if ($kelas !== null) {
                    $update['kelas'] = $kelas;
                }
                $this->db->table('responden')->where('nisn', $nisn)->update($update);
            } else {
                $this->db->table('responden')->insert([
                    'nisn'          => $nisn,
                    'nama_lengkap'  => $nama,
                    'jenis_kelamin' => $jk,
                    'tgl_lahir'     => $tglLahir,
                    'id_jurusan'    => $idJur,
                    'tahun_lulus'   => $tahunLulus,
                    'kelas'         => $kelas,
                    'kategori'      => $kategori,
                    'no_wa'         => $noWa !== '' ? $noWa : null,
                    'sumber_data'   => 'sekolah',
                    'sumber_update' => 'sheets',
                    'updated_at'    => $now,
                ]);
            }
            $synced++;
        }

        return $synced;
    }

    /**
     * Format ringkasan terstruktur (array per bagian) untuk Admin Web.
     *
     * @return array<string, mixed>
     */
    public function ambilDetailRekapLengkap(array $jawabanRow): array
    {
        $idJ    = (int) $jawabanRow['id'];
        $status = (string) ($jawabanRow['status_utama'] ?? '');
        $kat    = (string) ($jawabanRow['kategori'] ?? 'alumni');

        $umpanRaw = json_decode((string) ($jawabanRow['umpan_balik_detail'] ?? ''), true);
        $umpan    = is_array($umpanRaw) ? $umpanRaw : [];

        $skorTotal = 0;
        $skorCount = 0;
        foreach ($umpan as $u) {
            if (isset($u['skor']) && (int) $u['skor'] > 0) {
                $skorTotal += (int) $u['skor'];
                $skorCount++;
            }
        }
        // Fallback ke 3 kolom lama jika data diisi sebelum fitur 15 aspek
        if ($skorCount === 0) {
            foreach (['nilai_sarpras', 'nilai_materi_praktik', 'nilai_peran_bkk'] as $col) {
                if (! empty($jawabanRow[$col])) {
                    $skorTotal += (int) $jawabanRow[$col];
                    $skorCount++;
                }
            }
        }
        $rataUmpan = $skorCount > 0 ? round($skorTotal / $skorCount, 2) : null;

        $detail = [
            'bekerja'       => null,
            'kuliah'        => null,
            'wirausaha'     => null,
            'rencana_siswa' => null,
            'umpan_balik'   => $umpan,
            'rata_umpan'    => $rataUmpan,
            'saran_sekolah' => $jawabanRow['saran_sekolah'] ?? null,
        ];

        if ($kat === 'siswa_aktif') {
            $detail['rencana_siswa'] = $this->db->table('detail_rencana_siswa')->where('id_jawaban', $idJ)->get()->getRowArray() ?: null;
        } else {
            if (in_array($status, ['bekerja', 'bekerja_kuliah'], true)) {
                $detail['bekerja'] = $this->db->table('detail_bekerja')->where('id_jawaban', $idJ)->get()->getRowArray() ?: null;
            }
            if (in_array($status, ['kuliah', 'bekerja_kuliah', 'wirausaha_kuliah'], true)) {
                $detail['kuliah'] = $this->db->table('detail_kuliah')->where('id_jawaban', $idJ)->get()->getRowArray() ?: null;
            }
            if (in_array($status, ['wirausaha', 'wirausaha_kuliah'], true)) {
                $detail['wirausaha'] = $this->db->table('detail_wirausaha')->where('id_jawaban', $idJ)->get()->getRowArray() ?: null;
            }
        }

        return $detail;
    }

    private function formatUmpanBalikRingkas(array $detail): string
    {
        if (! empty($detail['umpan_balik'])) {
            $items = [];
            foreach ($detail['umpan_balik'] as $no => $u) {
                $items[] = '(' . $no . ') ' . ($u['aspek'] ?? '') . ': ' . ($u['label'] ?? ($u['skor'] ?? '-'));
            }

            return implode("\n", $items);
        }

        return '';
    }

    /**
     * Format ringkasan "Keterangan Hasil" yang seragam untuk Admin Web & Spreadsheet.
     */
    public function formatKeteranganHasil(array $jawabanRow): string
    {
        $idJ    = (int) $jawabanRow['id'];
        $status = (string) ($jawabanRow['status_utama'] ?? '');
        $kat    = (string) ($jawabanRow['kategori'] ?? 'alumni');

        if ($kat === 'siswa_aktif') {
            $r = $this->db->table('detail_rencana_siswa')->where('id_jawaban', $idJ)->get()->getRowArray();
            if (! $r) {
                return ucfirst(str_replace('_', ' ', $status));
            }
            $parts = [];
            if (! empty($r['bidang_kerja_minat']) || ! empty($r['target_perusahaan'])) {
                $target = trim(($r['target_perusahaan'] ?? '') . ($r['preferensi_lokasi'] ? ' / ' . $r['preferensi_lokasi'] : ''));
                $siap   = ($r['siap_salur_bkk'] ?? '') === 'Ya' ? ' • Siap BKK' : '';
                $parts[] = 'Rencana Kerja • ' . ($r['bidang_kerja_minat'] ?? '-') . ($target !== '' ? ' (' . $target . ')' : '') . $siap;
            }
            if (! empty($r['target_nama_kampus']) || ! empty($r['target_prodi'])) {
                $parts[] = 'Rencana Kuliah • ' . ($r['target_nama_kampus'] ?? $r['target_jenis_kampus'] ?? '-') . ' — ' . ($r['target_prodi'] ?? '-') . ($r['keselarasan_kuliah'] ? ' (' . $r['keselarasan_kuliah'] . ')' : '');
            }
            if (! empty($r['bidang_usaha_minat']) || ! empty($r['rencana_nama_usaha'])) {
                $parts[] = 'Rencana Wirausaha • ' . ($r['bidang_usaha_minat'] ?? '-') . ($r['rencana_nama_usaha'] ? ' (' . $r['rencana_nama_usaha'] . ')' : '');
            }

            if ($parts !== []) {
                return implode(' | ', $parts);
            }

            $alasan = trim((string) ($jawabanRow['alasan_belum'] ?? ''));
            $bk     = ($jawabanRow['bersedia_dihubungi_bk'] ?? '') === 'Ya' ? ' • Siap Dihubungi BK' : '';

            return 'Belum Menentukan' . ($alasan !== '' ? ' • ' . $alasan : '') . $bk;
        }

        $parts = [];
        if (in_array($status, ['bekerja', 'bekerja_kuliah'], true)) {
            $b = $this->db->table('detail_bekerja')->where('id_jawaban', $idJ)->get()->getRowArray();
            if ($b) {
                $parts[] = 'Bekerja • ' . $b['nama_perusahaan'] . ' (' . $b['jabatan'] . ') • ' . $b['keselarasan_jurusan'];
            }
        }
        if (in_array($status, ['kuliah', 'bekerja_kuliah', 'wirausaha_kuliah'], true)) {
            $k = $this->db->table('detail_kuliah')->where('id_jawaban', $idJ)->get()->getRowArray();
            if ($k) {
                $parts[] = 'Kuliah • ' . $k['nama_kampus'] . ' (' . $k['jenjang'] . ' ' . $k['program_studi'] . ') • ' . $k['keselarasan_jurusan'];
            }
        }
        if (in_array($status, ['wirausaha', 'wirausaha_kuliah'], true)) {
            $w = $this->db->table('detail_wirausaha')->where('id_jawaban', $idJ)->get()->getRowArray();
            if ($w) {
                $parts[] = 'Wirausaha • ' . $w['nama_usaha'] . ' (' . $w['bidang_usaha'] . ') • ' . $w['keselarasan_jurusan'];
            }
        }

        if ($parts !== []) {
            return implode(' | ', $parts);
        }

        $alasan = trim((string) ($jawabanRow['alasan_belum'] ?? ''));
        $bk     = ($jawabanRow['bersedia_dihubungi_bk'] ?? '') === 'Ya' ? ' • Siap Dihubungi BK/BKK' : '';

        return 'Belum Bekerja' . ($alasan !== '' ? ' • ' . $alasan : '') . $bk;
    }

    public function buildMasterRow(string $nisn): ?array
    {
        $r = $this->db->table('responden r')
            ->select('r.*, j.nama_jurusan')
            ->join('jurusan j', 'j.id = r.id_jurusan', 'left')
            ->where('r.nisn', $nisn)
            ->get()
            ->getRowArray();

        if (! $r) {
            return null;
        }

        return array_map([self::class, 'netralkanRumus'], [
            'NISN'                => $r['nisn'],
            'Nama'                => $r['nama_lengkap'],
            'Kategori'            => $r['kategori'] === 'siswa_aktif' ? 'Siswa Aktif' : 'Alumni',
            'Jurusan'             => $r['nama_jurusan'],
            'Tahun Lulus / Kelas' => $r['kategori'] === 'siswa_aktif' ? ($r['kelas'] ?: 'XII (' . $r['tahun_lulus'] . ')') : (string) $r['tahun_lulus'],
            'No. WA'              => $r['no_wa'] ?? '',
        ]);
    }

    public function buildRekapRow(string $nisn, ?string $tahun = null): ?array
    {
        $hasil = $this->buildRekapRowMentah($nisn, $tahun);
        if ($hasil !== null) {
            $hasil['row'] = array_map([self::class, 'netralkanRumus'], $hasil['row']);
        }

        return $hasil;
    }

    private function buildRekapRowMentah(string $nisn, ?string $tahun = null): ?array
    {
        $tahun ??= date('Y');

        $j = $this->db->table('tracer_jawaban t')
            ->select('t.*, r.nama_lengkap, r.kategori, r.tahun_lulus, r.kelas, r.no_wa, j.nama_jurusan')
            ->join('responden r', 'r.nisn = t.nisn')
            ->join('jurusan j', 'j.id = r.id_jurusan', 'left')
            ->where('t.nisn', $nisn)
            ->where('t.tahun_survei', $tahun)
            ->get()
            ->getRowArray();

        if (! $j) {
            return null;
        }

        $idJ    = (int) $j['id'];
        $detail = $this->ambilDetailRekapLengkap($j);
        $rata   = $detail['rata_umpan'] !== null ? ($detail['rata_umpan'] . ' / 4') : '-';
        $ubTeks = $this->formatUmpanBalikRingkas($detail);
        $saran  = $j['saran_sekolah'] ?? '';

        if ($j['kategori'] === 'siswa_aktif') {
            $d = $detail['rencana_siswa'] ?? [];

            return [
                'tab' => 'Rekap_Siswa',
                'row' => [
                    'NISN'                       => $j['nisn'],
                    'Nama Lengkap'               => $j['nama_lengkap'],
                    'Jurusan'                    => $j['nama_jurusan'] ?? '',
                    'Kelas / Angkatan'           => $j['kelas'] ?: 'XII (' . $j['tahun_lulus'] . ')',
                    'No. WA'                     => $j['no_wa'] ?? '',
                    'Rencana Setelah Lulus'      => $j['status_utama'],
                    'Bidang Kerja Diminati'      => $d['bidang_kerja_minat'] ?? '',
                    'Target Perusahaan'          => $d['target_perusahaan'] ?? '',
                    'Lokasi Kerja'               => $d['preferensi_lokasi'] ?? '',
                    'Siap Disalurkan BKK?'       => $d['siap_salur_bkk'] ?? '',
                    'Kesiapan Berkas'            => $d['kesiapan_berkas'] ?? '',
                    'Target Jenis Kampus'        => $d['target_jenis_kampus'] ?? '',
                    'Target Kampus'              => $d['target_nama_kampus'] ?? '',
                    'Target Jurusan Kuliah'      => $d['target_prodi'] ?? '',
                    'Kesesuaian Kuliah'          => $d['keselarasan_kuliah'] ?? '',
                    'Jalur / Biaya Kuliah'       => $d['rencana_jalur_biaya'] ?? '',
                    'Bidang Usaha Diminati'      => $d['bidang_usaha_minat'] ?? '',
                    'Rencana Usaha'              => $d['rencana_nama_usaha'] ?? '',
                    'Status Usaha'               => $d['status_usaha_saat_ini'] ?? '',
                    'Alasan Belum Menentukan'    => $j['alasan_belum'] ?? '',
                    'Siap Dihubungi BK?'         => $j['bersedia_dihubungi_bk'] ?? '',
                    'Rata-rata Umpan Balik'      => $rata,
                    'Detail Umpan Balik (1-15)'  => $ubTeks,
                    'Saran Sekolah'              => $saran,
                    'Waktu Isi'                  => $j['created_at'] ?? '',
                ],
            ];
        }

        $b = $detail['bekerja'] ?? [];
        $k = $detail['kuliah'] ?? [];
        $w = $detail['wirausaha'] ?? [];

        return [
            'tab' => 'Rekap_Alumni',
            'row' => [
                'NISN'                      => $j['nisn'],
                'Nama Lengkap'              => $j['nama_lengkap'],
                'Jurusan'                   => $j['nama_jurusan'] ?? '',
                'Tahun Lulus'               => (string) $j['tahun_lulus'],
                'No. WA'                    => $j['no_wa'] ?? '',
                'Status Utama'              => $j['status_utama'],
                'Nama Perusahaan'           => $b['nama_perusahaan'] ?? '',
                'Jabatan'                   => $b['jabatan'] ?? '',
                'Jenis Instansi'            => $b['jenis_instansi'] ?? '',
                'Lokasi Kerja'              => $b['lokasi_kerja'] ?? '',
                'Rentang Gaji'              => $b['rentang_gaji'] ?? '',
                'Kesesuaian Kerja'          => $b['keselarasan_jurusan'] ?? '',
                'Nama Kampus'               => $k['nama_kampus'] ?? '',
                'Jenjang'                   => $k['jenjang'] ?? '',
                'Program Studi'             => $k['program_studi'] ?? '',
                'Kesesuaian Kuliah'         => $k['keselarasan_jurusan'] ?? '',
                'Nama Usaha'                => $w['nama_usaha'] ?? '',
                'Bidang Usaha'              => $w['bidang_usaha'] ?? '',
                'Omzet Usaha'               => $w['rentang_omzet'] ?? '',
                'Kesesuaian Usaha'          => $w['keselarasan_jurusan'] ?? '',
                'Alasan Belum Bekerja'      => $j['alasan_belum'] ?? '',
                'Siap Dihubungi BK?'        => $j['bersedia_dihubungi_bk'] ?? '',
                'Rata-rata Umpan Balik'     => $rata,
                'Detail Umpan Balik (1-15)' => $ubTeks,
                'Saran Sekolah'             => $saran,
                'Waktu Isi'                 => $j['created_at'] ?? '',
            ],
        ];
    }

    private function urlAman(string $url): bool
    {
        $p = parse_url($url);

        return is_array($p)
            && ($p['scheme'] ?? '') === 'https'
            && in_array(strtolower((string) ($p['host'] ?? '')), ['script.google.com', 'script.googleusercontent.com'], true);
    }

    /**
     * Netralkan formula berbahaya (CSV/Spreadsheet formula injection) pada isian pengguna.
     */
    public static function netralkanRumus(mixed $v): mixed
    {
        if (is_string($v) && $v !== '' && preg_match('/^[=+\-@\t\r]/', $v)) {
            return "'" . $v;
        }

        return $v;
    }

    private function catatStatus(string $status): void
    {
        $this->db->table('pengaturan_sync')->where('id', 1)->update([
            'last_sync_at'     => date('Y-m-d H:i:s'),
            'last_sync_status' => mb_substr($status, 0, 250),
        ]);
    }

    private function postJson(string $url, array $payload): array
    {
        if (! $this->urlAman($url)) {
            return ['ok' => false, 'message' => 'URL Web App tidak valid (harus https://script.google.com).'];
        }

        if (! function_exists('curl_init')) {
            return ['ok' => false, 'message' => 'Ekstensi cURL PHP tidak aktif.'];
        }

        $ch = curl_init($url);
        $opts = [
            CURLOPT_POST            => true,
            CURLOPT_RETURNTRANSFER  => true,
            CURLOPT_FOLLOWLOCATION  => true,
            CURLOPT_TIMEOUT         => 8,
            CURLOPT_PROTOCOLS       => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_MAXREDIRS       => 5,
            CURLOPT_HTTPHEADER      => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS      => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ];
        if (defined('CURLSSLOPT_NATIVE_CA') && empty(ini_get('curl.cainfo'))) {
            $opts[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
        }
        curl_setopt_array($ch, $opts);

        $body = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $code >= 400) {
            return ['ok' => false, 'message' => $err ?: ('HTTP ' . $code)];
        }

        $json = json_decode($body, true);
        if (is_array($json) && isset($json['ok']) && $json['ok'] === false) {
            return ['ok' => false, 'message' => (string) ($json['message'] ?? 'Error Apps Script')];
        }

        return ['ok' => true, 'message' => 'OK', 'data' => $json];
    }

    private function getJson(string $url): array
    {
        if (! $this->urlAman($url)) {
            return ['ok' => false, 'message' => 'URL Web App tidak valid (harus https://script.google.com).'];
        }

        if (! function_exists('curl_init')) {
            return ['ok' => false, 'message' => 'Ekstensi cURL PHP tidak aktif.'];
        }

        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER  => true,
            CURLOPT_FOLLOWLOCATION  => true,
            CURLOPT_TIMEOUT         => 8,
            CURLOPT_PROTOCOLS       => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_MAXREDIRS       => 5,
        ];
        if (defined('CURLSSLOPT_NATIVE_CA') && empty(ini_get('curl.cainfo'))) {
            $opts[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
        }
        curl_setopt_array($ch, $opts);

        $body = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $code >= 400) {
            return ['ok' => false, 'message' => $err ?: ('HTTP ' . $code)];
        }

        $json = json_decode($body, true);
        if (! is_array($json) || (isset($json['ok']) && $json['ok'] === false)) {
            return ['ok' => false, 'message' => (string) ($json['message'] ?? 'Respon JSON tidak valid')];
        }

        return ['ok' => true, 'data' => $json];
    }
}
