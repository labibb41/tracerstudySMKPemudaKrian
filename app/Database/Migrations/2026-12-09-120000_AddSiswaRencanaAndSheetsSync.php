<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Penambahan fitur:
 * - Kolom `kelas`, `updated_at`, `sumber_update` pada `responden`
 * - Kolom `sumber_update` pada `tracer_jawaban`
 * - Tabel `detail_rencana_siswa` untuk pemetaan rencana karir & studi siswa aktif
 * - Tabel `pengaturan_sync` untuk konfigurasi sinkronisasi 2 arah Web <-> Google Sheets
 */
class AddSiswaRencanaAndSheetsSync extends Migration
{
    public function up()
    {
        // 1. Tambah kolom sinkronisasi & kelas pada `responden`
        if (! $this->db->fieldExists('kelas', 'responden')) {
            $this->db->query('ALTER TABLE `responden` ADD `kelas` VARCHAR(50) NULL AFTER `tahun_lulus`');
        }
        if (! $this->db->fieldExists('sumber_update', 'responden')) {
            $this->db->query("ALTER TABLE `responden` ADD `sumber_update` ENUM('web','sheets') NOT NULL DEFAULT 'web' AFTER `sumber_data`");
        }
        if (! $this->db->fieldExists('updated_at', 'responden')) {
            $this->db->query('ALTER TABLE `responden` ADD `updated_at` DATETIME NULL AFTER `sumber_update`');
        }

        // 2. Tambah `sumber_update` pada `tracer_jawaban`
        if (! $this->db->fieldExists('sumber_update', 'tracer_jawaban')) {
            $this->db->query("ALTER TABLE `tracer_jawaban` ADD `sumber_update` ENUM('web','sheets') NOT NULL DEFAULT 'web' AFTER `saran_sekolah`");
        }

        // 3. Tabel Detail Rencana Siswa Aktif
        $this->forge->addField([
            'id'                    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_jawaban'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'bidang_kerja_minat'    => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'target_perusahaan'     => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'preferensi_lokasi'     => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'siap_salur_bkk'        => ['type' => 'ENUM', 'constraint' => ['Ya', 'Tidak'], 'null' => true],
            'kesiapan_berkas'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'target_jenis_kampus'   => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'target_nama_kampus'    => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'target_prodi'          => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'keselarasan_kuliah'    => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'rencana_jalur_biaya'   => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'bidang_usaha_minat'    => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'rencana_nama_usaha'    => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'status_usaha_saat_ini' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('id_jawaban', 'tracer_jawaban', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('detail_rencana_siswa', true);

        // 4. Tabel Pengaturan Sinkronisasi Google Sheets
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'webhook_url'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'sync_secret'      => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'last_sync_at'     => ['type' => 'DATETIME', 'null' => true],
            'last_sync_status' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('pengaturan_sync', true);

        if ($this->db->table('pengaturan_sync')->countAllResults() === 0) {
            $this->db->table('pengaturan_sync')->insert([
                'webhook_url'      => null,
                'sync_secret'      => 'smedaka_sync_2026',
                'last_sync_at'     => null,
                'last_sync_status' => 'Belum dikonfigurasi',
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('pengaturan_sync', true);
        $this->forge->dropTable('detail_rencana_siswa', true);

        if ($this->db->fieldExists('sumber_update', 'tracer_jawaban')) {
            $this->db->query('ALTER TABLE `tracer_jawaban` DROP COLUMN `sumber_update`');
        }
        foreach (['updated_at', 'sumber_update', 'kelas'] as $col) {
            if ($this->db->fieldExists($col, 'responden')) {
                $this->db->query('ALTER TABLE `responden` DROP COLUMN `' . $col . '`');
            }
        }
    }
}
