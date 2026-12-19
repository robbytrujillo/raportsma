<?php
/**
 * pages/raport/raport_term_input.php
 * Input data pendukung Rapor Term — khusus kelas Global
 * Wasathiyah Values, Performance & Conduct, Homeroom + Boarding Comment, Attendance
 *
 * URL: ?page=raport.term_input&ta=X&kelas=X&term=1
 */
require_role(['super_admin','admin','wali_kelas','guru','wali_asrama']);

$user     = current_user();
$role     = $user['role'];

$ta_aktif = db_row('SELECT * FROM tahun_ajaran WHERE is_aktif = 1 LIMIT 1');
$ta_list  = db_query('SELECT * FROM tahun_ajaran ORDER BY id DESC');

$_unit_f   = get_user_unit_filter($user);
$_unit_sql = $_unit_f['sql'];

$ta_id    = (int)($_GET['ta']    ?? ($ta_aktif['id'] ?? 0));
$kelas_id = (int)($_GET['kelas'] ?? 0);
$term     = max(1, min(4, (int)($_GET['term'] ?? 1)));

// ── Determine which terms are valid for selected TA semester ──────────────
$ta_sel    = $ta_id ? db_row('SELECT * FROM tahun_ajaran WHERE id=:id',[':id'=>$ta_id]) : null;
$ta_sem    = (int)($ta_sel['semester'] ?? 1);
$valid_terms = $ta_sem === 1 ? [1,2] : [3,4];
if (!in_array($term, $valid_terms)) $term = $valid_terms[0];

$term_labels = [
    1 => 'Term 1 — July–September',
    2 => 'Term 2 — October–December',
    3 => 'Term 3 — January–March',
    4 => 'Term 4 — April–June',
];

// ── Kelas list — hanya kelas Global ──────────────────────────────────────
if (in_array($role, ['super_admin','admin'])) {
    $kelas_list = db_query(
        "SELECT k.* FROM kelas k WHERE k.tahun_ajaran_id=:ta AND k.nama_kelas LIKE '%Global%' {$_unit_sql} ORDER BY k.nama_kelas",
        [':ta'=>$ta_id]
    );
} elseif ($role === 'wali_kelas') {
    // wali_kelas: hanya kelas Global yang dia pegang
    $kelas_list = db_query(
        "SELECT k.* FROM kelas k WHERE k.wali_kelas_id=:uid AND k.tahun_ajaran_id=:ta AND k.nama_kelas LIKE '%Global%' {$_unit_sql} ORDER BY k.nama_kelas",
        [':uid'=>$user['id'],':ta'=>$ta_id]
    );
} elseif ($role === 'wali_asrama') {
    // wali_asrama: hanya kelas Global yang dia asuh
    $kelas_list = db_query(
        "SELECT k.* FROM kelas k WHERE k.wali_asrama_id=:uid AND k.tahun_ajaran_id=:ta AND k.nama_kelas LIKE '%Global%' {$_unit_sql} ORDER BY k.nama_kelas",
        [':uid'=>$user['id'],':ta'=>$ta_id]
    );
} else {
    // guru: hanya kelas Global tempat dia mengajar
    $kelas_list = db_query(
        "SELECT DISTINCT k.* FROM kelas k
         INNER JOIN guru_mapel_kelas gmk ON gmk.kelas_id=k.id
         WHERE gmk.guru_user_id=:uid AND k.tahun_ajaran_id=:ta AND k.nama_kelas LIKE '%Global%' {$_unit_sql}
         ORDER BY k.nama_kelas",
        [':uid'=>$user['id'],':ta'=>$ta_id]
    );
}

// ── Siswa di kelas ────────────────────────────────────────────────────────
$siswa_list = [];
if ($kelas_id) {
    $siswa_list = db_query(
        'SELECT u.id, u.nama_lengkap, s.nis FROM users u
         INNER JOIN siswa s ON s.user_id=u.id
         WHERE s.kelas_id=:kid ORDER BY u.nama_lengkap',
        [':kid'=>$kelas_id]
    );
}

