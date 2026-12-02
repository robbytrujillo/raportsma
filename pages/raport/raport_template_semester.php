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
$deskripsi_sikap = [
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
        <?php if (!empty($sekolah['website'])): ?> | Website: <span style="color:#1a56db"><?= htmlspecialchars($sekolah['website']) ?></span><?php endif; ?>
        <?php if (!empty($sekolah['email'])): ?> | E-mail: <span style="color:#1a56db"><?= htmlspecialchars($sekolah['email']) ?></span><?php endif; ?>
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
  <div style="font-size:12pt;font-weight:700;text-transform:uppercase">
    TAHUN PELAJARAN <?= htmlspecialchars($ta['nama'] ?? '') ?>
  </div>
</div>

<!-- ── IDENTITAS SISWA — layout 2 kolom (kiri+kanan) sama dg raport_template.php ── -->
<table style="width:100%;font-size:10.5pt;margin:10px 0 12px;
              font-family:'Times New Roman',serif;border-collapse:collapse">
  <tr>
    <td style="width:50%;vertical-align:top">
      <table style="font-family:'Times New Roman',serif;font-size:10.5pt">
        <tr>
          <td style="width:160px;padding:1px 0;font-weight:600"><?= $lbl_nama ?></td>
          <td style="width:12px">:</td>
          <td style="font-weight:600"><?= htmlspecialchars($siswa['nama_lengkap'] ?? '') ?></td>
        </tr>
        <tr>
          <td style="padding:1px 0;font-weight:600"><?= $lbl_nisn ?></td>
          <td>:</td>
          <td><?= htmlspecialchars(($siswa['nis'] ?? '') . ($siswa['nisn'] ? ' / '.$siswa['nisn'] : '')) ?></td>
        </tr>
        <tr>
          <td style="padding:1px 0;font-weight:600"><?= $lbl_sek ?></td>
          <td>:</td>
          <td><?= htmlspecialchars($sekolah['nama_sekolah'] ?? '') ?></td>
        </tr>
        <tr>
          <td style="padding:1px 0;font-weight:600"><?= $lbl_almt ?></td>
          <td>:</td>
          <td><?= htmlspecialchars($sekolah['alamat'] ?? '') ?></td>
        </tr>
      </table>
    </td>
    <td style="width:50%;vertical-align:top">
      <table style="font-family:'Times New Roman',serif;font-size:10.5pt">
        <tr>
          <td style="width:180px;padding:1px 0;font-weight:600"><?= $lbl_kelas ?></td>
          <td style="width:12px">:</td>
          <td><?= htmlspecialchars($siswa['nama_kelas'] ?? '') ?></td>
        </tr>
        <tr>
          <td style="padding:1px 0;font-weight:600"><?= $lbl_fase ?></td>
          <td>:</td>
          <td><?= htmlspecialchars($fase) ?></td>
        </tr>
        <tr>
          <td style="padding:1px 0;font-weight:600"><?= $lbl_sem ?></td>
          <td>:</td>
          <td><?= htmlspecialchars($semester_text) ?></td>
        </tr>
        <tr>
          <td style="padding:1px 0;font-weight:600"><?= $lbl_ta ?></td>
          <td>:</td>
          <td><?= htmlspecialchars($ta['nama'] ?? '') ?></td>
        </tr>
      </table>
    </td>
  </tr>
</table>
<?php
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
<div style="font-weight:700;font-size:10.5pt;font-family:'Times New Roman',serif;margin:8px 0 4px"><?= htmlspecialchars($section_lbl) ?></div>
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
        <td style="border:1px solid #000;padding:4px 6px;width:18px;text-align:center;font-size:8.5pt"><?= htmlspecialchars($mi['kode_mapel'] ?? '') ?></td>
        <td style="border:1px solid #000;padding:4px 8px">
          <?= htmlspecialchars($nama_tampil) ?>
          <?php if (!empty($n['_is_merged'])): ?>
          <span style="font-size:.7em;color:#0891b2;vertical-align:super" title="Nilai dihitung otomatis dari rata-rata mapel sumber">∑</span>
          <?php endif; ?>
        </td>
        <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700"><?= $has ? ($na > 0 ? number_format($na, 0) : '0') : '' ?></td>
        <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700"><?= htmlspecialchars($pred) ?></td>
        <td style="border:1px solid #000;padding:4px 8px;font-size:9.5pt;text-align:justify"><?= htmlspecialchars($desk) ?></td>
      </tr>
  <?php
      else:
          // group (parent dengan sub-mapel)
          $row_no++;
          $p_nama_arab = ''; // nama arab dari parent_meta tidak tersedia — bisa dikosongkan
          $p_header    = htmlspecialchars($slot['parent_nama']);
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
        <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-size:8.5pt"><?= htmlspecialchars($cmi['kode_mapel'] ?? '') ?></td>
        <td style="border:1px solid #000;padding:4px 8px;padding-left:18px">
          <?= htmlspecialchars($cmi['nama_mapel']) ?>
          <?php if (!empty($n['_is_merged'])): ?>
          <span style="font-size:.7em;color:#0891b2;vertical-align:super" title="Nilai dihitung otomatis dari rata-rata mapel sumber">∑</span>
          <?php endif; ?>
        </td>
        <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700"><?= $has ? ($na > 0 ? number_format($na, 0) : '0') : '' ?></td>
        <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700"><?= htmlspecialchars($pred) ?></td>
        <td style="border:1px solid #000;padding:4px 8px;font-size:9.5pt;text-align:justify"><?= htmlspecialchars($desk) ?></td>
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
      <td style="border:1px solid #000;padding:5px 8px;text-align:center"><?= $avg_cnt > 0 ? number_format($avg_disp, 1) : '' ?></td>
      <td style="border:1px solid #000;padding:5px 8px;text-align:center"><?= $avg_cnt > 0 ? predikat_lokal($avg_disp, $krit_a, $krit_b, $krit_c) : '' ?></td>
      <td style="border:1px solid #000;padding:5px 8px"></td>
    </tr>
    <!-- Kriteria -->
    <tr style="background:#fafafa">
      <td colspan="6" style="border:1px solid #000;padding:4px 8px;font-size:9pt;font-style:italic">
        Kriteria: A = <?= (int)$krit_a ?>–100 &nbsp;|&nbsp; B = <?= (int)$krit_b ?>–<?= (int)$krit_a - 1 ?> &nbsp;|&nbsp; C = <?= (int)$krit_c ?>–<?= (int)$krit_b - 1 ?> &nbsp;|&nbsp; D = di bawah <?= (int)$krit_c ?>
      </td>
    </tr>
  </tbody>
</table>
<?php
}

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
// HALAMAN 1 — AFEKTIF (Sikap Spiritual & Sosial)
// ═══════════════════════════════════════════════════════════════════════════
if (show_subpage('1', $show_all, $show_pg)):
    $sikap_sp = $data_kokurikuler['sikap_spiritual'] ?? null;
    $sikap_so = $data_kokurikuler['sikap_sosial']    ?? null;
    $kok_pred  = $data_kokurikuler_mapel['predikat']  ?? null;
    $kok_na    = (float)($data_kokurikuler_mapel['nilai_akhir'] ?? 0);
