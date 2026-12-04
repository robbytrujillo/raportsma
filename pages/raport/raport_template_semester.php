<?php
/**
 * pages/raport/raport_template_semester.php
 * Template 4 halaman untuk Rapor Semester SMA IHBS
 *
 * Halaman 1 — Afektif (Sikap Spiritual + Sikap Sosial)
 * Halaman 2a — Akademik Global (mapel non-diniyah)
 * Halaman 2b — Diniyah (mapel is_semester=1)
 * Halaman 3  — Eskul + Prestasi + Catatan + Kehadiran + TTD
 *
 * Variabel dari raport_data.php:
 *   $siswa, $ta, $kelas, $nilai_list, $nilai_list_global, $nilai_list_diniyah
 *   $absensi, $wali_kelas, $kepsek, $peringkat, $total_siswa_kelas, $avg_nilai
 *   $data_kokurikuler, $data_kokurikuler_mapel, $data_eskul
 *   $jenis, $bulan, $tgl_override (opsional)
 */

$sekolah     = sekolah_info();
$semester_lbl = ($ta['semester'] ?? 1) == 1 ? 'Ganjil' : 'Genap';

// ── Deteksi tipe kelas ────────────────────────────────────────────────────
$nama_kelas_raw = $siswa['nama_kelas'] ?? '';
$is_global      = stripos($nama_kelas_raw, 'global')  !== false;
$is_diniyah     = stripos($nama_kelas_raw, 'diniyah') !== false;
$lbl_judul      = $is_global ? 'STUDENT\'S PROGRESS REPORT' : 'LAPORAN HASIL BELAJAR MURID';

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

// ── Kriteria nilai ────────────────────────────────────────────────────────
$krit_a = (float)($sekolah['kriteria_a_min'] ?? 92);
$krit_b = (float)($sekolah['kriteria_b_min'] ?? 83);
$krit_c = (float)($sekolah['kriteria_c_min'] ?? 76);

if (!function_exists('predikat_lokal')) {
    function predikat_lokal(float $n, float $a, float $b, float $c): string {
        if ($n >= $a) return 'A';
        if ($n >= $b) return 'B';
        if ($n >= $c) return 'C';
        return 'D';
    }
}

// ── Tanggal cetak ─────────────────────────────────────────────────────────
$tgl_ts = isset($tgl_override) && $tgl_override ? strtotime($tgl_override) : time();
$bulan_id_map = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
                 7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
$bulan_en_map = [1=>'January',2=>'February',3=>'March',4=>'April',5=>'May',6=>'June',
                 7=>'July',8=>'August',9=>'September',10=>'October',11=>'November',12=>'December'];
$day_n = (int)date('j', $tgl_ts);
$mon_n = (int)date('n', $tgl_ts);
$yr_n  = date('Y', $tgl_ts);
if ($is_global) {
    $ord = ($day_n % 10 === 1 && $day_n !== 11) ? 'st' : (($day_n % 10 === 2 && $day_n !== 12) ? 'nd' : (($day_n % 10 === 3 && $day_n !== 13) ? 'rd' : 'th'));
    $tgl_cetak = ($sekolah['kota'] ?? 'Depok') . ', ' . $day_n . $ord . ' ' . ($bulan_en_map[$mon_n] ?? '') . ' ' . $yr_n;
} else {
    $tgl_cetak = ($sekolah['kota'] ?? 'Depok') . ', ' . $day_n . ' ' . ($bulan_id_map[$mon_n] ?? '') . ' ' . $yr_n;
}

// ── Deskripsi tetap per predikat sikap ───────────────────────────────────
// Deskripsi sikap dibaca dari DB, dengan fallback default
// Jika deskripsi_sikap_aktif=false, kosongkan array agar deskripsi tidak dicetak di rapor
$deskripsi_sikap = ($sekolah['deskripsi_sikap_aktif'] ?? true)
    ? $sekolah['deskripsi_sikap_arr']
    : ['spiritual' => [], 'sosial' => []];

// ── Filter halaman yang mau dicetak ──────────────────────────────────────
// ?sub_page=1,2a,2b,3  (default: semua)
$sub_pages_param = $_GET['sub_page'] ?? 'all';
$show_all        = ($sub_pages_param === 'all');
$show_pg         = [];
if (!$show_all) {
    foreach (explode(',', $sub_pages_param) as $sp) $show_pg[trim($sp)] = true;
}
function show_subpage(string $pg, bool $all, array $map): bool {
    return $all || !empty($map[$pg]);
}

// ── Helper: render header sekolah + identitas siswa ───────────────────────
// Menggunakan layout & bilingual yang sama persis dengan raport_template.php
function render_header_sem(array $sekolah, string $logo_url, array $siswa, array $ta,
                            string $semester_lbl, string $judul_halaman): void
{
    $is_gl = stripos($siswa['nama_kelas'] ?? '', 'global') !== false;

    // Label bilingual (sama dengan raport_template.php)
    $lbl_nama   = $is_gl ? 'Nama / Name'                : 'Nama / Name';
    $lbl_nisn   = $is_gl ? 'NISN / Student\'s ID'       : 'NISN /Student\'s ID';
    $lbl_sek    = $is_gl ? 'Nama Sekolah / School'       : 'Nama Sekolah /School';
    $lbl_almt   = $is_gl ? 'Alamat / Address'            : 'Alamat /Address';
    $lbl_kelas  = $is_gl ? 'Kelas / Class'               : 'Kelas /Class';
    $lbl_fase   = $is_gl ? 'Fase / Phase'                : 'Fase / Phase';
    $lbl_sem    = $is_gl ? 'Semester /Semester'          : 'Semester /Semester';
    $lbl_ta     = $is_gl ? 'Tahun Pelajaran /Academic Year' : 'Tahun Pelajaran /Academic Year';
    $lbl_sub    = $is_gl ? 'Student\'s Progress Report'  : 'Student\'s Progress Report';

    $semester_text = $semester_lbl;
    if (!$is_gl) $semester_text = $semester_lbl . ' (' . (($ta['semester']??1)==1 ? 'I' : 'II') . ')';

    // Fase diturunkan dari nama kelas: X → E, XI → F, XII → F
    $nama_kls_raw = strtoupper($siswa['nama_kelas'] ?? '');
    if (strpos($nama_kls_raw, 'XII') !== false) {
        $fase = 'F';
    } elseif (strpos($nama_kls_raw, 'XI') !== false) {
        $fase = 'F';
    } elseif (strpos($nama_kls_raw, 'X') !== false) {
        $fase = 'E';
    } else {
        $fase = $siswa['fase'] ?? '';
    }
?>
<!-- ── HEADER SEKOLAH (sama dengan raport_template.php) ── -->
<table style="width:100%;border-bottom:3px solid #000;padding-bottom:8px;margin-bottom:6px">
    <tr>
        <td style="width:80px;vertical-align:middle;text-align:center">
            <?php if ($logo_url): ?>
            <img src="<?= $logo_url ?>" alt="Logo" style="width:70px;height:70px;object-fit:contain">
            <?php else: ?>
            <div style="width:70px;height:70px;border:2px solid #333;border-radius:50%;
              display:flex;align-items:center;justify-content:center;
              margin:0 auto;font-size:9pt;font-weight:700;color:#333;text-align:center;line-height:1.2">LOGO</div>
            <?php endif; ?>
        </td>
        <td style="vertical-align:middle;text-align:center;padding:0 10px">
            <?php if (!empty($sekolah['nama_yayasan'])): ?>
            <div style="font-size:11pt;font-weight:600;font-family:'Times New Roman',serif">
                <?= htmlspecialchars($sekolah['nama_yayasan']) ?>
            </div>
            <?php endif; ?>
            <div style="font-size:18pt;font-weight:900;font-family:'Times New Roman',serif;
          text-transform:uppercase;line-height:1.1;margin:2px 0">
                <?= htmlspecialchars($sekolah['nama_sekolah'] ?? '') ?>
            </div>
            <div style="font-size:9pt;font-family:'Times New Roman',serif">
                <?= htmlspecialchars($sekolah['alamat'] ?? '') ?>
            </div>
            <div style="font-size:9pt;font-family:'Times New Roman',serif">
                Telp./Fax: <?= htmlspecialchars($sekolah['telp'] ?? '') ?>
                <?php if (!empty($sekolah['website'])): ?> | Website: <span
                    style="color:#1a56db"><?= htmlspecialchars($sekolah['website']) ?></span><?php endif; ?>
                <?php if (!empty($sekolah['email'])): ?> | E-mail: <span
                    style="color:#1a56db"><?= htmlspecialchars($sekolah['email']) ?></span><?php endif; ?>
            </div>
        </td>
    </tr>
</table>

<!-- ── JUDUL ── -->
<div style="text-align:center;margin:10px 0 4px;font-family:'Times New Roman',serif">
    <div style="font-size:13pt;font-weight:700;text-transform:uppercase;letter-spacing:.5px">
        <?= htmlspecialchars($judul_halaman) ?>
    </div>
    <div style="font-size:9pt;font-weight:400;font-style:italic"><?= $lbl_sub ?></div>
    <!-- <div style="font-size:12pt;font-weight:700;text-transform:uppercase">
        TAHUN PELAJARAN <?= htmlspecialchars($ta['nama'] ?? '') ?>
    </div> -->
</div>

<!-- ── IDENTITAS SISWA ── -->
<?php
// Nama sekolah: Title Case, lalu kembalikan singkatan umum ke UPPERCASE
$nama_sek_display = ucwords(strtolower($sekolah['nama_sekolah'] ?? ''));
$nama_sek_display = str_ireplace(
    ['Sma ', 'Smk ', 'Sd ', 'Smp ', 'Mi ', 'Ma ', 'Mts '],
    ['SMA ', 'SMK ', 'SD ', 'SMP ', 'MI ', 'MA ', 'MTs '],
    $nama_sek_display
);

// Alamat: ambil 5 kata pertama saja (misal "Jl. Bungur II No. 77")
$alamat_full  = $sekolah['alamat'] ?? '';
$alamat_short = implode(' ', array_slice(explode(' ', $alamat_full), 0, 5));
?>
<table style="width:100%;font-size:10pt;margin:8px 0 10px;
              font-family:'Times New Roman',serif;border-collapse:collapse">
    <tr>
        <td style="width:50%;vertical-align:top;padding-right:6px">
            <table style="font-family:'Times New Roman',serif;font-size:10pt;width:100%;table-layout:fixed">
                <colgroup>
                    <col style="width:138px">
                    <col style="width:8px">
                    <col>
                </colgroup>
                <tr>
                    <td style="padding:1px 0;white-space:nowrap"><strong>Nama</strong> <em>/Name</em></td>
                    <td style="padding:1px 3px">:</td>
                    <td style="font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($siswa['nama_lengkap'] ?? '') ?></td>
                </tr>
                <tr>
                    <td style="padding:1px 0;white-space:nowrap"><strong>NISN</strong> <em>/Student's ID</em></td>
                    <td style="padding:1px 3px">:</td>
                    <td><?= htmlspecialchars($siswa['nisn'] ?? '') ?></td>
                </tr>
                <tr>
                    <td style="padding:1px 0;white-space:nowrap"><strong>Nama Sekolah</strong> <em>/School</em></td>
                    <td style="padding:1px 3px">:</td>
                    <td style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($nama_sek_display) ?></td>
                </tr>
                <tr>
                    <td style="padding:1px 0;white-space:nowrap"><strong>Alamat</strong> <em>/Address</em></td>
                    <td style="padding:1px 3px">:</td>
                    <td style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($alamat_short) ?></td>
                </tr>
            </table>
        </td>
        <td style="width:50%;vertical-align:top;padding-left:6px">
            <table style="font-family:'Times New Roman',serif;font-size:10pt;width:100%;table-layout:fixed">
                <colgroup>
                    <col style="width:185px">
                    <col style="width:8px">
                    <col>
                </colgroup>
                <tr>
                    <td style="padding:1px 0;white-space:nowrap"><strong>Kelas</strong> <em>/Class</em></td>
                    <td style="padding:1px 3px">:</td>
                    <td><?= htmlspecialchars($siswa['nama_kelas'] ?? '') ?></td>
                </tr>
                <tr>
                    <td style="padding:1px 0;white-space:nowrap"><strong>Fase</strong> / <em>Phase</em></td>
                    <td style="padding:1px 3px">:</td>
                    <td><?= htmlspecialchars($fase) ?></td>
                </tr>
                <tr>
                    <td style="padding:1px 0;white-space:nowrap"><strong>Semester</strong> <em>/Semester</em></td>
                    <td style="padding:1px 3px">:</td>
                    <td><?= htmlspecialchars($semester_text) ?></td>
                </tr>
                <tr>
                    <td style="padding:1px 0;white-space:nowrap"><strong>Tahun Pelajaran</strong> <em>/Academic Year</em></td>
                    <td style="padding:1px 3px">:</td>
                    <td><?= htmlspecialchars($ta['nama'] ?? '') ?></td>
                </tr>
            </table>
        </td>
    </tr>
</table>
<?php
}

