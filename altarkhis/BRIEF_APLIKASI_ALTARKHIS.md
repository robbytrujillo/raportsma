# BRIEF APLIKASI — ALTARKHIS
*Sistem Informasi Perizinan & Perpulangan Santri SMA IHBS Boarding School*

---

## 1. Latar Belakang & Urgensi
SMA IHBS adalah institusi pendidikan berbasis *boarding school* di mana seluruh siswa (santri) tinggal di asrama sekolah. Setiap bulan terdapat jadwal perpulangan rutin, penjengukan, serta perpulangan libur semester. 

Sebelumnya, proses perpulangan dilakukan secara semi-manual: orang tua datang menjemput atau santri pulang mandiri (misal via antar jemput/online), lalu dicatat di buku absen fisik oleh petugas piket (mudarris/wali asrama, guru siang, atau satpam). Proses ini rentan rekapitulasi lambat dan tidak ada pencegahan *double-checkout*.

Oleh karena itu, **Altarkhis** hadir sebagai solusi digital terintegrasi yang memanfaatkan database master siswa dari aplikasi **Raportku**, mengusung desain modern berbasis PWA (*Mobile-First Soft Pastel Glassmorphism*).

---

## 2. Tujuan Proyek
1. **Digitalisasi Alur Izin**: Mempermudah orang tua/santri menunjukkan QR Code tiket perpulangan dari portal siswa Altarkhis.
2. **Multi-Level Approval**: Menyederhanakan verifikasi berjenjang antara Pembimbing Asrama (Musyrif) dan Bagian Kesiswaan.
3. **Gerbang Digital & Petugas Piket (QR Code Scanner)**: Mempercepat validasi keluar-masuk santri oleh petugas piket/satpam menggunakan HP atau laptop.
4. **Validasi Kuota & Geofencing (Radius Sekolah)**: Mencegah *double-scan* keluar dan memastikan proses pemindaian wajib dilakukan di dalam radius area sekolah (GPS Geolocation).
5. **Single Source of Truth**: Menggunakan data master siswa yang sudah ada di database Raportku tanpa duplikasi data.

---

## 3. Fitur Unggulan (Key Features)
* 🎨 **Desain Elegan Moodiary-Style**: Tampilan antarmuka pastel dengan efek *glassmorphism*, kartu yang bersih, dan navigasi bawah yang ramah pengguna seluler.
* 📱 **Progressive Web App (PWA)**: Dapat diinstal langsung di layar utama smartphone tanpa harus melalui App Store/Play Store.
* 🎫 **Tiket QR Code Otomatis**: Orang tua/santri mendapatkan tiket digital sah setelah izin disetujui kesiswaan.
* 🔍 **Real-Time Gate & Piket Scanner**: Petugas memindai QR code untuk mencatat waktu keluar (anti-double scan) dan kedatangan kembali santri.
* 📍 **Geofencing Radius Sekolah**: Sistem menolak pemindaian QR code yang dilakukan di luar radius lingkungan sekolah (misalnya dari rumah).

---

## 4. Rencana Pengembangan & Stack Teknologi
* **Backend**: PHP 8 Native dengan PDO (Aman dari SQL Injection, modular routing).
* **Frontend**: HTML5, Tailwind CSS (Custom Soft Pastel Theme), Vanilla JavaScript.
* **Database**: MySQL (Berbagi database dengan `db_raport` Raportku).
* **Environment**: Laragon / Local Server (siap di-deploy ke server sekolah).
