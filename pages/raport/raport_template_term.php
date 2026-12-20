<?php
/**
 * pages/raport/raport_template_term.php
 * Template Rapor Term — khusus kelas Global (bilingual, 4 term per tahun)
 *
 * Term 1 : Juli – September
 * Term 2 : Oktober – Desember
 * Term 3 : Januari – Maret
 * Term 4 : April – Juni
 *
 * Halaman 1  — Header + Identitas + DINIYYAH SUBJECTS + NATIONAL SUBJECTS + PEARSON EDEXCEL SUBJECTS + WASATHIYAH VALUES
 * Halaman 2  — PERFORMANCE AND CONDUCT + Deskripsi per mapel
 * Halaman 3  — Homeroom Teacher Comment + Boarding Guardian Comment + Attendance + GRADING RUBRIC + TTD
 *
 * Variabel dari raport_data.php:
 *   $siswa, $ta, $kelas, $nilai_list, $absensi, $wali_kelas, $kepsek
 *   $data_raport_term  (dari raport_data.php — wasathiyah, conduct, comments, attendance)
 *   $jenis='term', $bulan = nomor term (1-4)
 *   $tgl_override (opsional)
 */

$sekolah  = sekolah_info();
$term_num = max(1, min(4, (int)$bulan));   // 1-4

// ── Term label ────────────────────────────────────────────────────────────
$term_periods = [
    1 => ['label' => 'Term 1', 'period' => 'July – September'],
    2 => ['label' => 'Term 2', 'period' => 'October – December'],
    3 => ['label' => 'Term 3', 'period' => 'January – March'],
    4 => ['label' => 'Term 4', 'period' => 'April – June'],
];
$term_info   = $term_periods[$term_num] ?? $term_periods[1];
$term_label  = $term_info['label'];
$term_period = $term_info['period'];

// ── Semester label ────────────────────────────────────────────────────────
$ta_sem = (int)($ta['semester'] ?? 1);
$sem_lbl = $ta_sem === 1 ? 'Odd' : 'Even';

// ── Grade (tingkat kelas) ─────────────────────────────────────────────────
$nama_kls_raw = strtoupper($siswa['nama_kelas'] ?? '');
if (strpos($nama_kls_raw, 'XII') !== false)      $grade_num = '12';
elseif (strpos($nama_kls_raw, 'XI') !== false)   $grade_num = '11';
elseif (strpos($nama_kls_raw, 'X') !== false)    $grade_num = '10';
else                                              $grade_num = $siswa['tingkat'] ?? '';

// ── Logo ─────────────────────────────────────────────────────────────────
if (!isset($logo_url)) {
    $logo_candidates = ['logoihbs.png', 'logo.png', 'logo.jpg', 'logo.webp'];
    $logo_url = '';
    foreach ($logo_candidates as $lc) {
        if (file_exists(UPLOAD_DIR . 'logos/' . $lc)) {
            $logo_url = UPLOAD_URL . 'logos/' . $lc;
            break;
        }
    }
    if (!$logo_url && !empty($sekolah['logo'])) {
        $logo_url = UPLOAD_URL . htmlspecialchars($sekolah['logo']);
    }
}

// ── Logo Pearson Edexcel ──────────────────────────────────────────────────
$pearson_logo_url = '';
$pearson_candidates = [
    'logos/edexcel.png', 'logos/Edexcel.png', 'logos/EDEXCEL.PNG', 'logos/edexcel.PNG', 'logos/edexcel.jpg', 'logos/edexcel.webp',
    'logos/pearson.png', 'logos/Pearson.png', 'logos/pearson_edexcel.png', 'logos/Pearson_Edexcel.png',
    'edexcel.png', 'Edexcel.png', 'EDEXCEL.PNG', 'edexcel.PNG', 'pearson.png', 'Pearson.png', 'pearson_edexcel.png'
];
foreach ($pearson_candidates as $cand) {
    if (file_exists(UPLOAD_DIR . $cand)) {
        $pearson_logo_url = UPLOAD_URL . $cand;
        break;
    }
}
// Fallback scan directory (case-insensitive on Linux cPanel)
if (!$pearson_logo_url && is_dir(UPLOAD_DIR . 'logos')) {
    $files_in_logos = scandir(UPLOAD_DIR . 'logos');
    foreach ($files_in_logos as $fn) {
        if (stripos($fn, 'edexcel') !== false || stripos($fn, 'pearson') !== false) {
            $pearson_logo_url = UPLOAD_URL . 'logos/' . $fn;
            break;
        }
    }
}
if (!$pearson_logo_url && is_dir(UPLOAD_DIR)) {
    $files_in_uploads = scandir(UPLOAD_DIR);
    foreach ($files_in_uploads as $fn) {
        if (is_file(UPLOAD_DIR . $fn) && (stripos($fn, 'edexcel') !== false || stripos($fn, 'pearson') !== false)) {
            $pearson_logo_url = UPLOAD_URL . $fn;
            break;
        }
    }
}

// ── Kriteria nilai ────────────────────────────────────────────────────────
$krit_a = (float)($sekolah['kriteria_a_min'] ?? 90);
$krit_b = (float)($sekolah['kriteria_b_min'] ?? 80);
$krit_c = (float)($sekolah['kriteria_c_min'] ?? 70);
$krit_d = (float)($sekolah['kriteria_d_min'] ?? 60);
$krit_e = (float)($sekolah['kriteria_e_min'] ?? 50);

