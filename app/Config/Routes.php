<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Public Landing Page & Auth Routes
$routes->get('/', 'Home::index');
$routes->get('login', 'Auth\AuthController::login');
$routes->post('login', 'Auth\AuthController::attemptLogin');
$routes->get('logout', 'Auth\AuthController::logout');

// Public Waiting Room TV Display, Mobile Queue Checker, Self Check-In Kiosk & Health Check
$routes->get('health', 'Sistem\TenantController::healthCheck');
$routes->get('antrian/display', 'Pelayanan\QueueController::display');
$routes->get('antrian/display-data', 'Pelayanan\QueueController::displayData');
$routes->get('jadwal-dokter/display', 'Pelayanan\QueueController::doctorScheduleDisplay');
$routes->get('antrian/cek', 'Pelayanan\QueueController::publicCheck');
$routes->get('antrian/kiosk', 'Pelayanan\QueueController::kiosk');
$routes->get('antrian/kiosk/lookup', 'Pelayanan\QueueController::kioskLookup');
$routes->post('antrian/kiosk/register', 'Pelayanan\QueueController::kioskRegister');
$routes->get('booking', 'Pelayanan\AppointmentController::publicBooking');
$routes->get('booking/queue-info', 'Pelayanan\AppointmentController::publicQueueInfo');
$routes->post('booking', 'Pelayanan\AppointmentController::publicBookingSubmit');

