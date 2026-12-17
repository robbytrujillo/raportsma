<?php
/**
 * pages/mapel/index.php
 * Daftar Mata Pelajaran — admin
 * Tab 1: Mapel Reguler (is_semester = 0)
 * Tab 2: Mapel Khusus Semester — nama Arab, merger nilai
 * Tab 3: Mapel Term (kelompok Diniyah/National/Pearson — khusus Global Term report)
 */
require_role(['admin','super_admin']);
require_once __DIR__ . '/../../excel.php';

// ── Export XLSX ────────────────────────────────────────────────────────────
if (isset($_GET['export'])) {
    $rows = db_query('SELECT nama_mapel, nama_arab, kode_mapel, kelompok, parent_id, sub_label, urutan, is_semester, merged_from FROM mapel ORDER BY is_semester, kelompok, urutan, nama_mapel');
    xlsx_template('export_mapel_' . date('Ymd') . '.xlsx', [
        'title'    => 'Export Mata Pelajaran -- Raportku',
        'subtitle' => 'Kolom merah = wajib saat re-import',
        'columns'  => [
            ['header'=>'Nama Mapel',      'field'=>'nama_mapel',  'width'=>32,'required'=>true,  'type'=>'text','format'=>'@'],
            ['header'=>'Nama Arab/Latin', 'field'=>'nama_arab',   'width'=>28,'required'=>false, 'type'=>'text','format'=>'@',
             'note'=>'Nama Arab atau terjemahan untuk rapor diniyah. Contoh: الفقه'],
            ['header'=>'Kode Mapel',      'field'=>'kode_mapel',  'width'=>12,'required'=>false, 'type'=>'text','format'=>'@'],
            ['header'=>'Kelompok',        'field'=>'kelompok',    'width'=>18,'required'=>true,  'type'=>'dropdown',
             'dropdown'=>['A','A (Wajib)','B','C','C Pilihan','D','Muatan Lokal']],
            ['header'=>'Parent ID',       'field'=>'parent_id',   'width'=>12,'required'=>false, 'type'=>'number'],
            ['header'=>'Sub Label',       'field'=>'sub_label',   'width'=>10,'required'=>false, 'type'=>'text','format'=>'@'],
            ['header'=>'Urutan',          'field'=>'urutan',      'width'=>10,'required'=>false, 'type'=>'number'],
            ['header'=>'Khusus Semester', 'field'=>'is_semester', 'width'=>14,'required'=>false, 'type'=>'number',
             'note'=>'1 = khusus semester, 0 = reguler'],
            ['header'=>'Merged From',     'field'=>'merged_from', 'width'=>20,'required'=>false, 'type'=>'text','format'=>'@',
             'note'=>'JSON: [1,2,3] — ID mapel sumber yang dirata-rata'],
        ],
        'examples' => array_map(fn($r) => [
            $r['nama_mapel'], $r['nama_arab'], $r['kode_mapel'], $r['kelompok'],
            $r['parent_id'], $r['sub_label'], $r['urutan'], $r['is_semester'], $r['merged_from'],
        ], $rows),
    ]);
}

