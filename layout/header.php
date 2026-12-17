<?php
/**
 * layout/header.php
 * HTML head + topbar &mdash; di-include di setiap halaman yang butuh layout
 */
$user = current_user();
$page = $_GET['page'] ?? 'dashboard';

// Map page -> judul topbar
$page_titles = [
    'dashboard'    => 'Dashboard',
    'users'        => 'Manajemen Pengguna',
    'users.create' => 'Tambah Pengguna',
    'users.edit'   => 'Edit Pengguna',
    'guru'         => 'Data Guru',
    'guru.create'  => 'Tambah Guru',
    'guru.edit'    => 'Edit Guru',
    'kelas'        => 'Data Kelas',
    'kelas.create' => 'Tambah Kelas',
    'kelas.edit'   => 'Edit Kelas',
    'mapel'        => 'Mata Pelajaran',
    'mapel.create' => 'Tambah Mata Pelajaran',
    'mapel.edit'   => 'Edit Mata Pelajaran',
    'penugasan'              => 'Penugasan Guru',
    'penugasan.create'       => 'Tambah Penugasan',
    'penugasan.review_kelas' => 'Review Mapel per Kelas',
    'nilai'        => 'Daftar Nilai',
    'nilai.input'  => 'Form Nilai',
    'nilai.bulk'   => 'Input Nilai Kelas',
    'kokurikuler.bulk'    => 'Input Nilai Kokurikuler',
    'ekstrakurikuler.bulk'=> 'Input Nilai Ekstrakurikuler',
    'eskul'               => 'Master Ekstrakurikuler',
    'raport'              => 'Rapor Murid',
    'raport.view'         => 'Detail Rapor',
    'raport.manage'       => 'Manajemen Rapor',
    'raport.manage_nilai' => 'Manajemen Nilai Rapor',
    'raport.term_input'   => 'Input Rapor Term',
    'siswa'        => 'Data Murid',
    'siswa.create' => 'Tambah Murid',
    'siswa.edit'   => 'Edit Murid',
    'profil'       => 'Profil & Tanda Tangan',
    'absensi'      => 'Data Absensi',
    'tahun_ajaran' => 'Tahun Ajaran',
    'jenis_raport' => 'Jenis Rapor',
    'sekolah'      => 'Pengaturan Sekolah',
    'tools.recalc_nilai'     => 'Recalculate Nilai',
    'tools.fix_nilai_orphan' => 'Perbaiki Nilai Tidak Sesuai',
];
$page_title = $page_titles[$page] ?? 'Raporku';

// Inisial avatar dari nama lengkap
$initials = '';
foreach (explode(' ', $user['nama_lengkap']) as $word) {
    $initials .= strtoupper(substr($word, 0, 1));
    if (strlen($initials) >= 2) break;
}
?>
<?php $sekolah_h = sekolah_info(); ?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> | <?= APP_NAME ?></title>
    <!-- Favicon: gunakan logo sekolah jika tersedia -->
    <?php if (!empty($sekolah_h['logo'])): ?>
    <link rel="icon" type="image/png" href="<?= UPLOAD_URL . e($sekolah_h['logo']) ?>">
    <link rel="shortcut icon" href="<?= UPLOAD_URL . e($sekolah_h['logo']) ?>">
    <?php else: ?>
    <link rel="icon" type="image/svg+xml"
        href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'><rect width='24' height='24' rx='5' fill='%23f97316'/><path d='M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z' fill='none' stroke='white' stroke-width='2'/><polyline points='14 2 14 8 20 8' fill='none' stroke='white' stroke-width='2'/></svg>">
    <?php endif; ?>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
    tailwind.config = {
        theme: {
            extend: {
                colors: {
                    orange: {
                        50: '#fff7ed',
                        100: '#ffedd5',
                        200: '#fed7aa',
                        300: '#fdba74',
                        400: '#fb923c',
                        500: '#f97316',
                        600: '#ea580c',
                        700: '#c2410c',
                        800: '#9a3412',
                        900: '#7c2d12',
                    }
                }
            }
        }
    }
    </script>
    <!-- Google Fonts: Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/style.css?v=<?= filemtime(__DIR__.'/../style.css') ?>">
    <!-- Apply saved theme BEFORE first paint to prevent flash of orange -->
    <script>
    (function(){
        var t=localStorage.getItem('raporku_theme');
        if(t==='green'||t==='purple'||t==='orange'||t==='sky'||t==='pink')
            document.documentElement.classList.add('theme-'+t);
    })();
    </script>
</head>

<body>
    <div class="app-wrapper">

        <!-- Sidebar Overlay (mobile) -->
        <div class="sidebar-overlay" id="sidebarOverlay"></div>