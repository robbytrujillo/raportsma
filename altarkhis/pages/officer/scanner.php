<?php
session_start();
$officer_id = $_SESSION['user_id'] ?? 1;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scanner Gerbang - Altarkhis</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-gradient-to-br from-slate-50 via-purple-50/50 to-indigo-50/40 min-h-screen pb-10 text-slate-800">
    <header class="bg-white/80 backdrop-blur-md border-b border-white/60 px-5 py-4 flex justify-between items-center shadow-sm">
        <div>
            <span class="text-xs font-semibold text-purple-600 uppercase tracking-wider">Altarkhis Gate</span>
            <h1 class="text-lg font-bold text-slate-800">Scanner Petugas Piket 📷</h1>
        </div>
        <div class="px-3 py-1 bg-indigo-50 text-indigo-900 rounded-full text-xs font-bold">ID: <?php echo $officer_id; ?></div>
    </header>

    <main class="max-w-md mx-auto p-5 space-y-5">
        <div class="p-4 bg-white/95 backdrop-blur-lg rounded-3xl border border-white/80 shadow-sm space-y-3">
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-500">Pilih Aksi Scan:</label>
            <div class="grid grid-cols-2 gap-3">
                <button id="btnKeluar" onclick="setTipeScan('keluar')" class="py-3 px-4 rounded-2xl text-sm font-bold bg-indigo-900 text-white shadow-md">🚀 Keluar</button>
                <button id="btnKembali" onclick="setTipeScan('kembali')" class="py-3 px-4 rounded-2xl text-sm font-bold bg-slate-100 text-slate-700">🏁 Kembali</button>
            </div>
        </div>

        <div class="p-6 bg-white/90 backdrop-blur-lg rounded-3xl border border-white/80 shadow-md text-center space-y-4">
            <h2 class="text-sm font-bold text-slate-800">Arahkan Kamera ke QR Code</h2>
            <div id="reader" class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-900"></div>
            <p id="scan-status" class="text-xs text-slate-500 font-medium">Menunggu pemindaian...</p>
        </div>

        <div id="result-card" class="hidden p-5 rounded-3xl border shadow-sm transition-all">
            <h3 id="result-title" class="font-bold text-sm mb-1"></h3>
            <p id="result-message" class="text-xs leading-relaxed"></p>
        </div>
    </main>

    <script>
        let currentTipeScan = 'keluar';
        const officerId = <?php echo $officer_id; ?>;

        function setTipeScan(tipe) {
            currentTipeScan = tipe;
            document.getElementById('btnKeluar').className = tipe === 'keluar' ? "py-3 px-4 rounded-2xl text-sm font-bold bg-indigo-900 text-white shadow-md" : "py-3 px-4 rounded-2xl text-sm font-bold bg-slate-100 text-slate-700";
            document.getElementById('btnKembali').className = tipe === 'kembali' ? "py-3 px-4 rounded-2xl text-sm font-bold bg-indigo-900 text-white shadow-md" : "py-3 px-4 rounded-2xl text-sm font-bold bg-slate-100 text-slate-700";
        }

        function onScanSuccess(decodedText) {
            document.getElementById('scan-status').innerText = "QR Code terdeteksi! Memproses...";
            try {
                const qrData = JSON.parse(decodedText);
                fetch('../../api/scan.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ perizinan_id: 1, tipe_scan: currentTipeScan, security_user_id: officerId })
                })
                .then(res => res.json())
                .then(data => {
                    const rc = document.getElementById('result-card');
                    rc.classList.remove('hidden');
                    if (data.status) {
                        rc.className = "p-5 rounded-3xl border border-emerald-200 bg-emerald-50/90 shadow-sm";
                        document.getElementById('result-title').className = "font-bold text-sm text-emerald-900 mb-1";
                        document.getElementById('result-title').innerText = "✅ " + data.message;
                        document.getElementById('result-message').innerText = `Santri: ${qrData.nama} (${qrData.kelas})\nWaktu: ${data.data.waktu_tercatat}\nStatus: ${data.data.status_kedisiplinan}`;
                    } else {
                        rc.className = "p-5 rounded-3xl border border-rose-200 bg-rose-50/90 shadow-sm";
                        document.getElementById('result-title').className = "font-bold text-sm text-rose-900 mb-1";
                        document.getElementById('result-title').innerText = "⚠️ Ditolak";
                        document.getElementById('result-message').innerText = data.message;
                    }
                    setTimeout(() => { document.getElementById('scan-status').innerText = "Arahkan kamera ke QR Code"; }, 3000);
                });
            } catch (e) {
                document.getElementById('scan-status').innerText = "QR Code tidak dikenali.";
            }
        }

        new Html5Qrcode("reader").start({ facingMode: "environment" }, { fps: 10, qrbox: { width: 250, height: 250 } }, onScanSuccess);
    </script>
</body>
</html>