// ── Handle POST ────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { flash('error','Token tidak valid.'); header('Location: /mapel'); exit; }

    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $nama        = trim($_POST['nama_mapel'] ?? '');
        $nama_arab   = trim($_POST['nama_arab'] ?? '') ?: null;
        $kode        = trim($_POST['kode_mapel'] ?? '');
        $kelompok    = $_POST['kelompok'] ?? 'A';
        $parent_id   = ($_POST['parent_id'] ?? '') ?: null;
        $sub_label   = trim($_POST['sub_label'] ?? '') ?: null;
        $urutan      = (int)($_POST['urutan'] ?? 0);
        $is_semester = isset($_POST['is_semester']) ? 1 : 0;
        $halaman_sem_raw = $_POST['halaman_sem'] ?? '2b';
        $halaman_sem     = in_array($halaman_sem_raw, ['2a', '2b', 'both']) ? $halaman_sem_raw : '2b';

        // merged_from: validasi JSON array of int
        $merged_raw  = trim($_POST['merged_from'] ?? '');
        $merged_from = null;
        if ($merged_raw) {
            $decoded = json_decode($merged_raw, true);
            if (is_array($decoded) && !empty($decoded)) {
                $merged_from = json_encode(array_values(array_map('intval', $decoded)));
            }
        }

        $mid = (int)($_POST['id'] ?? 0);
        if ($nama) {
            if ($mid) {
                db_execute(
                    'UPDATE mapel SET nama_mapel=:n, nama_arab=:na, kode_mapel=:k, kelompok=:g,
                     parent_id=:pid, sub_label=:sl, urutan=:u, is_semester=:ism, halaman_sem=:hs, merged_from=:mf
                     WHERE id=:id',
                    [':n'=>$nama,':na'=>$nama_arab,':k'=>$kode,':g'=>$kelompok,
                     ':pid'=>$parent_id,':sl'=>$sub_label,':u'=>$urutan,
                     ':ism'=>$is_semester,':hs'=>$halaman_sem,':mf'=>$merged_from,':id'=>$mid]
                );
                flash('success','Mata pelajaran diperbarui.');
            } else {
                db_execute(
                    'INSERT INTO mapel (nama_mapel, nama_arab, kode_mapel, kelompok, parent_id, sub_label, urutan, is_semester, halaman_sem, merged_from)
                     VALUES (:n,:na,:k,:g,:pid,:sl,:u,:ism,:hs,:mf)',
                    [':n'=>$nama,':na'=>$nama_arab,':k'=>$kode,':g'=>$kelompok,
                     ':pid'=>$parent_id,':sl'=>$sub_label,':u'=>$urutan,
                     ':ism'=>$is_semester,':hs'=>$halaman_sem,':mf'=>$merged_from]
                );
                flash('success','Mata pelajaran ditambahkan.');
            }
        }
    } elseif ($action === 'delete') {
        db_execute('DELETE FROM mapel WHERE id = :id', [':id'=>(int)$_POST['id']]);
        flash('success','Mata pelajaran dihapus.');
    } elseif ($action === 'seed_term') {
        // Seed 12 mapel Term default — skip jika nama + kelompok sudah ada (idempotent)
        $seed_mapel = [
            // Diniyah
            ['nama'=>'Tawheed',           'kode'=>'TWH-TERM', 'kelompok'=>'Diniyah',  'urutan'=>1],
            ['nama'=>'Fiqh',              'kode'=>'FQH-TERM', 'kelompok'=>'Diniyah',  'urutan'=>2],
            ['nama'=>'Manners and Morals','kode'=>'MNR-TERM', 'kelompok'=>'Diniyah',  'urutan'=>3],
            ['nama'=>'Tafseer',           'kode'=>'TFS-TERM', 'kelompok'=>'Diniyah',  'urutan'=>4],
            ['nama'=>'Hadith',            'kode'=>'HDT-TERM', 'kelompok'=>'Diniyah',  'urutan'=>5],
            ['nama'=>'Arabic',            'kode'=>'ARB-TERM', 'kelompok'=>'Diniyah',  'urutan'=>6],
            // National
            ['nama'=>'Indonesian',        'kode'=>'IND-TERM', 'kelompok'=>'National', 'urutan'=>1],
            // Pearson
            ['nama'=>'English Language',  'kode'=>'ENG-TERM', 'kelompok'=>'Pearson',  'urutan'=>1],
            ['nama'=>'Mathematics',       'kode'=>'MTH-TERM', 'kelompok'=>'Pearson',  'urutan'=>2],
            ['nama'=>'Physics',           'kode'=>'PHY-TERM', 'kelompok'=>'Pearson',  'urutan'=>3],
            ['nama'=>'Biology',           'kode'=>'BIO-TERM', 'kelompok'=>'Pearson',  'urutan'=>4],
            ['nama'=>'Chemistry',         'kode'=>'CHM-TERM', 'kelompok'=>'Pearson',  'urutan'=>5],
        ];
        $inserted = 0;
        foreach ($seed_mapel as $sm) {
            $exists = db_row(
                'SELECT id FROM mapel WHERE LOWER(TRIM(nama_mapel))=LOWER(:n) AND kelompok=:kg LIMIT 1',
                [':n'=>$sm['nama'], ':kg'=>$sm['kelompok']]
            );
            if (!$exists) {
                db_execute(
                    'INSERT INTO mapel (nama_mapel, kode_mapel, kelompok, urutan, is_semester)
                     VALUES (:n,:k,:g,:u,0)',
                    [':n'=>$sm['nama'],':k'=>$sm['kode'],':g'=>$sm['kelompok'],':u'=>$sm['urutan']]
                );
                $inserted++;
            }
        }
        flash('success', $inserted > 0
            ? "$inserted mapel Term berhasil ditambahkan."
            : 'Semua mapel Term sudah ada, tidak ada yang ditambahkan.');
    }
    // Kembalikan ke tab yang sama
    $posted_tab = $_POST['tab'] ?? '';
    $back_tab = $posted_tab === 'semester' ? '?tab=semester' : ($posted_tab === 'term' ? '?tab=term' : '');
    header('Location: /mapel' . $back_tab); exit;
}

// ── Tab aktif ──────────────────────────────────────────────────────────────
$_tab_raw = $_GET['tab'] ?? 'reguler';
$tab = in_array($_tab_raw, ['reguler','semester','term']) ? $_tab_raw : 'reguler';
$is_sem_tab  = ($tab === 'semester');
$is_term_tab = ($tab === 'term');

// ── Paginasi ───────────────────────────────────────────────────────────────
$search_m = trim($_GET['q'] ?? '');
$per_opts  = [10, 25, 50, 100];
$per       = in_array((int)($_GET['per'] ?? 0), $per_opts) ? (int)$_GET['per'] : 25;
$page_n    = max(1, (int)($_GET['p'] ?? 1));

