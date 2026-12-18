# DESIGN SYSTEM — RAPORTKU
Sistem Manajemen Nilai dan Rapor Siswa Terpadu

---

## 1. Pendahuluan & Filosofi Desain

Design System **Raportku** dibangun untuk mendukung platform pelaporan akademik di lingkungan sekolah (SMA IHBS). Desain mengutamakan:
1. **Kejelasan Informasi (High Legibility)**: Memudahkan guru dan wali kelas melakukan entri ratusan data nilai dengan akurat tanpa kelelahan mata.
2. **Fleksibilitas Tema (Multi-Theming)**: Mendukung preferensi visual pengguna (Orange, Hijau, Ungu, Sky, Pink) dengan transisi halus berbasis CSS Custom Properties.
3. **Kerapian Cetak (Print Perfection)**: Menjamin cetak rapor (Bulanan, ASTS, Semester, Term) presisi piksel pada format kertas A4 maupun F4 (Folio).
4. **Desain Bersih & Responsif**: Berbasis framework Tailwind CSS dikombinasikan dengan custom stylesheet performan tinggi.

---

## 2. Palet Warna (Color System)

Aplikasi mengadopsi variabel CSS dinamis pada elemen `:root` dan selektor `html.theme-*` sehingga seluruh komponen UI dapat menyesuaikan warna aksen utama secara instan.

### 2.1 CSS Custom Properties (Theme Tokens)
```css
:root {
  --theme:          #f97316; /* Warna Aksen Utama */
  --theme-dark:     #ea580c; /* Hover / Active / Focus */
  --theme-light:    #fed7aa; /* Tint Border / Background Halus */
  --theme-xlight:   #fff7ed; /* Card Hover / Selected Row */
  
  --white:          #ffffff;
  --gray-50:        #f6f8fd; /* Canvas / Background Halaman Utama */
  --gray-100:       #eef1f8; /* Surface Secondary / Divider */
  --gray-200:       #e2e6f0; /* Border Utama */
  --gray-700:       #374151; /* Text Regular */
  --gray-800:       #1f2937; /* Headings & Text Bold */

  /* Sidebar Tokens */
  --sidebar-bg:     #ffffff;
  --sidebar-border: #e2e6f0;
  --sidebar-text:   #374151;
  --sidebar-muted:  #9ca3af;
  --sidebar-width:  260px;
  --topbar-height:  64px;
  --transition:     0.25s ease;
}
```

### 2.2 Varian Tema (Themes)
| Nama Tema | Kelas HTML | `--theme` | `--theme-dark` | `--theme-light` | Karakteristik |
|---|---|---|---|---|---|
| **Orange (Default)** | `.theme-orange` | `#f97316` | `#ea580c` | `#fed7aa` | Energik, hangat, fokus akademik |
| **Hijau** | `.theme-green` | `#95c134` | `#6f9124` | `#c4df80` | Segar, islami, ramah lingkungan |
| **Purple** | `.theme-purple` | `#9C27B0` | `#7b1fa2` | `#ce93d8` | Modern, elegan, tegas |
| **Sky** | `.theme-sky` | `#0ea5e9` | `#0284c7` | `#bae6fd` | Tenang, profesional, bersih |
| **Pink** | `.theme-pink` | `#ec4899` | `#db2777` | `#fbcfe8` | Lembut, ceria |

### 2.3 Status & Semantik
- **Success / Lulus / Predikat A**: `#16a34a` (Tailwind `green-600`), background `#dcfce7`
- **Info / Predikat B**: `#2563eb` (Tailwind `blue-600`), background `#dbeafe`
- **Warning / Predikat C**: `#ca8a04` (Tailwind `yellow-600`), background `#fef9c3`
- **Danger / Remedial / Predikat D**: `#dc2626` (Tailwind `red-600`), background `#fee2e2`

---

## 3. Tipografi (Typography)

Sistem menggunakan font Google **Poppins** sebagai tipe font utama untuk tampilan web aplikasi karena geometri bentuk hurufnya yang modern, proporsional, dan sangat mudah dibaca.

- **Primary Font Family**: `'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif`
- **Arabic / Latin Rapor Font**: Disediakan styling khusus untuk teks arab/tajwid jika diperlukan pada mata pelajaran Diniyah.

### Skala Hierarki Tipografi
| Tingkat | Kelas / Ukuran | Bobot (Weight) | Penggunaan |
|---|---|---|---|
| **H1** | `1.5rem (24px)` | 700 (Bold) | Judul Halaman Dashboard & Laporan Utama |
| **H2** | `1.25rem (20px)` | 600 (Semi-bold) | Judul Kartu Modul, Sub-halaman |
| **H3** | `1.0rem (16px)` | 600 (Semi-bold) | Judul Section Card, Modal Title |
| **Body Regular** | `0.875rem (14px)` | 400 (Regular) | Teks Konten Utama, Tabel, Deskripsi Nilai |
| **Body Small** | `0.75rem (12px)` | 400 / 500 | Label Form, Keterangan Bantuan, Tooltip, Badge |
| **Caption / Tiny**| `0.68rem (11px)` | 600 (Semi-bold) | Section Header Sidebar, Badge Kode |


---

## 4. Layout & Navigasi

### 4.1 Layout Shell (`.app-wrapper`)
Aplikasi mengadopsi pola **Fixed Sidebar + Topbar + Scrollable Content Body**.
- **Sidebar**:
  - Lebar penuh (Expanded): `260px`
  - Lebar Ciut (Collapsed Desktop): `64px` (mode hemat tempat dengan icon-only dan tooltip otomatis)
  - Mobile Drawer: Off-canvas yang muncul dari sisi kiri dengan overlay backdrop hitam transparan.
