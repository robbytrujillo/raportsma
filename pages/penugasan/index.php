<?php
/**
 * pages/penugasan/index.php
 * Penugasan Guru ke Mata Pelajaran & Kelas �" admin
 */
require_role(['admin','super_admin']);
require_once __DIR__ . '/../../excel.php';

// -- Export XLSX ------------------------------------------------------------
if (isset($_GET['export'])) {
    $exp_ta_id = (int)($_GET['ta'] ?? 0);
    $exp_where = $exp_ta_id ? 'gmk.tahun_ajaran_id = :ta' : '1=1';
    $exp_params= $exp_ta_id ? [':ta'=>$exp_ta_id] : [];

    $exp_user   = current_user();
    $exp_unit_f = get_user_unit_filter($exp_user);
    if ($exp_unit_f['sql'] !== '') { $exp_where .= ' ' . $exp_unit_f['sql']; }

    $exp_rows = db_query(
        "SELECT u.id as guru_user_id, u.nama_lengkap as nama_guru,
                m.id as mapel_id, m.kode_mapel, m.nama_mapel,
                k.id as kelas_id, k.nama_kelas,
                ta.id as tahun_ajaran_id, ta.nama as ta_nama, ta.semester
         FROM guru_mapel_kelas gmk
         LEFT JOIN users u  ON u.id  = gmk.guru_user_id
         LEFT JOIN mapel m  ON m.id  = gmk.mapel_id
         INNER JOIN kelas k  ON k.id  = gmk.kelas_id
         LEFT JOIN tahun_ajaran ta ON ta.id = gmk.tahun_ajaran_id
         WHERE $exp_where
         ORDER BY u.nama_lengkap, m.nama_mapel, k.nama_kelas",
        $exp_params
    );

    $ta_suffix = $exp_ta_id ? ('_ta'.$exp_ta_id) : '';
    xlsx_template('export_penugasan' . $ta_suffix . '_' . date('Ymd') . '.xlsx', [
        'title'    => 'Export Penugasan Guru -- Raportku',
        'subtitle' => 'Kolom ID dapat digunakan untuk re-import. Kolom Nama hanya untuk referensi.',
        'columns'  => [
            ['header'=>'Guru User ID',    'field'=>'guru_user_id',    'width'=>16, 'required'=>true,  'type'=>'number'],
            ['header'=>'Nama Guru',       'field'=>'nama_guru',       'width'=>32, 'required'=>false, 'type'=>'text','format'=>'@'],
            ['header'=>'Mapel ID',        'field'=>'mapel_id',        'width'=>12, 'required'=>true,  'type'=>'number'],
            ['header'=>'Kode Mapel',      'field'=>'kode_mapel',      'width'=>12, 'required'=>false, 'type'=>'text','format'=>'@'],
            ['header'=>'Nama Mapel',      'field'=>'nama_mapel',      'width'=>28, 'required'=>false, 'type'=>'text','format'=>'@'],
            ['header'=>'Kelas ID',        'field'=>'kelas_id',        'width'=>12, 'required'=>true,  'type'=>'number'],
            ['header'=>'Nama Kelas',      'field'=>'nama_kelas',      'width'=>16, 'required'=>false, 'type'=>'text','format'=>'@'],
            ['header'=>'Tahun Ajaran ID', 'field'=>'tahun_ajaran_id', 'width'=>18, 'required'=>true,  'type'=>'number'],
            ['header'=>'Tahun Ajaran',    'field'=>'ta_nama',         'width'=>18, 'required'=>false, 'type'=>'text','format'=>'@'],
        ],
        'examples' => array_map(fn($r) => [
            $r['guru_user_id'], $r['nama_guru'],
            $r['mapel_id'], $r['kode_mapel'], $r['nama_mapel'],
            $r['kelas_id'], $r['nama_kelas'],
            $r['tahun_ajaran_id'], $r['ta_nama'].' Sem.'.$r['semester'],
        ], $exp_rows),
    ]);
}



