<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class AwalSeeder extends Seeder
{
    public function run()
    {
        // 1. Data Jurusan
        $this->db->table('jurusan')->insertBatch([
            ['id' => 1, 'kode_jurusan' => 'AK',  'nama_jurusan' => 'Akuntansi'],
            ['id' => 2, 'kode_jurusan' => 'MM',  'nama_jurusan' => 'Multimedia'],
            ['id' => 3, 'kode_jurusan' => 'BDP', 'nama_jurusan' => 'Bisnis Daring dan Pemasaran'],
        ]);

        // 2. Data Uji Coba Responden (1 Siswa Kelas XII, 1 Alumni)
        $this->db->table('responden')->insertBatch([
            [
                'nisn'          => '0081234567',
                'nama_lengkap'  => 'Ahmad Fauzi',
                'jenis_kelamin' => 'L',
                'tgl_lahir'     => '2008-05-15',
                'id_jurusan'    => 1,
                'tahun_lulus'   => 2027,
                'kategori'      => 'siswa_aktif',
                'no_wa'         => '081234567890',
                'email'         => 'fauzi@siswa.sch.id',
            ],
            [
                'nisn'          => '0069876543',
                'nama_lengkap'  => 'Siti Aminah',
                'jenis_kelamin' => 'P',
                'tgl_lahir'     => '2006-08-20',
                'id_jurusan'    => 2,
                'tahun_lulus'   => 2025,
                'kategori'      => 'alumni',
                'no_wa'         => '089876543210',
                'email'         => 'siti@alumni.sch.id',
            ],
        ]);
    }
}