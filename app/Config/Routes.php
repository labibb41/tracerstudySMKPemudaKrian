<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Portal Alumni (Menu 1: Bursa Karir, Menu 2: Study Tracer SMK Pemuda)
$routes->get('/', 'BursaKarirController::alumni');
$routes->get('alumni', 'BursaKarirController::alumni');

// Bursa Karir & Info Lowongan Kerja
$routes->get('bursa-karir', 'BursaKarirController::index');
$routes->post('bursa-karir/verifikasi', 'BursaKarirController::verifikasi');

// Alur Publik Study Tracer SMK Pemuda
$routes->get('tracer', 'TracerController::index');
$routes->get('cek-data', 'TracerController::index');
$routes->post('cek-data', 'TracerController::cekData');
$routes->get('pengantar', 'TracerController::pengantar');
$routes->post('mulai-survey', 'TracerController::mulaiSurvey');
$routes->get('isi-kuesioner', 'TracerController::formKuesioner');
$routes->post('simpan-kuesioner', 'TracerController::simpanKuesioner');
$routes->get('selesai', 'TracerController::selesai');
$routes->get('ganti-responden', 'TracerController::gantiResponden');

// Panel Admin BKK (Role: admin_bkk / operator)
$routes->group('admin', static function ($routes) {
    $routes->get('login', 'AdminBkkController::login');
    $routes->post('login', 'AdminBkkController::prosesLogin');
    $routes->get('logout', 'AdminBkkController::logout');
    $routes->get('bursa-karir', 'AdminBkkController::index');
    $routes->post('bursa-karir/simpan', 'AdminBkkController::simpanLoker');
    $routes->post('bursa-karir/status/(:num)', 'AdminBkkController::toggleStatus/$1');
    $routes->post('bursa-karir/hapus/(:num)', 'AdminBkkController::hapusLoker/$1');

    // Sinkronisasi 2 Arah Google Spreadsheet & CSV Master
    $routes->post('sync/settings', 'AdminBkkController::simpanSyncSettings');
    $routes->post('sync/pull', 'AdminBkkController::syncPull');
    $routes->post('sync/push-all', 'AdminBkkController::syncPushAll');
    $routes->get('sync/export/(:alpha)', 'AdminBkkController::exportCsv/$1');
});

// Webhook Endpoint (Spreadsheet -> Web saat hosting online)
$routes->post('api/sheets-sync', 'SheetsSyncController::receiveWebhook');