// �"��"� Handle POST �"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"�
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Simpan state pencarian agar redirect kembali ke halaman yang sama
    $_ret_ta  = (int)($_POST['_ret_ta']  ?? 0);
    $_ret_q   = trim($_POST['_ret_q']    ?? '');
    $_ret_p   = max(1, (int)($_POST['_ret_p']  ?? 1));
    $_ret_per = (int)($_POST['_ret_per'] ?? 10);
    $_ret_ism = in_array($_POST['_ret_ism'] ?? '', ['reguler','semester']) ? $_POST['_ret_ism'] : '';
    $_ret_params = ['page' => 'penugasan'];
    if ($_ret_ta)        $_ret_params['ta']  = $_ret_ta;
    if ($_ret_ism !== '') $_ret_params['ism'] = $_ret_ism;
    if ($_ret_q !== '')  $_ret_params['q']   = $_ret_q;
    if ($_ret_p > 1)     $_ret_params['p']   = $_ret_p;
    if ($_ret_per !== 10) $_ret_params['per'] = $_ret_per;
    $_back = '/index.php?' . http_build_query($_ret_params);

    if (!verify_csrf()) { flash('error','Token tidak valid.'); header('Location: ' . $_back); exit; }

    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $guru_uid  = (int)($_POST['guru_user_id'] ?? 0);
        $mapel_id  = (int)($_POST['mapel_id'] ?? 0);
        $kelas_id  = (int)($_POST['kelas_id'] ?? 0);
        $ta_id     = (int)($_POST['tahun_ajaran_id'] ?? 0);

        if ($guru_uid && $mapel_id && $kelas_id && $ta_id) {
            try {
                db_execute(
                    'INSERT INTO guru_mapel_kelas (guru_user_id, mapel_id, kelas_id, tahun_ajaran_id) VALUES (:g,:m,:k,:ta)',
                    [':g'=>$guru_uid, ':m'=>$mapel_id, ':k'=>$kelas_id, ':ta'=>$ta_id]
                );
                flash('success','Penugasan berhasil ditambahkan.');
            } catch (\PDOException $e) {
                flash('error','Penugasan sudah ada atau data tidak valid.');
            }
        } else {
            flash('error','Semua field wajib diisi.');
        }
    } elseif ($action === 'update') {
        $id       = (int)($_POST['id'] ?? 0);
        $guru_uid = (int)($_POST['guru_user_id'] ?? 0);
        $mapel_id = (int)($_POST['mapel_id'] ?? 0);
        $kelas_id = (int)($_POST['kelas_id'] ?? 0);
        $ta_id    = (int)($_POST['tahun_ajaran_id'] ?? 0);

        if ($id && $guru_uid && $mapel_id && $kelas_id && $ta_id) {
            try {
                db_execute(
                    'UPDATE guru_mapel_kelas SET guru_user_id=:g, mapel_id=:m, kelas_id=:k, tahun_ajaran_id=:ta WHERE id=:id',
                    [':g'=>$guru_uid, ':m'=>$mapel_id, ':k'=>$kelas_id, ':ta'=>$ta_id, ':id'=>$id]
                );
                flash('success','Penugasan berhasil diperbarui.');
            } catch (\PDOException $e) {
                flash('error','Penugasan sudah ada atau data tidak valid.');
            }
        } else {
            flash('error','Semua field wajib diisi.');
        }
    } elseif ($action === 'delete') {
        db_execute('DELETE FROM guru_mapel_kelas WHERE id = :id', [':id'=>(int)$_POST['id']]);
        flash('success','Penugasan dihapus.');
    } elseif ($action === 'duplikasi_penugasan') {
        $ta_sumber = (int)($_POST['ta_sumber'] ?? 0);
        $ta_tujuan = (int)($_POST['ta_tujuan'] ?? 0);

        if (!$ta_sumber || !$ta_tujuan || $ta_sumber === $ta_tujuan) {
            flash('error', 'Pilih tahun ajaran sumber dan tujuan yang berbeda.');
            header('Location: /penugasan'); exit;
        }

        // Ambil semua kelas di tujuan beserta pasangannya di sumber (berdasarkan nama_kelas sama)
        // Kelas baru di semester tujuan sudah harus ada (dari duplikasi kelas)
        $kelas_map = [];  // kelas_id_lama => kelas_id_baru
        $kelas_tujuan = db_query(
            'SELECT k_tujuan.id as id_baru, k_sumber.id as id_lama
             FROM kelas k_tujuan
             INNER JOIN kelas k_sumber
                ON k_sumber.nama_kelas = k_tujuan.nama_kelas
               AND k_sumber.tahun_ajaran_id = :ta_sumber
             WHERE k_tujuan.tahun_ajaran_id = :ta_tujuan',
            [':ta_sumber' => $ta_sumber, ':ta_tujuan' => $ta_tujuan]
        );
        foreach ($kelas_tujuan as $km) {
            $kelas_map[(int)$km['id_lama']] = (int)$km['id_baru'];
        }

        if (empty($kelas_map)) {
            flash('error', 'Tidak ditemukan kelas di semester tujuan. Duplikasi kelas terlebih dahulu via menu Kelas.');
            header('Location: /penugasan?ta=' . $ta_sumber); exit;
        }

        // Ambil semua penugasan dari semester sumber
        $penugasan_sumber = db_query(
            'SELECT * FROM guru_mapel_kelas WHERE tahun_ajaran_id = :ta',
            [':ta' => $ta_sumber]
        );

        $dup_count  = 0;
        $lewat_count = 0;
        foreach ($penugasan_sumber as $p) {
            $kelas_lama = (int)$p['kelas_id'];
            if (!isset($kelas_map[$kelas_lama])) { $lewat_count++; continue; }

            $kelas_baru = $kelas_map[$kelas_lama];
            // Cek apakah penugasan sudah ada
            $exist = db_row(
                'SELECT id FROM guru_mapel_kelas
                 WHERE guru_user_id=:g AND mapel_id=:m AND kelas_id=:k AND tahun_ajaran_id=:ta',
                [':g'=>$p['guru_user_id'], ':m'=>$p['mapel_id'], ':k'=>$kelas_baru, ':ta'=>$ta_tujuan]
            );
            if ($exist) { $lewat_count++; continue; }

            try {
                db_execute(
                    'INSERT INTO guru_mapel_kelas (guru_user_id, mapel_id, kelas_id, tahun_ajaran_id)
                     VALUES (:g, :m, :k, :ta)',
                    [':g'=>$p['guru_user_id'], ':m'=>$p['mapel_id'], ':k'=>$kelas_baru, ':ta'=>$ta_tujuan]
                );
                $dup_count++;
            } catch (\PDOException $e) {
                $lewat_count++;
            }
        }

        if ($dup_count === 0 && $lewat_count > 0) {
            flash('info', "Semua {$lewat_count} penugasan sudah ada di semester tujuan — tidak ada yang baru ditambahkan.");
        } elseif ($dup_count === 0) {
            flash('error', 'Tidak ada penugasan yang berhasil diduplikasi. Pastikan kelas di semester tujuan sudah dibuat via menu Kelas → Duplikasi Semester.');
        } else {
            $msg = "Berhasil menduplikasi {$dup_count} penugasan ke semester tujuan.";
            if ($lewat_count) $msg .= " ({$lewat_count} dilewati karena sudah ada.)";
            flash('success', $msg);
        }
        header('Location: /penugasan?ta=' . $ta_tujuan); exit;
    }
    header('Location: ' . $_back); exit;
}

