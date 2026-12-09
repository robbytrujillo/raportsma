<?php
/**
 * pages/ekstrakurikuler/bulk.php
 * Leger Nilai Ekstrakurikuler
 *
 * Hak akses:
 *   - admin/super_admin : bisa input semua kelas
 *   - guru + status=koordinator : bisa input kelas yang diajarnya
 *   - wali_kelas : READ-ONLY (hanya lihat nilai siswa kelasnya)
 *   - guru biasa (non-koordinator) : TIDAK BISA AKSES
 */
require_once __DIR__ . '/../../auth.php';
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../excel.php';

// Semua guru, wali_kelas, admin boleh masuk — guru biasa non-koordinator ditolak di bawah
require_role(['admin','super_admin','guru','wali_kelas']);

$user        = current_user();
$role        = $user['role'];
$guru_detail = db_row('SELECT * FROM guru WHERE user_id=:uid', [':uid'=>$user['id']]);
$guru_status = $guru_detail['status'] ?? 'guru';

// ── Penjaga akses: guru biasa (bukan koordinator, bukan wali_kelas) → tolak ──
if ($role === 'guru' && $guru_status !== 'koordinator') {
    flash('error', 'Akses ditolak. Hanya Koordinator Ekstrakurikuler yang dapat mengelola nilai ekstrakurikuler.');
    header('Location: /dashboard'); exit;
}

// Mode: apakah user boleh input atau hanya lihat?
// wali_kelas = READ-ONLY, koordinator + admin = bisa input
$can_edit = in_array($role, ['admin','super_admin'])
    || ($role === 'guru' && $guru_status === 'koordinator');
$is_readonly = !$can_edit; // wali_kelas

$_unit_f   = get_user_unit_filter($user);
$_unit_sql = $_unit_f['sql'];

$ta_aktif = db_row('SELECT * FROM tahun_ajaran WHERE is_aktif = 1 LIMIT 1');
$ta_list  = db_query('SELECT * FROM tahun_ajaran ORDER BY id DESC');

$ta_id    = (int)($_GET['ta']    ?? ($ta_aktif['id'] ?? 0));
$kelas_id = (int)($_GET['kelas'] ?? 0);

// Daftar predikat valid
$predikat_opts = ['Sangat Baik','Baik','Cukup','Kurang'];

// ── POST: simpan data ekstrakurikuler ────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'simpan_eskul') {
    // Blok wali_kelas dari POST langsung
    if ($is_readonly) {
        flash('error', 'Anda hanya dapat melihat data ini, tidak bisa mengubah.');
        header('Location: /ekstrakurikuler.bulk?ta='.$ta_id.'&kelas='.$kelas_id); exit;
    }
    if (!verify_csrf()) { flash('error','Token tidak valid.'); header('Location:/ekstrakurikuler.bulk?ta='.$ta_id.'&kelas='.$kelas_id); exit; }

    $p_ta    = (int)($_POST['tahun_ajaran_id'] ?? 0);
    $p_kelas = (int)($_POST['kelas_id'] ?? 0);
    $siswa_ids = $_POST['siswa_ids'] ?? [];
    $saved = 0;

    foreach ($siswa_ids as $sid) {
        $sid = (int)$sid;
        if (!$sid) continue;

        $data = [];
        foreach (['wajib','pilihan','tambahan'] as $tipe) {
            $data["eskul_$tipe"]      = trim($_POST["eskul_{$tipe}_$sid"]      ?? '');
            $n_raw                    = $_POST["nilai_{$tipe}_$sid"] ?? '';
            $data["nilai_$tipe"]      = $n_raw !== '' ? (float)$n_raw : null;
            $pred                     = trim($_POST["predikat_{$tipe}_$sid"]   ?? '');
            $data["predikat_$tipe"]   = in_array($pred, $predikat_opts) ? $pred : null;
            $data["deskripsi_$tipe"]  = trim($_POST["deskripsi_{$tipe}_$sid"]  ?? '');
        }

        db_execute(
            "INSERT INTO ekstrakurikuler
                (siswa_user_id,kelas_id,tahun_ajaran_id,
                 eskul_wajib,nilai_wajib,predikat_wajib,deskripsi_wajib,
                 eskul_pilihan,nilai_pilihan,predikat_pilihan,deskripsi_pilihan,
                 eskul_tambahan,nilai_tambahan,predikat_tambahan,deskripsi_tambahan,
                 updated_by)
             VALUES (:sid,:kid,:ta,
                 :ew,:nw,:pw,:dw,
                 :ep,:np,:pp,:dp,
                 :et,:nt,:pt,:dt,
                 :uid)
             ON DUPLICATE KEY UPDATE
                eskul_wajib=VALUES(eskul_wajib),nilai_wajib=VALUES(nilai_wajib),
                predikat_wajib=VALUES(predikat_wajib),deskripsi_wajib=VALUES(deskripsi_wajib),
                eskul_pilihan=VALUES(eskul_pilihan),nilai_pilihan=VALUES(nilai_pilihan),
                predikat_pilihan=VALUES(predikat_pilihan),deskripsi_pilihan=VALUES(deskripsi_pilihan),
                eskul_tambahan=VALUES(eskul_tambahan),nilai_tambahan=VALUES(nilai_tambahan),
                predikat_tambahan=VALUES(predikat_tambahan),deskripsi_tambahan=VALUES(deskripsi_tambahan),
                updated_by=VALUES(updated_by)",
            [':sid'=>$sid,':kid'=>$p_kelas,':ta'=>$p_ta,
             ':ew'=>$data['eskul_wajib'],':nw'=>$data['nilai_wajib'],
             ':pw'=>$data['predikat_wajib'],':dw'=>$data['deskripsi_wajib'],
             ':ep'=>$data['eskul_pilihan'],':np'=>$data['nilai_pilihan'],
             ':pp'=>$data['predikat_pilihan'],':dp'=>$data['deskripsi_pilihan'],
             ':et'=>$data['eskul_tambahan'],':nt'=>$data['nilai_tambahan'],
             ':pt'=>$data['predikat_tambahan'],':dt'=>$data['deskripsi_tambahan'],
             ':uid'=>$user['id']]
        );
        $saved++;
    }
    flash('success',"Data ekstrakurikuler $saved murid berhasil disimpan.");
    header('Location: /ekstrakurikuler.bulk?ta='.$p_ta.'&kelas='.$p_kelas);
    exit;
}

