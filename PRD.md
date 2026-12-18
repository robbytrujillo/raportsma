# PRODUCT REQUIREMENT DOCUMENT (PRD) — RAPORTKU
**Sistem Informasi Akademik & Pelaporan Rapor Terpadu SMA IHBS**

---

## 1. Executive Summary & Visi Produk

### 1.1 Latar Belakang
**Raportku** adalah aplikasi web manajemen nilai dan penerbitan buku rapor digital terpadu yang dirancang khusus untuk kebutuhan kurikulum multidimensi di SMA Ibnu Hajar Boarding School (IHBS). Sekolah ini menyelenggarakan berbagai program pendidikan terpadu, meliputi:
- **Kurikulum Nasional (Kemdikbud/Merdeka)**
- **Kurikulum Diniyah & Kepesantrenan**
- **Program Global Class (Bilingual & Pearson Curriculum)**
- **Pendidikan Karakter Wasathiyah & Boarding Life**

### 1.2 Tujuan Produk
1. Mengintegrasikan proses penginputan nilai harian, asesmen tengah semester (ASTS), asesmen akhir semester (SAS), serta rapor term reguler/global ke dalam satu pintu.
2. Memfasilitasi penerbitan buku rapor multi-format (Rapor Bulanan, Rapor ASTS, Rapor Semester, dan Rapor Term 3-bulanan) secara otomatis, rapi, dan siap cetak.
3. Memisahkan hak akses dan privasi data berbasis peran (Role-Based Access Control) dan segregasi gender/unit kampus (Putra & Putri).
4. Menyediakan rekapitulasi data akademik komprehensif bagi pimpinan sekolah dalam bentuk Leger Nilai Excel dan ekspor data analitik.

---

## 2. Aktor & Matriks Hak Akses (User Roles)

Sistem mengadopsi 6 peran pengguna (`users.role`) dengan batas otorisasi sebagai berikut:

| Peran (Role) | Deskripsi Akses & Tanggung Jawab |
|---|---|
| **`super_admin`** | Akses mutlak ke seluruh sistem, tanpa batasan unit (dapat mengakses data Putra & Putri), konfigurasi sekolah, audit log, migrasi DB, dan reset akun. |
| **`admin`** | Manajemen master data (Guru, Siswa, Kelas, Mapel, Penugasan), input nilai, kontrol publikasi rapor, ekspor leger. Dibatasi sesuai unit yang dipegang (`putra` / `putri`). |
| **`wali_kelas`** | Mengelola murid di kelasnya, input nilai mapel yang diampu, input nilai kokurikuler & prestasi, catatan wali kelas, input rapor term, cetak rapor kelas, review absensi. Bebas filter unit karena sudah terkunci pada kelas binaannya. |
| **`guru`** | Menginput nilai mapel (harian, ASTS, SAS, Term 10 slot) pada kelas yang ditugaskan di `guru_mapel_kelas`. |
| **`kepala_sekolah`** | Melihat dashboard analitik, memonitor perkembangan nilai seluruh kelas, melihat seluruh rapor yang telah dipublikasi, tanda tangan digital rapor. |
| **`siswa` / `orang_tua`** | Membaca dan mengunduh buku rapor yang **sudah dirilis / dipublikasikan** oleh pihak sekolah untuk dirinya sendiri. |

### Segregasi Unit Kampus
Aplikasi membedakan unit melalui kolom `unit` (`putra`, `putri`, `campuran`) pada tabel `guru` dan `kelas`. Mekanisme `get_user_unit_filter()` memastikan staf pengajar atau staf administrasi hanya dapat mengakses dan memodifikasi data siswa/kelas yang berada di dalam unit kampusnya.

---

## 3. Arsitektur Data & Kamus Tabel (19 Tabel)

Berdasarkan backup database resmi (`db/dbraportku.sql`), berikut adalah 19 tabel penyusun ekosistem data Raportku:

