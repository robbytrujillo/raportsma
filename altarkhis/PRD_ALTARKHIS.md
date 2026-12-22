# PRODUCT REQUIREMENTS DOCUMENT (PRD) — ALTARKHIS
*Sistem Perizinan & Perpulangan Santri Berbasis PWA & Mobile-First (Integrasi Database Raportku)*

---

## 1. Executive Summary
**Altarkhis** (berasal dari bahasa Arab *Tarkhis* / perizinan) adalah aplikasi web progresif (PWA) berorientasi *mobile-first* yang dirancang khusus untuk mengelola alur perizinan keluar-masuk (perpulangan bulanan, libur semester, dan izin khusus) bagi santri di SMA IHBS Boarding School. 

Aplikasi ini menggunakan strategi **Shared Database** dengan sistem **Raportku**, menjadikan tabel `siswa`, `users`, dan `kelas` sebagai *Single Source of Truth*, namun terisolasi secara direktori dan sesi untuk menghindari konflik.

---

## 2. Target Pengguna & Peran (User Roles)
1. **Orang Tua / Wali Santri**:
   - Mengajukan izin perpulangan santri.
   - Memilih jadwal periode pulang yang telah ditetapkan sekolah.
   - Menunjukkan QR Code tiket perpulangan saat penjemputan.
2. **Musyrif / Pembimbing Asrama**:
   - Memverifikasi izin santri di bawah asuhannya (memeriksa tanggungan asrama/piket).
   - Memberikan *approval* tingkat pertama (*Musyrif Approval*).
3. **Bagian Kesiswaan / Admin Asrama**:
   - Membuat master jadwal perpulangan (bulanan/semester).
   - Memberikan *final approval* dan memantau rekapitulasi perpulangan seluruh santri.
4. **Petugas Keamanan Gerbang (Gate Security)**:
   - Memindai (*scan*) QR Code tiket santri saat keluar gerbang dan saat kembali ke asrama menggunakan kamera ponsel/PWA.

---

## 3. Fitur Utama & Kebutuhan Fungsional

### A. Modul Otentikasi & Multi-Role
- Login terpusat menggunakan tabel `users` dan `siswa` Raportku.
- Redirect otomatis berdasarkan *role* (Orang Tua, Musyrif, Kesiswaan, Security).

### B. Modul Pengajuan Izin (Orang Tua)
- Form pengajuan perpulangan dengan pilihan jenis izin (Bulanan, Libur Semester, Izin Khusus).
- Input data penjemput (Nama, Hubungan, No HP).
- Status tracking real-time (Pending $\rightarrow$ Approved Musyrif $\rightarrow$ Approved Kesiswaan $\rightarrow$ QR Code Generated).

### C. Modul Verifikasi & Approval (Musyrif & Kesiswaan)
- Dashboard daftar antrean izin santri.
- Tombol *Approve* / *Reject* dengan catatan opsional.
- Notifikasi status izin.

### D. Modul Gerbang & Scanner QR (Gate Security)
- Antarmuka kamera berbasis PWA (`html5-qrcode`).
- Scan QR Code saat **Keluar** (mencatat waktu keluar & validasi tiket).
- Scan QR Code saat **Kembali** (mencatat waktu kembali, otomatis mendeteksi tepat waktu / terlambat).

---

## 4. Arsitektur Data & Tabel Tambahan (Database Schema Extension)
Altarkhis menambahkan 3 tabel baru di database `db_raport` tanpa merusak struktur tabel lama:

1. **`altarkhis_periode`**:
   - `id`, `nama_kegiatan`, `tanggal_mulai`, `tanggal_selesai`, `batas_kembali`, `jenis` (`bulanan`/`semester`/`khusus`), `status` (`aktif`/`ditutup`).
2. **`altarkhis_perizinan`**:
   - `id`, `siswa_user_id` (FK ke `users`/`siswa`), `periode_id`, `penjemput_nama`, `penjemput_hubungan`, `alasan`, `status` (`pending`, `approved_musyrif`, `approved_kesiswaan`, `rejected`, `completed`), `catatan`, `created_at`.
3. **`altarkhis_log_gerbang`**:
   - `id`, `perizinan_id`, `waktu_keluar`, `waktu_kembali`, `status_kedisiplinan` (`tepat_waktu`/`terlambat`), `security_user_id`.

---

## 5. Non-Functional Requirements
- **Responsive & Mobile-First**: Dioptimalkan untuk layar ponsel (portrait mode) dengan estetika Moodiary-style pastel glassmorphism.
- **PWA Ready**: Dilengkapi `manifest.json` dan Service Worker untuk kemudahan instalasi di home screen smartphone satpam dan orang tua.
- **Keamanan**: PDO prepared statements untuk mencegah SQL Injection, session isolation dari Raportku.