// ── Helper: render nama mapel — bagian setelah '/' dibuat italic tanpa bold ──
function fmt_nama_mapel(string $nama): string {
    $pos = strpos($nama, '/');
    if ($pos === false) return htmlspecialchars($nama);
    $before = htmlspecialchars(rtrim(substr($nama, 0, $pos)));
    $after  = htmlspecialchars(ltrim(substr($nama, $pos + 1)));
    return $before . ' / <em style="font-weight:normal">' . $after . '</em>';
}

// ── Helper: render tabel nilai ────────────────────────────────────────────
// $nilai_arr        = nilai_list yang sudah difilter
// $nilai_all_by_mid = semua nilai reguler (mapel_id=>nilai_akhir) untuk hitung merger
function render_nilai_table_sem(array $nilai_arr, array $sekolah, string $section_lbl,
                                float $krit_a, float $krit_b, float $krit_c,
                                array $nilai_reguler_by_mid = []): void
{
    if (empty($nilai_arr)) {
        echo '<p style="font-style:italic;color:#999;font-size:9pt">Tidak ada data nilai.</p>';
        return;
    }

    // Index nilai berdasarkan mapel_id
    $nilai_by_mapel = [];
    foreach ($nilai_arr as $n) {
        $nilai_by_mapel[$n['mapel_id']] = $n;
    }

    // Ambil info mapel: nama_mapel, nama_arab, merged_from, parent_id, dll.
    $mapel_ids = array_unique(array_filter(array_column($nilai_arr, 'mapel_id')));
    if (empty($mapel_ids)) return;
    $in = implode(',', array_map('intval', $mapel_ids));
    $mapel_info_raw = db_query(
        "SELECT id, nama_mapel, nama_arab, kelompok, kode_mapel, parent_id, sub_label, urutan, merged_from
         FROM mapel WHERE id IN ($in) ORDER BY kelompok, urutan, nama_mapel"
    );

    $children_by_parent = [];
    $singles            = [];
    $parent_meta        = [];
    foreach ($mapel_info_raw as $mi) {
        $pid = (int)$mi['parent_id'];
        if ($pid) {
            $children_by_parent[$pid][] = $mi;
            if (!isset($parent_meta[$pid])) {
                $parent_meta[$pid] = ['nama' => $mi['sub_label'] ?: $mi['nama_mapel'], 'kelompok' => $mi['kelompok'], 'urutan' => $mi['urutan']];
            }
        } else {
            $singles[] = $mi;
        }
    }

    $slots = [];
    foreach ($singles as $mi) {
        $slots[] = ['type' => 'single', 'mi' => $mi, 'kelompok' => $mi['kelompok'] ?? '', 'urutan' => (int)($mi['urutan'] ?? 0)];
    }
    foreach ($children_by_parent as $pid => $children) {
        $pm = $parent_meta[$pid];
        $slots[] = ['type' => 'group', 'parent_id' => $pid, 'parent_nama' => $pm['nama'], 'children' => $children, 'kelompok' => $pm['kelompok'] ?? '', 'urutan' => (int)($pm['urutan'] ?? 0)];
    }
    usort($slots, function($a, $b) {
        $kg = strcmp($a['kelompok'] ?? '', $b['kelompok'] ?? '');
        return $kg !== 0 ? $kg : (($a['urutan'] ?? 0) <=> ($b['urutan'] ?? 0));
    });

    // ── Helper hitung nilai merger ────────────────────────────────────────
    // Jika mapel punya merged_from, nilai akhir = rata-rata nilai reguler sumber.
    // Fallback ke nilai_akhir yang sudah ada jika mapel sumber tidak ditemukan.
    $calc_merged = function(array $mi, array $n_row, array $reg_by_mid): array {
        $mf = $mi['merged_from'] ?? null;
        if (!$mf) return $n_row; // tidak ada merger, kembalikan apa adanya
        $src_ids = json_decode($mf, true);
        if (!is_array($src_ids) || empty($src_ids)) return $n_row;
        $vals = [];
        foreach ($src_ids as $sid) {
            $sid = (int)$sid;
            if (isset($reg_by_mid[$sid])) {
                $v = (float)$reg_by_mid[$sid];
                if ($v > 0) $vals[] = $v;
            }
        }
        if (empty($vals)) return $n_row;
        $merged_na = round(array_sum($vals) / count($vals), 1);
        // Override nilai_akhir dengan hasil merger; pertahankan field lain
        $n_row['nilai_akhir'] = $merged_na;
        $n_row['_is_merged']  = true;
        $n_row['_src_names']  = []; // nama mapel sumber (optional info)
        return $n_row;
    };

    $row_no    = 0;
    $kg_prev   = null;
    $kg_labels = [
        'A'          => 'Kelompok A (Wajib) / Group A (Compulsory Subjects)',
        'A (Wajib)'  => 'Kelompok A (Wajib) / Group A (Compulsory Subjects)',
        'B'          => 'Kelompok B (Peminatan)',
        'C'          => 'Kelompok C',
        'C Pilihan'  => 'Kelompok C (Mapel Pilihan)',
        'D'          => 'Kelompok D',
        'Muatan Lokal' => 'Muatan Lokal',
    ];
?>
<div style="font-weight:700;font-size:10.5pt;font-family:'Times New Roman',serif;margin:8px 0 4px">
    <?= htmlspecialchars($section_lbl) ?></div>
<table style="width:100%;border-collapse:collapse;font-family:'Times New Roman',serif;font-size:10pt">
    <thead>
        <tr style="background:#fff">
            <th colspan="3" style="border:1px solid #000;padding:5px 8px;text-align:center">MATA PELAJARAN</th>
            <th style="border:1px solid #000;padding:5px 8px;text-align:center;width:50px">Angka</th>
            <th style="border:1px solid #000;padding:5px 8px;text-align:center;width:40px">Pred.</th>
            <th style="border:1px solid #000;padding:5px 8px;text-align:center">Capaian Kompetensi / Deskripsi</th>
        </tr>
    </thead>
    <tbody>
        <?php
  $avg_sum = 0; $avg_cnt = 0;
  foreach ($slots as $slot):
      $kg = $slot['kelompok'] ?? '';
      if ($kg !== $kg_prev) {
          $kg_prev = $kg;
          $kg_lbl  = $kg_labels[$kg] ?? ('Kelompok ' . $kg);
          echo '<tr style="background:#f0f0f0"><td colspan="6" style="border:1px solid #000;padding:4px 8px;font-weight:700">' . htmlspecialchars($kg_lbl) . '</td></tr>';
      }
      if ($slot['type'] === 'single'):
          $mi   = $slot['mi'];
          $n    = $calc_merged($mi, $nilai_by_mapel[$mi['id']] ?? [], $nilai_reguler_by_mid);
          $na   = (float)($n['nilai_akhir'] ?? 0);
          // Dianggap "has data" jika ada id nilai ATAU hasil merger berhasil dihitung
          $has  = !empty($n['id']) || !empty($n['_is_merged']);
          $desk = trim($n['deskripsi'] ?? '') ?: trim($n['catatan'] ?? '');
          $pred = $has ? predikat_lokal($na, $krit_a, $krit_b, $krit_c) : '';
          $nama_tampil = $mi['nama_mapel'];
          $row_no++;
          if ($has) { $avg_sum += $na; $avg_cnt++; }
  ?>
        <tr>
            <td style="border:1px solid #000;padding:4px 6px;text-align:center;width:26px"><?= $row_no ?></td>
            <td style="border:1px solid #000;padding:4px 6px;width:18px;text-align:center;font-size:8.5pt">
                <?= htmlspecialchars($mi['kode_mapel'] ?? '') ?></td>
            <td style="border:1px solid #000;padding:4px 8px">
                <?= fmt_nama_mapel($nama_tampil) ?>
                <?php if (!empty($n['_is_merged'])): ?>
                <span style="font-size:.7em;color:#0891b2;vertical-align:super"
                    title="Nilai dihitung otomatis dari rata-rata mapel sumber">∑</span>
                <?php endif; ?>
            </td>
            <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700">
                <?= $has ? ($na > 0 ? number_format($na, 0) : '0') : '' ?></td>
            <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700">
                <?= htmlspecialchars($pred) ?></td>
            <td style="border:1px solid #000;padding:4px 8px;font-size:9.5pt;text-align:justify">
                <?= htmlspecialchars($desk) ?></td>
        </tr>
        <?php
      else:
          // group (parent dengan sub-mapel)
          $row_no++;
          $p_nama_arab = ''; // nama arab dari parent_meta tidak tersedia — bisa dikosongkan
          $p_header    = fmt_nama_mapel($slot['parent_nama']);
          if (!empty($p_nama_arab)) $p_header .= ' <span style="font-family:serif;color:#5b21b6;font-size:.9em"> / ' . htmlspecialchars($p_nama_arab) . '</span>';
          echo '<tr><td style="border:1px solid #000;padding:4px 6px;text-align:center;width:26px">' . $row_no .
               '</td><td style="border:1px solid #000;padding:4px 6px;width:18px"></td>' .
               '<td style="border:1px solid #000;padding:4px 8px;font-weight:700" colspan="4">' . $p_header . '</td></tr>';
          foreach ($slot['children'] as $cmi):
              $n    = $calc_merged($cmi, $nilai_by_mapel[$cmi['id']] ?? [], $nilai_reguler_by_mid);
              $na   = (float)($n['nilai_akhir'] ?? 0);
              $has  = !empty($n['id']) || !empty($n['_is_merged']);
              $desk = trim($n['deskripsi'] ?? '') ?: trim($n['catatan'] ?? '');
              $pred = $has ? predikat_lokal($na, $krit_a, $krit_b, $krit_c) : '';
              $c_nama_arab = trim($cmi['nama_arab'] ?? '');
              if ($has) { $avg_sum += $na; $avg_cnt++; }
  ?>
        <tr>
            <td style="border:1px solid #000;padding:4px 6px;text-align:center"></td>
            <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-size:8.5pt">
                <?= htmlspecialchars($cmi['kode_mapel'] ?? '') ?></td>
            <td style="border:1px solid #000;padding:4px 8px;padding-left:18px">
                <?= fmt_nama_mapel($cmi['nama_mapel']) ?>
                <?php if (!empty($n['_is_merged'])): ?>
                <span style="font-size:.7em;color:#0891b2;vertical-align:super"
                    title="Nilai dihitung otomatis dari rata-rata mapel sumber">∑</span>
                <?php endif; ?>
            </td>
            <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700">
                <?= $has ? ($na > 0 ? number_format($na, 0) : '0') : '' ?></td>
            <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700">
                <?= htmlspecialchars($pred) ?></td>
            <td style="border:1px solid #000;padding:4px 8px;font-size:9.5pt;text-align:justify">
                <?= htmlspecialchars($desk) ?></td>
        </tr>
        <?php
          endforeach;
      endif;
  endforeach;
  $avg_disp = $avg_cnt > 0 ? round($avg_sum / $avg_cnt, 2) : 0;
  ?>
        <!-- Rata-rata -->
        <tr style="font-weight:700;background:#f9f9f9">
            <td colspan="3" style="border:1px solid #000;padding:5px 8px;text-align:center">Rata-rata</td>
            <td style="border:1px solid #000;padding:5px 8px;text-align:center">
                <?= $avg_cnt > 0 ? number_format($avg_disp, 1) : '' ?></td>
            <td style="border:1px solid #000;padding:5px 8px;text-align:center">
                <?= $avg_cnt > 0 ? predikat_lokal($avg_disp, $krit_a, $krit_b, $krit_c) : '' ?></td>
            <td style="border:1px solid #000;padding:5px 8px"></td>
        </tr>
        <!-- Kriteria -->
        <tr style="background:#fafafa">
            <td colspan="6" style="border:1px solid #000;padding:4px 8px;font-size:9pt;font-style:italic">
                Kriteria: A = <?= (int)$krit_a ?>–100 &nbsp;|&nbsp; B = <?= (int)$krit_b ?>–<?= (int)$krit_a - 1 ?>
                &nbsp;|&nbsp; C = <?= (int)$krit_c ?>–<?= (int)$krit_b - 1 ?> &nbsp;|&nbsp; D = di bawah
                <?= (int)$krit_c ?>
            </td>
        </tr>
    </tbody>
</table>
<?php
}