// ── GET: download template Excel ekstrakurikuler ────────────────
if (isset($_GET['download_template']) && $kelas_id && $ta_id) {
    $kelas_row = db_row('SELECT * FROM kelas WHERE id=:id', [':id' => $kelas_id]);
    $ta_row    = db_row('SELECT * FROM tahun_ajaran WHERE id=:id', [':id' => $ta_id]);

    // Daftar siswa
    $siswa_tmpl = db_query(
        "SELECT u.id, u.nama_lengkap, s.nis
         FROM users u INNER JOIN siswa s ON s.user_id=u.id
         WHERE s.kelas_id=:kid ORDER BY u.nama_lengkap",
        [':kid' => $kelas_id]
    );

    // Data existing
    $existing_tmpl = [];
    $rows_ex = db_query(
        "SELECT * FROM ekstrakurikuler WHERE kelas_id=:kid AND tahun_ajaran_id=:ta",
        [':kid' => $kelas_id, ':ta' => $ta_id]
    );
    foreach ($rows_ex as $r) $existing_tmpl[$r['siswa_user_id']] = $r;

    // Master eskul per tipe
    $master_tmpl = ['wajib'=>[], 'pilihan'=>[], 'tambahan'=>[]];
    $kelas_unit_tmpl = $kelas_row['unit'] ?? 'campuran';
    $rows_m = db_query(
        "SELECT * FROM eskul_jenis WHERE is_aktif=1 AND (unit=:u OR unit='campuran') ORDER BY tipe,urutan,nama",
        [':u' => $kelas_unit_tmpl]
    );
    foreach ($rows_m as $rm) {
        if (isset($master_tmpl[$rm['tipe']])) $master_tmpl[$rm['tipe']][] = $rm['nama'];
    }

    $nama_kelas = $kelas_row['nama_kelas'] ?? '-';
    $nama_ta    = ($ta_row['nama'] ?? '-') . ' Sem.' . ($ta_row['semester'] ?? '');

    // Kolom: No | NIS | Nama Siswa | Eskul Wajib | Nilai Wajib | Predikat Wajib | Deskripsi Wajib
    //             | Eskul Pilihan | Nilai Pilihan | Predikat Pilihan | Deskripsi Pilihan
    //             | Eskul Tambahan | Nilai Tambahan | Predikat Tambahan | Deskripsi Tambahan
    $drop_wajib    = array_values($master_tmpl['wajib'])    ?: ['(isi manual)'];
    $drop_pilihan  = array_values($master_tmpl['pilihan'])  ?: ['(isi manual)'];
    $drop_tambahan = array_values($master_tmpl['tambahan']) ?: ['(isi manual)'];
    $drop_predikat = $predikat_opts;

    $columns = [
        ['header'=>'No',          'field'=>'no',           'width'=>5,  'type'=>'number', 'example'=>'1'],
        ['header'=>'NIS',         'field'=>'nis',           'width'=>14, 'type'=>'text',   'format'=>'@',
            'note'=>'Nomor Induk Siswa — jangan diubah', 'example'=>'2026001'],
        ['header'=>'Nama Siswa',  'field'=>'nama',          'width'=>28, 'type'=>'text',   'example'=>'Nama Contoh'],
        // Wajib
        ['header'=>'Nama Eskul Wajib',     'field'=>'eskul_wajib',     'width'=>24,
            'type'=>'dropdown', 'dropdown'=>$drop_wajib,
            'note'=>'Pilih nama ekstrakurikuler wajib dari dropdown, atau ketik manual.',
            'example'=>$drop_wajib[0]??''],
        ['header'=>'Nilai Wajib',          'field'=>'nilai_wajib',     'width'=>13, 'type'=>'number',
            'note'=>'Nilai 0–100', 'example'=>'90'],
        ['header'=>'Predikat Wajib',       'field'=>'predikat_wajib',  'width'=>16,
            'type'=>'dropdown', 'dropdown'=>$drop_predikat,
            'note'=>'Pilih: Sangat Baik / Baik / Cukup / Kurang', 'example'=>'Baik'],
        ['header'=>'Deskripsi Wajib',      'field'=>'deskripsi_wajib', 'width'=>38, 'type'=>'text',
            'note'=>'Deskripsi singkat partisipasi/pencapaian', 'example'=>'Aktif mengikuti kegiatan dengan baik'],
        // Pilihan
        ['header'=>'Nama Eskul Pilihan',   'field'=>'eskul_pilihan',   'width'=>24,
            'type'=>'dropdown', 'dropdown'=>$drop_pilihan,
            'note'=>'Pilih nama ekstrakurikuler pilihan dari dropdown, atau ketik manual.',
            'example'=>$drop_pilihan[0]??''],
        ['header'=>'Nilai Pilihan',        'field'=>'nilai_pilihan',   'width'=>13, 'type'=>'number',
            'note'=>'Nilai 0–100', 'example'=>'85'],
        ['header'=>'Predikat Pilihan',     'field'=>'predikat_pilihan','width'=>16,
            'type'=>'dropdown', 'dropdown'=>$drop_predikat, 'example'=>'Baik'],
        ['header'=>'Deskripsi Pilihan',    'field'=>'deskripsi_pilihan','width'=>38, 'type'=>'text',
            'example'=>'Menunjukkan kemampuan dan minat yang baik'],
        // Tambahan
        ['header'=>'Nama Eskul Tambahan',  'field'=>'eskul_tambahan',  'width'=>24,
            'type'=>'dropdown', 'dropdown'=>$drop_tambahan,
            'note'=>'Pilih nama ekstrakurikuler tambahan dari dropdown, atau ketik manual.',
            'example'=>$drop_tambahan[0]??''],
        ['header'=>'Nilai Tambahan',       'field'=>'nilai_tambahan',  'width'=>13, 'type'=>'number',
            'note'=>'Nilai 0–100', 'example'=>'80'],
        ['header'=>'Predikat Tambahan',    'field'=>'predikat_tambahan','width'=>16,
            'type'=>'dropdown', 'dropdown'=>$drop_predikat, 'example'=>'Cukup'],
        ['header'=>'Deskripsi Tambahan',   'field'=>'deskripsi_tambahan','width'=>38, 'type'=>'text',
            'example'=>'Cukup aktif dalam kegiatan'],
    ];

    // Baris data: satu baris per siswa, pre-fill dengan data existing
    $examples = [];
    foreach ($siswa_tmpl as $i => $s) {
        $ex = $existing_tmpl[$s['id']] ?? null;
        $examples[] = [
            $i + 1,                                        // No
            $s['nis'],                                     // NIS
            $s['nama_lengkap'],                            // Nama
            $ex['eskul_wajib']    ?? '',                   // Eskul Wajib
            $ex && $ex['nilai_wajib']    !== null ? (float)$ex['nilai_wajib']    : '',
            $ex['predikat_wajib'] ?? '',
            $ex['deskripsi_wajib']?? '',
            $ex['eskul_pilihan']  ?? '',                   // Eskul Pilihan
            $ex && $ex['nilai_pilihan']  !== null ? (float)$ex['nilai_pilihan']  : '',
            $ex['predikat_pilihan'] ?? '',
            $ex['deskripsi_pilihan']?? '',
            $ex['eskul_tambahan'] ?? '',                   // Eskul Tambahan
            $ex && $ex['nilai_tambahan'] !== null ? (float)$ex['nilai_tambahan'] : '',
            $ex['predikat_tambahan'] ?? '',
            $ex['deskripsi_tambahan']?? '',
        ];
    }

    $safe_kelas = preg_replace('/[^A-Za-z0-9\-_]/', '_', $nama_kelas);
    $filename   = "Template_Eskul_{$safe_kelas}_{$ta_row['semester']}.xlsx";

    xlsx_template($filename, [
        'title'     => 'Template Import Nilai Ekstrakurikuler',
        'info_rows' => [
            ['Kelas',         $nama_kelas],
            ['Tahun Ajaran',  $nama_ta],
            ['Jumlah Siswa',  count($siswa_tmpl) . ' murid'],
        ],
        'note'      => 'Isi kolom nilai, predikat, dan deskripsi untuk setiap siswa. '
                     . 'Kolom NIS & Nama jangan diubah. Kosongkan jika tidak ada eskul untuk tipe tersebut.',
        'columns'   => $columns,
        'examples'  => $examples,
    ]);
    exit; // xlsx_template sudah exit, ini safety
}

