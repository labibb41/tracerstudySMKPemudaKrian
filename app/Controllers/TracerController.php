<?php

namespace App\Controllers;

use App\Libraries\GoogleSheetsSync;
use CodeIgniter\Database\BaseConnection;

/**
 * Alur publik Tracer Study SMK (Direktorat SMK Kemendikdasmen):
 *   1. Login (`/`)            : Alumni via NISN (lulusan 1 tahun terakhir) / NIK (lulusan > 1 tahun), atau Siswa SMK via NISN
 *   2. Pengantar (`/pengantar`): Kata pengantar, tujuan, dan petunjuk pengisian
 *   3. Kuesioner (`/isi-kuesioner`) 3 Step:
 *      - Step 1: Data Lulusan (Update Data Pribadi & Aktivitas Utama)
 *      - Step 2: Detail Aktivitas (Form Lulusan Bekerja 16 pertanyaan / Kuliah / Wirausaha)
 *      - Step 3: Umpan Balik (Evaluasi pembelajaran & layanan BKK)
 *   4. Selesai (`/selesai`)
 */
class TracerController extends BaseController
{
    private const SESSION_AUTH      = 'tracer_auth';
    private const SESSION_PENGANTAR = 'tracer_pengantar_ok';

    /** Rentang maksimum tahun lulus alumni yang dapat dipilih saat login NIK. */
    private const RENTANG_TAHUN_ALUMNI = 20;

    /** 15 aspek penilaian objektif Step 3 Umpan Balik (standar Tracer Study SMK Kemendikdasmen). */
    public const ASPEK_UMPAN_BALIK = [
        1  => 'Fasilitas pembelajaran (ruang kelas, bengkel/laboratorium, peralatan praktik)',
        2  => 'Pembelajaran teori',
        3  => 'Pembelajaran praktik / keterampilan',
        4  => 'Bimbingan karir',
        5  => 'Pembelajaran terkait budaya kerja (disiplin, K3, etika industri)',
        6  => 'Kompetensi dan kualitas guru / tenaga pendidik',
        7  => 'Kesesuaian kurikulum dan materi ajar dengan kebutuhan industri',
        8  => 'Pelaksanaan Praktik Kerja Lapangan (PKL / Prakerin)',
        9  => 'Penanaman karakter, kejujuran, dan etos kerja',
        10 => 'Pembelajaran kewirausahaan dan kemandirian',
        11 => 'Pembinaan keterampilan komunikasi dan kerja sama tim (soft skills)',
        12 => 'Pemanfaatan teknologi informasi dan digital dalam pembelajaran',
        13 => 'Layanan Bursa Kerja Khusus (BKK) dan informasi lowongan kerja',
        14 => 'Pelaksanaan Uji Kompetensi Keahlian (UKK) / sertifikasi kompetensi',
        15 => 'Kesiapan kerja dan daya saing lulusan secara keseluruhan',
    ];

    public const SKALA_UMPAN_BALIK = [
        1 => 'Belum memenuhi kebutuhan dunia kerja/usaha',
        2 => 'Mendekati kebutuhan dunia kerja/usaha',
        3 => 'Memenuhi kebutuhan dunia kerja/usaha',
        4 => 'Melampaui kebutuhan dunia kerja/usaha',
    ];

    protected BaseConnection $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    // =====================================================================
    // LANGKAH 1 — LOGIN
    // =====================================================================

    public function index()
    {
        return view('tracer/cek_nisn', [
            'tahunSurvei'    => (int) date('Y'),
            'tahunLulusBaru' => $this->tahunLulusBaru(),
        ]);
    }

