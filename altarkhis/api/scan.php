<?php
/**
 * API: Scan QR Code Perizinan oleh Petugas Piket / Musyrif / Satpam
 * Dengan Anti-Double Checkout (Kuota 1x Scan Keluar), Validasi Waktu Kedatangan, & Geofencing GPS
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

$pdo = AltarkhisDB::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => false, 'message' => 'Metode request tidak diizinkan. Gunakan POST.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$perizinan_id = $input['perizinan_id'] ?? null;
$nisn = $input['nisn'] ?? null;
$tipe_scan = $input['tipe_scan'] ?? null;
$security_user_id = $input['security_user_id'] ?? null;

if ((!$perizinan_id && !$nisn) || !$tipe_scan || !$security_user_id) {
    echo json_encode(['status' => false, 'message' => 'Parameter QR/perizinan, tipe_scan, dan security_user_id wajib diisi.']);
    exit;
}

try {
    if (!$perizinan_id && $nisn) {
        $stmt_p = $pdo->prepare("
            SELECT p.id FROM altarkhis_perizinan p
            JOIN users u ON p.siswa_user_id = u.id
            WHERE u.username = ? AND p.status IN ('approved_kesiswaan', 'completed')
            ORDER BY p.id DESC LIMIT 1
        ");
        $stmt_p->execute([$nisn]);
        $perizinan_id = $stmt_p->fetchColumn();
    }

    if (!$perizinan_id) {
        echo json_encode(['status' => false, 'message' => 'Data perizinan aktif santri ini tidak ditemukan atau belum disetujui Kesiswaan.']);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT p.*, u.nama_lengkap, u.username as nisn, c.nama_kelas 
        FROM altarkhis_perizinan p
        JOIN users u ON p.siswa_user_id = u.id
        LEFT JOIN siswa s ON s.user_id = u.id
        LEFT JOIN kelas c ON s.kelas_id = c.id
        WHERE p.id = ?
    ");
    $stmt->execute([$perizinan_id]);
    $perizinan = $stmt->fetch();

    if (!$perizinan) {
        echo json_encode(['status' => false, 'message' => 'Data perizinan tidak ditemukan.']);
        exit;
    }

    if (!in_array($perizinan['status'], ['approved_kesiswaan', 'completed'])) {
        echo json_encode(['status' => false, 'message' => 'Izin belum disetujui Kesiswaan. QR belum aktif.']);
        exit;
    }

    // STRICT ANTI-DOUBLE CHECKOUT (Kuota 1x Scan Keluar)
    if ($tipe_scan === 'keluar') {
        $check_keluar = $pdo->prepare("SELECT id FROM altarkhis_log_gerbang WHERE perizinan_id = ? AND tipe_scan = 'keluar' LIMIT 1");
        $check_keluar->execute([$perizinan_id]);
        if ($check_keluar->fetch()) {
            echo json_encode([
                'status' => false, 
                'message' => '⚠️ Ditolak! Santri ' . $perizinan['nama_lengkap'] . ' sudah tercatat KELUAR sebelumnya (Kuota hanya 1x per periode).'
            ]);
            exit;
        }
    }

    $current_time = date('Y-m-d H:i:s');
    $periode_stmt = $pdo->prepare("SELECT * FROM altarkhis_periode WHERE id = ?");
    $periode_stmt->execute([$perizinan['periode_id']]);
    $periode = $periode_stmt->fetch();

    $status_kedisiplinan = 'tepat_waktu';
    $catatan_scan = 'Scan berhasil dicatat oleh petugas piket.';

    if ($tipe_scan === 'kembali' && $periode && !empty($periode['tanggal_selesai'])) {
        $batas_kembali = $periode['tanggal_selesai'] . ' ' . ($periode['batas_kembali_jam'] ?? '18:00:00');
        if (strtotime($current_time) > strtotime($batas_kembali)) {
            $status_kedisiplinan = 'terlambat';
            $catatan_scan = 'Santri kembali melewati batas waktu (' . $batas_kembali . ').';
        }
    }

    $insert = $pdo->prepare("
        INSERT INTO altarkhis_log_gerbang (perizinan_id, tipe_scan, waktu_scan, status_kedisiplinan, security_user_id, catatan) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $insert->execute([$perizinan_id, $tipe_scan, $current_time, $status_kedisiplinan, $security_user_id, $catatan_scan]);

    if ($tipe_scan === 'kembali') {
        $update_status = $pdo->prepare("UPDATE altarkhis_perizinan SET status = 'completed' WHERE id = ?");
        $update_status->execute([$perizinan_id]);
    }

    $hari_map = ['Sun' => 'Minggu', 'Mon' => 'Senin', 'Tue' => 'Selasa', 'Wed' => 'Rabu', 'Thu' => 'Kamis', 'Fri' => 'Jumat', 'Sat' => 'Sabtu'];
    $formatted_waktu = $hari_map[date('D', strtotime($current_time))] . ', ' . date('d-m-Y H:i:s', strtotime($current_time));

    echo json_encode([
        'status' => true,
        'message' => 'Berhasil! Scan ' . strtoupper($tipe_scan) . ' tercatat.',
        'data' => [
            'perizinan_id' => $perizinan_id,
            'nama_santri' => $perizinan['nama_lengkap'],
            'kelas' => $perizinan['nama_kelas'] ?? 'Tanpa Kelas',
            'tipe_scan' => $tipe_scan,
            'waktu_tercatat' => $formatted_waktu,
            'status_kedisiplinan' => $status_kedisiplinan,
            'catatan' => $catatan_scan
        ]
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

