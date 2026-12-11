<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class BursaKarirSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        // 1. Akun Admin BKK & Operator default
        if ($this->db->table('users')->where('username', 'admin_bkk')->countAllResults() === 0) {
            $this->db->table('users')->insert([
                'username'      => 'admin_bkk',
                'password_hash' => password_hash('smkpemuda2026', PASSWORD_DEFAULT),
                'nama_lengkap'  => 'Admin BKK SMK Pemuda Krian',
                'role'          => 'admin_bkk',
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        if ($this->db->table('users')->where('username', 'operator_bkk')->countAllResults() === 0) {
            $this->db->table('users')->insert([
                'username'      => 'operator_bkk',
                'password_hash' => password_hash('operator2026', PASSWORD_DEFAULT),
                'nama_lengkap'  => 'Operator BKK SMK Pemuda Krian',
                'role'          => 'operator',
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        // 2. 5 Data Lowongan Kerja awal sesuai poster BKK
        if ($this->db->table('lowongan_kerja')->countAllResults() === 0) {
            $this->db->table('lowongan_kerja')->insertBatch([
                [
                    'judul_posisi'     => 'Borongan Finishing (Pabrik Karton)',
                    'nama_perusahaan'  => 'PT Amanah Amarta',
                    'lokasi'           => 'Bambe, Driyorejo, Gresik',
                    'kategori_jurusan' => 'Semua Jurusan',
                    'pendidikan_min'   => 'SMK / Sederajat',
                    'gaji'             => 'Gaji Mingguan + BPJS Ketenagakerjaan (Tanpa Potongan)',
                    'deskripsi_syarat' => "Laki-laki maks. 30 tahun / Perempuan maks. 37 tahun.\nBersedia kerja 3 shift di-rolling 1 minggu sekali.\nSehat dan terbiasa kerja di pabrik.\nMemiliki KTP.\nLoker gratis tanpa biaya apapun.",
                    'kontak_wa'        => '6289523376557',
                    'link_lamar'       => null,
                    'email_lamar'      => null,
                    'poster_gambar'    => 'images/loker/loker-amanah-amarta.jpg',
                    'status'           => 'aktif',
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ],
                [
                    'judul_posisi'     => 'Admin Toko',
                    'nama_perusahaan'  => 'Toko Emas Jangkar Mas',
                    'lokasi'           => 'Stand Pertokoan Pasar Krian A-13, Sidoarjo',
                    'kategori_jurusan' => 'Akuntansi',
                    'pendidikan_min'   => 'Min. SMA / SMK Sederajat',
                    'gaji'             => 'Kompetitif',
                    'deskripsi_syarat' => "Wanita maks. 26 tahun.\nPendidikan min. SMA/SMK sederajat.\nJujur dan disiplin.\nTeliti dan komunikatif.\nMampu bekerja dalam tim.",
                    'kontak_wa'        => '6282342017889',
                    'link_lamar'       => null,
                    'email_lamar'      => null,
                    'poster_gambar'    => 'images/loker/loker-jangkar-mas.jpg',
                    'status'           => 'aktif',
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ],
                [
                    'judul_posisi'     => 'Sales Bakso',
                    'nama_perusahaan'  => 'Sapta Bona Artha (SBA)',
                    'lokasi'           => 'Wilayah Sidoarjo',
                    'kategori_jurusan' => 'Bisnis Daring dan Pemasaran',
                    'pendidikan_min'   => 'Min. SMA / SMK Sederajat',
                    'gaji'             => 'Sesuai Ketentuan Perusahaan',
                    'deskripsi_syarat' => "Wanita single, usia maks. 30 tahun.\nBerpenampilan menarik, sehat jasmani & rohani.\nJujur, teliti & bertanggung jawab.\nMemiliki kendaraan sendiri.\nTidak sedang hamil / kuliah / sekolah / terikat kerja instansi lain.",
                    'kontak_wa'        => '62882009819262',
                    'link_lamar'       => 'https://bit.ly/RekrutmenSBA',
                    'email_lamar'      => 'tehricohrd01@gmail.com',
                    'poster_gambar'    => 'images/loker/loker-sba-sales-bakso.jpg',
                    'status'           => 'aktif',
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ],
                [
                    'judul_posisi'     => 'Operator Painting & Sticker',
                    'nama_perusahaan'  => 'Polygon Bikes (Polygon Group)',
                    'lokasi'           => 'Sidoarjo',
                    'kategori_jurusan' => 'Multimedia',
                    'pendidikan_min'   => 'Lulusan SMA/SMK Semua Jurusan',
                    'gaji'             => 'Sesuai Standar Perusahaan',
                    'deskripsi_syarat' => "Lulusan SMA/SMK Semua Jurusan.\nMemiliki pengalaman di bidang Painting.\nMampu melakukan pengecatan/spray & color matching.\nTeliti, detail, ulet, fisik kuat & mandiri.\nBersedia bekerja shift dan tidak buta warna.",
                    'kontak_wa'        => null,
                    'link_lamar'       => 'https://www.polygonbikes.com/id/karir/',
                    'email_lamar'      => null,
                    'poster_gambar'    => 'images/loker/loker-polygon-painting.jpg',
                    'status'           => 'aktif',
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ],
                [
                    'judul_posisi'     => 'Sales Counter',
                    'nama_perusahaan'  => 'Sapta Bona Artha (SBA)',
                    'lokasi'           => 'Wilayah Sidoarjo',
                    'kategori_jurusan' => 'Bisnis Daring dan Pemasaran',
                    'pendidikan_min'   => 'Min. SD / SMA / SMK Sederajat',
                    'gaji'             => 'Rp 2 - 4 Juta',
                    'deskripsi_syarat' => "Wanita, usia maks. 30 tahun.\nBerpenampilan menarik, sehat jasmani & rohani.\nJujur, teliti & bertanggung jawab.\nMemiliki kendaraan sendiri & bersedia bekerja shift.\nTidak sedang hamil / kuliah / sekolah / terikat kerja instansi lain.",
                    'kontak_wa'        => '62882009819262',
                    'link_lamar'       => 'https://bit.ly/RekrutmenSBA',
                    'email_lamar'      => 'tehricohrd01@gmail.com',
                    'poster_gambar'    => 'images/loker/loker-sba-sales-counter.jpg',
                    'status'           => 'aktif',
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ],
            ]);
        }
    }
}
