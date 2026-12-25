<?php
/**
 * Database Connection & Auto-Migration for Altarkhis
 * Connects to the same database as Raportku (e.g. db_raport)
 * Automatically creates altarkhis_ tables if they don't exist yet.
 */

if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', 'db_raport'); // Database Raportku
}
if (!defined('DB_USER')) {
    define('DB_USER', 'root');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', '');
}

class AltarkhisDB {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            
            // Jalankan auto-migration tabel altarkhis secara idempotent
            $this->runAutoMigrations();

        } catch (\PDOException $e) {
            header('Content-Type: application/json');
            echo json_encode(['status' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]);
            exit;
        }
    }

    private function runAutoMigrations() {
        // 1. Tabel Periode
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS `altarkhis_periode` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `nama_kegiatan` VARCHAR(150) NOT NULL,
                `jenis` ENUM('penjengukan', 'bulanan', 'semester', 'khusus') NOT NULL DEFAULT 'bulanan',
                `tanggal_mulai` DATE NOT NULL,
                `tanggal_selesai` DATE NOT NULL,
                `batas_kembali_jam` TIME NOT NULL DEFAULT '17:00:00',
                `status` ENUM('aktif', 'ditutup') DEFAULT 'aktif',
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 2. Tabel Perizinan
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS `altarkhis_perizinan` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `siswa_user_id` INT NOT NULL,
                `periode_id` INT NOT NULL,
                `penjemput_nama` VARCHAR(100) NOT NULL,
                `penjemput_hubungan` VARCHAR(50) NOT NULL,
                `penjemput_telp` VARCHAR(20) NOT NULL,
                `status` ENUM('pending', 'approved_musyrif', 'approved_kesiswaan', 'rejected', 'completed') DEFAULT 'pending',
                `catatan_penolakan` TEXT NULL,
                `qr_token` VARCHAR(255) UNIQUE NOT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (`periode_id`) REFERENCES `altarkhis_periode`(`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // 3. Tabel Log Gerbang
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS `altarkhis_log_gerbang` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `perizinan_id` INT NOT NULL,
                `tipe_scan` ENUM('keluar', 'kembali') NOT NULL,
                `waktu_scan` DATETIME NOT NULL,
                `status_kedisiplinan` ENUM('tepat_waktu', 'terlambat') DEFAULT 'tepat_waktu',
                `security_user_id` INT NOT NULL,
                `catatan` VARCHAR(255) NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (`perizinan_id`) REFERENCES `altarkhis_perizinan`(`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
        // 4. Tabel Pengaturan Sistem (Geofencing & Koordinat)
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS `altarkhis_settings` (
                `setting_key` VARCHAR(50) PRIMARY KEY,
                `setting_value` VARCHAR(255) NOT NULL,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $defaults = [
            'geofence_enabled' => '0',
            'school_lat'       => '-6.373500',
            'school_lng'       => '106.893500',
            'school_radius'    => '250'
        ];
        $stmt_set = $this->pdo->prepare("INSERT IGNORE INTO `altarkhis_settings` (`setting_key`, `setting_value`) VALUES (?, ?)");
        foreach ($defaults as $k => $v) {
            $stmt_set->execute([$k, $v]);
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance->pdo;
    }
}