// Term tab: tampilkan mapel dengan kelompok Diniyah, National, atau Pearson
if ($is_term_tab) {
    $where_m  = "kelompok IN ('Diniyah','National','Pearson')";
} elseif ($is_sem_tab) {
    $where_m  = 'is_semester = 1';
} else {
    // Reguler: is_semester=0 DAN bukan kelompok Term
    $where_m  = "is_semester = 0 AND kelompok NOT IN ('Diniyah','National','Pearson')";
}
$params_m = [];
if ($search_m) {
    $where_m .= ' AND (nama_mapel LIKE :q1 OR kode_mapel LIKE :q2 OR nama_arab LIKE :q3)';
    $params_m[':q1'] = "%$search_m%";
    $params_m[':q2'] = "%$search_m%";
    $params_m[':q3'] = "%$search_m%";
}

$total_m = (int)(db_row("SELECT COUNT(*) as n FROM mapel WHERE $where_m", $params_m)['n'] ?? 0);
$pages_m = max(1, (int)ceil($total_m / $per));
if ($page_n > $pages_m) $page_n = $pages_m;
$offset  = ($page_n - 1) * $per;

$mapel_list = db_query(
    "SELECT * FROM mapel WHERE $where_m ORDER BY kelompok, urutan, nama_mapel LIMIT $per OFFSET $offset",
    $params_m
);

// Semua mapel untuk dropdown parent dan merger
$mapel_all   = db_query("SELECT id, nama_mapel, nama_arab, kelompok, is_semester FROM mapel ORDER BY is_semester, kelompok, urutan, nama_mapel");
$mapel_induk = db_query("SELECT id, nama_mapel, kelompok FROM mapel WHERE parent_id IS NULL ORDER BY kelompok, urutan, nama_mapel");

// Mapel reguler (is_semester=0) untuk dropdown merged_from
$mapel_reguler = array_filter($mapel_all, fn($m) => !(int)$m['is_semester']);

