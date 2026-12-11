<?php
/**
 * pages/absensi/index.php
 * Data absensi siswa per kelas — input oleh wali kelas/admin
 * Fitur: input manual, import Excel, export Excel, download template
 */
require_role(['admin','super_admin','wali_kelas','guru']);
require_once __DIR__ . '/../../excel.php';

$user     = current_user();
$role     = $user['role'];
$ta_aktif = db_row('SELECT * FROM tahun_ajaran WHERE is_aktif = 1 LIMIT 1');
$ta_id    = (int)($_GET['ta'] ?? ($ta_aktif['id'] ?? 0));

// ── Helper: ambil daftar kelas yang boleh diakses user ──────────────────────
function get_absensi_kelas_list(array $user, int $ta_id): array {
    $role     = $user['role'];
    $_unit_f  = get_user_unit_filter($user);
    $unit_sql = $_unit_f['sql'];

    if (in_array($role, ['admin','super_admin','kepala_sekolah'])) {
        return db_query(
            "SELECT * FROM kelas k WHERE k.tahun_ajaran_id = :ta {$unit_sql} ORDER BY k.nama_kelas",
            [':ta' => $ta_id]
        );
    }

    if ($role === 'wali_kelas') {
        // Wali kelas: HANYA kelas yang dia wali
        return db_query(
            "SELECT * FROM kelas k WHERE k.wali_kelas_id = :uid AND k.tahun_ajaran_id = :ta {$unit_sql} ORDER BY k.nama_kelas",
            [':uid' => $user['id'], ':ta' => $ta_id]
        );
    }

    // Guru biasa: kelas yang diajarnya
    return db_query(
        "SELECT DISTINCT k.* FROM kelas k
         INNER JOIN guru_mapel_kelas gmk ON gmk.kelas_id = k.id
         WHERE gmk.guru_user_id = :uid AND gmk.tahun_ajaran_id = :ta {$unit_sql} ORDER BY k.nama_kelas",
        [':uid' => $user['id'], ':ta' => $ta_id]
    );
}

// ── Helper: cek apakah user boleh edit kelas ini ───────────────────────────
function can_edit_kelas(array $user, int $kelas_id): bool {
    $role = $user['role'];
    if (in_array($role, ['admin','super_admin'])) return true;
    if ($role === 'wali_kelas') {
        $k = db_row('SELECT wali_kelas_id FROM kelas WHERE id=:id', [':id'=>$kelas_id]);
        return $k && (int)$k['wali_kelas_id'] === (int)$user['id'];
    }
    return false;
}

$kelas_id   = (int)($_GET['kelas'] ?? 0);
$kelas_list = get_absensi_kelas_list($user, $ta_id);
$ta_list    = db_query('SELECT * FROM tahun_ajaran ORDER BY id DESC');

// Cari info kelas yang dipilih
$kelas_info = $kelas_id ? db_row('SELECT * FROM kelas WHERE id=:id',[':id'=>$kelas_id]) : null;
$kelas_nama = $kelas_info['nama_kelas'] ?? '';
$ta_info    = $ta_id ? db_row('SELECT * FROM tahun_ajaran WHERE id=:id',[':id'=>$ta_id]) : null;
$ta_nama    = $ta_info ? ($ta_info['nama'].' Sem.'.$ta_info['semester']) : '';

