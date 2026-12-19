<?php
/**
 * layout/sidebar.php
 * Sidebar navigasi &mdash; ditampilkan sesuai role
 * Mendukung collapse/expand (desktop: icon-only mode, mobile: slide overlay)
 */
$user = current_user();
$role = $user['role'];
$initials = '';
foreach (explode(' ', $user['nama_lengkap']) as $word) {
    $initials .= strtoupper(substr($word, 0, 1));
    if (strlen($initials) >= 2) break;
}
?>
<?php $sekolah_s = sekolah_info(); ?>
<!-- ── SIDEBAR ──────────────────────────────────────────────── -->
<aside class="sidebar" id="sidebar">

  <!-- Header: Logo + Tombol Toggle -->
  <div class="sidebar-header">
    <div class="sidebar-header-top">
      <!-- Logo / ikon -->
      <?php if (!empty($sekolah_s['logo'])): ?>
        <img src="<?= UPLOAD_URL . e($sekolah_s['logo']) ?>"
             alt="Logo"
             style="width:30px;height:30px;object-fit:cover;border-radius:50%;flex-shrink:0">
      <?php else: ?>
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor"
             stroke-width="2.5" style="flex-shrink:0">
          <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
          <polyline points="14 2 14 8 20 8"/>
          <line x1="16" y1="13" x2="8" y2="13"/>
          <line x1="16" y1="17" x2="8" y2="17"/>
        </svg>
      <?php endif; ?>

      <!-- Nama aplikasi &mdash; disembunyikan saat collapsed -->
      <span class="sidebar-logo-text" style="font-size:1.1rem;font-weight:800;
            letter-spacing:-.4px;white-space:nowrap;overflow:hidden;
            color:#1f2937;transition:opacity .25s,width .25s">
        <?= APP_NAME ?>
      </span>

      <!-- Tombol toggle collapse (desktop) -->
      <button class="sidebar-toggle-btn" id="sidebarToggleBtn"
              title="Sembunyikan / tampilkan sidebar" aria-label="Toggle sidebar">
        <span class="sidebar-toggle-icon">
          <!-- Ikon panah ke kiri &mdash; diputar 180° saat collapsed -->
          <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5"
               viewBox="0 0 24 24">
            <polyline points="15 18 9 12 15 6"/>
          </svg>
        </span>
      </button>
    </div>

    <!-- Info user -->
    <div class="sidebar-user-wrap">
      <div class="avatar" style="width:30px;height:30px;font-size:.7rem;flex-shrink:0">
        <?php if ($user['foto']): ?>
          <img src="<?= UPLOAD_URL . e($user['foto']) ?>" alt="foto">
        <?php else: ?>
          <?= e($initials) ?>
        <?php endif; ?>
      </div>
      <div class="sidebar-user-info" style="min-width:0;overflow:hidden;white-space:nowrap">
        <div class="text-xs font-semibold leading-tight truncate"
             style="max-width:150px;color:#1f2937"><?= e($user['nama_lengkap']) ?></div>
        <?php
          $guru_det = (!in_array($role, ['super_admin','admin','siswa','kepala_sekolah']))
              ? db_row('SELECT status FROM guru WHERE user_id = :id', [':id'=>$user['id']])
              : null;
          $_role_labels = ['siswa'=>'Murid','super_admin'=>'Super Admin','admin'=>'Admin','kepala_sekolah'=>'Kepala Sekolah','wali_kelas'=>'Wali Kelas','guru'=>'Guru'];
          // Tampilkan label lebih deskriptif berdasarkan status guru
          $status_label = $guru_det
              ? match($guru_det['status']) {
                    'wali_kelas'   => 'Wali Kelas',
                    'koordinator'  => 'Koordinator Ekstrakurikuler',
                    default        => 'Guru',
                }
              : ($_role_labels[$role] ?? str_replace('_',' ', ucfirst($role)));
          // Status guru tersimpan untuk dipakai di menu sidebar
          $sb_guru_status = $guru_det['status'] ?? 'guru';
        ?>
        <div class="text-xs capitalize" style="color:#9ca3af"><?= e($status_label) ?></div>
      </div>
    </div>
  </div><!-- /.sidebar-header -->

  <nav class="sidebar-nav" id="sidebarNav">

    <!-- Dashboard -->
    <a href="/dashboard" data-page="dashboard">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
        <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
      </svg>
      <span class="sidebar-nav-label">Dashboard</span>
      <span class="sidebar-tooltip">Dashboard</span>
    </a>

    <?php if (in_array($role, ['super_admin','admin','kepala_sekolah','wali_kelas','guru','wali_asrama'])): ?>
    <!-- ═══════════════════════════════════════════
         SECTION AKADEMIK — ditampilkan sesuai role
         ═══════════════════════════════════════════ -->
    <?php $isAdminRole = in_array($role, ['super_admin','admin']); ?>
    <div class="sidebar-section-title<?= $isAdminRole ? ' sb-accordion-title' : '' ?>"
         <?= $isAdminRole ? 'data-group="akademik" data-open="1"' : '' ?>>
      <span class="sidebar-nav-label">Akademik</span>
      <?php if ($isAdminRole): ?>
      <svg class="sb-chev" width="10" height="10" fill="none" stroke="currentColor" stroke-width="2.5"
           viewBox="0 0 24 24" style="margin-left:auto;margin-right:2px;transition:transform .2s;flex-shrink:0">
        <polyline points="18 15 12 9 6 15"/>
      </svg>
      <?php endif; ?>
    </div>
    <div class="sb-group" data-group="akademik">

    <!-- ── INPUT NILAI MAPEL (admin, guru, wali_kelas) ── -->
    <?php if (in_array($role, ['super_admin','admin','wali_kelas','guru'])): ?>
    <a href="/nilai.bulk" data-page="nilai.bulk,nilai">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/>
      </svg>
      <span class="sidebar-nav-label">Input Nilai Mapel</span>
      <span class="sidebar-tooltip">Input Nilai Mapel</span>
    </a>
    <a href="/absensi" data-page="absensi">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
        <line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/>
        <line x1="3" y1="10" x2="21" y2="10"/>
      </svg>
      <span class="sidebar-nav-label">Absensi</span>
      <span class="sidebar-tooltip">Absensi</span>
    </a>
    <?php if ($role === 'guru' && $sb_guru_status !== 'koordinator'): ?>
    <a href="/raport.term_input" data-page="raport.term_input">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <rect x="3" y="3" width="18" height="18" rx="2"/>
        <path d="M3 9h18M3 15h18M12 3v18"/>
      </svg>
      <span class="sidebar-nav-label">Input Rapor Term</span>
      <span class="sidebar-tooltip">Input Rapor Term</span>
    </a>
    <?php endif; ?>
    <?php endif; ?>

    <!-- ── MENU KHUSUS WALI KELAS ──────────────────────────────────
         Wali kelas: input nilai mapel ✓ | input kokurikuler ✓ | lihat eskul (read-only) ✓
    ────────────────────────────────────────────────────────────── -->
    <?php if ($role === 'wali_kelas'): ?>
    <div class="sidebar-section-title" style="font-size:.68rem;color:#f97316;margin-top:6px;padding-left:14px;letter-spacing:.05em">
      WALI KELAS
    </div>
    <a href="/siswa" data-page="siswa">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/>
        <circle cx="9" cy="7" r="4"/>
        <path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>
      </svg>
      <span class="sidebar-nav-label">Murid Kelas Saya</span>
      <span class="sidebar-tooltip">Murid Kelas Saya</span>
    </a>
    <a href="/kokurikuler.bulk" data-page="kokurikuler.bulk">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <rect x="3" y="3" width="18" height="18" rx="2"/>
        <path d="M3 9h18M9 3v18"/>
      </svg>
      <span class="sidebar-nav-label">Input Kokurikuler</span>
      <span class="sidebar-tooltip">Input Kokurikuler</span>
    </a>
    <a href="/raport.term_input" data-page="raport.term_input">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <rect x="3" y="3" width="18" height="18" rx="2"/>
        <path d="M3 9h18M3 15h18M12 3v18"/>
      </svg>
      <span class="sidebar-nav-label">Input Rapor Term</span>
      <span class="sidebar-tooltip">Input Rapor Term</span>
    </a>
    <a href="/ekstrakurikuler.bulk" data-page="ekstrakurikuler.bulk">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
      </svg>
      <span class="sidebar-nav-label">Lihat Nilai Ekstrakurikuler</span>
      <span class="sidebar-tooltip">Lihat Nilai Ekstrakurikuler</span>
    </a>
    <?php endif; ?>

    <!-- ── MENU WALI ASRAMA / MUSYRIF ────────────────────────────── -->
    <?php if ($role === 'wali_asrama'): ?>
    <div class="sidebar-section-title" style="font-size:.68rem;color:#8b5cf6;margin-top:6px;padding-left:14px;letter-spacing:.05em">
      WALI ASRAMA
    </div>
    <a href="/raport.term_input" data-page="raport.term_input">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <rect x="3" y="3" width="18" height="18" rx="2"/>
        <path d="M3 9h18M3 15h18M12 3v18"/>
      </svg>
      <span class="sidebar-nav-label">Input Rapor Term</span>
      <span class="sidebar-tooltip">Input Rapor Term</span>
    </a>
    <?php endif; ?>

    <!-- ── MENU KOORDINATOR EKSTRAKURIKULER ─────────────────────────
         Koordinator: input nilai mapel ✓ | master ekstra ✓ | input ekstra ✓ | kokurikuler ✗
    ────────────────────────────────────────────────────────────── -->
    <?php if ($role === 'guru' && $sb_guru_status === 'koordinator'): ?>
    <div class="sidebar-section-title" style="font-size:.68rem;color:#0891b2;margin-top:6px;padding-left:14px;letter-spacing:.05em">
      KOORDINATOR EKSTRA
    </div>
    <a href="/eskul" data-page="eskul">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
      </svg>
      <span class="sidebar-nav-label">Master Ekstrakurikuler</span>
      <span class="sidebar-tooltip">Master Ekstrakurikuler</span>
    </a>
    <a href="/ekstrakurikuler.bulk" data-page="ekstrakurikuler.bulk">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <circle cx="12" cy="8" r="6"/>
        <path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/>
      </svg>
      <span class="sidebar-nav-label">Input Nilai Ekstrakurikuler</span>
      <span class="sidebar-tooltip">Input Nilai Ekstrakurikuler</span>
    </a>
    <?php endif; ?>
    <!-- Guru biasa (non-koordinator, bukan wali_kelas): tidak tampil menu ekstrakurikuler/kokurikuler -->

    <!-- ── ADMIN/SUPER_ADMIN: Fungsi penuh ──────────────────────────
         Admin: master ekstra ✓ | input kokurikuler ✓ | input ekstra ✓
    ────────────────────────────────────────────────────────────── -->
    <?php if (in_array($role, ['super_admin','admin'])): ?>
    <a href="/eskul" data-page="eskul">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
      </svg>
      <span class="sidebar-nav-label">Master Ekstrakurikuler</span>
      <span class="sidebar-tooltip">Master Ekstrakurikuler</span>
    </a>
    <a href="/kokurikuler.bulk" data-page="kokurikuler.bulk">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <rect x="3" y="3" width="18" height="18" rx="2"/>
        <path d="M3 9h18M9 3v18"/>
      </svg>
      <span class="sidebar-nav-label">Input Kokurikuler</span>
      <span class="sidebar-tooltip">Input Kokurikuler</span>
    </a>
    <a href="/raport.term_input" data-page="raport.term_input">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <rect x="3" y="3" width="18" height="18" rx="2"/>
        <path d="M3 9h18M3 15h18M12 3v18"/>
      </svg>
      <span class="sidebar-nav-label">Input Rapor Term</span>
      <span class="sidebar-tooltip">Input Rapor Term</span>
    </a>
    <a href="/ekstrakurikuler.bulk" data-page="ekstrakurikuler.bulk">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <circle cx="12" cy="8" r="6"/>
        <path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/>
      </svg>
      <span class="sidebar-nav-label">Input Nilai Ekstrakurikuler</span>
      <span class="sidebar-tooltip">Input Nilai Ekstrakurikuler</span>
    </a>
    <?php endif; ?>

    <!-- ── KEPALA SEKOLAH ── -->
    <?php if ($role === 'kepala_sekolah'): ?>
    <a href="/nilai" data-page="nilai">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/>
      </svg>
      <span class="sidebar-nav-label">Lihat Nilai</span>
      <span class="sidebar-tooltip">Lihat Nilai</span>
    </a>
    <?php endif; ?>

    <!-- ── RAPOR ── -->
    <a href="/raport" data-page="raport">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
        <polyline points="14 2 14 8 20 8"/>
      </svg>
      <span class="sidebar-nav-label">Rapor</span>
      <span class="sidebar-tooltip">Rapor</span>
    </a>

    <?php if ($role === 'super_admin'): ?>
    <a href="/raport.manage" data-page="raport.manage">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/>
      </svg>
      <span class="sidebar-nav-label">Manajemen Rapor</span>
      <span class="sidebar-tooltip">Manajemen Rapor</span>
    </a>
    <?php endif; ?>

    <?php if (in_array($role, ['admin', 'super_admin'])): ?>
    <a href="/raport.manage_nilai" data-page="raport.manage_nilai">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <polyline points="3 6 5 6 21 6"/>
        <path d="M19 6l-1 14H6L5 6"/>
        <path d="M10 11v6M14 11v6M9 6V4h6v2"/>
      </svg>
      <span class="sidebar-nav-label">Kelola Nilai Rapor</span>
      <span class="sidebar-tooltip">Kelola Nilai Rapor</span>
    </a>
    <?php endif; ?>

    </div><!-- /.sb-group[akademik] -->
    <?php endif; ?>

    <?php if ($role === 'siswa'): ?>
    <div class="sidebar-section-title">Saya</div>
    <a href="/raport" data-page="raport">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
        <polyline points="14 2 14 8 20 8"/>
      </svg>
      <span class="sidebar-nav-label">Rapor Saya</span>
      <span class="sidebar-tooltip">Rapor Saya</span>
    </a>
    <?php endif; ?>

    <?php if (in_array($role, ['super_admin','admin'])): ?>
    <!-- ── Manajemen Data ──────────── -->
    <div class="sidebar-section-title sb-accordion-title"
         data-group="manajemen" data-open="0">
      <span class="sidebar-nav-label">Manajemen Data</span>
      <svg class="sb-chev" width="10" height="10" fill="none" stroke="currentColor" stroke-width="2.5"
           viewBox="0 0 24 24" style="margin-left:auto;margin-right:2px;transition:transform .2s;transform:rotate(180deg);flex-shrink:0">
        <polyline points="18 15 12 9 6 15"/>
      </svg>
    </div>
    <div class="sb-group" data-group="manajemen">
    <a href="/siswa" data-page="siswa">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/>
        <circle cx="9" cy="7" r="4"/>
        <path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>
      </svg>
      <span class="sidebar-nav-label">Data Murid</span>
      <span class="sidebar-tooltip">Data Murid</span>
    </a>
    <a href="/guru" data-page="guru">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <circle cx="12" cy="8" r="4"/><path d="M20 21a8 8 0 10-16 0"/>
      </svg>
      <span class="sidebar-nav-label">Data Guru</span>
      <span class="sidebar-tooltip">Data Guru</span>
    </a>
    <a href="/kelas" data-page="kelas">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
        <polyline points="9 22 9 12 15 12 15 22"/>
      </svg>
      <span class="sidebar-nav-label">Data Kelas</span>
      <span class="sidebar-tooltip">Data Kelas</span>
    </a>
    <a href="/mapel" data-page="mapel">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M2 3h6a4 4 0 014 4v14a3 3 0 00-3-3H2z"/>
        <path d="M22 3h-6a4 4 0 00-4 4v14a3 3 0 013-3h7z"/>
      </svg>
      <span class="sidebar-nav-label">Mata Pelajaran</span>
      <span class="sidebar-tooltip">Mata Pelajaran</span>
    </a>
    <a href="/penugasan" data-page="penugasan">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <circle cx="12" cy="12" r="10"/>
        <line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/>
      </svg>
      <span class="sidebar-nav-label">Penugasan Guru</span>
      <span class="sidebar-tooltip">Penugasan Guru</span>
    </a>
    <a href="/penugasan.review_kelas" data-page="penugasan.review_kelas">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M9 11l3 3L22 4"/><rect x="3" y="3" width="8" height="8" rx="1"/>
        <path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5"/>
      </svg>
      <span class="sidebar-nav-label">Review Mapel Kelas</span>
      <span class="sidebar-tooltip">Review Mapel Kelas</span>
    </a>
    </div><!-- /.sb-group[manajemen] -->

    <!-- ── Pengaturan ────────────────── -->
    <div class="sidebar-section-title sb-accordion-title"
         data-group="pengaturan" data-open="0">
      <span class="sidebar-nav-label">Pengaturan</span>
      <svg class="sb-chev" width="10" height="10" fill="none" stroke="currentColor" stroke-width="2.5"
           viewBox="0 0 24 24" style="margin-left:auto;margin-right:2px;transition:transform .2s;transform:rotate(180deg);flex-shrink:0">
        <polyline points="18 15 12 9 6 15"/>
      </svg>
    </div>
    <div class="sb-group" data-group="pengaturan">
    <?php if (in_array($role, ['super_admin','admin'])): ?>
    <a href="/users" data-page="users">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/>
        <circle cx="12" cy="7" r="4"/>
      </svg>
      <span class="sidebar-nav-label">Pengguna</span>
      <span class="sidebar-tooltip">Pengguna</span>
    </a>
    <?php endif; ?>
    <a href="/tahun_ajaran" data-page="tahun_ajaran">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <circle cx="12" cy="12" r="10"/>
        <polyline points="12 6 12 12 16 14"/>
      </svg>
      <span class="sidebar-nav-label">Tahun Ajaran</span>
      <span class="sidebar-tooltip">Tahun Ajaran</span>
    </a>
    <a href="/jenis_raport" data-page="jenis_raport">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
        <polyline points="14 2 14 8 20 8"/>
        <line x1="8" y1="13" x2="16" y2="13"/>
        <line x1="8" y1="17" x2="12" y2="17"/>
      </svg>
      <span class="sidebar-nav-label">Jenis Rapor</span>
      <span class="sidebar-tooltip">Jenis Rapor</span>
    </a>
    <a href="/sekolah" data-page="sekolah">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <circle cx="12" cy="12" r="3"/>
        <path d="M19.07 4.93A10 10 0 1 0 4.93 19.07"/>
        <path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42
                 M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/>
      </svg>
      <span class="sidebar-nav-label">Info Sekolah</span>
      <span class="sidebar-tooltip">Info Sekolah</span>
    </a>
    <?php if (in_array($role, ['super_admin','admin'])): ?>
    <a href="/tools.fix_nilai_orphan" data-page="tools.fix_nilai_orphan">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <polyline points="3 6 5 6 21 6"/>
        <path d="M19 6l-1 14H6L5 6"/>
        <path d="M10 11v6M14 11v6M9 6V4h6v2"/>
      </svg>
      <span class="sidebar-nav-label">Perbaiki Nilai Tidak Sesuai</span>
      <span class="sidebar-tooltip">Perbaiki Nilai Tidak Sesuai</span>
    </a>
    <?php endif; ?>
    </div><!-- /.sb-group[pengaturan] -->
    <?php endif; ?>

    <!-- ── Akun ──────────────────────── -->
    <div class="sidebar-section-title">Akun</div>
    <a href="/profil" data-page="profil">
      <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/>
        <circle cx="12" cy="7" r="4"/>
      </svg>
      <span class="sidebar-nav-label">Profil</span>
      <span class="sidebar-tooltip">Profil</span>
    </a>

    <!-- Logout -->
    <form method="post" action="index.php" style="margin:0">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="logout">
      <button type="submit"
        style="width:calc(100% - 16px);display:flex;align-items:center;gap:10px;
               padding:9px 14px;margin:1px 8px;
               color:#ef4444;background:transparent;border:none;border-radius:8px;
               cursor:pointer;font-size:.85rem;font-weight:500;white-space:nowrap;
               transition:background .2s,color .2s;position:relative"
        onmouseover="this.style.background='#fef2f2'"
        onmouseout="this.style.background='transparent'"
        id="logoutBtn">
        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"
             viewBox="0 0 24 24" style="flex-shrink:0;color:#ef4444">
          <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/>
          <polyline points="16 17 21 12 16 7"/>
          <line x1="21" y1="12" x2="9" y2="12"/>
        </svg>
        <span class="sidebar-nav-logout-label">Keluar</span>
        <!-- Tooltip keluar saat collapsed -->
        <span style="display:none" class="sidebar-tooltip">Keluar</span>
      </button>
    </form>

  </nav>