// ── Ambil daftar kelas sesuai hak akses ─────────────────────────
if (in_array($role, ['admin','super_admin'])) {
    // Admin: semua kelas di TA ini
    $kelas_list = db_query(
        "SELECT * FROM kelas k WHERE k.tahun_ajaran_id = :ta {$_unit_sql} ORDER BY k.nama_kelas",
        [':ta' => $ta_id]
    );
} elseif ($role === 'wali_kelas') {
    // Wali kelas: hanya kelas yang dia pegang
    $kelas_list = db_query(
        "SELECT * FROM kelas k WHERE k.tahun_ajaran_id = :ta AND k.wali_kelas_id = :uid {$_unit_sql} ORDER BY k.nama_kelas",
        [':ta' => $ta_id, ':uid' => $user['id']]
    );
} else {
    // Koordinator: kelas yang diajarnya (via guru_mapel_kelas)
    $kelas_list = db_query(
        "SELECT DISTINCT k.* FROM kelas k
         INNER JOIN guru_mapel_kelas gmk ON gmk.kelas_id = k.id
         WHERE gmk.guru_user_id = :uid AND gmk.tahun_ajaran_id = :ta {$_unit_sql}
         ORDER BY k.nama_kelas",
        [':uid' => $user['id'], ':ta' => $ta_id]
    );
}