// Authenticated Routes
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('status', 'Sistem\TenantController::nocStatus', ['filter' => 'role:admin']);
    $routes->get('dashboard', 'Dashboard\DashboardController::index');
    $routes->get('notifications/poll', 'Dashboard\NotificationController::poll');
    $routes->get('profil', 'Auth\AuthController::profile');
    $routes->post('profil/password', 'Auth\AuthController::updatePassword');
    $routes->post('switch-branch', 'Auth\AuthController::switchBranch', ['filter' => 'role:admin']);

    // Registrasi Kunjungan
    $routes->group('registrasi', ['filter' => 'role:perm.registrasi'], static function ($routes) {
        $routes->get('/', 'Pelayanan\RegistrationController::index');
        $routes->get('igd', 'Pelayanan\RegistrationController::igd');
        $routes->get('search-patient', 'Pelayanan\RegistrationController::searchPatient');
        $routes->post('quick-patient', 'Pelayanan\RegistrationController::storeQuickPatient');
        $routes->post('store', 'Pelayanan\RegistrationController::store');
    });

    // Janji Temu & Pengingat WhatsApp
    $routes->group('janji-temu', ['filter' => 'role:perm.janji_temu'], static function ($routes) {
        $routes->get('/', 'Pelayanan\AppointmentController::index');
        $routes->post('store', 'Pelayanan\AppointmentController::store');
        $routes->post('status/(:num)', 'Pelayanan\AppointmentController::updateStatus/$1');
        $routes->post('wa-reminded/(:num)', 'Pelayanan\AppointmentController::markWaReminded/$1');
        $routes->get('checkin-preview/(:num)', 'Pelayanan\AppointmentController::checkinPreview/$1');
        $routes->post('checkin/(:num)', 'Pelayanan\AppointmentController::checkin/$1');
    });

    // Antrian Poli & IGD
    $routes->group('antrian', ['filter' => 'role:perm.antrian_rj,perm.antrian_igd'], static function ($routes) {
        $routes->get('/', 'Pelayanan\QueueController::index');
        $routes->post('status/(:num)', 'Pelayanan\QueueController::updateStatus/$1');
        $routes->get('ticket/(:num)', 'Pelayanan\QueueController::printTicket/$1');
    });

    // RME Workspace (RJ & IGD)
    $routes->group('rme', ['filter' => 'role:perm.rme_rj,perm.rme_igd'], static function ($routes) {
        $routes->get('/', 'Pelayanan\RmeController::index');
        $routes->get('visit/(:num)', 'Pelayanan\RmeController::visit/$1');
        $routes->get('search-icd10', 'Pelayanan\RmeController::searchIcd10');
        $routes->get('search-icd9', 'Pelayanan\RmeController::searchIcd9');
        $routes->post('visit/(:num)/assessment', 'Pelayanan\RmeController::saveAssessment/$1');
        $routes->post('visit/(:num)/cppt', 'Pelayanan\RmeController::saveCppt/$1');
        $routes->post('cppt/delete/(:num)', 'Pelayanan\RmeController::deleteCppt/$1');
        $routes->post('visit/(:num)/addendum', 'Pelayanan\RmeController::addAddendum/$1');
        $routes->post('visit/(:num)/prescription', 'Pelayanan\RmeController::savePrescription/$1');
        $routes->post('visit/(:num)/lab-order', 'Pelayanan\RmeController::saveLabOrder/$1');
        $routes->post('visit/(:num)/finish', 'Pelayanan\RmeController::finishVisit/$1');
        $routes->get('attachment/(:num)/(:segment)', 'Pelayanan\RmeController::attachment/$1/$2');
        $routes->get('visit/(:num)/resume', 'Pelayanan\RmeController::resume/$1');
        $routes->post('visit/(:num)/letter', 'Pelayanan\RmeController::storeLetter/$1');
        $routes->get('letter/(:num)/print', 'Pelayanan\RmeController::printLetter/$1');
        $routes->post('visit/(:num)/media', 'Pelayanan\RmeController::uploadMedia/$1');
        $routes->get('media/(:num)', 'Pelayanan\RmeController::viewMedia/$1');
        $routes->post('media/delete/(:num)', 'Pelayanan\RmeController::deleteMedia/$1');
    });

    // Laboratorium
    $routes->group('laboratorium', ['filter' => 'role:perm.laboratorium'], static function ($routes) {
        $routes->get('/', 'Pelayanan\LabController::index');
        $routes->post('results/(:num)', 'Pelayanan\LabController::saveResults/$1');
        $routes->post('cancel/(:num)', 'Pelayanan\LabController::cancelOrder/$1');
        $routes->get('print/(:num)', 'Pelayanan\LabController::printResult/$1');
    });

    // Farmasi, E-Resep, PO & Penerimaan FEFO (granular per modul)
    $routes->group('farmasi', static function ($routes) {
        $routes->get('/', 'Farmasi\PharmacyController::index', ['filter' => 'role:perm.farmasi_resep']);
        $routes->post('process/(:num)', 'Farmasi\PharmacyController::updateItemsAndStatus/$1', ['filter' => 'role:perm.farmasi_resep']);
        $routes->get('etiket/(:num)', 'Farmasi\PharmacyController::printLabel/$1', ['filter' => 'role:perm.farmasi_resep']);

        $routes->get('po', 'Farmasi\PharmacyProcurementController::poIndex', ['filter' => 'role:perm.farmasi_po']);
        $routes->post('po/store', 'Farmasi\PharmacyProcurementController::poStore', ['filter' => 'role:perm.farmasi_po']);
        $routes->post('po/status/(:num)', 'Farmasi\PharmacyProcurementController::poUpdateStatus/$1', ['filter' => 'role:perm.farmasi_po']);
        $routes->get('po/print/(:num)', 'Farmasi\PharmacyProcurementController::poPrint/$1', ['filter' => 'role:perm.farmasi_po']);

        $routes->get('penerimaan', 'Farmasi\PharmacyProcurementController::penerimaanIndex', ['filter' => 'role:perm.farmasi_penerimaan']);
        $routes->get('penerimaan/create', 'Farmasi\PharmacyProcurementController::penerimaanCreate', ['filter' => 'role:perm.farmasi_penerimaan']);
        $routes->get('penerimaan/create/(:num)', 'Farmasi\PharmacyProcurementController::penerimaanCreate/$1', ['filter' => 'role:perm.farmasi_penerimaan']);
        $routes->post('penerimaan/store', 'Farmasi\PharmacyProcurementController::penerimaanStore', ['filter' => 'role:perm.farmasi_penerimaan']);
        $routes->get('penerimaan/print/(:num)', 'Farmasi\PharmacyProcurementController::grnPrint/$1', ['filter' => 'role:perm.farmasi_penerimaan']);

        $routes->get('supplier', 'Farmasi\PharmacyInventoryController::suppliers', ['filter' => 'role:perm.farmasi_supplier']);
        $routes->post('supplier/store', 'Farmasi\PharmacyInventoryController::supplierStore', ['filter' => 'role:perm.farmasi_supplier']);
        $routes->post('supplier/update/(:num)', 'Farmasi\PharmacyInventoryController::supplierUpdate/$1', ['filter' => 'role:perm.farmasi_supplier']);
        $routes->get('kartu-stok', 'Farmasi\PharmacyInventoryController::stockCard', ['filter' => 'role:perm.farmasi_kartu_stok']);
        $routes->get('opname', 'Farmasi\PharmacyInventoryController::opnameIndex', ['filter' => 'role:perm.farmasi_opname']);
        $routes->post('opname/store', 'Farmasi\PharmacyInventoryController::opnameStore', ['filter' => 'role:perm.farmasi_opname']);
        $routes->get('opname/template', 'Farmasi\PharmacyInventoryController::opnameTemplate', ['filter' => 'role:perm.farmasi_opname']);
        $routes->post('opname/import', 'Farmasi\PharmacyInventoryController::opnameImport', ['filter' => 'role:perm.farmasi_opname']);
        $routes->get('retur', 'Farmasi\PharmacyInventoryController::returnIndex', ['filter' => 'role:perm.farmasi_retur']);
        $routes->post('retur/store', 'Farmasi\PharmacyInventoryController::returnStore', ['filter' => 'role:perm.farmasi_retur']);
    });

    // Kasir & Pembayaran
    $routes->group('kasir', ['filter' => 'role:perm.kasir'], static function ($routes) {
        $routes->get('/', 'Keuangan\CashierController::index');
        $routes->get('detail/(:num)', 'Keuangan\CashierController::detail/$1');
        $routes->post('toggle-bpjs/(:num)/(:num)', 'Keuangan\CashierController::toggleBpjsItem/$1/$2');
        $routes->post('add-item/(:num)', 'Keuangan\CashierController::addItem/$1');
        $routes->post('delete-item/(:num)/(:num)', 'Keuangan\CashierController::deleteItem/$1/$2');
        $routes->post('pay/(:num)', 'Keuangan\CashierController::pay/$1');
        $routes->post('installment/(:num)', 'Keuangan\CashierController::addInstallment/$1');
        $routes->post('void/(:num)', 'Keuangan\CashierController::voidPayment/$1');
        $routes->get('kwitansi/(:num)', 'Keuangan\CashierController::receipt/$1');
        $routes->post('shift/open', 'Keuangan\CashierController::openShift');
        $routes->post('shift/close/(:num)', 'Keuangan\CashierController::closeShift/$1');
        $routes->get('shift/print/(:num)', 'Keuangan\CashierController::shiftPrint/$1');
        $routes->get('laporan-shift', 'Keuangan\CashierController::shiftReport');
        $routes->get('laporan-shift/export', 'Keuangan\CashierController::shiftReportExport');
    });

    // Inventaris BMHP, Alkes & Kalibrasi Alat Medis
    $routes->group('inventaris-medis', ['filter' => 'role:perm.inventaris_medis'], static function ($routes) {
        $routes->get('/', 'Master\MedicalAssetController::index');
        $routes->post('bmhp/store', 'Master\MedicalAssetController::storeConsumable');
        $routes->post('bmhp/adjust/(:num)', 'Master\MedicalAssetController::adjustConsumable/$1');
        $routes->post('asset/store', 'Master\MedicalAssetController::storeAsset');
        $routes->post('asset/service/(:num)', 'Master\MedicalAssetController::updateAssetService/$1');
    });

    // Manajemen Tenant Multi-Database (Central Admin Only)
    $routes->group('tenants', ['filter' => 'role:admin'], static function ($routes) {
        $routes->get('/', 'Sistem\TenantController::index');
        $routes->get('status', 'Sistem\TenantController::nocStatus');
        $routes->post('store', 'Sistem\TenantController::store');
        $routes->post('update/(:num)', 'Sistem\TenantController::update/$1');
        $routes->post('sync-all', 'Sistem\TenantController::syncAll');
        $routes->post('toggle/(:num)', 'Sistem\TenantController::toggleStatus/$1');
        $routes->post('delete/(:num)', 'Sistem\TenantController::delete/$1');
        $routes->post('restore/(:num)', 'Sistem\TenantController::restore/$1');
        $routes->post('enter/(:num)', 'Sistem\TenantController::enterTenant/$1');
        $routes->get('exit', 'Sistem\TenantController::exitTenant');
        $routes->post('subscription/(:num)', 'Sistem\TenantController::updateSubscription/$1');
        $routes->post('maintenance', 'Sistem\TenantController::toggleMaintenance');
        $routes->post('broadcast', 'Sistem\TenantController::saveBroadcast');
        $routes->post('plans/store', 'Sistem\TenantController::storePlan');
        $routes->post('plans/delete/(:num)', 'Sistem\TenantController::deletePlan/$1');
        $routes->post('telegram/save', 'Sistem\TenantController::saveTelegram');
        $routes->post('telegram/test', 'Sistem\TenantController::testTelegram');
        $routes->post('sync-dev', 'Sistem\TenantController::syncDevOnly');
        $routes->get('backup/(:num)', 'Sistem\TenantController::backupTenant/$1');
    });

    // Bridging SATUSEHAT & BPJS PCare
    $routes->group('bridging', ['filter' => 'role:perm.bridging'], static function ($routes) {
        $routes->get('/', 'Sistem\BridgingController::index');
        $routes->post('satusehat/save', 'Sistem\BridgingController::saveSatuSehat');
        $routes->post('satusehat/test', 'Sistem\BridgingController::testSatuSehat');
        $routes->post('satusehat/push/(:num)', 'Sistem\BridgingController::pushSatuSehat/$1');
        $routes->post('bpjs/save', 'Sistem\BridgingController::saveBpjs');
        $routes->post('bpjs/test', 'Sistem\BridgingController::testBpjs');
        $routes->post('bpjs/peserta', 'Sistem\BridgingController::checkBpjsPeserta');
        $routes->post('bpjs/push/(:num)', 'Sistem\BridgingController::pushBpjs/$1');
    });

    // Paket Perawatan & Membership Pasien
    $routes->group('paket-perawatan', ['filter' => 'role:perm.paket_perawatan'], static function ($routes) {
        $routes->get('/', 'Pelayanan\PackageController::index');
        $routes->post('store', 'Pelayanan\PackageController::storePackage');
        $routes->post('assign', 'Pelayanan\PackageController::assignToPatient');
        $routes->post('use-session/(:num)', 'Pelayanan\PackageController::useSession/$1');
    });

    // Keuangan Operasional, Shift Staf & Komisi Asisten
    $routes->group('keuangan-operasional', ['filter' => 'role:perm.keuangan_operasional'], static function ($routes) {
        $routes->get('/', 'Keuangan\FinanceOpsController::index');
        $routes->post('expense/store', 'Keuangan\FinanceOpsController::storeExpense');
        $routes->post('expense/delete/(:num)', 'Keuangan\FinanceOpsController::deleteExpense/$1');
        $routes->post('shift/store', 'Keuangan\FinanceOpsController::storeShift');
        $routes->post('commission/store', 'Keuangan\FinanceOpsController::storeCommission');
    });

    // Absensi Karyawan & Penggajian (HR & Payroll)
    $routes->group('hr', ['filter' => 'role:perm.hr_absensi,perm.hr_payroll'], static function ($routes) {
        $routes->get('/', 'Keuangan\PayrollController::index');
        $routes->post('clock-in', 'Keuangan\PayrollController::clockIn');
        $routes->post('clock-out', 'Keuangan\PayrollController::clockOut');
        $routes->get('slip/(:num)', 'Keuangan\PayrollController::printSlip/$1');
        $routes->post('profile/save', 'Keuangan\PayrollController::saveProfile', ['filter' => 'role:perm.hr_payroll']);
        $routes->post('attendance/save', 'Keuangan\PayrollController::saveAttendance', ['filter' => 'role:perm.hr_payroll']);
        $routes->post('payroll/generate', 'Keuangan\PayrollController::generatePayroll', ['filter' => 'role:perm.hr_payroll']);
        $routes->post('payroll/update/(:num)', 'Keuangan\PayrollController::updatePayroll/$1', ['filter' => 'role:perm.hr_payroll']);
        $routes->post('payroll/pay/(:num)', 'Keuangan\PayrollController::payPayroll/$1', ['filter' => 'role:perm.hr_payroll']);
    });

    // Master Data Pasien
    $routes->get('master/pasien', 'Master\MasterController::pasien', ['filter' => 'role:perm.master_pasien']);
    $routes->get('master/pasien/card/(:num)', 'Master\MasterController::pasienCard/$1', ['filter' => 'role:perm.master_pasien']);
    $routes->post('master/pasien/store', 'Master\MasterController::pasienStore', ['filter' => 'role:perm.registrasi']);
    $routes->post('master/pasien/update/(:num)', 'Master\MasterController::pasienUpdate/$1', ['filter' => 'role:perm.registrasi']);

    // Master & Stok Obat
    $routes->group('master/obat', ['filter' => 'role:perm.farmasi_obat'], static function ($routes) {
        $routes->get('/', 'Master\MasterController::obat');
        $routes->post('store', 'Master\MasterController::obatStore');
        $routes->post('update/(:num)', 'Master\MasterController::obatUpdate/$1');
        $routes->post('batch/store', 'Master\MasterController::obatBatchStore');
        $routes->get('template', 'Master\MasterController::obatTemplate');
        $routes->post('import', 'Master\MasterController::obatImport');
    });

    // Master Klinik & Sistem RBAC
    $routes->group('master', static function ($routes) {
        $routes->get('poli', 'Master\MasterController::poli', ['filter' => 'role:perm.master_klinik']);
        $routes->post('poli/store', 'Master\MasterController::poliStore', ['filter' => 'role:perm.master_klinik']);
        $routes->post('poli/update/(:num)', 'Master\MasterController::poliUpdate/$1', ['filter' => 'role:perm.master_klinik']);

        $routes->get('dokter', 'Master\MasterController::dokter', ['filter' => 'role:perm.master_klinik']);
        $routes->post('dokter/store', 'Master\MasterController::dokterStore', ['filter' => 'role:perm.master_klinik']);
        $routes->post('dokter/update/(:num)', 'Master\MasterController::dokterUpdate/$1', ['filter' => 'role:perm.master_klinik']);
        $routes->post('dokter/jadwal/store/(:num)', 'Master\MasterController::dokterScheduleStore/$1', ['filter' => 'role:perm.master_klinik']);
        $routes->post('dokter/jadwal/delete/(:num)', 'Master\MasterController::dokterScheduleDelete/$1', ['filter' => 'role:perm.master_klinik']);

        $routes->get('tindakan', 'Master\MasterController::tindakan', ['filter' => 'role:perm.master_klinik']);
        $routes->post('tindakan/store', 'Master\MasterController::tindakanStore', ['filter' => 'role:perm.master_klinik']);
        $routes->post('tindakan/update/(:num)', 'Master\MasterController::tindakanUpdate/$1', ['filter' => 'role:perm.master_klinik']);

        $routes->get('lab', 'Master\MasterController::lab', ['filter' => 'role:perm.master_klinik']);
        $routes->post('lab/store', 'Master\MasterController::labStore', ['filter' => 'role:perm.master_klinik']);
        $routes->post('lab/update/(:num)', 'Master\MasterController::labUpdate/$1', ['filter' => 'role:perm.master_klinik']);

        $routes->get('shift', 'Master\MasterController::shift', ['filter' => 'role:perm.master_klinik']);
        $routes->post('shift/store', 'Master\MasterController::shiftStore', ['filter' => 'role:perm.master_klinik']);
        $routes->post('shift/update/(:num)', 'Master\MasterController::shiftUpdate/$1', ['filter' => 'role:perm.master_klinik']);

        $routes->get('cabang', 'Master\MasterController::cabang', ['filter' => 'role:perm.sistem_cabang']);
        $routes->post('cabang/store', 'Master\MasterController::cabangStore', ['filter' => 'role:perm.sistem_cabang']);
        $routes->post('cabang/update/(:num)', 'Master\MasterController::cabangUpdate/$1', ['filter' => 'role:perm.sistem_cabang']);
        $routes->post('cabang/settings', 'Master\MasterController::cabangSettingsUpdate', ['filter' => 'role:perm.sistem_cabang']);
        $routes->get('cabang/backup', 'Master\MasterController::backupDatabase', ['filter' => 'role:perm.sistem_cabang']);

        $routes->get('users', 'Master\MasterController::users', ['filter' => 'role:perm.sistem_users']);
        $routes->post('users/store', 'Master\MasterController::usersStore', ['filter' => 'role:perm.sistem_users']);
        $routes->post('users/update/(:num)', 'Master\MasterController::usersUpdate/$1', ['filter' => 'role:perm.sistem_users']);

        $routes->get('rbac', 'Master\MasterController::rbac', ['filter' => 'role:perm.sistem_rbac']);
        $routes->post('rbac/save', 'Master\MasterController::rbacSave', ['filter' => 'role:perm.sistem_rbac']);
        $routes->post('rbac/reset', 'Master\MasterController::rbacReset', ['filter' => 'role:perm.sistem_rbac']);

        $routes->get('icd', 'Master\MasterController::icd', ['filter' => 'role:perm.master_klinik']);
        $routes->post('icd/sync-permenkes', 'Master\MasterController::icdSyncPermenkes', ['filter' => 'role:perm.master_klinik']);
        $routes->get('icd10/template', 'Master\MasterController::icdTemplate', ['filter' => 'role:perm.master_klinik']);
        $routes->post('icd10/import', 'Master\MasterController::icdImport', ['filter' => 'role:perm.master_klinik']);
        $routes->post('icd10/store', 'Master\MasterController::icd10Store', ['filter' => 'role:perm.master_klinik']);
        $routes->post('icd10/update/(:num)', 'Master\MasterController::icd10Update/$1', ['filter' => 'role:perm.master_klinik']);
        $routes->post('icd9/store', 'Master\MasterController::icd9Store', ['filter' => 'role:perm.master_klinik']);
        $routes->post('icd9/update/(:num)', 'Master\MasterController::icd9Update/$1', ['filter' => 'role:perm.master_klinik']);
    });

    // Laporan Klinik
    $routes->group('laporan', ['filter' => 'role:perm.laporan'], static function ($routes) {
        $routes->get('/', 'Keuangan\ReportController::index');
        $routes->get('export', 'Keuangan\ReportController::exportExcel');
    });

    // Audit Log Viewer
    $routes->get('audit-logs', 'Sistem\AuditLogController::index', ['filter' => 'role:perm.audit_logs']);
});