// ── Shared: sikap spiritual & sosial tersedia di semua sub-halaman ────────
$sikap_sp = $data_kokurikuler['sikap_spiritual'] ?? null;
$sikap_so = $data_kokurikuler['sikap_sosial']    ?? null;

// ── Bangun index nilai reguler (mapel_id => nilai_akhir) untuk perhitungan merger ──
// Mencakup semua nilai siswa ini di jenis semester — termasuk mapel reguler
// yang akan menjadi sumber untuk mapel merger.
$nilai_reguler_by_mid = [];
foreach ($nilai_list as $nv) {
    $mid = (int)($nv['mapel_id'] ?? 0);
    if ($mid && $nv['id'] !== null) {
        $nilai_reguler_by_mid[$mid] = (float)($nv['nilai_akhir'] ?? 0);
    }
}

// ═══════════════════════════════════════════════════════════════════════════
// HALAMAN 1 — AFEKTIF (Sikap Spiritual)
// ═══════════════════════════════════════════════════════════════════════════
if (show_subpage('1', $show_all, $show_pg)):
?>
<div class="raport-page raport-page-sem" id="raportSem1">
    <?php render_header_sem($sekolah, $logo_url, $siswa, $ta, $semester_lbl, $lbl_judul); ?>

    <!-- A. SIKAP -->
    <div
        style="font-size:11.5pt;font-weight:700;font-family:'Times New Roman',serif;margin:10px 0 6px;text-transform:uppercase">
        A. SIKAP / <i>Attitude</i></div>

    <!-- 1. Sikap Spiritual -->
    <div
        style="font-size:10.5pt;font-weight:700;font-family:'Times New Roman',serif;margin:10px 0 4px;padding-left:6px">
        1 &nbsp; Sikap Spritual / <em>Spiritual Aspect</em></div>
    <table
        style="width:100%;border-collapse:collapse;font-family:'Times New Roman',serif;font-size:10pt;margin-bottom:16px">
        <thead>
            <tr style="background:#f0f0f0">
                <th style="border:1px solid #000;padding:5px 10px;text-align:center;width:120px">Predikat<br><em
                        style="font-weight:400;font-size:8.5pt">Grade</em></th>
                <th style="border:1px solid #000;padding:5px 10px;text-align:center">Deskripsi / <em>Description</em>
                </th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="border:1px solid #000;padding:16px 10px;text-align:center">
                    <div style="font-size:18pt;font-weight:900;text-transform:uppercase">
                        <?= htmlspecialchars($sikap_sp ?? '-') ?></div>
                    <?php
          $sp_en = ['SANGAT BAIK'=>'Excellent','BAIK'=>'Good','CUKUP'=>'Fair','KURANG'=>'Poor'];
          if ($sikap_sp && isset($sp_en[$sikap_sp])):
          ?><div style="font-style:italic;font-size:9pt;margin-top:4px"><?= $sp_en[$sikap_sp] ?></div><?php endif; ?>
                </td>
                <td style="border:1px solid #000;padding:16px 12px;text-align:center;line-height:1.6">
                    <?= $sikap_sp ? htmlspecialchars($deskripsi_sikap['spiritual'][$sikap_sp] ?? '') : '<em style="color:#aaa">Belum diisi</em>' ?>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- 2. Sikap Sosial -->
    <div
        style="font-size:10.5pt;font-weight:700;font-family:'Times New Roman',serif;margin:10px 0 4px;padding-left:6px">
        2 &nbsp; Sikap Sosial / <em>Social Aspect</em></div>
    <table
        style="width:100%;border-collapse:collapse;font-family:'Times New Roman',serif;font-size:10pt;margin-bottom:16px">
        <thead>
            <tr style="background:#f0f0f0">
                <th style="border:1px solid #000;padding:5px 10px;text-align:center;width:120px">Predikat<br><em
                        style="font-weight:400;font-size:8.5pt">Grade</em></th>
                <th style="border:1px solid #000;padding:5px 10px;text-align:center">Deskripsi / <em>Description</em>
                </th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="border:1px solid #000;padding:16px 10px;text-align:center">
                    <div style="font-size:18pt;font-weight:900;text-transform:uppercase">
                        <?= htmlspecialchars($sikap_so ?? '-') ?></div>
                    <?php
          $so_en_h1 = ['SANGAT BAIK'=>'Excellent','BAIK'=>'Good','CUKUP'=>'Fair','KURANG'=>'Poor'];
          if ($sikap_so && isset($so_en_h1[$sikap_so])):
          ?><div style="font-style:italic;font-size:9pt;margin-top:4px"><?= $so_en_h1[$sikap_so] ?></div>
                    <?php endif; ?>
                </td>
                <td style="border:1px solid #000;padding:16px 12px;text-align:center;line-height:1.6">
                    <?= $sikap_so ? htmlspecialchars($deskripsi_sikap['sosial'][$sikap_so] ?? '') : '<em style="color:#aaa">Belum diisi</em>' ?>
                </td>
            </tr>
        </tbody>
    </table>

