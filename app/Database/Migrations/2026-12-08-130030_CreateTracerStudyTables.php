<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTracerStudyTables extends Migration
{
    public function up()
    {
        // 1. Tabel Jurusan
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'kode_jurusan' => ['type' => 'VARCHAR', 'constraint' => 20],
            'nama_jurusan' => ['type' => 'VARCHAR', 'constraint' => 100],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('jurusan');

        // 2. Tabel Master Responden (Siswa & Alumni)
        $this->forge->addField([
            'nisn'          => ['type' => 'VARCHAR', 'constraint' => 15],
            'nik'           => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'nama_lengkap'  => ['type' => 'VARCHAR', 'constraint' => 150],
            'jenis_kelamin' => ['type' => 'ENUM', 'constraint' => ['L', 'P']],
            'tgl_lahir'     => ['type' => 'DATE'],
            'id_jurusan'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'tahun_lulus'   => ['type' => 'YEAR'],
            'kategori'      => ['type' => 'ENUM', 'constraint' => ['siswa_aktif', 'alumni']],
            'no_wa'         => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'email'         => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'provinsi'      => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'kabupaten'     => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
        ]);
        $this->forge->addKey('nisn', true);
        $this->forge->addForeignKey('id_jurusan', 'jurusan', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('responden');

        // 3. Tabel Utama Jawaban Tracer
        $this->forge->addField([
            'id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'nisn'                 => ['type' => 'VARCHAR', 'constraint' => 15],
            'tahun_survei'         => ['type' => 'YEAR'],
            'status_utama'         => ['type' => 'ENUM', 'constraint' => ['bekerja', 'kuliah', 'wirausaha', 'bekerja_kuliah', 'wirausaha_kuliah', 'belum_bekerja']],
            'nilai_materi_praktik' => ['type' => 'TINYINT', 'constraint' => 1, 'null' => true],
            'nilai_sarpras'        => ['type' => 'TINYINT', 'constraint' => 1, 'null' => true],
            'nilai_peran_bkk'      => ['type' => 'TINYINT', 'constraint' => 1, 'null' => true],
            'saran_sekolah'        => ['type' => 'TEXT', 'null' => true],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('nisn', 'responden', 'nisn', 'CASCADE', 'CASCADE');
        $this->forge->createTable('tracer_jawaban');

        // 4. Tabel Detail Bekerja (Instrumen resmi "Form Lulusan Bekerja" Direktorat SMK Kemendikdasmen)
        $this->forge->addField([
            'id'                    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_jawaban'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'bekerja_sebelum_lulus' => ['type' => 'ENUM', 'constraint' => ['Ya', 'Tidak']],
            'bulan_tahun_kerja'     => ['type' => 'VARCHAR', 'constraint' => 10], // format MM-YYYY, contoh 01-2024
            'lokasi_kerja'          => ['type' => 'ENUM', 'constraint' => ['Dalam Negeri', 'Luar Negeri']],
            'jabatan'               => ['type' => 'VARCHAR', 'constraint' => 100],
            'nama_perusahaan'       => ['type' => 'VARCHAR', 'constraint' => 150],
            'nama_atasan'           => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'jabatan_atasan'        => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'kontak_atasan'         => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'jenis_instansi'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'jam_kerja_minggu'      => ['type' => 'INT', 'constraint' => 3],
            'rentang_gaji'          => ['type' => 'ENUM', 'constraint' => ['Lebih dari 1,2 UMP', 'Kurang dari atau sama dengan 1,2 UMP']],
            'frekuensi_ganti_kerja' => ['type' => 'ENUM', 'constraint' => ['Belum pernah', 'Satu kali', 'Dua kali', 'Tiga kali atau lebih']],
            'sumber_info'           => ['type' => 'TEXT'],
            'keselarasan_jurusan'   => ['type' => 'ENUM', 'constraint' => ['Tidak sesuai', 'Sesuai']],
            'kebutuhan_keahlian'    => ['type' => 'ENUM', 'constraint' => ['Tidak dibutuhkan', 'Kurang dibutuhkan', 'Sangat dibutuhkan']],
            'kesesuaian_pendidikan' => ['type' => 'ENUM', 'constraint' => ['Lebih rendah dari SMK (SD/SMP)', 'Tingkat yang sama (SMK/Sederajat)', 'Lebih tinggi dari SMK (Perguruan Tinggi)']],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('id_jawaban', 'tracer_jawaban', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('detail_bekerja');

        // 5. Tabel Detail Kuliah
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_jawaban'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'nama_kampus'         => ['type' => 'VARCHAR', 'constraint' => 150],
            'status_kampus'       => ['type' => 'ENUM', 'constraint' => ['PTN', 'PTS', 'Kedinasan']],
            'jenjang'             => ['type' => 'ENUM', 'constraint' => ['D1', 'D2', 'D3', 'D4', 'S1']],
            'program_studi'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'jalur_masuk'         => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'keselarasan_jurusan' => ['type' => 'VARCHAR', 'constraint' => 50],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('id_jawaban', 'tracer_jawaban', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('detail_kuliah');

        // 6. Tabel Detail Wirausaha
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_jawaban'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'nama_usaha'          => ['type' => 'VARCHAR', 'constraint' => 150],
            'bidang_usaha'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'kepemilikan'         => ['type' => 'VARCHAR', 'constraint' => 50],
            'punya_nib'           => ['type' => 'ENUM', 'constraint' => ['Ya', 'Tidak']],
            'tahun_mulai'         => ['type' => 'YEAR', 'null' => true],
            'jumlah_karyawan'     => ['type' => 'INT', 'constraint' => 5, 'default' => 0],
            'rentang_omzet'       => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'keselarasan_jurusan' => ['type' => 'VARCHAR', 'constraint' => 50],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('id_jawaban', 'tracer_jawaban', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('detail_wirausaha');
    }

    public function down()
    {
        $this->forge->dropTable('detail_wirausaha', true);
        $this->forge->dropTable('detail_kuliah', true);
        $this->forge->dropTable('detail_bekerja', true);
        $this->forge->dropTable('tracer_jawaban', true);
        $this->forge->dropTable('responden', true);
        $this->forge->dropTable('jurusan', true);
    }
}