// Kelompok reguler/semester + Term (Diniyah/National/Pearson)
$kelompok_opts = ['A','A (Wajib)','B','C','C Pilihan','D','Muatan Lokal','Diniyah','National','Pearson'];
$qstr_m = http_build_query(['page'=>'mapel','tab'=>$tab,'q'=>$search_m,'per'=>$per]);
?>
<div class="page-content">
    <div class="page-header">
        <div>
            <h1 class="page-title">Mata Pelajaran</h1>
            <p class="page-subtitle">Kelola daftar mata pelajaran</p>
        </div>
        <div class="flex gap-2">
            <a href="/mapel?export=1" class="btn btn-secondary" style="border-radius:30px">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/>
                    <polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                </svg>
                Export
            </a>
            <a href="/mapel.import" class="btn btn-secondary" style="border-radius:30px">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/>
                    <polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                </svg>
                Import
            </a>
            <button onclick="bukaModalTambah()" class="btn btn-primary" style="border-radius:30px">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                Tambah Mapel
            </button>
        </div>
    </div>

    <!-- ── Tab ───────────────────────────────────────────────── -->
    <div style="display:flex;gap:0;margin-bottom:16px;border-bottom:2px solid #e5e7eb">
        <?php
        $tabs_def = [
            'reguler'  => ['label'=>'Mapel Reguler',         'color'=>'#f97316', 'icon'=>'M2 3h6a4 4 0 014 4v14a3 3 0 00-3-3H2zM22 3h-6a4 4 0 00-4 4v14a3 3 0 013-3h7z', 'count' => db_row("SELECT COUNT(*) as n FROM mapel WHERE is_semester=0 AND kelompok NOT IN ('Diniyah','National','Pearson')")['n']],
            'semester' => ['label'=>'Mapel Khusus Semester',  'color'=>'#7c3aed', 'icon'=>'M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z', 'count' => db_row('SELECT COUNT(*) as n FROM mapel WHERE is_semester=1')['n']],
            'term'     => ['label'=>'Mapel Term (Global)',    'color'=>'#0891b2', 'icon'=>"M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8zM14 2v6h6M12 18v-6M9 15h6", 'count' => db_row("SELECT COUNT(*) as n FROM mapel WHERE kelompok IN ('Diniyah','National','Pearson')")['n']],
        ];
        foreach ($tabs_def as $tk => $tv):
            $active = ($tab === $tk);
        ?>
        <a href="/mapel?tab=<?= $tk ?>"
           style="padding:9px 20px;font-size:.88rem;font-weight:600;text-decoration:none;
                  border-bottom:3px solid <?= $active ? $tv['color'] : 'transparent' ?>;
                  margin-bottom:-2px;color:<?= $active ? $tv['color'] : '#6b7280' ?>">
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="vertical-align:-2px;margin-right:5px">
                <path d="<?= $tv['icon'] ?>"/>
            </svg>
            <?= $tv['label'] ?>
            <span style="background:<?= $active ? $tv['color'] : '#e5e7eb' ?>;
                         color:<?= $active ? '#fff' : '#6b7280' ?>;
                         border-radius:30px;padding:1px 8px;font-size:.75rem;margin-left:6px">
                <?= (int)$tv['count'] ?>
            </span>
        </a>
        <?php endforeach; ?>
    </div>

    <?php if ($is_sem_tab): ?>
    <!-- Info panel khusus semester -->
    <div style="background:#f5f3ff;border:1.5px solid #c4b5fd;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:.85rem;color:#5b21b6;line-height:1.6">
        <strong>ℹ️ Mapel Khusus Semester</strong> — Mapel ini hanya muncul di <strong>Rapor Semester (SAS)</strong>, tidak tampil di input nilai Bulanan/ASTS.<br>
        Fitur ekstra: <strong>Nama Arab/Latin</strong> (ditampilkan berdampingan di rapor diniyah) &amp;
        <strong>Merger Nilai</strong> (nilai mapel ini = rata-rata otomatis dari 2+ mapel reguler — misal: Fiqih Semester = rata-rata Fiqih + Ushul Fiqih).
    </div>
    <?php elseif ($is_term_tab): ?>
    <!-- Info panel khusus Term -->
    <div style="background:#ecfeff;border:1.5px solid #67e8f9;border-radius:12px;padding:12px 16px;margin-bottom:16px;font-size:.85rem;color:#0e7490;line-height:1.6">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap">
            <div>
                <strong>ℹ️ Mapel Term (Global Class)</strong> — Mapel di tab ini digunakan khusus untuk <strong>Rapor Term</strong> kelas Global (4× per tahun).<br>
                Set <strong>Kelompok</strong> mapel ke:
                <span style="background:#0891b2;color:#fff;border-radius:4px;padding:1px 7px;font-size:.8rem;margin:0 2px">Diniyah</span> untuk mapel diniyah,
                <span style="background:#0891b2;color:#fff;border-radius:4px;padding:1px 7px;font-size:.8rem;margin:0 2px">National</span> untuk mapel nasional, atau
                <span style="background:#0891b2;color:#fff;border-radius:4px;padding:1px 7px;font-size:.8rem;margin:0 2px">Pearson</span> untuk mapel Pearson Edexcel.<br>
                Mapel Term <strong>bersifat reguler</strong> (is_semester = tidak dicentang) — nilainya diinput via <em>Input Nilai → Jenis: Term</em>.
            </div>
            <form method="POST" action="/mapel?tab=term" onsubmit="return confirm('Insert 12 mapel Term default (Tawheed, Fiqh, Manners and Morals, Tafseer, Hadith, Arabic, Indonesian, English Language, Mathematics, Physics, Biology, Chemistry)?\n\nMapel yang sudah ada akan dilewati.')">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="seed_term">
                <input type="hidden" name="tab" value="term">
                <button type="submit" class="btn btn-primary" style="white-space:nowrap;border-radius:30px;font-size:.82rem;padding:7px 16px;background:#0891b2;border-color:#0891b2">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" style="vertical-align:-2px;margin-right:5px">
                        <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    Seed Mapel Term Default
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Search + per-page -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="index.php" class="flex gap-2 flex-wrap items-end">
                <input type="hidden" name="page" value="mapel">
                <input type="hidden" name="tab"  value="<?= $tab ?>">
                <div>
                    <label class="form-label">Cari Mapel</label>
                    <input type="text" name="q" placeholder="Nama / kode / nama Arab..." value="<?= e($search_m) ?>"
                        class="form-control" style="max-width:260px;border-radius:30px">
                </div>
                <div>
                    <label class="form-label">Tampil</label>
                    <select name="per" class="form-control" style="width:95px" onchange="this.form.submit()">
                        <?php foreach ([10,25,50,100] as $opt): ?>
                        <option value="<?= $opt ?>" <?= $per===$opt?'selected':'' ?>><?= $opt ?>/hal</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm" style="border-radius:30px">Cari</button>
                    <?php if ($search_m || $per !== 25): ?>
                    <a href="/mapel?tab=<?= $tab ?>" class="btn btn-secondary btn-sm" style="border-radius:30px">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <span>
                <?= $is_term_tab ? 'Mapel Term (Global Class)' : ($is_sem_tab ? 'Mapel Khusus Semester' : 'Mapel Reguler') ?>
            </span>
            <span class="text-sm text-gray-500"><?= $total_m ?> mapel</span>
        </div>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Kode</th>
                        <th>Nama Mata Pelajaran</th>
                        <?php if ($is_sem_tab): ?>
                        <th>Nama Arab / Latin</th>
                        <th title="Nilai mapel ini dihitung dari rata-rata mapel sumber">Merger Nilai</th>
                        <?php endif; ?>
                        <?php if ($is_term_tab): ?>
                        <th>Kelompok Term</th>
                        <?php else: ?>
                        <th>Sub-label</th>
                        <th>Induk</th>
                        <th>Kelompok</th>
                        <?php endif; ?>
                        <th style="text-align:center">Urutan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($mapel_list)): ?>
                    <tr>
                        <td colspan="<?= $is_term_tab ? 6 : ($is_sem_tab ? 10 : 8) ?>" class="text-center py-8 text-gray-400">
                            <?= $is_term_tab ? 'Belum ada mapel term. Tambah mapel baru dan set kelompok ke Diniyah/National/Pearson.' : ($is_sem_tab ? 'Belum ada mapel khusus semester.' : 'Belum ada mata pelajaran.') ?>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($mapel_list as $i => $m): ?>
                    <?php
                        $i_abs = $offset + $i;
                        $nama_induk = '-';
                        if ($m['parent_id']) {
                            foreach ($mapel_induk as $mi) {
                                if ($mi['id'] == $m['parent_id']) { $nama_induk = $mi['nama_mapel']; break; }
                            }
                        }
                        // Decode merged_from untuk tampilan
                        $merged_ids = $m['merged_from'] ? json_decode($m['merged_from'], true) : [];
                        $merged_labels = [];
                        if (!empty($merged_ids)) {
                            foreach ($mapel_all as $ma) {
                                if (in_array((int)$ma['id'], $merged_ids)) {
                                    $merged_labels[] = $ma['nama_mapel'];
                                }
                            }
                        }
                    ?>
                    <tr <?= $m['parent_id'] ? 'style="background:#fffbf5"' : '' ?>>
                        <td class="text-gray-400 text-xs"><?= $i_abs + 1 ?></td>
                        <td><span class="badge badge-gray"><?= e($m['kode_mapel'] ?: '-') ?></span></td>
                        <td class="<?= $m['parent_id'] ? '' : 'font-semibold' ?>"
                            style="<?= $m['parent_id'] ? 'padding-left:20px' : '' ?>">
                            <?= $m['parent_id'] ? '<span style="color:#d1d5db">|</span> ' : '' ?><?= e($m['nama_mapel']) ?>
                        </td>
                        <?php if ($is_sem_tab): ?>
                        <td style="font-family:serif;color:#5b21b6;font-size:.9rem;direction:rtl;text-align:right">
                            <?= $m['nama_arab'] ? e($m['nama_arab']) : '<span style="color:#d1d5db;direction:ltr;font-family:inherit;font-size:.8rem">—</span>' ?>
                        </td>
                        <td>
                            <?php if (!empty($merged_labels)): ?>
                            <div style="font-size:.78rem;color:#0891b2;line-height:1.5">
                                <svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="vertical-align:-1px">
                                    <path d="M8 6H21M8 12H21M8 18H21M3 6h.01M3 12h.01M3 18h.01"/>
                                </svg>
                                <?= implode(' + ', array_map('htmlspecialchars', $merged_labels)) ?>
                            </div>
                            <?php else: ?>
                            <span style="color:#d1d5db;font-size:.8rem">—</span>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                        <?php if ($is_term_tab): ?>
                        <td>
                            <?php $kls_term=['Diniyah'=>'badge-teal','National'=>'badge-blue','Pearson'=>'badge-purple']; ?>
                            <span class="badge <?= $kls_term[$m['kelompok']] ?? 'badge-gray' ?>"><?= e($m['kelompok']) ?></span>
                        </td>
                        <?php else: ?>
                        <td class="text-center"><?= e($m['sub_label'] ?: '-') ?></td>
                        <td class="text-xs text-gray-500"><?= e($nama_induk) ?></td>
                        <td>
                            <?php $kls=['A'=>'badge-blue','A (Wajib)'=>'badge-blue','B'=>'badge-orange','C'=>'badge-green','C Pilihan'=>'badge-teal','D'=>'badge-red','Muatan Lokal'=>'badge-purple']; ?>
                            <span class="badge <?= $kls[$m['kelompok']] ?? 'badge-gray' ?>">Kel. <?= e($m['kelompok']) ?></span>
                        </td>
                        <?php endif; ?>
                        <td class="text-center text-gray-400"><?= $m['urutan'] ?: '-' ?></td>
                        <td>
                            <div class="flex gap-1" style="white-space:nowrap">
                                <button onclick='editMapel(<?= json_encode($m) ?>)' class="btn btn-sm btn-secondary"
                                    style="border-radius:30px">Edit</button>
                                <form method="POST" action="/mapel" style="display:inline"
                                    onsubmit="return confirm('Hapus mata pelajaran ini?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="tab"    value="<?= $tab ?>">
                                    <input type="hidden" name="id"     value="<?= $m['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" style="border-radius:30px">Hapus</button>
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
        <?php if ($pages_m > 1): ?>
        <div class="flex items-center justify-between px-4 py-3 border-t border-gray-100 pagination-wrap">
            <span class="text-sm text-gray-500">Halaman <?= $page_n ?> dari <?= $pages_m ?> (<?= $total_m ?> mapel)</span>
            <div class="pagination">
                <a href="?<?= $qstr_m ?>&p=<?= max(1,$page_n-1) ?>" class="page-link <?= $page_n<=1?'disabled':'' ?>" style="border-radius:30px">&lt; Prev</a>
                <?php
                $start = max(1, $page_n-3); $end = min($pages_m, $page_n+3);
                if ($start>1): ?><a href="?<?= $qstr_m ?>&p=1" class="page-link">1</a><?php
                  if ($start>2): ?><span class="page-link disabled">..</span><?php endif;
                endif;
                for ($pi=$start;$pi<=$end;$pi++):
                ?><a href="?<?= $qstr_m ?>&p=<?= $pi ?>" class="page-link <?= $pi===$page_n?'active':'' ?>"><?= $pi ?></a><?php
                endfor;
                if ($end<$pages_m):
                  if ($end<$pages_m-1): ?><span class="page-link disabled">..</span><?php endif;
                  ?><a href="?<?= $qstr_m ?>&p=<?= $pages_m ?>" class="page-link"><?= $pages_m ?></a><?php
                endif; ?>
                <a href="?<?= $qstr_m ?>&p=<?= min($pages_m,$page_n+1) ?>" class="page-link <?= $page_n>=$pages_m?'disabled':'' ?>" style="border-radius:30px">Next &gt;</a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ═══════════════════════ Modal Tambah / Edit ═══════════════════════════ -->