- **Topbar**:
  - Tinggi tetap: `64px` (`--topbar-height`).
  - Menampilkan hamburger toggle, judul halaman aktif, pemilih tema warna (palette dropdown), dan profil pengguna dengan avatar inisial nama.
- **Main Content**:
  - Background kanvas: `#f6f8fd`.
  - Max width container: `max-w-7xl` atau `w-full` dengan padding adaptif (`p-4 md:p-6 lg:p-8`).

### 4.2 Breakpoints Responsif
- **Mobile (`< 768px`)**:
  - Sidebar disembunyikan dalam off-canvas drawer.
  - Filter bar 5 kolom runtuh menjadi 1 kolom (`grid-cols-1`).
  - Tabel nilai bulk otomatis horizontal scroll (`overflow-x-auto`).
- **Tablet (`769px - 1024px`)**:
  - Filter bar menjadi 2 atau 3 kolom.
- **Desktop (`> 1024px`)**:
  - Tampilan penuh dengan optimalisasi grid multikolom.

---

## 5. Komponen UI Standar

### 5.1 Tombol (Button System)
- **Primary Button**: Background `--theme`, hover `--theme-dark`, teks putih, `rounded-lg`, `font-medium`, shadow tipis.
- **Secondary Button**: Background putih, border `var(--gray-200)`, teks `var(--gray-700)`, hover background `var(--gray-100)`.
- **Danger Button**: Background merah `#ef4444`, hover `#dc2626`, teks putih. Digunakan untuk tindakan destruktif.
- **Icon Button**: Kotak `p-2 rounded-lg hover:bg-gray-100 transition-colors flex items-center justify-center`.

### 5.2 Formulir & Kontrol Masukan
- **Input Field & Select Box**:
  - Border: `1px solid #d1d5db` (Gray 300), rounded `0.5rem` (`rounded-lg`), padding vertikal `0.5rem` horizontal `0.75rem`.
  - Focus State: Border `--theme`, `ring-2 ring-opacity-20 ring-[--theme]`.
- **Filter Bar Container**:
  - Card putih dengan border tipis dan rounded corners menampung pilihan dropdown: Tahun Ajaran, Kelas, Mapel, Jenis Rapor, dan Bulan.
- **Checkbox Toggle Kolom**:
  - Digunakan pada entri nilai bulk untuk mengaktifkan/menonaktifkan komponen penilaian (NH1, NH2, NH3, Tugas).

### 5.3 Tabel & Matriks Nilai
- **Zebra & Hover Rows**: Hover baris menghasilkan efek highlight lembut (`hover:bg-orange-50` / `hover:bg-gray-50`).
- **Sticky Column**: Kolom nomor dan nama siswa dapat dikunci saat tabel digeser secara horizontal pada layar kecil.
- **Input Cell**:
  - Input angka rata tengah (`text-center`), tanpa border berat, dengan autosave / kalkulasi langsung via Javascript event `input` dan `change`.

### 5.4 Modal & Notifikasi
- **Modal Dialog**: Centered modal dengan backdrop gelap `rgba(0,0,0,0.5)`, animasi fade-in lembut, header beraksen garis bawah.
- **Flash Message / Alert**:
  - Alert Success: Border hijau, ikon ceklis, background hijau muda.
  - Alert Error: Border merah, ikon peringatan, background merah muda.
  - Alert Info: Border biru, background biru muda.

---

## 6. Spesifikasi Desain Rapor Cetak (Print Specification)

Format cetak rapor memiliki stylesheet khusus (`@media print`) yang terpisah dari tampilan web aplikasi untuk menjamin kerapian dokumen resmi.

### 6.1 Pilihan Format Kertas
1. **A4**: `210mm x 297mm`
2. **F4 (Folio Indonesia)**: `215mm x 330mm` (didukung melalui switcher ukuran di toolbar cetak).

### 6.2 Prinsip Styling Cetak
- **Font & Ukuran Teks**: Menggunakan font serif resmi/Times atau sans-serif bersih berukuran `8.5pt` - `10pt` untuk memaksimalkan kepadatan data tanpa mengorbankan keterbacaan.
- **Borders & Grid Lines**: Border hitam tegas `1px solid #000` pada seluruh tabel nilai.
- **Page Breaks**:
  - Penanda pemisah halaman otomatis (`.page-break { page-break-after: always; }`).
  - Blok tanda tangan wali kelas dan kepala sekolah dilindungi dengan `page-break-inside: avoid;` untuk mencegah tanda tangan terpotong di batas halaman.
- **Header Resmi (Kop Sekolah)**:
  - Logo yayasan/sekolah di sudut kiri.
  - Nama Yayasan dan Nama Sekolah huruf kapital tebal.
  - Alamat lengkap, kontak telepon, email, dan garis ganda tebal tipis sebagai pembatas kop surat.
- **Tanda Tangan & Legalisasi**:
  - Tanggal cetak dinamis dapat dipilih via date picker sebelum perintah cetak (`window.print()`).
  - Penempatan berdampingan: Wali Kelas (kiri/tengah) dan Kepala Sekolah (kanan/tengah).

---

## 7. Pedoman Aksesibilitas & Responsivitas
- Seluruh form kontrol memiliki atribut `id`, `name`, dan `label` yang jelas.
- Kontras rasio teks terhadap background memenuhi standar WCAG AA (minimal kontras 4.5:1 untuk teks normal).
- State interaktif memiliki feedback instan: kursor pointer pada tombol klik, spinner saat loading AJAX, dan toast notifikasi setelah aksi tersimpan.

