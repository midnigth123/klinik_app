<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Public Landing Page & Auth Routes
$routes->get('/', 'Home::index');
$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::attemptLogin');
$routes->get('logout', 'AuthController::logout');

// Public Waiting Room TV Display, Mobile Queue Checker, Self Check-In Kiosk & Health Check
$routes->get('health', 'TenantController::healthCheck');
$routes->get('antrian/display', 'QueueController::display');
$routes->get('antrian/display-data', 'QueueController::displayData');
$routes->get('jadwal-dokter/display', 'QueueController::doctorScheduleDisplay');
$routes->get('antrian/cek', 'QueueController::publicCheck');
$routes->get('antrian/kiosk', 'QueueController::kiosk');
$routes->get('antrian/kiosk/lookup', 'QueueController::kioskLookup');
$routes->post('antrian/kiosk/register', 'QueueController::kioskRegister');
$routes->get('booking', 'AppointmentController::publicBooking');
$routes->get('booking/queue-info', 'AppointmentController::publicQueueInfo');
$routes->post('booking', 'AppointmentController::publicBookingSubmit');

// Authenticated Routes
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('status', 'TenantController::nocStatus', ['filter' => 'role:admin']);
    $routes->get('dashboard', 'DashboardController::index');
    $routes->get('notifications/poll', 'NotificationController::poll');
    $routes->get('profil', 'AuthController::profile');
    $routes->post('profil/password', 'AuthController::updatePassword');
    $routes->post('switch-branch', 'AuthController::switchBranch', ['filter' => 'role:admin']);

    // Registrasi Kunjungan
    $routes->group('registrasi', ['filter' => 'role:perm.registrasi'], static function ($routes) {
        $routes->get('/', 'RegistrationController::index');
        $routes->get('igd', 'RegistrationController::igd');
        $routes->get('search-patient', 'RegistrationController::searchPatient');
        $routes->post('quick-patient', 'RegistrationController::storeQuickPatient');
        $routes->post('store', 'RegistrationController::store');
    });

    // Janji Temu & Pengingat WhatsApp
    $routes->group('janji-temu', ['filter' => 'role:perm.janji_temu'], static function ($routes) {
        $routes->get('/', 'AppointmentController::index');
        $routes->post('store', 'AppointmentController::store');
        $routes->post('status/(:num)', 'AppointmentController::updateStatus/$1');
        $routes->post('wa-reminded/(:num)', 'AppointmentController::markWaReminded/$1');
        $routes->get('checkin-preview/(:num)', 'AppointmentController::checkinPreview/$1');
        $routes->post('checkin/(:num)', 'AppointmentController::checkin/$1');
    });

    // Antrian Poli & IGD
    $routes->group('antrian', ['filter' => 'role:perm.antrian_rj,perm.antrian_igd'], static function ($routes) {
        $routes->get('/', 'QueueController::index');
        $routes->post('status/(:num)', 'QueueController::updateStatus/$1');
        $routes->get('ticket/(:num)', 'QueueController::printTicket/$1');
    });

    // RME Workspace (RJ & IGD)
    $routes->group('rme', ['filter' => 'role:perm.rme_rj,perm.rme_igd'], static function ($routes) {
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
        $routes->get('visit/(:num)/resume', 'RmeController::resume/$1');
        $routes->post('visit/(:num)/letter', 'RmeController::storeLetter/$1');
        $routes->get('letter/(:num)/print', 'RmeController::printLetter/$1');
        $routes->post('visit/(:num)/media', 'RmeController::uploadMedia/$1');
        $routes->get('media/(:num)', 'RmeController::viewMedia/$1');
        $routes->post('media/delete/(:num)', 'RmeController::deleteMedia/$1');
    });

    // Laboratorium
    $routes->group('laboratorium', ['filter' => 'role:perm.laboratorium'], static function ($routes) {
        $routes->get('/', 'LabController::index');
        $routes->post('results/(:num)', 'LabController::saveResults/$1');
        $routes->post('cancel/(:num)', 'LabController::cancelOrder/$1');
        $routes->get('print/(:num)', 'LabController::printResult/$1');
    });

    // Farmasi, E-Resep, PO & Penerimaan FEFO (granular per modul)
    $routes->group('farmasi', static function ($routes) {
        $routes->get('/', 'PharmacyController::index', ['filter' => 'role:perm.farmasi_resep']);
        $routes->post('process/(:num)', 'PharmacyController::updateItemsAndStatus/$1', ['filter' => 'role:perm.farmasi_resep']);
        $routes->get('etiket/(:num)', 'PharmacyController::printLabel/$1', ['filter' => 'role:perm.farmasi_resep']);

        $routes->get('po', 'PharmacyProcurementController::poIndex', ['filter' => 'role:perm.farmasi_po']);
        $routes->post('po/store', 'PharmacyProcurementController::poStore', ['filter' => 'role:perm.farmasi_po']);
        $routes->post('po/status/(:num)', 'PharmacyProcurementController::poUpdateStatus/$1', ['filter' => 'role:perm.farmasi_po']);
        $routes->get('po/print/(:num)', 'PharmacyProcurementController::poPrint/$1', ['filter' => 'role:perm.farmasi_po']);

        $routes->get('penerimaan', 'PharmacyProcurementController::penerimaanIndex', ['filter' => 'role:perm.farmasi_penerimaan']);
        $routes->get('penerimaan/create', 'PharmacyProcurementController::penerimaanCreate', ['filter' => 'role:perm.farmasi_penerimaan']);
        $routes->get('penerimaan/create/(:num)', 'PharmacyProcurementController::penerimaanCreate/$1', ['filter' => 'role:perm.farmasi_penerimaan']);
        $routes->post('penerimaan/store', 'PharmacyProcurementController::penerimaanStore', ['filter' => 'role:perm.farmasi_penerimaan']);
        $routes->get('penerimaan/print/(:num)', 'PharmacyProcurementController::grnPrint/$1', ['filter' => 'role:perm.farmasi_penerimaan']);

        $routes->get('supplier', 'PharmacyInventoryController::suppliers', ['filter' => 'role:perm.farmasi_supplier']);
        $routes->post('supplier/store', 'PharmacyInventoryController::supplierStore', ['filter' => 'role:perm.farmasi_supplier']);
        $routes->post('supplier/update/(:num)', 'PharmacyInventoryController::supplierUpdate/$1', ['filter' => 'role:perm.farmasi_supplier']);
        $routes->get('kartu-stok', 'PharmacyInventoryController::stockCard', ['filter' => 'role:perm.farmasi_kartu_stok']);
        $routes->get('opname', 'PharmacyInventoryController::opnameIndex', ['filter' => 'role:perm.farmasi_opname']);
        $routes->post('opname/store', 'PharmacyInventoryController::opnameStore', ['filter' => 'role:perm.farmasi_opname']);
        $routes->get('opname/template', 'PharmacyInventoryController::opnameTemplate', ['filter' => 'role:perm.farmasi_opname']);
        $routes->post('opname/import', 'PharmacyInventoryController::opnameImport', ['filter' => 'role:perm.farmasi_opname']);
        $routes->get('retur', 'PharmacyInventoryController::returnIndex', ['filter' => 'role:perm.farmasi_retur']);
        $routes->post('retur/store', 'PharmacyInventoryController::returnStore', ['filter' => 'role:perm.farmasi_retur']);
    });

    // Kasir & Pembayaran
    $routes->group('kasir', ['filter' => 'role:perm.kasir'], static function ($routes) {
        $routes->get('/', 'CashierController::index');
        $routes->get('detail/(:num)', 'CashierController::detail/$1');
        $routes->post('toggle-bpjs/(:num)/(:num)', 'CashierController::toggleBpjsItem/$1/$2');
        $routes->post('add-item/(:num)', 'CashierController::addItem/$1');
        $routes->post('delete-item/(:num)/(:num)', 'CashierController::deleteItem/$1/$2');
        $routes->post('pay/(:num)', 'CashierController::pay/$1');
        $routes->post('installment/(:num)', 'CashierController::addInstallment/$1');
        $routes->post('void/(:num)', 'CashierController::voidPayment/$1');
        $routes->get('kwitansi/(:num)', 'CashierController::receipt/$1');
        $routes->post('shift/open', 'CashierController::openShift');
        $routes->post('shift/close/(:num)', 'CashierController::closeShift/$1');
        $routes->get('shift/print/(:num)', 'CashierController::shiftPrint/$1');
        $routes->get('laporan-shift', 'CashierController::shiftReport');
        $routes->get('laporan-shift/export', 'CashierController::shiftReportExport');
    });

    // Inventaris BMHP, Alkes & Kalibrasi Alat Medis
    $routes->group('inventaris-medis', ['filter' => 'role:perm.inventaris_medis'], static function ($routes) {
        $routes->get('/', 'MedicalAssetController::index');
        $routes->post('bmhp/store', 'MedicalAssetController::storeConsumable');
        $routes->post('bmhp/adjust/(:num)', 'MedicalAssetController::adjustConsumable/$1');
        $routes->post('asset/store', 'MedicalAssetController::storeAsset');
        $routes->post('asset/service/(:num)', 'MedicalAssetController::updateAssetService/$1');
    });

    // Manajemen Tenant Multi-Database (Central Admin Only)
    $routes->group('tenants', ['filter' => 'role:admin'], static function ($routes) {
        $routes->get('/', 'TenantController::index');
        $routes->get('status', 'TenantController::nocStatus');
        $routes->post('store', 'TenantController::store');
        $routes->post('update/(:num)', 'TenantController::update/$1');
        $routes->post('sync-all', 'TenantController::syncAll');
        $routes->post('toggle/(:num)', 'TenantController::toggleStatus/$1');
        $routes->post('delete/(:num)', 'TenantController::delete/$1');
        $routes->post('restore/(:num)', 'TenantController::restore/$1');
        $routes->post('enter/(:num)', 'TenantController::enterTenant/$1');
        $routes->get('exit', 'TenantController::exitTenant');
        $routes->post('subscription/(:num)', 'TenantController::updateSubscription/$1');
        $routes->post('maintenance', 'TenantController::toggleMaintenance');
        $routes->post('broadcast', 'TenantController::saveBroadcast');
        $routes->post('plans/store', 'TenantController::storePlan');
        $routes->post('plans/delete/(:num)', 'TenantController::deletePlan/$1');
        $routes->post('telegram/save', 'TenantController::saveTelegram');
        $routes->post('telegram/test', 'TenantController::testTelegram');
        $routes->post('sync-dev', 'TenantController::syncDevOnly');
        $routes->get('backup/(:num)', 'TenantController::backupTenant/$1');
    });

    // Bridging SATUSEHAT & BPJS PCare
    $routes->group('bridging', ['filter' => 'role:perm.bridging'], static function ($routes) {
        $routes->get('/', 'BridgingController::index');
        $routes->post('satusehat/save', 'BridgingController::saveSatuSehat');
        $routes->post('satusehat/test', 'BridgingController::testSatuSehat');
        $routes->post('satusehat/push/(:num)', 'BridgingController::pushSatuSehat/$1');
        $routes->post('bpjs/save', 'BridgingController::saveBpjs');
        $routes->post('bpjs/test', 'BridgingController::testBpjs');
        $routes->post('bpjs/peserta', 'BridgingController::checkBpjsPeserta');
        $routes->post('bpjs/push/(:num)', 'BridgingController::pushBpjs/$1');
    });

    // Paket Perawatan & Membership Pasien
    $routes->group('paket-perawatan', ['filter' => 'role:perm.paket_perawatan'], static function ($routes) {
        $routes->get('/', 'PackageController::index');
        $routes->post('store', 'PackageController::storePackage');
        $routes->post('assign', 'PackageController::assignToPatient');
        $routes->post('use-session/(:num)', 'PackageController::useSession/$1');
    });

    // Keuangan Operasional, Shift Staf & Komisi Asisten
    $routes->group('keuangan-operasional', ['filter' => 'role:perm.keuangan_operasional'], static function ($routes) {
        $routes->get('/', 'FinanceOpsController::index');
        $routes->post('expense/store', 'FinanceOpsController::storeExpense');
        $routes->post('expense/delete/(:num)', 'FinanceOpsController::deleteExpense/$1');
        $routes->post('shift/store', 'FinanceOpsController::storeShift');
        $routes->post('commission/store', 'FinanceOpsController::storeCommission');
    });

    // Absensi Karyawan & Penggajian (HR & Payroll)
    $routes->group('hr', ['filter' => 'role:perm.hr_absensi,perm.hr_payroll'], static function ($routes) {
        $routes->get('/', 'PayrollController::index');
        $routes->post('clock-in', 'PayrollController::clockIn');
        $routes->post('clock-out', 'PayrollController::clockOut');
        $routes->get('slip/(:num)', 'PayrollController::printSlip/$1');
        $routes->post('profile/save', 'PayrollController::saveProfile', ['filter' => 'role:perm.hr_payroll']);
        $routes->post('attendance/save', 'PayrollController::saveAttendance', ['filter' => 'role:perm.hr_payroll']);
        $routes->post('payroll/generate', 'PayrollController::generatePayroll', ['filter' => 'role:perm.hr_payroll']);
        $routes->post('payroll/update/(:num)', 'PayrollController::updatePayroll/$1', ['filter' => 'role:perm.hr_payroll']);
        $routes->post('payroll/pay/(:num)', 'PayrollController::payPayroll/$1', ['filter' => 'role:perm.hr_payroll']);
    });

    // Master Data Pasien
    $routes->get('master/pasien', 'MasterController::pasien', ['filter' => 'role:perm.master_pasien']);
    $routes->get('master/pasien/card/(:num)', 'MasterController::pasienCard/$1', ['filter' => 'role:perm.master_pasien']);
    $routes->post('master/pasien/store', 'MasterController::pasienStore', ['filter' => 'role:perm.registrasi']);
    $routes->post('master/pasien/update/(:num)', 'MasterController::pasienUpdate/$1', ['filter' => 'role:perm.registrasi']);

    // Master & Stok Obat
    $routes->group('master/obat', ['filter' => 'role:perm.farmasi_obat'], static function ($routes) {
        $routes->get('/', 'MasterController::obat');
        $routes->post('store', 'MasterController::obatStore');
        $routes->post('update/(:num)', 'MasterController::obatUpdate/$1');
        $routes->post('batch/store', 'MasterController::obatBatchStore');
        $routes->get('template', 'MasterController::obatTemplate');
        $routes->post('import', 'MasterController::obatImport');
    });

    // Master Klinik & Sistem RBAC
    $routes->group('master', static function ($routes) {
        $routes->get('poli', 'MasterController::poli', ['filter' => 'role:perm.master_klinik']);
        $routes->post('poli/store', 'MasterController::poliStore', ['filter' => 'role:perm.master_klinik']);
        $routes->post('poli/update/(:num)', 'MasterController::poliUpdate/$1', ['filter' => 'role:perm.master_klinik']);

        $routes->get('dokter', 'MasterController::dokter', ['filter' => 'role:perm.master_klinik']);
        $routes->post('dokter/store', 'MasterController::dokterStore', ['filter' => 'role:perm.master_klinik']);
        $routes->post('dokter/update/(:num)', 'MasterController::dokterUpdate/$1', ['filter' => 'role:perm.master_klinik']);
        $routes->post('dokter/jadwal/store/(:num)', 'MasterController::dokterScheduleStore/$1', ['filter' => 'role:perm.master_klinik']);
        $routes->post('dokter/jadwal/delete/(:num)', 'MasterController::dokterScheduleDelete/$1', ['filter' => 'role:perm.master_klinik']);

        $routes->get('tindakan', 'MasterController::tindakan', ['filter' => 'role:perm.master_klinik']);
        $routes->post('tindakan/store', 'MasterController::tindakanStore', ['filter' => 'role:perm.master_klinik']);
        $routes->post('tindakan/update/(:num)', 'MasterController::tindakanUpdate/$1', ['filter' => 'role:perm.master_klinik']);

        $routes->get('lab', 'MasterController::lab', ['filter' => 'role:perm.master_klinik']);
        $routes->post('lab/store', 'MasterController::labStore', ['filter' => 'role:perm.master_klinik']);
        $routes->post('lab/update/(:num)', 'MasterController::labUpdate/$1', ['filter' => 'role:perm.master_klinik']);

        $routes->get('shift', 'MasterController::shift', ['filter' => 'role:perm.master_klinik']);
        $routes->post('shift/store', 'MasterController::shiftStore', ['filter' => 'role:perm.master_klinik']);
        $routes->post('shift/update/(:num)', 'MasterController::shiftUpdate/$1', ['filter' => 'role:perm.master_klinik']);

        $routes->get('cabang', 'MasterController::cabang', ['filter' => 'role:perm.sistem_cabang']);
        $routes->post('cabang/store', 'MasterController::cabangStore', ['filter' => 'role:perm.sistem_cabang']);
        $routes->post('cabang/update/(:num)', 'MasterController::cabangUpdate/$1', ['filter' => 'role:perm.sistem_cabang']);
        $routes->post('cabang/settings', 'MasterController::cabangSettingsUpdate', ['filter' => 'role:perm.sistem_cabang']);
        $routes->get('cabang/backup', 'MasterController::backupDatabase', ['filter' => 'role:perm.sistem_cabang']);

        $routes->get('users', 'MasterController::users', ['filter' => 'role:perm.sistem_users']);
        $routes->post('users/store', 'MasterController::usersStore', ['filter' => 'role:perm.sistem_users']);
        $routes->post('users/update/(:num)', 'MasterController::usersUpdate/$1', ['filter' => 'role:perm.sistem_users']);

        $routes->get('rbac', 'MasterController::rbac', ['filter' => 'role:perm.sistem_rbac']);
        $routes->post('rbac/save', 'MasterController::rbacSave', ['filter' => 'role:perm.sistem_rbac']);
        $routes->post('rbac/reset', 'MasterController::rbacReset', ['filter' => 'role:perm.sistem_rbac']);

        $routes->get('icd', 'MasterController::icd', ['filter' => 'role:perm.master_klinik']);
        $routes->post('icd/sync-permenkes', 'MasterController::icdSyncPermenkes', ['filter' => 'role:perm.master_klinik']);
        $routes->get('icd10/template', 'MasterController::icdTemplate', ['filter' => 'role:perm.master_klinik']);
        $routes->post('icd10/import', 'MasterController::icdImport', ['filter' => 'role:perm.master_klinik']);
        $routes->post('icd10/store', 'MasterController::icd10Store', ['filter' => 'role:perm.master_klinik']);
        $routes->post('icd10/update/(:num)', 'MasterController::icd10Update/$1', ['filter' => 'role:perm.master_klinik']);
        $routes->post('icd9/store', 'MasterController::icd9Store', ['filter' => 'role:perm.master_klinik']);
        $routes->post('icd9/update/(:num)', 'MasterController::icd9Update/$1', ['filter' => 'role:perm.master_klinik']);
    });

    // Laporan Klinik
    $routes->group('laporan', ['filter' => 'role:perm.laporan'], static function ($routes) {
        $routes->get('/', 'ReportController::index');
        $routes->get('export', 'ReportController::exportExcel');
    });

    // Audit Log Viewer
    $routes->get('audit-logs', 'AuditLogController::index', ['filter' => 'role:perm.audit_logs']);
});