    public function cekData()
    {
        // Batasi percobaan per IP (anti brute-force / pemindaian otomatis)
        if (! $this->lajuAman('login-ip|' . $this->request->getIPAddress(), 40, 300)) {
            return $this->gagalLogin('Terlalu banyak percobaan masuk. Silakan coba lagi dalam beberapa menit.');
        }

        $peran  = (string) $this->request->getPost('peran');
        $metode = (string) $this->request->getPost('metode');

        if ($peran === 'siswa') {
            $metode = 'nisn';
        }

        if (! in_array($peran, ['alumni', 'siswa'], true) || ! in_array($metode, ['nisn', 'nik'], true)) {
            return $this->gagalLogin('Peran atau metode login tidak valid.');
        }

        $rules = $metode === 'nisn'
            ? ['nisn' => ['label' => 'NISN', 'rules' => 'required|numeric|exact_length[10]']]
            : ['nik' => ['label' => 'NIK', 'rules' => 'required|numeric|exact_length[16]']];

        if (! $this->validate($rules)) {
            return $this->gagalLogin(implode(' ', $this->validator->getErrors()));
        }

        $tglLahir = $this->ambilTanggalLahir();
        if ($tglLahir === null) {
            return $this->gagalLogin('Tanggal lahir tidak valid. Pilih tanggal, bulan, dan tahun lahir dengan benar.');
        }

        $identitas = trim((string) $this->request->getPost($metode));

        // Batasi percobaan per identitas (menghambat penebakan tanggal lahir untuk satu NISN/NIK)
        if (! $this->lajuAman('login-id|' . $metode . '|' . $identitas, 8, 600)) {
            return $this->gagalLogin('Terlalu banyak percobaan untuk data tersebut. Coba lagi dalam 10 menit atau hubungi BKK sekolah.');
        }

        $pesanUmum      = 'Data tidak ditemukan atau tanggal lahir tidak sesuai dengan data sekolah. Periksa kembali NISN/NIK dan tanggal lahir Anda.';
        $tahunLulusBaru = $this->tahunLulusBaru();
        $auth           = [
            'peran'     => $peran,
            'metode'    => $metode,
            'tgl_lahir' => $tglLahir,
            'nisn'      => null,
            'nik'       => null,
            'is_new'    => false,
        ];

        if ($metode === 'nisn') {
            $responden = $this->db->table('responden')
                ->where('nisn', $identitas)
                ->get()
                ->getRowArray();

            // Identitas diverifikasi lebih dulu (ada & tanggal lahir cocok) sebelum petunjuk detail diberikan,
            // supaya pesan error tidak membocorkan apakah sebuah NISN terdaftar atau tidak.
            if (! $responden || (! empty($responden['tgl_lahir']) && $responden['tgl_lahir'] !== $tglLahir)) {
                return $this->gagalLogin($pesanUmum);
            }

            if ($peran === 'siswa') {
                if ($responden['kategori'] !== 'siswa_aktif') {
                    return $this->gagalLogin('NISN tersebut terdaftar sebagai alumni. Silakan masuk melalui tab "Alumni".');
                }
            } else {
                if ($responden['kategori'] !== 'alumni') {
                    return $this->gagalLogin('NISN tersebut terdaftar sebagai siswa aktif. Silakan masuk melalui tab "SMK".');
                }
                if (! empty($responden['tahun_lulus']) && (int) $responden['tahun_lulus'] !== $tahunLulusBaru) {
                    return $this->gagalLogin(
                        'Login NISN hanya untuk lulusan tahun ' . $tahunLulusBaru . '. Anda tercatat lulus tahun '
                        . $responden['tahun_lulus'] . ', silakan gunakan "Login pakai NIK".'
                    );
                }
            }

            $auth['nisn'] = $responden['nisn'];
            $auth['nik']  = $responden['nik'];
        } else {
            $responden = $this->db->table('responden')->where('nik', $identitas)->get()->getRowArray();

            if ($responden) {
                if (! empty($responden['tgl_lahir']) && $responden['tgl_lahir'] !== $tglLahir) {
                    return $this->gagalLogin($pesanUmum);
                }
                if ($responden['kategori'] !== 'alumni') {
                    return $this->gagalLogin('NIK tersebut terdaftar sebagai siswa aktif. Silakan masuk melalui tab "SMK".');
                }
                $auth['nisn'] = $responden['nisn'];
            } else {
                // Alumni lama belum terdaftar di sekolah -> melengkapi identitas di Step 1 Kuesioner
                $auth['is_new'] = true;
            }

            $auth['nik'] = $identitas;
        }

        if ($auth['nisn'] !== null && $this->sudahMengisi($auth['nisn'])) {
            return $this->gagalLogin('Anda sudah mengisi Tracer Study tahun ' . date('Y') . '. Terima kasih atas partisipasi Anda.');
        }

        $this->resetSesi();
        session()->regenerate(); // cegah session fixation
        session()->set(self::SESSION_AUTH, $auth);

        return redirect()->to('/pengantar');
    }

    // =====================================================================
    // LANGKAH 2 — PENGANTAR
    // =====================================================================

    public function pengantar()
    {
        $auth = session()->get(self::SESSION_AUTH);
        if (! $auth) {
            return redirect()->to('/tracer')->with('error', 'Silakan masuk terlebih dahulu.');
        }

        $responden = $this->muatDataResponden($auth);
        if ($responden === null) {
            $this->resetSesi();

            return redirect()->to('/tracer')->with('error', 'Data responden tidak ditemukan. Silakan masuk kembali.');
        }

        return view('tracer/pengantar', [
            'auth'        => $auth,
            'responden'   => $responden,
            'tahunSurvei' => (int) date('Y'),
        ]);
    }

    public function mulaiSurvey()
    {
        if (! session()->get(self::SESSION_AUTH)) {
            return redirect()->to('/tracer');
        }

        session()->set(self::SESSION_PENGANTAR, true);

        return redirect()->to('/isi-kuesioner');
    }

    // =====================================================================
    // LANGKAH 3 — FORM KUESIONER 3 STEP
    // =====================================================================

    public function formKuesioner()
    {
        $auth = session()->get(self::SESSION_AUTH);
        if (! $auth) {
            return redirect()->to('/tracer')->with('error', 'Silakan masuk terlebih dahulu.');
        }
        if (! session()->get(self::SESSION_PENGANTAR)) {
            return redirect()->to('/pengantar');
        }

        $responden = $this->muatDataResponden($auth);
        if ($responden === null) {
            $this->resetSesi();

            return redirect()->to('/tracer')->with('error', 'Data responden tidak valid. Silakan masuk kembali.');
        }

        return view('tracer/form_kuesioner', [
            'auth'           => $auth,
            'responden'      => $responden,
            'jurusan'        => $this->db->table('jurusan')->orderBy('nama_jurusan')->get()->getResultArray(),
            'opsiTahun'      => $this->opsiTahunLulus($auth, $responden),
            'kunciTahun'     => $this->tahunLulusTerkunci($auth, $responden),
            'tahunSurvei'    => (int) date('Y'),
            'aspekUmpan'     => self::ASPEK_UMPAN_BALIK,
            'skalaUmpan'     => self::SKALA_UMPAN_BALIK,
        ]);
    }

