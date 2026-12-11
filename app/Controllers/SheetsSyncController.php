<?php

namespace App\Controllers;

use App\Libraries\GoogleSheetsSync;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Endpoint API untuk menerima trigger `onEdit` dari Google Apps Script (Spreadsheet -> Web)
 * ketika aplikasi web sudah di-hosting pada domain publik.
 */
class SheetsSyncController extends BaseController
{
    public function receiveWebhook(): ResponseInterface
    {
        $payload = $this->request->getJSON(true);
        if (! is_array($payload)) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'message' => 'Payload JSON tidak valid']);
        }

        $sync = new GoogleSheetsSync();
        $cfg  = $sync->getSettings();

        if (! empty($cfg['sync_secret']) && ($payload['secret'] ?? '') !== $cfg['sync_secret']) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'message' => 'Sync secret tidak valid']);
        }

        $rows   = (array) ($payload['rows'] ?? (isset($payload['row']) ? [$payload['row']] : []));
        $tab    = (string) ($payload['tab'] ?? 'Master_NISN');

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
