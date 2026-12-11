<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAlasanBelumDanBkKontak extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('alasan_belum', 'tracer_jawaban')) {
            $this->db->query('ALTER TABLE `tracer_jawaban` ADD `alasan_belum` TEXT NULL AFTER `status_utama`');
        }
        if (! $this->db->fieldExists('bersedia_dihubungi_bk', 'tracer_jawaban')) {
            $this->db->query("ALTER TABLE `tracer_jawaban` ADD `bersedia_dihubungi_bk` ENUM('Ya','Tidak') NULL AFTER `alasan_belum`");
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('bersedia_dihubungi_bk', 'tracer_jawaban')) {
            $this->db->query('ALTER TABLE `tracer_jawaban` DROP COLUMN `bersedia_dihubungi_bk`');
        }
        if ($this->db->fieldExists('alasan_belum', 'tracer_jawaban')) {
            $this->db->query('ALTER TABLE `tracer_jawaban` DROP COLUMN `alasan_belum`');
        }
    }
}