// ── Existing raport_term data ─────────────────────────────────────────────
$existing = [];
if ($kelas_id) {
    $rows = db_query(
        'SELECT * FROM raport_term
         WHERE kelas_id=:kid AND tahun_ajaran_id=:ta AND term=:term',
        [':kid'=>$kelas_id,':ta'=>$ta_id,':term'=>$term]
    );
    foreach ($rows as $r) $existing[(int)$r['siswa_user_id']] = $r;
}

// ── Wasathiyah & Conduct definitions ────────────────────────────────────
$wasathiyah_fields = [
    'w_tawazuth'  => 'Tawazzuth (Moderation)',
    'w_tawazun'   => 'Tawazun (Balance)',
    'w_itidal'    => "I'tidal (Justice)",
    'w_tasamuh'   => 'Tasamuh (Tolerance)',
    'w_musawah'   => 'Musawah (Equality)',
    'w_syura'     => 'Syura (Discussion)',
    'w_ishlah'    => 'Ishlah (Reform)',
    'w_aulawiyah' => 'Aulawiyah (Prioritisation)',
    'w_tathawwur' => 'Tathawwur wa Ibtikar (Innovation)',
    'w_tahadhdur' => 'Tahadhdur (Civilized)',
];
$conduct_fields = [
    'pc_academic_effort' => 'Academic Effort',
    'pc_participation'   => 'Class Participation',
    'pc_respect'         => 'Respect and Manner',
    'pc_cleanliness'     => 'Cleanliness and Order',
    'pc_social_skill'    => 'Social Skill',
];