</div><!-- /raport-page sem1 -->
<?php endif; // halaman 1

// ── Helper: susun ordered_rows dari nilai_list (sama persis logika raport_template.php) ──
function sem_build_ordered_rows(array $nl, array $nilai_reguler_by_mid, float $krit_a, float $krit_b, float $krit_c): array
{
    if (empty($nl)) return [];

    $nilai_by_mapel = [];
    foreach ($nl as $n) { $nilai_by_mapel[$n['mapel_id']] = $n; }

    $mapel_ids = array_unique(array_filter(array_column($nl, 'mapel_id')));
    if (empty($mapel_ids)) return [];
    $in = implode(',', array_map('intval', $mapel_ids));

    $mapel_info_raw = db_query(
        "SELECT m.*, p.nama_mapel as parent_nama, p.kelompok as parent_kelompok,
                p.urutan as parent_urutan, p.nama_arab as parent_nama_arab
         FROM mapel m
         LEFT JOIN mapel p ON p.id = m.parent_id
         WHERE m.id IN ($in)
         ORDER BY m.kelompok, m.urutan, m.nama_mapel"
    );

    $children_by_parent = [];
    $singles            = [];
    $parent_meta        = [];

    foreach ($mapel_info_raw as $mi) {
        if ($mi['parent_id'] !== null) {
            $pid = (int)$mi['parent_id'];
            $children_by_parent[$pid][] = $mi;
            if (!isset($parent_meta[$pid])) {
                $parent_meta[$pid] = [
                    'kelompok'  => $mi['parent_kelompok'] ?? $mi['kelompok'],
                    'urutan'    => (int)($mi['parent_urutan'] ?? 0),
                    'nama'      => $mi['parent_nama'] ?? '',
                    'nama_arab' => $mi['parent_nama_arab'] ?? '',
                ];
            }
        } else {
            $singles[] = $mi;
        }
    }

    $slots = [];
    foreach ($singles as $mi) {
        if (!isset($nilai_by_mapel[$mi['id']])) continue;
        $slots[] = ['kelompok'=>$mi['kelompok'],'urutan'=>(int)($mi['urutan']??0),'type'=>'single','mi'=>$mi];
    }
    foreach ($children_by_parent as $pid => $children) {
        $pm = $parent_meta[$pid];
        $slots[] = ['kelompok'=>$pm['kelompok'],'urutan'=>$pm['urutan'],'type'=>'parent_group',
                    'pid'=>$pid,'parent_nama'=>$pm['nama'],'parent_nama_arab'=>$pm['nama_arab'],'children'=>$children];
    }
    usort($slots, function($a,$b){
        $kg = strcmp($a['kelompok']??'',$b['kelompok']??'');
        return $kg!==0 ? $kg : (($a['urutan']??0)<=>($b['urutan']??0));
    });

    // Helper merger (sama dengan closure di render_nilai_table_sem)
    $calc_m = function(array $mi, array $n_row, array $reg) use ($krit_a,$krit_b,$krit_c): array {
        $mf = $mi['merged_from'] ?? null;
        if (!$mf) return $n_row;
        $src = json_decode($mf, true);
        if (!is_array($src)||empty($src)) return $n_row;
        $vals = [];
        foreach ($src as $sid) { $sid=(int)$sid; if(isset($reg[$sid])&&(float)$reg[$sid]>0) $vals[]=(float)$reg[$sid]; }
        if (empty($vals)) return $n_row;
        $n_row['nilai_akhir'] = round(array_sum($vals)/count($vals),1);
        $n_row['_is_merged']  = true;
        return $n_row;
    };

    $ordered = [];
    $kg_prev = null;
    $row_no  = 0;

    foreach ($slots as $slot) {
        $kg = $slot['kelompok'] ?? '';
        if ($kg !== $kg_prev) {
            $kg_prev   = $kg;
            $ordered[] = ['type'=>'group','kelompok'=>$kg];
        }
        if ($slot['type'] === 'single') {
            $mi  = $slot['mi'];
            $n   = $calc_m($mi, $nilai_by_mapel[$mi['id']] ?? [], $nilai_reguler_by_mid);
            $has = !empty($n['id']) || !empty($n['_is_merged']);
            $row_no++;
            $ordered[] = ['type'=>'single','mi'=>$mi,'nilai'=>$n,'has'=>$has,'row_no'=>$row_no];
        } else {
            $row_no++;
            $ordered[] = ['type'=>'parent_header','pid'=>$slot['pid'],
                          'nama_mapel'=>$slot['parent_nama'],'nama_arab'=>$slot['parent_nama_arab'],'row_no'=>$row_no];
            foreach ($slot['children'] as $cmi) {
                $n   = $calc_m($cmi, $nilai_by_mapel[$cmi['id']] ?? [], $nilai_reguler_by_mid);
                $has = !empty($n['id']) || !empty($n['_is_merged']);
                $ordered[] = ['type'=>'child','mi'=>$cmi,'nilai'=>$n,'has'=>$has,
                              'sub_label'=>$cmi['sub_label']??''];
            }
        }
    }
    return $ordered;
}

