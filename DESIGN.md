# Arsitektur & Desain Sistem — SIMKLINIK & RME Multi-Tenant SaaS

Dokumen ini merangkum arsitektur teknis, pola desain database, kontrol akses, serta desain antarmuka aplikasi **SIMKLINIK & RME**.

---

## 1. Arsitektur Aplikasi (CodeIgniter 4 MVC + Service Layer)

```text
Request HTTP
   │
   ▼
Filters (AuthFilter, RoleFilter, MaintenanceFilter, TenantFilter)
   │
   ▼
Controllers (app/Controllers/*)
   ├── Pelayanan   : RegistrationController, QueueController, AppointmentController, RmeController, LabController
   ├── Penunjang   : PharmacyController, PharmacyProcurementController, PharmacyInventoryController, MedicalAssetController
   ├── Keuangan    : CashierController, FinanceOpsController, PackageController, ReportController
   ├── Bridging    : BridgingController (SATUSEHAT & BPJS PCare)
   └── Sistem/SaaS : MasterController, TenantController, AuthController, AuditLogController, NotificationController
   │
   ▼
Libraries / Services (app/Libraries/*)
   ├── TenantService       (Dynamic DB switching & schema sync)
   ├── RbacRegistry        (Matriks izin role-to-menu dinamis)
   ├── BillingService      (Sinkronisasi tagihan & split penjamin Umum/BPJS)
   ├── ShiftMasterService  (Master shift kasir & auto-seed)
   ├── SatuSehatService    (OAuth2 & FHIR R4 resource mapping)
   ├── BpjsPcareService    (ConsID/Signature & bridging PCare)
   └── AuditLogger         (Audit trail aktivitas & perubahan data)
```

---

## 2. Arsitektur Multi-Tenant (Database-per-Tenant)

- **Central Database (`db_klinik`)**: Menyimpan tabel `tenants`, `subscription_plans`, `tenant_billings`, `global_settings`, dan data klinik utama.
- **Tenant Database (`db_klinik_<kode>`)**: Setiap klinik klien memiliki database terisolasi sendiri agar data pasien & rekam medis tidak tercampur.
- **Sinkronisasi Skema 1-Klik**: `TenantService` mendukung sinkronisasi tabel baru/perubahan skema dari database pusat ke seluruh database tenant serta sinkronisasi akun support `dev`.

---

## 3. Desain Keamanan & Integritas RME

- **RBAC Dinamis**: `RbacRegistry` mengelola izin per role (`admin`, `dokter`, `perawat`, `pendaftaran_kasir`, `apoteker`) pada level route filter (`role:perm.<key>`) dan visibilitas UI (`can_menu()`).
- **Isolasi Dokter di RME**: Dokter yang membuka RME pasien milik dokter lain otomatis masuk **Mode Baca-Saja (Read-Only)**; seluruh endpoint tulis menolak dengan HTTP `403`.
- **Integritas Catatan Klinis**: Assessment & CPPT yang berstatus `final` dikunci dan revisi hanya diperbolehkan melalui mekanisme **Addendum** yang tercatat di `rme_addendums` dan `audit_logs`.
- **Keamanan Upload**: Validasi ekstensi, MIME type, batas ukuran, `@getimagesize()`, random filename, serta `public/uploads/.htaccess` untuk memblokir eksekusi skrip di direktori upload.

---

## 4. Sistem Desain UI/UX

- **Palet Warna**: Medical Teal (`#0f766e` / `#0d9488`), Emerald (`#10b981`), Amber (`#f59e0b`), Rose (`#e11d48`), dan Slate Netral (`#f8fafc`, `#0f172a`).
- **Tipografi**: `Plus Jakarta Sans` dengan `tabular-nums` untuk angka antrian, tarif, jam praktik, dan nominal kasir.
- **Komponen Interaktif**:
  - **Odontogram Visual FDI** (gigi dewasa 11–48 & anak 51–85).
  - **Signature Pad HTML5 Canvas** untuk *Informed Consent* dan surat medis.
  - **Sliding Segmented Tabs** & transisi antar halaman yang halus (`klinik.css` + `klinik.js`).
  - **Layar TV Publik** (`/antrian/display` dan `/jadwal-dokter/display`) dengan Web Speech API & auto-refresh.