?>
<div class="raport-page raport-page-sem" id="raportSem1">
<?php render_header_sem($sekolah, $logo_url, $siswa, $ta, $semester_lbl, 'LAPORAN HASIL BELAJAR SEMESTER — HALAMAN AFEKTIF'); ?>

  <!-- A. Sikap Spiritual -->
  <div style="font-size:11pt;font-weight:700;font-family:'Times New Roman',serif;margin:12px 0 4px;border-left:4px solid #2563eb;padding-left:8px">A. Sikap Spiritual</div>
  <table style="width:100%;border-collapse:collapse;font-family:'Times New Roman',serif;font-size:10pt;margin-bottom:12px">
    <thead>
      <tr style="background:#f0f0f0">
        <th style="border:1px solid #000;padding:5px 10px;text-align:center;width:60px">Predikat</th>
        <th style="border:1px solid #000;padding:5px 10px;text-align:left">Deskripsi</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td style="border:1px solid #000;padding:8px 10px;text-align:center;font-size:14pt;font-weight:900"><?= htmlspecialchars($sikap_sp ?? '-') ?></td>
        <td style="border:1px solid #000;padding:8px 12px;text-align:justify;line-height:1.6">
          <?= $sikap_sp ? htmlspecialchars($deskripsi_sikap['spiritual'][$sikap_sp] ?? '') : '<em style="color:#aaa">Belum diisi</em>' ?>
        </td>
      </tr>
    </tbody>
  </table>

  <!-- B. Sikap Sosial -->
  <div style="font-size:11pt;font-weight:700;font-family:'Times New Roman',serif;margin:12px 0 4px;border-left:4px solid #16a34a;padding-left:8px">B. Sikap Sosial</div>
  <table style="width:100%;border-collapse:collapse;font-family:'Times New Roman',serif;font-size:10pt;margin-bottom:12px">
    <thead>
      <tr style="background:#f0f0f0">
        <th style="border:1px solid #000;padding:5px 10px;text-align:center;width:60px">Predikat</th>
        <th style="border:1px solid #000;padding:5px 10px;text-align:left">Deskripsi</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td style="border:1px solid #000;padding:8px 10px;text-align:center;font-size:14pt;font-weight:900"><?= htmlspecialchars($sikap_so ?? '-') ?></td>
        <td style="border:1px solid #000;padding:8px 12px;text-align:justify;line-height:1.6">
          <?= $sikap_so ? htmlspecialchars($deskripsi_sikap['sosial'][$sikap_so] ?? '') : '<em style="color:#aaa">Belum diisi</em>' ?>
        </td>
      </tr>
    </tbody>
  </table>

  <!-- C. Kokurikuler (Profil Pelajar) -->
  <div style="font-size:11pt;font-weight:700;font-family:'Times New Roman',serif;margin:12px 0 4px;border-left:4px solid #d97706;padding-left:8px">C. Projek Penguatan Profil Pelajar (P5)</div>
  <table style="width:100%;border-collapse:collapse;font-family:'Times New Roman',serif;font-size:10pt;margin-bottom:12px">
    <thead>
      <tr style="background:#f0f0f0">
        <th style="border:1px solid #000;padding:4px 8px;text-align:center">Dimensi</th>
        <th style="border:1px solid #000;padding:4px 8px;text-align:center;width:60px">Nilai</th>
        <th style="border:1px solid #000;padding:4px 8px;text-align:center;width:60px">Predikat</th>
      </tr>
    </thead>
    <tbody>
      <?php
      $kok_dimensions = [
          'kewargaan'      => 'Kewargaan dan Kebangsaan',
          'argumentasi'    => 'Nalar dan Argumentasi',
          'tanggung_jawab' => 'Tanggung Jawab',
          'menulis'        => 'Kemampuan Menulis',
      ];
      foreach ($kok_dimensions as $col => $label):
          $val  = $data_kokurikuler_mapel ? (float)($data_kokurikuler_mapel[$col] ?? 0) : null;
          $pred = ($val !== null && $val > 0) ? predikat_lokal($val, $krit_a, $krit_b, $krit_c) : '';
      ?>
      <tr>
        <td style="border:1px solid #000;padding:4px 8px"><?= htmlspecialchars($label) ?></td>
        <td style="border:1px solid #000;padding:4px 8px;text-align:center;font-weight:700"><?= ($val !== null && $val > 0) ? number_format($val, 0) : '' ?></td>
        <td style="border:1px solid #000;padding:4px 8px;text-align:center;font-weight:700"><?= htmlspecialchars($pred) ?></td>
      </tr>
      <?php endforeach; ?>
      <tr style="font-weight:700;background:#f9f9f9">
        <td style="border:1px solid #000;padding:5px 8px;font-weight:700">Nilai Akhir P5</td>
        <td style="border:1px solid #000;padding:5px 8px;text-align:center;font-weight:700;font-size:11pt"><?= ($kok_na > 0) ? number_format($kok_na, 0) : '' ?></td>
        <td style="border:1px solid #000;padding:5px 8px;text-align:center;font-weight:700;font-size:11pt"><?= $kok_pred ? htmlspecialchars($kok_pred) : '' ?></td>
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
        <th style="border:1px solid #000;padding:4px 6px;width:26px;text-align:center"></th>
        <th style="border:1px solid #000;padding:4px 6px;width:18px;text-align:center"></th>
        <th style="border:1px solid #000;padding:4px 6px;text-align:left">
          <?= $is_global ? 'Subject / <em>Mata Pelajaran</em>' : 'Nama Mata Pelajaran' ?>
        </th>
        <th style="border:1px solid #000;padding:4px 8px;text-align:center;width:52px">
          <?= $is_global ? 'Angka / <em>Score</em>' : 'Angka' ?>
        </th>
        <th style="border:1px solid #000;padding:4px 8px;text-align:center">
          <?= $is_global ? 'Capaian Kompetensi / <em>Competency Achievement</em>' : 'Capaian Kompetensi / Deskripsi' ?>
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
        <td colspan="<?= $total_cols ?>" style="border:1px solid #000;padding:4px 8px;font-weight:700;font-style:italic">
          <?= htmlspecialchars($kg_lbl) ?>
        </td>
      </tr>
    <?php
        elseif ($row['type'] === 'parent_header'):
            $na_arab = trim($row['nama_arab'] ?? '');
    ?>
      <tr>
        <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700"><?= $row['row_no'] ?></td>
        <td style="border:1px solid #000;padding:4px 6px"></td>
        <td style="border:1px solid #000;padding:4px 8px;font-weight:700">
          <?= htmlspecialchars($row['nama_mapel']) ?>:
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
          <?= htmlspecialchars($mi['nama_mapel']) ?>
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
        <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700"><?= $row['row_no'] ?></td>
        <td style="border:1px solid #000;padding:4px 6px"></td>
        <td style="border:1px solid #000;padding:4px 8px;font-weight:700">
          <?= htmlspecialchars($mi['nama_mapel']) ?>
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
        <td colspan="<?= $total_cols ?>" style="border:1px solid #000;padding:14px;text-align:center;color:#666;font-style:italic">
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
    'A'           => 'Kelompok A (Wajib) / Group A (Compulsory Subjects)',
    'A (Wajib)'   => 'Kelompok A (Wajib) / Group A (Compulsory Subjects)',
    'B'           => 'Kelompok B (Peminatan)',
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
    $avg_2a = count($avg_2a_vals) > 0 ? round(array_sum($avg_2a_vals) / count($avg_2a_vals), 2) : 0;
    $total_cols_2a = 5;