$kelas_info = $kelas_id ? db_row('SELECT * FROM kelas WHERE id=:id',[':id'=>$kelas_id]) : null;

// ── Ambil siswa ──────────────────────────────────────────────────
$siswa_list = [];
if ($kelas_id) {
    $siswa_list = db_query(
        "SELECT u.id, u.nama_lengkap, s.nis
         FROM users u INNER JOIN siswa s ON s.user_id=u.id
         WHERE s.kelas_id=:kid ORDER BY u.nama_lengkap",
        [':kid'=>$kelas_id]
    );
}

// ── Ambil data eskul yang sudah ada ──────────────────────────────
$existing = []; // [siswa_id => row]
if ($kelas_id && $ta_id) {
    $rows = db_query(
        "SELECT * FROM ekstrakurikuler WHERE kelas_id=:kid AND tahun_ajaran_id=:ta",
        [':kid'=>$kelas_id,':ta'=>$ta_id]
    );
    foreach ($rows as $r) $existing[$r['siswa_user_id']] = $r;
}

// ── Ambil master nama eskul per tipe (untuk dropdown) ────────────
$master_eskul = ['wajib'=>[], 'pilihan'=>[], 'tambahan'=>[]];
// Tentukan filter unit dari kelas yang dipilih
$kelas_unit_filter = '';
if ($kelas_info) {
    $unit_kelas = $kelas_info['unit'] ?? 'campuran';
    // Ambil eskul yang unit-nya sesuai kelas atau 'campuran'
    $rows_master = db_query(
        "SELECT * FROM eskul_jenis WHERE is_aktif=1 AND (unit=:u OR unit='campuran') ORDER BY urutan,nama",
        [':u' => $unit_kelas]
    );
} else {
    $rows_master = db_query("SELECT * FROM eskul_jenis WHERE is_aktif=1 ORDER BY urutan,nama");
}
foreach ($rows_master as $rm) {
    if (isset($master_eskul[$rm['tipe']])) $master_eskul[$rm['tipe']][] = $rm;
}

$tipe_labels = [
    'wajib'   => ['label'=>'Ekstrakurikuler Wajib',   'color'=>'#0891b2', 'bg'=>'#ecfeff', 'badge'=>'badge-blue'],
    'pilihan' => ['label'=>'Ekstrakurikuler Pilihan',  'color'=>'#16a34a', 'bg'=>'#f0fdf4', 'badge'=>'badge-green'],
    'tambahan'=> ['label'=>'Ekstrakurikuler Tambahan', 'color'=>'#7c3aed', 'bg'=>'#f5f3ff', 'badge'=>'badge-purple'],
];
?>

