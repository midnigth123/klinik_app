# Changelog — SIMKLINIK & RME Multi-Tenant SaaS

Semua perubahan penting pada proyek **SIMKLINIK & RME** dicatat di dokumen ini.

---

## [1.4.0] — 2026-12-26

### Ditambahkan
- **Booking Online Pasien ala MJKN (`/booking`)**:
  - Penerbitan **Nomor Antrian Poli** langsung saat booking (`queue_seq` & `queue_number`), info antrian *real-time* per poli, input **NIK / No. RM / No. Kartu BPJS** dengan sinkronisasi otomatis ke Master Pasien (`patients`).
  - Modal **Check-in & Lengkapi Data Master Pasien** di `/janji-temu` untuk mendeteksi dan melengkapi kolom yang belum lengkap (NIK, BPJS, Tanggal Lahir, Alamat, General Consent) sebelum pasien masuk antrian.
- **Display TV Jadwal Dokter (`/jadwal-dokter/display`) & Foto Dokter**:
  - Upload foto dokter di **Master Dokter** (`/master/dokter`) dengan validasi MIME, ekstensi, ukuran, dan `@getimagesize()`.
  - Layar TV Jadwal Praktik Dokter (*Sedang Praktik*, *Akan Praktik*, *Selesai*), progress bar praktik, tabel mingguan, serta *running text ticker*.
- **Kasir Wajib Buka Shift, Master Shift & Laporan Per Shift**:
  - Pengaturan **Master Shift** (`/master/shift`) yang otomatis mengisi modal awal & catatan saat **Buka Shift Kasir**.
  - Penguncian transaksi pembayaran & DP/cicilan apabila shift kasir belum dibuka.
  - Status tagihan otomatis **Cicilan** (`cicilan`) ketika pasien membayar DP bertahap.
  - Halaman **Laporan Per Shift Kasir** (`/kasir/laporan-shift`) lengkap dengan filter tanggal/shift/kasir, rincian per metode pembayaran, detail transaksi, cetak rekap, dan ekspor Excel (`.xlsx`).
- **RBAC Dinamis untuk Modul Baru**:
  - Pemisahan izin akses di `/master/rbac` untuk `janji_temu`, `antrian_publik`, `inventaris_medis`, `keuangan_operasional`, `paket_perawatan`, dan `bridging`.
- **Mode Baca-Saja (Read-Only) RME Antar Dokter**:
  - Dokter yang membuka RME pasien milik dokter lain hanya dapat melihat data (*Read-Only*), dengan seluruh endpoint tulis dan tombol simpan/finalisasi terkunci.
  - Otomatis kembali ke `/antrian` (terfilter per dokter yang login) setelah klik **Selesai Periksa**.

### Diperbaiki
- Perbaikan **Void Pembayaran** di modal Kasir (`data-bs-focus="false"`) agar kolom alasan pembatalan dapat diketik normal.
- Perbaikan dropdown **Master Supplier** pada Penerimaan Barang (FEFO), PO, dan Retur Obat.
- Penyembunyian tombol cetak pada tiket **Anjungan Kiosk** saat `@media print`.
- Penambahan `writable/telegram_alert.json` dan `writable/telegram_last_alert.txt` ke `.gitignore`.

---

## [1.3.0] — 2026-12-25

### Ditambahkan
- **SaaS Multi-Tenant Landlord (`/tenants`)**: Auto-create database per tenant, 1-klik sinkron skema DB & akun `dev`, Master Paket & Riwayat Billing, Global Maintenance Mode, Broadcast Pengumuman, NOC Server Monitor (`/status`), Health Check JSON (`/health`), dan Bot Alert Telegram.
- **Audit Keamanan & Kepatuhan Regulasi RME**: Proteksi upload file (`public/uploads/.htaccess`), keamanan cookie & sesi, serta alur Addendum untuk catatan RME final.

---

## [1.2.0] — 2026-12-20

### Ditambahkan
- **Modul Klinik Gigi (Dental)** dengan **Odontogram Visual Interaktif (Notasi FDI)**.
- **Anjungan Mandiri (Kiosk)** ber-QR Code (`/antrian/kiosk`) & **Cek Antrian Live** (`/antrian/cek`).
- **Bridging SATUSEHAT & BPJS PCare** (`/bridging`) dengan mode Simulasi, Sandbox, dan Production.
- **Paket Perawatan & Membership**, **BMHP & Alat Medis**, serta **Keuangan Operasional & Komisi**.

---

## [1.0.0] — 2026-12-01

### Rilis Awal
- Core SIMKLINIK: Registrasi Rawat Jalan & IGD, Antrian Suara TV, RME (Assessment/TTV, CPPT SOAP + ICD-10/9, E-Resep, Order Lab, Surat Medis), Farmasi FEFO, Kasir, Master Data, RBAC, dan Laporan Klinik.
