# Product Requirements Document (PRD) — SIMKLINIK & RME SaaS

**Versi Dokumen**: 2.0  
**Target Pasar**: Klinik Pratama, Klinik Umum, Klinik Spesialis, dan Klinik Gigi (Dental) di Indonesia  
**Model Bisnis**: SaaS Multi-Tenant (Database-per-Tenant) & White-Label

---

## 1. Visi Produk
Menyediakan platform manajemen klinik dan Rekam Medis Elektronik (RME) yang modern, cepat, terstandar RME Indonesia (siap SATUSEHAT FHIR & BPJS PCare), serta mudah dijual dan dikelola untuk banyak pemilik klinik berbeda dari satu pusat kendali SaaS.

---

## 2. Pengguna & Peran (Personas)
1. **Super Admin SaaS / Developer (`dev`)**: Mengelola tenant baru, paket langganan, riwayat billing, sinkronisasi skema database, broadcast pengumuman, mode maintenance global, dan monitoring server NOC.
2. **Admin Klinik**: Mengatur profil & logo klinik, cabang, poli, dokter, tarif tindakan, user, RBAC, serta backup database.
3. **Pendaftaran & Kasir**: Mengelola registrasi pasien, janji temu & pengingat WA, antrian poli, pembayaran lunas/DP cicilan, serta shift kasir.
4. **Perawat / Bidan / Asisten**: Melakukan skrining awal, tanda vital (TTV), triase IGD, serta pencatatan komisi & shift.
5. **Dokter / Dokter Gigi**: Mengisi Assessment awal, Odontogram FDI (khusus poli gigi), CPPT SOAP + ICD-10/9-CM, E-Resep, Order Lab, Galeri Foto/Radiologi, dan Surat Medis + TTD Digital.
6. **Apoteker / Farmasi**: Memproses E-Resep dengan metode FEFO, Purchase Order (PO), Penerimaan barang, Stock Opname, Retur, dan BMHP.
7. **Pasien**: Melakukan *self check-in* di Kiosk lobi dan memantau sisa antrian via QR Code di HP (`/antrian/cek`).

---

## 3. Kebutuhan Fungsional Utama

| Modul | Kebutuhan Fungsional |
| :--- | :--- |
| **Multi-Tenant SaaS** | Auto-create DB per tenant (`db_klinik_<slug>`), 1-klik sync skema & akun `dev`, manajemen paket & auto-expire langganan, global maintenance mode, broadcast banner, NOC `/status`, `/health`, & alert Telegram. |
| **White-Label** | Nama klinik, tagline, alamat, prefix RM, toggle IGD, dan upload logo custom per cabang yang tampil di UI & dokumen cetak. |
| **Pelayanan & Antrian** | Registrasi RJ/IGD, Kiosk mandiri, Janji Temu + WA reminder, Display TV (suara), dan Cek Antrian QR. |
| **RME & Dental** | TTV, Odontogram FDI (permanen & sulung), CPPT SOAP + ICD-10/9-CM, penguncian final + Addendum, Galeri Foto/Rontgen, Surat Medis + Signature Pad. |
| **Farmasi & Inventaris** | E-Resep, batch FEFO, PO, GRN, Kartu Stok, Opname, Retur, Supplier, serta kontrol BMHP & kalibrasi alat medis. |
| **Kasir & Keuangan** | Tagihan otomatis (Umum/BPJS), DP/Cicilan bertahap, Paket Perawatan & Membership, Pengeluaran Kas Kecil & Laba Bersih, serta Rekap Jasa Medis Dokter & Komisi Asisten. |
| **Bridging Eksternal** | Integrasi SATUSEHAT (OAuth2, Patient IHS, Encounter) dan BPJS PCare (HMAC-SHA256, Cek Peserta, Kunjungan) dalam mode Simulasi, Sandbox, & Production. |

---

## 4. Kebutuhan Non-Fungsional
- **Keamanan**: Password di-hash dengan `PASSWORD_BCRYPT`, proteksi CSRF pada seluruh form/AJAX, RBAC granular per menu, dan `audit_logs` untuk aksi sensitif.
- **Isolasi Data**: Setiap tenant terpisah pada level database MySQL sehingga data pasien antar pemilik klinik tidak bercampur.
- **Ketersediaan & Monitoring**: Endpoint `/health` tersedia publik untuk integrasi pemantauan 24/7 (UptimeRobot/Better Stack) dengan alert otomatis ke Telegram saat terjadi kegagalan koneksi DB.
- **Performa**: Request-level caching untuk pengaturan & cabang, serta penonaktifan overhead debug pada lingkungan operasional.
