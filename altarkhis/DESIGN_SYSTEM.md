# DESIGN SYSTEM — ALTARKHIS (PWA / MOBILE-FIRST)
*Inspirasi Desain: Modern Soft Pastel Glassmorphism & Clean Mobile UI (Moodiary-style)*

Dokumen ini mendefinisikan sistem desain, palet warna, tipografi, komponen UI, dan pedoman visual untuk **Altarkhis** (Aplikasi Perizinan & Perpulangan Santri IHBS), yang dirancang selaras namun terisolasi dari ekosistem **Raportku**.

---

## 1. Filosofi & Prinsip Visual
1. **Calm & Welcoming (Menenangkan & Ramah)**: Menggunakan gradasi pastel yang lembut (`pastel gradients`), sudut melengkung yang ramah di mata (`rounded-3xl`, `rounded-2xl`), serta efek *glassmorphism* tipis (`backdrop-blur-md bg-white/80`).
2. **Mobile-First & Touch-Friendly**: Dirancang utama untuk layar ponsel (PWA), dengan area sentuh yang luas, navigasi bawah (*bottom bar*), dan hierarki informasi yang cepat dipahami dalam sekali lihat.
3. **Consistent Ecosystem**: Mempertahankan kedekatan visual dengan Raportku (tipografi bersih, struktur grid Tailwind CSS), namun memberikan identitas segar yang lebih kasual dan *mobile-native*.

---

## 2. Palet Warna (Color Palette)

### A. Warna Utama & Gradasi (Primary & Backgrounds)
* **Background Utama**: `bg-gradient-to-br from-slate-50 via-purple-50/40 to-pink-50/30` (Nuansa terang, bersih, dan menenangkan).
* **Primary (Brand Color)**: 
  - *Indigo/Deep Purple*: `bg-indigo-900` / `text-indigo-900` (untuk teks utama & tombol aksi utama).
  - *Soft Violet Accent*: `bg-purple-500` / `bg-purple-100` (untuk badge & pill aktif).
* **Surface & Cards**:
  - *Glass Card*: `bg-white/80 backdrop-blur-md border border-white/50 shadow-sm`
  - *Solid Card*: `bg-white shadow-md rounded-3xl`

### B. Warna Status & Semantis (Status Badges)
* **Pending / Menunggu**: 
  - *Background*: `bg-amber-50` / `bg-amber-100`
  - *Text/Icon*: `text-amber-700`
* **Approved / Disetujui**: 
  - *Background*: `bg-emerald-50` / `bg-emerald-100`
  - *Text/Icon*: `text-emerald-700`
* **Rejected / Ditolak**: 
  - *Background*: `bg-rose-50` / `bg-rose-100`
  - *Text/Icon*: `text-rose-700`
* **Completed / Selesai (Sudah Kembali)**: 
  - *Background*: `bg-blue-50` / `bg-blue-100`
  - *Text/Icon*: `text-blue-700`

---

## 3. Tipografi (Typography)
Menggunakan font sans-serif modern (Inter / Plus Jakarta Sans / system-ui via Tailwind):
* **H1 / Greeting**: `text-2xl font-bold text-slate-800 tracking-tight` (Contoh: *"Ahlan, Ayah/Bunda! 👋"*)
* **H2 / Section Title**: `text-lg font-semibold text-slate-800`
* **Body / Paragraph**: `text-sm text-slate-600 leading-relaxed`
* **Caption / Label**: `text-xs font-medium text-slate-400 uppercase tracking-wider`

---

## 4. Komponen Utama UI (Component Library)

### A. Quick Action Pills (Kategori / Filter Cepat)
Mirip dengan pill navigasi kategori di referensi desain (Mood, Mediation, Music):
```html
<div class="flex gap-2 overflow-x-auto py-2 no-scrollbar">
    <button class="flex items-center gap-2 px-4 py-2.5 bg-indigo-900 text-white rounded-full text-sm font-medium shadow-sm">
        <span>🎫</span> Semua Izin
    </button>
    <button class="flex items-center gap-2 px-4 py-2.5 bg-white/80 text-slate-700 hover:bg-slate-100 rounded-full text-sm font-medium border border-slate-200">
        <span>⏳</span> Pending
    </button>
    <button class="flex items-center gap-2 px-4 py-2.5 bg-white/80 text-slate-700 hover:bg-slate-100 rounded-full text-sm font-medium border border-slate-200">
        <span>✅</span> Disetujui
    </button>
</div>
```

### B. Glassmorphism Card (Kartu Status Izin / Statistik)
```html
<div class="p-5 bg-white/85 backdrop-blur-lg rounded-3xl border border-white/80 shadow-sm transition-all hover:shadow-md">
    <div class="flex justify-between items-start mb-3">
        <div>
            <span class="text-xs font-semibold text-purple-600 bg-purple-50 px-2.5 py-1 rounded-full">Perpulangan Bulanan</span>
            <h3 class="text-base font-bold text-slate-800 mt-1">Ahmad Zaki (XI IPA 1)</h3>
        </div>
        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-amber-100 text-amber-800">Pending Musyrif</span>
    </div>
    <p class="text-xs text-slate-500">Jadwal: 25 - 28 Oktober 2026</p>
</div>
```

### C. Bottom Navigation Bar (Mobile Native Feel)
Menu navigasi bawah yang melekat (*sticky bottom*) untuk akses cepat:
- 🏠 Beranda (Dashboard)
- 📝 Ajukan Izin
- 🎫 Tiket QR
- 👤 Profil