// ── Helper: render tabel nilai dalam gaya raport_template.php ────────────────
function sem_render_nilai_tabel(array $ordered_rows, string $judul_b,
                                bool $is_global, float $krit_a, float $krit_b, float $krit_c,
                                array $kg_labels, float $avg_nilai): void
{
    $total_cols = 5; // No | Kode | Nama | Angka | Deskripsi
?>
<!-- ── Judul section ── -->
<div style="font-size:11.5pt;font-weight:700;font-family:'Times New Roman',serif;
              margin:10px 0 6px;text-transform:uppercase"><?= htmlspecialchars($judul_b) ?></div>

<table class="raport-nilai-table" style="font-family:'Times New Roman',serif;font-size:10pt">
    <thead>
        <tr style="background:#fff">
            <th colspan="3" style="border:1px solid #000;padding:5px 8px;text-align:center;width:48%">
                <?= $is_global ? 'Lesson Subject' : 'MATA PELAJARAN' ?>
                <?php if ($is_global): ?>
                <div style="font-weight:400;font-size:8.5pt;font-style:italic">Subjects</div>
                <?php endif; ?>
            </th>
            <th colspan="2" style="border:1px solid #000;padding:5px 8px;text-align:center">
                <?= $is_global ? 'Cognitive Score' : 'NILAI PENGETAHUAN' ?>
            </th>
        </tr>
        <tr style="background:#fff">
            <!-- <th style="border:1px solid #000;padding:4px 6px;width:26px;text-align:center"></th>
            <th style="border:1px solid #000;padding:4px 6px;width:18px;text-align:center"></th> -->
            <th style="border:1px solid #000;padding:5px 8px;text-align:left">
                <?= $is_global ? 'Subject / <em>Mata Pelajaran</em>' : 'Nama Mata Pelajaran' ?>
            </th>
            <th style="border:1px solid #000;padding:4px 8px;text-align:center;width:52px">
                <?= $is_global ? 'Angka / <em>Score</em>' : 'Angka' ?>
            </th>
            <th style="border:1px solid #000;padding:4px 8px;text-align:center">
                <?= $is_global ? 'Capaian Kompetensi / <em>Competency Achievement</em>' : 'Capaian Kompetensi / Competency Achievement' ?>
            </th>
        </tr>
    </thead>
    <tbody>
        <?php
    foreach ($ordered_rows as $row):
        if ($row['type'] === 'group'):
            $kg = $row['kelompok'] ?? '';
            $kg_lbl = $kg_labels[$kg] ?? ('Kelompok '.$kg);
    ?>
        <tr style="background:#f0f0f0">
            <td colspan="<?= $total_cols ?>"
                style="border:1px solid #000;padding:4px 8px;font-weight:700;font-style:italic">
                <?= htmlspecialchars($kg_lbl) ?>
            </td>
        </tr>
        <?php
        elseif ($row['type'] === 'parent_header'):
            $na_arab = trim($row['nama_arab'] ?? '');
    ?>
        <tr>
            <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700"><?= $row['row_no'] ?>
            </td>
            <td style="border:1px solid #000;padding:4px 6px"></td>
            <td style="border:1px solid #000;padding:4px 8px;font-weight:700">
                <?= fmt_nama_mapel($row['nama_mapel']) ?>:
                <?php if ($na_arab): ?>
                <span style="font-family:serif;font-style:italic;color:#333"> / <?= htmlspecialchars($na_arab) ?></span>
                <?php endif; ?>
            </td>
            <td style="border:1px solid #000;padding:4px 6px"></td>
            <td style="border:1px solid #000;padding:4px 8px"></td>
        </tr>
        <?php
        elseif ($row['type'] === 'child'):
            $mi   = $row['mi'];
            $n    = $row['nilai'];
            $has  = $row['has'];
            $na   = (float)($n['nilai_akhir'] ?? 0);
            $desk = trim($n['deskripsi'] ?? '') ?: trim($n['catatan'] ?? '');
            $na_arab = trim($mi['nama_arab'] ?? '');
    ?>
        <tr>
            <td style="border:1px solid #000;padding:4px 6px;text-align:center"></td>
            <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:600">
                <?= htmlspecialchars($row['sub_label'] ?? '') ?>
            </td>
            <td style="border:1px solid #000;padding:4px 8px">
                <?= fmt_nama_mapel($mi['nama_mapel']) ?>
                <?php if ($na_arab): ?>
                <span style="font-family:serif;font-style:italic;color:#333"> / <?= htmlspecialchars($na_arab) ?></span>
                <?php endif; ?>
                <?php if (!empty($n['_is_merged'])): ?><sup style="color:#0891b2;font-size:.7em">∑</sup><?php endif; ?>
            </td>
            <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700">
                <?= $has ? number_format($na,0) : '' ?>
            </td>
            <td style="border:1px solid #000;padding:4px 8px;font-size:9.5pt;text-align:justify">
                <?= $has ? htmlspecialchars($desk) : '' ?>
            </td>
        </tr>
        <?php
        elseif ($row['type'] === 'single'):
            $mi   = $row['mi'];
            $n    = $row['nilai'];
            $has  = $row['has'];
            $na   = (float)($n['nilai_akhir'] ?? 0);
            $desk = trim($n['deskripsi'] ?? '') ?: trim($n['catatan'] ?? '');
            $na_arab = trim($mi['nama_arab'] ?? '');
    ?>
        <tr>
            <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700"><?= $row['row_no'] ?>
            </td>
            <td style="border:1px solid #000;padding:4px 6px"></td>
            <td style="border:1px solid #000;padding:4px 8px;font-weight:700">
                <?= fmt_nama_mapel($mi['nama_mapel']) ?>
                <?php if ($na_arab): ?>
                <span style="font-family:serif;font-style:italic;color:#333"> / <?= htmlspecialchars($na_arab) ?></span>
                <?php endif; ?>
                <?php if (!empty($n['_is_merged'])): ?><sup style="color:#0891b2;font-size:.7em">∑</sup><?php endif; ?>
            </td>
            <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700">
                <?= $has ? number_format($na,0) : '' ?>
            </td>
            <td style="border:1px solid #000;padding:4px 8px;font-size:9.5pt;text-align:justify">
                <?= $has ? htmlspecialchars($desk) : '' ?>
            </td>
        </tr>
        <?php
        endif;
    endforeach;
    if (empty($ordered_rows)): ?>
        <tr>
            <td colspan="<?= $total_cols ?>"
                style="border:1px solid #000;padding:14px;text-align:center;color:#666;font-style:italic">
                Belum ada data nilai untuk periode ini.
            </td>
        </tr>
        <?php endif; ?>

        <!-- Rata-rata -->
        <tr style="font-weight:700;background:#f9f9f9">
            <td colspan="3" style="border:1px solid #000;padding:5px 8px;text-align:center">
                <?= $is_global ? 'Total Nilai / <em>Total Score</em>' : 'Rata-rata' ?>
            </td>
            <td style="border:1px solid #000;padding:5px 8px;text-align:center">
                <?= $avg_nilai > 0 ? number_format($avg_nilai, 2) : '' ?>
            </td>
            <td style="border:1px solid #000;padding:5px 8px;text-align:center;font-size:9pt;font-style:italic">
                <?= $is_global ? 'Rata-rata / Average' : '' ?>
                <?= $avg_nilai > 0 ? number_format($avg_nilai, 2) : '' ?>
            </td>
        </tr>
    </tbody>
</table>

<!-- Kriteria -->
<div style="margin-top:8px;font-family:'Times New Roman',serif;font-size:9.5pt">
    <table style="border-collapse:collapse;border:1px solid #000">
        <tr>
            <td style="padding:4px 10px;font-style:italic;vertical-align:top;font-weight:600;white-space:nowrap">
                <?= $is_global ? 'Scoring Criteria / Rentang Penilaian' : 'Rentang Penilaian' ?> :
            </td>
            <td style="padding:4px 14px;font-style:italic;line-height:1.7">
                A : <?= (int)$krit_a ?> - 100 &nbsp; B : <?= (int)$krit_b ?> - <?= (int)$krit_a-1 ?> &nbsp;
                C : <?= (int)$krit_c ?> - <?= (int)$krit_b-1 ?> &nbsp; D : &lt; <?= (int)$krit_c ?>
            </td>
        </tr>
    </table>
</div>
<?php
}

// ── Shared kg_labels (sama untuk 2a dan 2b) ──────────────────────────────
$kg_labels_sem = [
    ''            => 'Kelompok A (Wajib) / Group A (Compulsory Subjects)',
    'A'           => 'Kelompok A (Wajib) / Group A (Compulsory Subjects)',
    'A (Wajib)'   => 'Kelompok A (Wajib) / Group A (Compulsory Subjects)',
    'B'           => 'Kelompok B (Peminatan) / Group B (Specialization Subjects)',
    'C'           => 'Kelompok C',
    'C Pilihan'   => 'Kelompok C (Mapel Pilihan)',
    'D'           => 'Kelompok D',
    'Muatan Lokal'=> 'Muatan Lokal',
];

// ═══════════════════════════════════════════════════════════════════════════
// HALAMAN 2a — AKADEMIK (mapel is_semester=1 dengan halaman_sem='2a' atau 'both')
// ═══════════════════════════════════════════════════════════════════════════
if (show_subpage('2a', $show_all, $show_pg)):
    $rows_2a = sem_build_ordered_rows($nilai_list_global, $nilai_reguler_by_mid, $krit_a, $krit_b, $krit_c);
    $avg_2a_vals = [];
    foreach ($rows_2a as $rr) {
        if (($rr['type'] === 'single' || $rr['type'] === 'child') && $rr['has']) {
            $avg_2a_vals[] = (float)($rr['nilai']['nilai_akhir'] ?? 0);
        }
    }
    $total_2a = array_sum($avg_2a_vals);
    $avg_2a   = count($avg_2a_vals) > 0 ? round($total_2a / count($avg_2a_vals), 0) : 0;
    $total_cols_2a = 5;
