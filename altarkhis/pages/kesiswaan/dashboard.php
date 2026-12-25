<?php
session_start();
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$pdo = AltarkhisDB::getInstance();

// Safe queries with try-catch fallback
try {
    $total_siswa = $pdo->query("SELECT COUNT(*) FROM siswa")->fetchColumn() ?: 0;
} catch (Exception $e) {
    $total_siswa = 0;
}

try {
    $total_izin = $pdo->query("SELECT COUNT(*) FROM altarkhis_perizinan")->fetchColumn() ?: 0;
} catch (Exception $e) {
    $total_izin = 0;
}

try {
    $total_pending = $pdo->query("SELECT COUNT(*) FROM altarkhis_perizinan WHERE status = 'pending'")->fetchColumn() ?: 0;
} catch (Exception $e) {
    $total_pending = 0;
}

try {
    $periode_stmt = $pdo->query("SELECT * FROM altarkhis_periode ORDER BY id DESC LIMIT 5");
    $periode_list = $periode_stmt->fetchAll() ?: [];
} catch (Exception $e) {
    $periode_list = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin Kesiswaan - Altarkhis</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="manifest" href="../../manifest.json">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-gradient-to-br from-indigo-50 via-purple-50/60 to-pink-50/40 min-h-screen py-0 md:py-8 flex justify-center text-slate-800">

    <div class="w-full max-w-md bg-white/70 backdrop-blur-xl md:rounded-3xl md:shadow-2xl md:border border-white/80 h-screen md:h-[88vh] flex flex-col relative overflow-hidden">

        <header class="sticky top-0 z-30 bg-white/90 backdrop-blur-md border-b border-slate-100 px-6 py-4 flex justify-between items-center">
            <div>
                <span class="text-[10px] font-bold text-purple-600 uppercase tracking-wider">Altarkhis Admin</span>
                <h1 class="text-base font-bold text-slate-800">Panel Kesiswaan 🛡️</h1>
            </div>
            <div class="px-3 py-1 bg-purple-100 text-purple-900 rounded-full text-xs font-bold">
                <?php echo htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Admin'); ?>
            </div>
        </header>

        <main class="p-5 space-y-4 flex-1 overflow-y-auto pb-8">
            <!-- Stats Grid -->
            <div class="grid grid-cols-3 gap-3">
                <div class="p-4 bg-white/90 rounded-2xl border border-slate-100 shadow-sm text-center">
                    <span class="text-xl font-bold text-indigo-900"><?php echo $total_siswa; ?></span>
                    <p class="text-[10px] text-slate-500 font-semibold mt-1">Total Santri</p>
                </div>
                <div class="p-4 bg-white/90 rounded-2xl border border-slate-100 shadow-sm text-center">
                    <span class="text-xl font-bold text-amber-600"><?php echo $total_pending; ?></span>
                    <p class="text-[10px] text-slate-500 font-semibold mt-1">Pending</p>
                </div>
                <div class="p-4 bg-white/90 rounded-2xl border border-slate-100 shadow-sm text-center">
                    <span class="text-xl font-bold text-emerald-600"><?php echo $total_izin; ?></span>
                    <p class="text-[10px] text-slate-500 font-semibold mt-1">Total Izin</p>
                </div>
            </div>

            <!-- Master Jadwal Periode -->
            <div class="p-5 bg-white/90 backdrop-blur-lg rounded-3xl border border-white/80 shadow-sm space-y-3">
                <div class="flex justify-between items-center">
                    <h3 class="font-bold text-slate-800 text-xs uppercase tracking-wider">📅 Master Periode Perpulangan</h3>
                    <span class="text-[10px] bg-indigo-50 text-indigo-700 px-2.5 py-1 rounded-full font-bold">+ Tambah</span>
                </div>

                <div class="space-y-2">
                    <?php if (!empty($periode_list)): ?>
                        <?php foreach ($periode_list as $p): ?>
                            <div class="p-3 bg-slate-50 border border-slate-100 rounded-2xl flex justify-between items-center text-xs">
                                <div>
                                    <strong class="text-slate-800 block"><?php echo htmlspecialchars($p['nama_kegiatan']); ?></strong>
                                    <span class="text-slate-400 text-[10px]"><?php echo $p['tanggal_mulai']; ?> s/d <?php echo $p['tanggal_selesai']; ?></span>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800"><?php echo ucfirst($p['jenis']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="p-4 bg-indigo-50/50 border border-indigo-100 rounded-2xl text-xs text-slate-500 text-center">
                            Belum ada jadwal perpulangan aktif.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="p-5 bg-white/90 backdrop-blur-lg rounded-3xl border border-white/80 shadow-sm space-y-2 text-xs">
                <h3 class="font-bold text-slate-800 text-xs uppercase tracking-wider">⚙️ Modul Admin Kesiswaan</h3>
                <p class="text-slate-500">Master data siswa, kelas, dan user dikelola terpusat via <strong>Raportku</strong>.</p>
            </div>
        </main>

        <nav class="absolute bottom-0 left-0 right-0 bg-white/95 backdrop-blur-md border-t border-slate-100 py-3 px-6 flex justify-around items-center z-40 rounded-t-3xl shadow-lg">
            <a href="dashboard.php" class="flex flex-col items-center text-indigo-900 text-xs font-bold">🏠 Dashboard</a>
            <a href="../officer/scanner.php" class="flex flex-col items-center text-slate-400 text-xs font-medium">📷 Scanner</a>
            <a href="../auth/login.php" class="flex flex-col items-center text-slate-400 text-xs font-medium">🚪 Keluar</a>
        </nav>

    </div>
</body>
</html>
