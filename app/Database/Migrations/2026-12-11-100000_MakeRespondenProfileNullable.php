<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Mengizinkan kolom profil responden (`tgl_lahir`, `jenis_kelamin`, `id_jurusan`, `tahun_lulus`)
 * bernilai NULL agar sekolah dapat mengimpor daftar induk hanya bermodal NISN + Nama.
 */
class MakeRespondenProfileNullable extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE `responden` DROP FOREIGN KEY `responden_id_jurusan_foreign`');
        $this->db->query("ALTER TABLE `responden` MODIFY `jenis_kelamin` ENUM('L','P') NULL DEFAULT NULL");
        $this->db->query('ALTER TABLE `responden` MODIFY `tgl_lahir` DATE NULL DEFAULT NULL');
        $this->db->query('ALTER TABLE `responden` MODIFY `id_jurusan` INT(11) UNSIGNED NULL DEFAULT NULL');
        $this->db->query('ALTER TABLE `responden` MODIFY `tahun_lulus` YEAR(4) NULL DEFAULT NULL');
        $this->db->query('ALTER TABLE `responden` ADD CONSTRAINT `responden_id_jurusan_foreign` FOREIGN KEY (`id_jurusan`) REFERENCES `jurusan` (`id`) ON DELETE SET NULL ON UPDATE CASCADE');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE `responden` DROP FOREIGN KEY `responden_id_jurusan_foreign`');
        $this->db->query("ALTER TABLE `responden` MODIFY `jenis_kelamin` ENUM('L','P') NOT NULL");
        $this->db->query('ALTER TABLE `responden` MODIFY `tgl_lahir` DATE NOT NULL');
        $this->db->query('ALTER TABLE `responden` MODIFY `id_jurusan` INT(11) UNSIGNED NOT NULL');
        $this->db->query('ALTER TABLE `responden` MODIFY `tahun_lulus` YEAR(4) NOT NULL');
        $this->db->query('ALTER TABLE `responden` ADD CONSTRAINT `responden_id_jurusan_foreign` FOREIGN KEY (`id_jurusan`) REFERENCES `jurusan` (`id`) ON DELETE CASCADE ON UPDATE CASCADE');
    }
}
