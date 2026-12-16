<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Public & Auth Routes
$routes->get('/', static fn () => redirect()->to('/dashboard'));
$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::attemptLogin');
$routes->get('logout', 'AuthController::logout');

// Public Waiting Room TV Display (can be opened on dedicated TV monitor)
$routes->get('antrian/display', 'QueueController::display');
$routes->get('antrian/display-data', 'QueueController::displayData');

// Authenticated Routes
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::index');
    $routes->post('switch-branch', 'AuthController::switchBranch', ['filter' => 'role:admin']);

    // Registrasi Kunjungan (Admin, Pendaftaran/Kasir, Perawat)
    $routes->group('registrasi', ['filter' => 'role:admin,pendaftaran_kasir,perawat'], static function ($routes) {
        $routes->get('/', 'RegistrationController::index');
        $routes->get('igd', 'RegistrationController::igd');
        $routes->get('search-patient', 'RegistrationController::searchPatient');
        $routes->post('quick-patient', 'RegistrationController::storeQuickPatient');
        $routes->post('store', 'RegistrationController::store');
    });

    // Antrian Poli (Admin, Pendaftaran/Kasir, Perawat, Dokter)
    $routes->group('antrian', ['filter' => 'role:admin,pendaftaran_kasir,perawat,dokter'], static function ($routes) {
        $routes->get('/', 'QueueController::index');
        $routes->post('status/(:num)', 'QueueController::updateStatus/$1');
    });

    // RME Workspace (Admin, Perawat, Dokter)
    $routes->group('rme', ['filter' => 'role:admin,perawat,dokter'], static function ($routes) {
        $routes->get('/', 'RmeController::index');
        $routes->get('visit/(:num)', 'RmeController::visit/$1');
        $routes->get('search-icd10', 'RmeController::searchIcd10');
        $routes->get('search-icd9', 'RmeController::searchIcd9');
        $routes->post('visit/(:num)/assessment', 'RmeController::saveAssessment/$1');
        $routes->post('visit/(:num)/cppt', 'RmeController::saveCppt/$1');
        $routes->post('cppt/delete/(:num)', 'RmeController::deleteCppt/$1');
        $routes->post('visit/(:num)/addendum', 'RmeController::addAddendum/$1');
        $routes->post('visit/(:num)/prescription', 'RmeController::savePrescription/$1');
        $routes->post('visit/(:num)/lab-order', 'RmeController::saveLabOrder/$1');
        $routes->post('visit/(:num)/finish', 'RmeController::finishVisit/$1');
        $routes->get('attachment/(:num)/(:segment)', 'RmeController::attachment/$1/$2');
    });

    // Laboratorium (Admin, Perawat, Dokter)
    $routes->group('laboratorium', ['filter' => 'role:admin,perawat,dokter'], static function ($routes) {
        $routes->get('/', 'LabController::index');
        $routes->post('results/(:num)', 'LabController::saveResults/$1');
    });

    // Farmasi, E-Resep, PO & Penerimaan FEFO (Admin, Apoteker)
    $routes->group('farmasi', ['filter' => 'role:admin,apoteker'], static function ($routes) {
        $routes->get('/', 'PharmacyController::index');
        $routes->post('process/(:num)', 'PharmacyController::updateItemsAndStatus/$1');
        $routes->get('etiket/(:num)', 'PharmacyController::printLabel/$1');

        $routes->get('po', 'PharmacyProcurementController::poIndex');
        $routes->post('po/store', 'PharmacyProcurementController::poStore');
        $routes->post('po/status/(:num)', 'PharmacyProcurementController::poUpdateStatus/$1');

        $routes->get('penerimaan', 'PharmacyProcurementController::penerimaanIndex');
        $routes->get('penerimaan/create', 'PharmacyProcurementController::penerimaanCreate');
        $routes->get('penerimaan/create/(:num)', 'PharmacyProcurementController::penerimaanCreate/$1');
        $routes->post('penerimaan/store', 'PharmacyProcurementController::penerimaanStore');
    });

    // Kasir & Pembayaran (Admin, Pendaftaran/Kasir)
    $routes->group('kasir', ['filter' => 'role:admin,pendaftaran_kasir'], static function ($routes) {
        $routes->get('/', 'CashierController::index');
        $routes->get('detail/(:num)', 'CashierController::detail/$1');
        $routes->post('toggle-bpjs/(:num)/(:num)', 'CashierController::toggleBpjsItem/$1/$2');
        $routes->post('pay/(:num)', 'CashierController::pay/$1');
        $routes->get('kwitansi/(:num)', 'CashierController::receipt/$1');
    });

    // Master Data Pasien (Accessible to all authenticated clinical & front-office staff)
    $routes->get('master/pasien', 'MasterController::pasien');
    $routes->post('master/pasien/store', 'MasterController::pasienStore', ['filter' => 'role:admin,pendaftaran_kasir,perawat']);
    $routes->post('master/pasien/update/(:num)', 'MasterController::pasienUpdate/$1', ['filter' => 'role:admin,pendaftaran_kasir,perawat']);

    // Master & Stok Obat (Admin, Apoteker)
    $routes->group('master/obat', ['filter' => 'role:admin,apoteker'], static function ($routes) {
        $routes->get('/', 'MasterController::obat');
        $routes->post('store', 'MasterController::obatStore');
        $routes->post('update/(:num)', 'MasterController::obatUpdate/$1');
        $routes->post('batch/store', 'MasterController::obatBatchStore');
        $routes->get('template', 'MasterController::obatTemplate');
        $routes->post('import', 'MasterController::obatImport');
    });

    // Master Admin Only
    $routes->group('master', ['filter' => 'role:admin'], static function ($routes) {
        $routes->get('poli', 'MasterController::poli');
        $routes->post('poli/store', 'MasterController::poliStore');
        $routes->post('poli/update/(:num)', 'MasterController::poliUpdate/$1');

        $routes->get('dokter', 'MasterController::dokter');
        $routes->post('dokter/store', 'MasterController::dokterStore');
        $routes->post('dokter/update/(:num)', 'MasterController::dokterUpdate/$1');
        $routes->post('dokter/jadwal/store/(:num)', 'MasterController::dokterScheduleStore/$1');
        $routes->post('dokter/jadwal/delete/(:num)', 'MasterController::dokterScheduleDelete/$1');

        $routes->get('tindakan', 'MasterController::tindakan');
        $routes->post('tindakan/store', 'MasterController::tindakanStore');
        $routes->post('tindakan/update/(:num)', 'MasterController::tindakanUpdate/$1');

        $routes->get('lab', 'MasterController::lab');
        $routes->post('lab/store', 'MasterController::labStore');
        $routes->post('lab/update/(:num)', 'MasterController::labUpdate/$1');

        $routes->get('cabang', 'MasterController::cabang');
        $routes->post('cabang/store', 'MasterController::cabangStore');
        $routes->post('cabang/settings', 'MasterController::cabangSettingsUpdate');

        $routes->get('users', 'MasterController::users');
        $routes->post('users/store', 'MasterController::usersStore');
        $routes->post('users/update/(:num)', 'MasterController::usersUpdate/$1');
    });

    // Audit Log Viewer (Admin only)
    $routes->get('audit-logs', 'AuditLogController::index', ['filter' => 'role:admin']);
});
