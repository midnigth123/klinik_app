# SIMKLINIK & RME — Sistem Informasi Manajemen Klinik Multi-Tenant SaaS

Aplikasi **Rekam Medis Elektronik (RME) & SIMKLINIK** terintegrasi berbasis **CodeIgniter 4 + MySQL 8.4 + Bootstrap 5** yang dirancang untuk **Klinik Umum, Klinik Pratama, Klinik Spesialis, maupun Klinik Gigi (Dental)**, dilengkapi arsitektur **SaaS Multi-Tenant (Database-per-Tenant)**.

---

## Fitur Utama

### 1. Pelayanan Pasien & Antrian
- **Registrasi & Anjungan Mandiri (Kiosk)**: Pendaftaran Rawat Jalan, IGD (dengan triase & toggle aktif/nonaktif), serta **Kiosk Self Check-In** (`/antrian/kiosk`) ber-QR Code.
- **Janji Temu & Pengingat WhatsApp**: Booking jadwal kontrol (`/janji-temu`), pengingat WA 1-klik, dan *check-in* langsung ke antrian.
- **Display Antrian TV & Cek Antrian Online**: Layar TV ruang tunggu (`/antrian/display`) dengan panggilan suara (Web Speech API) serta halaman publik mobile (`/antrian/cek`) via QR Code tiket.

### 2. Rekam Medis Elektronik (RME) & Dental
- **Assessment & Tanda Vital (TTV)** serta form spesialis **Odontogram Visual Interaktif (Notasi FDI 11–48 & 51–85)** untuk Klinik Gigi dan form Kandungan.
- **CPPT SOAP + ICD-10 & ICD-9-CM** dengan penguncian catatan final dan sistem **Addendum Terlog**.
- **E-Resep, Order Lab, Surat Medis & Informed Consent**: Termasuk **Tanda Tangan Digital (Signature Pad)** di layar dan cetak Resume Medis.
- **Galeri Foto Klinis & Radiologi**: Upload & preview foto *Before–After* dan rontgen (*Panoramic / Periapical*).

### 3. Farmasi FEFO, Kasir, BMHP & Keuangan
- **Farmasi Lengkap**: Antrian E-Resep, Purchase Order (PO), Penerimaan Barang (FEFO), Kartu Stok & Expired Date, Stock Opname, Retur, dan Supplier.
- **Kasir & Cicilan**: Tagihan otomatis, penyesuaian BPJS vs Umum, pembayaran lunas maupun **DP / Cicilan bertahap**, shift kasir, dan cetak kwitansi.
- **Paket Perawatan & Membership**: Manajemen paket tindakan (misal kontrol behel / scaling) dan pelacakan kuota sesi (`/paket-perawatan`).
- **BMHP, Alkes & Kalibrasi Alat**: Kontrol stok bahan medis habis pakai dan jadwal kalibrasi alat medis (`/inventaris-medis`).
- **Laporan, Jasa Medis & Laba Rugi**: Grafik analitik dashboard, rekap jasa medis dokter, ekspor Excel (`.xlsx`), serta pencatatan pengeluaran & komisi asisten (`/keuangan-operasional`).

### 4. Bridging & SaaS Multi-Tenant
- **Bridging SATUSEHAT & BPJS PCare** (`/bridging`): Mendukung mode **Simulasi / Demo Lokal**, **Sandbox (UAT)**, dan **Production**, lengkap dengan **Log Transaksi API**.
- **Manajemen Tenant (Database-per-Tenant)** (`/tenants`): Auto-create database per klinik client, **1-Klik Sinkron Skema DB & Akun `dev`**, **Master Paket & Riwayat Billing**, **Global Maintenance Mode**, **Broadcast Pengumuman**, **NOC Server Monitor** (`/status`), **Health Check JSON** (`/health`), dan **Bot Alert Telegram**.
- **White-Label**: Nama klinik, tagline, alamat, dan **Logo Klinik Custom** dapat diatur per cabang/tenant (`/master/cabang`), plus **Backup Database 1-Klik (`.sql`)**.

---

## Teknologi

- **Backend**: PHP 8.4, CodeIgniter 4
- **Database**: MySQL 8.4 (`db_klinik` + dynamic `db_klinik_<tenant>`)
- **Frontend**: Bootstrap 5.3, Bootstrap Icons, DataTables, Select2, SweetAlert2, Chart.js, QRCode.js
- **Container**: Docker & Docker Compose (`app`, `db`, `phpmyadmin`)

---

## Instalasi & Menjalankan (Docker)

1. Jalankan container:
   ```bash
   docker compose up -d --build
   ```
2. Jalankan migrasi & seeder awal:
   ```bash
   docker compose exec app php spark migrate
   docker compose exec app php spark db:seed InitialClinicSeeder
   ```
3. Akses aplikasi di browser:
   - **Aplikasi**: `http://localhost:8090`
   - **NOC Status**: `http://localhost:8090/status`
   - **Health Check**: `http://localhost:8090/health`
   - **phpMyAdmin**: `http://localhost:8081`

---

## Struktur Direktori Penting

- `app/Controllers/` — Controller modul klinis, farmasi, kasir, bridging, dan tenant SaaS
- `app/Libraries/` — `TenantService`, `SatuSehatService`, `BpjsPcareService`, `BillingService`, `RbacRegistry`, `AuditLogLibrary`
- `app/Database/Migrations/` — Skema tabel database
- `app/Views/` — Template UI berbasis `layouts/main.php`
- `public/assets/css/klinik.css` & `public/assets/js/klinik.js` — Sistem desain UI & utilitas JS global