    public function simpanKuesioner()
    {
        $auth = session()->get(self::SESSION_AUTH);
        if (! $auth || ! session()->get(self::SESSION_PENGANTAR)) {
            return redirect()->to('/tracer')->with('error', 'Sesi pengisian telah berakhir. Silakan masuk kembali.');
        }

        // Anti spam pengiriman massal (60/jam per IP, longgar agar aman untuk jaringan sekolah yang berbagi IP)
        if (! $this->lajuAman('submit-ip|' . $this->request->getIPAddress(), 60, 3600)) {
            return redirect()->back()->withInput()->with('error', 'Terlalu banyak pengiriman dari jaringan Anda. Coba lagi beberapa saat.');
        }

        $tahunBerjalan = date('Y');
        if (! $auth['is_new'] && $auth['nisn'] !== null && $this->sudahMengisi($auth['nisn'])) {
            $this->resetSesi();

            return redirect()->to('/tracer')->with('error', 'Kuesioner Anda untuk tahun ' . $tahunBerjalan . ' sudah tercatat sebelumnya.');
        }

        $respondenSaatIni = $this->muatDataResponden($auth);
        $kunciTahun       = $this->tahunLulusTerkunci($auth, $respondenSaatIni);
        $opsiTahun        = $this->opsiTahunLulus($auth, $respondenSaatIni);
        $statusUtama      = (string) $this->request->getPost('status_utama');

        // --- Validasi Step 1: Data Lulusan & Aktivitas Utama ---
        $isSiswa = $auth['peran'] === 'siswa';
        $rules = [
            'nama_lengkap'         => ['label' => 'Nama Lengkap', 'rules' => 'required|max_length[150]'],
            'jenis_kelamin'        => ['label' => 'Jenis Kelamin', 'rules' => 'required|in_list[L,P]'],
            'id_jurusan'           => ['label' => 'Kompetensi Keahlian', 'rules' => 'required|is_natural_no_zero|is_not_unique[jurusan.id]'],
            'status_perkawinan'    => ['label' => 'Status Perkawinan', 'rules' => $isSiswa ? 'permit_empty|max_length[30]' : 'required|in_list[Belum Menikah,Menikah,Cerai Hidup,Cerai Mati]'],
            'negara'               => ['label' => 'Negara Tempat Tinggal', 'rules' => 'required|max_length[100]'],
            'provinsi'             => ['label' => 'Provinsi Tempat Tinggal', 'rules' => 'required|max_length[100]'],
            'kabupaten'            => ['label' => 'Kabupaten/Kota Tempat Tinggal', 'rules' => 'required|max_length[100]'],
            'no_wa'                => ['label' => 'No. HP/WhatsApp', 'rules' => 'required|numeric|min_length[9]|max_length[20]'],
            'email'                => ['label' => 'Email', 'rules' => 'permit_empty|valid_email|max_length[100]'],
            'status_utama'         => ['label' => 'Aktivitas Utama', 'rules' => 'required|in_list[bekerja,kuliah,wirausaha,bekerja_kuliah,wirausaha_kuliah,belum_bekerja]'],
            // --- Validasi Step 3: Umpan Balik (15 Aspek Objektif) ---
            'saran_sekolah'        => ['label' => 'Saran Sekolah', 'rules' => 'permit_empty|string'],
        ];

        foreach (self::ASPEK_UMPAN_BALIK as $no => $labelAspek) {
            $rules['umpan_balik.' . $no] = [
                'label' => 'Umpan Balik (' . $no . ') ' . $labelAspek,
                'rules' => 'required|in_list[1,2,3,4]',
            ];
        }

        if (! $kunciTahun) {
            $rules['tahun_lulus'] = ['label' => 'Tahun Lulus', 'rules' => 'required|in_list[' . implode(',', $opsiTahun) . ']'];
        }
        if ($auth['metode'] !== 'nik') {
            $rules['nik'] = ['label' => 'NIK', 'rules' => 'permit_empty|numeric|exact_length[16]'];
        }
        if ($auth['is_new']) {
            $rules['nisn'] = ['label' => 'NISN', 'rules' => 'permit_empty|numeric|exact_length[10]'];
        }

        // --- Validasi Step 2: Detail Aktivitas ---
        $isBekerja   = in_array($statusUtama, ['bekerja', 'bekerja_kuliah'], true);
        $isKuliah    = in_array($statusUtama, ['kuliah', 'bekerja_kuliah', 'wirausaha_kuliah'], true);
        $isWirausaha = in_array($statusUtama, ['wirausaha', 'wirausaha_kuliah'], true);
        $isBelum     = ($statusUtama === 'belum_bekerja');

        if ($isBelum) {
            $rules['alasan_belum'] = ['label' => 'Alasan', 'rules' => 'required|max_length[255]'];
        }

        if ($isSiswa) {
            $rules['kelas'] = ['label' => 'Kelas / Angkatan', 'rules' => 'permit_empty|max_length[50]'];
            if ($isBekerja) {
                $rules['siswa_bidang_kerja']   = ['label' => 'Bidang Pekerjaan Diminati', 'rules' => 'required|max_length[100]'];
                $rules['siswa_target_pt']      = ['label' => 'Target Perusahaan', 'rules' => 'permit_empty|max_length[150]'];
                $rules['siswa_lokasi_kerja']   = ['label' => 'Preferensi Lokasi Kerja', 'rules' => 'required|max_length[100]'];
                $rules['siswa_siap_bkk']       = ['label' => 'Kesediaan Disalurkan BKK', 'rules' => 'required|in_list[Ya,Tidak]'];
            }
            if ($isKuliah) {
                $rules['siswa_jenis_kampus']   = ['label' => 'Target Jenis Kampus', 'rules' => 'required|max_length[60]'];
                $rules['siswa_nama_kampus']    = ['label' => 'Nama Kampus Tujuan', 'rules' => 'permit_empty|max_length[150]'];
                $rules['siswa_prodi']          = ['label' => 'Program Studi Tujuan', 'rules' => 'required|max_length[100]'];
                $rules['siswa_selaras_kuliah'] = ['label' => 'Kesesuaian Jurusan', 'rules' => 'required|max_length[60]'];
                $rules['siswa_jalur_biaya']    = ['label' => 'Rencana Jalur / Biaya', 'rules' => 'required|max_length[80]'];
            }
            if ($isWirausaha) {
                $rules['siswa_bidang_usaha']   = ['label' => 'Bidang Usaha Diminati', 'rules' => 'required|max_length[100]'];
                $rules['siswa_nama_usaha']     = ['label' => 'Rencana Usaha', 'rules' => 'permit_empty|max_length[150]'];
                $rules['siswa_status_usaha']   = ['label' => 'Status Usaha Saat Ini', 'rules' => 'required|max_length[60]'];
            }
        } else {
            if ($isBekerja) {
            $rules += [
                'bekerja_sebelum_lulus' => ['label' => 'Bekerja Sebelum Lulus', 'rules' => 'required|in_list[Ya,Tidak]'],
                'bulan_tahun_kerja'     => ['label' => 'Bulan & Tahun Mulai Kerja', 'rules' => 'required|regex_match[/^\d{4}-(0[1-9]|1[0-2])$/]'],
                'lokasi_kerja'          => ['label' => 'Lokasi Tempat Bekerja', 'rules' => 'required|in_list[Dalam Negeri,Luar Negeri]'],
                'jabatan'               => ['label' => 'Nama Pekerjaan/Jabatan', 'rules' => 'required|max_length[100]'],
                'nama_perusahaan'       => ['label' => 'Nama Tempat Bekerja', 'rules' => 'required|max_length[150]'],
                'nama_atasan'           => ['label' => 'Nama Atasan Langsung', 'rules' => 'permit_empty|max_length[150]'],
                'jabatan_atasan'        => ['label' => 'Jabatan Atasan Langsung', 'rules' => 'permit_empty|max_length[100]'],
                'kontak_atasan'         => ['label' => 'Kontak Atasan Langsung', 'rules' => 'permit_empty|max_length[100]'],
                'jenis_instansi'        => ['label' => 'Jenis Instansi/Perusahaan', 'rules' => 'required|max_length[100]'],
                'jam_kerja_minggu'      => ['label' => 'Rata-rata Jam Kerja per Minggu', 'rules' => 'required|max_length[20]'],
                'rentang_gaji'          => ['label' => 'Gaji/Upah Sebulan', 'rules' => 'required|max_length[60]'],
                'frekuensi_ganti_kerja' => ['label' => 'Frekuensi Ganti Pekerjaan', 'rules' => 'required|in_list[Belum pernah,Satu kali,Dua kali,Tiga kali atau lebih]'],
                'keselarasan_kerja'     => ['label' => 'Keselarasan Jurusan', 'rules' => 'required|in_list[Tidak sesuai,Sesuai]'],
                'kebutuhan_keahlian'    => ['label' => 'Kebutuhan Keahlian SMK', 'rules' => 'required|in_list[Tidak dibutuhkan,Kurang dibutuhkan,Sangat dibutuhkan]'],
                'kesesuaian_pendidikan' => ['label' => 'Tingkat Pendidikan Paling Sesuai', 'rules' => 'required|in_list[Lebih rendah dari SMK (SD/SMP),Tingkat yang sama (SMK/Sederajat),Lebih tinggi dari SMK (Perguruan Tinggi)]'],
            ];
        }

        if ($isKuliah) {
            $rules += [
                'nama_kampus'        => ['label' => 'Nama Kampus', 'rules' => 'required|max_length[150]'],
                'status_kampus'      => ['label' => 'Status Kampus', 'rules' => 'required|in_list[PTN,PTS,Kedinasan]'],
                'jenjang'            => ['label' => 'Jenjang', 'rules' => 'required|in_list[D1,D2,D3,D4,S1]'],
                'program_studi'      => ['label' => 'Program Studi', 'rules' => 'required|max_length[100]'],
                'jalur_masuk'        => ['label' => 'Jalur Masuk', 'rules' => 'permit_empty|max_length[50]'],
                'keselarasan_kuliah' => ['label' => 'Keselarasan Kuliah', 'rules' => 'required|max_length[50]'],
            ];
        }

        if ($isWirausaha) {
            $rules += [
                'nama_usaha'        => ['label' => 'Nama Usaha', 'rules' => 'required|max_length[150]'],
                'bidang_usaha'      => ['label' => 'Bidang Usaha', 'rules' => 'required|max_length[100]'],
                'kepemilikan'       => ['label' => 'Kepemilikan Usaha', 'rules' => 'required|max_length[50]'],
                'punya_nib'         => ['label' => 'Kepemilikan NIB', 'rules' => 'required|in_list[Ya,Tidak]'],
                'tahun_mulai'       => ['label' => 'Tahun Mulai Usaha', 'rules' => 'permit_empty|exact_length[4]|numeric'],
                'jumlah_karyawan'   => ['label' => 'Jumlah Karyawan', 'rules' => 'permit_empty|integer|greater_than_equal_to[0]'],
                'rentang_omzet'     => ['label' => 'Rentang Omzet', 'rules' => 'permit_empty|max_length[50]'],
                'keselarasan_usaha' => ['label' => 'Keselarasan Usaha', 'rules' => 'required|max_length[50]'],
            ];
            }
        }

        $valid = $this->validate($rules);
        $errors = $valid ? [] : $this->validator->getErrors();

        // Validasi khusus dropdown "Lainnya" (jabatan, jam_kerja_minggu), checkbox sumber_info[], dan alasan belum
        $sumberInfoStr = '';
        $jabatanFinal  = '';
        $jamKerjaFinal = 0;
        $alasanFinal   = null;
        $bersediaBk    = null;

        if ($isBelum) {
            $alasanPilih   = trim((string) $this->request->getPost('alasan_belum'));
            $alasanLainnya = trim((string) $this->request->getPost('alasan_belum_lainnya'));
            $alasanDetail  = trim((string) $this->request->getPost('alasan_belum_detail'));

            if ($alasanPilih === 'Lainnya') {
                if ($alasanLainnya === '') {
                    $errors['alasan_belum_lainnya'] = 'Harap tuliskan alasan Anda pada kolom yang tersedia.';
                } else {
                    $alasanFinal = $alasanLainnya;
                }
            } else {
                $alasanFinal = $alasanPilih;
            }

            if ($alasanFinal !== null && $alasanDetail !== '') {
                $alasanFinal .= ' — ' . $alasanDetail;
            }

            $bersediaBk = $this->request->getPost('bersedia_dihubungi_bk') === 'Ya' ? 'Ya' : 'Tidak';
        }

        if (! $isSiswa && $isBekerja) {
            $jabatanPilih   = trim((string) $this->request->getPost('jabatan'));
            $jabatanLainnya = trim((string) $this->request->getPost('jabatan_lainnya'));
            if ($jabatanPilih === 'Lainnya') {
                if ($jabatanLainnya === '') {
                    $errors['jabatan_lainnya'] = 'Harap tuliskan nama pekerjaan/jabatan Anda.';
                } else {
                    $jabatanFinal = $jabatanLainnya;
                }
            } else {
                $jabatanFinal = $jabatanPilih;
            }

            $jamPilih   = trim((string) $this->request->getPost('jam_kerja_minggu'));
            $jamLainnya = trim((string) $this->request->getPost('jam_kerja_lainnya'));
            if ($jamPilih === 'Lainnya') {
                $jamInt = (int) $jamLainnya;
                if ($jamLainnya === '' || ! ctype_digit($jamLainnya) || $jamInt < 1 || $jamInt > 168) {
                    $errors['jam_kerja_lainnya'] = 'Masukkan rata-rata jam kerja per minggu antara 1 hingga 168 jam.';
                } else {
                    $jamKerjaFinal = $jamInt;
                }
            } else {
                $jamInt = (int) $jamPilih;
                if ($jamInt < 1 || $jamInt > 168) {
                    $errors['jam_kerja_minggu'] = 'Pilihan rata-rata jam kerja per minggu tidak valid.';
                } else {
                    $jamKerjaFinal = $jamInt;
                }
            }

            $opsiInstansiValid = [
                'Instansi pemerintah',
                'Lembaga internasional',
                'Lembaga Non-profit (contoh: yayasan/LSM)',
                'Lembaga profit (contoh: perusahaan swasta/BUMN/BUMD)',
                'Koperasi',
                'Usaha perorangan (contoh: toko sembako, warung makan, usaha fotokopi dll)',
                'Rumah tangga (contoh: asisten rumah tangga, sopir pribadi)',
            ];
            $jenisInstansiPost = trim((string) $this->request->getPost('jenis_instansi'));
            if ($jenisInstansiPost !== '' && ! in_array($jenisInstansiPost, $opsiInstansiValid, true)) {
                $errors['jenis_instansi'] = 'Pilihan jenis instansi/perusahaan tidak valid.';
            }

            $opsiGajiValid = ['Lebih dari 1,2 UMP', 'Kurang dari atau sama dengan 1,2 UMP'];
            $gajiPost      = trim((string) $this->request->getPost('rentang_gaji'));
            if ($gajiPost !== '' && ! in_array($gajiPost, $opsiGajiValid, true)) {
                $errors['rentang_gaji'] = 'Pilihan gaji/upah tidak valid.';
            }

            $sumberInfoArr = (array) $this->request->getPost('sumber_info');
            $sumberLainnya = trim((string) $this->request->getPost('sumber_info_lainnya'));
            $hasilSumber   = [];

            foreach ($sumberInfoArr as $item) {
                $item = trim((string) $item);
                if ($item === '') {
                    continue;
                }
                if ($item === 'Lainnya') {
                    if ($sumberLainnya === '') {
                        $errors['sumber_info_lainnya'] = 'Harap tuliskan sumber informasi pekerjaan lainnya.';
                    } else {
                        $hasilSumber[] = 'Lainnya: ' . $sumberLainnya;
                    }
                } else {
                    $hasilSumber[] = $item;
                }
            }

            if ($hasilSumber === [] && ! isset($errors['sumber_info_lainnya'])) {
                $errors['sumber_info'] = 'Pilih minimal satu sumber informasi pekerjaan pertama kali.';
            }

            $sumberInfoStr = implode(', ', $hasilSumber);
        }

        if ($errors !== []) {
            return redirect()->back()->withInput()
                ->with('errors', $errors)
                ->with('error', 'Mohon periksa kembali isian formulir Anda. Pastikan seluruh kolom wajib (*) telah terisi dengan benar.');
        }

        // --- Persiapan Data Responden (Step 1) ---
        $nik = $auth['metode'] === 'nik'
            ? $auth['nik']
            : $this->nullIfEmpty($this->request->getPost('nik'));

        $dataResponden = [
            'nama_lengkap'      => trim((string) $this->request->getPost('nama_lengkap')),
            'jenis_kelamin'     => (string) $this->request->getPost('jenis_kelamin'),
            'id_jurusan'        => (int) $this->request->getPost('id_jurusan'),
            'nik'               => $nik,
            'no_wa'             => trim((string) $this->request->getPost('no_wa')),
            'email'             => $this->nullIfEmpty($this->request->getPost('email')),
            'status_perkawinan' => $isSiswa ? null : trim((string) $this->request->getPost('status_perkawinan')),
            'negara'            => trim((string) $this->request->getPost('negara')),
            'provinsi'          => trim((string) $this->request->getPost('provinsi')),
            'kabupaten'         => trim((string) $this->request->getPost('kabupaten')),
            'sumber_update'     => 'web',
            'updated_at'        => date('Y-m-d H:i:s'),
        ];

        // Lengkapi tgl_lahir ke database jika sebelumnya NULL (import NISN+Nama saja)
        if (! $auth['is_new'] && ! empty($respondenSaatIni['tgl_lahir_db_kosong'])) {
            $dataResponden['tgl_lahir'] = $auth['tgl_lahir'];
        }

        if ($isSiswa && $this->request->getPost('kelas') !== null) {
            $dataResponden['kelas'] = $this->nullIfEmpty($this->request->getPost('kelas'));
        }

        if (! $kunciTahun) {
            $dataResponden['tahun_lulus'] = (int) $this->request->getPost('tahun_lulus');
        }

        $kunci = $auth['nisn'];
        $isNew = (bool) $auth['is_new'];

        if ($isNew) {
            $nisnInput = $this->nullIfEmpty($this->request->getPost('nisn'));
            if ($nisnInput !== null) {
                $existing = $this->db->table('responden')->where('nisn', $nisnInput)->get()->getRowArray();
                if ($existing) {
                    if ($existing['tgl_lahir'] !== $auth['tgl_lahir'] || $existing['kategori'] !== 'alumni'
                        || ($existing['nik'] !== null && $existing['nik'] !== $nik)) {
                        return redirect()->back()->withInput()
                            ->with('error', 'NISN tersebut sudah terdaftar dengan identitas berbeda. Hubungi BKK sekolah untuk verifikasi.');
                    }
                    $kunci = $existing['nisn'];
                    $isNew = false;
                } else {
                    $kunci = $nisnInput;
                }
            } else {
                $kunci = $nik;
            }
        }

        if ($nik !== null) {
            $nikDipakai = $this->db->table('responden')
                ->where('nik', $nik)
                ->where('nisn !=', $kunci)
                ->countAllResults();

            if ($nikDipakai > 0) {
                return redirect()->back()->withInput()
                    ->with('error', 'NIK tersebut sudah digunakan responden lain. Hubungi BKK sekolah untuk verifikasi.');
            }
        }

        if ($this->sudahMengisi($kunci)) {
            $this->resetSesi();

            return redirect()->to('/tracer')->with('error', 'Anda sudah mengisi Tracer Study tahun ' . $tahunBerjalan . '.');
        }

        // --- Simpan Transaksi ke Database ---
        $now          = date('Y-m-d H:i:s');
        $saranSekolah = trim((string) $this->request->getPost('saran_sekolah'));
        $umpanPost    = (array) $this->request->getPost('umpan_balik');
        $umpanDetail  = [];
        foreach (self::ASPEK_UMPAN_BALIK as $no => $labelAspek) {
            $skor             = (int) ($umpanPost[$no] ?? 0);
            $umpanDetail[$no] = [
                'aspek' => $labelAspek,
                'skor'  => $skor,
                'label' => self::SKALA_UMPAN_BALIK[$skor] ?? '',
            ];
        }

        $this->db->transStart();

        if ($isNew) {
            $this->db->table('responden')->insert($dataResponden + [
                'nisn'        => $kunci,
                'tgl_lahir'   => $auth['tgl_lahir'],
                'kategori'    => 'alumni',
                'sumber_data' => 'mandiri',
            ]);
        } else {
            $this->db->table('responden')->where('nisn', $kunci)->update($dataResponden);
        }

        $this->db->table('tracer_jawaban')->insert([
            'nisn'                  => $kunci,
            'tahun_survei'          => $tahunBerjalan,
            'status_utama'          => $statusUtama,
            'alasan_belum'          => $alasanFinal,
            'bersedia_dihubungi_bk' => $bersediaBk,
            'nilai_materi_praktik'  => (int) ($umpanPost[3] ?? 0),
            'nilai_sarpras'        => (int) ($umpanPost[1] ?? 0),
            'nilai_peran_bkk'      => (int) ($umpanPost[13] ?? 0),
            'umpan_balik_detail'   => json_encode($umpanDetail, JSON_UNESCAPED_UNICODE),
            'saran_sekolah'        => $saranSekolah !== '' ? $saranSekolah : null,
            'sumber_update'        => 'web',
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);

        $idJawaban = (int) $this->db->insertID();

        if ($isSiswa) {
            if ($isBekerja || $isKuliah || $isWirausaha) {
                $berkasArr = (array) $this->request->getPost('siswa_berkas');
                $berkasStr = implode(', ', array_filter(array_map('trim', $berkasArr)));

                $this->db->table('detail_rencana_siswa')->insert([
                    'id_jawaban'            => $idJawaban,
                    'bidang_kerja_minat'    => $isBekerja ? $this->nullIfEmpty($this->request->getPost('siswa_bidang_kerja')) : null,
                    'target_perusahaan'     => $isBekerja ? $this->nullIfEmpty($this->request->getPost('siswa_target_pt')) : null,
                    'preferensi_lokasi'     => $isBekerja ? $this->nullIfEmpty($this->request->getPost('siswa_lokasi_kerja')) : null,
                    'siap_salur_bkk'        => $isBekerja ? $this->nullIfEmpty($this->request->getPost('siswa_siap_bkk')) : null,
                    'kesiapan_berkas'       => $isBekerja && $berkasStr !== '' ? $berkasStr : null,
                    'target_jenis_kampus'   => $isKuliah ? $this->nullIfEmpty($this->request->getPost('siswa_jenis_kampus')) : null,
                    'target_nama_kampus'    => $isKuliah ? $this->nullIfEmpty($this->request->getPost('siswa_nama_kampus')) : null,
                    'target_prodi'          => $isKuliah ? $this->nullIfEmpty($this->request->getPost('siswa_prodi')) : null,
                    'keselarasan_kuliah'    => $isKuliah ? $this->nullIfEmpty($this->request->getPost('siswa_selaras_kuliah')) : null,
                    'rencana_jalur_biaya'   => $isKuliah ? $this->nullIfEmpty($this->request->getPost('siswa_jalur_biaya')) : null,
                    'bidang_usaha_minat'    => $isWirausaha ? $this->nullIfEmpty($this->request->getPost('siswa_bidang_usaha')) : null,
                    'rencana_nama_usaha'    => $isWirausaha ? $this->nullIfEmpty($this->request->getPost('siswa_nama_usaha')) : null,
                    'status_usaha_saat_ini' => $isWirausaha ? $this->nullIfEmpty($this->request->getPost('siswa_status_usaha')) : null,
                ]);
            }
        } else {
            if ($isBekerja) {
            // Konversi input <input type="month"> (YYYY-MM) menjadi format MM-YYYY sesuai skema DB
            $ym          = trim((string) $this->request->getPost('bulan_tahun_kerja'));
            [$thn, $bln] = explode('-', $ym);
            $bulanTahun  = $bln . '-' . $thn;

            $this->db->table('detail_bekerja')->insert([
                'id_jawaban'            => $idJawaban,
                'bekerja_sebelum_lulus' => (string) $this->request->getPost('bekerja_sebelum_lulus'),
                'bulan_tahun_kerja'     => $bulanTahun,
                'lokasi_kerja'          => (string) $this->request->getPost('lokasi_kerja'),
                'jabatan'               => $jabatanFinal,
                'nama_perusahaan'       => trim((string) $this->request->getPost('nama_perusahaan')),
                'nama_atasan'           => $this->nullIfEmpty($this->request->getPost('nama_atasan')),
                'jabatan_atasan'        => $this->nullIfEmpty($this->request->getPost('jabatan_atasan')),
                'kontak_atasan'         => $this->nullIfEmpty($this->request->getPost('kontak_atasan')),
                'jenis_instansi'        => trim((string) $this->request->getPost('jenis_instansi')),
                'jam_kerja_minggu'      => $jamKerjaFinal,
                'rentang_gaji'          => (string) $this->request->getPost('rentang_gaji'),
                'frekuensi_ganti_kerja' => (string) $this->request->getPost('frekuensi_ganti_kerja'),
                'sumber_info'           => $sumberInfoStr,
                'keselarasan_jurusan'   => (string) $this->request->getPost('keselarasan_kerja'),
                'kebutuhan_keahlian'    => (string) $this->request->getPost('kebutuhan_keahlian'),
                'kesesuaian_pendidikan' => (string) $this->request->getPost('kesesuaian_pendidikan'),
            ]);
        }

        if ($isKuliah) {
            $this->db->table('detail_kuliah')->insert([
                'id_jawaban'          => $idJawaban,
                'nama_kampus'         => trim((string) $this->request->getPost('nama_kampus')),
                'status_kampus'       => trim((string) $this->request->getPost('status_kampus')),
                'jenjang'             => trim((string) $this->request->getPost('jenjang')),
                'program_studi'       => trim((string) $this->request->getPost('program_studi')),
                'jalur_masuk'         => $this->nullIfEmpty($this->request->getPost('jalur_masuk')),
                'keselarasan_jurusan' => trim((string) $this->request->getPost('keselarasan_kuliah')),
            ]);
        }

        if ($isWirausaha) {
            $tahunMulai  = trim((string) $this->request->getPost('tahun_mulai'));
            $jmlKaryawan = trim((string) $this->request->getPost('jumlah_karyawan'));

            $this->db->table('detail_wirausaha')->insert([
                'id_jawaban'          => $idJawaban,
                'nama_usaha'          => trim((string) $this->request->getPost('nama_usaha')),
                'bidang_usaha'        => trim((string) $this->request->getPost('bidang_usaha')),
                'kepemilikan'         => trim((string) $this->request->getPost('kepemilikan')),
                'punya_nib'           => trim((string) $this->request->getPost('punya_nib')),
                'tahun_mulai'         => $tahunMulai !== '' ? (int) $tahunMulai : null,
                'jumlah_karyawan'     => $jmlKaryawan !== '' ? (int) $jmlKaryawan : 0,
                'rentang_omzet'       => $this->nullIfEmpty($this->request->getPost('rentang_omzet')),
                'keselarasan_jurusan' => trim((string) $this->request->getPost('keselarasan_usaha')),
            ]);
            }
        }

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return redirect()->back()->withInput()
                ->with('error', 'Terjadi kesalahan saat menyimpan jawaban ke database. Silakan coba lagi.');
        }

        // Sinkronisasi Real-time Arah 1: Web -> Google Spreadsheet
        (new GoogleSheetsSync($this->db))->pushResponden($kunci);

        $this->resetSesi();

        // Buka otomatis akses Bursa Karir setelah mengisi Tracer Study
        session()->set('bursa_unlocked', true);
        session()->set('bursa_nama', $dataResponden['nama_lengkap']);

        return redirect()->to('/selesai')
            ->with('nama_selesai', $dataResponden['nama_lengkap'])
            ->with('kategori_selesai', $auth['peran'] === 'siswa' ? 'siswa_aktif' : 'alumni')
            ->with('tahun_survei', $tahunBerjalan);
    }

