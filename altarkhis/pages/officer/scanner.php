<?php
/**
 * Scanner Petugas Piket / Satpam / Mudarris - Altarkhis
 * Fitur: Anti-Double Scan (1x Kuota Out), Kedisiplinan In, & GPS Radius Geofencing
 */
session_start();
$officer_id = $_SESSION['user_id'] ?? 1;
$officer_nama = $_SESSION['nama_lengkap'] ?? 'Petugas Piket';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scanner Petugas Piket - Altarkhis</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    <link rel="manifest" href="../../manifest.json">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-gradient-to-br from-slate-50 via-purple-50/50 to-indigo-50/40 min-h-screen pb-16 text-slate-800 flex justify-center">

    <div class="w-full max-w-md bg-white/80 backdrop-blur-xl md:rounded-3xl md:shadow-2xl md:border border-white/80 h-screen md:h-[88vh] flex flex-col relative overflow-hidden">
        <header class="shrink-0 bg-white/90 backdrop-blur-md border-b border-slate-100 px-6 py-4 flex justify-between items-center z-30">
            <div>
                <span class="text-[10px] font-bold text-purple-600 uppercase tracking-wider">Altarkhis Gate & Piket</span>
                <h1 class="text-base font-bold text-slate-800">Scanner Petugas 📷</h1>
            </div>
            <div class="px-3 py-1 bg-indigo-50 text-indigo-900 rounded-full text-xs font-bold"><?= htmlspecialchars($officer_nama) ?></div>
        </header>

        <main class="p-5 space-y-4 flex-1 overflow-y-auto pb-8">
            <div class="p-4 bg-white/90 backdrop-blur-lg rounded-3xl border border-white/80 shadow-sm space-y-2.5">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500">Pilih Jenis Scan:</label>
                <div class="grid grid-cols-2 gap-3">
                    <button id="btnKeluar" onclick="setTipeScan('keluar')" class="py-3 px-4 rounded-2xl text-xs font-bold bg-indigo-900 text-white shadow-md">🚀 Keluar (Check-out)</button>
                    <button id="btnKembali" onclick="setTipeScan('kembali')" class="py-3 px-4 rounded-2xl text-xs font-bold bg-slate-100 text-slate-700">🏁 Kembali (Check-in)</button>
                </div>
            </div>

            <!-- Status Geofencing Radius Sekolah -->
            <div id="gps-status" class="p-3 bg-emerald-50 border border-emerald-200 rounded-2xl text-[11px] text-emerald-900 flex items-center justify-between">
                <span>📍 Radius Geofencing Lingkungan Sekolah</span>
                <span id="gps-indicator" class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
            </div>

            <div class="p-5 bg-white/90 backdrop-blur-lg rounded-3xl border border-white/80 shadow-md text-center space-y-3">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">Arahkan Kamera ke QR Code Santri</h2>
                <div id="reader" class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-900"></div>
                <p id="scan-status" class="text-xs text-slate-500 font-medium">Menunggu pemindaian...</p>
                
                <!-- Upload QR Image Feature -->
                <div class="pt-3 border-t border-slate-100 text-left">
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">📁 Atau Upload Screenshot QR Code:</label>
                    <input type="file" id="qr-file-input" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer border border-slate-200 rounded-xl p-1 bg-slate-50">
                </div>
            </div>

            <div id="result-card" class="hidden p-5 rounded-3xl border shadow-sm transition-all">
                <h3 id="result-title" class="font-bold text-sm mb-1"></h3>
                <p id="result-message" class="text-xs leading-relaxed"></p>
            </div>
        </main>

        <nav class="shrink-0 bg-white/95 backdrop-blur-md border-t border-slate-100 py-3 px-6 flex justify-around items-center z-40 rounded-t-3xl shadow-lg">
            <a href="../kesiswaan/dashboard.php" class="flex flex-col items-center text-slate-400 text-xs font-medium">🏠 Dashboard</a>
            <a href="scanner.php" class="flex flex-col items-center text-indigo-900 text-xs font-bold">📷 Scanner</a>
            <a href="../auth/login.php" class="flex flex-col items-center text-slate-400 text-xs font-medium">🚪 Keluar</a>
        </nav>
    </div>

    <script>
        let currentTipeScan = 'keluar';
        const officerId = <?= $officer_id ?>;
        let currentLat = null, currentLng = null;

        function setTipeScan(tipe) {
            currentTipeScan = tipe;
            document.getElementById('btnKeluar').className = tipe === 'keluar' ? "py-3 px-4 rounded-2xl text-xs font-bold bg-indigo-900 text-white shadow-md" : "py-3 px-4 rounded-2xl text-xs font-bold bg-slate-100 text-slate-700";
            document.getElementById('btnKembali').className = tipe === 'kembali' ? "py-3 px-4 rounded-2xl text-xs font-bold bg-indigo-900 text-white shadow-md" : "py-3 px-4 rounded-2xl text-xs font-bold bg-slate-100 text-slate-700";
        }

        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (pos) => { 
                    currentLat = pos.coords.latitude; 
                    currentLng = pos.coords.longitude; 
                    const gpsEl = document.getElementById('gps-status');
                    gpsEl.innerHTML = `<span>📍 Radius GPS Aktif: Terhubung (${currentLat.toFixed(4)}, ${currentLng.toFixed(4)})</span><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>`;
                },
                (err) => { console.warn("GPS Notice: " + err.message); }
            );
        }

        function onScanSuccess(decodedText) {
            document.getElementById('scan-status').innerText = "QR Code terdeteksi! Memproses...";
            try {
                const qrData = JSON.parse(decodedText);
                const nisn = qrData.nisn;

                if (!nisn) throw new Error("Format QR tidak valid.");

                fetch('../../api/scan.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ 
                        nisn: nisn, 
                        tipe_scan: currentTipeScan, 
                        security_user_id: officerId,
                        latitude: currentLat,
                        longitude: currentLng
                    })
                })
                .then(res => res.json())
                .then(data => {
                    const rc = document.getElementById('result-card');
                    rc.classList.remove('hidden');
                    if (data.status) {
                        rc.className = "p-5 rounded-3xl border border-emerald-200 bg-emerald-50/90 shadow-sm";
                        document.getElementById('result-title').className = "font-bold text-sm text-emerald-900 mb-1";
                        document.getElementById('result-title').innerText = "✅ " + data.message;
                        document.getElementById('result-message').innerText = `Santri: ${data.data.nama_santri} (${data.data.kelas})\nWaktu: ${data.data.waktu_tercatat}\nStatus Kedisiplinan: ${data.data.status_kedisiplinan.toUpperCase()}\nCatatan: ${data.data.catatan}`;
                    } else {
                        rc.className = "p-5 rounded-3xl border border-rose-200 bg-rose-50/90 shadow-sm";
                        document.getElementById('result-title').className = "font-bold text-sm text-rose-900 mb-1";
                        document.getElementById('result-title').innerText = "⚠️ Ditolak";
                        document.getElementById('result-message').innerText = data.message;
                    }
                    setTimeout(() => { document.getElementById('scan-status').innerText = "Arahkan kamera ke QR Code"; }, 4000);
                });
            } catch (e) {
                document.getElementById('scan-status').innerText = "QR Code tidak valid atau tidak dikenali.";
            }
        }

        const html5QrCode = new Html5Qrcode("reader");
        
        html5QrCode.start({ facingMode: "environment" }, { fps: 10, qrbox: { width: 250, height: 250 } }, onScanSuccess)
        .catch(err => {
            console.warn("Environment camera failed, trying user camera:", err);
            html5QrCode.start({ facingMode: "user" }, { fps: 10, qrbox: { width: 250, height: 250 } }, onScanSuccess)
            .catch(e => console.error("Camera start failed:", e));
        });

        // File upload handler
        document.getElementById('qr-file-input').addEventListener('change', e => {
            if (e.target.files.length === 0) return;
            const imageFile = e.target.files[0];
            document.getElementById('scan-status').innerText = "Memproses gambar QR...";
            html5QrCode.scanFile(imageFile, true)
            .then(decodedText => {
                onScanSuccess(decodedText);
            })
            .catch(err => {
                document.getElementById('scan-status').innerText = "⚠️ Gagal membaca QR dari gambar. Pastikan gambar jelas.";
            });
        });
    </script>
</body>
</html>