// ── Tanggal cetak ─────────────────────────────────────────────────────────
$tgl_ts  = isset($tgl_override) && $tgl_override ? strtotime($tgl_override) : time();
$bulan_en_map = [1=>'January',2=>'February',3=>'March',4=>'April',5=>'May',6=>'June',
                 7=>'July',8=>'August',9=>'September',10=>'October',11=>'November',12=>'December'];
$day_n = (int)date('j', $tgl_ts);
$mon_n = (int)date('n', $tgl_ts);
$yr_n  = date('Y', $tgl_ts);
$ord   = ($day_n % 10 === 1 && $day_n !== 11) ? 'st'
       : (($day_n % 10 === 2 && $day_n !== 12) ? 'nd'
       : (($day_n % 10 === 3 && $day_n !== 13) ? 'rd' : 'th'));
$tgl_cetak = ($sekolah['kota'] ?? 'Depok') . ', ' . $day_n . $ord . ' ' . ($bulan_en_map[$mon_n] ?? '') . ' ' . $yr_n;

// ── Grade scale (Pearson-style 1-6 / A+ system) ───────────────────────────
// Mark → Grade
function term_grade(float $mark): string {
    if ($mark >= 90) return 'A+';
    if ($mark >= 80) return 'A';
    if ($mark >= 70) return 'B';
    if ($mark >= 60) return 'C';
    if ($mark >= 50) return 'D';
    return 'E';
}

// ── Filter sub-pages ──────────────────────────────────────────────────────
$sub_pages_param = $_GET['sub_page'] ?? 'all';
$show_all        = ($sub_pages_param === 'all');
$show_pg         = [];
if (!$show_all) {
    foreach (explode(',', $sub_pages_param) as $sp) $show_pg[trim($sp)] = true;
}
if (!function_exists('show_subpage')) {
    function show_subpage(string $pg, bool $all, array $map): bool {
        return $all || !empty($map[$pg]);
    }
}

// ── Pisahkan nilai berdasarkan kelompok ───────────────────────────────────
// Diniyah   = kelompok 'Diniyah'
// National  = kelompok 'National' atau 'A' atau 'B' (non-Pearson, non-Diniyah)
// Pearson   = kelompok 'Pearson'
$nilai_diniyah  = [];
$nilai_national = [];
$nilai_pearson  = [];
foreach ($nilai_list as $nv) {
    $kg = $nv['kelompok'] ?? '';
    if ($kg === 'Diniyah')  $nilai_diniyah[]  = $nv;
    elseif ($kg === 'Pearson') $nilai_pearson[] = $nv;
    else                    $nilai_national[] = $nv;
}

// ── Raport Term data (wasathiyah, conduct, comments) ─────────────────────
$rt = $data_raport_term ?? [];

// ── Wasathiyah values definition ─────────────────────────────────────────
$wasathiyah_values = [
    ['field' => 'w_tawazuth',   'name' => 'Tawazzuth (Moderation)',           'default_desc' => 'Demonstrates balanced thinking and avoids extreme attitudes'],
    ['field' => 'w_tawazun',    'name' => 'Tawazun (Balance)',                 'desc' => 'Maintains harmony between rights and responsibilities, material and spiritual needs'],
    ['field' => 'w_itidal',     'name' => 'I\'tidal (Justice)',                'desc' => 'Acts fairly and gives others their due rights'],
    ['field' => 'w_tasamuh',    'name' => 'Tasamuh (Tolerance)',               'desc' => 'Shows respect and acceptance toward differences in opinions, beliefs, and culture'],
    ['field' => 'w_musawah',    'name' => 'Musawah (Equality)',                'desc' => 'Treats others equally without discrimination'],
    ['field' => 'w_syura',      'name' => 'Syura (Discussion)',                'desc' => 'Participates in dialogue and decision-making through mutual consultation'],
    ['field' => 'w_ishlah',     'name' => 'Ishlah (Reform)',                   'desc' => 'Contributes to positive change and improvement in self and community'],
    ['field' => 'w_aulawiyah',  'name' => 'Aulawiyah (Prioritisation)',        'desc' => 'Places priorities wisely and focuses on what is most important'],
    ['field' => 'w_tathawwur',  'name' => 'Tathawwur wa Ibtikar (Innovation)', 'desc' => 'Demonstrates creativity, openness to change, and new ideas'],
    ['field' => 'w_tahadhdur',  'name' => 'Tahadhdur (Civilized)',             'desc' => 'Upholds civilised behaviour, manners, and contributes to societal progress'],
];

// ── Performance & Conduct definitions ────────────────────────────────────
$conduct_items = [
    ['field' => 'pc_academic_effort', 'name' => 'Academic Effort',    'desc' => 'shows effort, diligence, and responsibility in completing tasks and learning'],
    ['field' => 'pc_participation',   'name' => 'Class Participation', 'desc' => 'engages actively in discussions, asking and answering questions in class'],
    ['field' => 'pc_respect',         'name' => 'Respect and Manner',  'desc' => 'demonstrates respect, politeness, and proper etiquette toward teachers and peers'],
    ['field' => 'pc_cleanliness',     'name' => 'Cleanliness and Order','desc' => 'Maintains personal hygiene, classroom cleanliness, and overall neatness'],
    ['field' => 'pc_social_skill',    'name' => 'Social Skill',         'desc' => 'shows ability to interact, collaborate, and build positive relationships with others'],
];