<div class="modal-overlay" id="modalMapel">
    <form method="POST" action="/mapel" style="display:contents">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="tab"    id="formTab"   value="<?= $tab ?>">
        <input type="hidden" name="id"     id="mapelId"   value="">
    <div class="modal" style="max-width:580px">
        <div class="modal-header">
            <span id="modalMapelTitle">Tambah Mata Pelajaran</span>
            <button type="button" onclick="Modal.close('modalMapel')" class="text-gray-400 hover:text-gray-700 text-2xl leading-none">&times;</button>
        </div>
        <div class="modal-body">

                <!-- Baris 1: Kode + Kelompok -->
                <div class="grid grid-cols-2 gap-3">
                    <div class="form-group">
                        <label class="form-label">Kode Mapel</label>
                        <input type="text" name="kode_mapel" id="mapelKode" class="form-control" placeholder="MTK, BIN, FQH...">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kelompok</label>
                        <select name="kelompok" id="mapelKelompok" class="form-control">
                            <option value="">-- Pilih Kelompok --</option>
                            <?php foreach ($kelompok_opts as $kg): ?>
                            <option value="<?= $kg ?>"><?= $kg ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Nama Mapel Indonesia -->
                <div class="form-group">
                    <label class="form-label">Nama Mata Pelajaran <span class="text-red-500">*</span></label>
                    <input type="text" name="nama_mapel" id="mapelNama" class="form-control" required
                        placeholder="Nama lengkap mapel — misal: Fiqih Semester">
                </div>

                <!-- Nama Arab / Latin (muncul selalu, namun lebih menonjol di tab semester) -->
                <div class="form-group" id="rowNamaArab">
                    <label class="form-label" style="display:flex;align-items:center;gap:6px">
                        Nama Arab / Latin
                        <span style="font-size:.72rem;color:#7c3aed;background:#f5f3ff;border-radius:30px;padding:1px 8px">
                            Opsional
                        </span>
                    </label>
                    <input type="text" name="nama_arab" id="mapelNamaArab" class="form-control"
                        placeholder="Contoh: الفقه  atau  Fiqh / الفقه"
                        style="font-family:serif;font-size:1rem;direction:ltr">
                    <div style="font-size:.75rem;color:#9ca3af;margin-top:3px">
                        Ditampilkan berdampingan dengan nama Indonesia di rapor diniyah semester.
                        Bisa berupa tulisan Arab, Latin, atau keduanya.
                    </div>
                </div>

                <!-- Mapel Induk -->
                <div class="form-group">
                    <label class="form-label">Mapel Induk <span class="text-xs text-gray-400">(isi jika sub-mapel)</span></label>
                    <select name="parent_id" id="mapelParent" class="form-control">
                        <option value="">-- Mapel Mandiri --</option>
                        <?php foreach ($mapel_induk as $mi): ?>
                        <option value="<?= $mi['id'] ?>">[Kel.<?= e($mi['kelompok']) ?>] <?= e($mi['nama_mapel']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Sub-label + Urutan -->
                <div class="grid grid-cols-2 gap-3">
                    <div class="form-group">
                        <label class="form-label">Sub-label <span class="text-xs text-gray-400">(a, b, c…)</span></label>
                        <input type="text" name="sub_label" id="mapelSubLabel" class="form-control" maxlength="3" placeholder="a">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Urutan tampil</label>
                        <input type="number" name="urutan" id="mapelUrutan" class="form-control" min="0" value="0">
                    </div>
                </div>

                <!-- Khusus Semester toggle -->
                <div class="form-group">
                    <label id="labelIsSemester" style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;padding:10px 12px;
                        background:#f5f3ff;border:1.5px solid #c4b5fd;border-radius:10px;user-select:none">
                        <input type="checkbox" name="is_semester" id="mapelIsSemester" value="1"
                            style="width:17px;height:17px;accent-color:#7c3aed;margin-top:2px;flex-shrink:0"
                            onchange="toggleMergePanel()">
                        <span>
                            <span style="font-weight:600;color:#5b21b6;font-size:.85rem">Mapel Khusus Semester (SAS)</span><br>
                            <span style="font-size:.75rem;color:#7c3aed">Hanya muncul saat jenis penilaian = Semester/SAS.
                            Tidak tampil di dropdown Bulanan &amp; ASTS.</span>
                        </span>
                    </label>
                </div>

                <!-- Halaman Semester (hanya relevan jika is_semester dicentang) -->
                <div id="panelHalamanSem" style="display:none;margin-top:6px;padding:10px 12px;
                    background:#f0fdf4;border:1.5px solid #86efac;border-radius:10px">
                    <label class="form-label" style="font-weight:600;color:#166534;font-size:.85rem;margin-bottom:6px">
                        Tampil di halaman rapor semester
                    </label>
                    <div style="display:flex;gap:16px;flex-wrap:wrap">
                        <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:.85rem">
                            <input type="radio" name="halaman_sem" value="2b" id="halSem2b" style="accent-color:#16a34a">
                            <span><strong>Halaman 2b</strong> — Diniyah saja (tambahan eksklusif 2b)</span>
                        </label>
                        <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:.85rem">
                            <input type="radio" name="halaman_sem" value="2a" id="halSem2a" style="accent-color:#16a34a">
                            <span><strong>Halaman 2a</strong> — Akademik saja</span>
                        </label>
                        <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:.85rem">
                            <input type="radio" name="halaman_sem" value="both" id="halSemBoth" style="accent-color:#16a34a">
                            <span><strong>Keduanya</strong> — tampil di 2a dan 2b <em style="color:#6b7280">(default)</em></span>
                        </label>
                    </div>
                </div>

                <!-- Panel Merger Nilai (hanya tampil jika is_semester dicentang) -->
                <div id="panelMerge" style="display:none;border:1.5px solid #bae6fd;border-radius:10px;padding:12px 14px;background:#f0f9ff">
                    <div style="font-weight:600;color:#0369a1;font-size:.88rem;margin-bottom:8px;display:flex;align-items:center;gap:6px">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M8 6H21M8 12H21M8 18H21M3 6h.01M3 12h.01M3 18h.01"/>
                        </svg>
                        Merger Nilai Otomatis
                    </div>
                    <div style="font-size:.78rem;color:#0369a1;margin-bottom:10px;line-height:1.5">
                        Jika diisi, nilai mapel ini di rapor semester akan dihitung otomatis sebagai
                        <strong>rata-rata</strong> dari mapel-mapel sumber yang dipilih.<br>
                        Contoh: <em>Fiqih Semester = rata-rata(Fiqih + Ushul Fiqih)</em>
                    </div>

                    <!-- Daftar mapel sumber yang dipilih -->
                    <div id="mergeSelectedList" style="display:flex;flex-wrap:wrap;gap:6px;min-height:28px;margin-bottom:8px"></div>
                    <input type="hidden" name="merged_from" id="mapelMergedFrom" value="">

                    <!-- Dropdown pilih mapel sumber -->
                    <div style="display:flex;gap:6px;align-items:center">
                        <select id="mergePickDropdown" class="form-control" style="flex:1">
                            <option value="">— Pilih mapel reguler untuk digabung —</option>
                            <?php foreach ($mapel_reguler as $mr): ?>
                            <option value="<?= $mr['id'] ?>" data-nama="<?= e($mr['nama_mapel']) ?>">
                                [Kel.<?= e($mr['kelompok']) ?>] <?= e($mr['nama_mapel']) ?>
                                <?= $mr['nama_arab'] ? ' / ' . e($mr['nama_arab']) : '' ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" onclick="mergeAddSelected()" class="btn btn-sm btn-secondary" style="border-radius:30px;white-space:nowrap">+ Tambah</button>
                    </div>
                </div>

            </div>
        <div class="modal-footer">
            <button type="button" onclick="Modal.close('modalMapel')" class="btn btn-secondary" style="border-radius:30px">Batal</button>
            <button type="submit" class="btn btn-primary" style="border-radius:30px">Simpan</button>
        </div>
    </div><!-- /.modal -->
    </form>
</div><!-- /.modal-overlay -->

<script>
// ── Merged_from state ────────────────────────────────────────────────────
var mergedIds   = [];   // array of int
var mergedNames = {};   // id -> nama

function renderMergedTags() {
    var list = document.getElementById('mergeSelectedList');
    list.innerHTML = '';
    mergedIds.forEach(function(id) {
        var tag = document.createElement('span');
        tag.style.cssText = 'display:inline-flex;align-items:center;gap:5px;background:#e0f2fe;color:#0369a1;border-radius:30px;padding:3px 10px;font-size:.78rem;font-weight:600';
        tag.innerHTML = '<span>' + (mergedNames[id] || id) + '</span>' +
            '<button type="button" onclick="mergeRemove(' + id + ')" style="background:none;border:none;color:#0369a1;cursor:pointer;padding:0;font-size:1rem;line-height:1">&times;</button>';
        list.appendChild(tag);
    });
    document.getElementById('mapelMergedFrom').value = mergedIds.length ? JSON.stringify(mergedIds) : '';
}

function mergeAddSelected() {
    var sel = document.getElementById('mergePickDropdown');
    var id  = parseInt(sel.value, 10);
    if (!id || mergedIds.indexOf(id) !== -1) return;
    mergedIds.push(id);
    mergedNames[id] = sel.options[sel.selectedIndex].getAttribute('data-nama');
    sel.value = '';
    renderMergedTags();
}

function mergeRemove(id) {
    mergedIds = mergedIds.filter(function(x){ return x !== id; });
    renderMergedTags();
}

function toggleMergePanel() {
    var checked = document.getElementById('mapelIsSemester').checked;
    document.getElementById('panelMerge').style.display       = checked ? 'block' : 'none';
    document.getElementById('panelHalamanSem').style.display  = checked ? 'block' : 'none';
}

// ── Buka modal tambah baru ──────────────────────────────────────────────
function bukaModalTambah() {
    document.getElementById('modalMapelTitle').textContent = 'Tambah Mata Pelajaran';
    document.getElementById('mapelId').value       = '';
    document.getElementById('mapelKode').value     = '';
    document.getElementById('mapelNama').value     = '';
    document.getElementById('mapelNamaArab').value = '';
    document.getElementById('mapelKelompok').value = 'A';
    document.getElementById('mapelParent').value   = '';
    document.getElementById('mapelSubLabel').value = '';
    document.getElementById('mapelUrutan').value   = 0;
    document.getElementById('mapelIsSemester').checked = <?= $is_sem_tab ? 'true' : 'false' ?>;
    document.getElementById('halSemBoth').checked = true;
    // Reset merger
    mergedIds   = [];
    mergedNames = {};
    renderMergedTags();
    document.getElementById('mapelMergedFrom').value = '';
    toggleMergePanel();
    Modal.open('modalMapel');
}

// ── Edit mapel ──────────────────────────────────────────────────────────
function editMapel(data) {
    document.getElementById('modalMapelTitle').textContent = 'Edit Mata Pelajaran';
    document.getElementById('mapelId').value       = data.id;
    document.getElementById('mapelKode').value     = data.kode_mapel  || '';
    document.getElementById('mapelNama').value     = data.nama_mapel  || '';
    document.getElementById('mapelNamaArab').value = data.nama_arab   || '';
    document.getElementById('mapelKelompok').value = data.kelompok    || '';
    document.getElementById('mapelParent').value   = data.parent_id   || '';
    document.getElementById('mapelSubLabel').value = data.sub_label   || '';
    document.getElementById('mapelUrutan').value   = data.urutan      || 0;
    document.getElementById('mapelIsSemester').checked = data.is_semester == 1;
    var hs = data.halaman_sem || 'both';
    var hsEl = document.querySelector('input[name="halaman_sem"][value="' + hs + '"]');
    if (hsEl) hsEl.checked = true; else document.getElementById('halSemBoth').checked = true;

    // Parse merged_from
    mergedIds   = [];
    mergedNames = {};
    if (data.merged_from) {
        try {
            var ids = JSON.parse(data.merged_from);
            if (Array.isArray(ids)) {
                // Ambil nama dari option dropdown
                var opts = document.getElementById('mergePickDropdown').options;
                ids.forEach(function(id) {
                    id = parseInt(id, 10);
                    mergedIds.push(id);
                    for (var i = 0; i < opts.length; i++) {
                        if (parseInt(opts[i].value, 10) === id) {
                            mergedNames[id] = opts[i].getAttribute('data-nama');
                            break;
                        }
                    }
                    if (!mergedNames[id]) mergedNames[id] = 'Mapel #' + id;
                });
            }
        } catch(e) {}
    }
    renderMergedTags();
    toggleMergePanel();
    Modal.open('modalMapel');
    // Scroll modal body ke atas agar panel halaman_sem terlihat
    var mb = document.querySelector('#modalMapel .modal-body');
    if (mb) mb.scrollTop = 0;
}
</script>
