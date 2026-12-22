<?php
/**
 * Altarkhis Entry Point
 * Sistem Informasi Perizinan & Perpulangan Santri IHBS
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Altarkhis - Sistem Perizinan Santri IHBS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="manifest" href="manifest.json">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-gradient-to-br from-indigo-50 via-purple-50/60 to-pink-50/40 min-h-screen flex items-center justify-center p-5 text-slate-800">
    <div class="max-w-md w-full bg-white/9ortal backdrop-blur-xl p-8 rounded-3xl border border-white shadow-xl space-y-6 text-center">
        <div class="w-20 h-20 bg-gradient-to-tr from-indigo-900 to-purple-600 text-white rounded-3xl flex items-center text-3xl font-bold justify-center mx-auto shadow-lg">
            🎫
        </div>
        <div>
            <span class="text-xs font-bold text-purple-600 uppercase tracking-widest bg-purple-50 px-3 py-1 rounded-full">Altarkhis v1.0</span>
            <h1 class="text-2xl font-bold text-slate-900 mt-2">Sistem Perizinan Santri</h1>
            <p class="text-xs text-slate-500 mt-1">SMA Islam Hidayatullah Boarding School (IHBS)</p>
        </div>

        <div class="space-y-3 pt-2">
            <a href="pages/student/dashboard.php" class="block w-full py-3.5 px-4 bg-indigo-900 text-white font-bold rounded-2xl shadow-md hover:bg-indigo-800 transition-all text-sm">
                Portal Santri (QR Code Saya)
            </a>
            <a href="pages/officer/scanner.php" class="block w-full py-3.5 px-4 bg-white text-indigo-900 border border-indigo-200 font-bold rounded-2xl shadow-sm hover:bg-indigo-50 transition-all text-sm">
                Scanner Petugas Piket / Satpam 📷
            </a>
        </div>

        <div class="text-xs text-slate-400 pt-2 border-t border-slate-100">
            Terintegrasi langsung dengan database Raportku &bull; PWA Mobile-First
        </div>
    </div>
</body>
</html>