</aside>
<!-- ── END SIDEBAR ──────────────────────────────────────────── -->

<style>
/* Accordion section-title (hanya untuk admin/super_admin) */
.sb-accordion-title {
  cursor: pointer;
  display: flex !important;
  align-items: center;
  user-select: none;
  padding-right: 14px !important;
  border-radius: 6px;
  margin: 0 8px;
  padding-left: 10px !important;
  transition: background .15s, color .15s;
}
.sb-accordion-title:hover {
  background: var(--gray-100) !important;
  color: var(--gray-800) !important;
}

/* Group wrapper: overflow hidden untuk animasi smooth */
.sb-group {
  overflow: hidden;
  transition: max-height .28s ease, opacity .22s ease;
  max-height: 600px; /* cukup besar untuk semua item */
  opacity: 1;
}
.sb-group.sb-closed {
  max-height: 0 !important;
  opacity: 0;
}

/* Saat sidebar collapsed: semua group tampil, chevron sembunyikan */
.sidebar.collapsed .sb-accordion-title { cursor: default; }
.sidebar.collapsed .sb-chev { display: none !important; }
.sidebar.collapsed .sb-group.sb-closed {
  max-height: 600px !important;
  opacity: 1;
  display: block !important;
}
</style>

<script>
(function () {
  /* ── Peta page → group ── */
  var pageGroup = {
    'nilai.bulk':'akademik','nilai':'akademik','nilai.input':'akademik',
    'nilai.import':'akademik','absensi':'akademik',
    'raport':'akademik','raport.view':'akademik','raport.manage':'akademik',
    'raport.manage_nilai':'akademik','raport.print':'akademik',
    'raport.print_kelas':'akademik','raport.leger':'akademik',
    'siswa':'manajemen','siswa.create':'manajemen','siswa.edit':'manajemen','siswa.import':'manajemen',
    'guru':'manajemen','guru.create':'manajemen','guru.edit':'manajemen','guru.import':'manajemen',
    'kelas':'manajemen','kelas.create':'manajemen','kelas.edit':'manajemen','kelas.import':'manajemen',
    'mapel':'manajemen','mapel.create':'manajemen','mapel.edit':'manajemen','mapel.import':'manajemen',
    'penugasan':'manajemen','penugasan.create':'manajemen','penugasan.import':'manajemen',
    'penugasan.review_kelas':'manajemen',
    'users':'pengaturan','users.create':'pengaturan','users.edit':'pengaturan',
    'tahun_ajaran':'pengaturan','jenis_raport':'pengaturan','sekolah':'pengaturan',
    'tools.recalc_nilai':'pengaturan','tools.fix_nilai_orphan':'pengaturan'
  };

  // Support clean URLs (/mapel) dan legacy ?page=mapel
  var _pathParts  = window.location.pathname.replace(/\/$/, '').split('/');
  var _lastSeg    = _pathParts[_pathParts.length - 1];
  var _pageFromPath = /^[a-zA-Z0-9_.]+$/.test(_lastSeg) && _lastSeg !== 'index.php' ? _lastSeg : null;
  var currentPage = (new URLSearchParams(window.location.search)).get('page') || _pageFromPath || 'dashboard';
  var activeGroup = pageGroup[currentPage] || null;

  /* ── Helper: tutup satu group ── */
  function closeGroup(title, group) {
    group.classList.add('sb-closed');
    var chev = title.querySelector('.sb-chev');
    if (chev) chev.style.transform = 'rotate(180deg)';
    title.setAttribute('data-open', '0');
  }

  /* ── Helper: buka satu group ── */
  function openGroup(title, group) {
    group.classList.remove('sb-closed');
    var chev = title.querySelector('.sb-chev');
    if (chev) chev.style.transform = 'rotate(0deg)';
    title.setAttribute('data-open', '1');
  }

  /* ── Inisialisasi semua group sekaligus ── */
  var titles = document.querySelectorAll('.sb-accordion-title');

  titles.forEach(function (title) {
    var g     = title.getAttribute('data-group');
    var group = document.querySelector('.sb-group[data-group="' + g + '"]');
    if (!group) return;

    /* Tentukan apakah group ini harus terbuka:
       - group yang berisi halaman aktif → selalu buka
       - group "akademik" (data-open=1) → buka hanya jika tidak ada activeGroup lain */
    var shouldOpen = (g === activeGroup) ||
                     (activeGroup === null && title.getAttribute('data-open') === '1');

    if (shouldOpen) {
      openGroup(title, group);
    } else {
      closeGroup(title, group);
    }

    /* ── Click handler ── */
    title.addEventListener('click', function () {
      /* Abaikan saat sidebar collapsed (icon-only mode) */
      var sidebar = document.getElementById('sidebar');
      if (sidebar && sidebar.classList.contains('collapsed')) return;

      var isOpen = title.getAttribute('data-open') === '1';

      if (isOpen) {
        /* Klik group yang sudah terbuka → tutup saja */
        closeGroup(title, group);
      } else {
        /* Klik group yang tertutup → tutup semua, buka yang ini */
        titles.forEach(function (t) {
          var tg = t.getAttribute('data-group');
          var tGroup = document.querySelector('.sb-group[data-group="' + tg + '"]');
          if (tGroup && t !== title) closeGroup(t, tGroup);
        });
        openGroup(title, group);
      }
    });
  });
})();
</script>