$ta_aktif   = db_row('SELECT * FROM tahun_ajaran WHERE is_aktif = 1 LIMIT 1');
$ta_id      = (int)($_GET['ta'] ?? ($ta_aktif['id'] ?? 0));
$search_p   = trim($_GET['q'] ?? '');

$user       = current_user();
$_unit_f    = get_user_unit_filter($user);
$_unit_sql  = $_unit_f['sql'];
$_gunit_f   = get_user_unit_filter($user, 'g');

// Periksa apakah admin sudah diset unit-nya
$_admin_unit_belum_diset = ($user['role'] === 'admin')
    && !db_row('SELECT id FROM guru WHERE user_id = :uid', [':uid' => $user['id']]);

// Guru: filter per unit (admin putri hanya lihat guru unit putri/campuran)
$_guru_where = "u.role IN ('guru','wali_kelas')";
if ($_gunit_f['sql'] !== '') { $_guru_where .= ' ' . $_gunit_f['sql']; }
$guru_list  = db_query("SELECT u.id, u.nama_lengkap FROM users u LEFT JOIN guru g ON g.user_id = u.id WHERE {$_guru_where} ORDER BY u.nama_lengkap");
// Pisah mapel reguler vs khusus semester untuk optgroup di modal
$mapel_list_reguler  = db_query("SELECT id, nama_mapel, kode_mapel, is_semester FROM mapel WHERE is_semester=0 ORDER BY kelompok, urutan, nama_mapel");
$mapel_list_semester = db_query("SELECT id, nama_mapel, kode_mapel, is_semester FROM mapel WHERE is_semester=1 ORDER BY kelompok, urutan, nama_mapel");
$mapel_list = array_merge($mapel_list_reguler, $mapel_list_semester);
$kelas_list = db_query("SELECT * FROM kelas k WHERE k.tahun_ajaran_id = :ta {$_unit_sql} ORDER BY k.nama_kelas", [':ta'=>$ta_id]);
$ta_list    = db_query('SELECT * FROM tahun_ajaran ORDER BY id DESC');

// �"��"� Build where untuk filter �"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"�
// Tab filter: ?ism=all|reguler|semester (default: all)
$ism_tab = in_array($_GET['ism'] ?? '', ['reguler','semester']) ? $_GET['ism'] : 'all';


$where_p  = 'gmk.tahun_ajaran_id = :ta';
$params_p = [':ta' => $ta_id];

// Filter unit: daftar penugasan difilter berdasarkan unit kelas
if ($_unit_sql !== '') {
    $where_p .= ' ' . $_unit_sql;
}

// Filter tab is_semester
if ($ism_tab === 'reguler') {
    $where_p .= ' AND m.is_semester = 0';
} elseif ($ism_tab === 'semester') {
    $where_p .= ' AND m.is_semester = 1';
}