?>
<div class="raport-page raport-page-sem" id="raportSem2a">
    <?php render_header_sem($sekolah, $logo_url, $siswa, $ta, $semester_lbl, $lbl_judul); ?>

    <!-- B. Pengetahuan dan Keterampilan -->
    <div style="font-size:11.5pt;font-weight:700;font-family:'Times New Roman',serif;
              margin:10px 0 6px;text-transform:uppercase">B. PENGETAHUAN DAN KETERAMPILAN</div>

    <table class="raport-nilai-table" style="font-family:'Times New Roman',serif;font-size:10pt">
        <thead>
            <tr style="background:#e8e8e8">
                <th colspan="3" style="border:1px solid #000;padding:5px 8px;text-align:center;width:34%">
                    MATA PELAJARAN<?php if ($is_global): ?><br><span style="font-weight:400;font-size:8.5pt;font-style:italic">Subjects</span><?php endif; ?>
                </th>
                <th style="border:1px solid #000;padding:5px 8px;text-align:center;width:52px">
                    Angka<?php if ($is_global): ?><br><span style="font-weight:400;font-size:8.5pt;font-style:italic">/ Score</span><?php endif; ?>
                </th>
                <th style="border:1px solid #000;padding:5px 8px;text-align:center">
                    Capaian Kompetensi<?php if ($is_global): ?> / <em style="font-weight:400">Competency Achievement</em><?php endif; ?>
                </th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows_2a as $row):
        if ($row['type'] === 'group'):
            $kg2a = $row['kelompok'] ?? '';
            $kg2a_lbl = $kg_labels_sem[$kg2a] ?? ('Kelompok '.$kg2a);
    ?>
            <tr style="background:#f0f0f0">
                <td colspan="<?= $total_cols_2a ?>"
                    style="border:1px solid #000;padding:4px 8px;font-weight:700;font-style:italic">
                    <?= htmlspecialchars($kg2a_lbl) ?>
                </td>
            </tr>
            <?php
        elseif ($row['type'] === 'parent_header'):
    ?>
            <tr>
                <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700">
                    <?= $row['row_no'] ?></td>
                <td style="border:1px solid #000;padding:4px 6px"></td>
                <td style="border:1px solid #000;padding:4px 8px;font-weight:700" colspan="3">
                    <?= fmt_nama_mapel($row['nama_mapel']) ?>:</td>
            </tr>
            <?php
        elseif ($row['type'] === 'child'):
            $mi2a  = $row['mi'];
            $n2a   = $row['nilai'];
            $has2a = $row['has'];
            $na2a  = (float)($n2a['nilai_akhir'] ?? 0);
            $desk2a= trim($n2a['deskripsi'] ?? '') ?: trim($n2a['catatan'] ?? '');
    ?>
            <tr>
                <td style="border:1px solid #000;padding:4px 6px;text-align:center"></td>
                <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:600">
                    <?= htmlspecialchars($row['sub_label'] ?? '') ?>
                </td>
                <td style="border:1px solid #000;padding:4px 8px">
                    <?= fmt_nama_mapel($mi2a['nama_mapel']) ?>
                    <?php if (!empty($n2a['_is_merged'])): ?><sup
                        style="color:#0891b2;font-size:.7em">∑</sup><?php endif; ?>
                </td>
                <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700">
                    <?= $has2a ? number_format($na2a, 0) : '' ?>
                </td>
                <td style="border:1px solid #000;padding:4px 8px;font-size:9.5pt;text-align:justify">
                    <?= $has2a ? htmlspecialchars($desk2a) : '' ?>
                </td>
            </tr>
            <?php
        elseif ($row['type'] === 'single'):
            $mi2a  = $row['mi'];
            $n2a   = $row['nilai'];
            $has2a = $row['has'];
            $na2a  = (float)($n2a['nilai_akhir'] ?? 0);
            $desk2a= trim($n2a['deskripsi'] ?? '') ?: trim($n2a['catatan'] ?? '');
    ?>
            <tr>
                <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700">
                    <?= $row['row_no'] ?></td>
                <td style="border:1px solid #000;padding:4px 6px"></td>
                <td style="border:1px solid #000;padding:4px 8px;font-weight:700">
                    <?= fmt_nama_mapel($mi2a['nama_mapel']) ?>
                    <?php if (!empty($n2a['_is_merged'])): ?><sup
                        style="color:#0891b2;font-size:.7em">∑</sup><?php endif; ?>
                </td>
                <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700">
                    <?= $has2a ? number_format($na2a, 0) : '' ?>
                </td>
                <td style="border:1px solid #000;padding:4px 8px;font-size:9.5pt;text-align:justify">
                    <?= $has2a ? htmlspecialchars($desk2a) : '' ?>
                </td>
            </tr>
            <?php
        endif;
    endforeach;
    if (empty($rows_2a)): ?>
            <tr>
                <td colspan="<?= $total_cols_2a ?>"
                    style="border:1px solid #000;padding:14px;text-align:center;color:#666;font-style:italic">
                    Belum ada data nilai untuk periode ini.
                </td>
            </tr>
            <?php endif; ?>
            <tr style="font-weight:700;background:#f9f9f9">
                <td colspan="3" style="border:1px solid #000;padding:5px 10px;text-align:center">
                    Total Nilai / <em style="font-weight:400">Total Score</em>
                </td>
                <td style="border:1px solid #000;padding:5px 8px;text-align:center">
                    <?= $total_2a > 0 ? number_format($total_2a, 0) : '' ?>
                </td>
                <td style="border:1px solid #000;padding:0;text-align:center">
                    <div style="display:flex;height:100%">
                        <div
                            style="flex:1;padding:5px 8px;border-right:1px solid #000;display:flex;align-items:center;justify-content:center">
                            Rata-rata / <em style="font-weight:400;margin-left:3px">Average</em>
                        </div>
                        <div style="width:60px;padding:5px 8px;display:flex;align-items:center;justify-content:center">
                            <?= $avg_2a > 0 ? number_format($avg_2a, 0) : '' ?>
                        </div>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>

    <div style="margin-top:8px;font-family:'Times New Roman',serif;font-size:9.5pt">
        <table style="border-collapse:collapse;border:1px solid #000">
            <tr>
                <td style="padding:4px 10px;font-style:italic;vertical-align:top;font-weight:600;white-space:nowrap">
                    Rentang Penilaian :</td>
                <td style="padding:4px 14px;font-style:italic;line-height:1.7">
                    A : <?= (int)$krit_a ?> - 100 &nbsp; B : <?= (int)$krit_b ?> - <?= (int)$krit_a-1 ?> &nbsp;
                    C : <?= (int)$krit_c ?> - <?= (int)$krit_b-1 ?> &nbsp; D : &lt; <?= (int)$krit_c ?>
                </td>
            </tr>
        </table>
    </div>

    <!-- Peringkat kelas -->
    <!-- <div style="margin-top:10px;font-family:'Times New Roman',serif;font-size:10pt">
    <table style="border:1px solid #000;border-collapse:collapse">
      <tr style="background:#f0f0f0">
        <th colspan="2" style="border:1px solid #000;padding:4px 10px;text-align:center">
          <?= $is_global ? 'CLASS RANKING / PERINGKAT KELAS' : 'PERINGKAT KELAS' ?>
        </th>
      </tr>
      <tr>
        <td style="border:1px solid #000;padding:4px 10px">
          <?= $is_global ? 'Class Rank / Peringkat ke' : 'Peringkat ke' ?>
        </td>
        <td style="border:1px solid #000;padding:4px 14px;font-weight:700">
          <?= htmlspecialchars($peringkat) ?> <?= $is_global ? 'of' : 'dari' ?> <?= (int)$total_siswa_kelas ?>
          <?= $is_global ? 'students' : 'siswa' ?>
        </td>
      </tr>
    </table>
  </div> -->

</div><!-- /raport-page sem2a -->
<?php endif; // halaman 2a

// ═══════════════════════════════════════════════════════════════════════════
// HALAMAN 2b — DINIYAH (hanya untuk kelas Diniyah)
// mapel is_semester=1 dengan halaman_sem='2b' atau 'both'
// ═══════════════════════════════════════════════════════════════════════════
if ($is_diniyah && show_subpage('2b', $show_all, $show_pg)):
    $rows_2b   = sem_build_ordered_rows($nilai_list_diniyah, $nilai_reguler_by_mid, $krit_a, $krit_b, $krit_c);
    $terisi_2b = array_filter($nilai_list_diniyah, fn($r) => $r['id'] !== null);
    // Hitung rata-rata: untuk mapel merger, gunakan nilai hasil merger bukan nilai_akhir DB
    $avg_2b_vals = [];
    foreach ($rows_2b as $rr) {
        if (($rr['type'] === 'single' || $rr['type'] === 'child') && $rr['has']) {
            $avg_2b_vals[] = (float)($rr['nilai']['nilai_akhir'] ?? 0);
        }
    }
    $total_2b = array_sum($avg_2b_vals);
    $avg_2b   = count($avg_2b_vals) > 0 ? round($total_2b / count($avg_2b_vals), 0) : 0;
