# SOP Keamanan, Backup, Retensi RME & Kepatuhan Regulasi

Dokumen ini menjadi panduan standar operasional sebelum dan selama aplikasi **SimKlinik & RME** dijalankan di lingkungan produksi klien.

---

## 1. Checklist Go-Live Produksi (P0)
1. **Environment Mode:** Gunakan `docker-compose.prod.yml` atau pastikan `CI_ENVIRONMENT = production` di `.env` agar detail stack trace tidak tampil ke pengguna.
2. **Kredensial Unik:** Ganti seluruh password default (`DB_PASSWORD`, `DB_ROOT_PASSWORD`, `saas.dev_default_password`, dan password akun `admin` awal) dengan secret acak yang kuat.
3. **HTTPS / TLS Wajib:** Jalankan aplikasi di belakang reverse proxy HTTPS (Nginx/Caddy/Cloudflare). Saat `ENVIRONMENT === 'production'` dan request HTTPS (atau `app.forceHTTPS = true`), aplikasi otomatis mengaktifkan `forceGlobalSecureRequests` dan cookie `Secure`.
4. **Proteksi `.env` & Folder `writable/`:** Pastikan `.env` tidak masuk ke Git dan folder `writable/` berada di luar webroot `public/`.

---

## 2. SOP Backup Otomatis & Disaster Recovery
Selain fitur **Backup SQL** di panel Manajemen Tenant & Pengaturan Cabang (yang tercatat di `audit_logs`), pengelola server wajib menjadwalkan backup otomatis harian:

- **Frekuensi:** Minimal 1x/hari (pukul 02:00 WIB) untuk `db_klinik` dan seluruh database `db_klinik_*`.
- **Script Siap Pakai:**
  - Linux / VPS Docker: `scripts/backup_all_tenants.sh`
  - Windows / Docker Desktop (Task Scheduler): `scripts/backup_all_tenants.ps1`
- **Contoh Cron Harian (Linux Server):**
  ```bash
  0 2 * * * DB_ROOT_PASSWORD="password_root_anda" /path/to/klinik_app/scripts/backup_all_tenants.sh >> /var/log/klinik_backup.log 2>&1
  ```
- **Off-Site & Enkripsi:** Salin arsip `.sql.gz` ke penyimpanan terpisah (S3/R2/Google Drive terenkripsi) dan lakukan uji coba *restore* minimal 1x setiap kuartal.

---

## 3. Kebijakan Retensi Rekam Medis Elektronik (PMK No. 24 Tahun 2022)
- **Masa Retensi:** Data rekam medis elektronik pasien wajib disimpan sekurang-kurangnya **25 tahun** sejak tanggal kunjungan terakhir pasien.
- **Integritas Data:**
  - Assessment & CPPT berstatus `FINAL` terkunci dan hanya dapat direvisi melalui fitur **Addendum** ber-alasan (tercatat di `audit_logs`).
  - Media/berkas radiologi pada kunjungan yang sudah `selesai` atau `FINAL` terkunci dari penghapusan permanen.
  - Seluruh akses pembacaan resume medis, lampiran, media RME, serta ekspor backup SQL tercatat di `audit_logs`.
- **Pengakhiran Layanan (Offboarding):** Jika klinik berhenti berlangganan SaaS, tenant dinonaktifkan (`is_active = 0`) terlebih dahulu dan admin klinik berhak menerima ekspor penuh database/resume pasien sebelum penghapusan permanen sesuai perjanjian kontrak.

---

## 4. Persetujuan Pasien (*Informed Consent* & UU No. 27 Tahun 2022 - UU PDP)
- Klinik wajib menyediakan persetujuan umum (*General Consent*) saat registrasi pasien baru, termasuk persetujuan pemrosesan data kesehatan elektronik (NIK, nomor BPJS, riwayat medis, dan lampiran penunjang) serta pengiriman pengingat jadwal melalui WhatsApp/Booking Online.
- Akses data sensitif dibatasi berdasarkan peran (RBAC) dan cabang (`branch_id`), serta mode baca-saja (*read-only*) antar dokter.

---

## 5. Status Interoperabilitas (SATUSEHAT & BPJS PCare)
- Aplikasi menyediakan modul **Bridging SATUSEHAT & BPJS PCare** dengan mode `Simulasi / Demo Lokal`, `Sandbox`, dan `Production`.
- Dalam dokumen penawaran/kontrak ke klien, status fitur bridging wajib dipisahkan secara jelas: **Siap Bridging (membutuhkan kredensial resmi faskes dari Kemenkes/BPJS seperti Organization ID, Client Key/Secret, dan kode PPK/PCare)**.