1. **`users`**: Master akun pengguna (ID, username, password bcrypt, nama lengkap, role ENUM, foto profil, file tanda tangan digital, status aktif).
2. **`siswa`**: Informasi identitas siswa (NIS, NISN, relasi user_id, relasi kelas_id, tempat & tanggal lahir, alamat, nama ayah & ibu).
3. **`guru`**: Data pengajar (relasi user_id, NIP, status: `guru`/`wali_kelas`/`koordinator`, bidang_studi, unit: `putra`/`putri`/`campuran`).
4. **`kelas`**: Rombongan belajar (nama kelas, tingkat: VII-XII, unit gender, wali_kelas_id, tahun_ajaran_id).
5. **`tahun_ajaran`**: Periode akademik (nama: e.g. "2024/2025", semester: 1 Ganjil / 2 Genap, is_aktif).
6. **`mapel`**: Katalog mata pelajaran (nama_mapel, kode_mapel, nama_arab, kelompok: A, B, C, Diniyah, National, Pearson; parent_id untuk sub-mapel, is_semester, halaman_sem: 2a/2b/both, merged_from JSON).
7. **`guru_mapel_kelas`**: Pivot penugasan pengajaran (guru_user_id, mapel_id, kelas_id, tahun_ajaran_id).
8. **`nilai`**: Transaksi penilaian komprehensif (siswa_user_id, mapel_id, kelas_id, tahun_ajaran_id, jenis_raport: bulanan/sts/semester/term, bulan, nilai_harian 1-3, tugas, sts, kumulatif, sas, t5-t10, competency, nilai_akhir, predikat, deskripsi).
9. **`nilai_kolom_aktif`**: Menyimpan status toggle kolom aktif (NH1, NH2, NH3, Tugas) pada form input nilai bulk kelas agar konsisten lintas device.
10. **`nilai_deskripsi`**: Bank narasi capaian kriteria nilai (A, B, C, D) per mata pelajaran, kelas, dan periode.
11. **`kokurikuler_mapel`**: Penilaian aspek kokurikuler terstruktur (kewargaan, argumentasi, tanggung jawab, menulis, nilai akhir, predikat).
12. **`kokurikuler`**: Data prestasi siswa (prestasi 1-5 & keterangannya), sikap spiritual, sikap sosial, catatan wali kelas, dan narasi C. Kokurikuler.
13. **`eskul_jenis`**: Master jenis ekstrakurikuler (nama, tipe: wajib/pilihan/tambahan, unit, urutan, status aktif).
14. **`ekstrakurikuler`**: Catatan nilai, predikat, dan deskripsi kegiatan eskul siswa (wajib, pilihan, dan tambahan).
15. **`raport_term`**: Format khusus kelas Global (10 pilar Nilai Wasathiyah + deskripsi narasi, 5 aspek Personal Conduct, kehadiran hari, catatan wali kelas & kepengasuhan boarding).
16. **`raport_publikasi`**: Pengaturan rilis rapor kepada siswa/wali per kelas, TA, jenis rapor, dan bulan.
17. **`absensi`**: Rekapitulasi ketidakhadiran (Sakit, Izin, Alpa) per siswa per semester.
18. **`jenis_raport`**: Metadata konfigurasi jenis rapor (Bulanan, UTS/ASTS, Semester untuk jalur Diniyah, Global, Regular).
19. **`sekolah_info`**: Profil instansi (Nama Yayasan, Nama Sekolah, Alamat, Kontak, Logo, NIP & Nama Kepala Sekolah Putra/Putri, ambang batas predikat A/B/C/D, JSON deskripsi sikap).


---

## 4. Spesifikasi Modul Fungsional & Alur Kerja

### 4.1 Modul Autentikasi & Keamanan Akun
- **Login Session**: Autentikasi berbasis username dan password (bcrypt hashing).
- **Brute-force Protection**: Sistem `check_login_lockout()` mendeteksi percobaan gagal per alamat IP (maksimum 5x percobaan, jeda lockout 15 menit).
- **CSRF Protection**: Token validasi session otomatis disematkan pada seluruh POST request (`verify_csrf()`).
- **Manajemen Profil & TTD**: Setiap guru dan pimpinan sekolah dapat mengunggah tanda tangan digital transparan (PNG) untuk disematkan otomatis pada dokumen cetak rapor.