if ($search_p) {
    $where_p           .= ' AND (u.nama_lengkap LIKE :q1 OR m.nama_mapel LIKE :q2 OR k.nama_kelas LIKE :q3)';
    $params_p[':q1']    = "%$search_p%";
    $params_p[':q2']    = "%$search_p%";
    $params_p[':q3']    = "%$search_p%";
}

// �"��"� Paginasi �"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"��"�
$per_opts = [10, 25, 50, 100];
$per      = in_array((int)($_GET['per'] ?? 0), $per_opts) ? (int)$_GET['per'] : 10;
$page_n   = max(1, (int)($_GET['p'] ?? 1));
$offset   = ($page_n - 1) * $per;

$total_p = (int)(db_row(
    "SELECT COUNT(*) as n
     FROM guru_mapel_kelas gmk
     LEFT JOIN users u ON u.id = gmk.guru_user_id
     LEFT JOIN mapel m ON m.id = gmk.mapel_id
     INNER JOIN kelas k ON k.id = gmk.kelas_id
     WHERE $where_p",
    $params_p
)['n'] ?? 0);
$pages_p = max(1, (int)ceil($total_p / $per));
if ($page_n > $pages_p) $page_n = $pages_p;
$offset  = ($page_n - 1) * $per;

$penugasan = db_query(
    "SELECT gmk.*, u.nama_lengkap as nama_guru, m.nama_mapel, m.kode_mapel, m.is_semester, k.nama_kelas
     FROM guru_mapel_kelas gmk
     LEFT JOIN users u ON u.id = gmk.guru_user_id
     LEFT JOIN mapel m ON m.id = gmk.mapel_id
     INNER JOIN kelas k ON k.id = gmk.kelas_id
     WHERE $where_p
     ORDER BY m.is_semester, u.nama_lengkap, m.nama_mapel
     LIMIT $per OFFSET $offset",
    $params_p
);
$qstr_p = http_build_query(['page'=>'penugasan','ta'=>$ta_id,'ism'=>$ism_tab,'q'=>$search_p,'per'=>$per]);
?>
<div class="page-content">
    <div class="page-header">
        <div>
            <h1 class="page-title">Penugasan Guru</h1>
            <p class="page-subtitle">Atur guru mengajar mata pelajaran di kelas tertentu
                <?php if ($_unit_f['units']): ?>
                &mdash; <span class="badge <?= $_unit_f['units'][0]==='putra' ? 'badge-blue' : 'badge-orange' ?>"
                    style="font-size:.75rem">
                    Unit <?= ucfirst($_unit_f['units'][0]) ?>
                </span>
                <?php endif; ?>
            </p>
        </div>
        <div class="flex gap-2">
            <a href="/penugasan?export=1&ta=<?= $ta_id ?>" class="btn btn-secondary" style="border-radius: 30px">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4" />
                    <polyline points="7 10 12 15 17 10" />
                    <line x1="12" y1="15" x2="12" y2="3" />
                </svg>
                Export
            </a>
            <a href="/penugasan.import" class="btn btn-secondary" style="border-radius: 30px">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4" />
                    <polyline points="17 8 12 3 7 8" />
                    <line x1="12" y1="3" x2="12" y2="15" />
                </svg>
                Import
            </a>
            <button onclick="Modal.open('modalDuplikasiPenugasan')" class="btn btn-secondary"
                style="border-radius: 30px">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <rect x="9" y="9" width="13" height="13" rx="2" ry="2" />
                    <path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1" />
                </svg>
                Duplikasi Semester
            </button>
            <button onclick="Modal.open('modalPenugasan')" class="btn btn-primary" style="border-radius: 30px">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <line x1="12" y1="5" x2="12" y2="19" />
                    <line x1="5" y1="12" x2="19" y2="12" />
                </svg>
                Tambah Penugasan
            </button>
        </div>
    </div>

    <?php if (!empty($_admin_unit_belum_diset)): ?>
    <div class="alert alert-danger mb-4" style="border-radius:10px">
        ⚠️ <strong>Unit akun belum diset.</strong>
        Akun Admin ini belum memiliki unit yang dikonfigurasi, sehingga filter data menggunakan default (Putra).
        Silakan <a href="/users" style="text-decoration:underline;font-weight:600">atur unit di Data Pengguna → Edit
            akun ini</a>.
    </div>
    <?php endif; ?>

    <!-- Filter TA + Tab Reguler/Semester -->
    <div class="flex items-start justify-between flex-wrap gap-3 mb-4">
        <div class="flex gap-2 flex-wrap">
            <?php foreach ($ta_list as $ta): ?>
            <a href="/penugasan?ta=<?= $ta['id'] ?>&ism=<?= $ism_tab ?>&per=<?= $per ?>"
                class="badge text-sm py-1 px-3 <?= $ta['id']==$ta_id ? 'badge-orange' : 'badge-gray' ?>"
                style="text-decoration:none;cursor:pointer">
                <?= e($ta['nama']) ?> Sem.<?= $ta['semester'] ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Tab Mapel Reguler / Semester -->
    <div style="display:flex;gap:0;margin-bottom:16px;border-bottom:2px solid #e5e7eb">
        <a href="/penugasan?ta=<?= $ta_id ?>&ism=all&per=<?= $per ?>"
           style="padding:9px 20px;font-size:.88rem;font-weight:600;text-decoration:none;
                  border-bottom:3px solid <?= $ism_tab==='all' ? '#f97316' : 'transparent' ?>;margin-bottom:-2px;
                  color:<?= $ism_tab==='all' ? '#f97316' : '#6b7280' ?>">
            Semua Penugasan
        </a>
        <a href="/penugasan?ta=<?= $ta_id ?>&ism=reguler&per=<?= $per ?>"
           style="padding:9px 20px;font-size:.88rem;font-weight:600;text-decoration:none;
                  border-bottom:3px solid <?= $ism_tab==='reguler' ? '#2563eb' : 'transparent' ?>;margin-bottom:-2px;
                  color:<?= $ism_tab==='reguler' ? '#2563eb' : '#6b7280' ?>">
            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                 style="vertical-align:-2px;margin-right:4px">
                <path d="M2 3h6a4 4 0 014 4v14a3 3 0 00-3-3H2z"/>
                <path d="M22 3h-6a4 4 0 00-4 4v14a3 3 0 013-3h7z"/>
            </svg>
            Mapel Reguler
        </a>
        <a href="/penugasan?ta=<?= $ta_id ?>&ism=semester&per=<?= $per ?>"
           style="padding:9px 20px;font-size:.88rem;font-weight:600;text-decoration:none;
                  border-bottom:3px solid <?= $ism_tab==='semester' ? '#7c3aed' : 'transparent' ?>;margin-bottom:-2px;
                  color:<?= $ism_tab==='semester' ? '#7c3aed' : '#6b7280' ?>">
            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                 style="vertical-align:-2px;margin-right:4px">
                <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
            </svg>
            Mapel Khusus Semester
            <?php
            $cnt_sem = (int)(db_row(
                "SELECT COUNT(*) as n FROM guru_mapel_kelas gmk
                 INNER JOIN mapel m ON m.id=gmk.mapel_id
                 INNER JOIN kelas k ON k.id=gmk.kelas_id
                 WHERE gmk.tahun_ajaran_id=:ta AND m.is_semester=1" . ($_unit_sql ? ' '.$_unit_sql : ''),
                [':ta'=>$ta_id]
            )['n'] ?? 0);
            ?>
            <span style="background:<?= $ism_tab==='semester' ? '#7c3aed' : '#e5e7eb' ?>;
                   color:<?= $ism_tab==='semester' ? '#fff' : '#6b7280' ?>;
                   border-radius:30px;padding:1px 8px;font-size:.75rem;margin-left:4px">
                <?= $cnt_sem ?>
            </span>
        </a>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="index.php" class="flex gap-2 flex-wrap items-end">
                <input type="hidden" name="page" value="penugasan">
                <input type="hidden" name="ta"   value="<?= $ta_id ?>">
                <input type="hidden" name="ism"  value="<?= $ism_tab ?>">
                <div>
                    <label class="form-label">Cari</label>
                    <input type="text" name="q" placeholder="Guru / mapel / kelas..." value="<?= e($search_p) ?>"
                        class="form-control" style="max-width:240px; border-radius: 30px;">
                </div>
                <div>
                    <label class="form-label">Tampil</label>
                    <select name="per" class="form-control" style="width:90px; border-radius: 30px"
                        onchange="this.form.submit()">
                        <?php foreach ([10,25,50,100] as $opt): ?>
                        <option value="<?= $opt ?>" <?= $per===$opt?'selected':'' ?>><?= $opt ?>/hal</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm" style="border-radius: 30px">Cari</button>
                    <?php if ($search_p || $per !== 10): ?><a href="/penugasan?ta=<?= $ta_id ?>"
                        class="btn btn-secondary btn-sm" style="border-radius: 30px;">Reset</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <span>Daftar Penugasan</span>
            <span class="text-sm text-gray-500"><?= $total_p ?> penugasan</span>
        </div>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Guru</th>
                        <th>Mata Pelajaran</th>
                        <th>Kelas</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($penugasan)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-8 text-gray-400">Belum ada penugasan untuk tahun ajaran
                            ini.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($penugasan as $i => $p): ?>
                    <tr>
                        <td class="text-gray-400 text-xs"><?= $offset + $i + 1 ?></td>
                        <td class="font-semibold"><?= e($p['nama_guru']) ?></td>
                        <td>
                            <?php if ($p['kode_mapel']): ?>
                            <span class="badge badge-gray text-xs"
                                style="font-family:monospace;margin-right:4px"><?= e($p['kode_mapel']) ?></span>
                            <?php endif; ?>
                            <?= e($p['nama_mapel']) ?>
                            <?php if (!empty($p['is_semester'])): ?>
                            <span class="badge" style="background:#ede9fe;color:#7c3aed;font-size:.7rem;margin-left:4px;border-radius:30px;padding:1px 7px">SAS</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge badge-blue"><?= e($p['nama_kelas']) ?></span></td>
                        <td>
                            <div class="flex gap-1">
                                <button onclick='editPenugasan(<?= json_encode([
                                    'id'              => $p['id'],
                                    'guru_user_id'    => $p['guru_user_id'],
                                    'mapel_id'        => $p['mapel_id'],
                                    'kelas_id'        => $p['kelas_id'],
                                    'tahun_ajaran_id' => $p['tahun_ajaran_id'],
                                ]) ?>)' class="btn btn-sm btn-secondary" style="border-radius:30px">Edit</button>
                                <form method="POST" action="/penugasan" style="display:inline"
                                    onsubmit="return confirm('Hapus penugasan ini?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="_ret_ta" value="<?= $ta_id ?>">
                                    <input type="hidden" name="_ret_ism" value="<?= e($ism_tab) ?>">
                                    <input type="hidden" name="_ret_q" value="<?= e($search_p) ?>">
                                    <input type="hidden" name="_ret_p" value="<?= $page_n ?>">
                                    <input type="hidden" name="_ret_per" value="<?= $per ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger"
                                        style="border-radius: 30px">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Paginasi -->
        <?php if ($pages_p > 1): ?>
        <div class="flex items-center justify-between px-4 py-3 border-t border-gray-100 pagination-wrap">
            <span class="text-sm text-gray-500">Halaman <?= $page_n ?> dari <?= $pages_p ?> (<?= $total_p ?>
                penugasan)</span>
            <div class="pagination">
                <a href="?<?= $qstr_p ?>&p=<?= max(1,$page_n-1) ?>" class="page-link <?= $page_n<=1?'disabled':'' ?>"
                    style="border-radius: 30px;">
                    < Prev</a>
                        <?php
          $start = max(1, $page_n - 3); $end = min($pages_p, $page_n + 3);
          if ($start > 1): ?><a href="?<?= $qstr_p ?>&p=1" class="page-link">1</a><?php
            if ($start > 2): ?><span class="page-link disabled">...</span><?php endif;
          endif;
          for ($pi = $start; $pi <= $end; $pi++):
        ?><a href="?<?= $qstr_p ?>&p=<?= $pi ?>" class="page-link <?= $pi===$page_n?'active':'' ?>"><?= $pi ?></a><?php
          endfor;
          if ($end < $pages_p):
            if ($end < $pages_p - 1): ?><span class="page-link disabled">...</span><?php endif;
            ?><a href="?<?= $qstr_p ?>&p=<?= $pages_p ?>" class="page-link"><?= $pages_p ?></a><?php
          endif;
        ?>
                        <a href="?<?= $qstr_p ?>&p=<?= min($pages_p,$page_n+1) ?>"
                            class="page-link <?= $page_n>=$pages_p?'disabled':'' ?> " style="border-radius: 30px;">Next
                            ></a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah / Edit Penugasan -->