?>
<div class="raport-page raport-page-sem" id="raportSem2a">
<?php render_header_sem($sekolah, $logo_url, $siswa, $ta, $semester_lbl,
      $is_global ? 'STUDENT\'S PROGRESS REPORT — ACADEMIC' : 'LAPORAN HASIL BELAJAR SEMESTER — AKADEMIK'); ?>

  <div style="font-size:11.5pt;font-weight:700;font-family:'Times New Roman',serif;
              margin:10px 0 6px;text-transform:uppercase">B. PENGETAHUAN DAN KETERAMPILAN</div>

  <table class="raport-nilai-table" style="font-family:'Times New Roman',serif;font-size:10pt">
    <thead>
      <tr style="background:#fff">
        <th colspan="3" style="border:1px solid #000;padding:5px 8px;text-align:center;width:34%">
          MATA PELAJARAN
          <?php if ($is_global): ?><div style="font-weight:400;font-size:8.5pt;font-style:italic">Subject</div><?php endif; ?>
        </th>
        <th colspan="2" style="border:1px solid #000;padding:5px 8px;text-align:center">
          NILAI PENGETAHUAN<?php if ($is_global): ?><br><span style="font-size:8.5pt;font-weight:400;font-style:italic">Cognitive Score</span><?php endif; ?>
        </th>
      </tr>
      <tr style="background:#fff">
        <th style="border:1px solid #000;padding:4px 6px;width:26px;text-align:center"></th>
        <th style="border:1px solid #000;padding:4px 6px;width:18px;text-align:center"></th>
        <th style="border:1px solid #000;padding:4px 6px;text-align:left">Nama Mata Pelajaran</th>
        <th style="border:1px solid #000;padding:4px 8px;text-align:center;width:52px">Angka</th>
        <th style="border:1px solid #000;padding:4px 8px;text-align:center">Capaian Kompetensi / Deskripsi</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($rows_2a as $row):
        if ($row['type'] === 'group'):
            $kg2a = $row['kelompok'] ?? '';
            $kg2a_lbl = $kg_labels_sem[$kg2a] ?? ('Kelompok '.$kg2a);
    ?>
      <tr style="background:#f0f0f0">
        <td colspan="<?= $total_cols_2a ?>" style="border:1px solid #000;padding:4px 8px;font-weight:700;font-style:italic">
          <?= htmlspecialchars($kg2a_lbl) ?>
        </td>
      </tr>
    <?php
        elseif ($row['type'] === 'parent_header'):
    ?>
      <tr>
        <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700"><?= $row['row_no'] ?></td>
        <td style="border:1px solid #000;padding:4px 6px"></td>
        <td style="border:1px solid #000;padding:4px 8px;font-weight:700" colspan="3"><?= htmlspecialchars($row['nama_mapel']) ?>:</td>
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
          <?= htmlspecialchars($mi2a['nama_mapel']) ?>
          <?php if (!empty($n2a['_is_merged'])): ?><sup style="color:#0891b2;font-size:.7em">∑</sup><?php endif; ?>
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
        <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700"><?= $row['row_no'] ?></td>
        <td style="border:1px solid #000;padding:4px 6px"></td>
        <td style="border:1px solid #000;padding:4px 8px;font-weight:700">
          <?= htmlspecialchars($mi2a['nama_mapel']) ?>
          <?php if (!empty($n2a['_is_merged'])): ?><sup style="color:#0891b2;font-size:.7em">∑</sup><?php endif; ?>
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
        <td colspan="<?= $total_cols_2a ?>" style="border:1px solid #000;padding:14px;text-align:center;color:#666;font-style:italic">
          Belum ada data nilai untuk periode ini.
        </td>
      </tr>
    <?php endif; ?>
      <tr style="font-weight:700;background:#f9f9f9">
        <td colspan="3" style="border:1px solid #000;padding:5px 8px;text-align:center">Rata-rata</td>
        <td style="border:1px solid #000;padding:5px 8px;text-align:center">
          <?= $avg_2a > 0 ? number_format($avg_2a, 2) : '' ?>
        </td>
        <td style="border:1px solid #000;padding:5px 8px"></td>
      </tr>
    </tbody>
  </table>

  <div style="margin-top:8px;font-family:'Times New Roman',serif;font-size:9.5pt">
    <table style="border-collapse:collapse;border:1px solid #000">
      <tr>
        <td style="padding:4px 10px;font-style:italic;vertical-align:top;font-weight:600;white-space:nowrap">Rentang Penilaian :</td>
        <td style="padding:4px 14px;font-style:italic;line-height:1.7">
          A : <?= (int)$krit_a ?> - 100 &nbsp; B : <?= (int)$krit_b ?> - <?= (int)$krit_a-1 ?> &nbsp;
          C : <?= (int)$krit_c ?> - <?= (int)$krit_b-1 ?> &nbsp; D : &lt; <?= (int)$krit_c ?>
        </td>
      </tr>
    </table>
  </div>

  <!-- Peringkat kelas -->
  <div style="margin-top:10px;font-family:'Times New Roman',serif;font-size:10pt">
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
  </div>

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
    $avg_2b = count($avg_2b_vals) > 0 ? round(array_sum($avg_2b_vals) / count($avg_2b_vals), 2) : 0;