// ── Helper: nama mapel singkat untuk tampilan ─────────────────────────────
if (!function_exists('fmt_nama_mapel')) {
    function fmt_nama_mapel(string $nama): string {
        $pos = strpos($nama, '/');
        if ($pos === false) return htmlspecialchars($nama);
        $before = htmlspecialchars(rtrim(substr($nama, 0, $pos)));
        $after  = htmlspecialchars(ltrim(substr($nama, $pos + 1)));
        return $before . ' / <em style="font-weight:normal">' . $after . '</em>';
    }
}

// ── Build "all previous terms" nilai for Pearson progressive table ────────
// For Pearson table, we show Term1–Term4 columns progressively.
// Fetch nilai for all terms (1-4) for Pearson subjects.
$pearson_all_terms = [];   // [mapel_id][term] = nilai_akhir
if (!empty($nilai_pearson)) {
    $pearson_mids = array_unique(array_filter(array_column($nilai_pearson, 'mapel_id')));
    if (!empty($pearson_mids)) {
        $in_p = implode(',', array_map('intval', $pearson_mids));
        $pearson_rows = db_query(
            "SELECT mapel_id, bulan as term, nilai_akhir
             FROM nilai
             WHERE siswa_user_id = :uid AND tahun_ajaran_id = :ta AND jenis_raport = 'term'
               AND mapel_id IN ($in_p) AND bulan IS NOT NULL",
            [':uid' => $siswa_uid, ':ta' => $ta_id]
        );
        foreach ($pearson_rows as $pr) {
            $pearson_all_terms[(int)$pr['mapel_id']][(int)$pr['term']] = (float)$pr['nilai_akhir'];
        }
    }
}

// ── YTD average for Pearson (average of filled terms up to current) ────────
function pearson_ytd(int $mapel_id, int $current_term, array $all_terms): ?float {
    $vals = [];
    for ($t = 1; $t <= $current_term; $t++) {
        if (isset($all_terms[$mapel_id][$t])) {
            $v = $all_terms[$mapel_id][$t];
            if ($v > 0) $vals[] = $v;
        }
    }
    if (empty($vals)) return null;
    return round(array_sum($vals) / count($vals), 2);
}

// ── SA1/SA2 from dedicated SA jenis (sa1 / sa2) — same mapel_id ──────────
// If school stores SA in separate jenis ('sa1','sa2'), fetch them.
// Fallback: columns sa1/sa2 on nilai row (future). For now leave as null.
$pearson_sa = [];   // [mapel_id]['sa1'/'sa2'] = nilai_akhir