### 4.2 Modul Master Data
- **Pengguna & Guru**: Manajemen data pendidik dengan penentuan NIP, keahlian bidang studi, status (guru/wali kelas/koordinator), dan penempatan unit.
- **Siswa & Rombel**: Pendaftaran siswa, relasi NIS/NISN, data orang tua, dan mutasi kelas tahunan.
- **Mata Pelajaran (Multi-Kurikulum)**:
  - Fleksibilitas kelompok (`A`, `A (Wajib)`, `B`, `C`, `C Pilihan`, `D`, `Diniyah`, `National`, `Pearson`).
  - Dukungan Sub-Mapel (misal: Rumpun PAI mencakup Fiqih, Aqidah, Hadits).
  - Fitur `merged_from`: Kemampuan menghitung nilai suatu mapel secara otomatis dari rata-rata beberapa mapel sumber.
  - Pemisahan lembar cetak semester melalui `halaman_sem` (Halaman 2a Akademik Umum, 2b Diniyah, atau Keduanya).
- **Penugasan Mengajar (GMK)**: Pemetaan guru ke kombinasi Mapel-Kelas-Tahun Ajaran, dilengkapi fitur review kelengkapan penugasan per kelas.

### 4.3 Modul Penilaian (Grading System)

#### A. Rapor Bulanan
- Mengakomodasi 3 nilai harian (`nilai_harian_1`, `2`, `3`) dan 1 nilai tugas (`nilai_tugas`).
- Formula Fleksibel: Nilai akhir dihitung secara proporsional hanya dari kolom yang dicentang aktif pada `nilai_kolom_aktif` (contoh: jika hanya NH1 dan Tugas yang aktif, bobot disesuaikan rata-rata riil tanpa mendiskualifikasi nilai siswa).

#### B. Asesmen Sumatif Tengah Semester (ASTS / STS)
- Menggabungkan `nilai_sts` (ujian tengah semester) dengan `nilai_kumulatif` (rata-rata harian semester berjalan).
- Predikat ASTS dihitung secara representatif dari nilai kumulatif atau bobot kombinasi.

#### C. Asesmen Sumatif Akhir Semester (SAS / Semester)
- Penilaian akhir semester berbasis `nilai_sas` dengan penghitungan predikat otomatis (A, B, C, D) dan sinkronisasi deskripsi capaian kompetensi.
- Deskripsi dapat digenerate secara otomatis dari bank kriteria (`nilai_deskripsi`) dan dapat dikustomisasi per siswa.