?>
<div class="raport-page raport-page-sem" id="raportSem2b">
<?php render_header_sem($sekolah, $logo_url, $siswa, $ta, $semester_lbl,
      $is_global ? 'STUDENT\'S PROGRESS REPORT — DINIYAH' : 'LAPORAN HASIL BELAJAR SEMESTER — DINIYAH'); ?>

  <!-- ── Judul section ── -->
  <div style="font-size:11.5pt;font-weight:700;font-family:'Times New Roman',serif;
              margin:10px 0 6px;text-transform:uppercase">B. PENGETAHUAN DAN KETERAMPILAN (DINIYAH)</div>

  <table class="raport-nilai-table" style="font-family:'Times New Roman',serif;font-size:10pt">
    <thead>
      <tr style="background:#fff">
        <th colspan="3" style="border:1px solid #000;padding:5px 8px;text-align:center;width:34%">
          MATA PELAJARAN
          <?php if ($is_global): ?><div style="font-weight:400;font-size:8.5pt;font-style:italic">Subject</div><?php endif; ?>
        </th>
        <th colspan="2" style="border:1px solid #000;padding:5px 8px;text-align:center">
          NILAI PENGETAHUAN<?php if ($is_global): ?><br><span style="font-size:8.5pt;font-weight:400;font-style:italic">Cognitive Score</span><?php endif; ?>
        </th>
      </tr>
      <tr style="background:#fff">
        <th style="border:1px solid #000;padding:4px 6px;width:26px;text-align:center"></th>
        <th style="border:1px solid #000;padding:4px 6px;width:18px;text-align:center"></th>
        <th style="border:1px solid #000;padding:4px 6px;text-align:left">Nama Mata Pelajaran</th>
        <th style="border:1px solid #000;padding:4px 8px;text-align:center;width:52px">Angka</th>
        <th style="border:1px solid #000;padding:4px 8px;text-align:center">Capaian Kompetensi / Deskripsi</th>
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
        <td colspan="<?= $total_cols_2b ?>" style="border:1px solid #000;padding:4px 8px;font-weight:700;font-style:italic">
          <?= htmlspecialchars($kg2b_lbl) ?>
        </td>
      </tr>
    <?php
        elseif ($row['type'] === 'parent_header'):
    ?>
      <tr>
        <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700"><?= $row['row_no'] ?></td>
        <td style="border:1px solid #000;padding:4px 6px"></td>
        <td style="border:1px solid #000;padding:4px 8px;font-weight:700" colspan="3"><?= htmlspecialchars($row['nama_mapel']) ?>:</td>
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
          <?= htmlspecialchars($mi2['nama_mapel']) ?>
          <?php if (!empty($n2['_is_merged'])): ?><sup style="color:#0891b2;font-size:.7em">∑</sup><?php endif; ?>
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
        <td style="border:1px solid #000;padding:4px 6px;text-align:center;font-weight:700"><?= $row['row_no'] ?></td>
        <td style="border:1px solid #000;padding:4px 6px"></td>
        <td style="border:1px solid #000;padding:4px 8px;font-weight:700">
          <?= htmlspecialchars($mi2['nama_mapel']) ?>
          <?php if (!empty($n2['_is_merged'])): ?><sup style="color:#0891b2;font-size:.7em">∑</sup><?php endif; ?>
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
        <td colspan="<?= $total_cols_2b ?>" style="border:1px solid #000;padding:14px;text-align:center;color:#666;font-style:italic">
          Belum ada mapel khusus semester yang ditugaskan untuk kelas ini.
        </td>
      </tr>
    <?php endif; ?>
      <!-- Rata-rata -->
      <tr style="font-weight:700;background:#f9f9f9">
        <td colspan="3" style="border:1px solid #000;padding:5px 8px;text-align:center">Rata-rata</td>
        <td style="border:1px solid #000;padding:5px 8px;text-align:center">
          <?= $avg_2b > 0 ? number_format($avg_2b, 2) : '' ?>
        </td>
        <td style="border:1px solid #000;padding:5px 8px"></td>
      </tr>
    </tbody>
  </table>

  <!-- Kriteria -->
  <div style="margin-top:8px;font-family:'Times New Roman',serif;font-size:9.5pt">
    <table style="border-collapse:collapse;border:1px solid #000">
      <tr>
        <td style="padding:4px 10px;font-style:italic;vertical-align:top;font-weight:600;white-space:nowrap">Rentang Penilaian :</td>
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
// HALAMAN 3 — ESKUL + PRESTASI + CATATAN + KEHADIRAN + TTD
// ═══════════════════════════════════════════════════════════════════════════
if (show_subpage('3', $show_all, $show_pg)):
    $catatan_wali = $data_kokurikuler['catatan_wali'] ?? '';