    // =====================================================================
    // LANGKAH 4 — SELESAI & KELUAR
    // =====================================================================

    public function selesai()
    {
        return view('tracer/selesai');
    }

    public function gantiResponden()
    {
        $this->resetSesi();

        return redirect()->to('/tracer');
    }

    // =====================================================================
    // HELPER
    // =====================================================================

    private function tahunLulusBaru(): int
    {
        return (int) date('Y') - 1;
    }

    private function sudahMengisi(string $nisn): bool
    {
        return $this->db->table('tracer_jawaban')
            ->where('nisn', $nisn)
            ->where('tahun_survei', date('Y'))
            ->countAllResults() > 0;
    }

    private function muatDataResponden(array $auth): ?array
    {
        if ($auth['is_new']) {
            return [
                'nisn'              => '',
                'nik'               => $auth['nik'],
                'nama_lengkap'      => '',
                'jenis_kelamin'     => '',
                'tgl_lahir'         => $auth['tgl_lahir'],
                'id_jurusan'        => '',
                'tahun_lulus'       => '',
                'kategori'          => 'alumni',
                'no_wa'             => '',
                'email'             => '',
                'status_perkawinan' => '',
                'negara'            => 'Indonesia',
                'provinsi'          => '',
                'kabupaten'         => '',
                'nama_jurusan'      => '',
                'kode_jurusan'      => '',
            ];
        }

        $row = $this->db->table('responden r')
            ->select('r.*, j.nama_jurusan, j.kode_jurusan')
            ->join('jurusan j', 'j.id = r.id_jurusan', 'left')
            ->where('r.nisn', $auth['nisn'])
            ->get()
            ->getRowArray();

        if ($row && empty($row['tgl_lahir'])) {
            $row['tgl_lahir_db_kosong'] = true;
            $row['tgl_lahir']           = $auth['tgl_lahir'];
        }

        return $row;
    }

