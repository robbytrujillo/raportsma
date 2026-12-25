# PRODUCT REQUIREMENTS DOCUMENT (PRD) — ALTARKHIS
*Sistem Perizinan & Perpulangan Santri Berbasis PWA & Mobile-First (Integrasi Database Raportku)*

---

## 1. Executive Summary
**Altarkhis** (berasal dari bahasa Arab *Tarkhis* / perizinan) adalah aplikasi web progresif (PWA) berorientasi *mobile-first* yang dirancang khusus untuk mengelola alur perizinan keluar-masuk (perpulangan bulanan, libur semester, penjengukan, dan izin khusus) bagi santri di SMA IHBS Boarding School. 

Aplikasi ini menggunakan strategi **Shared Database** dengan sistem **Raportku**, menjadikan tabel `siswa`, `users`, dan `kelas` sebagai *Single Source of Truth*, namun terisolasi secara direktori dan sesi untuk menghindari konflik.

---

## 2. Target Pengguna & Peran (User Roles)
1. **Orang Tua / Wali Santri & Santri**:
   - Mengajukan izin perpulangan santri.
   - Menunjukkan QR Code tiket perpulangan dari portal akun siswa/ortu saat penjemputan.
2. **Musyrif / Pembimbing Asrama**:
   - Memverifikasi izin santri di bawah asuhannya.
   - Memberikan *approval* tingkat pertama (*Musyrif Approval*).
3. **Bagian Kesiswaan / Admin Asrama**:
   - Membuat master jadwal perpulangan (bulanan/semester/penjengukan).
   - Memberikan *final approval* dan memantau rekapitulasi perpulangan seluruh santri.
4. **Petugas Piket & Keamanan Gerbang (Mudarris / Wali Asrama / Guru Siang / Satpam)**:
   - Memindai (*scan*) QR Code tiket santri saat keluar gerbang (Kamis/Jumat) dan saat kembali (Minggu) menggunakan HP atau laptop.
   - Memastikan pemindaian dilakukan dalam radius sekolah serta mencegah *double-scan*.

---

## 3. Fitur Utama & Kebutuhan Fungsional

### A. Modul Otentikasi & Multi-Role
- Login terpusat menggunakan tabel `users` dan `siswa` Raportku.
- Redirect otomatis berdasarkan *role*.

### B. Modul Pengajuan Izin (Orang Tua)
- Form pengajuan perpulangan dengan pilihan jenis izin (Bulanan, Libur Semester, Penjengukan, Izin Khusus).
- Input data penjemput (Nama, Hubungan, No HP).
- Status tracking real-time (Pending $\rightarrow$ Approved Musyrif $\rightarrow$ Approved Kesiswaan $\rightarrow$ QR Code Generated).

### C. Modul Verifikasi & Approval (Musyrif & Kesiswaan)
- Dashboard daftar antrean izin santri.
- Tombol *Approve* / *Reject* dengan catatan opsional.

### D. Modul Scanner Petugas Piket & Gerbang (Gate & Officer Scanner)
- Antarmuka kamera berbasis PWA (`html5-qrcode`) yang dapat diakses melalui HP atau laptop oleh Petugas Piket (Mudarris, Wali Asrama, Guru Siang, atau Satpam).
- **Anti-Double Scan (Kuota 1x Checkout)**: Mencegah santri melakukan scan keluar berulang kali dalam satu periode; sistem otomatis menolak jika sudah tercatat keluar.
- **Validasi Waktu Kedatangan**: Scan kembali pada hari Minggu / waktu yang ditentukan sekolah untuk mencatat status kedisiplinan (*Tepat Waktu* atau *Terlambat*).
- **Geofencing / Validasi Radius GPS Sekolah**: Validasi koordinat GPS perangkat pemindai. Jika dilakukan di luar radius sekolah (misalnya dari rumah), sistem menolak dan menampilkan peringatan bahwa proses wajib di dalam lingkungan sekolah.

---

## 4. Arsitektur Data & Tabel Tambahan (Database Schema Extension)
Altarkhis menambahkan 3 tabel baru di database `db_raport` tanpa merusak struktur tabel lama:

1. **`altarkhis_periode`**:
   - `id`, `nama_kegiatan`, `tanggal_mulai`, `tanggal_selesai`, `batas_kembali`, `jenis` (`penjengukan`/`bulanan`/`semester`/`khusus`), `status` (`aktif`/`ditutup`).
2. **`altarkhis_perizinan`**:
   - `id`, `siswa_user_id` (FK ke `users`/`siswa`), `periode_id`, `penjemput_nama`, `penjemput_hubungan`, `alasan`, `status` (`pending`, `approved_musyrif`, `approved_kesiswaan`, `rejected`, `completed`), `catatan`, `created_at`.
3. **`altarkhis_log_gerbang`**:
   - `id`, `perizinan_id`, `waktu_keluar`, `waktu_kembali`, `status_kedisiplinan` (`tepat_waktu`/`terlambat`), `security_user_id`, `koordinat_scan`.

---

## 5. Non-Functional Requirements
- **Responsive & Mobile-First**: Dioptimalkan untuk layar ponsel (portrait mode) dengan estetika Moodiary-style pastel glassmorphism.
- **PWA Ready**: Dilengkapi `manifest.json` dan Service Worker untuk kemudahan instalasi di home screen smartphone petugas dan orang tua.
- **Keamanan**: PDO prepared statements untuk mencegah SQL Injection, session isolation dari Raportku.
