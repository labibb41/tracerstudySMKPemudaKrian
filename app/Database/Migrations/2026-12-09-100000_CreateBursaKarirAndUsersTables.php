<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tabel pendukung fitur Bursa Karir & Role Admin BKK:
 * - `users`          : akun Admin BKK / Operator sekolah
 * - `lowongan_kerja` : daftar info lowongan kerja yang dikelola BKK
 */
class CreateBursaKarirAndUsersTables extends Migration
{
    public function up()
    {
        // 1. Tabel Users (Role Akses BKK)
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'username'      => ['type' => 'VARCHAR', 'constraint' => 50, 'unique' => true],
            'password_hash' => ['type' => 'VARCHAR', 'constraint' => 255],
            'nama_lengkap'  => ['type' => 'VARCHAR', 'constraint' => 100],
            'role'          => ['type' => 'ENUM', 'constraint' => ['admin_bkk', 'operator'], 'default' => 'admin_bkk'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('users', true);

        // 2. Tabel Lowongan Kerja (Bursa Karir)
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'judul_posisi'     => ['type' => 'VARCHAR', 'constraint' => 150],
            'nama_perusahaan'  => ['type' => 'VARCHAR', 'constraint' => 150],
            'lokasi'           => ['type' => 'VARCHAR', 'constraint' => 100],
            'kategori_jurusan' => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'Semua Jurusan'],
            'pendidikan_min'   => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'gaji'             => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'deskripsi_syarat' => ['type' => 'TEXT'],
            'kontak_wa'        => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'link_lamar'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'email_lamar'      => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'poster_gambar'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'           => ['type' => 'ENUM', 'constraint' => ['aktif', 'tutup'], 'default' => 'aktif'],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('lowongan_kerja', true);
    }

    public function down()
    {
        $this->forge->dropTable('lowongan_kerja', true);
        $this->forge->dropTable('users', true);
    }
}
