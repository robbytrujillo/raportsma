<?php
/**
 * index.php
 * Router utama aplikasi Raportku
 * Semua request masuk melalui file ini
 */

// Output buffering &mdash; memungkinkan header() dipanggil kapan saja
// bahkan setelah output HTML sudah dimulai
ob_start();

require_once __DIR__ . '/auth.php';

// Jalankan migrasi DB otomatis (aman diulang, hanya berjalan sekali per request)
run_auto_migrations();

// ── Handle AJAX / API requests ────────────────────────────────
$page = $_GET['page'] ?? 'dashboard';

// Halaman yang dapat diakses tanpa login
$public_pages = ['login'];

// Chatbot API: require_login() dijalankan di dalam file-nya sendiri
// (agar bisa return JSON 401 bukan redirect HTML)
$api_pages = ['chatbot.api'];

if (!in_array($page, $public_pages, true) && !in_array($page, $api_pages, true)) {
    require_login();
}

// ── Chatbot API — intercept sebelum apapun (GET atau POST) ────
// Harus di luar blok POST karena fetch mengirim JSON body bukan form data
if ($page === 'chatbot.api') {
    include __DIR__ . '/pages/chatbot/api.php';
    ob_end_flush(); exit;
}

// ── Handle POST actions (logout, dsb) ─────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'logout') {
        do_logout();
    }
    // AJAX actions — include page file directly (no layout) so headers stay clean
    if ($action === 'toggle_publikasi' && $page === 'raport') {
        include __DIR__ . '/pages/raport/index.php';
        ob_end_flush(); exit;
    }
    // raport.manage POST actions (delete_periode, edit_bulan) — go through layout normally
    // (they redirect after action, so no JSON needed; just let them fall through to layout)
}

// ── Route mapping ke file halaman ─────────────────────────────
$routes = [
    'login'           => 'pages/login.php',
    'dashboard'       => 'pages/dashboard.php',

    // User management (admin)
    'users'           => 'pages/users/index.php',
    'users.create'    => 'pages/users/form.php',
    'users.edit'      => 'pages/users/form.php',

    // Guru
    'guru'            => 'pages/guru/index.php',
    'guru.create'     => 'pages/guru/form.php',
    'guru.edit'       => 'pages/guru/form.php',
    'guru.import'     => 'pages/guru/import.php',

    // Kelas
    'kelas'           => 'pages/kelas/index.php',
    'kelas.create'    => 'pages/kelas/form.php',
    'kelas.edit'      => 'pages/kelas/form.php',
    'kelas.import'    => 'pages/kelas/import.php',

    // Mata Pelajaran
    'mapel'           => 'pages/mapel/index.php',
    'mapel.create'    => 'pages/mapel/form.php',
    'mapel.edit'      => 'pages/mapel/form.php',
    'mapel.import'    => 'pages/mapel/import.php',

    // Penugasan Guru ke Mapel-Kelas
    'penugasan'              => 'pages/penugasan/index.php',
    'penugasan.import'       => 'pages/penugasan/import.php',
    'penugasan.create'       => 'pages/penugasan/form.php',
    'penugasan.review_kelas' => 'pages/penugasan/review_kelas.php',

    // Nilai
    'nilai'           => 'pages/nilai/index.php',
    'nilai.input'     => 'pages/nilai/form.php',
    'nilai.edit'      => 'pages/nilai/form.php',   // alias &mdash; form.php deteksi via ?id=
    'nilai.bulk'      => 'pages/nilai/bulk.php',
    'nilai.import'    => 'pages/nilai/import.php',

    // Kokurikuler
    'kokurikuler.bulk'    => 'pages/kokurikuler/bulk.php',

    // Rapor Term input (Global class — wasathiyah, conduct, comments)
    'raport.term_input'   => 'pages/raport/raport_term_input.php',

    // Ekstrakurikuler
    'ekstrakurikuler.bulk'=> 'pages/ekstrakurikuler/bulk.php',
    'eskul'               => 'pages/eskul/index.php',

    // Raport
    'raport'              => 'pages/raport/index.php',
    'raport.view'         => 'pages/raport/view.php',
    'raport.print'        => 'pages/raport/print.php',
    'raport.print_kelas'  => 'pages/raport/print_kelas.php',
    'raport.leger'        => 'pages/raport/leger.php',
    'raport.leger_export' => 'pages/raport/leger_export.php',
    'raport.manage'       => 'pages/raport/manage.php',
    'raport.manage_nilai' => 'pages/raport/manage_nilai.php',

    // Profil & Tanda Tangan
    'profil'          => 'pages/profil.php',

    // Absensi
    'absensi'         => 'pages/absensi/index.php',

    // Tahun Ajaran
    'tahun_ajaran'    => 'pages/tahun_ajaran/index.php',

    // Jenis Raport
    'jenis_raport'    => 'pages/jenis_raport/index.php',

    // Siswa
    'siswa'           => 'pages/siswa/index.php',
    'siswa.create'    => 'pages/siswa/form.php',
    'siswa.edit'      => 'pages/siswa/form.php',
    'siswa.import'    => 'pages/siswa/import.php',

    // Pengaturan Sekolah
    'sekolah'         => 'pages/sekolah/index.php',

    // Tools admin
    'tools.recalc_nilai'      => 'pages/tools/recalc_nilai.php',
    'tools.fix_nilai_orphan'  => 'pages/tools/fix_nilai_orphan.php',

    // Chatbot AI
    'chatbot.api'             => 'pages/chatbot/api.php',

];

// ── Tentukan file halaman yang akan di-include ─────────────────
$page_file = $routes[$page] ?? 'pages/404.php';

// ── Render: login tanpa layout, halaman lain dengan layout ─────
if ($page === 'login') {
    include __DIR__ . '/' . $page_file;
} elseif ($page === 'raport.print' || $page === 'raport.print_kelas' || $page === 'raport.leger' || $page === 'raport.leger_export') {
    // Raport print tanpa layout (fullscreen PDF-like)
    include __DIR__ . '/' . $page_file;
} else {
    include __DIR__ . '/layout/header.php';
    // header.php membuka: <div class="app-wrapper">
    echo '<div class="main-content" id="mainContent">';
    include __DIR__ . '/layout/sidebar.php';
    include __DIR__ . '/' . $page_file;
    include __DIR__ . '/layout/footer.php'; // <footer> di dalam .main-content
    echo '</div><!-- /.main-content -->';
    echo '</div><!-- /.app-wrapper -->';
    echo '<script src="' . BASE_URL . '/script.js?v=' . filemtime(__DIR__ . '/script.js') . '"></script>';
    echo '</body></html>';
}

// Kirim semua output yang sudah di-buffer ke browser
ob_end_flush();
