<?php

namespace App\Controllers;

use App\Libraries\GoogleSheetsSync;
use CodeIgniter\Database\BaseConnection;

/**
 * Panel Admin BKK & Operator Sekolah:
 * - Role-based access (`admin_bkk`, `operator`)
 * - Kelola Lowongan Kerja (Bursa Karir) + upload poster
 * - Rekap partisipasi & status Tracer Study
 */
class AdminBkkController extends BaseController
{
    private const SESSION_USER    = 'bkk_user';
    private const REMEMBER_COOKIE = 'bkk_remember';
    private const REMEMBER_TTL    = 2592000; // 30 hari

    protected BaseConnection $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    public function login()
    {
        if (session()->has(self::SESSION_USER) || $this->pulihkanRemember()) {
            return redirect()->to('/admin/bursa-karir');
        }

        return view('admin/login', [
            'tahunSurvei' => (int) date('Y'),
        ]);
    }

    public function prosesLogin()
    {
        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        // Anti brute-force: per IP dan per username
        if (! $this->lajuAman('admin-ip|' . $this->request->getIPAddress(), 20, 600)
            || ! $this->lajuAman('admin-user|' . strtolower($username), 6, 600)) {
            return redirect()->to('/admin/login')->with('error', 'Terlalu banyak percobaan login. Coba lagi dalam 10 menit.');
        }

        if ($username === '' || $password === '') {
            return redirect()->to('/admin/login')->with('error', 'Username dan password wajib diisi.')->with('username_lama', $username);
        }

        $user = $this->db->table('users')->where('username', $username)->get()->getRowArray();

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            return redirect()->to('/admin/login')->with('error', 'Username atau password salah.')->with('username_lama', $username);
        }

        session()->regenerate(); // cegah session fixation
        $this->mulaiSesiAdmin($user);

        if ($this->request->getPost('remember') === '1') {
            $this->setRememberCookie($user);
        }

