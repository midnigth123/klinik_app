# Panduan Pengguna — SIMKLINIK & RME

Panduan ringkas operasional harian untuk setiap peran di klinik.

---

## 1. Alur Pasien (Dari Booking Hingga Pulang)

```text
Booking Online (/booking) atau Kiosk (/antrian/kiosk) atau Loket (/registrasi)
   │
   ▼
Check-in & Antrian Poli (/janji-temu -> /antrian)
   │  (Petugas melengkapi Master Pasien jika ada data yang belum lengkap)
   ▼
Pemeriksaan Dokter / Perawat (/rme)
   │  ├── Assessment & TTV (+ Odontogram jika Poli Gigi)
   │  ├── CPPT SOAP + Diagnosa ICD-10 & Tindakan ICD-9-CM
   │  ├── E-Resep -> masuk otomatis ke Farmasi
   │  ├── Order Lab -> masuk otomatis ke Laboratorium
   │  └── Klik "Selesai Periksa" -> otomatis kembali ke Antrian Dokter
   ▼
Farmasi (/farmasi) & Laboratorium (/laboratorium)
   │
   ▼
Kasir (/kasir) -> Buka Shift -> Pelunasan / DP Cicilan -> Cetak Kwitansi
```

---

## 2. Panduan Per Peran (Role)

### A. Pendaftaran & Kasir
1. **Janji Temu & Booking Online**:
   - Bagikan link `/booking` ke pasien untuk reservasi mandiri ala MJKN (pasien langsung mendapat **Nomor Antrian** & **Kode Booking**).
   - Saat pasien datang, buka `/janji-temu` dan klik **Check-in**; lengkapi data Master Pasien (NIK, No. BPJS, Tanggal Lahir, Alamat, General Consent) bila ada yang masih kosong.
2. **Pembayaran Kasir (`/kasir`)**:
   - Klik **Buka Shift Kasir** dan pilih shift dari **Master Shift** (*Shift Pagi / Sore / Malam*) sebelum memproses pembayaran.
   - Untuk pembayaran bertahap, gunakan **Bayar Bertahap / Cicilan (DP)** — status tagihan otomatis berubah menjadi **Cicilan**.
   - Di akhir jam kerja, klik **Tutup Shift** dan pantau rekapnya di **Laporan Per Shift** (`/kasir/laporan-shift`).

### B. Perawat & Dokter
1. **Antrian & Pemanggilan Suara (`/antrian`)**:
   - Akun dokter yang sudah ditautkan di **Master Dokter** otomatis hanya menampilkan daftar pasiennya sendiri.
   - Klik **Panggil** untuk memanggil pasien ke Display TV ruang tunggu (`/antrian/display`), lalu klik **Buka RME**.
2. **Workspace RME (`/rme/visit/{id}`)**:
   - Isi **Assessment & TTV** (atau **Odontogram** untuk Poli Gigi), **CPPT SOAP**, **E-Resep**, **Order Lab**, serta **Surat & Consent** (lengkap dengan tanda tangan layar).
   - Jika membuka RME pasien milik dokter lain, sistem otomatis aktif dalam **Mode Baca-Saja (Read-Only)**.
   - Setelah selesai, klik **Selesai Periksa** untuk kembali ke daftar antrian dokter.

### C. Apoteker / Farmasi
1. Proses resep masuk di `/farmasi` (stok terpotong otomatis berdasarkan batch terdekat kedaluwarsanya / **FEFO**) dan cetak **Etiket Obat**.
2. Kelola pengadaan melalui **Purchase Order (PO)** (`/farmasi/po`), **Penerimaan Barang** (`/farmasi/penerimaan/create` dengan pilihan dari Master Supplier), **Stock Opname**, dan **Retur**.

### D. Administrator Klinik
1. Atur **Master Poli, Dokter (+ Foto Dokter), Tarif, Lab, ICD, & Shift** di menu **Master Klinik**.
2. Atur hak akses setiap role secara dinamis di **Sistem & RBAC &rarr; Role Akses** (`/master/rbac`).
3. Pantau aktivitas sistem melalui **Audit Log** (`/audit-logs`) dan lakukan backup database berkala di `/master/cabang`.
4. Buka layar publik untuk ruang tunggu:
   - **Display Antrian TV**: `/antrian/display`
   - **Display Jadwal Dokter TV**: `/jadwal-dokter/display`
   - **Cek Antrian Live Pasien**: `/antrian/cek`
   - **Anjungan Kiosk Mandiri**: `/antrian/kiosk`
