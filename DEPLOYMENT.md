# Panduan Deployment — SIMKLINIK & RME Multi-Tenant SaaS

Dokumen ini menjelaskan langkah instalasi, konfigurasi environment, dan deployment aplikasi **SIMKLINIK & RME** menggunakan **Docker Compose** maupun server **Linux/Windows (Apache/Nginx + PHP 8.4 + MySQL 8.4)**.

---

## 1. Prasyarat Sistem

- **PHP**: 8.2 – 8.4 (ekstensi `mysqli`, `intl`, `mbstring`, `gd`, `zip`, `curl`, `json`)
- **Database**: MySQL 8.0+ / 8.4 atau MariaDB 10.6+
- **Web Server**: Apache (`mod_rewrite` aktif) atau Nginx + PHP-FPM
- **Composer** (jika deploy non-Docker)
- **Docker & Docker Compose** (direkomendasikan)

---

## 2. Deployment Menggunakan Docker (Direkomendasikan)

1. **Salin dan sesuaikan file environment**:
   ```bash
   cp .env.example .env
   ```
   Pastikan parameter utama di `.env` sudah sesuai untuk production:
   - `CI_ENVIRONMENT = production`
   - `app.baseURL = 'https://domain-klinik-anda.id/'`
   - `database.default.hostname = db`
   - `database.default.database = db_klinik`
   - `database.default.username` & `database.default.password` yang kuat.

2. **Build dan jalankan container**:
   ```bash
   docker compose up -d --build
   ```

3. **Jalankan migrasi & seeder database awal**:
   ```bash
   docker compose exec app php spark migrate
   docker compose exec app php spark db:seed InitialClinicSeeder
   ```

4. **Verifikasi layanan**:
   - Aplikasi utama: `http://localhost:8090` (atau domain reverse proxy Anda)
   - Health Check JSON: `http://localhost:8090/health`
   - NOC Server Monitor: `http://localhost:8090/status`

---

## 3. Deployment Manual (VPS / Shared / On-Premise)

1. Clone repository dan install dependency:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
2. Arahkan **DocumentRoot** web server ke folder `public/` (bukan root project).
3. Pastikan folder berikut memiliki izin tulis (*writable*):
   - `writable/` (`cache`, `logs`, `session`, `uploads`)
   - `public/uploads/` (logo, foto dokter, lampiran media klinis)
4. Jalankan migrasi & seeder:
   ```bash
   php spark migrate
   php spark db:seed InitialClinicSeeder
   ```

---

## 4. Checklist Keamanan Sebelum Go-Live

- [ ] Set `CI_ENVIRONMENT = production` di `.env`.
- [ ] Aktifkan HTTPS (SSL/TLS) melalui Nginx/Caddy/Cloudflare reverse proxy.
- [ ] Pastikan `app.forceGlobalSecureRequests = true` dan cookie `Secure` aktif saat memakai HTTPS.
- [ ] Ganti seluruh password default (`admin`, `kasir`, `perawat`, `dokter`, `apoteker`, `dev`).
- [ ] Pastikan file rahasia (`.env`, `writable/telegram_alert.json`, `writable/telegram_last_alert.txt`) tidak pernah di-commit ke Git.
- [ ] Konfigurasikan **Bot Alert Telegram** di `/tenants` dan pantau endpoint `/health` menggunakan UptimeRobot / Better Stack.
- [ ] Jadwalkan backup database berkala (atau gunakan fitur **Backup `.sql`** di `/master/cabang` dan `/tenants`).