#### D. Rapor Term (Khusus Global Class)
- **10 Slot Assignment**: Mengakomodasi `nilai_t1` s/d `nilai_t10` per mapel per term (Term 1 s/d Term 4).
- **Deskripsi Kompetensi**: Field `competency` untuk setiap mata pelajaran.
- **Wasathiyah Values**: Penilaian 10 karakter wasathiyah (Tawazzuth, Tawazun, I'tidal, Tasamuh, Musawah, Syura, Ishlah, Aulawiyah, Tathawwur, Tahadhdur) dengan deskripsi kualitatif per siswa.
- **Personal Conduct**: 5 pilar (Academic Effort, Class Participation, Respect and Manner, Cleanliness and Order, Social Skill) dengan skala penilaian 1 s/d 6.
- **Catatan & Presensi**: Homeroom Teacher Comment, Boarding/Dormitory Comment, dan rekap hari hadir/absen.

### 4.4 Modul Kokurikuler & Ekstrakurikuler
- **Kokurikuler**:
  - Penilaian aspek: Kewargaan, Argumentasi, Tanggung Jawab, Menulis.
  - Pencatatan hingga 5 prestasi bergengsi siswa beserta tingkat dan keterangannya.
  - Catatan narasi kepribadian dan predikat Sikap Spiritual & Sosial.
- **Ekstrakurikuler**:
  - Eskul Wajib (Pramuka/kepanduan), Eskul Pilihan, dan Eskul Tambahan.
  - Nilai angka, predikat mutu (Sangat Baik / Baik / Cukup), dan narasi perkembangan.

### 4.5 Modul Cetak & Publikasi Rapor
- **Cetak Perorangan & Cetak Massal Satu Kelas**: Guru/wali kelas dapat mencetak seluruh siswa satu kelas sekaligus (`print_kelas.php`) dengan jeda page break otomatis.
- **Selector Kertas & Tanggal**: Switcher A4/F4 dan pemilih tanggal tanda tangan sebelum dialog print browser.
- **Kontrol Publikasi**: Wali kelas/admin mengunci atau membuka akses rapor siswa (`raport_publikasi`). Siswa tidak dapat melihat nilai sebelum dinyatakan resmi dirilis.
- **Ekspor Leger Nilai**: Generator file Excel (.xlsx) resmi menggunakan PhpSpreadsheet dengan formula peringkat, rata-rata kelas, dan distribusi capaian.

### 4.6 Modul Raporku.Bot (AI Assistant)
- Endpoint API Chatbot terintegrasi (`pages/chatbot/api.php`) bertenaga Groq Cloud LLM API untuk menjawab pertanyaan seputar panduan pengisian nilai, jadwal akademik, dan statistik capaian siswa.



---

## 5. Aturan Bisnis & Logika Kalkulasi

### 5.1 Skema Ambang Batas Predikat (KKM Dinamis)
Nilai predikat dievaluasi berdasarkan nilai tersimpan pada tabel `sekolah_info`:
- **Predikat A (Sangat Baik)**: $\ge \text{kriteria\_a\_min}$ (Default: 92.00)
- **Predikat B (Baik)**: $\ge \text{kriteria\_b\_min}$ dan $< \text{kriteria\_a\_min}$ (Default: 83.00 - 91.99)
- **Predikat C (Cukup)**: $\ge \text{kriteria\_c\_min}$ dan $< \text{kriteria\_b\_min}$ (Default: 76.00 - 82.99)
- **Predikat D (Perlu Bimbingan)**: $< \text{kriteria\_c\_min}$ (Default: $< 76.00$)

### 5.2 Aturan Agregasi Nilai Tergabung (Merged Mapel)
Apabila kolom `merged_from` pada tabel `mapel` terisi JSON ID array (contoh: `[12, 14]`):
$$\text{Nilai Akhir} = \frac{\sum_{i \in \text{merged\_ids}} \text{Nilai Akhir}_i}{|\text{merged\_ids}|}$$
Mapel hasil penggabungan tidak perlu diinput manual oleh guru pengampu; sistem menghitungnya secara instan saat rekapitulasi leger maupun halaman rapor semester dibuka.

### 5.3 Sistem Pengurutan Mata Pelajaran Rapor Term
Sesuai standarisasi kurikulum Term Global:
1. **Diniyah**: 1. Tawheed $\to$ 2. Fiqh $\to$ 3. Manners and Morals $\to$ 4. Tafseer $\to$ 5. Hadith $\to$ 6. Arabic
2. **National**: 1. Indonesian
3. **Pearson**: 1. English Language $\to$ 2. Mathematics $\to$ 3. Physics $\to$ 4. Biology $\to$ 5. Chemistry

---

## 6. Persyaratan Non-Fungsional (NFR)

### 6.1 Performa & Skalabilitas
- Waktu respon pembukaan formulir input nilai bulk per kelas $\le 1.5$ detik untuk kelas dengan kapasitas 30-40 siswa.
- Ekspor leger Excel per kelas selesai dalam waktu $\le 3$ detik.
- Kompatibilitas query database menggunakan indexing yang tepat pada foreign key dan unique index:
  - `uk_nilai` (`siswa_user_id`, `mapel_id`, `kelas_id`, `tahun_ajaran_id`, `jenis_raport`, `bulan`)
  - `uk_pub` (`kelas_id`, `tahun_ajaran_id`, `jenis_raport`, `bulan`)
  - `uk_rt` (`siswa_user_id`, `kelas_id`, `tahun_ajaran_id`, `term`)

### 6.2 Integritas Data & Auto-Migration
- Fungsi `run_auto_migrations()` dieksekusi secara idempotent di `index.php` pada setiap booting aplikasi untuk memastikan skema tabel database (termasuk kolom versi terbaru seperti `competency`, `halaman_sem`, `w_*_desc`) selalu mutakhir tanpa perlu eksekusi manual via konsol di server produksi.

### 6.3 Kompatibilitas Browser & Lingkungan
- **Server**: PHP $\ge 8.0$ dengan ekstensi PDO MySQL, GD, Zip, dan Mbstring.
- **Client Web**: Google Chrome, Mozilla Firefox, Microsoft Edge, dan Safari versi modern (didukung fitur CSS Print Stylesheet).

---

## 7. Status Dokumen & Riwayat Versi

| Versi | Tanggal | Penyusun / Peninjau | Catatan Pembaruan |
|---|---|---|---|
| **v1.0** | 18 Desember 2026 | Tim Pengembang Raportku | Pembuatan PRD komprehensif mencakup 19 tabel database, modul kurikulum nasional, diniyah, dan term global class. |