// ── CSS khusus Term ───────────────────────────────────────────────────────
?>
<style>
.term-page { font-family: 'Times New Roman', serif; }
.term-tbl  { width:100%; border-collapse:collapse; font-size:9.5pt; table-layout:fixed; }
.term-tbl th, .term-tbl td { border:1px solid #000; padding:4px 7px; overflow:hidden; }
/* NO dan Subject lebar absolut, sama di semua tabel subjects */
.term-col-no      { width:4.5%; }
.term-col-subject { width:28%; }
.term-th-blue { background:#1f3864; color:#fff; font-weight:700; text-align:center; }
.term-th-dkblue { background:#0d1e3e; color:#fff; font-weight:700; text-align:center; }
.term-row-alt { background:#dce6f1; }
.term-section-hdr { background:#1f3864; color:#fff; font-weight:700;
    text-align:center; padding:5px 8px; font-size:10pt; letter-spacing:.5px; }
</style>

<?php
// ═══════════════════════════════════════════════════════════════════════════
// HALAMAN 1 — Cover + Subjects + Wasathiyah
// ═══════════════════════════════════════════════════════════════════════════
if (show_subpage('1', $show_all, $show_pg)):
?>
<div class="raport-page raport-page-sem term-page" id="termPage1">

    <!-- ── HEADER SEKOLAH ── -->
    <table style="width:100%;border-bottom:3px solid #000;padding-bottom:8px;margin-bottom:6px">
        <tr>
            <td style="width:100px;vertical-align:middle;text-align:left">
                <?php if ($logo_url): ?>
                <img src="<?= $logo_url ?>" alt="Logo" style="width:60px;height:60px;object-fit:contain">
                <?php else: ?>
                <div style="width:60px;height:60px;border:2px solid #333;border-radius:50%;
                    display:flex;align-items:center;justify-content:center;
                    font-size:8pt;font-weight:700;color:#333;text-align:center">LOGO</div>
                <?php endif; ?>
            </td>
            <td style="vertical-align:middle;text-align:center;padding:0 4px">
                <?php if (!empty($sekolah['nama_yayasan'])): ?>
                <div style="font-size:10pt;font-weight:600"><?= htmlspecialchars($sekolah['nama_yayasan']) ?></div>
                <?php endif; ?>
                <div style="font-size:17pt;font-weight:900;text-transform:uppercase;line-height:1.1;margin:2px 0">
                    <?= htmlspecialchars($sekolah['nama_sekolah'] ?? '') ?>
                </div>
                <div style="font-size:8pt"><?= htmlspecialchars($sekolah['alamat'] ?? '') ?></div>
                <div style="font-size:8pt">
                    Telp./Fax: <?= htmlspecialchars($sekolah['telp'] ?? '') ?>
                    <?php if (!empty($sekolah['website'])): ?> | Website: <?= htmlspecialchars($sekolah['website']) ?><?php endif; ?>
                    <?php if (!empty($sekolah['email'])): ?> | E-mail: <?= htmlspecialchars($sekolah['email']) ?><?php endif; ?>
                </div>
            </td>
            <td style="width:100px;vertical-align:middle;text-align:right">
                <!-- Pearson Edexcel logo -->
                <?php if ($pearson_logo_url): ?>
                <img src="<?= $pearson_logo_url ?>" alt="Pearson Edexcel" style="max-width:95px;max-height:45px;object-fit:contain;display:block;margin-left:auto">
                <?php else: ?>
                <!-- Vector SVG Fallback (Pearson Edexcel Logo) -->
                <div style="display:inline-block;text-align:right">
                    <svg width="95" height="35" viewBox="0 0 280 100" fill="none" xmlns="http://www.w3.org/2000/svg" style="display:block;margin-left:auto">
                        <circle cx="45" cy="50" r="42" fill="#008ba0"/>
                        <path d="M45 22 C32 22 23 30 23 42 C23 46 25 49 28 49 C31 49 33 47 33 44 C33 39 38 32 46 32 C53 32 58 37 58 44 C58 52 48 57 44 65 C43 67 42 70 42 74 C42 76 44 78 46 78 C48 78 50 76 50 74 C51 68 60 62 66 54 C71 47 70 34 62 27 C57 23 51 22 45 22 Z" fill="#ffffff"/>
                        <circle cx="46" cy="86" r="4.5" fill="#ffffff"/>
                        <text x="100" y="48" font-family="'Times New Roman', Times, serif" font-size="44" fill="#231f20">Pearson</text>
                        <text x="100" y="88" font-family="Arial, Helvetica, sans-serif" font-weight="bold" font-size="42" fill="#231f20">Edexcel</text>
                    </svg>
                </div>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <!-- ── JUDUL ── -->
    <div style="text-align:center;margin:8px 0 4px">
        <div style="font-size:14pt;font-weight:900;text-transform:uppercase;letter-spacing:.5px">
            <?= htmlspecialchars($term_label) ?> PROGRESS REPORT
        </div>
        <div style="font-size:9.5pt;font-style:italic"><?= htmlspecialchars($term_period) ?></div>
        <div style="font-size:9.5pt;font-weight:700">Academic Year <?= htmlspecialchars($ta['nama'] ?? '') ?></div>
    </div>

    <!-- ── IDENTITAS SISWA ── -->
    <table style="width:100%;border-collapse:collapse;font-size:9.5pt;margin:6px 0 8px">
        <tr>
            <td style="width:14%;padding:2px 0"><strong>NIPD</strong></td>
            <td style="width:1%;padding:2px 2px">:</td>
            <td style="width:30%"><?= htmlspecialchars($siswa['nis'] ?? '') ?></td>
            <td style="width:14%;padding:2px 0"><strong>Grade</strong></td>
            <td style="width:1%;padding:2px 2px">:</td>
            <td><?= htmlspecialchars($grade_num) ?></td>
        </tr>
        <tr>
            <td style="padding:2px 0"><strong>NISN</strong></td>
            <td style="padding:2px 2px">:</td>
            <td><?= htmlspecialchars($siswa['nisn'] ?? '') ?></td>
            <td style="padding:2px 0"><strong>Class</strong></td>
            <td style="padding:2px 2px">:</td>
            <td><?= htmlspecialchars($siswa['nama_kelas'] ?? '') ?></td>
        </tr>
        <tr>
            <td style="padding:2px 0"><strong>Name</strong></td>
            <td style="padding:2px 2px">:</td>
            <td><strong><?= htmlspecialchars($siswa['nama_lengkap'] ?? '') ?></strong></td>
            <td style="padding:2px 0"><strong>Semester</strong></td>
            <td style="padding:2px 2px">:</td>
            <td><?= htmlspecialchars($sem_lbl) ?></td>
        </tr>
    </table>

    <!-- ── DINIYYAH SUBJECTS ── -->
    <?php if (!empty($nilai_diniyah)): ?>
    <div class="term-section-hdr" style="margin-bottom:0">DINIYYAH SUBJECTS</div>
    <table class="term-tbl" style="margin-bottom:8px">
        <colgroup>
            <col class="term-col-no">
            <col class="term-col-subject">
            <col style="width:7.5%">
            <col style="width:7.5%">
            <col>
        </colgroup>
        <thead>
            <tr>
                <th class="term-th-blue">NO.</th>
                <th class="term-th-blue">Subject</th>
                <th class="term-th-blue">Mark</th>
                <th class="term-th-blue">Grade</th>
                <th class="term-th-blue">Competency Achievement</th>
            </tr>
        </thead>
        <tbody>
            <?php $dn = 0; foreach ($nilai_diniyah as $nv):
                $dn++;
                $na_d  = (float)($nv['nilai_akhir'] ?? 0);
                $has_d = $nv['id'] !== null;
                $grd_d = $has_d ? term_grade($na_d) : '';
                $desk_d = trim($nv['competency'] ?? '') ?: trim($nv['deskripsi'] ?? '') ?: trim($nv['catatan'] ?? '');
            ?>
            <tr<?= $dn % 2 === 0 ? '' : '' ?>>
                <td style="text-align:center"><?= $dn ?></td>
                <td><?= htmlspecialchars($nv['nama_mapel'] ?? '') ?></td>
                <td style="text-align:center;font-weight:700"><?= $has_d && $na_d > 0 ? number_format($na_d, 0) : ($has_d ? '0' : '') ?></td>
                <td style="text-align:center;font-weight:700"><?= htmlspecialchars($grd_d) ?></td>
                <td style="font-size:8.5pt;text-align:justify"><?= htmlspecialchars($desk_d) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <!-- ── NATIONAL SUBJECTS ── -->
    <?php if (!empty($nilai_national)): ?>
    <div class="term-section-hdr" style="margin-bottom:0">NATIONAL SUBJECTS</div>
    <table class="term-tbl" style="margin-bottom:8px">
        <colgroup>
            <col class="term-col-no">
            <col class="term-col-subject">
            <col style="width:7.5%">
            <col style="width:7.5%">
            <col>
        </colgroup>
        <thead>
            <tr>
                <th class="term-th-blue">NO.</th>
                <th class="term-th-blue">Subject</th>
                <th class="term-th-blue">Mark</th>
                <th class="term-th-blue">Grade</th>
                <th class="term-th-blue">Competency Achievement</th>
            </tr>
        </thead>
        <tbody>
            <?php $nn = count($nilai_diniyah); foreach ($nilai_national as $nv):
                $nn++;
                $na_n  = (float)($nv['nilai_akhir'] ?? 0);
                $has_n = $nv['id'] !== null;
                $grd_n = $has_n ? term_grade($na_n) : '';
                $desk_n = trim($nv['competency'] ?? '') ?: trim($nv['deskripsi'] ?? '') ?: trim($nv['catatan'] ?? '');
            ?>
            <tr>
                <td style="text-align:center"><?= $nn ?></td>
                <td><?= htmlspecialchars($nv['nama_mapel'] ?? '') ?></td>
                <td style="text-align:center;font-weight:700"><?= $has_n && $na_n > 0 ? number_format($na_n, 0) : ($has_n ? '0' : '') ?></td>
                <td style="text-align:center;font-weight:700"><?= htmlspecialchars($grd_n) ?></td>
                <td style="font-size:8.5pt;text-align:justify"><?= htmlspecialchars($desk_n) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <!-- ── PEARSON EDEXCEL SUBJECTS ── -->
    <?php if (!empty($nilai_pearson)):
        // Hitung average dari kolom YTD per row
        $pearson_ytd_all = [];
        foreach ($nilai_pearson as $pv) {
            $mid = (int)($pv['mapel_id'] ?? 0);
            $pearson_ytd_all[$mid] = pearson_ytd($mid, $term_num, $pearson_all_terms);
        }
    ?>
    <div class="term-section-hdr" style="margin-bottom:0">PEARSON EDEXCEL SUBJECTS</div>
    <table class="term-tbl" style="margin-bottom:4px">
        <colgroup>
            <col class="term-col-no">
            <col class="term-col-subject">
            <col style="width:8.4%">
            <col style="width:8.4%">
            <col style="width:8.4%">
            <col style="width:8.4%">
            <col style="width:8.4%">
            <col style="width:8.4%">
            <col style="width:8.4%">
            <col style="width:7.1%">
        </colgroup>
        <thead>
            <tr>
                <th class="term-th-blue" rowspan="2">NO.</th>
                <th class="term-th-blue" rowspan="2">Subject</th>
                <th class="term-th-blue" colspan="4" style="font-size:8.5pt">Progress Assessment</th>
                <th class="term-th-blue" colspan="2" style="font-size:8pt">Semestral<br>Assessment</th>
                <th class="term-th-blue" rowspan="2">YTD</th>
                <th class="term-th-blue" rowspan="2">Grade</th>
            </tr>
            <tr>
                <th class="term-th-blue" style="font-size:8pt">Term 1</th>
                <th class="term-th-blue" style="font-size:8pt">Term 2</th>
                <th class="term-th-blue" style="font-size:8pt">Term 3</th>
                <th class="term-th-blue" style="font-size:8pt">Term 4</th>
                <th class="term-th-blue" style="font-size:8pt">SA1</th>
                <th class="term-th-blue" style="font-size:8pt">SA2</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $pn = count($nilai_diniyah) + count($nilai_national);
            $ytd_sum = 0; $ytd_cnt = 0;
            foreach ($nilai_pearson as $pv):
                $pn++;
                $mid_p = (int)($pv['mapel_id'] ?? 0);
                $ytd_p = $pearson_ytd_all[$mid_p];
                $grd_p = $ytd_p !== null ? term_grade($ytd_p) : '';
                $sa1_p = $pearson_sa[$mid_p]['sa1'] ?? null;
                $sa2_p = $pearson_sa[$mid_p]['sa2'] ?? null;
                if ($ytd_p !== null) { $ytd_sum += $ytd_p; $ytd_cnt++; }
            ?>
            <tr>
                <td style="text-align:center"><?= $pn ?></td>
                <td><?= htmlspecialchars($pv['nama_mapel'] ?? '') ?></td>
                <?php for ($t = 1; $t <= 4; $t++):
                    $tv = $pearson_all_terms[$mid_p][$t] ?? null;
                    $is_current = ($t === $term_num);
                ?>
                <td style="text-align:center;<?= $t > $term_num ? 'background:#e0e0e0;' : '' ?><?= $is_current ? 'font-weight:700;' : '' ?>">
                    <?= $tv !== null && $tv > 0 ? number_format($tv, 0) : ($tv === 0.0 && $t <= $term_num ? '0' : '') ?>
                </td>
                <?php endfor; ?>
                <td style="text-align:center;<?= $term_num < 3 ? 'background:#e0e0e0;' : '' ?>">
                    <?= $sa1_p !== null ? number_format($sa1_p, 0) : '' ?></td>
                <td style="text-align:center;<?= $term_num < 4 ? 'background:#e0e0e0;' : '' ?>">
                    <?= $sa2_p !== null ? number_format($sa2_p, 0) : '' ?></td>
                <td style="text-align:center;font-weight:700">
                    <?= $ytd_p !== null ? number_format($ytd_p, 0) : '' ?></td>
                <td style="text-align:center;font-weight:700"><?= htmlspecialchars($grd_p) ?></td>
            </tr>
            <?php endforeach; ?>
            <!-- Average row: colspan 8 → label, col 9 = YTD avg, col 10 = Grade (blank) -->
            <tr style="font-weight:700;background:#f9f9f9">
                <td colspan="8" style="text-align:right;padding-right:10px">Average</td>
                <td style="text-align:center">
                    <?= $ytd_cnt > 0 ? number_format(round($ytd_sum / $ytd_cnt, 2), 2) : '' ?>
                </td>
                <td></td>
            </tr>
        </tbody>
    </table>
    <?php endif; ?>

    <!-- ── WASATHIYAH VALUES ── -->
    <div class="term-section-hdr" style="margin-bottom:0;margin-top:6px">WASATHIYAH VALUES</div>
    <table class="term-tbl" style="margin-bottom:8px">
        <colgroup>
            <col style="width:32.5%">
            <col style="width:11%">
            <col style="width:11%">
            <col>
        </colgroup>
        <thead>
            <tr>
                <th class="term-th-blue">Value</th>
                <th class="term-th-blue" style="font-size:8.5pt">Performed</th>
                <th class="term-th-blue" style="font-size:8.5pt">Not<br>performed</th>
                <th class="term-th-blue">Description</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($wasathiyah_values as $wv):
                $wval = $rt[$wv['field']] ?? null;
                $performed     = ($wval === 1 || $wval === '1');
                $not_performed = ($wval === 0 || $wval === '0');
                $wdesc = trim($rt[$wv['field'].'_desc'] ?? '') ?: ($wv['default_desc'] ?? $wv['desc'] ?? '');
            ?>
            <tr>
                <td style="font-size:9pt"><?= htmlspecialchars($wv['name']) ?></td>
                <td style="text-align:center;font-size:11pt"><?= $performed ? '✓' : '' ?></td>
                <td style="text-align:center;font-size:11pt"><?= $not_performed ? '✓' : '' ?></td>
                <td style="font-size:8.5pt"><?= htmlspecialchars($wdesc) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

</div><!-- /termPage1 -->
<?php endif; // halaman 1 ?>

<?php
// ═══════════════════════════════════════════════════════════════════════════
// HALAMAN 2 — Performance & Conduct + Deskripsi per mapel
// ═══════════════════════════════════════════════════════════════════════════
if (show_subpage('2', $show_all, $show_pg)):
?>
<div class="raport-page raport-page-sem term-page" id="termPage2">

    <!-- ── HEADER singkat ── -->
    <div style="text-align:center;margin-bottom:4px">
        <div style="font-size:11pt;font-weight:900;text-transform:uppercase"><?= htmlspecialchars($term_label) ?> PROGRESS REPORT</div>
        <div style="font-size:9pt"><?= htmlspecialchars($siswa['nama_lengkap'] ?? '') ?> &nbsp;|&nbsp;
            <?= htmlspecialchars($siswa['nama_kelas'] ?? '') ?> &nbsp;|&nbsp;
            Academic Year <?= htmlspecialchars($ta['nama'] ?? '') ?></div>
    </div>

    <!-- ── PERFORMANCE AND CONDUCT ── -->
    <div class="term-section-hdr" style="margin-bottom:0">PERFORMANCE AND CONDUCT</div>
    <table class="term-tbl" style="margin-bottom:8px">
        <colgroup>
            <col style="width:30%">
            <col style="width:3%">
            <col style="width:3%">
            <col style="width:3%">
            <col style="width:3%">
            <col style="width:3%">
            <col style="width:3%">
            <col>
        </colgroup>
        <thead>
            <tr>
                <th class="term-th-blue" rowspan="2"></th>
                <?php for ($s = 1; $s <= 6; $s++): ?>
                <th class="term-th-blue" style="font-size:8.5pt"><?= $s ?></th>
                <?php endfor; ?>
                <th class="term-th-blue" rowspan="2">Description</th>
            </tr>
            <tr style="display:none">
                <th colspan="6"></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($conduct_items as $ci):
                $cval = isset($rt[$ci['field']]) ? (int)$rt[$ci['field']] : null;
                $cdesc = trim($rt[$ci['field'].'_desc'] ?? '') ?: $ci['desc'];
            ?>
            <tr>
                <td style="font-size:9pt"><?= htmlspecialchars($ci['name']) ?></td>
                <?php for ($s = 1; $s <= 6; $s++): ?>
                <td style="text-align:center;font-size:11pt"><?= ($cval !== null && $cval === $s) ? '✓' : '' ?></td>
                <?php endfor; ?>
                <td style="font-size:8.5pt"><?= htmlspecialchars($cdesc) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- ── NOTE / COMMENT (FOR EACH STUDENT) PER MAPEL ── -->
    <?php
    // Semua mapel berurutan: Diniyah, National, Pearson
    $all_desc_mapel = array_merge($nilai_diniyah, $nilai_national, $nilai_pearson);
    $desc_no = 0;
    foreach ($all_desc_mapel as $nv):
        $desc_no++;
        $desk_all = trim($nv['catatan'] ?? '') ?: trim($nv['competency'] ?? '') ?: trim($nv['deskripsi'] ?? '');
    ?>
    <div style="margin-bottom:8px">
        <div style="background:#1f3864;color:#fff;font-weight:700;padding:3px 8px;font-size:9.5pt">
            <?= $desc_no ?>. <?= htmlspecialchars($nv['nama_mapel'] ?? '') ?>
        </div>
        <div style="border:1px solid #000;border-top:0;padding:6px 10px;font-size:9pt;min-height:36px;line-height:1.6;text-align:justify">
            <?= $desk_all ? htmlspecialchars($desk_all) : '&nbsp;' ?>
        </div>
    </div>
    <?php endforeach; ?>

</div><!-- /termPage2 -->
<?php endif; // halaman 2 ?>

<?php
// ═══════════════════════════════════════════════════════════════════════════
// HALAMAN 3 — Comments + Attendance + Grading Rubric + TTD
// ═══════════════════════════════════════════════════════════════════════════
if (show_subpage('3', $show_all, $show_pg)):
    $catatan_wali     = $rt['catatan_wali']     ?? '';
    $catatan_boarding = $rt['catatan_boarding'] ?? '';
    $att_absent  = (int)($rt['att_days_absent']  ?? $absensi['sakit'] + $absensi['izin'] + $absensi['alpa'] ?? 0);
    $att_total   = (int)($rt['att_total_days']   ?? 0);
    $att_present = (int)($rt['att_days_present'] ?? ($att_total > 0 ? $att_total - $att_absent : 0));
?>
<div class="raport-page raport-page-sem term-page" id="termPage3">

    <!-- ── HEADER singkat ── -->
    <div style="text-align:center;margin-bottom:6px">
        <div style="font-size:11pt;font-weight:900;text-transform:uppercase"><?= htmlspecialchars($term_label) ?> PROGRESS REPORT</div>
        <div style="font-size:9pt"><?= htmlspecialchars($siswa['nama_lengkap'] ?? '') ?> &nbsp;|&nbsp;
            <?= htmlspecialchars($siswa['nama_kelas'] ?? '') ?> &nbsp;|&nbsp;
            Academic Year <?= htmlspecialchars($ta['nama'] ?? '') ?></div>
    </div>

    <!-- ── Homeroom Teacher's Comment ── -->
    <table style="width:100%;border-collapse:collapse;margin-bottom:10px">
        <tr>
            <th style="background:#1f3864;color:#ffffff;border:1px solid #000;padding:4px 8px;font-size:10pt;text-align:center;font-weight:700">
                Homeroom Teacher's Comment
            </th>
        </tr>
        <tr>
            <td style="border:1px solid #000;padding:8px 10px;min-height:60px;vertical-align:top;line-height:1.6;text-align:justify;font-size:9.5pt">
                <?= $catatan_wali ? htmlspecialchars($catatan_wali) : '<em style="color:#aaa">Belum diisi / Not yet filled</em>' ?>
            </td>
        </tr>
    </table>

    <!-- ── Boarding Guardian's Comment ── -->
    <table style="width:100%;border-collapse:collapse;margin-bottom:10px">
        <tr>
            <th style="background:#1f3864;color:#ffffff;border:1px solid #000;padding:4px 8px;font-size:10pt;text-align:center;font-weight:700">
                Boarding Guardian's Comment
            </th>
        </tr>
        <tr>
            <td style="border:1px solid #000;padding:8px 10px;min-height:60px;vertical-align:top;line-height:1.6;text-align:justify;font-size:9.5pt">
                <?= $catatan_boarding ? htmlspecialchars($catatan_boarding) : '<em style="color:#aaa">Belum diisi / Not yet filled</em>' ?>
            </td>
        </tr>
    </table>

    <!-- ── Attendance ── -->
    <table style="width:100%;border-collapse:collapse;margin-bottom:10px">
        <tr>
            <td style="border:1px solid #000;background:#b0b0b0;padding:4px 10px;font-weight:700;font-size:9.5pt;width:25%">Attendance:</td>
            <td style="border:1px solid #000;background:#b0b0b0;padding:4px 10px;font-weight:700;font-size:9.5pt;text-align:center;width:40%">
                Days Absent <?= $att_absent > 0 ? "<strong>{$att_absent}</strong>" : '' ?> &nbsp;&nbsp; of Days
            </td>
            <td style="border:1px solid #000;background:#b0b0b0;padding:4px 10px;font-weight:700;font-size:9.5pt;text-align:center;width:35%">
                Days Present: &nbsp;&nbsp; <?= $att_present ?>/ <?= $att_total ?> of Days
            </td>
        </tr>
    </table>

    <!-- ── GRADING RUBRIC ── -->
    <div class="term-section-hdr" style="margin-bottom:0">GRADING RUBRIC</div>
    <table class="term-tbl" style="margin-bottom:10px">
        <colgroup>
            <col style="width:15%">
            <col style="width:9%">
            <col style="width:11%">
            <col>
        </colgroup>
        <thead>
            <tr>
                <th class="term-th-blue">Level of Achievement</th>
                <th class="term-th-blue">Grade</th>
                <th class="term-th-blue">Mark</th>
                <th class="term-th-blue">Description</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="text-align:center;font-weight:700">6</td>
                <td style="text-align:center;font-weight:700">A+</td>
                <td style="text-align:center;font-size:8.5pt">90% - 100%</td>
                <td style="font-size:8.5pt">A consistent and thorough understanding of the required knowledge and skills and the ability to apply them almost exceptionally in a wide variety of situations. The student consistently demonstrates originality and insight and always produces work of high quality.</td>
            </tr>
            <tr class="term-row-alt">
                <td style="text-align:center;font-weight:700">5</td>
                <td style="text-align:center;font-weight:700">A</td>
                <td style="text-align:center;font-size:8.5pt">80% - 89%</td>
                <td style="font-size:8.5pt">A consistent and thorough understanding of the required knowledge and skills and the ability to apply them in a wide variety of situations. The student generally demonstrates originality and insight.</td>
            </tr>
            <tr>
                <td style="text-align:center;font-weight:700">4</td>
                <td style="text-align:center;font-weight:700">B</td>
                <td style="text-align:center;font-size:8.5pt">70% - 79%</td>
                <td style="font-size:8.5pt">A good general understanding of the required knowledge and skills and the ability to apply them in a variety of situations. The student occasionally demonstrates originality and insight.</td>
            </tr>
            <tr class="term-row-alt">
                <td style="text-align:center;font-weight:700">3</td>
                <td style="text-align:center;font-weight:700">C</td>
                <td style="text-align:center;font-size:8.5pt">60% - 69%</td>
                <td style="font-size:8.5pt">Limited achievement against most the objectives, or clear difficulties in some areas. The student demonstrates a limited understanding of the required knowledge and skills and is only able to apply them fully in normal situations with support.</td>
            </tr>
            <tr>
                <td style="text-align:center;font-weight:700">2</td>
                <td style="text-align:center;font-weight:700">D</td>
                <td style="text-align:center;font-size:8.5pt">50% - 59%</td>
                <td style="font-size:8.5pt">Very limited achievement against all the objectives. The student has difficulty in understanding the required knowledge and skills. The student is unable to apply them fully in normal situation, even with support.</td>
            </tr>
            <tr class="term-row-alt">
                <td style="text-align:center;font-weight:700">1</td>
                <td style="text-align:center;font-weight:700">E</td>
                <td style="text-align:center;font-size:8.5pt">&lt;50%</td>
                <td style="font-size:8.5pt">Insufficient achievement in terms of the objectives.</td>
            </tr>
        </tbody>
    </table>

    <!-- ── TTD ── -->
    <div style="text-align:center;font-size:9pt;font-weight:700;color:#1a56db;margin-bottom:4px">
        Acknowledged By
    </div>
    <table style="width:100%;border-collapse:collapse;font-size:9.5pt;margin-top:4px">
        <tr>
            <!-- Orang tua kiri -->
            <td style="width:50%;vertical-align:top;text-align:center;padding:0 20px">
                <div style="margin-bottom:2px">&nbsp;</div>
                <div style="color:#1a56db;font-style:italic;font-weight:600;margin-bottom:2px">Parent's Signature</div>
                <div style="min-height:50px"></div>
                <div style="margin-top:2px;font-size:8.5pt">(............................................)</div>
            </td>
            <!-- Tanggal + Wali Kelas kanan -->
            <td style="width:50%;vertical-align:top;text-align:center;padding:0 20px">
                <div style="margin-bottom:2px"><?= htmlspecialchars($tgl_cetak) ?></div>
                <div style="color:#1a56db;font-weight:600">Homeroom Teacher</div>
                <div style="min-height:50px;display:flex;align-items:center;justify-content:center">
                    <?php if ($wali_kelas && !empty($wali_kelas['tanda_tangan'])): ?>
                    <img src="<?= UPLOAD_URL . htmlspecialchars($wali_kelas['tanda_tangan']) ?>" alt="TTD" style="max-height:50px;max-width:110px">
                    <?php endif; ?>
                </div>
                <div style="padding-top:2px;font-weight:700">
                    <?= htmlspecialchars($wali_kelas['nama_lengkap'] ?? '') ?>
                </div>
                <?php if (!empty($wali_kelas['nip'])): ?>
                <div style="font-size:8.5pt">NIP. <?= htmlspecialchars($wali_kelas['nip']) ?></div>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <!-- Kepala Sekolah bawah (centered) -->
            <td colspan="2" style="vertical-align:top;text-align:center;padding-top:14px">
                <div style="color:#1a56db;font-weight:600">Principal</div>
                <div style="min-height:50px;display:flex;align-items:center;justify-content:center">
                    <?php if ($kepsek && !empty($kepsek['tanda_tangan'])): ?>
                    <img src="<?= UPLOAD_URL . htmlspecialchars($kepsek['tanda_tangan']) ?>" alt="TTD" style="max-height:50px;max-width:110px">
                    <?php endif; ?>
                </div>
                <div style="padding-top:2px;font-weight:700">
                    <?= htmlspecialchars($kepsek['nama_lengkap'] ?? '') ?>
                </div>
                <?php if (!empty($kepsek['nip'])): ?>
                <div style="font-size:8.5pt">NIP. <?= htmlspecialchars($kepsek['nip']) ?></div>
                <?php endif; ?>
            </td>
        </tr>
    </table>

</div><!-- /termPage3 -->
<?php endif; // halaman 3 ?>
