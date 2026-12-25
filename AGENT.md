# AGENT.md — Panduan Arsitektur & Pengembangan AI Agent

Dokumen ini menjadi acuan teknis bagi developer dan AI coding agent yang bekerja pada repositori **SIMKLINIK & RME Multi-Tenant SaaS** (`CodeIgniter 4`).

---

## 1. Arsitektur Multi-Tenant (Database-per-Tenant)
- **Central Database (`db_klinik`)**: Menyimpan tabel `tenants`, `saas_plans`, `saas_billing_logs`, serta akun Super Admin Pusat & `dev`.
- **Tenant Database (`db_klinik_<slug>`)**: Setiap klinik client memiliki database MySQL terpisah.
- **Dynamic Switching**:
  - `BaseController::initController()` memeriksa `session()->get('tenant_db')`. Jika terisi (dan URI bukan `tenants*`), sistem memanggil `TenantService::switchToDatabase($tenantDb)` sebelum controller membaca database.
  - `TenantService::connectCentral()` selalu memaksa koneksi ke database pusat.
  - `TenantService::connectTenantFresh($dbName)` membuat koneksi non-shared (`Database::connect($cfg, false)`) untuk migrasi, sinkronisasi, atau health check.
- **Sinkronisasi Skema (`TenantService::syncAllTenants()`)**:
  - Menggunakan `CREATE TABLE IF NOT EXISTS ... LIKE` + `ALTER TABLE ... ADD COLUMN` dari Central DB ke setiap Tenant DB aktif, serta menyinkronkan akun `dev` (`TenantService::syncDevUser()`).
- **Global Guards (`BaseController`)**:
  - **Maintenance Mode**: File flag `writable/maintenance.json` memblokir semua tenant & halaman publik (`HTTP 503`), kecuali akun `dev` dan Central Admin.
  - **Subscription Expiry**: Memeriksa `session()->get('tenant_expired_at')`; jika melewati tanggal hari ini, akses diblokir (`HTTP 403`) kecuali untuk akun `dev`.

---

## 2. Konvensi Kode & Keamanan
- **Controller & Helpers**: Semua controller mewarisi `BaseController` (`$this->db`, `$this->session`, `$this->audit`, `$this->sharedViewData()`).
- **RBAC**: Gunakan `can_menu('key')` / `can_any_menu([...])` di view dan filter `'role:perm.<key>'` di `app/Config/Routes.php`.
- **CSRF**: Semua form POST dan AJAX POST wajib menyertakan CSRF token (`csrf_field()` atau header `X-CSRF-TOKEN` otomatis dari `public/assets/js/klinik.js`).
- **Kredensial Bridging & Alert**:
  - Konfigurasi SATUSEHAT & BPJS PCare disimpan per cabang di tabel `integration_configs`, dan semua transaksi dicatat di `bridging_logs`.
  - Pengaturan Bot Telegram NOC disimpan di `writable/telegram_alert.json` agar tetap terbaca meskipun MySQL offline.

---

## 3. Performa & Lingkungan Docker
- **OS & Runtime**: Aplikasi berjalan di container Docker (`app` PHP 8.4 + Apache, `db` MySQL 8.4) dari workspace Windows (`c:\xampp\htdocs\klinik_app`).
- **Optimasi Wajib Dipertahankan**:
  - DebugToolbar (`toolbar`) dinonaktifkan di `app/Config/Filters.php` untuk menghindari overhead I/O `writable/debugbar/` pada Docker bind-mount.
  - `clinic_setting()` dan `active_branch_id()` di `app/Helpers/klinik_helper.php` menggunakan *static request-level cache*.
  - `TenantService::ensureTenantsTable()` menggunakan guard `self::$tenantsTableEnsured`.

---

## 4. Perintah Verifikasi
- **Lint PHP** (wajib lulus sebelum selesai mengedit file PHP):
  ```powershell
  php -l <path/to/file.php>
  ```
- **Migrasi via Docker**:
  ```bash
  docker compose exec app php spark migrate
  ```
