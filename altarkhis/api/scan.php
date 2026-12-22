<?php
/**
 * API: Scan QR Code Perizinan oleh Petugas Piket / Musyrif / Satpam
 * Dengan Validasi Rate Limiting & Pencatatan Otomatis (Hari, Tanggal, Jam)
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

$pdo = AltarkhisDB::getInstance();

// Hanya terima POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => false, 'message' => 'Metode request tidak diizinkan. Gunakan POST.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$perizinan_id = $input['perizinan_id'] ?? null;
$tipe_scan = $input['tipe_scan'] ?? null; // 'keluar' atau 'kembali'
$security_user_id = $input['security_user_id'] ?? null; // ID petugas yang melakukan scan

if (!$perizinan_id || !$tipe_scan || !$security_user_id) {
    echo json_encode(['status' => false, 'message' => 'Parameter perizinan_id, tipe_scan, dan security_user_id wajib diisi.']);
    exit;
}

try {
    // 1. Cek apakah perizinan valid & sudah disetujui kesiswaan
    $stmt = $pdo->prepare("SELECT * FROM altarkhis_perizinan WHERE id = ?");
    $stmt->execute([$perizinan_id]);
    $perizinan = $stmt->fetch();

    if (!$perizinan) {
        echo json_encode(['status' => false, 'message' => 'Data perizinan tidak ditemukan.']);
        exit;
    }

    if ($perizinan['status'] !== 'approved_kesiswaan' && $perizinan['status'] !== 'completed') {
        echo json_encode(['status' => false, 'message' => 'Izin belum disetujui oleh Bagian Kesiswaan. QR Code belum aktif.']);
        exit;
    }

    // 2. RATE LIMITING & DUPLICATE CHECK
    // Cek apakah santri sudah melakukan scan dengan tipe yang sama dalam 1 jam terakhir atau hari yang sama
    $current_time = date('Y-m-d H:i:s');
    $current_date = date('Y-m-d');

    $check_stmt = $pdo->prepare("
        SELECT * FROM altarkhis_log_gerbang 
        WHERE perizinan_id = ? AND tipe_scan = ? AND DATE(waktu_scan) = ?
        ORDER BY waktu_scan DESC LIMIT 1
    ");
    $check_stmt->execute([$perizinan_id, $tipe_scan, $current_date]);
    $last_scan = $check_stmt->fetch();

    if ($last_scan) {
        $last_time = strtotime($last_scan['waktu_scan']);
        $now = time();
        $diff_minutes = ($now - $last_time) / 60;

        // Jika discan kurang dari 60 menit yang lalu
        if ($diff_minutes < 60) {
            echo json_encode([
                'status' => false, 
                'message' => '⚠️ Scan ditolak! Santri sudah melakukan scan "' . $tipe_scan . '" pada hari ini pukul ' . date('H:i:s', $last_time) . '. (Cooldown 1 jam aktif).'
            ]);
            exit;
        }
    }

    // 3. Cek Kedisiplinan (Tepat Waktu vs Terlambat berdasarkan Periode)
    $periode_stmt = $pdo->prepare("SELECT * FROM altarkhis_periode WHERE id = ?");
    $periode_stmt->execute([$perizinan['periode_id']]);
    $periode = $periode_stmt->fetch();

    $status_kedisiplinan = 'tepat_waktu';
    $catatan_scan = 'Scan berhasil dicatat.';

    if ($tipe_scan === 'kembali' && $periode) {
        $batas_kembali = $periode['tanggal_selesai'] . ' ' . $periode['batas_kembali_jam'];
        if (strtotime($current_time) > strtotime($batas_kembali)) {
            $status_kedisiplinan = 'terlambat';
            $catatan_scan = 'Santri kembali melewati batas waktu yang ditentukan (' . $batas_kembali . ').';
        }
    }

    // 4. Insert log gerbang
    $insert = $pdo->prepare("
        INSERT INTO altarkhis_log_gerbang (perizinan_id, tipe_scan, waktu_scan, status_kedisiplinan, security_user_id, catatan) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $insert->execute([$perizinan_id, $tipe_scan, $current_time, $status_kedisiplinan, $security_user_id, $catatan_scan]);

    // Jika scan 'kembali', update status perizinan menjadi 'completed'
    if ($tipe_scan === 'kembali') {
        $update_status = $pdo->prepare("UPDATE altarkhis_perizinan SET status = 'completed' WHERE id = ?");
        $update_status->execute([$perizinan_id]);
    }

    // Format Hari, Tanggal, Jam Bahasa Indonesia
    $formatter_hari = [
        'Sun' => 'Minggu', 'Mon' => 'Senin', 'Tue' => 'Selasa', 'Wed' => 'Rabu', 
        'Thu' => 'Kamis', 'Fri' => 'Jumat', 'Sat' => 'Sabtu'
    ];
    $hari_ini = $formatter_hari[date('D', strtotime($current_time))];
    $formatted_waktu = $hari_ini . ', ' . date('d-m-Y H:i:s', strtotime($current_time));

    echo json_encode([
        'status' => true,
        'message' => 'Berhasil! Scan ' . $tipe_scan . ' tercatat.',
        'data' => [
            'perizinan_id' => $perizinan_id,
            'tipe_scan' => $tipe_scan,
            'waktu_tercatat' => $formatted_waktu,
            'status_kedisiplinan' => $status_kedisiplinan,
            'catatan' => $catatan_scan
        ]
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => false, 'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()]);
}