<!-- Topbar -->
<header class="topbar">
  <div class="flex items-center gap-3">
    <!-- Hamburger: mobile = buka overlay, desktop = tidak dipakai (toggle ada di sidebar) -->
    <button class="hamburger" id="hamburgerBtn" aria-label="Menu">
      <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <line x1="3" y1="6" x2="21" y2="6"/>
        <line x1="3" y1="12" x2="21" y2="12"/>
        <line x1="3" y1="18" x2="21" y2="18"/>
      </svg>
    </button>
    <div>
      <div class="topbar-title" id="pageTitle"><?= e($page_titles[$page] ?? 'Dashboard') ?></div>
    </div>
  </div>

  <!-- ── Tema Switcher ────────────────────────────────────── -->
  <div class="flex items-center gap-2 mr-1" id="themeSwitcher" title="Pilih Tema Warna">
    <button class="theme-dot" data-theme="orange"
            style="background:#f97316"
            aria-label="Tema Orange" title="Orange"></button>
    <button class="theme-dot" data-theme="green"
            style="background:#A8C93C"
            aria-label="Tema Hijau" title="Hijau"></button>
    <button class="theme-dot" data-theme="purple"
            style="background:#9C27B0"
            aria-label="Tema Ungu" title="Ungu"></button>
    <button class="theme-dot" data-theme="sky"
            style="background:#0ea5e9"
            aria-label="Tema Biru Langit" title="Biru Langit"></button>
    <button class="theme-dot" data-theme="pink"
            style="background:#ec4899"
            aria-label="Tema Pink" title="Pink"></button>
  </div>

  <div class="relative">
    <button id="userMenuBtn" class="topbar-user">
      <div class="avatar">
        <?php if ($user['foto']): ?>
          <img src="<?= UPLOAD_URL . e($user['foto']) ?>" alt="foto">
        <?php else: ?>
          <?= e($initials) ?>
        <?php endif; ?>
      </div>
      <div class="hidden sm:block text-right">
        <div class="text-sm font-semibold text-gray-800 leading-tight"><?= e($user['nama_lengkap']) ?></div>
        <?php $_rl2 = ['siswa'=>'Murid','super_admin'=>'Super Admin','admin'=>'Admin','kepala_sekolah'=>'Kepala Sekolah','wali_kelas'=>'Wali Kelas','guru'=>'Guru','wali_asrama'=>'Wali Asrama']; ?>
        <div class="text-xs text-orange-500 capitalize font-medium"><?= e($_rl2[$role] ?? str_replace('_',' ', $role)) ?></div>
      </div>
      <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"
           viewBox="0 0 24 24" class="text-gray-400">
        <polyline points="6 9 12 15 18 9"/>
      </svg>
    </button>

    <!-- Dropdown user menu -->
    <div id="userMenu"
         class="hidden absolute right-0 top-full mt-2 w-48 bg-white rounded-xl shadow-xl border border-gray-100 py-1 z-50">
      <a href="/profil"
         class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-orange-50">
        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/>
        </svg>
        Profil Saya
      </a>
      <div class="h-px bg-gray-100 mx-2 my-1"></div>
      <form method="post" action="index.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="logout">
        <button type="submit"
                class="w-full flex items-center gap-2 px-4 py-2 text-sm text-red-600 hover:bg-red-50">
          <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/>
            <polyline points="16 17 21 12 16 7"/>
            <line x1="21" y1="12" x2="9" y2="12"/>
          </svg>
          Keluar
        </button>
      </form>
    </div>
  </div>
</header>

<?php
// Flash message
$flash = get_flash();
if ($flash):
  $alertClass = $flash['type'] === 'success' ? 'alert-success'
              : ($flash['type'] === 'error'   ? 'alert-danger' : 'alert-info');
?>
<div class="mx-6 mt-4">
  <div class="alert <?= $alertClass ?>">
    <span><?= e($flash['msg']) ?></span>
  </div>
</div>
<?php endif; ?>