// ── Handle POST ───────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $p_ta    = (int)$_POST['ta_id'];
    $p_kelas = (int)$_POST['kelas_id'];
    $p_term  = max(1, min(4, (int)$_POST['term']));
    $p_uid   = (int)$_POST['siswa_user_id'];

    // Authorization
    if ($role === 'wali_kelas') {
        $wali_check = db_row('SELECT id FROM kelas WHERE id=:id AND wali_kelas_id=:uid', [':id'=>$p_kelas,':uid'=>$user['id']]);
        if (!$wali_check) { flash('error','Akses ditolak.'); header('Location: /raport.term_input?ta='.$p_ta.'&kelas='.$p_kelas.'&term='.$p_term); exit; }
    } elseif ($role === 'wali_asrama') {
        $asrama_check = db_row('SELECT id FROM kelas WHERE id=:id AND wali_asrama_id=:uid', [':id'=>$p_kelas,':uid'=>$user['id']]);
        if (!$asrama_check) { flash('error','Akses ditolak.'); header('Location: /raport.term_input?ta='.$p_ta.'&kelas='.$p_kelas.'&term='.$p_term); exit; }

        $existing_row = db_row(
            'SELECT id FROM raport_term WHERE siswa_user_id=:uid AND kelas_id=:kid AND tahun_ajaran_id=:ta AND term=:term',
            [':uid'=>$p_uid, ':kid'=>$p_kelas, ':ta'=>$p_ta, ':term'=>$p_term]
        );
        $cb = trim($_POST['catatan_boarding'] ?? '');
        if ($existing_row) {
            db_execute('UPDATE raport_term SET catatan_boarding=:cb, updated_by=:by WHERE id=:id', [':cb'=>$cb, ':by'=>$user['id'], ':id'=>$existing_row['id']]);
        } else {
            db_execute('INSERT INTO raport_term (siswa_user_id, kelas_id, tahun_ajaran_id, term, catatan_boarding, updated_by) VALUES (:uid,:kid,:ta,:term,:cb,:by)', [':uid'=>$p_uid, ':kid'=>$p_kelas, ':ta'=>$p_ta, ':term'=>$p_term, ':cb'=>$cb, ':by'=>$user['id']]);
        }
        flash('success', "Boarding Guardian's Comment berhasil disimpan.");
        header('Location: /raport.term_input?ta='.$p_ta.'&kelas='.$p_kelas.'&term='.$p_term.'&saved='.$p_uid);
        exit;
    } elseif ($role === 'guru') {
        $guru_check = db_row(
            'SELECT gmk.id FROM guru_mapel_kelas gmk WHERE gmk.kelas_id=:id AND gmk.guru_user_id=:uid LIMIT 1',
            [':id'=>$p_kelas,':uid'=>$user['id']]
        );
        if (!$guru_check) { flash('error','Akses ditolak.'); header('Location: /raport.term_input?ta='.$p_ta.'&kelas='.$p_kelas.'&term='.$p_term); exit; }
    }

    $data = [
        ':uid'   => $p_uid,
        ':kid'   => $p_kelas,
        ':ta'    => $p_ta,
        ':term'  => $p_term,
        ':w_tawazuth'  => isset($_POST['w_tawazuth'])  ? (int)$_POST['w_tawazuth']  : null,
        ':w_tawazun'   => isset($_POST['w_tawazun'])   ? (int)$_POST['w_tawazun']   : null,
        ':w_itidal'    => isset($_POST['w_itidal'])    ? (int)$_POST['w_itidal']    : null,
        ':w_tasamuh'   => isset($_POST['w_tasamuh'])   ? (int)$_POST['w_tasamuh']   : null,
        ':w_musawah'   => isset($_POST['w_musawah'])   ? (int)$_POST['w_musawah']   : null,
        ':w_syura'     => isset($_POST['w_syura'])     ? (int)$_POST['w_syura']     : null,
        ':w_ishlah'    => isset($_POST['w_ishlah'])    ? (int)$_POST['w_ishlah']    : null,
        ':w_aulawiyah' => isset($_POST['w_aulawiyah']) ? (int)$_POST['w_aulawiyah'] : null,
        ':w_tathawwur' => isset($_POST['w_tathawwur']) ? (int)$_POST['w_tathawwur'] : null,
        ':w_tahadhdur' => isset($_POST['w_tahadhdur']) ? (int)$_POST['w_tahadhdur'] : null,
        ':w_tawazuth_desc'  => trim($_POST['w_tawazuth_desc']  ?? '') ?: null,
        ':w_tawazun_desc'   => trim($_POST['w_tawazun_desc']   ?? '') ?: null,
        ':w_itidal_desc'    => trim($_POST['w_itidal_desc']    ?? '') ?: null,
        ':w_tasamuh_desc'   => trim($_POST['w_tasamuh_desc']   ?? '') ?: null,
        ':w_musawah_desc'   => trim($_POST['w_musawah_desc']   ?? '') ?: null,
        ':w_syura_desc'     => trim($_POST['w_syura_desc']     ?? '') ?: null,
        ':w_ishlah_desc'    => trim($_POST['w_ishlah_desc']    ?? '') ?: null,
        ':w_aulawiyah_desc' => trim($_POST['w_aulawiyah_desc'] ?? '') ?: null,
        ':w_tathawwur_desc' => trim($_POST['w_tathawwur_desc'] ?? '') ?: null,
        ':w_tahadhdur_desc' => trim($_POST['w_tahadhdur_desc'] ?? '') ?: null,
        ':pc_academic_effort' => ($_POST['pc_academic_effort'] ?? '') !== '' ? (int)$_POST['pc_academic_effort'] : null,
        ':pc_participation'   => ($_POST['pc_participation']   ?? '') !== '' ? (int)$_POST['pc_participation']   : null,
        ':pc_respect'         => ($_POST['pc_respect']         ?? '') !== '' ? (int)$_POST['pc_respect']         : null,
        ':pc_cleanliness'     => ($_POST['pc_cleanliness']     ?? '') !== '' ? (int)$_POST['pc_cleanliness']     : null,
        ':pc_social_skill'    => ($_POST['pc_social_skill']    ?? '') !== '' ? (int)$_POST['pc_social_skill']    : null,
        ':pc_academic_effort_desc' => trim($_POST['pc_academic_effort_desc'] ?? '') ?: null,
        ':pc_participation_desc'   => trim($_POST['pc_participation_desc']   ?? '') ?: null,
        ':pc_respect_desc'         => trim($_POST['pc_respect_desc']         ?? '') ?: null,
        ':pc_cleanliness_desc'     => trim($_POST['pc_cleanliness_desc']     ?? '') ?: null,
        ':pc_social_skill_desc'    => trim($_POST['pc_social_skill_desc']    ?? '') ?: null,
        ':att_absent'   => (int)($_POST['att_days_absent']  ?? 0),
        ':att_present'  => (int)($_POST['att_days_present'] ?? 0),
        ':att_total'    => (int)($_POST['att_total_days']   ?? 0),
        ':catatan_wali'     => trim($_POST['catatan_wali']     ?? ''),
        ':catatan_boarding' => trim($_POST['catatan_boarding'] ?? ''),
        ':by'  => $user['id'],
    ];

    db_execute(
        "INSERT INTO raport_term
            (siswa_user_id, kelas_id, tahun_ajaran_id, term,
             w_tawazuth, w_tawazun, w_itidal, w_tasamuh, w_musawah,
             w_syura, w_ishlah, w_aulawiyah, w_tathawwur, w_tahadhdur,
             w_tawazuth_desc, w_tawazun_desc, w_itidal_desc, w_tasamuh_desc, w_musawah_desc,
             w_syura_desc, w_ishlah_desc, w_aulawiyah_desc, w_tathawwur_desc, w_tahadhdur_desc,
             pc_academic_effort, pc_participation, pc_respect, pc_cleanliness, pc_social_skill,
             pc_academic_effort_desc, pc_participation_desc, pc_respect_desc, pc_cleanliness_desc, pc_social_skill_desc,
             att_days_absent, att_days_present, att_total_days,
             catatan_wali, catatan_boarding, updated_by)
         VALUES
            (:uid,:kid,:ta,:term,
             :w_tawazuth,:w_tawazun,:w_itidal,:w_tasamuh,:w_musawah,
             :w_syura,:w_ishlah,:w_aulawiyah,:w_tathawwur,:w_tahadhdur,
             :w_tawazuth_desc,:w_tawazun_desc,:w_itidal_desc,:w_tasamuh_desc,:w_musawah_desc,
             :w_syura_desc,:w_ishlah_desc,:w_aulawiyah_desc,:w_tathawwur_desc,:w_tahadhdur_desc,
             :pc_academic_effort,:pc_participation,:pc_respect,:pc_cleanliness,:pc_social_skill,
             :pc_academic_effort_desc,:pc_participation_desc,:pc_respect_desc,:pc_cleanliness_desc,:pc_social_skill_desc,
             :att_absent,:att_present,:att_total,
             :catatan_wali,:catatan_boarding,:by)
         ON DUPLICATE KEY UPDATE
             w_tawazuth=VALUES(w_tawazuth), w_tawazun=VALUES(w_tawazun), w_itidal=VALUES(w_itidal),
             w_tasamuh=VALUES(w_tasamuh), w_musawah=VALUES(w_musawah), w_syura=VALUES(w_syura),
             w_ishlah=VALUES(w_ishlah), w_aulawiyah=VALUES(w_aulawiyah), w_tathawwur=VALUES(w_tathawwur),
             w_tahadhdur=VALUES(w_tahadhdur),
             w_tawazuth_desc=VALUES(w_tawazuth_desc), w_tawazun_desc=VALUES(w_tawazun_desc),
             w_itidal_desc=VALUES(w_itidal_desc), w_tasamuh_desc=VALUES(w_tasamuh_desc),
             w_musawah_desc=VALUES(w_musawah_desc), w_syura_desc=VALUES(w_syura_desc),
             w_ishlah_desc=VALUES(w_ishlah_desc), w_aulawiyah_desc=VALUES(w_aulawiyah_desc),
             w_tathawwur_desc=VALUES(w_tathawwur_desc), w_tahadhdur_desc=VALUES(w_tahadhdur_desc),
             pc_academic_effort=VALUES(pc_academic_effort), pc_participation=VALUES(pc_participation),
             pc_respect=VALUES(pc_respect), pc_cleanliness=VALUES(pc_cleanliness),
             pc_social_skill=VALUES(pc_social_skill),
             pc_academic_effort_desc=VALUES(pc_academic_effort_desc), pc_participation_desc=VALUES(pc_participation_desc),
             pc_respect_desc=VALUES(pc_respect_desc), pc_cleanliness_desc=VALUES(pc_cleanliness_desc),
             pc_social_skill_desc=VALUES(pc_social_skill_desc),
             att_days_absent=VALUES(att_days_absent), att_days_present=VALUES(att_days_present),
             att_total_days=VALUES(att_total_days),
             catatan_wali=VALUES(catatan_wali), catatan_boarding=VALUES(catatan_boarding),
             updated_by=VALUES(updated_by)",
        $data
    );

    flash('success', 'Data Term Report berhasil disimpan.');
    header('Location: /raport.term_input?ta='.$p_ta.'&kelas='.$p_kelas.'&term='.$p_term.'&saved='.$p_uid);
    exit;
}