<div class="modal-overlay" id="modalPenugasan">
    <div class="modal">
        <div class="modal-header">
            <span id="modalPenugasanTitle">Tambah Penugasan Guru</span>
            <button onclick="Modal.close('modalPenugasan')"
                class="text-gray-400 hover:text-gray-700 text-2xl leading-none">&times;</button>
        </div>
        <form method="POST" action="/penugasan">
            <?= csrf_field() ?>
            <input type="hidden" name="_ret_ta" value="<?= $ta_id ?>">
            <input type="hidden" name="_ret_ism" value="<?= e($ism_tab) ?>">
            <input type="hidden" name="_ret_q" value="<?= e($search_p) ?>">
            <input type="hidden" name="_ret_p" value="<?= $page_n ?>">
            <input type="hidden" name="_ret_per" value="<?= $per ?>">
            <input type="hidden" name="action" id="penugasanAction" value="save">
            <input type="hidden" name="id" id="penugasanId" value="">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Guru <span class="text-red-500">*</span></label>
                    <select name="guru_user_id" id="penugasanGuru" class="form-control" required>
                        <option value="">-- Pilih Guru --</option>
                        <?php foreach ($guru_list as $g): ?>
                        <option value="<?= $g['id'] ?>"><?= e($g['nama_lengkap']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Mata Pelajaran <span class="text-red-500">*</span></label>
                    <select name="mapel_id" id="penugasanMapel" class="form-control" required>
                        <option value="">-- Pilih Mata Pelajaran --</option>
                        <?php if (!empty($mapel_list_reguler)): ?>
                        <optgroup id="optgroupReguler" label="📚 Mapel Reguler (Bulanan / ASTS)">
                            <?php foreach ($mapel_list_reguler as $m): ?>
                            <option value="<?= $m['id'] ?>" data-ism="0">
                                <?= $m['kode_mapel'] ? '['.e($m['kode_mapel']).'] ' : '' ?><?= e($m['nama_mapel']) ?>
                            </option>
                            <?php endforeach; ?>
                        </optgroup>
                        <?php endif; ?>
                        <?php if (!empty($mapel_list_semester)): ?>
                        <optgroup id="optgroupSemester" label="⭐ Mapel Khusus Semester (SAS)">
                            <?php foreach ($mapel_list_semester as $m): ?>
                            <option value="<?= $m['id'] ?>" data-ism="1">
                                <?= $m['kode_mapel'] ? '['.e($m['kode_mapel']).'] ' : '' ?><?= e($m['nama_mapel']) ?>
                            </option>
                            <?php endforeach; ?>
                        </optgroup>
                        <?php endif; ?>
                    </select>
                    <div id="hintMapelGroup" style="font-size:.75rem;margin-top:4px"></div>
                </div>
                <div class="form-group">
                    <label class="form-label">Kelas <span class="text-red-500">*</span></label>
                    <select name="kelas_id" id="penugasanKelas" class="form-control" required>
                        <option value="">-- Pilih Kelas --</option>
                        <?php foreach ($kelas_list as $k): ?>
                        <option value="<?= $k['id'] ?>"><?= e($k['nama_kelas']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Tahun Ajaran <span class="text-red-500">*</span></label>
                    <select name="tahun_ajaran_id" id="penugasanTA" class="form-control" required>
                        <?php foreach ($ta_list as $ta): ?>
                        <option value="<?= $ta['id'] ?>" <?= $ta['id']==$ta_id?'selected':'' ?>>
                            <?= e($ta['nama']) ?> Sem.<?= $ta['semester'] ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="Modal.close('modalPenugasan')" class="btn btn-secondary"
                    style="border-radius: 30px;">Batal</button>
                <button type="submit" class="btn btn-primary" style="border-radius: 30px;">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>

// Tab aktif dari PHP
var ismTab = '<?= $ism_tab ?>';

/**
 * Filter optgroup di dropdown mapel sesuai konteks:
 * - mode 'tambah': ikuti tab aktif (ism=reguler → sembunyikan SAS, ism=semester → sembunyikan Reguler)
 * - mode 'edit'  : tampilkan semua (mapel yang diedit bisa dari kelompok manapun)
 */
function filterMapelGroup(mode) {
    var selReg = document.getElementById('optgroupReguler');
    var selSem = document.getElementById('optgroupSemester');
    var hint   = document.getElementById('hintMapelGroup');

    if (mode === 'edit' || ismTab === 'all') {
        // Tampilkan semua optgroup
        if (selReg) selReg.style.display = '';
        if (selSem) selSem.style.display = '';
        hint.innerHTML = '';
        return;
    }

    if (ismTab === 'semester') {
        // Tab Mapel Khusus Semester — sembunyikan reguler
        if (selReg) selReg.style.display = 'none';
        if (selSem) selSem.style.display = '';
        hint.innerHTML = '<span style="color:#7c3aed">⭐ Menampilkan mapel <strong>Khusus Semester (SAS)</strong> saja</span>';
    } else if (ismTab === 'reguler') {
        // Tab Mapel Reguler — sembunyikan semester
        if (selReg) selReg.style.display = '';
        if (selSem) selSem.style.display = 'none';
        hint.innerHTML = '<span style="color:#2563eb">📚 Menampilkan mapel <strong>Reguler (Bulanan/ASTS)</strong> saja</span>';
    }
}

function editPenugasan(data) {
    document.getElementById('modalPenugasanTitle').textContent = 'Edit Penugasan Guru';
    document.getElementById('penugasanAction').value = 'update';
    document.getElementById('penugasanId').value = data.id;
    document.getElementById('penugasanGuru').value = data.guru_user_id;
    document.getElementById('penugasanMapel').value = data.mapel_id;
    document.getElementById('penugasanKelas').value = data.kelas_id;
    document.getElementById('penugasanTA').value = data.tahun_ajaran_id;
    filterMapelGroup('edit'); // edit: tampilkan semua
    Modal.open('modalPenugasan');
}

// Reset modal ke mode "Tambah" saat ditutup
document.getElementById('modalPenugasan').addEventListener('click', function(e) {
    if (e.target === this) resetPenugasanModal();
});
document.querySelector('#modalPenugasan .modal-header button').addEventListener('click', resetPenugasanModal);

function resetPenugasanModal() {
    document.getElementById('modalPenugasanTitle').textContent = 'Tambah Penugasan Guru';
    document.getElementById('penugasanAction').value = 'save';
    document.getElementById('penugasanId').value = '';
    document.getElementById('penugasanGuru').value = '';
    document.getElementById('penugasanMapel').value = '';
    document.getElementById('penugasanKelas').value = '';
    document.getElementById('penugasanTA').value = '<?= $ta_id ?>';
    filterMapelGroup('tambah'); // tambah: ikuti tab aktif
}

// Tombol "+ Tambah Penugasan" langsung filter sesuai tab
document.querySelector('[onclick="Modal.open(\'modalPenugasan\')"]')
    .addEventListener('click', function() {
        setTimeout(function(){ filterMapelGroup('tambah'); }, 50);
    });
</script>

<!-- Modal Duplikasi Penugasan -->
<div class="modal-overlay" id="modalDuplikasiPenugasan">
    <div class="modal" style="max-width:440px">
        <div class="modal-header">
            <span>Duplikasi Penugasan ke Semester Lain</span>
            <button onclick="Modal.close('modalDuplikasiPenugasan')"
                class="text-gray-400 hover:text-gray-700 text-2xl leading-none">&times;</button>
        </div>
        <form method="POST" action="/penugasan">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="duplikasi_penugasan">
            <input type="hidden" name="_ret_ta" value="<?= $ta_id ?>">
            <input type="hidden" name="_ret_ism" value="<?= e($ism_tab) ?>">
            <input type="hidden" name="_ret_q" value="">
            <input type="hidden" name="_ret_p" value="1">
            <input type="hidden" name="_ret_per" value="10">
            <div class="modal-body">
                <div
                    style="background:#fff7ed;border:1px solid #fed7aa;border-radius:8px;padding:12px 14px;margin-bottom:16px;font-size:.85rem;color:#92400e;line-height:1.6">
                    <strong>Apa yang diduplikasi:</strong> Penugasan guru (guru → mapel → kelas) dari semester sumber
                    akan disalin ke semester tujuan.<br>
                    <strong>Syarat:</strong> Kelas di semester tujuan harus sudah ada (duplikasi kelas terlebih dahulu
                    via menu Kelas).<br>
                    <strong>Tidak termasuk:</strong> nilai dan data raport.
                </div>
                <div class="form-group">
                    <label class="form-label">Sumber <span class="text-red-500">*</span>
                        <span class="text-gray-400 font-normal">(penugasan akan disalin dari)</span>
                    </label>
                    <select name="ta_sumber" id="dupPenugasanSumber" class="form-control" required
                        onchange="dupPenugasanUpdateInfo()">
                        <option value="">-- Pilih Semester Sumber --</option>
                        <?php foreach ($ta_list as $ta): ?>
                        <option value="<?= $ta['id'] ?>" <?= $ta['id']==$ta_id ? 'selected' : '' ?>>
                            <?= e($ta['nama']) ?> Sem.<?= $ta['semester'] ?>
                            (<?= $ta['semester']==1 ? 'Ganjil' : 'Genap' ?>)
                            <?= $ta['is_aktif'] ? ' — Aktif' : '' ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Tujuan <span class="text-red-500">*</span>
                        <span class="text-gray-400 font-normal">(semester yang akan diisi)</span>
                    </label>
                    <select name="ta_tujuan" id="dupPenugasanTujuan" class="form-control" required
                        onchange="dupPenugasanUpdateInfo()">
                        <option value="">-- Pilih Semester Tujuan --</option>
                        <?php foreach ($ta_list as $ta): ?>
                        <option value="<?= $ta['id'] ?>">
                            <?= e($ta['nama']) ?> Sem.<?= $ta['semester'] ?>
                            (<?= $ta['semester']==1 ? 'Ganjil' : 'Genap' ?>)
                            <?= $ta['is_aktif'] ? ' — Aktif' : '' ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="dupPenugasanWarning"
                    style="display:none;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:10px 14px;font-size:.84rem;color:#991b1b">
                    ⚠️ Sumber dan tujuan tidak boleh sama.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="Modal.close('modalDuplikasiPenugasan')" class="btn btn-secondary"
                    style="border-radius: 30px">Batal</button>
                <button type="submit" id="dupPenugasanSubmit" class="btn btn-primary" style="border-radius: 30px">
                    Duplikasi Sekarang
                </button>
            </div>
        </form>
    </div>
</div>
<script>
function dupPenugasanUpdateInfo() {
    var s = document.getElementById('dupPenugasanSumber').value;
    var t = document.getElementById('dupPenugasanTujuan').value;
    var warn = document.getElementById('dupPenugasanWarning');
    var btn = document.getElementById('dupPenugasanSubmit');
    if (s && t && s === t) {
        warn.style.display = 'block';
        btn.disabled = true;
    } else {
        warn.style.display = 'none';
        btn.disabled = false;
    }
}
</script>