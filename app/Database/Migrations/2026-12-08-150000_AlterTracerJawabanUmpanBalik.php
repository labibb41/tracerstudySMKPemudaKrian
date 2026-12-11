<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menyimpan hasil penilaian objektif 15 aspek pendidikan SMK (format JSON)
 * pada Step 3 Umpan Balik tanpa mengubah struktur relasi Foreign Key.
 */
class AlterTracerJawabanUmpanBalik extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('umpan_balik_detail', 'tracer_jawaban')) {
            $this->db->query('ALTER TABLE `tracer_jawaban` ADD `umpan_balik_detail` TEXT NULL AFTER `nilai_peran_bkk`');
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('umpan_balik_detail', 'tracer_jawaban')) {
            $this->db->query('ALTER TABLE `tracer_jawaban` DROP COLUMN `umpan_balik_detail`');
        }
    }
}
