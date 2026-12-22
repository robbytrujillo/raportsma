# BRIEF APLIKASI — ALTARKHIS
*Sistem Informasi Perizinan & Perpulangan Santri SMA IHBS Boarding School*

---

## 1. Latar Belakang & Urgensi
SMA IHBS adalah institusi pendidikan berbasis *boarding school* di mana seluruh siswa (santri) tinggal di asrama sekolah. Setiap bulan terdapat jadwal perpulangan rutin, penjengukan, serta perpulangan libur semester. 

Selama ini, proses perizinan masih sering dilakukan secara manual atau semi-digital melalui catatan kertas/chat, yang menyulitkan pengawasan oleh Musyrif asrama, rekapitulasi oleh Bagian Kesiswaan, serta pencatatan keluar-masuk oleh Petugas Keamanan (Satpam) di gerbang.

Oleh karena itu, **Altarkhis** hadir sebagai solusi digital terintegrasi yang memanfaatkan database master siswa dari aplikasi **Raportku**, mengusung desain modern berbasis PWA (*Mobile-First Soft Pastel Glassmorphism*).

---

## 2. Tujuan Proyek
1. **Digitalisasi Alur Izin**: Mempermudah orang tua mengajukan izin perpulangan secara online dari smartphone.
2. **Multi-Level Approval**: Menyederhanakan verifikasi berjenjang antara Pembimbing Asrama (Musyrif) dan Bagian Kesiswaan.
3. **Gerbang Digital (QR Code Scanner)**: Mempercepat proses validasi keluar-masuk santri di pos pengamanan oleh satpam menggunakan kamera ponsel.
4. **Single Source of Truth**: Menggunakan data master siswa yang sudah ada di database Raportku tanpa duplikasi data.

---

## 3. Fitur Unggulan (Key Features)
* 🎨 **Desain Elegan Moodiary-Style**: Tampilan antarmuka pastel dengan efek *glassmorphism*, kartu yang bersih, dan navigasi bawah yang ramah pengguna seluler.
* 📱 **Progressive Web App (PWA)**: Dapat diinstal langsung di layar utama smartphone tanpa harus melalui App Store/Play Store.
* 🎫 **Tiket QR Code Otomatis**: Orang tua mendapatkan tiket digital sah setelah izin disetujui kesiswaan.
* 🔍 **Real-Time Gate Scanner**: Satpam cukup memindai QR code untuk mencatat waktu keluar dan kedatangan kembali santri.

---

## 4. Rencana Pengembangan & Stack Teknologi
* **Backend**: PHP 8 Native dengan PDO (Aman dari SQL Injection, modular routing).
* **Frontend**: HTML5, Tailwind CSS (Custom Soft Pastel Theme), Vanilla JavaScript.
* **Database**: MySQL (Berbagi database dengan `db_raport` Raportku).
* **Environment**: Laragon / Local Server (siap di-deploy ke server sekolah).
