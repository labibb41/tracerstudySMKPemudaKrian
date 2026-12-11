<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSpreadsheetUrl extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('spreadsheet_url', 'pengaturan_sync')) {
            $this->db->query('ALTER TABLE `pengaturan_sync` ADD `spreadsheet_url` VARCHAR(255) NULL AFTER `id`');
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('spreadsheet_url', 'pengaturan_sync')) {
            $this->db->query('ALTER TABLE `pengaturan_sync` DROP COLUMN `spreadsheet_url`');
        }
    }
}