$saved_uid = (int)($_GET['saved'] ?? 0);
?>

<div class="page-content">
    <div class="page-header">
        <div>
            <h1 class="page-title">Input Rapor Term</h1>
            <p class="page-subtitle">Wasathiyah Values · Performance &amp; Conduct · Comments — Global Class</p>
        </div>
        <a href="/raport?ta=<?= $ta_id ?>&jenis=term&kelas=<?= $kelas_id ?>" class="btn btn-secondary" style="border-radius:30px">
            &larr; Ke Rapor
        </a>
    </div>

    <?php if ($saved_uid): ?>
    <div class="alert alert-success mb-4">Data berhasil disimpan untuk siswa tersebut.</div>
    <?php endif; ?>

    <!-- ── Filter ── -->
    <form method="GET" action="index.php" class="card mb-5">
        <div class="card-body">
            <input type="hidden" name="page" value="raport.term_input">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div>
                    <label class="form-label">Tahun Ajaran</label>
                    <select name="ta" class="form-control" onchange="this.form.submit()">
                        <?php foreach ($ta_list as $ta): ?>
                        <option value="<?= $ta['id'] ?>" <?= $ta['id']==$ta_id?'selected':'' ?>>
                            <?= e($ta['nama']) ?> Sem.<?= $ta['semester'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label">Kelas</label>
                    <select name="kelas" class="form-control" onchange="this.form.submit()">
                        <option value="">— Pilih Kelas —</option>
                        <?php foreach ($kelas_list as $k): ?>
                        <option value="<?= $k['id'] ?>" <?= $k['id']==$kelas_id?'selected':'' ?>><?= e($k['nama_kelas']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label">Term</label>
                    <select name="term" class="form-control" onchange="this.form.submit()">
                        <?php foreach ($valid_terms as $vt): ?>
                        <option value="<?= $vt ?>" <?= $vt===$term?'selected':'' ?>><?= $term_labels[$vt] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn btn-primary w-100" style="border-radius:30px">Tampilkan</button>
                </div>
            </div>
        </div>
    </form>

    <?php if (!$kelas_id): ?>
    <div class="card"><div class="card-body empty-state"><p>Pilih kelas untuk menampilkan daftar siswa.</p></div></div>
    <?php elseif (empty($siswa_list)): ?>
    <div class="card"><div class="card-body empty-state"><p>Tidak ada siswa di kelas ini.</p></div></div>
    <?php else: ?>

    <!-- ── Daftar siswa ── -->
    <div class="card mb-4">
        <div class="card-header">
            <span>Siswa — <?= e(db_row('SELECT nama_kelas FROM kelas WHERE id=:id',[':id'=>$kelas_id])['nama_kelas'] ?? '') ?> | <?= e($term_labels[$term]) ?></span>
            <span class="badge badge-green"><?= count($siswa_list) ?> siswa</span>
        </div>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nama Siswa</th>
                        <th>NIS</th>
                        <th>Wasathiyah</th>
                        <th>Conduct</th>
                        <th>Komentar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($siswa_list as $i => $s):
                        $ex = $existing[(int)$s['id']] ?? null;
                        $w_filled  = $ex ? array_filter(array_map(fn($f) => $ex[$f], array_keys($wasathiyah_fields)), fn($v) => $v !== null) : [];
                        $pc_filled = $ex ? array_filter(array_map(fn($f) => $ex[$f], array_keys($conduct_fields)),    fn($v) => $v !== null) : [];
                        $has_comment = $ex && (trim($ex['catatan_wali'] ?? '') || trim($ex['catatan_boarding'] ?? ''));
                        $is_saved = $ex !== null;
                    ?>
                    <tr <?= $saved_uid === (int)$s['id'] ? 'style="background:#f0fdf4"' : '' ?>>
                        <td class="text-gray-400"><?= $i+1 ?></td>
                        <td class="font-semibold"><?= e($s['nama_lengkap']) ?></td>
                        <td class="text-gray-500 text-xs"><?= e($s['nis']) ?></td>
                        <td class="text-center">
                            <?php if ($is_saved): ?>
                            <span class="badge badge-<?= count($w_filled)===10?'green':'blue' ?>"><?= count($w_filled) ?>/10</span>
                            <?php else: ?><span class="text-gray-300">—</span><?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($is_saved): ?>
                            <span class="badge badge-<?= count($pc_filled)===5?'green':'blue' ?>"><?= count($pc_filled) ?>/5</span>
                            <?php else: ?><span class="text-gray-300">—</span><?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($has_comment): ?>
                            <span class="badge badge-green">✓</span>
                            <?php else: ?><span class="text-gray-300">—</span><?php endif; ?>
                        </td>
                        <td>
                            <button type="button"
                                onclick="openTermModal(<?= htmlspecialchars(json_encode([
                                    'uid'   => (int)$s['id'],
                                    'nama'  => $s['nama_lengkap'],
                                    'ex'    => $ex ?? [],
                                ]), ENT_QUOTES) ?>)"
                                class="btn btn-sm btn-primary" style="border-radius:30px">
                                <?= $is_saved ? 'Edit' : 'Input' ?>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- ── Modal Input ── -->
