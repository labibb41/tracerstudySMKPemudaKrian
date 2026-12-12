<?php

namespace App\Controllers;

use App\Libraries\GoogleSheetsSync;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Endpoint API untuk menerima trigger `onEdit` dari Google Apps Script (Spreadsheet -> Web)
 * ketika aplikasi web sudah di-hosting pada domain publik.
 * Diamankan dengan shared secret (wajib, dibandingkan timing-safe) + rate limit.
 */
class SheetsSyncController extends BaseController
{
    public function receiveWebhook(): ResponseInterface
    {
        if (! $this->lajuAman('webhook-ip|' . $this->request->getIPAddress(), 30, 60)) {
            return $this->response->setStatusCode(429)->setJSON(['ok' => false, 'message' => 'Terlalu banyak permintaan']);
        }

        try {
            $payload = $this->request->getJSON(true);
        } catch (\Throwable $e) {
            $payload = null; // JSON rusak -> 400, bukan 500
        }
        if (! is_array($payload)) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'message' => 'Payload JSON tidak valid']);
        }

        $sync   = new GoogleSheetsSync();
        $cfg    = $sync->getSettings();
        $secret = (string) ($cfg['sync_secret'] ?? '');

        // Secret WAJIB ada, bukan nilai default yang sudah publik, dan cocok (timing-safe)
        if ($secret === '' || $secret === 'smedaka_sync_2026' || ! hash_equals($secret, (string) ($payload['secret'] ?? ''))) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'message' => 'Akses ditolak']);
        }

        $rows = (array) ($payload['rows'] ?? (isset($payload['row']) ? [$payload['row']] : []));
        $rows = array_slice($rows, 0, 500); // batasi ukuran batch
        $tab  = (string) ($payload['tab'] ?? 'Master_NISN');

        if ($tab === 'Rekap_Alumni' || $tab === 'Rekap_Siswa') {
            $synced = $sync->upsertRekapFromSheets(
                $tab === 'Rekap_Alumni' ? $rows : [],
                $tab === 'Rekap_Siswa' ? $rows : []
            );
        } else {
            $synced = $sync->upsertMasterRows($rows);
        }

        return $this->response->setJSON([
            'ok'      => true,
            'message' => $synced . ' baris berhasil disinkronkan ke web.',
            'count'   => $synced,
        ]);
    }
}
