<?php
/**
 * API: Get Student Profile & Dynamic QR Data
 * Reads student & class data from Raportku database (read-only) safely.
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

$pdo = AltarkhisDB::getInstance();

// Contoh parameter GET: nisn atau user_id
$user_id = $_GET['user_id'] ?? null;
$nisn = $_GET['nisn'] ?? null;

if (!$user_id && !$nisn) {
    echo json_encode(['status' => false, 'message' => 'Parameter user_id atau nisn wajib disertakan.']);
    exit;
}

try {
    // Query membaca data siswa & kelas dari tabel bawaan Raportku secara aman (read-only)
    if ($user_id) {
        $stmt = $pdo->prepare("
            SELECT s.*, c.nama_kelas, u.nama_lengkap, u.username as nisn 
            FROM siswa s 
            JOIN users u ON s.user_id = u.id 
            LEFT JOIN kelas c ON s.kelas_id = c.id 
            WHERE s.user_id = ?
        ");
        $stmt->execute([$user_id]);
    } else {
        $stmt = $pdo->prepare("
            SELECT s.*, c.nama_kelas, u.nama_lengkap, u.username as nisn 
            FROM siswa s 
            JOIN users u ON s.user_id = u.id 
            LEFT JOIN kelas c ON s.kelas_id = c.id 
            WHERE u.username = ?
        ");
        $stmt->execute([$nisn]);
    }

    $student = $stmt->fetch();

    if (!$student) {
        echo json_encode(['status' => false, 'message' => 'Data siswa tidak ditemukan di database Raportku.']);
        exit;
    }

    // Generate Dynamic QR Token (Menyertakan NISN, Nama, Kelas, dan Hash waktu untuk keamanan)
    $timestamp = time();
    $raw_string = $student['nisn'] . '|' . $student['nama_lengkap'] . '|' . ($student['nama_kelas'] ?? 'Tanpa Kelas') . '|' . $timestamp;
    $qr_token = hash_hmac('sha256', $raw_string, 'altarkhis_ihbs_secret_key');

    echo json_encode([
        'status' => true,
        'data' => [
            'user_id' => $student['user_id'] ?? $student['id'],
            'nisn' => $student['nisn'],
            'nama_lengkap' => $student['nama_lengkap'],
            'kelas' => $student['nama_kelas'] ?? 'Belum ada kelas',
            'qr_token' => $qr_token,
            'qr_payload' => [
                'nisn' => $student['nisn'],
                'nama' => $student['nama_lengkap'],
                'kelas' => $student['nama_kelas'] ?? 'Belum ada kelas',
                'generated_at' => date('Y-m-d H:i:s', $timestamp)
            ]
        ]
    ]);

} catch (Exception $e) {
    echo json_encode(['status' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
