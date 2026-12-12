<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Ganti password akun Admin/Operator BKK dari terminal.
 * Contoh: php spark bkk:password admin_bkk
 */
class BkkPassword extends BaseCommand
{
    protected $group       = 'BKK';
    protected $name        = 'bkk:password';
    protected $description = 'Mengganti password akun Admin/Operator BKK (wajib dilakukan sebelum go-live).';
    protected $usage       = 'bkk:password [username] [password]';
    protected $arguments   = [
        'username' => 'Username akun (admin_bkk / operator_bkk)',
        'password' => 'Password baru, minimal 12 karakter (opsional, akan ditanya bila kosong)',
    ];

    public function run(array $params)
    {
        $username = $params[0] ?? CLI::prompt('Username');
        $password = $params[1] ?? CLI::prompt('Password baru (min. 12 karakter)');

        if (strlen($password) < 12) {
            CLI::error('Password minimal 12 karakter.');

            return EXIT_ERROR;
        }

        $db   = \Config\Database::connect();
        $user = $db->table('users')->where('username', $username)->get()->getRowArray();
        if (! $user) {
            CLI::error('Username tidak ditemukan.');

            return EXIT_ERROR;
        }

        $db->table('users')->where('id', $user['id'])->update([
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        CLI::write('Password untuk "' . $username . '" berhasil diganti. Sesi "ingat saya" lama otomatis tidak berlaku.', 'green');

        return EXIT_SUCCESS;
    }
}