?>
<div class="raport-page raport-page-sem" id="raportSem3">
<?php render_header_sem($sekolah, $logo_url, $siswa, $ta, $semester_lbl, 'LAPORAN HASIL BELAJAR SEMESTER — KEGIATAN'); ?>

  <!-- D. Ekstrakurikuler -->
  <div style="font-size:11pt;font-weight:700;font-family:'Times New Roman',serif;margin:10px 0 4px;border-left:4px solid #7c3aed;padding-left:8px">D. Ekstrakurikuler</div>
  <table style="width:100%;border-collapse:collapse;font-family:'Times New Roman',serif;font-size:10pt;margin-bottom:10px">
    <thead>
      <tr style="background:#f0f0f0">
        <th style="border:1px solid #000;padding:4px 8px;text-align:center;width:26px">No</th>
        <th style="border:1px solid #000;padding:4px 8px;text-align:left">Jenis Kegiatan</th>
        <th style="border:1px solid #000;padding:4px 8px;text-align:center;width:50px">Nilai</th>
        <th style="border:1px solid #000;padding:4px 8px;text-align:center;width:50px">Predikat</th>
        <th style="border:1px solid #000;padding:4px 8px;text-align:left">Keterangan</th>
      </tr>
    </thead>
    <tbody>
      <?php
      $eskul_rows = [
          ['label'=>'Wajib',   'nama'=>$data_eskul['eskul_wajib']    ?? null, 'nilai'=>$data_eskul['nilai_wajib']    ?? null, 'pred'=>$data_eskul['predikat_wajib']    ?? null, 'desk'=>$data_eskul['deskripsi_wajib']    ?? ''],
          ['label'=>'Pilihan', 'nama'=>$data_eskul['eskul_pilihan']  ?? null, 'nilai'=>$data_eskul['nilai_pilihan']  ?? null, 'pred'=>$data_eskul['predikat_pilihan']  ?? null, 'desk'=>$data_eskul['deskripsi_pilihan']  ?? ''],
          ['label'=>'Tambahan','nama'=>$data_eskul['eskul_tambahan'] ?? null, 'nilai'=>$data_eskul['nilai_tambahan'] ?? null, 'pred'=>$data_eskul['predikat_tambahan'] ?? null, 'desk'=>$data_eskul['deskripsi_tambahan'] ?? ''],
      ];
      $eskul_no = 0;
      foreach ($eskul_rows as $er):
          if (!$er['nama']) continue;
          $eskul_no++;
      ?>
      <tr>
        <td style="border:1px solid #000;padding:4px 8px;text-align:center"><?= $eskul_no ?></td>
        <td style="border:1px solid #000;padding:4px 8px">
          <span style="font-size:8.5pt;color:#666;margin-right:4px">[<?= $er['label'] ?>]</span><?= htmlspecialchars($er['nama']) ?>
        </td>
        <td style="border:1px solid #000;padding:4px 8px;text-align:center;font-weight:700"><?= $er['nilai'] !== null ? number_format((float)$er['nilai'], 0) : '' ?></td>
        <td style="border:1px solid #000;padding:4px 8px;text-align:center;font-weight:700"><?= htmlspecialchars($er['pred'] ?? '') ?></td>
        <td style="border:1px solid #000;padding:4px 8px;font-size:9.5pt"><?= htmlspecialchars($er['desk']) ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if ($eskul_no === 0): ?>
      <tr><td colspan="5" style="border:1px solid #000;padding:8px;text-align:center;color:#aaa;font-style:italic">Tidak ada data ekstrakurikuler</td></tr>
      <?php endif; ?>
    </tbody>
  </table>

  <!-- E. Prestasi -->
  <div style="font-size:11pt;font-weight:700;font-family:'Times New Roman',serif;margin:10px 0 4px;border-left:4px solid #dc2626;padding-left:8px">E. Prestasi</div>
  <table style="width:100%;border-collapse:collapse;font-family:'Times New Roman',serif;font-size:10pt;margin-bottom:10px">
    <thead>
      <tr style="background:#f0f0f0">
        <th style="border:1px solid #000;padding:4px 8px;text-align:center;width:26px">No</th>
        <th style="border:1px solid #000;padding:4px 8px;text-align:left">Prestasi / Penghargaan</th>
        <th style="border:1px solid #000;padding:4px 8px;text-align:left">Keterangan</th>
      </tr>
    </thead>
    <tbody>
      <?php
      $prestasi_no = 0;
      for ($pi = 1; $pi <= 5; $pi++):
          $prest = trim($data_kokurikuler['prestasi_' . $pi] ?? '');
          if (!$prest) continue;
          $prestasi_no++;
      ?>
      <tr>
        <td style="border:1px solid #000;padding:4px 8px;text-align:center"><?= $prestasi_no ?></td>
        <td style="border:1px solid #000;padding:4px 8px"><?= htmlspecialchars($prest) ?></td>
        <td style="border:1px solid #000;padding:4px 8px;font-size:9.5pt"><?= htmlspecialchars($data_kokurikuler['ket_' . $pi] ?? '') ?></td>
      </tr>
      <?php endfor; ?>
      <?php if ($prestasi_no === 0): ?>
      <tr><td colspan="3" style="border:1px solid #000;padding:8px;text-align:center;color:#aaa;font-style:italic">Tidak ada prestasi yang dicatat</td></tr>
      <?php endif; ?>
    </tbody>
  </table>

  <!-- F. Ketidakhadiran -->
  <div style="font-size:11pt;font-weight:700;font-family:'Times New Roman',serif;margin:10px 0 4px;border-left:4px solid #0891b2;padding-left:8px">F. Ketidakhadiran</div>
  <table style="border:1px solid #000;border-collapse:collapse;font-family:'Times New Roman',serif;font-size:10pt;margin-bottom:10px">
    <thead>
      <tr style="background:#f0f0f0">
        <th colspan="6" style="border:1px solid #000;padding:4px 10px;text-align:center">KETIDAKHADIRAN</th>
      </tr>
      <tr>
        <th style="border:1px solid #000;padding:3px 10px;text-align:center;font-size:9pt">Sakit</th>
        <th style="border:1px solid #000;padding:3px 6px;font-size:9pt">Hari</th>
        <th style="border:1px solid #000;padding:3px 10px;text-align:center;font-size:9pt">Izin</th>
        <th style="border:1px solid #000;padding:3px 6px;font-size:9pt">Hari</th>
        <th style="border:1px solid #000;padding:3px 10px;text-align:center;font-size:9pt">Tanpa Keterangan</th>
        <th style="border:1px solid #000;padding:3px 6px;font-size:9pt">Hari</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td style="border:1px solid #000;padding:4px 10px;text-align:center"></td>
        <td style="border:1px solid #000;padding:4px 10px;text-align:center;font-weight:700"><?= (int)($absensi['sakit'] ?? 0) ?></td>
        <td style="border:1px solid #000;padding:4px 10px;text-align:center"></td>
        <td style="border:1px solid #000;padding:4px 10px;text-align:center;font-weight:700"><?= (int)($absensi['izin'] ?? 0) ?></td>
        <td style="border:1px solid #000;padding:4px 10px;text-align:center"></td>
        <td style="border:1px solid #000;padding:4px 10px;text-align:center;font-weight:700"><?= (int)($absensi['alpa'] ?? 0) ?></td>
      </tr>
    </tbody>
  </table>

  <!-- G. Catatan Wali Kelas -->
  <div style="font-size:11pt;font-weight:700;font-family:'Times New Roman',serif;margin:10px 0 4px;border-left:4px solid #f59e0b;padding-left:8px">G. Catatan Wali Kelas</div>
  <table style="width:100%;border:1px solid #000;border-collapse:collapse;font-family:'Times New Roman',serif;font-size:10pt;margin-bottom:10px">
    <tr>
      <td style="border:1px solid #000;padding:8px 10px;min-height:40px;height:50px;text-align:justify;line-height:1.6">
        <?= $catatan_wali ? htmlspecialchars($catatan_wali) : '<em style="color:#aaa">Belum diisi</em>' ?>
      </td>
    </tr>
  </table>

  <!-- H. Tanggapan Orang Tua -->
  <div style="font-size:11pt;font-weight:700;font-family:'Times New Roman',serif;margin:10px 0 4px;border-left:4px solid #64748b;padding-left:8px">H. Tanggapan Orang Tua / Wali</div>
  <table style="width:100%;border:1px solid #000;border-collapse:collapse;font-family:'Times New Roman',serif;font-size:10pt;margin-bottom:14px">
    <tr>
      <td style="border:1px solid #000;padding:8px 10px;height:60px">
        <div style="color:#bbb;font-style:italic;font-size:9pt">( Kolom ini diisi oleh orang tua / wali murid )</div>
      </td>
    </tr>
    <tr>
      <td style="border:1px solid #000;padding:4px 10px;font-size:9pt">
        Tanda tangan orang tua / wali : _______________________
      </td>
    </tr>
  </table>

  <!-- TTD Kepala Sekolah + Wali Kelas -->
  <table style="width:100%;border-collapse:collapse;font-family:'Times New Roman',serif;font-size:10pt;margin-top:10px">
    <tr>
      <td style="width:45%;vertical-align:top;text-align:center">
        <div>Mengetahui,</div>
        <div><?= $is_global ? 'Principal of SMA IHBS' : 'Kepala SMA IHBS' ?></div>
        <div style="height:<?= ($kepsek && !empty($kepsek['tanda_tangan'])) ? 'auto' : '70px' ?>">
          <?php if ($kepsek && !empty($kepsek['tanda_tangan'])): ?>
            <img src="<?= UPLOAD_URL . htmlspecialchars($kepsek['tanda_tangan']) ?>" alt="TTD" style="max-height:70px;max-width:120px">
          <?php endif; ?>
        </div>
        <div style="font-weight:700"><?= htmlspecialchars($kepsek['nama_lengkap'] ?? '') ?></div>
        <?php if (!empty($kepsek['nip'])): ?>
          <div style="font-size:9pt">NIP. <?= htmlspecialchars($kepsek['nip']) ?></div>
        <?php endif; ?>
      </td>
      <td style="width:10%"></td>
      <td style="width:45%;vertical-align:top;text-align:center">
        <div><?= htmlspecialchars($tgl_cetak) ?></div>
        <div><?= $is_global ? 'Homeroom Teacher' : 'Wali Kelas' ?></div>
        <div style="height:<?= ($wali_kelas && !empty($wali_kelas['tanda_tangan'])) ? 'auto' : '70px' ?>">
          <?php if ($wali_kelas && !empty($wali_kelas['tanda_tangan'])): ?>
            <img src="<?= UPLOAD_URL . htmlspecialchars($wali_kelas['tanda_tangan']) ?>" alt="TTD" style="max-height:70px;max-width:120px">
          <?php endif; ?>
        </div>
        <div style="font-weight:700"><?= htmlspecialchars($wali_kelas['nama_lengkap'] ?? '') ?></div>
        <?php if (!empty($wali_kelas['nip'])): ?>
          <div style="font-size:9pt">NIP. <?= htmlspecialchars($wali_kelas['nip']) ?></div>
        <?php endif; ?>
      </td>
    </tr>
  </table>

</div><!-- /raport-page sem3 -->
<?php endif; // halaman 3