// ── POST: Simpan manual ─────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action']??'') === 'save') {
    if (!verify_csrf()) { flash('error','Token tidak valid.'); header('Location: /absensi'); exit; }

    $p_kelas = (int)$_POST['kelas_id'];
    $p_ta    = (int)$_POST['tahun_ajaran_id'];

    if (!can_edit_kelas($user, $p_kelas)) {
        flash('error','Anda tidak memiliki hak untuk mengubah absensi kelas ini.');
        header("Location: /absensi?ta=$p_ta&kelas=$p_kelas"); exit;
    }

    $siswa_ids = $_POST['siswa_ids'] ?? [];
    foreach ($siswa_ids as $sid) {
        $sid   = (int)$sid;
        $sakit = (int)($_POST["sakit_$sid"] ?? 0);
        $izin  = (int)($_POST["izin_$sid"]  ?? 0);
        $alpa  = (int)($_POST["alpa_$sid"]  ?? 0);
        $exist = db_row('SELECT id FROM absensi WHERE siswa_user_id=:s AND kelas_id=:k AND tahun_ajaran_id=:ta',
            [':s'=>$sid,':k'=>$p_kelas,':ta'=>$p_ta]);
        if ($exist) {
            db_execute('UPDATE absensi SET sakit=:s,izin=:i,alpa=:a WHERE id=:id',
                [':s'=>$sakit,':i'=>$izin,':a'=>$alpa,':id'=>$exist['id']]);
        } else {
            db_execute('INSERT INTO absensi (siswa_user_id,kelas_id,tahun_ajaran_id,sakit,izin,alpa) VALUES (:sid,:kid,:ta,:s,:i,:a)',
                [':sid'=>$sid,':kid'=>$p_kelas,':ta'=>$p_ta,':s'=>$sakit,':i'=>$izin,':a'=>$alpa]);
        }
    }
    flash('success','Data absensi berhasil disimpan.');
    header("Location: /absensi?ta=$p_ta&kelas=$p_kelas"); exit;
}

// ── POST: Import Excel ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action']??'') === 'import') {
    if (!verify_csrf()) { flash('error','Token tidak valid.'); header('Location: /absensi'); exit; }

    $p_kelas = (int)$_POST['kelas_id'];
    $p_ta    = (int)$_POST['tahun_ajaran_id'];

    if (!can_edit_kelas($user, $p_kelas)) {
        flash('error','Anda tidak memiliki hak untuk mengubah absensi kelas ini.');
        header("Location: /absensi?ta=$p_ta&kelas=$p_kelas"); exit;
    }

    if (empty($_FILES['file_import']['tmp_name'])) {
        flash('error','File tidak ditemukan. Pilih file Excel terlebih dahulu.');
        header("Location: /absensi?ta=$p_ta&kelas=$p_kelas"); exit;
    }

    try {
        $result = excel_parse($_FILES['file_import'], 3); // skip 3 baris header
        if (!($result['ok'] ?? false)) {
            flash('error', 'Gagal membaca file: ' . ($result['error'] ?? 'Format tidak dikenali.'));
            header("Location: /absensi?ta=$p_ta&kelas=$p_kelas"); exit;
        }
        $ok = 0; $skip = 0;
        foreach ($result['rows'] as $row) {
            if (!is_array($row)) { $skip++; continue; }
            $nis   = trim((string)($row[1] ?? ''));
            $sakit = excel_int($row, 3);
            $izin  = excel_int($row, 4);
            $alpa  = excel_int($row, 5);
            if ($nis === '' || $nis === 'NIS') { $skip++; continue; }

            // Cari siswa berdasarkan NIS + kelas
            $siswa = db_row(
                'SELECT u.id FROM users u INNER JOIN siswa s ON s.user_id=u.id
                 WHERE s.nis=:nis AND s.kelas_id=:kid LIMIT 1',
                [':nis'=>$nis, ':kid'=>$p_kelas]
            );
            if (!$siswa) { $skip++; continue; }

            $sid   = (int)$siswa['id'];
            $exist = db_row('SELECT id FROM absensi WHERE siswa_user_id=:s AND kelas_id=:k AND tahun_ajaran_id=:ta',
                [':s'=>$sid,':k'=>$p_kelas,':ta'=>$p_ta]);
            if ($exist) {
                db_execute('UPDATE absensi SET sakit=:s,izin=:i,alpa=:a WHERE id=:id',
                    [':s'=>$sakit,':i'=>$izin,':a'=>$alpa,':id'=>$exist['id']]);
            } else {
                db_execute('INSERT INTO absensi (siswa_user_id,kelas_id,tahun_ajaran_id,sakit,izin,alpa) VALUES (:sid,:kid,:ta,:s,:i,:a)',
                    [':sid'=>$sid,':kid'=>$p_kelas,':ta'=>$p_ta,':s'=>$sakit,':i'=>$izin,':a'=>$alpa]);
            }
            $ok++;
        }
        flash('success', "Import berhasil: $ok murid diperbarui" . ($skip ? ", $skip baris dilewati." : '.'));
    } catch (\Throwable $e) {
        flash('error', 'Gagal membaca file: ' . $e->getMessage());
    }
    header("Location: /absensi?ta=$p_ta&kelas=$p_kelas"); exit;
}

