<?php
declare(strict_types=1);

/**
 * Front Controller — semua request masuk ke sini.
 */

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH',  BASE_PATH . '/app');

// ── Autoload ───────────────────────────────────────────────────────────────
$composerAutoload = BASE_PATH . '/vendor/autoload.php';
if (!file_exists($composerAutoload)) {
    http_response_code(503);
    exit('Jalankan <code>composer install</code> terlebih dahulu.');
}
require $composerAutoload;

// ── Konfigurasi ────────────────────────────────────────────────────────────
$config = require BASE_PATH . '/config/config.php';
define('APP_CONFIG', $config);
define('APP_URL',    rtrim($config['app']['url'], '/'));
define('APP_NAME',   $config['app']['name']);
define('APP_ENV',    $config['app']['env']);
define('APP_DEBUG',  $config['app']['debug']);

// Timezone
date_default_timezone_set($config['app']['timezone']);

// Error handling
if (APP_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
    set_error_handler(function (int $errno, string $errstr, string $errfile, int $errline): bool {
        \App\Core\Logger::error("[$errno] $errstr in $errfile:$errline");
        return true;
    });
    set_exception_handler(function (\Throwable $e): void {
        \App\Core\Logger::error($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        http_response_code(500);
        require APP_PATH . '/Views/errors/500.php';
        exit;
    });
}

// ── Session ────────────────────────────────────────────────────────────────
$sess = $config['session'];
session_name($sess['name']);
session_set_cookie_params([
    'lifetime' => $sess['lifetime'],
    'path'     => '/',
    'secure'   => $sess['secure'],
    'httponly' => $sess['httponly'],
    'samesite' => $sess['samesite'],
]);
session_start();

// ── Router ─────────────────────────────────────────────────────────────────
$router = new \App\Core\Router();

// Auth
$router->get('/login',  'AuthController@showLogin');
$router->post('/login', 'AuthController@login');
$router->get('/logout', 'AuthController@logout');

// Dashboard
$router->get('/',          'DashboardController@index');
$router->get('/dashboard', 'DashboardController@index');

// ── Pengguna (Modul 7) ─────────────────────────────────────────────────────
$router->get('/pengguna',           'UserController@index');
$router->get('/pengguna/tambah',    'UserController@create');
$router->post('/pengguna/tambah',   'UserController@store');
$router->get('/pengguna/edit',      'UserController@edit');
$router->post('/pengguna/edit',     'UserController@update');
$router->post('/pengguna/hapus',    'UserController@destroy');
$router->get('/pengguna/profil',    'UserController@profile');
$router->post('/pengguna/profil',   'UserController@updateProfile');

// Log Aktivitas
$router->get('/log-aktivitas',      'ActivityLogController@index');

// ── Ruangan ────────────────────────────────────────────────────────────────
$router->get('/ruangan',            'RoomController@index');
$router->get('/ruangan/tambah',     'RoomController@create');
$router->post('/ruangan/tambah',    'RoomController@store');
$router->get('/ruangan/edit',       'RoomController@edit');
$router->post('/ruangan/edit',      'RoomController@update');
$router->post('/ruangan/hapus',     'RoomController@destroy');

// ── Inventaris (Modul 2) ───────────────────────────────────────────────────
$router->get('/inventaris',              'AssetController@index');
$router->get('/inventaris/tambah',       'AssetController@create');
$router->post('/inventaris/tambah',      'AssetController@store');
$router->get('/inventaris/detail',       'AssetController@show');
$router->get('/inventaris/edit',         'AssetController@edit');
$router->post('/inventaris/edit',        'AssetController@update');
$router->post('/inventaris/hapus',       'AssetController@destroy');
$router->get('/inventaris/ekspor-excel', 'AssetController@exportExcel');

// ── QR Code (Modul 3) ────────────────────────────────────────────────────
$router->get('/aset/detail',   'QrController@publicDetail');
$router->get('/qr',            'QrController@index');
$router->get('/qr/gambar',     'QrController@image');
$router->get('/qr/cetak',      'QrController@printSingle');
$router->get('/qr/cetak-ruang','QrController@printRoom');
$router->get('/qr/scan',       'QrController@scanner');

// ── Pelaporan Kerusakan (Modul 4) ────────────────────────────────────────
$router->get('/lapor',               'DamageReportController@publicForm');
$router->post('/lapor',              'DamageReportController@publicStore');
$router->get('/lacak',               'DamageReportController@track');
$router->get('/laporan-kerusakan',          'DamageReportController@index');
$router->get('/laporan-kerusakan/tambah',   'DamageReportController@create');
$router->post('/laporan-kerusakan/tambah',  'DamageReportController@store');
$router->get('/laporan-kerusakan/detail',   'DamageReportController@show');
$router->post('/laporan-kerusakan/tangani', 'DamageReportController@handle');

// ── Stok Sparepart (Modul 9) ─────────────────────────────────────────────
$router->get('/sparepart',           'SparepartController@index');
$router->get('/sparepart/tambah',    'SparepartController@create');
$router->post('/sparepart/tambah',   'SparepartController@store');
$router->get('/sparepart/edit',      'SparepartController@edit');
$router->post('/sparepart/edit',     'SparepartController@update');
$router->post('/sparepart/hapus',    'SparepartController@destroy');
$router->get('/sparepart/detail',    'SparepartController@show');
$router->post('/sparepart/transaksi','SparepartController@transaction');

// ── Pemeliharaan & Perbaikan (Modul 5) ───────────────────────────────────
$router->get('/pemeliharaan',                  'MaintenanceController@index');
$router->get('/pemeliharaan/jadwal/tambah',    'MaintenanceController@createSchedule');
$router->post('/pemeliharaan/jadwal/tambah',   'MaintenanceController@storeSchedule');
$router->get('/pemeliharaan/jadwal/edit',      'MaintenanceController@editSchedule');
$router->post('/pemeliharaan/jadwal/edit',     'MaintenanceController@updateSchedule');
$router->post('/pemeliharaan/jadwal/hapus',    'MaintenanceController@destroySchedule');
$router->get('/pemeliharaan/catatan/tambah',   'MaintenanceController@createLog');
$router->post('/pemeliharaan/catatan/tambah',  'MaintenanceController@storeLog');
$router->get('/pemeliharaan/catatan/edit',     'MaintenanceController@editLog');
$router->post('/pemeliharaan/catatan/edit',    'MaintenanceController@updateLog');
$router->post('/pemeliharaan/catatan/hapus',   'MaintenanceController@destroyLog');
$router->get('/pemeliharaan/catatan/detail',   'MaintenanceController@showLog');

// ── Perangkat Lunak (Modul 6) ────────────────────────────────────────────
$router->get('/software',                   'SoftwareController@index');
$router->get('/software/tambah',            'SoftwareController@create');
$router->post('/software/tambah',           'SoftwareController@store');
$router->get('/software/edit',              'SoftwareController@edit');
$router->post('/software/edit',             'SoftwareController@update');
$router->post('/software/hapus',            'SoftwareController@destroy');
$router->get('/software/mata-kuliah',       'SoftwareController@courses');
$router->post('/software/mata-kuliah/tambah','SoftwareController@storeCourse');
$router->post('/software/kebutuhan/simpan', 'SoftwareController@saveRequirement');
$router->post('/software/kebutuhan/hapus',  'SoftwareController@deleteRequirement');
$router->get('/software/checklist',         'SoftwareController@checklist');
$router->post('/software/checklist/simpan', 'SoftwareController@saveChecklist');
$router->post('/software/checklist/massal', 'SoftwareController@bulkInstallRoom');
$router->get('/software/belum-memenuhi',    'SoftwareController@unmetComputers');

// ── Booking Lab & Jadwal Praktikum (Modul 10) ────────────────────────────
$router->get('/jadwal',           'ScheduleController@index');
$router->get('/jadwal/tambah',    'ScheduleController@create');
$router->post('/jadwal/tambah',   'ScheduleController@store');
$router->post('/jadwal/setujui',  'ScheduleController@approve');
$router->post('/jadwal/tolak',    'ScheduleController@reject');
$router->post('/jadwal/hapus',    'ScheduleController@destroy');

// ── Mutasi & Penghapusan Aset (Modul 11) ─────────────────────────────────
$router->get('/mutasi',                    'MutationController@index');
$router->get('/mutasi/tambah',             'MutationController@createMutation');
$router->post('/mutasi/tambah',            'MutationController@storeMutation');
$router->post('/mutasi/setujui',           'MutationController@approveMutation');
$router->post('/mutasi/tolak',             'MutationController@rejectMutation');
$router->get('/mutasi/pdf',                'MutationController@mutationPdf');
$router->get('/mutasi/penghapusan/tambah', 'MutationController@createDisposal');
$router->post('/mutasi/penghapusan/tambah','MutationController@storeDisposal');
$router->post('/mutasi/penghapusan/setujui','MutationController@approveDisposal');
$router->post('/mutasi/penghapusan/tolak', 'MutationController@rejectDisposal');
$router->get('/mutasi/penghapusan/pdf',    'MutationController@disposalPdf');

// ── Denah Lab (Modul 2) ──────────────────────────────────────────────────
$router->get('/inventaris/denah', 'AssetController@layout');

// ── Laporan PDF & Excel (Modul 8) ────────────────────────────────────────
$router->get('/laporan',       'ReportController@index');
$router->get('/laporan/pdf',   'ReportController@exportPdf');
$router->get('/laporan/excel', 'ReportController@exportExcel');

// Dispatch
$router->dispatch();