<div id="modalTermInput" style="display:none;position:fixed;inset:0;z-index:1050;background:rgba(0,0,0,.5);overflow-y:auto">
    <div style="background:#fff;border-radius:16px;max-width:900px;margin:40px auto;padding:0;box-shadow:0 8px 40px rgba(0,0,0,.2)">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:16px 24px;border-bottom:1px solid #e5e7eb">
            <div>
                <div style="font-weight:700;font-size:1rem" id="modalTermTitle">Input Term Data</div>
                <div style="font-size:.8rem;color:#6b7280" id="modalTermSub"></div>
            </div>
            <button onclick="closeTermModal()" style="background:none;border:none;cursor:pointer;font-size:1.5rem;color:#9ca3af">&times;</button>
        </div>
        <form method="POST" action="/raport.term_input" style="max-height:calc(100vh - 160px);overflow-y:auto">
            <?= csrf_field() ?>
            <input type="hidden" name="ta_id"       value="<?= $ta_id ?>">
            <input type="hidden" name="kelas_id"    value="<?= $kelas_id ?>">
            <input type="hidden" name="term"        value="<?= $term ?>">
            <input type="hidden" name="siswa_user_id" id="modalSiswaUid" value="">

            <div style="padding:20px 24px">

                <!-- Wasathiyah -->
                <div style="font-weight:700;font-size:.9rem;margin-bottom:8px;color:#1f3864;text-transform:uppercase;letter-spacing:.5px">
                    Wasathiyah Values
                </div>
                <table style="width:100%;border-collapse:collapse;font-size:.85rem;margin-bottom:16px">
                    <thead>
                        <tr>
                            <th style="text-align:left;padding:4px 8px;background:#1f3864;color:#fff;font-weight:600;width:28%">Value</th>
                            <th style="padding:4px 8px;background:#1f3864;color:#fff;width:72px;text-align:center">Performed</th>
                            <th style="padding:4px 8px;background:#1f3864;color:#fff;width:84px;text-align:center">Not<br>Performed</th>
                            <th style="text-align:left;padding:4px 8px;background:#1f3864;color:#fff">Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($wasathiyah_fields as $wf => $wl): ?>
                        <tr>
                            <td style="padding:5px 8px;border-bottom:1px solid #f0f0f0"><?= htmlspecialchars($wl) ?></td>
                            <td style="text-align:center;border-bottom:1px solid #f0f0f0">
                                <input type="radio" name="<?= $wf ?>" value="1" id="<?= $wf ?>_1_m" class="w-radio-<?= $wf ?>">
                            </td>
                            <td style="text-align:center;border-bottom:1px solid #f0f0f0">
                                <input type="radio" name="<?= $wf ?>" value="0" id="<?= $wf ?>_0_m" class="w-radio-<?= $wf ?>">
                            </td>
                            <td style="padding:4px 6px;border-bottom:1px solid #f0f0f0">
                                <textarea name="<?= $wf ?>_desc" id="<?= $wf ?>_desc_m" rows="2"
                                    style="width:100%;font-size:.8rem;border:1px solid #d1d5db;border-radius:6px;padding:4px 6px;resize:vertical;font-family:inherit"
                                    placeholder="Description…"></textarea>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- Performance & Conduct -->
                <div style="font-weight:700;font-size:.9rem;margin-bottom:8px;color:#1f3864;text-transform:uppercase;letter-spacing:.5px">
                    Performance &amp; Conduct <small style="font-weight:400;font-size:.75rem;color:#6b7280">(Scale 1–6)</small>
                </div>
                <table style="width:100%;border-collapse:collapse;font-size:.85rem;margin-bottom:16px">
                    <thead>
                        <tr>
                            <th style="text-align:left;padding:4px 8px;background:#1f3864;color:#fff;width:28%">Item</th>
                            <?php for ($s=1;$s<=6;$s++): ?>
                            <th style="padding:4px 8px;background:#1f3864;color:#fff;text-align:center;width:32px"><?= $s ?></th>
                            <?php endfor; ?>
                            <th style="text-align:left;padding:4px 8px;background:#1f3864;color:#fff">Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($conduct_fields as $cf => $cl): ?>
                        <tr>
                            <td style="padding:5px 8px;border-bottom:1px solid #f0f0f0"><?= htmlspecialchars($cl) ?></td>
                            <?php for ($s=1;$s<=6;$s++): ?>
                            <td style="text-align:center;border-bottom:1px solid #f0f0f0">
                                <input type="radio" name="<?= $cf ?>" value="<?= $s ?>" id="<?= $cf ?>_<?= $s ?>_m" class="pc-radio-<?= $cf ?>">
                            </td>
                            <?php endfor; ?>
                            <td style="padding:4px 6px;border-bottom:1px solid #f0f0f0">
                                <textarea name="<?= $cf ?>_desc" id="<?= $cf ?>_desc_m" rows="2"
                                    style="width:100%;font-size:.8rem;border:1px solid #d1d5db;border-radius:6px;padding:4px 6px;resize:vertical;font-family:inherit"
                                    placeholder="Description…"></textarea>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- Attendance -->
                <div style="font-weight:700;font-size:.9rem;margin-bottom:8px;color:#1f3864;text-transform:uppercase;letter-spacing:.5px">
                    Attendance
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;margin-bottom:16px">
                    <div>
                        <label class="form-label" style="font-size:.8rem">Total Days</label>
                        <input type="number" name="att_total_days"   id="att_total"   class="form-control" min="0" value="0" style="font-size:.85rem">
                    </div>
                    <div>
                        <label class="form-label" style="font-size:.8rem">Days Absent</label>
                        <input type="number" name="att_days_absent"  id="att_absent"  class="form-control" min="0" value="0" style="font-size:.85rem">
                    </div>
                    <div>
                        <label class="form-label" style="font-size:.8rem">Days Present</label>
                        <input type="number" name="att_days_present" id="att_present" class="form-control" min="0" value="0" style="font-size:.85rem" readonly>
                    </div>
                </div>

                <!-- Comments -->
                <div style="font-weight:700;font-size:.9rem;margin-bottom:8px;color:#1f3864;text-transform:uppercase;letter-spacing:.5px">
                    Comments
                </div>
                <div class="form-group">
                    <label class="form-label" style="font-size:.82rem">Homeroom Teacher's Comment</label>
                    <textarea name="catatan_wali" id="catatanWali" class="form-control" rows="3"
                        placeholder="Enter homeroom teacher comment..."></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label" style="font-size:.82rem">Boarding Guardian's Comment</label>
                    <textarea name="catatan_boarding" id="catatanBoarding" class="form-control" rows="3"
                        placeholder="Enter boarding guardian comment..."></textarea>
                </div>

            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px;padding:14px 24px;border-top:1px solid #e5e7eb">
                <button type="button" onclick="closeTermModal()" class="btn btn-secondary" style="border-radius:30px">Batal</button>
                <button type="submit" class="btn btn-primary" style="border-radius:30px">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