    private function tahunLulusTerkunci(array $auth, ?array $responden = null): bool
    {
        if ($responden !== null && empty($responden['tahun_lulus'])) {
            return false;
        }

        return $auth['peran'] === 'siswa' || $auth['metode'] === 'nisn';
    }

    /**
     * @return list<int>
     */
    private function opsiTahunLulus(array $auth, ?array $responden = null): array
    {
        $tahunSekarang = (int) date('Y');

        if ($auth['peran'] === 'siswa') {
            return range($tahunSekarang, $tahunSekarang + 3);
        }

        $akhir = $this->tahunLulusBaru();

        if ($auth['metode'] === 'nisn' && $responden !== null && ! empty($responden['tahun_lulus'])) {
            return [$akhir];
        }

        return range($akhir, $akhir - self::RENTANG_TAHUN_ALUMNI + 1);
    }

    private function ambilTanggalLahir(): ?string
    {
        $d = (int) $this->request->getPost('lahir_tgl');
        $m = (int) $this->request->getPost('lahir_bln');
        $y = (int) $this->request->getPost('lahir_thn');

        if (! checkdate($m, $d, $y) || $y < 1950 || $y > (int) date('Y')) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $y, $m, $d);
    }

    private function normalisasiJenisInstansi(string $val): string
    {
        return match ($val) {
            'Usaha perorangan (contoh: toko sembako/warung makan/usaha fotokopi dll)' => 'Usaha perorangan (contoh: toko sembako, warung makan, usaha fotokopi dll)',
            'Rumah tangga (contoh: asisten rumah tangga/sopir pribadi)' => 'Rumah tangga (contoh: asisten rumah tangga, sopir pribadi)',
            default => $val,
        };
    }

    private function gagalLogin(string $pesan)
    {
        return redirect()->to('/tracer')->withInput()->with('error', $pesan);
    }

    private function resetSesi(): void
    {
        session()->remove([self::SESSION_AUTH, self::SESSION_PENGANTAR]);
    }

    private function nullIfEmpty(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? $trimmed : null;
    }
}
