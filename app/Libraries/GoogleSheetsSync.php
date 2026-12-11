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
        $row = $this->db->table('pengaturan_sync')->orderBy('id', 'ASC')->get()->getRowArray();

        return $row ?: [
            'id'               => 1,
            'spreadsheet_url'  => null,
            'webhook_url'      => null,
            'sync_secret'      => 'smedaka_sync_2026',
            'last_sync_at'     => null,
            'last_sync_status' => 'Belum dikonfigurasi',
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
            ? 'Sync penuh berhasil (' . count($masters) . ' master, ' . count($alumniRows) . ' alumni, ' . count($siswaRows) . ' siswa)'
            : 'Sync penuh gagal: ' . $res['message'];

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

        return [
            'NISN'                => $r['nisn'],
            'Nama'                => $r['nama_lengkap'],
            'Kategori'            => $r['kategori'] === 'siswa_aktif' ? 'Siswa Aktif' : 'Alumni',
            'Jurusan'             => $r['nama_jurusan'],
            'Tahun Lulus / Kelas' => $r['kategori'] === 'siswa_aktif' ? ($r['kelas'] ?: 'XII (' . $r['tahun_lulus'] . ')') : (string) $r['tahun_lulus'],
            'No. WA'              => $r['no_wa'] ?? '',
        ];
    }

    public function buildRekapRow(string $nisn, ?string $tahun = null): ?array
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

        $idJ = (int) $j['id'];

        if ($j['kategori'] === 'siswa_aktif') {
            $d = $this->db->table('detail_rencana_siswa')->where('id_jawaban', $idJ)->get()->getRowArray() ?? [];

            return [
                'tab' => 'Rekap_Siswa',
                'row' => [
                    'NISN'                         => $j['nisn'],
                    'Nama Lengkap'                 => $j['nama_lengkap'],
                    'Jurusan'                      => $j['nama_jurusan'],
                    'Kelas / Angkatan'             => $j['kelas'] ?: 'XII (' . $j['tahun_lulus'] . ')',
                    'No. WA'                       => $j['no_wa'] ?? '',
                    'Rencana Setelah Lulus'        => $j['status_utama'],
                    'Target Pekerjaan / Perusahaan' => trim(($d['bidang_kerja_minat'] ?? '') . ($d['target_perusahaan'] ? ' - ' . $d['target_perusahaan'] : '')),
                    'Lokasi Kerja'                 => $d['preferensi_lokasi'] ?? '',
                    'Target Kampus'                => trim(($d['target_jenis_kampus'] ?? '') . ($d['target_nama_kampus'] ? ' - ' . $d['target_nama_kampus'] : '')),
                    'Target Jurusan Kuliah'        => $d['target_prodi'] ?? '',
                    'Siap Disalurkan BKK?'         => $d['siap_salur_bkk'] ?? '',
                    'Waktu Isi'                    => $j['created_at'] ?? '',
                ],
            ];
        }

        $jabatanProdi = '';
        $kesesuaian   = '';
        if (in_array($j['status_utama'], ['bekerja', 'bekerja_kuliah'], true)) {
            $b = $this->db->table('detail_bekerja')->where('id_jawaban', $idJ)->get()->getRowArray();
            if ($b) {
                $jabatanProdi = $b['jabatan'];
                $kesesuaian   = $b['keselarasan_jurusan'];
            }
        } elseif (in_array($j['status_utama'], ['kuliah', 'wirausaha_kuliah'], true)) {
            $k = $this->db->table('detail_kuliah')->where('id_jawaban', $idJ)->get()->getRowArray();
            if ($k) {
                $jabatanProdi = $k['jenjang'] . ' ' . $k['program_studi'];
                $kesesuaian   = $k['keselarasan_jurusan'];
            }
        } elseif ($j['status_utama'] === 'wirausaha') {
            $w = $this->db->table('detail_wirausaha')->where('id_jawaban', $idJ)->get()->getRowArray();
            if ($w) {
                $jabatanProdi = $w['bidang_usaha'];
                $kesesuaian   = $w['keselarasan_jurusan'];
            }
        }

        return [
            'tab' => 'Rekap_Alumni',
            'row' => [
                'NISN'                    => $j['nisn'],
                'Nama Lengkap'            => $j['nama_lengkap'],
                'Jurusan'                 => $j['nama_jurusan'],
                'Tahun Lulus'             => (string) $j['tahun_lulus'],
                'No. WA'                  => $j['no_wa'] ?? '',
                'Status Utama'            => $j['status_utama'],
                'Keterangan Hasil'        => $this->formatKeteranganHasil($j),
                'Jabatan / Prodi / Bidang' => $jabatanProdi,
                'Kesesuaian Jurusan'      => $kesesuaian,
                'Waktu Isi'               => $j['created_at'] ?? '',
            ],
        ];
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
        if (! function_exists('curl_init')) {
            return ['ok' => false, 'message' => 'Ekstensi cURL PHP tidak aktif.'];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);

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
        if (! function_exists('curl_init')) {
            return ['ok' => false, 'message' => 'Ekstensi cURL PHP tidak aktif.'];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 8,
        ]);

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