        return redirect()->to('/admin/bursa-karir');
    }

    private function mulaiSesiAdmin(array $user): void
    {
        session()->set(self::SESSION_USER, [
            'id'           => (int) $user['id'],
            'username'     => $user['username'],
            'nama_lengkap' => $user['nama_lengkap'],
            'role'         => $user['role'],
        ]);
    }

    public function logout()
    {
        session()->remove(self::SESSION_USER);
        $this->hapusRememberCookie();

        return redirect()->to('/admin/login')->with('success', 'Anda telah keluar dari panel BKK.');
    }

    public function index()
    {
        if ($redirect = $this->wajibRole(['admin_bkk', 'operator'])) {
            return $redirect;
        }

        $tahun = date('Y');

        $lowongan = $this->db->table('lowongan_kerja')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $jurusan = $this->db->table('jurusan')->orderBy('nama_jurusan')->get()->getResultArray();

        $stats = [
            'loker_aktif'      => $this->db->table('lowongan_kerja')->where('status', 'aktif')->countAllResults(),
            'total_responden'  => $this->db->table('responden')->countAllResults(),
            'sudah_isi_tracer' => $this->db->table('tracer_jawaban')->where('tahun_survei', $tahun)->countAllResults(),
        ];

        $rekapRows = $this->db->table('tracer_jawaban t')
            ->select('t.*, r.nik, r.nama_lengkap, r.jenis_kelamin, r.kategori, r.tahun_lulus, r.kelas, r.no_wa, r.email, r.provinsi, r.kabupaten, j.nama_jurusan')
            ->join('responden r', 'r.nisn = t.nisn')
            ->join('jurusan j', 'j.id = r.id_jurusan', 'left')
            ->where('t.tahun_survei', $tahun)
            ->orderBy('t.created_at', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();

        $sync        = new GoogleSheetsSync($this->db);
        $rekapTracer = [];
        foreach ($rekapRows as $r) {
            $r['keterangan_hasil'] = $sync->formatKeteranganHasil($r);
            $r['detail_lengkap']   = $sync->ambilDetailRekapLengkap($r);
            $rekapTracer[]         = $r;
        }

        return view('admin/bursa_karir', [
            'tahunSurvei' => (int) $tahun,
            'user'        => session()->get(self::SESSION_USER),
            'lowongan'    => $lowongan,
            'jurusan'     => $jurusan,
            'stats'       => $stats,
            'rekapTracer' => $rekapTracer,
            'syncCfg'     => $sync->getSettings(),
        ]);
    }

    public function simpanLoker()
    {
        if ($redirect = $this->wajibRole(['admin_bkk', 'operator'])) {
            return $redirect;
        }

        $id = (int) $this->request->getPost('id');

        $rules = [
            'judul_posisi'     => ['label' => 'Judul Posisi', 'rules' => 'required|max_length[150]'],
            'nama_perusahaan'  => ['label' => 'Nama Perusahaan', 'rules' => 'required|max_length[150]'],
            'lokasi'           => ['label' => 'Lokasi', 'rules' => 'required|max_length[100]'],
            'kategori_jurusan' => ['label' => 'Kategori Jurusan', 'rules' => 'required|max_length[100]'],
            'pendidikan_min'   => ['label' => 'Pendidikan Minimal', 'rules' => 'permit_empty|max_length[100]'],
            'gaji'             => ['label' => 'Gaji / Benefit', 'rules' => 'permit_empty|max_length[100]'],
            'deskripsi_syarat' => ['label' => 'Persyaratan', 'rules' => 'required|string'],
            'kontak_wa'        => ['label' => 'Nomor WhatsApp HRD', 'rules' => 'permit_empty|max_length[30]'],
            'link_lamar'       => ['label' => 'Link Pendaftaran', 'rules' => 'permit_empty|valid_url_strict[https,http]|max_length[255]'],
            'email_lamar'      => ['label' => 'Email HRD', 'rules' => 'permit_empty|valid_email|max_length[100]'],
            'status'           => ['label' => 'Status', 'rules' => 'required|in_list[aktif,tutup]'],
        ];

        $filePoster = $this->request->getFile('poster_gambar');
        if ($filePoster && $filePoster->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules['poster_gambar'] = [
                'label' => 'Poster Loker',
                'rules' => 'uploaded[poster_gambar]|is_image[poster_gambar]|ext_in[poster_gambar,jpg,jpeg,png,webp]|mime_in[poster_gambar,image/jpg,image/jpeg,image/png,image/webp]|max_size[poster_gambar,3072]',
            ];
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $wa = preg_replace('/\D/', '', (string) $this->request->getPost('kontak_wa'));
        if ($wa !== '' && str_starts_with($wa, '0')) {
            $wa = '62' . substr($wa, 1);
        }

        $gajiPilih = trim((string) $this->request->getPost('gaji'));
        $gajiFinal = $gajiPilih === 'Lainnya'
            ? $this->nullIfEmpty($this->request->getPost('gaji_lainnya'))
            : ($gajiPilih !== '' ? $gajiPilih : null);

        $now  = date('Y-m-d H:i:s');
        $data = [
            'judul_posisi'     => trim((string) $this->request->getPost('judul_posisi')),
            'nama_perusahaan'  => trim((string) $this->request->getPost('nama_perusahaan')),
            'lokasi'           => trim((string) $this->request->getPost('lokasi')),
            'kategori_jurusan' => trim((string) $this->request->getPost('kategori_jurusan')),
            'pendidikan_min'   => $this->nullIfEmpty($this->request->getPost('pendidikan_min')),
            'gaji'             => $gajiFinal,
            'deskripsi_syarat' => trim((string) $this->request->getPost('deskripsi_syarat')),
            'kontak_wa'        => $wa !== '' ? $wa : null,
            'link_lamar'       => $this->nullIfEmpty($this->request->getPost('link_lamar')),
            'email_lamar'      => $this->nullIfEmpty($this->request->getPost('email_lamar')),
            'status'           => (string) $this->request->getPost('status'),
            'updated_at'       => $now,
        ];

        if ($filePoster && $filePoster->isValid() && ! $filePoster->hasMoved()) {
            $targetDir = FCPATH . 'images' . DIRECTORY_SEPARATOR . 'loker';
            if (! is_dir($targetDir)) {
                mkdir($targetDir, 0775, true);
            }
            $newName = $filePoster->getRandomName();
            $filePoster->move($targetDir, $newName);
            $data['poster_gambar'] = 'images/loker/' . $newName;
        }

        if ($id > 0) {
            $this->db->table('lowongan_kerja')->where('id', $id)->update($data);
            $msg = 'Data lowongan kerja berhasil diperbarui.';
        } else {
            $data['created_at'] = $now;
            $this->db->table('lowongan_kerja')->insert($data);
            $msg = 'Lowongan kerja baru berhasil ditambahkan.';
        }

        return redirect()->to('/admin/bursa-karir')->with('success', $msg);
    }

    public function toggleStatus(int $id)
    {
        if ($redirect = $this->wajibRole(['admin_bkk', 'operator'])) {
            return $redirect;
        }

        $row = $this->db->table('lowongan_kerja')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return redirect()->to('/admin/bursa-karir')->with('error', 'Lowongan tidak ditemukan.');
        }

        $nextStatus = $row['status'] === 'aktif' ? 'tutup' : 'aktif';
        $this->db->table('lowongan_kerja')->where('id', $id)->update([
            'status'     => $nextStatus,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/admin/bursa-karir')->with('success', 'Status lowongan diubah menjadi ' . strtoupper($nextStatus) . '.');
    }

    public function hapusLoker(int $id)
    {
        if ($redirect = $this->wajibRole(['admin_bkk'])) {
            return $redirect;
        }

        $this->db->table('lowongan_kerja')->where('id', $id)->delete();

        return redirect()->to('/admin/bursa-karir')->with('success', 'Lowongan berhasil dihapus.');
    }

    // =====================================================================
    // SINKRONISASI 2 ARAH GOOGLE SPREADSHEET & CSV MASTER
    // =====================================================================

    public function simpanSyncSettings()
    {
        if ($redirect = $this->wajibRole(['admin_bkk'])) {
            return $redirect;
        }

        $sheetUrl   = trim((string) $this->request->getPost('spreadsheet_url'));
        $webhookUrl = trim((string) $this->request->getPost('webhook_url'));
        $secret     = trim((string) $this->request->getPost('sync_secret'));

        // Hanya izinkan domain Google resmi (cegah SSRF & javascript: URL)
        if ($sheetUrl !== '' && ! $this->urlDomainResmi($sheetUrl, ['docs.google.com'])) {
            return redirect()->to('/admin/bursa-karir')->with('error', 'Link Spreadsheet harus berupa https://docs.google.com/spreadsheets/...');
        }
        if ($webhookUrl !== '' && ! $this->urlDomainResmi($webhookUrl, ['script.google.com'])) {
            return redirect()->to('/admin/bursa-karir')->with('error', 'URL Web App harus berupa https://script.google.com/macros/s/.../exec');
        }
        if ($secret !== '' && strlen($secret) < 12) {
            return redirect()->to('/admin/bursa-karir')->with('error', 'Sync Secret minimal 12 karakter agar tidak mudah ditebak.');
        }

        $this->db->table('pengaturan_sync')->where('id', 1)->update([
            'spreadsheet_url' => $sheetUrl !== '' ? $sheetUrl : null,
            'webhook_url'     => $webhookUrl !== '' ? $webhookUrl : null,
            'sync_secret'     => $secret !== '' ? $secret : 'smedaka_sync_2026',
        ]);

        return redirect()->to('/admin/bursa-karir')->with('success', 'Pengaturan Google Spreadsheet berhasil disimpan.');
    }

    public function syncPull()
    {
        if ($redirect = $this->wajibRole(['admin_bkk', 'operator'])) {
            return $redirect;
        }

        $res = (new GoogleSheetsSync($this->db))->pullFromSheets();

        return redirect()->to('/admin/bursa-karir#rekap')
            ->with('active_tab', 'rekap')
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function syncPushAll()
    {
        if ($redirect = $this->wajibRole(['admin_bkk', 'operator'])) {
            return $redirect;
        }

        $res = (new GoogleSheetsSync($this->db))->pushAll();

        return redirect()->to('/admin/bursa-karir#rekap')
            ->with('active_tab', 'rekap')
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function exportCsv(string $tab)
    {
        if ($redirect = $this->wajibRole(['admin_bkk', 'operator'])) {
            return $redirect;
        }

        $sync  = new GoogleSheetsSync($this->db);
        $tahun = date('Y');
        $rows  = [];

        if ($tab === 'master') {
            $filename = 'Master_NISN_' . $tahun . '.csv';
            foreach ($this->db->table('responden')->select('nisn')->get()->getResultArray() as $r) {
                if ($m = $sync->buildMasterRow($r['nisn'])) {
                    $rows[] = $m;
                }
            }
        } elseif ($tab === 'alumni' || $tab === 'siswa') {
            $katTarget = $tab === 'siswa' ? 'siswa_aktif' : 'alumni';
            $filename  = ($tab === 'siswa' ? 'Rekap_Siswa_' : 'Rekap_Alumni_') . $tahun . '.csv';
            $list      = $this->db->table('tracer_jawaban t')
                ->select('t.nisn')
                ->join('responden r', 'r.nisn = t.nisn')
                ->where('t.tahun_survei', $tahun)
                ->where('r.kategori', $katTarget)
                ->orderBy('t.created_at', 'DESC')
                ->get()
                ->getResultArray();
            foreach ($list as $item) {
                if ($rekap = $sync->buildRekapRow($item['nisn'], $tahun)) {
                    $rows[] = $rekap['row'];
                }
            }
        } else {
            return redirect()->to('/admin/bursa-karir')->with('error', 'Jenis export tidak dikenal.');
        }

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        if ($rows !== []) {
            fputcsv($fh, array_keys($rows[0]), ',', '"', '\\');
            foreach ($rows as $row) {
                fputcsv($fh, $row, ',', '"', '\\');
            }
        } else {
            fputcsv($fh, ['Info']);
            fputcsv($fh, ['Belum ada data untuk diekspor']);
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($csv);
    }

    /**
     * @param list<string> $allowedRoles
     */
    private function wajibRole(array $allowedRoles)
    {
        if (! session()->has(self::SESSION_USER)) {
            $this->pulihkanRemember();
        }

        $user = session()->get(self::SESSION_USER);
        if (! $user) {
            return redirect()->to('/admin/login')->with('error', 'Silakan login sebagai Admin BKK terlebih dahulu.');
        }
        if (! in_array($user['role'] ?? '', $allowedRoles, true)) {
            return redirect()->to('/admin/bursa-karir')->with('error', 'Role Anda tidak memiliki izin untuk aksi ini.');
        }

        return null;
    }

    private function setRememberCookie(array $user): void
    {
        $exp     = time() + self::REMEMBER_TTL;
        $payload = $user['id'] . '|' . $exp;
        $sig     = hash_hmac('sha256', $payload, $this->rememberKey($user));

        setcookie(self::REMEMBER_COOKIE, base64_encode($payload . '|' . $sig), [
            'expires'  => $exp,
            'path'     => '/',
            'secure'   => $this->request->isSecure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function hapusRememberCookie(): void
    {
        setcookie(self::REMEMBER_COOKIE, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'secure'   => $this->request->isSecure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function pulihkanRemember(): bool
    {
        $raw = (string) ($this->request->getCookie(self::REMEMBER_COOKIE) ?? '');
        if ($raw === '' || strlen($raw) > 300) {
            return false;
        }

        $decoded = base64_decode($raw, true);
        $parts   = $decoded === false ? [] : explode('|', $decoded);
        if (count($parts) !== 3 || ! ctype_digit($parts[0]) || ! ctype_digit($parts[1])) {
            return false;
        }

        [$userId, $exp, $sig] = $parts;
        if ((int) $exp < time()) {
            $this->hapusRememberCookie();

            return false;
        }

        $user = $this->db->table('users')->where('id', (int) $userId)->get()->getRowArray();
        if (! $user) {
            return false;
        }

        // Kunci HMAC diturunkan dari hash password user -> cookie otomatis hangus bila password diganti
        $expected = hash_hmac('sha256', $userId . '|' . $exp, $this->rememberKey($user));
        if (! hash_equals($expected, $sig)) {
            return false;
        }

        session()->regenerate();
        $this->mulaiSesiAdmin($user);

        return true;
    }

    private function rememberKey(array $user): string
    {
        return hash('sha256', $user['password_hash'] . '|' . (string) env('encryption.key', ''));
    }

    private function urlDomainResmi(string $url, array $hostDiizinkan): bool
    {
        $p = parse_url($url);

        return is_array($p)
            && ($p['scheme'] ?? '') === 'https'
            && in_array(strtolower((string) ($p['host'] ?? '')), $hostDiizinkan, true);
    }

    private function nullIfEmpty(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? $trimmed : null;
    }
}
