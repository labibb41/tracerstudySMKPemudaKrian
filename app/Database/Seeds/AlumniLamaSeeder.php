<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Data uji coba alumni lama (lulus > 1 tahun) yang login menggunakan NIK.
 */
class AlumniLamaSeeder extends Seeder
{
    public function run()
    {
        $nik = '3573012345670001';

        if ($this->db->table('responden')->where('nik', $nik)->countAllResults() > 0) {
            return;
        }

        $this->db->table('responden')->insert([
            'nisn'          => '0041122334',
            'nik'           => $nik,
            'nama_lengkap'  => 'Budi Santoso',
            'jenis_kelamin' => 'L',
            'tgl_lahir'     => '2003-03-10',
            'id_jurusan'    => 3,
            'tahun_lulus'   => 2021,
            'kategori'      => 'alumni',
            'no_wa'         => '085711112222',
            'email'         => 'budi@alumni.sch.id',
            'sumber_data'   => 'sekolah',
        ]);
    }
}
