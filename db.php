<?php
/**
 * db.php
 * Koneksi database menggunakan PDO
 */

require_once __DIR__ . '/config.php';

/**
 * Mengembalikan instance PDO (singleton pattern)
 * @return PDO
 */
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST, DB_NAME, DB_CHARSET
        );
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Di production, jangan tampilkan detail error
            die(json_encode(['error' => 'Koneksi database gagal: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

/**
 * Menjalankan query SELECT dan mengembalikan semua baris
 * @param string $sql  Query SQL dengan named placeholder
 * @param array  $params Parameter binding
 * @return array
 */
function db_query(string $sql, array $params = []): array {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Menjalankan query SELECT dan mengembalikan satu baris
 */
function db_row(string $sql, array $params = []): ?array {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Menjalankan query INSERT/UPDATE/DELETE
 * @return int Last insert ID atau jumlah baris yang terpengaruh
 */
function db_execute(string $sql, array $params = []): int {
    $pdo  = db();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    // Kembalikan last insert id jika INSERT, else rowCount
    return (stripos(trim($sql), 'INSERT') === 0)
        ? (int) $pdo->lastInsertId()
        : $stmt->rowCount();
}

/**
 * Jalankan migrasi otomatis yang dibutuhkan (idempotent / aman dijalankan berulang)
 */
function run_auto_migrations(): void {
    static $done = false;
    if ($done) return;
    $done = true;
    $pdo = db();

    // v5: tambah super_admin ke ENUM role &mdash; cek dulu apakah sudah ada
    $col = $pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch();
    if ($col && strpos($col['Type'], 'super_admin') === false) {
        $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('super_admin','admin','wali_kelas','guru','siswa','kepala_sekolah') NOT NULL DEFAULT 'siswa'");
    }

    // v5: buat tabel raport_publikasi jika belum ada
    $pdo->exec("CREATE TABLE IF NOT EXISTS raport_publikasi (
        id              INT AUTO_INCREMENT PRIMARY KEY,
        kelas_id        INT NOT NULL,
        tahun_ajaran_id INT NOT NULL,
        jenis_raport    ENUM('bulanan','sts','semester') NOT NULL,
        bulan           TINYINT DEFAULT NULL,
        is_published    TINYINT(1) NOT NULL DEFAULT 0,
        published_by    INT DEFAULT NULL,
        published_at    DATETIME DEFAULT NULL,
        created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uk_pub (kelas_id, tahun_ajaran_id, jenis_raport, bulan),
        FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
        FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id) ON DELETE CASCADE,
        FOREIGN KEY (published_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // v5: buat akun superadmin default jika belum ada
    $exists = $pdo->query("SELECT COUNT(*) FROM users WHERE username='superadmin' OR role='super_admin'")->fetchColumn();
    if (!$exists) {
        // password = "password" (hash bcrypt)
        $hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
        $pdo->prepare("INSERT INTO users (username,password,nama_lengkap,role,is_active) VALUES (?,?,?,?,1)")
            ->execute(['superadmin', $hash, 'Super Administrator', 'super_admin']);
    }

    // v6: buat tabel jenis_raport jika belum ada
    $pdo->exec("CREATE TABLE IF NOT EXISTS jenis_raport (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        nama        VARCHAR(100) NOT NULL,
        kode        VARCHAR(30)  NOT NULL UNIQUE,
        tipe        ENUM('bulanan','uts','semester') NOT NULL DEFAULT 'bulanan',
        deskripsi   TEXT DEFAULT NULL,
        is_aktif    TINYINT(1) NOT NULL DEFAULT 1,
        urutan      INT NOT NULL DEFAULT 0,
        created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // v6b: tambah kolom judul_cetak dan tipe_basis ke jenis_raport jika belum ada
    $cols_jr = $pdo->query("SHOW COLUMNS FROM jenis_raport")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('judul_cetak', $cols_jr)) {
        $pdo->exec("ALTER TABLE jenis_raport ADD COLUMN judul_cetak VARCHAR(255) DEFAULT NULL AFTER deskripsi");
    }
    if (!in_array('tipe_basis', $cols_jr)) {
        $pdo->exec("ALTER TABLE jenis_raport ADD COLUMN tipe_basis ENUM('bulanan','uts','semester') NOT NULL DEFAULT 'bulanan' AFTER tipe");
    }

    // v7: tambah kolom unit ke tabel kelas (putra/putri/campuran)
    $cols_kelas = $pdo->query("SHOW COLUMNS FROM kelas")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('unit', $cols_kelas)) {
        $pdo->exec("ALTER TABLE kelas ADD COLUMN unit ENUM('putra','putri','campuran') NOT NULL DEFAULT 'campuran' AFTER nama_kelas");
    }

    // v7: tambah kolom kepala sekolah ke sekolah_info jika belum ada
    $cols_si = $pdo->query("SHOW COLUMNS FROM sekolah_info")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('kepala_sekolah', $cols_si)) {
        $pdo->exec("ALTER TABLE sekolah_info ADD COLUMN kepala_sekolah VARCHAR(100) DEFAULT NULL");
    }
    if (!in_array('nip_kepala', $cols_si)) {
        $pdo->exec("ALTER TABLE sekolah_info ADD COLUMN nip_kepala VARCHAR(50) DEFAULT NULL");
    }
    if (!in_array('kepala_sekolah_putri', $cols_si)) {
        $pdo->exec("ALTER TABLE sekolah_info ADD COLUMN kepala_sekolah_putri VARCHAR(100) DEFAULT NULL");
    }
    if (!in_array('nip_kepala_putri', $cols_si)) {
        $pdo->exec("ALTER TABLE sekolah_info ADD COLUMN nip_kepala_putri VARCHAR(50) DEFAULT NULL");
    }

    // v8: tambah kolom unit ke tabel guru (putra/putri/campuran)
    $cols_guru = $pdo->query("SHOW COLUMNS FROM guru")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('unit', $cols_guru)) {
        $pdo->exec("ALTER TABLE guru ADD COLUMN unit ENUM('putra','putri','campuran') NOT NULL DEFAULT 'campuran' AFTER status");
    }

    // v9: tabel untuk menyimpan state kolom aktif (checkbox NH1/NH2/NH3/Tugas)
    // per konteks input nilai bulk — agar konsisten di semua perangkat & user
    $pdo->exec("CREATE TABLE IF NOT EXISTS nilai_kolom_aktif (
        id              INT AUTO_INCREMENT PRIMARY KEY,
        kelas_id        INT NOT NULL,
        mapel_id        INT NOT NULL,
        tahun_ajaran_id INT NOT NULL,
        jenis_raport    ENUM('bulanan','sts','semester') NOT NULL DEFAULT 'bulanan',
        bulan           TINYINT DEFAULT NULL,
        aktif_nh1       TINYINT(1) NOT NULL DEFAULT 1,
        aktif_nh2       TINYINT(1) NOT NULL DEFAULT 1,
        aktif_nh3       TINYINT(1) NOT NULL DEFAULT 1,
        aktif_tugas     TINYINT(1) NOT NULL DEFAULT 1,
        updated_by      INT DEFAULT NULL,
        updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uk_nka (kelas_id, mapel_id, tahun_ajaran_id, jenis_raport, bulan),
        FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
        FOREIGN KEY (mapel_id) REFERENCES mapel(id) ON DELETE CASCADE,
        FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id) ON DELETE CASCADE,
        FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // v10: pastikan setiap kepala_sekolah punya guru record (untuk penyimpanan unit)
    // Unit default = 'putra'. Super admin perlu edit akun kepsek putri untuk mengubahnya.
    $pdo->exec("INSERT IGNORE INTO guru (user_id, unit, status)
        SELECT u.id, 'putra', 'guru'
        FROM users u
        LEFT JOIN guru g ON g.user_id = u.id
        WHERE u.role = 'kepala_sekolah' AND g.id IS NULL");

    // v11: tambah kolom nilai_kumulatif ke tabel nilai (untuk jenis ASTS)
    // Kolom ini menyimpan nilai kumulatif (rata-rata semester berjalan) di samping nilai ASTS
    $cols_nilai = $pdo->query("SHOW COLUMNS FROM nilai")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('nilai_kumulatif', $cols_nilai)) {
        $pdo->exec("ALTER TABLE nilai ADD COLUMN nilai_kumulatif DECIMAL(5,2) DEFAULT 0 AFTER nilai_sts");
    }

    // v12: tambah UNIQUE KEY pada guru.user_id agar ON DUPLICATE KEY UPDATE bisa bekerja
    // dan pastikan setiap user role 'admin' punya guru record (untuk penyimpanan unit)
    $idxs_guru = array_column($pdo->query("SHOW INDEX FROM guru")->fetchAll(PDO::FETCH_ASSOC), 'Key_name');
    if (!in_array('uq_guru_user_id', $idxs_guru)) {
        // Hapus duplikat dulu (pertahankan id terkecil per user_id)
        $pdo->exec("DELETE g1 FROM guru g1
            INNER JOIN guru g2 ON g2.user_id = g1.user_id AND g2.id < g1.id");
        $pdo->exec("ALTER TABLE guru ADD UNIQUE KEY uq_guru_user_id (user_id)");
    }
    // Pastikan setiap admin punya row guru dengan unit default 'putra'
    $pdo->exec("INSERT IGNORE INTO guru (user_id, unit, status)
        SELECT u.id, 'putra', 'guru'
        FROM users u
        LEFT JOIN guru g ON g.user_id = u.id
        WHERE u.role = 'admin' AND g.id IS NULL");


    // v13: tabel kokurikuler_mapel, kokurikuler, ekstrakurikuler
    // Dibungkus try-catch agar tidak mematikan halaman jika tabel sudah ada / FK issue
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS kokurikuler_mapel (
            id              INT AUTO_INCREMENT PRIMARY KEY,
            siswa_user_id   INT NOT NULL,
            kelas_id        INT NOT NULL,
            tahun_ajaran_id INT NOT NULL,
            kewargaan       DECIMAL(5,2) DEFAULT NULL,
            argumentasi     DECIMAL(5,2) DEFAULT NULL,
            tanggung_jawab  DECIMAL(5,2) DEFAULT NULL,
            menulis         DECIMAL(5,2) DEFAULT NULL,
            nilai_akhir     DECIMAL(5,2) DEFAULT NULL,
            predikat        VARCHAR(20) DEFAULT NULL,
            updated_by      INT DEFAULT NULL,
            updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uk_kokm (siswa_user_id, kelas_id, tahun_ajaran_id),
            FOREIGN KEY (siswa_user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
            FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id) ON DELETE CASCADE,
            FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (\Throwable $e) { error_log('Migration v13 kokurikuler_mapel: '.$e->getMessage()); }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS kokurikuler (
            id              INT AUTO_INCREMENT PRIMARY KEY,
            siswa_user_id   INT NOT NULL,
            kelas_id        INT NOT NULL,
            tahun_ajaran_id INT NOT NULL,
            prestasi_1      VARCHAR(255) DEFAULT NULL,
            ket_1           TEXT DEFAULT NULL,
            prestasi_2      VARCHAR(255) DEFAULT NULL,
            ket_2           TEXT DEFAULT NULL,
            prestasi_3      VARCHAR(255) DEFAULT NULL,
            ket_3           TEXT DEFAULT NULL,
            prestasi_4      VARCHAR(255) DEFAULT NULL,
            ket_4           TEXT DEFAULT NULL,
            prestasi_5      VARCHAR(255) DEFAULT NULL,
            ket_5           TEXT DEFAULT NULL,
            catatan_wali    TEXT DEFAULT NULL,
            sikap_spiritual ENUM('SANGAT BAIK','BAIK','CUKUP','KURANG') DEFAULT NULL,
            sikap_sosial    ENUM('SANGAT BAIK','BAIK','CUKUP','KURANG') DEFAULT NULL,
            updated_by      INT DEFAULT NULL,
            updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uk_kok (siswa_user_id, kelas_id, tahun_ajaran_id),
            FOREIGN KEY (siswa_user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
            FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id) ON DELETE CASCADE,
            FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (\Throwable $e) { error_log('Migration v13 kokurikuler: '.$e->getMessage()); }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS ekstrakurikuler (
            id              INT AUTO_INCREMENT PRIMARY KEY,
            siswa_user_id   INT NOT NULL,
            kelas_id        INT NOT NULL,
            tahun_ajaran_id INT NOT NULL,
            eskul_wajib       VARCHAR(150) DEFAULT NULL,
            nilai_wajib       DECIMAL(5,2) DEFAULT NULL,
            predikat_wajib    VARCHAR(20)  DEFAULT NULL,
            deskripsi_wajib   TEXT DEFAULT NULL,
            eskul_pilihan     VARCHAR(150) DEFAULT NULL,
            nilai_pilihan     DECIMAL(5,2) DEFAULT NULL,
            predikat_pilihan  VARCHAR(20)  DEFAULT NULL,
            deskripsi_pilihan TEXT DEFAULT NULL,
            eskul_tambahan    VARCHAR(150) DEFAULT NULL,
            nilai_tambahan    DECIMAL(5,2) DEFAULT NULL,
            predikat_tambahan VARCHAR(20)  DEFAULT NULL,
            deskripsi_tambahan TEXT DEFAULT NULL,
            updated_by      INT DEFAULT NULL,
            updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uk_esk (siswa_user_id, kelas_id, tahun_ajaran_id),
            FOREIGN KEY (siswa_user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
            FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id) ON DELETE CASCADE,
            FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (\Throwable $e) { error_log('Migration v13 ekstrakurikuler: '.$e->getMessage()); }

    // v14: tambah kolom is_semester ke mapel
    try {
        $cols_mapel = $pdo->query("SHOW COLUMNS FROM mapel")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('is_semester', $cols_mapel)) {
            $pdo->exec("ALTER TABLE mapel ADD COLUMN is_semester TINYINT(1) NOT NULL DEFAULT 0
                COMMENT 'Jika 1: mapel hanya tampil di jenis semester, tersembunyi di bulanan/ASTS'
                AFTER urutan");
        }
    } catch (\Throwable $e) { error_log('Migration v14 is_semester: '.$e->getMessage()); }

    // v14: pastikan guru koordinator punya row di tabel guru
    try {
        $pdo->exec("INSERT IGNORE INTO guru (user_id, unit, status)
            SELECT u.id, 'campuran', 'koordinator'
            FROM users u
            INNER JOIN guru g2 ON g2.user_id = u.id AND g2.status = 'koordinator'
            LEFT JOIN guru g ON g.user_id = u.id
            WHERE u.role = 'guru' AND g.id IS NULL");
    } catch (\Throwable $e) { error_log('Migration v14 koordinator seed: '.$e->getMessage()); }

    // v15: tabel master nama ekstrakurikuler
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS eskul_jenis (
            id          INT AUTO_INCREMENT PRIMARY KEY,
            nama        VARCHAR(150) NOT NULL,
            tipe        ENUM('wajib','pilihan','tambahan') NOT NULL DEFAULT 'pilihan',
            unit        ENUM('putra','putri','campuran') NOT NULL DEFAULT 'campuran',
            deskripsi   TEXT DEFAULT NULL,
            urutan      TINYINT UNSIGNED NOT NULL DEFAULT 0,
            is_aktif    TINYINT(1) NOT NULL DEFAULT 1,
            created_by  INT DEFAULT NULL,
            created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (\Throwable $e) { error_log('Migration v15 eskul_jenis: '.$e->getMessage()); }

    // v15: seed data eskul default jika tabel masih kosong
    try {
        $cnt_eskul = (int)$pdo->query('SELECT COUNT(*) FROM eskul_jenis')->fetchColumn();
        if ($cnt_eskul === 0) {
            $pdo->exec("INSERT INTO eskul_jenis (nama, tipe, unit, urutan) VALUES
                ('Pramuka',         'wajib',    'campuran', 1),
                ('Muhadhoroh',      'pilihan',  'campuran', 1),
                ('Olahraga',        'pilihan',  'campuran', 2),
                ('Tahfidz',         'pilihan',  'campuran', 3),
                ('Seni Kaligrafi',  'tambahan', 'campuran', 1)");
        }
    } catch (\Throwable $e) { error_log('Migration v15 eskul_jenis seed: '.$e->getMessage()); }

    // v16: tambah kolom nama_arab dan merged_from ke mapel
    // nama_arab  : nama Arab/Latin alternatif untuk ditampilkan di rapor diniyah
    // merged_from: JSON array mapel_id sumber yang nilai-nya dirata-rata menjadi nilai mapel ini
    try {
        $cols_mapel2 = $pdo->query("SHOW COLUMNS FROM mapel")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('nama_arab', $cols_mapel2)) {
            $pdo->exec("ALTER TABLE mapel ADD COLUMN nama_arab VARCHAR(255) DEFAULT NULL
                COMMENT 'Nama Arab/Latin alternatif untuk ditampilkan di rapor diniyah'
                AFTER nama_mapel");
        }
        if (!in_array('merged_from', $cols_mapel2)) {
            $pdo->exec("ALTER TABLE mapel ADD COLUMN merged_from TEXT DEFAULT NULL
                COMMENT 'JSON array of mapel_id: nilai mapel ini = rata-rata nilai mapel sumber'
                AFTER is_semester");
        }
    } catch (\Throwable $e) { error_log('Migration v16 nama_arab/merged_from: '.$e->getMessage()); }

    // v17: tambah kolom halaman_sem ke mapel
    // halaman_sem: menentukan mapel is_semester=1 tampil di halaman 2a, 2b, atau keduanya
    //   'both' = default — tampil di kedua halaman (2a dan 2b)
    //   '2b'   = hanya halaman Diniyah (tambahan eksklusif 2b)
    //   '2a'   = hanya halaman Akademik
    try {
        $cols_mapel3 = $pdo->query("SHOW COLUMNS FROM mapel")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('halaman_sem', $cols_mapel3)) {
            $pdo->exec("ALTER TABLE mapel ADD COLUMN halaman_sem ENUM('2a','2b','both') NOT NULL DEFAULT 'both'
                COMMENT 'Mapel is_semester=1: halaman rapor semester yang menampilkan mapel ini (2a/2b/both)'
                AFTER is_semester");
        } else {
            // Pastikan DEFAULT sudah 'both' (bisa berbeda jika kolom dibuat versi lama)
            $pdo->exec("ALTER TABLE mapel MODIFY COLUMN halaman_sem ENUM('2a','2b','both') NOT NULL DEFAULT 'both'
                COMMENT 'Mapel is_semester=1: halaman rapor semester yang menampilkan mapel ini (2a/2b/both)'");
            // Jangan overwrite halaman_sem='2b' — nilai itu adalah pilihan user yang valid.
        }
    } catch (\Throwable $e) { error_log('Migration v17 halaman_sem: '.$e->getMessage()); }

    // v18: tambah kolom catatan_kokurikuler ke kokurikuler
    // Dipakai untuk narasi C. Kokurikuler di halaman 3 rapor semester
    try {
        $cols_kok = $pdo->query("SHOW COLUMNS FROM kokurikuler")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('catatan_kokurikuler', $cols_kok)) {
            $pdo->exec("ALTER TABLE kokurikuler ADD COLUMN catatan_kokurikuler TEXT DEFAULT NULL
                COMMENT 'Narasi C. Kokurikuler di halaman 3 rapor semester'
                AFTER catatan_wali");
        }
    } catch (\Throwable $e) { error_log('Migration v18 catatan_kokurikuler: '.$e->getMessage()); }

    // v19: tambah kolom deskripsi_sikap ke sekolah_info (JSON)
    try {
        $cols_si2 = $pdo->query("SHOW COLUMNS FROM sekolah_info")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('deskripsi_sikap', $cols_si2)) {
            $pdo->exec("ALTER TABLE sekolah_info ADD COLUMN deskripsi_sikap JSON DEFAULT NULL
                COMMENT 'Deskripsi predikat sikap spiritual & sosial, format JSON'");
        }
    } catch (\Throwable $e) { error_log('Migration v19 deskripsi_sikap: '.$e->getMessage()); }

    // v20: tambah kolom deskripsi_sikap_aktif ke sekolah_info
    try {
        $cols_si3 = $pdo->query("SHOW COLUMNS FROM sekolah_info")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('deskripsi_sikap_aktif', $cols_si3)) {
            $pdo->exec("ALTER TABLE sekolah_info ADD COLUMN deskripsi_sikap_aktif TINYINT(1) NOT NULL DEFAULT 1
                COMMENT '1=aktif tampil di rapor & form input, 0=nonaktif' AFTER deskripsi_sikap");
        }
    } catch (\Throwable $e) { error_log('Migration v20 deskripsi_sikap_aktif: '.$e->getMessage()); }

    // v21: perluas ENUM kelompok di tabel mapel agar mencakup 'A (Wajib)'
    // Sebelumnya hanya: 'A','B','C','C Pilihan','D','Muatan Lokal'
    // MySQL diam-diam menyimpan '' jika nilai tidak ada di ENUM
    try {
        $col_kg = $pdo->query("SHOW COLUMNS FROM mapel LIKE 'kelompok'")->fetch();
        if ($col_kg && strpos($col_kg['Type'], 'A (Wajib)') === false) {
            $pdo->exec("ALTER TABLE mapel MODIFY COLUMN kelompok
                ENUM('A','A (Wajib)','B','C','C Pilihan','D','Muatan Lokal') DEFAULT 'A'
                COMMENT 'Kelompok mapel'");
        }
    } catch (\Throwable $e) { error_log('Migration v21 kelompok enum: '.$e->getMessage()); }

    // v22: Rapor Term — tambah nilai 'term' ke ENUM jenis_raport di tabel nilai
    try {
        $col_jr_nilai = $pdo->query("SHOW COLUMNS FROM nilai LIKE 'jenis_raport'")->fetch();
        if ($col_jr_nilai && strpos($col_jr_nilai['Type'], "'term'") === false) {
            $pdo->exec("ALTER TABLE nilai MODIFY COLUMN jenis_raport
                ENUM('bulanan','sts','semester','term') NOT NULL DEFAULT 'bulanan'");
        }
    } catch (\Throwable $e) { error_log('Migration v22 nilai jenis_raport term: '.$e->getMessage()); }

    // v22: tambah nilai 'term' ke ENUM raport_publikasi jika belum ada
    try {
        $col_pub = $pdo->query("SHOW COLUMNS FROM raport_publikasi LIKE 'jenis_raport'")->fetch();
        if ($col_pub && strpos($col_pub['Type'], "'term'") === false) {
            $pdo->exec("ALTER TABLE raport_publikasi MODIFY COLUMN jenis_raport
                ENUM('bulanan','sts','semester','term') NOT NULL");
        }
    } catch (\Throwable $e) { error_log('Migration v22 pub jenis_raport term: '.$e->getMessage()); }

    // v22: tambah nilai 'term' ke ENUM nilai_deskripsi jika belum ada
    try {
        $col_nd = $pdo->query("SHOW COLUMNS FROM nilai_deskripsi LIKE 'jenis_raport'")->fetch();
        if ($col_nd && strpos($col_nd['Type'], "'term'") === false) {
            $pdo->exec("ALTER TABLE nilai_deskripsi MODIFY COLUMN jenis_raport
                ENUM('bulanan','sts','semester','term') NOT NULL DEFAULT 'bulanan'");
        }
    } catch (\Throwable $e) { error_log('Migration v22 nilai_deskripsi term: '.$e->getMessage()); }

    // v22: tambah nilai 'term' ke ENUM nilai_kolom_aktif jika belum ada
    try {
        $col_nka = $pdo->query("SHOW COLUMNS FROM nilai_kolom_aktif LIKE 'jenis_raport'")->fetch();
        if ($col_nka && strpos($col_nka['Type'], "'term'") === false) {
            $pdo->exec("ALTER TABLE nilai_kolom_aktif MODIFY COLUMN jenis_raport
                ENUM('bulanan','sts','semester','term') NOT NULL DEFAULT 'bulanan'");
        }
    } catch (\Throwable $e) { error_log('Migration v22 nilai_kolom_aktif term: '.$e->getMessage()); }

    // v22: perluas ENUM kelompok di mapel untuk mencakup 'Diniyah', 'National', 'Pearson' (Term report)
    try {
        $col_kg2 = $pdo->query("SHOW COLUMNS FROM mapel LIKE 'kelompok'")->fetch();
        if ($col_kg2 && strpos($col_kg2['Type'], "'Diniyah'") === false) {
            $pdo->exec("ALTER TABLE mapel MODIFY COLUMN kelompok
                ENUM('A','A (Wajib)','B','C','C Pilihan','D','Muatan Lokal','Diniyah','National','Pearson')
                DEFAULT 'A' COMMENT 'Kelompok mapel'");
        }
    } catch (\Throwable $e) { error_log('Migration v22 kelompok Diniyah/Pearson: '.$e->getMessage()); }

    // v22: tabel raport_term — data pendukung term report (wasathiyah, conduct, comments)
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS raport_term (
            id                  INT AUTO_INCREMENT PRIMARY KEY,
            siswa_user_id       INT NOT NULL,
            kelas_id            INT NOT NULL,
            tahun_ajaran_id     INT NOT NULL,
            term                TINYINT NOT NULL DEFAULT 1,
            w_tawazuth          TINYINT(1) DEFAULT NULL,
            w_tawazun           TINYINT(1) DEFAULT NULL,
            w_itidal            TINYINT(1) DEFAULT NULL,
            w_tasamuh           TINYINT(1) DEFAULT NULL,
            w_musawah           TINYINT(1) DEFAULT NULL,
            w_syura             TINYINT(1) DEFAULT NULL,
            w_ishlah            TINYINT(1) DEFAULT NULL,
            w_aulawiyah         TINYINT(1) DEFAULT NULL,
            w_tathawwur         TINYINT(1) DEFAULT NULL,
            w_tahadhdur         TINYINT(1) DEFAULT NULL,
            pc_academic_effort  TINYINT DEFAULT NULL,
            pc_participation    TINYINT DEFAULT NULL,
            pc_respect          TINYINT DEFAULT NULL,
            pc_cleanliness      TINYINT DEFAULT NULL,
            pc_social_skill     TINYINT DEFAULT NULL,
            att_days_absent     INT DEFAULT 0,
            att_days_present    INT DEFAULT 0,
            att_total_days      INT DEFAULT 0,
            catatan_wali        TEXT DEFAULT NULL,
            catatan_boarding    TEXT DEFAULT NULL,
            updated_by          INT DEFAULT NULL,
            updated_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uk_rt (siswa_user_id, kelas_id, tahun_ajaran_id, term),
            FOREIGN KEY (siswa_user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
            FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id) ON DELETE CASCADE,
            FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (\Throwable $e) { error_log('Migration v22 raport_term: '.$e->getMessage()); }

    // v23: tabel nilai — tambah kolom nilai_t5..nilai_t10 + competency untuk jenis term (10 slot assignment)
    try {
        $cols_nilai = array_column($pdo->query("SHOW COLUMNS FROM nilai")->fetchAll(PDO::FETCH_ASSOC), 'Field');
        foreach (['nilai_t5','nilai_t6','nilai_t7','nilai_t8','nilai_t9','nilai_t10'] as $col) {
            if (!in_array($col, $cols_nilai)) {
                $pdo->exec("ALTER TABLE nilai ADD COLUMN $col DECIMAL(5,2) DEFAULT NULL AFTER nilai_sas");
            }
        }
        if (!in_array('competency', $cols_nilai)) {
            $pdo->exec("ALTER TABLE nilai ADD COLUMN competency TEXT DEFAULT NULL AFTER nilai_t10");
        }
    } catch (\Throwable $e) { error_log('Migration v23 nilai term columns: '.$e->getMessage()); }

    // v24: perbaiki urutan mapel Term (Diniyah/National/Pearson) berdasarkan nama
    // AMAN: hanya update kolom `urutan` mapel yang sudah punya kelompok Term — tidak mengubah mapel reguler
    try {
        $term_urutan = [
            // Diniyah: urutan 1-6
            'Tawheed'           => ['kelompok'=>'Diniyah',  'urutan'=>1],
            'Fiqh'              => ['kelompok'=>'Diniyah',  'urutan'=>2],
            'Fiqih'             => ['kelompok'=>'Diniyah',  'urutan'=>2],
            'Manners and Morals'=> ['kelompok'=>'Diniyah',  'urutan'=>3],
            'Manners'           => ['kelompok'=>'Diniyah',  'urutan'=>3],
            'Tafseer'           => ['kelompok'=>'Diniyah',  'urutan'=>4],
            'Tafsir'            => ['kelompok'=>'Diniyah',  'urutan'=>4],
            'Hadith'            => ['kelompok'=>'Diniyah',  'urutan'=>5],
            'Hadits'            => ['kelompok'=>'Diniyah',  'urutan'=>5],
            'Hadis'             => ['kelompok'=>'Diniyah',  'urutan'=>5],
            'Arabic'            => ['kelompok'=>'Diniyah',  'urutan'=>6],
            // National: urutan 1
            'Indonesian'        => ['kelompok'=>'National', 'urutan'=>1],
            'Bahasa Indonesia'  => ['kelompok'=>'National', 'urutan'=>1],
            // Pearson: urutan 1-5
            'English Language'  => ['kelompok'=>'Pearson',  'urutan'=>1],
            'English'           => ['kelompok'=>'Pearson',  'urutan'=>1],
            'Mathematics'       => ['kelompok'=>'Pearson',  'urutan'=>2],
            'Math'              => ['kelompok'=>'Pearson',  'urutan'=>2],
            'Physics'           => ['kelompok'=>'Pearson',  'urutan'=>3],
            'Biology'           => ['kelompok'=>'Pearson',  'urutan'=>4],
            'Chemistry'         => ['kelompok'=>'Pearson',  'urutan'=>5],
        ];
        foreach ($term_urutan as $nama => $cfg) {
            $stmt = $pdo->prepare(
                "UPDATE mapel SET urutan=:u
                 WHERE kelompok=:kg AND LOWER(TRIM(nama_mapel)) LIKE LOWER(:nm)"
            );
            $stmt->execute([':u'=>$cfg['urutan'], ':kg'=>$cfg['kelompok'], ':nm'=>'%'.$nama.'%']);
        }
    } catch (\Throwable $e) { error_log('Migration v24 term urutan: '.$e->getMessage()); }

    // v25: tambah kolom w_*_desc TEXT di raport_term untuk deskripsi wasathiyah per siswa
    try {
        $rt_cols = array_column($pdo->query("SHOW COLUMNS FROM raport_term")->fetchAll(PDO::FETCH_ASSOC), 'Field');
        $wdesc_cols = ['w_tawazuth_desc','w_tawazun_desc','w_itidal_desc','w_tasamuh_desc',
                       'w_musawah_desc','w_syura_desc','w_ishlah_desc','w_aulawiyah_desc',
                       'w_tathawwur_desc','w_tahadhdur_desc'];
        foreach ($wdesc_cols as $col) {
            if (!in_array($col, $rt_cols)) {
                $pdo->exec("ALTER TABLE raport_term ADD COLUMN `$col` TEXT DEFAULT NULL");
            }
        }
    } catch (\Throwable $e) { error_log('Migration v25 raport_term w_desc: '.$e->getMessage()); }

    // v26: tambah kolom pc_*_desc TEXT di raport_term untuk deskripsi performance & conduct per siswa
    try {
        $rt_cols = array_column($pdo->query("SHOW COLUMNS FROM raport_term")->fetchAll(PDO::FETCH_ASSOC), 'Field');
        $pcdesc_cols = ['pc_academic_effort_desc','pc_participation_desc','pc_respect_desc','pc_cleanliness_desc','pc_social_skill_desc'];
        foreach ($pcdesc_cols as $col) {
            if (!in_array($col, $rt_cols)) {
                $pdo->exec("ALTER TABLE raport_term ADD COLUMN `$col` TEXT DEFAULT NULL");
            }
        }
    } catch (\Throwable $e) { error_log('Migration v26 raport_term pc_desc: '.$e->getMessage()); }

    // v27: tambah role 'wali_asrama' ke users.role dan kolom wali_asrama_id ke kelas
    try {
        $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('admin','wali_kelas','guru','siswa','kepala_sekolah','super_admin','wali_asrama') NOT NULL DEFAULT 'siswa'");
    } catch (\Throwable $e) { error_log('Migration v27 users.role: '.$e->getMessage()); }

    try {
        $kelas_cols = array_column($pdo->query("SHOW COLUMNS FROM kelas")->fetchAll(PDO::FETCH_ASSOC), 'Field');
        if (!in_array('wali_asrama_id', $kelas_cols)) {
            $pdo->exec("ALTER TABLE kelas ADD COLUMN wali_asrama_id INT DEFAULT NULL AFTER wali_kelas_id");
        }
    } catch (\Throwable $e) { error_log('Migration v27 kelas.wali_asrama_id: '.$e->getMessage()); }

    // v6: seed data awal jenis_raport jika masih kosong
    $cnt = (int)$pdo->query('SELECT COUNT(*) FROM jenis_raport')->fetchColumn();
    if ($cnt === 0) {
        $pdo->exec("INSERT INTO jenis_raport (nama, kode, tipe, deskripsi, urutan) VALUES
            ('Raport Bulanan Diniyah',  'bulanan_diniyah',  'bulanan',  'Raport bulanan untuk program Diniyah',  1),
            ('Raport Bulanan Global',   'bulanan_global',   'bulanan',  'Raport bulanan untuk program Global',   2),
            ('Raport Bulanan Regular',  'bulanan_regular',  'bulanan',  'Raport bulanan untuk program Regular',  3),
            ('Raport UTS Diniyah',      'uts_diniyah',      'uts',      'Raport UTS untuk program Diniyah',      4),
            ('Raport UTS Global',       'uts_global',       'uts',      'Raport UTS untuk program Global',       5),
            ('Raport UTS Regular',      'uts_regular',      'uts',      'Raport UTS untuk program Regular',      6),
            ('Raport Semester Diniyah', 'semester_diniyah', 'semester', 'Raport semester untuk program Diniyah', 7),
            ('Raport Semester Global',  'semester_global',  'semester', 'Raport semester untuk program Global',  8),
            ('Raport Semester Regular', 'semester_regular', 'semester', 'Raport semester untuk program Regular', 9)");
    }
}

/**
 * Tentukan filter unit kelas untuk user yang sedang login.
 *
 * Mengembalikan array dengan dua kunci:
 *   'sql'    — cuplikan SQL WHERE untuk ditambahkan ke query kelas,
 *              mis. "AND k.unit = 'putri'"
 *              atau "" (string kosong) jika tidak ada filter.
 *   'units'  — array nilai unit yang boleh diakses, mis. ['putri']
 *              atau [] jika akses penuh (tidak perlu filter).
 *
 * Aturan:
 *   super_admin                           → akses semua, tidak ada filter
 *   semua role dengan unit putra          → hanya kelas putra
 *   semua role dengan unit putri          → hanya kelas putri
 *   semua role dengan unit campuran       → disamakan putra (pengaman)
 *
 * Parameter $alias = alias tabel kelas di query, default 'k'.
 */
function get_user_unit_filter(array $user, string $alias = 'k'): array {
    $role = $user['role'] ?? 'siswa';

    // super_admin: bebas penuh (akses semua unit)
    if ($role === 'super_admin') {
        return ['sql' => '', 'units' => []];
    }

    // wali_kelas: bebas dari filter unit — kelas sudah dikunci by kelas_id (wali_kelas_id)
    // sehingga tidak perlu batasan unit tambahan
    if ($role === 'wali_kelas') {
        return ['sql' => '', 'units' => []];
    }

    // Ambil unit dari tabel guru
    $guru_row  = db_row('SELECT unit FROM guru WHERE user_id = :uid', [':uid' => $user['id']]);
    $user_unit = $guru_row['unit'] ?? null;

    // Jika unit tidak diketahui / campuran → default putra (pengaman)
    if (!$user_unit || $user_unit === 'campuran') {
        $user_unit = 'putra';
    }

    // unit putra → kelas putra saja
    if ($user_unit === 'putra') {
        return [
            'sql'   => "AND {$alias}.unit = 'putra'",
            'units' => ['putra'],
        ];
    }

    // unit putri → kelas putri saja
    return [
        'sql'   => "AND {$alias}.unit = 'putri'",
        'units' => ['putri'],
    ];
}

/**
 * Ambil info sekolah (singleton, dari tabel sekolah_info)
 */
function sekolah_info(): array {
    static $info = null;
    if ($info === null) {
        $info = db_row('SELECT * FROM sekolah_info ORDER BY id LIMIT 1') ?? [];
        // Defaults
        $info += [
            'nama_yayasan'   => '',
            'nama_sekolah'   => 'NAMA SEKOLAH',
            'alamat'         => '',
            'telp'           => '',
            'website'        => '',
            'email'          => '',
            'npsn'           => '',
            'kota'           => '',
            'logo'           => null,
            'kriteria_a_min' => 92,
            'kriteria_b_min' => 83,
            'kriteria_c_min' => 76,
        ];
        // Decode deskripsi_sikap JSON, fallback ke default hardcoded
        $default_desk = [
            'spiritual' => [
                'SANGAT BAIK' => 'Selalu melaksanakan ibadah dengan tertib, disiplin, dan penuh kekhusyu\'an. Sangat aktif dalam kegiatan keagamaan, mampu menjadi teladan bagi teman-temannya dalam kehidupan beragama.',
                'BAIK'        => 'Sudah konsisten melaksanakan ibadah dengan tertib dan disiplin. Aktif dalam kegiatan keagamaan dan menunjukkan sikap yang baik dalam kehidupan beragama sehari-hari.',
                'CUKUP'       => 'Cukup konsisten dalam melaksanakan ibadah. Ikut serta dalam kegiatan keagamaan, meskipun kadang perlu dorongan dari guru atau pembimbing.',
                'KURANG'      => 'Belum konsisten dalam melaksanakan ibadah. Perlu bimbingan dan motivasi lebih lanjut untuk meningkatkan kesadaran beribadah dan partisipasi dalam kegiatan keagamaan.',
            ],
            'sosial' => [
                'SANGAT BAIK' => 'Sangat disiplin, jujur, dan bertanggung jawab dalam setiap situasi. Memiliki kepedulian sosial yang tinggi, aktif berkontribusi untuk lingkungan sekitar, dan menjadi contoh yang baik bagi teman-temannya.',
                'BAIK'        => 'Sudah menunjukkan sikap disiplin, jujur, dan tanggung jawab dengan baik. Peduli terhadap sesama dan aktif berkontribusi dalam kegiatan sosial di lingkungan sekolah.',
                'CUKUP'       => 'Sudah mulai menunjukkan sikap disiplin dan tanggung jawab, meskipun masih perlu ditingkatkan. Cukup peduli terhadap sesama dan terkadang ikut serta dalam kegiatan sosial.',
                'KURANG'      => 'Perlu peningkatan dalam hal disiplin, kejujuran, dan tanggung jawab. Kurang menunjukkan kepedulian terhadap sesama dan perlu lebih aktif dalam kegiatan sosial di lingkungan sekolah.',
            ],
        ];
        $decoded = !empty($info['deskripsi_sikap']) ? json_decode($info['deskripsi_sikap'], true) : null;
        $info['deskripsi_sikap_arr']   = is_array($decoded) ? array_replace_recursive($default_desk, $decoded) : $default_desk;
        $info['deskripsi_sikap_aktif'] = isset($info['deskripsi_sikap_aktif']) ? (bool)(int)$info['deskripsi_sikap_aktif'] : true;
    }
    return $info;
}
