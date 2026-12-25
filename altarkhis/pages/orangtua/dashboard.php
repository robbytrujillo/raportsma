<?php
session_start();
require_once __DIR__ . '/../../config/db.php';

// Jika belum login, redirect ke halaman login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'siswa';
$pdo = AltarkhisDB::getInstance();

$student = null;

// Jika role siswa, ambil data siswa berdasarkan user_id session
if ($role === 'siswa') {
    $stmt = $pdo->prepare("
        SELECT s.*, c.nama_kelas, u.nama_lengkap, u.username as nisn 
        FROM siswa s 
        JOIN users u ON s.user_id = u.id 
        LEFT JOIN kelas c ON s.kelas_id = c.id 
        WHERE s.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $student = $stmt->fetch();
}

// Jika bukan siswa (misal admin, kepsek, guru) atau siswa tidak ditemukan di tabel siswa, ambil data siswa pertama di database sebagai sampel nyata
if (!$student) {
    $first_stmt = $pdo->query("
        SELECT s.*, c.nama_kelas, u.nama_lengkap, u.username as nisn 
        FROM siswa s 
        JOIN users u ON s.user_id = u.id 
        LEFT JOIN kelas c ON s.kelas_id = c.id 
        LIMIT 1
    ");
    $student = $first_stmt->fetch();
}

// Fallback terakhir jika database siswa kosong sama sekali
if (!$student) {
    $student = [
        'nisn' => $_SESSION['username'] ?? '2026001',
        'nama_lengkap' => $_SESSION['nama_lengkap'] ?? 'Santri IHBS',
        'nama_kelas' => 'Belum Diatur'
    ];
}

$timestamp = time();
$qr_string = json_encode([
    'nisn' => $student['nisn'],
    'nama' => $student['nama_lengkap'],
    'kelas' => $student['nama_kelas'] ?? 'Belum ada kelas',
    'timestamp' => $timestamp
]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Santri - Altarkhis</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <link rel="manifest" href="../../manifest.json">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
    </style>
</head>
<body class="bg-gradient-to-br from-indigo-50 via-purple-50/60 to-pink-50/40 min-h-screen py-0 md:py-8 flex justify-center text-slate-800">

    <!-- Mobile Frame Container (Mobile First Glassmorphism Frame) -->
    <div class="w-full max-w-md bg-white/70 backdrop-blur-xl md:rounded-3xl md:shadow-2xl md:border border-white/80 h-screen md:h-[88vh] flex flex-col relative overflow-hidden">

        <!-- Header inside Mobile Container -->
        <header class="shrink-0 z-30 bg-white/90 backdrop-blur-md border-b border-slate-100 px-6 py-4 flex justify-between items-center">
            <div>
                <span class="text-[10px] font-bold text-purple-600 uppercase tracking-wider">Altarkhis IHBS</span>
                <h1 class="text-base font-bold text-slate-800">Portal Santri 👋</h1>
            </div>
            <div class="w-9 h-9 rounded-full bg-indigo-900 text-white flex items-center font-bold text-xs justify-center shadow-inner">
                <?php echo substr($student['nama_lengkap'], 0, 2); ?>
            </div>
        </header>

        <!-- Main Content -->
        <main class="p-5 space-y-4 flex-1 overflow-y-auto custom-scrollbar pb-8">
            <div class="p-5 bg-white/90 backdrop-blur-lg rounded-3xl border border-white/80 shadow-sm relative">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-indigo-600 to-purple-500 text-white flex items-center text-xl font-bold justify-center shadow-md">🏫</div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900"><?php echo htmlspecialchars($student['nama_lengkap']); ?></h2>
                        <p class="text-xs text-slate-500">NISN: <?php echo htmlspecialchars($student['nisn']); ?></p>
                        <div class="mt-1.5 inline-flex items-center gap-1 px-2.5 py-0.5 bg-purple-50 text-purple-700 rounded-full text-[11px] font-semibold">
                            🏷️ Kelas: <?php echo htmlspecialchars($student['nama_kelas'] ?? 'Belum ada kelas'); ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-6 bg-white/90 backdrop-blur-lg rounded-3xl border border-white/80 shadow-md text-center">
                <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-600 bg-indigo-50 px-3 py-1 rounded-full">Tiket QR Perpulangan</span>
                <p class="text-xs text-slate-500 mt-2">Tunjukkan QR Code ini ke Petugas Piket / Satpam.</p>
                <div class="my-4 flex justify-center">
                    <div id="qrcode" class="p-4 bg-white rounded-2xl shadow-inner border border-slate-100 inline-block"></div>
                </div>
                <div class="text-[11px] text-slate-400">Data kelas disinkronkan dari database Raportku</div>
            </div>

            <div class="p-5 bg-white/90 backdrop-blur-lg rounded-3xl border border-white/80 shadow-sm space-y-2.5">
                <h3 class="font-bold text-slate-800 text-xs uppercase tracking-wider">📅 Ketentuan Jadwal Perizinan</h3>
                <div class="space-y-2 text-xs text-slate-600">
                    <div class="p-3 bg-amber-50/80 border border-amber-100 rounded-2xl">
                        <strong class="text-amber-900 block mb-0.5">Penjengukan Bulanan:</strong>
                        Keluar <strong>Sabtu</strong>, kembali <strong>Minggu</strong> sore.
                    </div>
                    <div class="p-3 bg-emerald-50/80 border border-emerald-100 rounded-2xl">
                        <strong class="text-emerald-900 block mb-0.5">Perpulangan Libur Semester:</strong>
                        Keluar <strong>Jumat</strong>, kembali <strong>Minggu</strong> sesuai batas waktu.
                    </div>
                </div>
            </div>
        </main>

        <!-- Bottom Navigation Bar inside Mobile Container -->
        <nav class="shrink-0 bg-white/95 backdrop-blur-md border-t border-slate-100 py-3 px-6 flex justify-around items-center z-40 rounded-t-3xl shadow-lg">
            <a href="dashboard.php" class="flex flex-col items-center text-indigo-900 text-xs font-bold">🏠 Beranda</a>
            <a href="../auth/login.php" class="flex flex-col items-center text-slate-400 hover:text-indigo-900 text-xs font-medium">🚪 Keluar</a>
        </nav>

    </div>

    <script>
        new QRCode(document.getElementById("qrcode"), {
            text: <?php echo json_encode($qr_string); ?>,
            width: 160,
            height: 160,
            colorDark: "#312e81",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.H
        });
    </script>
</body>
</html>
