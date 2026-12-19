# BRIEF APLIKASI: RAPORKU
*Sistem Manajemen Akademik & Pengolahan Raport Sekolah Berbasis Web*

---

## 1. RINGKASAN EKSEKUTIF (EXECUTIVE SUMMARY)

**Raportku** adalah solusi digitalisasi manajemen sekolah dan pengolahan nilai siswa yang modern, efisien, dan terintegrasi penuh. Dirancang khusus untuk memenuhi kebutuhan institusi pendidikan dalam menyederhanakan alur kerja administrasi akademik, aplikasi ini menjembatani kolaborasi antara Administrator, Kepala Sekolah, Wali Kelas, Guru Mata Pelajaran, dan Siswa dalam satu platform web yang cepat, responsif, dan mudah digunakan.

Dengan pendekatan **lightweight architecture** (PHP 8, MySQL PDO, Tailwind CSS, dan Vanilla JavaScript), Raportku menawarkan performa tinggi tanpa ketergantungan pada framework yang berat, memastikan kemudahan deployment di berbagai lingkungan server (baik lokal via Laragon/XAMPP maupun cloud hosting).

---

## 2. NILAI STRATEGIS & KEUNGGULAN KOMPETITIF

Aplikasi Raportku dirancang dengan orientasi pada **efisiensi waktu**, **akurasi data**, dan **pengalaman pengguna (UX)** yang prima:

*   **Efisiensi Administrasi Ekstrem (Waktu Input Berkurang hingga 70%)**:
    *   Fitur **Input Nilai Massal (Bulk Input)** memungkinkan guru mengisi nilai satu kelas penuh dalam satu tampilan tabel interaktif.
    *   Kalkulasi nilai akhir dan penentuan predikat dihitung secara otomatis secara real-time di sisi klien (browser) maupun server.
*   **Integrasi Spreadsheet Profesional**:
    *   Didukung pustaka `PhpSpreadsheet`, sistem menyediakan fitur Import & Export Excel (`.xlsx`) lengkap dengan template terstandarisasi, validasi sel, dropdown, dan *freeze panes* untuk data Guru, Siswa, Kelas, Mapel, hingga Nilai.
*   **Inovasi Tanda Tangan Digital (Digital Signature)**:
    *   Kepala Sekolah, Wali Kelas, dan Guru dapat membubuhkan tanda tangan digital secara otentik—baik melalui **unggah gambar (PNG)** maupun **menggambar langsung di layar menggunakan HTML5 Canvas API**—yang otomatis tercetak pada dokumen raport resmi.
*   **Sistem Formula & Penilaian Fleksibel**:
    *   Mendukung berbagai jenis penilaian (Bulanan dengan formula pembobotan otomatis, ASTS, dan Semester/SAS).
    *   Kriteria predikat (A, B, C, D) serta rentang nilainya dapat dikonfigurasi secara dinamis oleh sekolah melalui panel pengaturan.

---

## 3. FITUR UTAMA BERDASARKAN HAK AKSES (MULTI-ROLE ARCHITECTURE)

Sistem menerapkan pembatasan hak akses (*Role-Based Access Control*) yang aman dan terstruktur:

1.  **Administrator**:
    *   Manajemen master data lengkap (Guru, Siswa, Kelas, Mata Pelajaran, Sub-Mapel).
    *   Pengaturan penugasan guru (*Teacher-Subject-Class Assignment*).
    *   Konfigurasi profil sekolah, tahun ajaran aktif, dan rentang predikat nilai.
    *   Manajemen pengguna dan rekapitulasi data keseluruhan.
2.  **Kepala Sekolah**:
    *   Akses monitoring raport seluruh kelas.
    *   Pengelolaan tanda tangan digital resmi untuk pengesahan lembar raport.
3.  **Wali Kelas**:
    *   Manajemen kehadiran siswa (Sakit, Izin, Tanpa Keterangan).
    *   Pengelolaan data kokurikuler / ekstrakurikuler.
    *   Input nilai untuk seluruh mata pelajaran di kelas bimbingannya serta pencetakan raport kelas.
4.  **Guru Mata Pelajaran**:
    *   Input dan koreksi nilai secara spesifik pada mata pelajaran dan kelas yang ditugaskan kepada mereka.
    *   Pengelolaan deskripsi capaian kompetensi berdasarkan predikat siswa.
5.  **Siswa**:
    *   Portal mandiri untuk melihat rekap nilai, peringkat kelas, dan mencetak raport pribadi secara transparan.

---

## 4. ARSITEKTUR TEKNOLOGI & KEAMANAN

*   **Backend**: 
    *   PHP 8 dengan PDO (PHP Data Objects) untuk interaksi database yang aman dari SQL Injection.
    *   Struktur kode modular berbasis routing terpusat (`index.php`) yang bersih dan mudah dipelihara.
*   **Frontend**:
    *   Tailwind CSS (via CDN) untuk antarmuka (*User Interface*) yang bersih, modern, dan konsisten di berbagai perangkat (desktop, tablet, mobile).
    *   Vanilla JavaScript murni untuk interaktivitas modal, toast notification, kalkulasi nilai instan, dan penanganan canvas tanda tangan tanpa *overhead* pustaka pihak ketiga yang berlebihan.
*   **Keamanan (Security)**:
    *   Sesi berbasis PHP yang aman dengan proteksi CSRF token pada setiap aksi form penting.
    *   Enskripsi password menggunakan algoritma `password_hash()` (Bcrypt).
    *   Pemisahan direktori *core logic* dan *public uploads* yang terstruktur.

---

## 5. KESIMPULAN & PROSPEK

**Raportku** bukan sekadar alat pencetak nilai, melainkan sebuah ekosistem transformasi digital pendidikan yang membawa efisiensi nyata bagi tenaga pendidik dan institusi. Dengan kombinasi fungsionalitas yang komprehensif, kemudahan penggunaan, fleksibilitas kustomisasi, serta standar keamanan yang baik, Raportku memiliki **nilai tinggi (high value)** sebagai produk perangkat lunak sekolah yang andal, siap produksi (*production-ready*), dan memberikan dampak positif yang signifikan bagi mutu administrasi pendidikan modern.

---
*Dokumen Brief Proyek Raportku — Dibuat untuk keperluan presentasi, evaluasi, dan apresiasi kualitas sistem.*