// ── GET: Download template / export data ───────────────────────────────────
if (isset($_GET['export']) && $kelas_id && $ta_id) {
    $mode = $_GET['export']; // 'template' atau 'data'

    $siswa_exp = db_query(
        'SELECT u.id, u.nama_lengkap, s.nis FROM users u
         INNER JOIN siswa s ON s.user_id=u.id
         WHERE s.kelas_id=:kid ORDER BY u.nama_lengkap',
        [':kid'=>$kelas_id]
    );

    $abs_exp = [];
    if ($mode === 'data') {
        $rows_exp = db_query('SELECT * FROM absensi WHERE kelas_id=:kid AND tahun_ajaran_id=:ta',
            [':kid'=>$kelas_id,':ta'=>$ta_id]);
        foreach ($rows_exp as $r) $abs_exp[$r['siswa_user_id']] = $r;
    }

    $columns = [
        ['header'=>'No',          'field'=>'no',    'width'=>5,  'type'=>'number'],
        ['header'=>'NIS',         'field'=>'nis',   'width'=>14, 'type'=>'text', 'format'=>'@',
         'note'=>'Jangan ubah NIS'],
        ['header'=>'Nama Murid',  'field'=>'nama',  'width'=>30, 'type'=>'text'],
        ['header'=>'Sakit',       'field'=>'sakit', 'width'=>10, 'type'=>'number', 'note'=>'Jumlah hari sakit'],
        ['header'=>'Izin',        'field'=>'izin',  'width'=>10, 'type'=>'number', 'note'=>'Jumlah hari izin'],
        ['header'=>'Alpa',        'field'=>'alpa',  'width'=>10, 'type'=>'number', 'note'=>'Jumlah hari tanpa keterangan'],
    ];

    $examples = [];
    foreach ($siswa_exp as $i => $s) {
        $ab = $abs_exp[$s['id']] ?? null;
        $examples[] = [
            $i + 1,
            $s['nis'],
            $s['nama_lengkap'],
            ($mode === 'data' && $ab) ? (int)$ab['sakit'] : 0,
            ($mode === 'data' && $ab) ? (int)$ab['izin']  : 0,
            ($mode === 'data' && $ab) ? (int)$ab['alpa']  : 0,
        ];
    }

    $safe_kelas = preg_replace('/[^A-Za-z0-9\-_]/', '_', $kelas_nama);
    $filename   = ($mode === 'data' ? 'Absensi' : 'Template_Absensi') . "_{$safe_kelas}.xlsx";

    xlsx_template($filename, [
        'title'     => ($mode === 'data' ? 'Data Absensi' : 'Template Import Absensi'),
        'info_rows' => [
            ['Kelas',        $kelas_nama],
            ['Tahun Ajaran', $ta_nama],
            ['Jumlah Murid', count($siswa_exp).' murid'],
        ],
        'note' => 'Isi kolom Sakit, Izin, Alpa dengan jumlah hari. Kolom No, NIS, dan Nama jangan diubah.',
        'columns'   => $columns,
        'examples'  => $examples,
    ]);
    exit;
}

// ── Ambil data siswa & absensi untuk tampilan ───────────────────────────────
$siswa_list  = [];
$absensi_map = [];
if ($kelas_id) {
    $siswa_list = db_query(
        'SELECT u.id, u.nama_lengkap, s.nis FROM users u
         INNER JOIN siswa s ON s.user_id=u.id
         WHERE s.kelas_id=:kid ORDER BY u.nama_lengkap',
        [':kid'=>$kelas_id]
    );
    $abs_rows = db_query('SELECT * FROM absensi WHERE kelas_id=:kid AND tahun_ajaran_id=:ta',
        [':kid'=>$kelas_id,':ta'=>$ta_id]);
    foreach ($abs_rows as $ab) $absensi_map[$ab['siswa_user_id']] = $ab;
}