?>
<div class="raport-page raport-page-sem" id="raportSem2b">
    <?php render_header_sem($sekolah, $logo_url, $siswa, $ta, $semester_lbl, $lbl_judul); ?>

    <!-- B. Pengetahuan dan Keterampilan (Diniyah) -->
    <div style="font-size:11.5pt;font-weight:700;font-family:'Times New Roman',serif;
              margin:10px 0 6px;text-transform:uppercase">B. PENGETAHUAN DAN KETERAMPILAN</div>

    <table class="raport-nilai-table" style="font-family:'Times New Roman',serif;font-size:10pt">
        <thead>
            <tr style="background:#e8e8e8">
                <th colspan="3" style="border:1px solid #000;padding:5px 8px;text-align:center;width:34%">
                    MATA PELAJARAN<?php if ($is_global): ?><br><span style="font-weight:400;font-size:8.5pt;font-style:italic">Subjects</span><?php endif; ?>
                </th>
                <th style="border:1px solid #000;padding:5px 8px;text-align:center;width:52px">
                    Angka<?php if ($is_global): ?><br><span style="font-weight:400;font-size:8.5pt;font-style:italic">/ Score</span><?php endif; ?>
                </th>
                <th style="border:1px solid #000;padding:5px 8px;text-align:center">
                    Capaian Kompetensi<?php if ($is_global): ?> / <em style="font-weight:400">Competency Achievement</em><?php endif; ?>
                </th>
            </tr>
        </thead>
        <tbody>
            <?php
    $total_cols_2b = 5;
    foreach ($rows_2b as $row):
        if ($row['type'] === 'group'):
            $kg2b = $row['kelompok'] ?? '';
            $kg2b_lbl = $kg_labels_sem[$kg2b] ?? ('Kelompok '.$kg2b);
    ?>
            <tr style="background:#f0f0f0">
                <td colspan="<?= $total_cols_2b ?>"
                    style="border:1px solid #000;padding:4px 8px;font-weight:700;font-style:italic">
                    <?= htmlspecialchars($kg2b_lbl) ?>
                </td>
            </tr>
            <?php
        elseif ($row['type'] === 'parent_header'):
    ?>
            <tr>
                <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700">
                    <?= $row['row_no'] ?></td>
                <td style="border:1px solid #000;padding:4px 6px"></td>
                <td style="border:1px solid #000;padding:4px 8px;font-weight:700" colspan="3">
                    <?= fmt_nama_mapel($row['nama_mapel']) ?>:</td>
            </tr>
            <?php
        elseif ($row['type'] === 'child'):
            $mi2  = $row['mi'];
            $n2   = $row['nilai'];
            $has2 = $row['has'];
            $na2  = (float)($n2['nilai_akhir'] ?? 0);
            $desk2= trim($n2['deskripsi'] ?? '') ?: trim($n2['catatan'] ?? '');
    ?>
            <tr>
                <td style="border:1px solid #000;padding:4px 6px;text-align:center"></td>
                <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:600">
                    <?= htmlspecialchars($row['sub_label'] ?? '') ?>
                </td>
                <td style="border:1px solid #000;padding:4px 8px">
                    <?= fmt_nama_mapel($mi2['nama_mapel']) ?>
                    <?php if (!empty($n2['_is_merged'])): ?><sup
                        style="color:#0891b2;font-size:.7em">∑</sup><?php endif; ?>
                </td>
                <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700">
                    <?= $has2 ? number_format($na2, 0) : '' ?>
                </td>
                <td style="border:1px solid #000;padding:4px 8px;font-size:9.5pt;text-align:justify">
                    <?= $has2 ? htmlspecialchars($desk2) : '' ?>
                </td>
            </tr>
            <?php
        elseif ($row['type'] === 'single'):
            $mi2  = $row['mi'];
            $n2   = $row['nilai'];
            $has2 = $row['has'];
            $na2  = (float)($n2['nilai_akhir'] ?? 0);
            $desk2= trim($n2['deskripsi'] ?? '') ?: trim($n2['catatan'] ?? '');
    ?>
            <tr>
                <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700">
                    <?= $row['row_no'] ?></td>
                <td style="border:1px solid #000;padding:4px 6px"></td>
                <td style="border:1px solid #000;padding:4px 8px;font-weight:700">
                    <?= fmt_nama_mapel($mi2['nama_mapel']) ?>
                    <?php if (!empty($n2['_is_merged'])): ?><sup
                        style="color:#0891b2;font-size:.7em">∑</sup><?php endif; ?>
                </td>
                <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700">
                    <?= $has2 ? number_format($na2, 0) : '' ?>
                </td>
                <td style="border:1px solid #000;padding:4px 8px;font-size:9.5pt;text-align:justify">
                    <?= $has2 ? htmlspecialchars($desk2) : '' ?>
                </td>
            </tr>
            <?php
        endif;
    endforeach;
    if (empty($rows_2b)): ?>
            <tr>
                <td colspan="<?= $total_cols_2b ?>"
                    style="border:1px solid #000;padding:14px;text-align:center;color:#666;font-style:italic">
                    Belum ada mapel khusus semester yang ditugaskan untuk kelas ini.
                </td>
            </tr>
            <?php endif; ?>
            <!-- Total Nilai + Rata-rata -->
            <tr style="font-weight:700;background:#f9f9f9">
                <td colspan="3" style="border:1px solid #000;padding:5px 10px;text-align:center">
                    Total Nilai / <em style="font-weight:400">Total Score</em>
                </td>
                <td style="border:1px solid #000;padding:5px 8px;text-align:center">
                    <?= $total_2b > 0 ? number_format($total_2b, 0) : '' ?>
                </td>
                <td style="border:1px solid #000;padding:0;text-align:center">
                    <div style="display:flex;height:100%">
                        <div
                            style="flex:1;padding:5px 8px;border-right:1px solid #000;display:flex;align-items:center;justify-content:center">
                            Rata-rata / <em style="font-weight:400;margin-left:3px">Average</em>
                        </div>
                        <div style="width:60px;padding:5px 8px;display:flex;align-items:center;justify-content:center">
                            <?= $avg_2b > 0 ? number_format($avg_2b, 0) : '' ?>
                        </div>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- Kriteria -->
    <div style="margin-top:8px;font-family:'Times New Roman',serif;font-size:9.5pt">
        <table style="border-collapse:collapse;border:1px solid #000">
            <tr>
                <td style="padding:4px 10px;font-style:italic;vertical-align:top;font-weight:600;white-space:nowrap">
                    Rentang Penilaian :</td>
                <td style="padding:4px 14px;font-style:italic;line-height:1.7">
                    A : <?= (int)$krit_a ?> - 100 &nbsp; B : <?= (int)$krit_b ?> - <?= (int)$krit_a-1 ?> &nbsp;
                    C : <?= (int)$krit_c ?> - <?= (int)$krit_b-1 ?> &nbsp; D : &lt; <?= (int)$krit_c ?>
                </td>
            </tr>
        </table>
    </div>

</div><!-- /raport-page sem2b -->
<?php endif; // halaman 2b

// ═══════════════════════════════════════════════════════════════════════════
// HALAMAN 3 — KOKURIKULER + ESKUL + PRESTASI + KEHADIRAN + CATATAN + TTD
// ═══════════════════════════════════════════════════════════════════════════
if (show_subpage('3', $show_all, $show_pg)):
    $catatan_wali    = $data_kokurikuler['catatan_wali']       ?? '';
    $catatan_kokur   = $data_kokurikuler['catatan_kokurikuler'] ?? '';
