<?php

namespace App\Controllers;

use CodeIgniter\Database\BaseConnection;

/**
 * Portal Alumni & Bursa Karir BKK SMK Pemuda Krian.
 * Akses detail loker terbuka setelah responden mengisi Tracer Study tahun berjalan.
 */
class BursaKarirController extends BaseController
{
    protected BaseConnection $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /**
     * Halaman Portal Alumni (Menu 1: Bursa Karir, Menu 2: Study Tracer).
     */
    public function alumni()
    {
        $totalLoker = $this->db->table('lowongan_kerja')
            ->where('status', 'aktif')
            ->countAllResults();

        $totalPartisipan = $this->db->table('tracer_jawaban')
            ->where('tahun_survei', date('Y'))
            ->countAllResults();

        return view('tracer/portal_alumni', [
            'tahunSurvei'     => (int) date('Y'),
            'totalLoker'      => $totalLoker,
            'totalPartisipan' => $totalPartisipan,
            'unlocked'        => $this->isUnlocked(),
        ]);
    }

    /**
     * Halaman Bursa Karir & Info Lowongan Kerja.
     */
    public function index()
    {
        $filterJurusan = trim((string) $this->request->getGet('jurusan'));
        $keyword       = trim((string) $this->request->getGet('q'));

        $builder = $this->db->table('lowongan_kerja')
            ->where('status', 'aktif')
            ->orderBy('id', 'DESC');

        if ($filterJurusan !== '') {
            $builder->groupStart()
                ->where('kategori_jurusan', $filterJurusan)
                ->orWhere('kategori_jurusan', 'Semua Jurusan')
                ->groupEnd();
        }

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('judul_posisi', $keyword)
                ->orLike('nama_perusahaan', $keyword)
                ->orLike('lokasi', $keyword)
                ->groupEnd();
        }

        $lowongan = $builder->get()->getResultArray();
        $jurusan  = $this->db->table('jurusan')->orderBy('nama_jurusan')->get()->getResultArray();
        $lokasi   = $this->db->table('lowongan_kerja')
            ->select('lokasi')
            ->where('status', 'aktif')
            ->distinct()
            ->orderBy('lokasi')
            ->get()
            ->getResultArray();

        return view('bursa/index', [
            'tahunSurvei'   => (int) date('Y'),
            'lowongan'      => $lowongan,
            'jurusan'       => $jurusan,
            'lokasiList'    => array_column($lokasi, 'lokasi'),
            'filterJurusan' => $filterJurusan,
            'keyword'       => $keyword,
            'unlocked'      => $this->isUnlocked(),
            'namaAkses'     => session()->get('bursa_nama'),
        ]);
    }

    /**
     * Verifikasi cepat bagi alumni/siswa yang sudah mengisi Tracer Study tahun ini.
     */
    public function verifikasi()
    {
        if (! $this->lajuAman('bursa-ip|' . $this->request->getIPAddress(), 15, 300)) {
            return redirect()->to('/bursa-karir')
                ->with('error_verif', 'Terlalu banyak percobaan. Silakan coba lagi dalam beberapa menit.');
        }

        $pesanGagal = 'Data belum ditemukan atau Anda belum mengisi Study Tracer tahun ' . date('Y') . '. Klik "Isi Study Tracer Sekarang" untuk membuka akses.';
        $identitas  = preg_replace('/\D/', '', (string) $this->request->getPost('identitas'));
        if ($identitas === '' || ! in_array(strlen($identitas), [10, 16], true)) {
            return redirect()->to('/bursa-karir')
                ->with('error_verif', 'Masukkan 10 digit NISN atau 16 digit NIK yang valid.');
        }

        $responden = $this->db->table('responden')
            ->groupStart()
                ->where('nisn', $identitas)
                ->orWhere('nik', $identitas)
            ->groupEnd()
            ->get()
            ->getRowArray();

        // Pesan seragam: tidak membocorkan apakah NISN/NIK terdaftar atau belum
        if (! $responden) {
            return redirect()->to('/bursa-karir')->with('error_verif', $pesanGagal);
        }

        $tahunBerjalan = date('Y');
        $sudahIsi      = $this->db->table('tracer_jawaban')
            ->where('nisn', $responden['nisn'])
            ->where('tahun_survei', $tahunBerjalan)
            ->countAllResults() > 0;

        if (! $sudahIsi) {
            return redirect()->to('/bursa-karir')->with('error_verif', $pesanGagal);
        }

        session()->regenerate();
        session()->set('bursa_unlocked', true);

        return redirect()->to('/bursa-karir')
            ->with('success', 'Verifikasi berhasil! Seluruh info lowongan kerja kini terbuka.');
    }

    private function isUnlocked(): bool
    {
        return session()->get('bursa_unlocked') === true || session()->has('bkk_user');
    }
}
