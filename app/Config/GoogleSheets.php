<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Konfigurasi Integrasi Google Spreadsheet.
 * Nilai di bawah dapat ditimpa langsung dari file `.env` menggunakan:
 *   googlesheets.spreadsheetUrl = "..."
 *   googlesheets.webhookUrl     = "..."
 *   googlesheets.syncSecret     = "..."
 */
class GoogleSheets extends BaseConfig
{
    public string $spreadsheetUrl = 'https://docs.google.com/spreadsheets/d/1BHAI056AgSRmEECSt6jOAzHBlVUHjlhkwjzYIKSbnz8/edit?gid=0#gid=0';

    public string $webhookUrl = 'https://script.google.com/macros/s/AKfycbxC_AyS7c5D9Xzy_SAkpOMdFttwQ1G4Nb5FycjxKL3gSgTEAdcnNAoedla2ffqJxA2P4w/exec';

    public string $syncSecret = 'SMKPEMUDAKRIAN';
}