?>
<div class="raport-page raport-page-sem" id="raportSem3">
    <?php render_header_sem($sekolah, $logo_url, $siswa, $ta, $semester_lbl, $lbl_judul); ?>

    <!-- C. Kokurikuler -->
    <div style="font-size:11pt;font-weight:700;font-family:'Times New Roman',serif;margin:10px 0 3px">
        C. KOKURIKULER / <em style="font-weight:400">Cocurricular</em>
    </div>
    <table
        style="width:100%;border:1px solid #000;border-collapse:collapse;font-family:'Times New Roman',serif;font-size:10pt;margin-bottom:10px">
        <tr>
            <td style="border:1px solid #000;padding:8px 10px;min-height:40px;line-height:1.7;text-align:justify">
                <?= $catatan_kokur ? htmlspecialchars($catatan_kokur) : '<em style="color:#aaa">Belum diisi</em>' ?>
            </td>
        </tr>
    </table>

    <!-- D. Ekstrakurikuler -->
    <div style="font-size:11pt;font-weight:700;font-family:'Times New Roman',serif;margin:10px 0 3px">
        D. EKSTRAKURIKULER / <em style="font-weight:400">Extracurricular Activity</em>
    </div>
    <table
        style="width:100%;border-collapse:collapse;font-family:'Times New Roman',serif;font-size:10pt;margin-bottom:10px">
        <thead>
            <tr style="background:#f0f0f0">
                <th style="border:1px solid #000;padding:4px 8px;text-align:center;width:28px">NO</th>
                <th style="border:1px solid #000;padding:4px 8px;text-align:center">KEGIATAN EKSTRAKURIKULER<br><em
                        style="font-weight:400;font-size:8.5pt">Extracurricular Activity</em></th>
                <th style="border:1px solid #000;padding:4px 8px;text-align:center;width:70px">Predikat<br><em
                        style="font-weight:400;font-size:8.5pt">Grade</em></th>
                <th style="border:1px solid #000;padding:4px 8px;text-align:center">Deskripsi / <em>Description</em>
                </th>
            </tr>
        </thead>
        <tbody>
            <?php
      $eskul_all = [
          $data_eskul['eskul_wajib']    ?? null,
          $data_eskul['eskul_pilihan']  ?? null,
          $data_eskul['eskul_tambahan'] ?? null,
      ];
      $eskul_nilai = [
          $data_eskul['nilai_wajib']    ?? null,
          $data_eskul['nilai_pilihan']  ?? null,
          $data_eskul['nilai_tambahan'] ?? null,
      ];
      $eskul_desk = [
          $data_eskul['deskripsi_wajib']    ?? '',
          $data_eskul['deskripsi_pilihan']  ?? '',
          $data_eskul['deskripsi_tambahan'] ?? '',
      ];
      for ($ei = 0; $ei < 3; $ei++):
          $en = $eskul_all[$ei];
          $ev = $eskul_nilai[$ei] !== null ? number_format((float)$eskul_nilai[$ei], 0) : '-';
          $ed = $eskul_desk[$ei] ?: '-';
      ?>
            <tr>
                <td style="border:1px solid #000;padding:5px 8px;text-align:center"><?= $ei + 1 ?></td>
                <td style="border:1px solid #000;padding:5px 8px"><?= $en ? htmlspecialchars($en) : '-' ?></td>
                <td style="border:1px solid #000;padding:5px 8px;text-align:center;font-weight:700">
                    <?= $en ? $ev : '-' ?></td>
                <td style="border:1px solid #000;padding:5px 8px;font-size:9.5pt">
                    <?= $en ? htmlspecialchars($ed) : '-' ?></td>
            </tr>
            <?php endfor; ?>
        </tbody>
    </table>

    <!-- E. Prestasi -->
    <div style="font-size:11pt;font-weight:700;font-family:'Times New Roman',serif;margin:10px 0 3px">
        E. PRESTASI / <em style="font-weight:400">Achievement</em>
    </div>
    <table
        style="width:100%;border-collapse:collapse;font-family:'Times New Roman',serif;font-size:10pt;margin-bottom:10px">
        <thead>
            <tr style="background:#f0f0f0">
                <th style="border:1px solid #000;padding:4px 8px;text-align:center;width:28px">NO</th>
                <th style="border:1px solid #000;padding:4px 8px;text-align:center">KEJUARAAN / <em
                        style="font-weight:400">Competition</em></th>
                <th style="border:1px solid #000;padding:4px 8px;text-align:center">KETERANGAN</th>
            </tr>
        </thead>
        <tbody>
            <?php for ($pi = 1; $pi <= 3; $pi++):
          $prest = trim($data_kokurikuler['prestasi_' . $pi] ?? '');
          $ket   = trim($data_kokurikuler['ket_' . $pi] ?? '');
      ?>
            <tr>
                <td style="border:1px solid #000;padding:5px 8px;text-align:center"><?= $pi ?></td>
                <td style="border:1px solid #000;padding:5px 8px"><?= $prest ? htmlspecialchars($prest) : '-' ?></td>
                <td style="border:1px solid #000;padding:5px 8px;font-size:9.5pt">
                    <?= $ket ? htmlspecialchars($ket) : '-' ?></td>
            </tr>
            <?php endfor; ?>
        </tbody>
    </table>

    <!-- F. Kehadiran  +  G. Catatan Wali Kelas — side by side -->
    <table
        style="width:100%;border-collapse:collapse;font-family:'Times New Roman',serif;font-size:10pt;margin-bottom:10px">
        <tr>
            <!-- F kiri -->
            <td style="width:38%;vertical-align:top;padding-right:10px">
                <div style="font-size:11pt;font-weight:700;margin-bottom:3px">F. KEHADIRAN / <em
                        style="font-weight:400">Attendance</em></div>
                <table style="border-collapse:collapse;width:100%">
                    <tr>
                        <td style="border:1px solid #000;padding:4px 8px;font-size:9.5pt">Sakit / <em>Sick</em></td>
                        <td style="border:1px solid #000;padding:4px 8px;text-align:center;font-weight:700;width:40px">
                            <?= (int)($absensi['sakit'] ?? 0) ?: '-' ?></td>
                    </tr>
                    <tr>
                        <td style="border:1px solid #000;padding:4px 8px;font-size:9.5pt">Izin / <em>Permit</em></td>
                        <td style="border:1px solid #000;padding:4px 8px;text-align:center;font-weight:700">
                            <?= (int)($absensi['izin'] ?? 0) ?: '-' ?></td>
                    </tr>
                    <tr>
                        <td style="border:1px solid #000;padding:4px 8px;font-size:9.5pt">Tanpa Keterangan /
                            <em>Absence</em>
                        </td>
                        <td style="border:1px solid #000;padding:4px 8px;text-align:center;font-weight:700">
                            <?= (int)($absensi['alpa'] ?? 0) ?: '-' ?></td>
                    </tr>
                </table>
            </td>
            <!-- G kanan -->
            <td style="width:62%;vertical-align:top;padding-left:6px">
                <div style="font-size:11pt;font-weight:700;margin-bottom:3px">G. CATATAN WALI KELAS / <em
                        style="font-weight:400">Homeroom Teacher's Comment</em></div>
                <table style="width:100%;border-collapse:collapse;margin-bottom:6px">
                    <tr>
                        <td
                            style="border:1px solid #000;padding:8px 10px;min-height:40px;line-height:1.7;text-align:justify;vertical-align:top">
                            <?= $catatan_wali ? htmlspecialchars($catatan_wali) : '<em style="color:#aaa">Belum diisi</em>' ?>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- H. Tanggapan Orang Tua -->
    <div style="font-size:11pt;font-weight:700;font-family:'Times New Roman',serif;margin:8px 0 3px">
        H. TANGGAPAN ORANG TUA / WALI MURID / <em style="font-weight:400">Parent's Note</em>
    </div>
    <table
        style="width:100%;border:1px solid #000;border-collapse:collapse;font-family:'Times New Roman',serif;font-size:10pt;margin-bottom:10px">
        <tr>
            <td style="border:1px solid #000;padding:8px 10px;height:55px;vertical-align:top">
                <div style="color:#bbb;font-style:italic;font-size:9pt">( Kolom ini diisi oleh orang tua / wali murid )
                </div>
            </td>
        </tr>
    </table>

    <!-- Skala Predikat -->
    <div style="font-family:'Times New Roman',serif;font-size:9.5pt;line-height:1.75;margin-top:8px">
        <div style="font-style:italic;font-weight:700;margin-bottom:1px">Skala Predikat / <em
                style="font-weight:400">Grade Scale</em></div>
        <div><strong>A</strong> : Sangat Baik / <em>Excellent</em></div>
        <div><strong>B</strong> : Baik / <em>Good</em></div>
        <div><strong>C</strong> : Cukup / <em>Fair</em></div>
        <div><strong>D</strong> : Kurang / <em>Poor</em></div>
    </div>

    <!-- TTD: Orang Tua kiri | Wali Kelas kanan -->
    <table
        style="width:100%;border-collapse:collapse;font-family:'Times New Roman',serif;font-size:9.5pt;margin-top:12px">
        <!-- Baris 1: tanggal kanan, kiri kosong -->
        <tr>
            <td style="width:50%"></td>
            <td style="width:50%;text-align:center;padding-left:8px">
                <div><?= htmlspecialchars($tgl_cetak) ?></div>
            </td>
        </tr>
        <!-- Baris 2: label sejajar -->
        <tr>
            <td style="width:50%;vertical-align:top;padding-right:8px">
                Orang Tua Murid / <em>Parent</em>
            </td>
            <td style="width:50%;vertical-align:top;text-align:center;padding-left:8px">
                <div><?= $is_global ? 'Wali Kelas / <em>Homeroom Teacher</em>' : 'Wali Kelas' ?></div>
            </td>
        </tr>
        <!-- Baris 2: area TTD -->
        <tr>
            <td style="width:50%;vertical-align:bottom;padding-right:8px;padding-top:50px">
                <div style="border-top:1px solid #000;width:160px;padding-top:2px"></div>
            </td>
            <td style="width:50%;vertical-align:top;text-align:center;padding-left:8px">
                <div style="min-height:65px;display:flex;align-items:center;justify-content:center">
                    <?php if ($wali_kelas && !empty($wali_kelas['tanda_tangan'])): ?>
                    <img src="<?= UPLOAD_URL . htmlspecialchars($wali_kelas['tanda_tangan']) ?>" alt="TTD"
                        style="max-height:65px;max-width:120px">
                    <?php endif; ?>
                </div>
                <div style="font-weight:700"><?= htmlspecialchars($wali_kelas['nama_lengkap'] ?? '') ?></div>
                <?php if (!empty($wali_kelas['nip'])): ?>
                <div style="font-size:9pt">NIP. <?= htmlspecialchars($wali_kelas['nip']) ?></div>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <!-- Kepala Sekolah — tengah halaman -->
    <table
        style="width:100%;border-collapse:collapse;font-family:'Times New Roman',serif;font-size:9.5pt;margin-top:16px">
        <tr>
            <td style="width:25%"></td>
            <td style="width:50%;text-align:center;vertical-align:top">
                <div><?= $is_global ? 'Mengetahui / <em>Approved by,</em>' : 'Mengetahui,' ?></div>
                <div><?= $is_global ? 'Kepala SMA IHBS / <em>Principal</em>' : 'Kepala SMA IHBS' ?></div>
                <div style="min-height:65px;display:flex;align-items:center;justify-content:center">
                    <?php if ($kepsek && !empty($kepsek['tanda_tangan'])): ?>
                    <img src="<?= UPLOAD_URL . htmlspecialchars($kepsek['tanda_tangan']) ?>" alt="TTD"
                        style="max-height:65px;max-width:120px">
                    <?php endif; ?>
                </div>
                <div style="font-weight:700"><?= htmlspecialchars($kepsek['nama_lengkap'] ?? '') ?></div>
                <?php if (!empty($kepsek['nip'])): ?>
                <div style="font-size:9pt">NIP. <?= htmlspecialchars($kepsek['nip']) ?></div>
                <?php endif; ?>
            </td>
            <td style="width:25%"></td>
        </tr>
    </table>

</div><!-- /raport-page sem3 -->
<?php endif; // halaman 3