# Syarat & Ketentuan Layanan (Terms of Service) — SIMKLINIK & RME

**Berlaku efektif:** 26 Desember 2026

Dengan mengakses atau menggunakan aplikasi **SIMKLINIK & RME Multi-Tenant SaaS** ("Layanan"), pihak klinik/pengguna ("Klien") menyetujui ketentuan berikut:

---

## 1. Ruang Lingkup Layanan

- Layanan menyediakan perangkat lunak manajemen klinik dan Rekam Medis Elektronik (RME) berbasis web, mencakup modul pendaftaran, antrian, booking online, RME (Umum, Gigi/Odontogram, Kandungan, IGD), farmasi FEFO, laboratorium, kasir, laporan, serta modul bridging SATUSEHAT & BPJS PCare.
- Layanan disediakan dengan model lisensi **SaaS Multi-Tenant** atau instalasi mandiri (*on-premise*) sesuai paket langganan yang disepakati.

---

## 2. Akun, Keamanan & Tanggung Jawab Klien

- Klien bertanggung jawab menjaga kerahasiaan kredensial akun administrator, dokter, perawat, kasir, apoteker, serta kredensial API eksternal (SATUSEHAT, BPJS PCare, Telegram Bot).
- Klien wajib segera mengganti seluruh password bawaan (*default*) saat pertama kali menggunakan sistem.
- Klien bertanggung jawab penuh atas kebenaran data klinis, tarif layanan, resep obat, dan persetujuan pasien (*General/Informed Consent*) yang diinput ke dalam sistem.

---

## 3. Kepemilikan Data & Kepatuhan Regulasi

- Seluruh data pasien, rekam medis, dan transaksi keuangan yang dicatat oleh Klien sepenuhnya merupakan milik Klien (dan pasien sesuai ketentuan hukum kesehatan yang berlaku).
- Klien wajib mematuhi peraturan perundang-undangan yang berlaku di Republik Indonesia terkait penyelenggaraan RME (UU No. 17 Tahun 2023, PMK No. 24 Tahun 2022) dan Pelindungan Data Pribadi (UU No. 27 Tahun 2022).
- Penggunaan fitur bridging **SATUSEHAT** dan **BPJS PCare** pada mode Production memerlukan pendaftaran resmi fasyankes dan kredensial sah dari Kementerian Kesehatan RI / BPJS Kesehatan.

---

## 4. Langganan, Maintenance & Ketersediaan Layanan

- Untuk skema SaaS berlangganan, akses tenant aktif sesuai masa berlaku paket langganan yang tercatat pada manajemen langganan pusat.
- Penyedia Layanan berhak mengaktifkan **Mode Maintenance Global** sementara waktu untuk keperluan pemeliharaan server, pembaruan keamanan, atau sinkronisasi skema database dengan pemberitahuan melalui fitur Broadcast Sistem.
- Klien dianjurkan melakukan backup database berkala melalui menu **Backup Database (`.sql`)** yang tersedia di sistem.

---

## 5. Batasan Tanggung Jawab

- Perangkat lunak disediakan sebagaimana adanya (*"as-is"*) sebagai alat bantu operasional dan pencatatan klinis. Keputusan medis dan tindakan klinis sepenuhnya menjadi tanggung jawab tenaga medis profesional di fasilitas kesehatan terkait.
- Ketentuan hak cipta kode sumber dan distribusi perangkat lunak tunduk pada berkas [LICENSE](LICENSE).