$can_edit = can_edit_kelas($user, $kelas_id);
?>
<div class="page-content">
    <div class="page-header">
        <div>
            <h1 class="page-title">Data Absensi</h1>
            <p class="page-subtitle">Rekap kehadiran murid per semester</p>
        </div>
        <?php if ($kelas_id && !empty($siswa_list)): ?>
        <div class="flex gap-2 flex-wrap">
            <!-- Template -->
            <a href="/absensi?ta=<?= $ta_id ?>&kelas=<?= $kelas_id ?>&export=template"
               class="btn btn-secondary" style="border-radius:30px;border-color:#16a34a;color:#16a34a"
               title="Download template Excel kosong">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/>
                    <polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                </svg>
                Template
            </a>
            <!-- Export data -->
            <a href="/absensi?ta=<?= $ta_id ?>&kelas=<?= $kelas_id ?>&export=data"
               class="btn btn-secondary" style="border-radius:30px"
               title="Export data absensi saat ini ke Excel">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/>
                    <polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                </svg>
                Export Excel
            </a>
            <?php if ($can_edit): ?>
            <!-- Import -->
            <button type="button" onclick="document.getElementById('modalImportAbsensi').style.display='flex'"
                class="btn btn-primary" style="border-radius:30px">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/>
                    <polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                </svg>
                Import Excel
            </button>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Filter -->
    <form method="GET" action="index.php" class="card mb-5">
        <div class="card-body">
            <input type="hidden" name="page" value="absensi">
            <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                <div>
                    <label class="form-label">Tahun Ajaran</label>
                    <select name="ta" class="form-control" onchange="this.form.submit()">
                        <?php foreach ($ta_list as $ta): ?>
                        <option value="<?= $ta['id'] ?>" <?= $ta['id']==$ta_id?'selected':'' ?>>
                            <?= e($ta['nama']) ?> Sem.<?= $ta['semester'] ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label">Kelas</label>
                    <select name="kelas" class="form-control">
                        <option value="">&mdash; Pilih Kelas &mdash;</option>
                        <?php foreach ($kelas_list as $k): ?>
                        <option value="<?= $k['id'] ?>" <?= $k['id']==$kelas_id?'selected':'' ?>>
                            <?= e($k['nama_kelas']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn btn-primary w-100" style="border-radius:30px">Tampilkan</button>
                </div>
            </div>
        </div>
    </form>

    <?php if ($role === 'wali_kelas' && empty($kelas_list)): ?>
    <div class="card">
        <div class="card-body empty-state">
            <svg width="48" height="48" fill="none" stroke="#f97316" stroke-width="1.5" viewBox="0 0 24 24">
                <circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/>
            </svg>
            <div style="font-size:1rem;font-weight:700;margin-bottom:6px">Belum Ada Kelas yang Ditugaskan</div>
            <p style="color:#6b7280;font-size:.88rem">Anda belum menjadi wali kelas untuk tahun ajaran ini.</p>
        </div>
    </div>
    <?php elseif ($kelas_id && !empty($siswa_list)): ?>

    <!-- Info bar -->
    <div class="card mb-4" style="border-left:4px solid #f97316">
        <div class="card-body py-3">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-2 text-sm">
                <div class="flex gap-2">
                    <span class="text-gray-400 w-28 flex-shrink-0">Kelas</span>
                    <span class="font-bold">: <?= e($kelas_nama) ?></span>
                </div>
                <div class="flex gap-2">
                    <span class="text-gray-400 w-28 flex-shrink-0">Tahun Ajaran</span>
                    <span class="font-bold">: <?= e($ta_nama) ?></span>
                </div>
                <div class="flex gap-2">
                    <span class="text-gray-400 w-28 flex-shrink-0">Jumlah Murid</span>
                    <span class="font-bold" style="color:#f97316">: <?= count($siswa_list) ?> murid</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <span>Input Absensi Kelas &mdash; <?= e($kelas_nama) ?></span>
            <?php if (!$can_edit): ?>
            <span style="display:inline-flex;align-items:center;gap:5px;background:#fef9c3;border:1px solid #fde047;border-radius:20px;padding:4px 12px;font-size:.75rem;color:#92400e;font-weight:600">
                <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                </svg>
                Lihat Saja
            </span>
            <?php endif; ?>
        </div>
        <form method="POST" action="/absensi?ta=<?= $ta_id ?>&kelas=<?= $kelas_id ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
            <input type="hidden" name="tahun_ajaran_id" value="<?= $ta_id ?>">
            <?php foreach ($siswa_list as $s): ?>
            <input type="hidden" name="siswa_ids[]" value="<?= $s['id'] ?>">
            <?php endforeach; ?>

            <style>
            @media (max-width: 640px) {
                .abs-nis-col { display: none; }
                .abs-name-nis { font-size: .78rem; }
                .abs-input { width: 52px !important; padding: 4px 2px !important; font-size: .82rem !important; }
                .abs-th-s,.abs-th-i,.abs-th-a { width: 60px !important; font-size: .68rem !important; padding: 8px 4px !important; }
                .abs-td-num { padding: 8px 4px !important; }
                .abs-total { font-size: .82rem; }
            }
            </style>
            <div class="table-container" style="overflow-x:auto;-webkit-overflow-scrolling:touch">
                <table class="data-table tbl-no-stack">
                    <thead>
                        <tr>
                            <th style="width:30px">#</th>
                            <th>Nama Murid</th>
                            <th class="abs-nis-col">NIS</th>
                            <th class="text-center abs-th-s" style="width:90px">Sakit</th>
                            <th class="text-center abs-th-i" style="width:90px">Izin</th>
                            <th class="text-center abs-th-a" style="width:90px">Alpa</th>
                            <th class="text-center" style="width:70px">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($siswa_list as $i => $s): ?>
                        <?php $ab = $absensi_map[$s['id']] ?? ['sakit'=>0,'izin'=>0,'alpa'=>0]; ?>
                        <tr>
                            <td class="text-gray-400 text-xs"><?= $i+1 ?></td>
                            <td>
                                <div class="font-semibold abs-name-nis"><?= e($s['nama_lengkap']) ?></div>
                                <div class="text-xs text-gray-400"><?= e($s['nis']) ?></div>
                            </td>
                            <td class="text-gray-500 text-sm abs-nis-col"><?= e($s['nis']) ?></td>
                            <td class="abs-td-num">
                                <input type="number" name="sakit_<?= $s['id'] ?>" min="0" max="999"
                                    class="form-control text-center abs-input abs-row-input"
                                    data-sid="<?= $s['id'] ?>" style="padding:5px"
                                    value="<?= (int)$ab['sakit'] ?>"
                                    <?= !$can_edit ? 'readonly style="background:#f9fafb;cursor:default"' : '' ?>>
                            </td>
                            <td class="abs-td-num">
                                <input type="number" name="izin_<?= $s['id'] ?>" min="0" max="999"
                                    class="form-control text-center abs-input abs-row-input"
                                    data-sid="<?= $s['id'] ?>" style="padding:5px"
                                    value="<?= (int)$ab['izin'] ?>"
                                    <?= !$can_edit ? 'readonly style="background:#f9fafb;cursor:default"' : '' ?>>
                            </td>
                            <td class="abs-td-num">
                                <input type="number" name="alpa_<?= $s['id'] ?>" min="0" max="999"
                                    class="form-control text-center abs-input abs-row-input"
                                    data-sid="<?= $s['id'] ?>" style="padding:5px"
                                    value="<?= (int)$ab['alpa'] ?>"
                                    <?= !$can_edit ? 'readonly style="background:#f9fafb;cursor:default"' : '' ?>>
                            </td>
                            <td class="text-center font-bold text-orange-600 abs-total" id="abs-total-<?= $s['id'] ?>">
                                <?= ((int)$ab['sakit']+(int)$ab['izin']+(int)$ab['alpa']) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($can_edit): ?>
            <div class="p-4 border-t border-gray-100">
                <button type="submit" class="btn btn-primary" style="border-radius:30px">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/>
                        <polyline points="17 21 17 13 7 13 7 21"/>
                    </svg>
                    Simpan Absensi
                </button>
            </div>
            <?php else: ?>
            <div style="padding:10px 16px;background:#fffbeb;border-top:1px solid #fde68a;font-size:.78rem;color:#92400e">
                Anda hanya dapat melihat data absensi kelas ini. Hubungi Wali Kelas untuk mengubah data.
            </div>
            <?php endif; ?>
        </form>
    </div>

    <script>
    document.querySelectorAll('.abs-row-input').forEach(function(el) {
        el.addEventListener('input', function() {
            var sid = this.dataset.sid;
            var s = parseInt(document.querySelector('[name="sakit_'+sid+'"]').value)||0;
            var i = parseInt(document.querySelector('[name="izin_'+sid+'"]').value)||0;
            var a = parseInt(document.querySelector('[name="alpa_'+sid+'"]').value)||0;
            var t = document.getElementById('abs-total-'+sid);
            if (t) t.textContent = s+i+a;
        });
    });
    </script>

    <?php elseif ($kelas_id): ?>
    <div class="card">
        <div class="card-body empty-state"><p>Belum ada murid di kelas ini.</p></div>
    </div>
    <?php else: ?>
    <div class="card">
        <div class="card-body empty-state">
            <svg width="48" height="48" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <rect x="3" y="4" width="18" height="18" rx="2"/>
                <line x1="3" y1="10" x2="21" y2="10"/>
            </svg>
            <p>Pilih kelas untuk menampilkan data absensi.</p>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- ══════ MODAL IMPORT ABSENSI ══════ -->
<div id="modalImportAbsensi" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:9999;align-items:center;justify-content:center">
    <div style="background:#fff;border-radius:16px;padding:28px;width:460px;max-width:95vw;box-shadow:0 20px 60px rgba(0,0,0,.2)">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
            <h3 style="font-size:1rem;font-weight:700;color:#1f2937;margin:0">Import Excel — Absensi</h3>
            <button onclick="document.getElementById('modalImportAbsensi').style.display='none'"
                style="border:none;background:none;cursor:pointer;font-size:1.3rem;color:#9ca3af">&times;</button>
        </div>
        <div style="background:#fff7ed;border:1px solid #fed7aa;border-radius:8px;padding:10px 14px;margin-bottom:16px;font-size:.8rem;color:#9a3412">
            <strong>Format kolom:</strong> No | NIS | Nama Murid | Sakit | Izin | Alpa<br>
            <span style="color:#6b7280">Kolom No dan Nama boleh kosong — yang digunakan untuk mencocokkan adalah <strong>NIS</strong>.</span>
        </div>
        <div style="margin-bottom:16px">
            <a href="/absensi?ta=<?= $ta_id ?>&kelas=<?= $kelas_id ?>&export=template"
               class="btn btn-sm btn-secondary" style="border-radius:30px;border-color:#16a34a;color:#16a34a">
                <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/>
                    <polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                </svg>
                Download Template Kosong
            </a>
        </div>
        <form method="POST" action="/absensi?ta=<?= $ta_id ?>&kelas=<?= $kelas_id ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="import">
            <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
            <input type="hidden" name="tahun_ajaran_id" value="<?= $ta_id ?>">
            <div class="form-group mb-3">
                <label class="form-label">Pilih File Excel (.xlsx)</label>
                <input type="file" name="file_import" accept=".xlsx,.xls,.csv" class="form-control" required>
            </div>
            <div class="flex gap-2 justify-end">
                <button type="button" onclick="document.getElementById('modalImportAbsensi').style.display='none'"
                    class="btn btn-secondary" style="border-radius:30px">Batal</button>
                <button type="submit" class="btn btn-primary" style="border-radius:30px">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/>
                        <polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                    </svg>
                    Import Sekarang
                </button>
            </div>
        </form>
    </div>
</div>
