# Kebijakan Privasi (Privacy Policy) — SIMKLINIK & RME

**Berlaku efektif:** 26 Desember 2026

Kebijakan Privasi ini menjelaskan bagaimana aplikasi **SIMKLINIK & RME** mengelola, melindungi, dan memproses data pribadi serta data kesehatan pasien sesuai dengan ketentuan **Undang-Undang No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP)** dan **Peraturan Menteri Kesehatan No. 24 Tahun 2022 tentang Rekam Medis Elektronik (PMK 24/2022)**.

---

## 1. Data yang Dikumpulkan & Diproses

Dalam operasional layanan fasilitas kesehatan (fasyankes), sistem memproses:
- **Data Identitas Pasien**: Nama lengkap, Nomor Rekam Medis (No. RM), NIK, Nomor Kartu BPJS Kesehatan, tempat/tanggal lahir, jenis kelamin, golongan darah, alamat, nomor telepon/WhatsApp, dan kontak darurat.
- **Data Kesehatan & Klinis (Data Pribadi Spesifik)**: Riwayat alergi, keluhan, tanda-tanda vital (TTV), pemeriksaan fisik, odontogram gigi, catatan SOAP (CPPT), kode diagnosa ICD-10, kode tindakan ICD-9-CM, resep obat, hasil laboratorium, foto klinis/radiologi, serta dokumen *Informed Consent*.
- **Data Transaksi & Administrasi**: Tagihan kunjungan, metode pembayaran, kwitansi, dan riwayat shift kasir.
- **Data Log & Keamanan**: Log akses dan perubahan rekam medis (*audit trail*), alamat IP, dan waktu pencatatan oleh tenaga kesehatan/pengguna.

---

## 2. Tujuan Pemrosesan Data

Data hanya digunakan oleh klinik pengelola (*Pengendali Data Pribadi*) untuk:
1. Penyelenggaraan pelayanan kesehatan dan pencatatan Rekam Medis Elektronik pasien.
2. Penjadwalan kunjungan (*booking online*), manajemen antrian, dan pengingat jadwal via WhatsApp.
3. Pelayanan farmasi, pemeriksaan laboratorium, dan administrasi penagihan/klaim BPJS Kesehatan.
4. Interoperabilitas sistem kesehatan nasional (**SATUSEHAT Kemenkes RI**) apabila fasyankes telah mengaktifkan kredensial resmi.
5. Pemenuhan kewajiban hukum, audit klinis, dan pelaporan internal fasyankes.

---

## 3. Perlindungan, Kontrol Akses & Integritas Data

- **Isolasi Multi-Tenant**: Setiap klinik memiliki database tersendiri sehingga data pasien antar klinik tidak pernah tercampur.
- **Kontrol Akses Berbasis Peran (RBAC)**: Hanya pengguna berwenang yang dapat mengakses modul terkait. Dokter yang bukan penanggung jawab kunjungan hanya memiliki akses **Baca-Saja (Read-Only)** pada RME pasien dokter lain.
- **Integritas Rekam Medis**: Catatan medis yang telah difinalisasi tidak dapat dihapus/ditimpa diam-diam; perbaikan hanya dilakukan melalui **Addendum** yang tercatat permanen.
- **Keamanan Penyimpanan**: Password pengguna disimpan dalam bentuk hash (`bcrypt`/Argon2), dan direktori unggahan dilindungi dari eksekusi skrip.

---

## 4. Hak Subjek Data (Pasien)

Sesuai UU PDP, pasien berhak melalui fasyankes terkait untuk:
- Memperoleh informasi mengenai kejelasan identitas dan tujuan pemrosesan datanya.
- Meminta salinan/ringkasan rekam medis (**Resume Medis**) dan surat keterangan medis.
- Meminta pembetulan/pembaruan data identitas yang tidak akurat melalui petugas pendaftaran klinik.

---

## 5. Penyimpanan & Retensi Data

Masa simpan dan retensi data rekam medis mengikuti ketentuan perundang-undangan yang berlaku di Indonesia (sekurang-kurangnya sesuai PMK No. 24 Tahun 2022) dan kebijakan retensi masing-masing klinik pengelola.

---

## 6. Kontak

Untuk pertanyaan terkait pengelolaan data pribadi pasien pada masing-masing klinik, silakan menghubungi admin atau penanggung jawab operasional klinik tempat Anda berobat.
