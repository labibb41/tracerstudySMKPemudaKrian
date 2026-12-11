<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Dukungan login alumni lama (> 1 tahun) menggunakan NIK:
 * - Kolom kunci `nisn` diperlebar menjadi VARCHAR(20) agar alumni yang tidak
 *   mengetahui NISN dapat didaftarkan memakai NIK (16 digit) sebagai kunci.
 * - Index UNIQUE pada `nik` untuk mencegah pendaftaran ganda.
 * - Kolom `sumber_data` untuk membedakan data dari sekolah dan data isian mandiri.
 * - Kolom `status_perkawinan` dan `negara` untuk Step 1 (Update Data Pribadi).
 */
class AlterRespondenLoginNik extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE `tracer_jawaban` DROP FOREIGN KEY `tracer_jawaban_nisn_foreign`');
        $this->db->query('ALTER TABLE `responden` MODIFY `nisn` VARCHAR(20) NOT NULL');
        $this->db->query('ALTER TABLE `tracer_jawaban` MODIFY `nisn` VARCHAR(20) NOT NULL');
        $this->db->query('ALTER TABLE `tracer_jawaban` ADD CONSTRAINT `tracer_jawaban_nisn_foreign` FOREIGN KEY (`nisn`) REFERENCES `responden` (`nisn`) ON DELETE CASCADE ON UPDATE CASCADE');

        $this->db->query("ALTER TABLE `responden` ADD `sumber_data` ENUM('sekolah','mandiri') NOT NULL DEFAULT 'sekolah' AFTER `kabupaten`");
        $this->db->query('ALTER TABLE `responden` ADD UNIQUE KEY `responden_nik_unique` (`nik`)');

        // Data pribadi tambahan (Step 1 - Update Data Pribadi)
        $this->db->query('ALTER TABLE `responden` ADD `status_perkawinan` VARCHAR(30) NULL AFTER `email`');
        $this->db->query("ALTER TABLE `responden` ADD `negara` VARCHAR(100) NULL DEFAULT 'Indonesia' AFTER `status_perkawinan`");
    }

    public function down()
    {
        if ($this->db->fieldExists('negara', 'responden')) {
            $this->db->query('ALTER TABLE `responden` DROP COLUMN `negara`');
        }
        if ($this->db->fieldExists('status_perkawinan', 'responden')) {
            $this->db->query('ALTER TABLE `responden` DROP COLUMN `status_perkawinan`');
        }

        $indexes = $this->db->query("SHOW INDEX FROM `responden` WHERE Key_name = 'responden_nik_unique'")->getResultArray();
        if ($indexes !== []) {
            $this->db->query('ALTER TABLE `responden` DROP INDEX `responden_nik_unique`');
        }

        if ($this->db->fieldExists('sumber_data', 'responden')) {
            $this->db->query('ALTER TABLE `responden` DROP COLUMN `sumber_data`');
        }

        $this->db->query('ALTER TABLE `tracer_jawaban` DROP FOREIGN KEY `tracer_jawaban_nisn_foreign`');
        $this->db->query('ALTER TABLE `tracer_jawaban` MODIFY `nisn` VARCHAR(15) NOT NULL');
        $this->db->query('ALTER TABLE `responden` MODIFY `nisn` VARCHAR(15) NOT NULL');
        $this->db->query('ALTER TABLE `tracer_jawaban` ADD CONSTRAINT `tracer_jawaban_nisn_foreign` FOREIGN KEY (`nisn`) REFERENCES `responden` (`nisn`) ON DELETE CASCADE ON UPDATE CASCADE');
    }
}