<div class="page-content">

    <!-- PAGE HEADER -->
    <div class="page-header">
        <div>
            <h1 class="page-title">
                <?= $is_readonly ? 'Lihat Nilai Ekstrakurikuler' : 'Input Nilai Ekstrakurikuler' ?>
            </h1>
            <p class="page-subtitle">
                <?php if ($is_readonly): ?>
                <span style="display:inline-flex;align-items:center;gap:5px;background:#fef9c3;border:1px solid #fde047;border-radius:20px;padding:2px 10px;font-size:.78rem;color:#854d0e">
                    <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                    </svg>
                    Mode lihat saja — wali kelas tidak dapat mengubah nilai ekstrakurikuler
                </span>
                <?php else: ?>
                Koordinator ekstrakurikuler / admin — wajib, pilihan &amp; tambahan
                <?php endif; ?>
            </p>
        </div>
        <div class="flex gap-2 flex-wrap">
            <?php if ($kelas_id && $ta_id): ?>
            <a href="/ekstrakurikuler.bulk?ta=<?= $ta_id ?>&kelas=<?= $kelas_id ?>&download_template=1"
               class="btn btn-secondary" style="border-radius:30px;border-color:#16a34a;color:#16a34a"
               title="Download template Excel untuk isi/import nilai ekstrakurikuler kelas ini">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/>
                    <polyline points="7 10 12 15 17 10"/>
                    <line x1="12" y1="15" x2="12" y2="3"/>
                </svg>
                Download Template Excel
            </a>
            <?php endif; ?>
            <a href="/raport" class="btn btn-secondary" style="border-radius:30px">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <polyline points="15 18 9 12 15 6"/>
                </svg>
                Kembali ke Rapor
            </a>
        </div>
    </div>

    <!-- FILTER -->
    <form method="GET" action="index.php" class="card mb-5">
        <div class="card-body">
            <input type="hidden" name="page" value="ekstrakurikuler.bulk">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div class="form-group mb-0">
                    <label class="form-label">Tahun Ajaran</label>
                    <select name="ta" class="form-control" onchange="this.form.submit()">
                        <?php foreach ($ta_list as $ta): ?>
                        <option value="<?= $ta['id'] ?>" <?= $ta['id']==$ta_id?'selected':'' ?>>
                            <?= e($ta['nama']) ?> Sem.<?= $ta['semester'] ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group mb-0">
                    <label class="form-label">Kelas</label>
                    <select name="kelas" class="form-control">
                        <option value="">-- Pilih Kelas --</option>
                        <?php foreach ($kelas_list as $k): ?>
                        <option value="<?= $k['id'] ?>" <?= $k['id']==$kelas_id?'selected':'' ?>>
                            <?= e($k['nama_kelas']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group mb-0 flex items-end col-span-2 md:col-span-1">
                    <button type="submit" class="btn btn-primary w-100" style="border-radius:30px">Tampilkan</button>
                </div>
            </div>
        </div>
    </form>

    <?php if (empty($kelas_list)): ?>
    <div class="card">
        <div class="card-body empty-state">
            <svg width="64" height="64" fill="none" stroke="#0891b2" stroke-width="1.2" viewBox="0 0 24 24" class="mx-auto mb-4">
                <circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/>
            </svg>
            <div style="font-size:1rem;font-weight:700;color:#1f2937;margin-bottom:6px">Belum Ada Kelas yang Ditugaskan</div>
            <p style="color:#6b7280;font-size:.88rem;max-width:360px;margin:0 auto 16px">
                Anda belum memiliki penugasan kelas untuk tahun ajaran ini.<br>
                Hubungi <strong>Admin</strong> untuk mendaftarkan kelas Anda.
            </p>
            <?php if (in_array($role,['admin','super_admin'])): ?>
            <a href="/penugasan" class="btn btn-primary" style="border-radius:30px">Kelola Penugasan Guru</a>
            <?php endif; ?>
        </div>
    </div>
    <?php elseif (!$kelas_id): ?>
    <div class="card">
        <div class="card-body empty-state">
            <svg width="56" height="56" fill="none" stroke="#0891b2" stroke-width="1.3" viewBox="0 0 24 24" class="mx-auto mb-3">
                <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/>
                <path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>
            </svg>
            <div style="font-size:1rem;font-weight:700;color:#1f2937;margin-bottom:6px">Pilih Kelas Terlebih Dahulu</div>
            <p style="color:#6b7280;font-size:.88rem">Pilih <strong>Tahun Ajaran</strong> dan <strong>Kelas</strong> di atas, lalu klik <strong>Tampilkan</strong>.</p>
        </div>
    </div>
    <?php else: ?>

    <!-- INFO BAR -->
    <div class="card mb-4" style="border-left:4px solid #0891b2">
        <div class="card-body py-3">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-2 text-sm">
                <div class="flex gap-2">
                    <span class="text-gray-400 w-32 flex-shrink-0">Kelas</span>
                    <span class="font-bold text-gray-800">: <?= e($kelas_info['nama_kelas'] ?? '-') ?></span>
                </div>
                <?php $ta_now = db_row('SELECT * FROM tahun_ajaran WHERE id=:id',[':id'=>$ta_id]); ?>
                <div class="flex gap-2">
                    <span class="text-gray-400 w-32 flex-shrink-0">Tahun Ajaran</span>
                    <span class="font-bold text-gray-800">: <?= e(($ta_now['nama']??'-').' Sem.'.$ta_now['semester']) ?></span>
                </div>
                <div class="flex gap-2">
                    <span class="text-gray-400 w-32 flex-shrink-0">Jumlah Murid</span>
                    <span class="font-bold" style="color:#0891b2">: <?= count($siswa_list) ?> murid</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Legend tipe -->
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px">
        <?php foreach ($tipe_labels as $tipe => $info): ?>
        <div style="display:flex;align-items:center;gap:5px;background:<?= $info['bg'] ?>;border:1px solid;border-color:<?= $info['color'] ?>33;border-radius:20px;padding:4px 12px">
            <div style="width:8px;height:8px;border-radius:50%;background:<?= $info['color'] ?>"></div>
            <span style="font-size:.78rem;font-weight:600;color:<?= $info['color'] ?>"><?= $info['label'] ?></span>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if (empty($siswa_list)): ?>
    <div class="card"><div class="card-body empty-state"><p>Tidak ada murid di kelas ini.</p></div></div>
    <?php else: ?>

    <!-- TOOLS BAR -->
    <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px;flex-wrap:wrap">
        <button type="button" onclick="expandSemuaSiswa()" class="btn btn-sm btn-secondary" style="border-radius:30px">
            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <polyline points="6 9 12 15 18 9"/>
            </svg>
            Buka Semua
        </button>
        <button type="button" onclick="tutupSemuaSiswa()" class="btn btn-sm btn-secondary" style="border-radius:30px">
            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <polyline points="18 15 12 9 6 15"/>
            </svg>
            Tutup Semua
        </button>
        <div style="flex:1"></div>
        <?php if ($is_readonly): ?>
        <div style="display:flex;align-items:center;gap:5px;background:#fef9c3;border:1px solid #fde047;border-radius:20px;padding:4px 12px;font-size:.75rem;color:#854d0e">
            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/>
            </svg>
            Hanya lihat
        </div>
        <?php endif; ?>
        <?php
        $sudah_diisi_count = count(array_filter($siswa_list, function($s) use ($existing) {
            $ex = $existing[$s['id']] ?? null;
            if (!$ex) return false;
            return ($ex['eskul_wajib']    !== '' && $ex['eskul_wajib']    !== null)
                || ($ex['eskul_pilihan']  !== '' && $ex['eskul_pilihan']  !== null)
                || ($ex['eskul_tambahan'] !== '' && $ex['eskul_tambahan'] !== null)
                || ($ex['nilai_wajib']    !== null)
                || ($ex['nilai_pilihan']  !== null)
                || ($ex['nilai_tambahan'] !== null);
        }));
        ?>
        <div style="font-size:.78rem;color:#9ca3af">
            <?= $sudah_diisi_count ?>/<?= count($siswa_list) ?> murid sudah diisi
        </div>
    </div>

    <?php if ($can_edit): ?>
    <form method="POST" action="/ekstrakurikuler.bulk" id="formEskul">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="simpan_eskul">
        <input type="hidden" name="tahun_ajaran_id" value="<?= $ta_id ?>">
        <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
        <?php foreach ($siswa_list as $s): ?>
        <input type="hidden" name="siswa_ids[]" value="<?= $s['id'] ?>">
        <?php endforeach; ?>
    <?php endif; ?>

        <div class="card" style="overflow:hidden">
            <div class="card-header">
                <span class="flex items-center gap-2">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/>
                        <path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>
                    </svg>
                    Leger Nilai Ekstrakurikuler — <?= e($kelas_info['nama_kelas']) ?>
                </span>
                <?php if ($is_readonly): ?>
                <span style="display:inline-flex;align-items:center;gap:5px;background:#fef9c3;border:1px solid #fde047;border-radius:20px;padding:4px 12px;font-size:.75rem;color:#92400e;font-weight:600">
                    <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                    </svg>
                    Lihat Saja
                </span>
                <?php else: ?>
                <button type="submit" form="formEskul" class="btn btn-sm btn-primary" style="border-radius:30px;background:#0891b2;border-color:#0891b2">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/>
                        <polyline points="17 21 17 13 7 13 7 21"/>
                    </svg>
                    Simpan Semua
                </button>
                <?php endif; ?>
            </div>

            <?php foreach ($siswa_list as $i => $s): ?>
            <?php $ex = $existing[$s['id']] ?? null; ?>

            <!-- Baris header siswa -->
            <div class="border-b" style="border-color:#e5e7eb">
                <div style="display:flex;align-items:center;gap:10px;padding:10px 16px;background:#fafafa;cursor:pointer"
                    onclick="toggleEskulBaris(<?= $s['id'] ?>)">
                    <div style="width:30px;height:30px;border-radius:50%;
                        background:linear-gradient(135deg,#0891b2,#0369a1);
                        display:flex;align-items:center;justify-content:center;
                        color:#fff;font-size:.7rem;font-weight:700;flex-shrink:0">
                        <?= $i+1 ?>
                    </div>
                    <div style="flex:1">
                        <div class="font-semibold text-sm text-gray-800"><?= e($s['nama_lengkap']) ?></div>
                        <div class="text-xs text-gray-400"><?= e($s['nis']) ?></div>
                    </div>

                    <!-- Preview 3 eskul -->
                    <div style="display:flex;gap:5px;flex-wrap:wrap">
                        <?php foreach ($tipe_labels as $tipe => $info): ?>
                        <?php $v = $ex ? $ex["nilai_$tipe"] : null; ?>
                        <div style="display:flex;align-items:center;gap:3px;font-size:.7rem;
                            background:<?= $v!==null?$info['bg']:'#f9fafb' ?>;
                            border:1px solid <?= $v!==null?$info['color'].'44':'#e5e7eb' ?>;
                            border-radius:12px;padding:2px 8px;color:<?= $v!==null?$info['color']:'#9ca3af' ?>">
                            <strong><?= strtoupper(substr($tipe,0,1)) ?></strong>
                            <?= $v !== null ? number_format((float)$v,0) : '-' ?>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <?php
                    $baris_diisi = $ex && (
                        ($ex['eskul_wajib']    !== '' && $ex['eskul_wajib']    !== null)
                        || ($ex['eskul_pilihan']  !== '' && $ex['eskul_pilihan']  !== null)
                        || ($ex['eskul_tambahan'] !== '' && $ex['eskul_tambahan'] !== null)
                        || ($ex['nilai_wajib']    !== null)
                        || ($ex['nilai_pilihan']  !== null)
                        || ($ex['nilai_tambahan'] !== null)
                    );
                    ?>
                    <?php if ($baris_diisi): ?>
                    <span class="badge badge-green" style="font-size:.65rem">Sudah diisi</span>
                    <?php else: ?>
                    <span class="badge badge-gray" style="font-size:.65rem">Belum diisi</span>
                    <?php endif; ?>

                    <svg id="chevEskul_<?= $s['id'] ?>" width="14" height="14" fill="none" stroke="#9ca3af" stroke-width="2" viewBox="0 0 24 24"
                        style="transition:transform .2s;flex-shrink:0">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </div>

                <!-- Konten eskul expand -->
                <div id="eskulBody_<?= $s['id'] ?>" style="display:none;padding:16px;background:#fff">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <?php foreach ($tipe_labels as $tipe => $info): ?>
                        <div style="border:2px solid <?= $info['color'] ?>33;border-radius:12px;overflow:hidden">
                            <!-- Header tipe -->
                            <div style="background:<?= $info['bg'] ?>;padding:9px 14px;border-bottom:1px solid <?= $info['color'] ?>22">
                                <div style="font-size:.82rem;font-weight:700;color:<?= $info['color'] ?>"><?= $info['label'] ?></div>
                            </div>
                            <div style="padding:12px">
                                <?php
                                    $ro_inp = $is_readonly ? 'readonly style="background:#f9fafb;cursor:default;font-size:.82rem"' : 'style="font-size:.82rem"';
                                    $ro_sel = $is_readonly ? 'disabled style="background:#f9fafb;cursor:default;font-size:.82rem"' : 'style="font-size:.82rem"';
                                    $ro_num = $is_readonly ? 'readonly style="background:#f9fafb;cursor:default;font-size:.85rem"' : 'style="font-size:.85rem"';
                                    $nama_val    = e($ex["eskul_$tipe"] ?? '');
                                    $nilai_val   = $ex && $ex["nilai_$tipe"] !== null ? number_format((float)$ex["nilai_$tipe"],2,'.','') : '';
                                    $pred_val    = $ex["predikat_$tipe"] ?? '';
                                    $deskrip_val = e($ex["deskripsi_$tipe"] ?? '');
                                ?>
                                <!-- Nama ekstrakurikuler (dropdown dari master, fallback input teks jika master kosong) -->
                                <div class="form-group mb-3">
                                    <label class="form-label text-xs" style="color:<?= $info['color'] ?>">Nama Ekstrakurikuler</label>
                                    <?php if ($is_readonly): ?>
                                    <div class="form-control" style="background:#f9fafb;font-size:.82rem;color:<?= $nama_val?'#1f2937':'#9ca3af' ?>">
                                        <?= $nama_val ?: '<em style="color:#d1d5db">—</em>' ?>
                                    </div>
                                    <?php elseif (!empty($master_eskul[$tipe])): ?>
                                    <select name="eskul_<?= $tipe ?>_<?= $s['id'] ?>"
                                        class="form-control" style="font-size:.82rem">
                                        <option value="">— Pilih Ekstrakurikuler <?= ucfirst($tipe) ?> —</option>
                                        <?php foreach ($master_eskul[$tipe] as $me): ?>
                                        <option value="<?= e($me['nama']) ?>"
                                            <?= ($ex["eskul_$tipe"]??'')===$me['nama']?'selected':'' ?>>
                                            <?= e($me['nama']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                        <!-- Jika nilai yang tersimpan tidak ada di master, tampilkan sebagai opsi tambahan -->
                                        <?php if ($nama_val && !in_array($ex["eskul_$tipe"]??'', array_column($master_eskul[$tipe],'nama'))): ?>
                                        <option value="<?= $nama_val ?>" selected><?= $nama_val ?> (kustom)</option>
                                        <?php endif; ?>
                                    </select>
                                    <small style="color:#9ca3af;font-size:.7rem">
                                        Kelola nama eskul di
                                        <a href="/eskul" style="color:<?= $info['color'] ?>">Master Eskul</a>
                                    </small>
                                    <?php else: ?>
                                    <?php /* Fallback: master kosong → tetap bisa input bebas */ ?>
                                    <input type="text" name="eskul_<?= $tipe ?>_<?= $s['id'] ?>"
                                        value="<?= $nama_val ?>"
                                        class="form-control" style="font-size:.82rem"
                                        placeholder="Contoh: Pramuka">
                                    <small style="color:#f97316;font-size:.7rem">
                                        Belum ada master ekstrakurikuler <?= $tipe ?>.
                                        <a href="/eskul" style="color:#f97316">Tambah di sini</a>
                                    </small>
                                    <?php endif; ?>
                                </div>
                                <!-- Nilai -->
                                <div class="form-group mb-3">
                                    <label class="form-label text-xs" style="color:<?= $info['color'] ?>">Nilai (0–100)</label>
                                    <?php if ($is_readonly): ?>
                                    <div class="form-control text-center font-bold"
                                        style="background:#f9fafb;font-size:.9rem;color:<?= $nilai_val?$info['color']:'#9ca3af' ?>">
                                        <?= $nilai_val ?: '—' ?>
                                    </div>
                                    <?php else: ?>
                                    <input type="number" name="nilai_<?= $tipe ?>_<?= $s['id'] ?>"
                                        min="0" max="100" step="0.01"
                                        value="<?= $nilai_val ?>"
                                        class="form-control text-center" style="font-size:.85rem"
                                        onchange="autoPredikatEskul(<?= $s['id'] ?>,'<?= $tipe ?>')">
                                    <?php endif; ?>
                                </div>
                                <!-- Predikat -->
                                <div class="form-group mb-3">
                                    <label class="form-label text-xs" style="color:<?= $info['color'] ?>">Predikat</label>
                                    <?php if ($is_readonly): ?>
                                    <div class="form-control" style="background:#f9fafb;font-size:.82rem">
                                        <?php if ($pred_val): ?>
                                        <span style="font-weight:700;color:<?= $info['color'] ?>"><?= e($pred_val) ?></span>
                                        <?php else: ?><em style="color:#d1d5db">—</em><?php endif; ?>
                                    </div>
                                    <?php else: ?>
                                    <select name="predikat_<?= $tipe ?>_<?= $s['id'] ?>"
                                        id="predEskul_<?= $tipe ?>_<?= $s['id'] ?>"
                                        class="form-control" style="font-size:.82rem">
                                        <option value="">-- Pilih --</option>
                                        <?php foreach ($predikat_opts as $po): ?>
                                        <option value="<?= $po ?>" <?= $pred_val===$po?'selected':'' ?>><?= $po ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php endif; ?>
                                </div>
                                <!-- Deskripsi -->
                                <div class="form-group mb-0">
                                    <label class="form-label text-xs" style="color:<?= $info['color'] ?>">Deskripsi</label>
                                    <?php if ($is_readonly): ?>
                                    <div class="form-control" style="background:#f9fafb;font-size:.8rem;min-height:60px;white-space:pre-wrap">
                                        <?= $deskrip_val ?: '<em style="color:#d1d5db">—</em>' ?>
                                    </div>
                                    <?php else: ?>
                                    <textarea name="deskripsi_<?= $tipe ?>_<?= $s['id'] ?>"
                                        rows="3" class="form-control" style="font-size:.8rem"
                                        placeholder="Deskripsi singkat partisipasi/pencapaian..."><?= $deskrip_val ?></textarea>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <?php endforeach; ?>

            <?php if ($can_edit): ?>
            <div style="padding:12px 16px;background:#f8fafc;border-top:1px solid #e5e7eb;display:flex;justify-content:flex-end;gap:8px">
                <button type="button" onclick="expandSemuaSiswa()" class="btn btn-secondary" style="border-radius:30px">Buka Semua</button>
                <button type="submit" form="formEskul" class="btn btn-primary" style="border-radius:30px;background:#0891b2;border-color:#0891b2">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/>
                        <polyline points="17 21 17 13 7 13 7 21"/>
                    </svg>
                    Simpan Semua
                </button>
            </div>
            <?php else: ?>
            <div style="padding:10px 16px;background:#fffbeb;border-top:1px solid #fde68a;display:flex;align-items:center;gap:8px">
                <svg width="14" height="14" fill="none" stroke="#92400e" stroke-width="2" viewBox="0 0 24 24">
                    <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/>
                </svg>
                <span style="font-size:.78rem;color:#92400e">Wali kelas hanya dapat melihat data nilai ekstrakurikuler. Hubungi Koordinator Ekstrakurikuler untuk mengubah nilai.</span>
            </div>
            <?php endif; ?>
        </div>
    <?php if ($can_edit): ?>
    </form>
    <?php endif; ?>

    <?php endif; // siswa_list ?>
    <?php endif; // kelas_id ?>

</div>

<script>
// ── Toggle expand baris siswa ─────────────────────────────────────
function toggleEskulBaris(sid) {
    const body = document.getElementById('eskulBody_' + sid);
    const chev = document.getElementById('chevEskul_' + sid);
    if (!body) return;
    const open = body.style.display !== 'none';
    body.style.display = open ? 'none' : 'block';
    if (chev) chev.style.transform = open ? 'rotate(0deg)' : 'rotate(180deg)';
}

function expandSemuaSiswa() {
    document.querySelectorAll('[id^="eskulBody_"]').forEach(el => {
        el.style.display = 'block';
        const sid = el.id.replace('eskulBody_','');
        const chev = document.getElementById('chevEskul_'+sid);
        if (chev) chev.style.transform = 'rotate(180deg)';
    });
}

function tutupSemuaSiswa() {
    document.querySelectorAll('[id^="eskulBody_"]').forEach(el => {
        el.style.display = 'none';
        const sid = el.id.replace('eskulBody_','');
        const chev = document.getElementById('chevEskul_'+sid);
        if (chev) chev.style.transform = 'rotate(0deg)';
    });
}

// ── Auto-isi predikat berdasarkan nilai ───────────────────────────
function autoPredikatEskul(sid, tipe) {
    <?php $s = sekolah_info(); ?>
    const ka = <?= (float)($s['kriteria_a_min']??92) ?>;
    const kb = <?= (float)($s['kriteria_b_min']??83) ?>;
    const kc = <?= (float)($s['kriteria_c_min']??76) ?>;

    const nilaInput = document.querySelector(`[name="nilai_${tipe}_${sid}"]`);
    const predSelect = document.getElementById(`predEskul_${tipe}_${sid}`);
    if (!nilaInput || !predSelect || nilaInput.value === '') return;

    const n = parseFloat(nilaInput.value);
    let pred;
    if (n >= ka)      pred = 'Sangat Baik';
    else if (n >= kb) pred = 'Baik';
    else if (n >= kc) pred = 'Cukup';
    else              pred = 'Kurang';

    predSelect.value = pred;
}
</script>