var wasathiyahFields = <?= json_encode(array_keys($wasathiyah_fields)) ?>;
var conductFields    = <?= json_encode(array_keys($conduct_fields)) ?>;

function openTermModal(data) {
    document.getElementById('modalSiswaUid').value = data.uid;
    document.getElementById('modalTermTitle').textContent = 'Term Data — ' + data.nama;
    document.getElementById('modalTermSub').textContent   = '<?= e($term_labels[$term]) ?>';

    var ex = data.ex || {};

    // Wasathiyah radios + descriptions
    wasathiyahFields.forEach(function(f) {
        var val = ex[f];
        document.querySelectorAll('.w-radio-' + f).forEach(function(r) { r.checked = false; });
        if (val === 1 || val === '1') document.getElementById(f + '_1_m').checked = true;
        else if (val === 0 || val === '0') document.getElementById(f + '_0_m').checked = true;
        var descEl = document.getElementById(f + '_desc_m');
        if (descEl) descEl.value = ex[f + '_desc'] || '';
    });

    // Conduct radios + descriptions
    conductFields.forEach(function(f) {
        var val = ex[f];
        document.querySelectorAll('.pc-radio-' + f).forEach(function(r) { r.checked = false; });
        if (val) {
            var el = document.getElementById(f + '_' + parseInt(val) + '_m');
            if (el) el.checked = true;
        }
        var descEl = document.getElementById(f + '_desc_m');
        if (descEl) descEl.value = ex[f + '_desc'] || '';
    });

    // Attendance
    document.getElementById('att_total').value   = ex.att_total_days   || 0;
    document.getElementById('att_absent').value  = ex.att_days_absent  || 0;
    document.getElementById('att_present').value = ex.att_days_present || 0;

    // Comments
    document.getElementById('catatanWali').value     = ex.catatan_wali     || '';
    document.getElementById('catatanBoarding').value = ex.catatan_boarding || '';

    document.getElementById('modalTermInput').style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeTermModal() {
    document.getElementById('modalTermInput').style.display = 'none';
    document.body.style.overflow = '';
}

// Auto-compute present = total - absent
['att_total','att_absent'].forEach(function(id) {
    document.getElementById(id).addEventListener('input', function() {
        var total  = parseInt(document.getElementById('att_total').value)  || 0;
        var absent = parseInt(document.getElementById('att_absent').value) || 0;
        document.getElementById('att_present').value = Math.max(0, total - absent);
    });
});

// Close modal on backdrop click
document.getElementById('modalTermInput').addEventListener('click', function(e) {
    if (e.target === this) closeTermModal();
});
</script>

<?php if ($role === 'wali_asrama'): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('input[type="radio"], input[type="number"], textarea:not(#catatanBoarding)').forEach(function(el) {
        if (el.id !== 'modalSiswaUid' && el.name !== 'ta_id' && el.name !== 'kelas_id' && el.name !== 'term' && el.name !== 'siswa_user_id') {
            el.disabled = true;
        }
    });
});
</script>
<?php endif; ?>
