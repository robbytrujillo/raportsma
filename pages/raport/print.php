<?php
/**
 * pages/raport/print.php
 * Halaman cetak raport &mdash; standalone (tanpa layout)
 * Bisa diprint/save as PDF dari browser
 */
require_once __DIR__ . '/../../auth.php';
require_login();

// Auto-create raport_publikasi if not yet migrated
db()->exec("CREATE TABLE IF NOT EXISTS raport_publikasi (id INT AUTO_INCREMENT PRIMARY KEY, kelas_id INT NOT NULL, tahun_ajaran_id INT NOT NULL, jenis_raport ENUM('bulanan','sts','semester') NOT NULL, bulan TINYINT DEFAULT NULL, is_published TINYINT(1) NOT NULL DEFAULT 0, published_by INT DEFAULT NULL, published_at DATETIME DEFAULT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, UNIQUE KEY uk_pub (kelas_id, tahun_ajaran_id, jenis_raport, bulan), FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE, FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id) ON DELETE CASCADE, FOREIGN KEY (published_by) REFERENCES users(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$user_ses  = current_user();
$role      = $user_ses['role'];
$siswa_uid   = (int)($_GET['siswa'] ?? 0);
$ta_id       = (int)($_GET['ta'] ?? 0);
$jenis       = $_GET['jenis'] ?? 'semester';
$bulan       = (int)($_GET['bulan'] ?? 0);
// Tanggal cetak: dari ?tgl= (format Y-m-d), fallback ke hari ini
$tgl_raw     = $_GET['tgl'] ?? '';
$tgl_override = ($tgl_raw && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_raw))
    ? $tgl_raw : date('Y-m-d');
// Ukuran kertas: a4 (default) atau f4
$ukuran = in_array($_GET['ukuran'] ?? '', ['a4','f4']) ? $_GET['ukuran'] : 'a4';
// Mode embed: disematkan sebagai iframe di halaman preview (tanpa toolbar)
$embed  = !empty($_GET['embed']);
$paper  = $ukuran === 'f4'
    ? ['w'=>'215mm','h'=>'330mm','pad_v'=>'12mm','pad_h'=>'18mm','size_css'=>'215mm 330mm']
    : ['w'=>'210mm','h'=>'297mm','pad_v'=>'10mm','pad_h'=>'15mm','size_css'=>'A4'];

// Siswa hanya bisa cetak raport sendiri
if ($role === 'siswa' && $siswa_uid !== (int)$user_ses['id']) {
    http_response_code(403); echo 'Akses ditolak.'; exit;
}

require_once __DIR__ . '/raport_data.php';

if (!$siswa) {
    http_response_code(404); echo 'Siswa tidak ditemukan.'; exit;
}

// Kepala sekolah hanya bisa cetak raport siswa dari unitnya
if ($role === 'kepala_sekolah') {
    $_unit_f_p = get_user_unit_filter($user_ses);
    if (!empty($_unit_f_p['units'])) {
        $kelas_unit_siswa = db_row('SELECT unit FROM kelas WHERE id = :id', [':id' => $siswa['kelas_id'] ?? 0])['unit'] ?? 'campuran';
        if (!in_array($kelas_unit_siswa, $_unit_f_p['units'])) {
            http_response_code(403); echo 'Akses ditolak: siswa tidak berada di unit Anda.'; exit;
        }
    }
}

// Gate: siswa hanya bisa cetak jika raport sudah dipublikasi
if ($role === 'siswa') {
    $pub_bulan_p = (in_array($jenis,['bulanan','sts','term']) && $bulan) ? $bulan : null;
    $pub_chk = db_row(
        'SELECT is_published FROM raport_publikasi
         WHERE kelas_id=:k AND tahun_ajaran_id=:t AND jenis_raport=:j
           AND (bulan=:b OR (bulan IS NULL AND :b2 IS NULL))',
        [':k'=>$siswa['kelas_id'],':t'=>$ta_id,':j'=>$jenis,':b'=>$pub_bulan_p,':b2'=>$pub_bulan_p]
    );
    if (!$pub_chk || !(int)$pub_chk['is_published']) {
        http_response_code(403);
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Rapor Belum Dirilis</title>
        <style>body{font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;background:#f3f4f6}
        .box{background:#fff;border-radius:16px;padding:40px 32px;text-align:center;max-width:420px;box-shadow:0 4px 24px rgba(0,0,0,.1)}
        h2{margin:12px 0 8px;color:#1f2937}p{color:#6b7280;margin-bottom:20px}
        a{display:inline-block;padding:8px 20px;background:#f97316;color:#fff;border-radius:8px;text-decoration:none}</style></head>
        <body><div class="box">
        <svg width="56" height="56" fill="none" stroke="#f97316" stroke-width="1.5" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        <h2>Rapor Belum Dirilis</h2>
        <p>Rapor ini sedang dalam proses penerbitan oleh sekolah. Silakan cek kembali nanti.</p>
        <a href="javascript:history.back()">&larr; Kembali</a>
        </div></body></html>';
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapor &mdash; <?= htmlspecialchars($siswa['nama_lengkap']) ?></title>
    <!-- Favicon -->
    <?php if (!empty($sekolah_l['logo'])): ?>
    <link rel="icon" type="image/png" href="<?= UPLOAD_URL . e($sekolah_l['logo']) ?>">
    <link rel="shortcut icon" href="<?= UPLOAD_URL . e($sekolah_l['logo']) ?>">
    <?php else: ?>
    <!-- <link rel="icon" type="image/svg+xml"
        href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'><rect width='24' height='24' rx='5' fill='%23f97316'/><path d='M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z' fill='none' stroke='white' stroke-width='2'/></svg>"> -->
    <link rel="icon" type="image/png" href="../uploads/logos/logo_1792811174.png">
    <?php endif; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/style.css?v=<?= filemtime(__DIR__.'/../../style.css') ?>">
    <style>
    /* ── Dimensi kertas (px pada 96dpi) ── */
    <?php // Konversi mm ke px (96dpi: 1mm = 3.7795px)
    $mm2px=3.7795;
    $pw_px=round((float)$paper['w'] * $mm2px); // lebar kertas px
    $ph_px=round((float)$paper['h'] * $mm2px); // tinggi kertas px

    ?> :root {
        --paper-w-px: <?=$pw_px ?>px;
        --paper-h-px: <?=$ph_px ?>px;
        --paper-w: <?=$paper['w'] ?>;
        --paper-h: <?=$paper['h'] ?>;
        --paper-pad-v: <?=$paper['pad_v'] ?>;
        --paper-pad-h: <?=$paper['pad_h'] ?>;
    }

    body {
        background: #f3f4f6;
        margin: 0;
        padding-top: <?=$embed ? '0': '60px'?>;
    }

    <?php if ($embed): ?>

    /* Embed mode: clean white background, no gap */
    body {
        background: #fff;
    }

    .raport-page {
        margin: 0 !important;
        box-shadow: none !important;
    }

    <?php endif;

    ?>.print-toolbar {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        z-index: 999;
        background: #f97316;
        color: #fff;
        padding: 6px 16px;
        display: flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, .2);
        font-family: 'Poppins', sans-serif;
    }

    .print-toolbar-title {
        font-weight: 700;
        font-size: .95rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        flex: 1;
        min-width: 0;
    }

    .print-toolbar-actions {
        display: flex;
        gap: 6px;
        align-items: center;
        flex-shrink: 0;
    }

    .print-toolbar button,
    .print-toolbar a {
        background: rgba(255, 255, 255, .2);
        border: 1px solid rgba(255, 255, 255, .5);
        color: #fff;
        padding: 6px 14px;
        border-radius: 20px;
        cursor: pointer;
        font-size: .82rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        white-space: nowrap;
    }

    .print-toolbar button:hover,
    .print-toolbar a:hover {
        background: rgba(255, 255, 255, .35);
    }

    /* Teks label cetak — disembunyikan di layar sempit */
    .print-btn-label {
        display: inline;
    }

    /* ── Mobile ≤ 640px: semua muat dalam 1 baris ── */
    @media (max-width: 640px) {
        body {
            padding-top: 54px;
        }

        .print-toolbar {
            padding: 5px 8px;
            gap: 5px;
        }

        .print-toolbar-title {
            font-size: .8rem;
        }

        .print-toolbar button,
        .print-toolbar a {
            padding: 5px 9px;
            font-size: .75rem;
            gap: 4px;
        }

        /* Sembunyikan teks "Cetak / PDF", tampilkan ikon saja */
        .print-btn-label {
            display: none;
        }

        /* Sembunyikan teks "Kembali", tampilkan ikon saja */
        .back-btn-label {
            display: none;
        }

        /* Input tanggal lebih sempit */
        #tglCetak {
            max-width: 118px;
            padding: 3px 5px;
        }
    }

    .btn-paper-active {
        background: rgba(255, 255, 255, .9) !important;
        color: #f97316 !important;
        font-weight: 700 !important;
    }

    /* ── Preview: raport ditampilkan sesuai lebar kertas ── */
    .raport-page {
        width: var(--paper-w);
        /* No min-height — prevents blank extra page when printing */
        padding: var(--paper-pad-v) var(--paper-pad-h);
        background: #fff;
        margin: 20px auto;
        box-shadow: 0 4px 24px rgba(0, 0, 0, .12);
        box-sizing: border-box;
    }

    /* ── Mobile scale-to-fit outer wrapper ── */
    .print-scale-outer {
        overflow: hidden;
        width: 100%;
        max-width: 100vw;
    }

    .print-scale-wrap {
        transform-origin: top left;
        transform: scale(var(--print-preview-scale, 1));
    }

    /* Pastikan body tidak overflow horizontal di mobile */
    body {
        overflow-x: hidden;
        max-width: 100vw;
    }

    /* ── Semester: tiap sub-halaman cetak baru ── */
    .raport-page-sem {
        page-break-after: always;
        break-after: page;
        margin-bottom: 20px;
    }
    .raport-page-sem:last-child {
        page-break-after: avoid;
        break-after: avoid;
    }

    /* ── Print: ukuran halaman fisik ── */
    @media print {
        .raport-page-sem {
            page-break-after: always;
            break-after: page;
        }
        .raport-page-sem:last-child {
            page-break-after: avoid;
            break-after: avoid;
        }

        @page {
            size: <?=$paper['size_css'] ?>;
            margin: 0;
        }
    }
    </style>
</head>

<body data-paper="<?= $ukuran ?>">

    <!-- Toolbar (hilang saat print atau embed) -->
    <?php if (!$embed): ?>
    <div class="print-toolbar no-print">
        <div class="print-toolbar-title">
            Rapor &mdash; <?= htmlspecialchars($siswa['nama_lengkap']) ?> | <?= htmlspecialchars($ta['nama']??'') ?>
        </div>
        <div class="print-toolbar-actions">

            <?php if ($jenis === 'term'):
                $sub_page_now = $_GET['sub_page'] ?? 'all';
            ?>
            <!-- Sub-halaman term (Global class) -->
            <div style="display:flex;align-items:center;gap:3px;background:rgba(0,0,0,.15);border-radius:20px;padding:3px;flex-shrink:0">
                <button onclick="setSubPage('all')" class="<?= $sub_page_now==='all' ? 'btn-paper-active' : '' ?>"
                    style="border-radius:20px;padding:4px 10px;border:none" title="All pages">All</button>
                <button onclick="setSubPage('1')" class="<?= $sub_page_now==='1' ? 'btn-paper-active' : '' ?>"
                    style="border-radius:20px;padding:4px 10px;border:none" title="Page 1 — Subjects & Wasathiyah">Subjects</button>
                <button onclick="setSubPage('2')" class="<?= $sub_page_now==='2' ? 'btn-paper-active' : '' ?>"
                    style="border-radius:20px;padding:4px 10px;border:none" title="Page 2 — Conduct & Descriptions">Conduct</button>
                <button onclick="setSubPage('3')" class="<?= $sub_page_now==='3' ? 'btn-paper-active' : '' ?>"
                    style="border-radius:20px;padding:4px 10px;border:none" title="Page 3 — Comments & Signatures">Closing</button>
            </div>
            <?php elseif ($jenis === 'semester'):
                $sub_page_now     = $_GET['sub_page'] ?? 'all';
                $is_diniyah_print = stripos($siswa['nama_kelas'] ?? '', 'diniyah') !== false;
            ?>
            <!-- Sub-halaman semester -->
            <div style="display:flex;align-items:center;gap:3px;background:rgba(0,0,0,.15);border-radius:20px;padding:3px;flex-shrink:0">
                <button onclick="setSubPage('all')" class="<?= $sub_page_now==='all' ? 'btn-paper-active' : '' ?>"
                    style="border-radius:20px;padding:4px 10px;border:none" title="Cetak semua halaman">Semua</button>
                <button onclick="setSubPage('1')" class="<?= $sub_page_now==='1' ? 'btn-paper-active' : '' ?>"
                    style="border-radius:20px;padding:4px 10px;border:none" title="Halaman 1 — Afektif">Afektif</button>
                <button onclick="setSubPage('2a')" class="<?= $sub_page_now==='2a' ? 'btn-paper-active' : '' ?>"
                    style="border-radius:20px;padding:4px 10px;border:none" title="Halaman 2a — Akademik">Akademik</button>
                <?php if ($is_diniyah_print): ?>
                <button onclick="setSubPage('2b')" class="<?= $sub_page_now==='2b' ? 'btn-paper-active' : '' ?>"
                    style="border-radius:20px;padding:4px 10px;border:none" title="Halaman 2b — Diniyah">Diniyah</button>
                <?php endif; ?>
                <button onclick="setSubPage('3')" class="<?= $sub_page_now==='3' ? 'btn-paper-active' : '' ?>"
                    style="border-radius:20px;padding:4px 10px;border:none" title="Halaman 3 — Kegiatan">Kegiatan</button>
            </div>
            <?php endif; ?>

            <!-- Pilih ukuran kertas -->
            <div style="display:flex;align-items:center;gap:3px;background:rgba(0,0,0,.15);
                    border-radius:20px;padding:3px;flex-shrink:0">
                <button onclick="setUkuran('a4')" class="<?= $ukuran==='a4' ? 'btn-paper-active' : '' ?>"
                    style="border-radius:20px;padding:4px 10px;border:none" title="Kertas A4 — 210×297 mm">A4</button>
                <button onclick="setUkuran('f4')" class="<?= $ukuran==='f4' ? 'btn-paper-active' : '' ?>"
                    style="border-radius:20px;padding:4px 10px;border:none" title="Kertas F4 — 215×330 mm">F4</button>
            </div>

            <!-- Date picker tanggal cetak -->
            <label style="display:flex;align-items:center;gap:4px;font-size:.8rem;font-weight:600;flex-shrink:0">
                <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <rect x="3" y="4" width="18" height="18" rx="2" />
                    <line x1="16" y1="2" x2="16" y2="6" />
                    <line x1="8" y1="2" x2="8" y2="6" />
                    <line x1="3" y1="10" x2="21" y2="10" />
                </svg>
                <span class="print-btn-label">Tgl:</span>
                <input type="date" id="tglCetak" value="<?= htmlspecialchars($tgl_override) ?>" style="background:rgba(255,255,255,.2);border:1px solid rgba(255,255,255,.5);
                   color:#fff;padding:3px 7px;border-radius:20px;font-size:.8rem;cursor:pointer"
                    onchange="applyTglCetak(this.value)">
            </label>

            <!-- Kembali -->
            <a href="<?= page_url('raport', ['ta'=>$ta_id,'jenis'=>$jenis,'bulan'=>$bulan]) ?>"
                onclick="if(window.opener||history.length<=1){window.close();return false;}" style="flex-shrink:0">
                &larr; <span class="back-btn-label">Kembali</span>
            </a>

            <!-- Cetak -->
            <button onclick="window.print()"
                style="background:rgba(255,255,255,.9);color:#f97316;font-weight:700;flex-shrink:0"
                title="Cetak / Simpan PDF">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <polyline points="6 9 6 2 18 2 18 9" />
                    <path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2" />
                    <rect x="6" y="14" width="12" height="8" />
                </svg>
                <span class="print-btn-label">Cetak / PDF</span>
            </button>
        </div>
    </div>
    <?php endif; // !$embed ?>
    <script>
    function applyTglCetak(val) {
        const url = new URL(window.location.href);
        url.searchParams.set('tgl', val);
        window.location.href = url.toString();
    }

    function setUkuran(u) {
        const url = new URL(window.location.href);
        url.searchParams.set('ukuran', u);
        window.location.href = url.toString();
    }

    function setSubPage(sp) {
        const url = new URL(window.location.href);
        if (sp === 'all') {
            url.searchParams.delete('sub_page');
        } else {
            url.searchParams.set('sub_page', sp);
        }
        window.location.href = url.toString();
    }
    </script>

    <!-- Konten Rapor — scale-to-fit wrapper for mobile preview -->
    <div class="print-scale-outer" id="printScaleOuter">
        <div class="print-scale-wrap" id="printScaleWrap">
            <?php if ($jenis === 'term'): ?>
            <?php include __DIR__ . '/raport_template_term.php'; ?>
            <?php elseif ($jenis === 'semester'): ?>
            <?php include __DIR__ . '/raport_template_semester.php'; ?>
            <?php else: ?>
            <?php include __DIR__ . '/raport_template.php'; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
    (function() {
        var outer, page;

        function scalePrintPreview() {
            outer = document.getElementById('printScaleOuter');
            var wrap = document.getElementById('printScaleWrap');
            page = outer && outer.querySelector('.raport-page');
            if (!outer || !wrap || !page) return;

            // Reset all pages so we measure their true natural size
            outer.querySelectorAll('.raport-page').forEach(function(p) {
                p.style.zoom = '';
                p.style.transform = '';
                p.style.transformOrigin = '';
            });
            wrap.style.transform = '';
            wrap.style.transformOrigin = '';
            outer.style.height = '';

            // Use window.innerWidth as available width (not outer which may be stretched)
            var pageW  = page.getBoundingClientRect().width;
            var availW = Math.min(window.innerWidth, document.documentElement.clientWidth);

            if (!pageW || availW <= 0) return;
            if (availW >= pageW) return; // wide enough, no scaling needed

            var scale = availW / pageW;

            // Scale the wrap container (affects all pages at once)
            if ('zoom' in wrap.style) {
                wrap.style.zoom = scale;
            } else {
                wrap.style.transformOrigin = 'top left';
                wrap.style.transform = 'scale(' + scale + ')';
                // Set outer height to collapsed height so page doesn't have blank gap
                var wrapH = wrap.getBoundingClientRect().height;
                outer.style.height = Math.ceil(wrapH * scale) + 'px';
            }
        }

        // ── Sebelum print: hapus zoom/transform agar browser tidak salah hitung halaman
        function resetForPrint() {
            var el   = document.getElementById('printScaleOuter');
            var wrap = document.getElementById('printScaleWrap');
            if (!el) return;
            // Reset wrap
            if (wrap) {
                wrap.style.zoom = '';
                wrap.style.transform = '';
                wrap.style.transformOrigin = '';
            }
            // Reset all individual pages
            el.querySelectorAll('.raport-page').forEach(function(pg) {
                pg.style.zoom = '';
                pg.style.transform = '';
                pg.style.transformOrigin = '';
                pg.style.width = '';
            });
            el.style.height = '';
            el.style.overflow = '';
        }

        // ── Setelah print: kembalikan tampilan mobile
        function restoreAfterPrint() {
            scalePrintPreview();
        }

        window.addEventListener('beforeprint', resetForPrint);
        window.addEventListener('afterprint', restoreAfterPrint);
        // matchMedia fallback untuk browser yang tidak support beforeprint
        if (window.matchMedia) {
            var mql = window.matchMedia('print');
            mql.addEventListener('change', function(e) {
                if (e.matches) resetForPrint();
                else restoreAfterPrint();
            });
        }

        window.addEventListener('load', scalePrintPreview);
        window.addEventListener('resize', scalePrintPreview);
        if (document.readyState === 'complete') {
            scalePrintPreview();
        }
    })();
    </script>

    <?php if ($embed): ?>
    <script>
    // In embed mode: notify parent of document height so iframe auto-sizes
    function notifyHeight() {
        var h = document.body.scrollHeight;
        if (window.parent && window.parent !== window) {
            window.parent.postMessage({
                type: 'raport-iframe-height',
                height: h
            }, '*');
        }
    }
    window.addEventListener('load', notifyHeight);
    window.addEventListener('resize', notifyHeight);
    // Also notify after a short delay in case fonts shift layout
    window.addEventListener('load', function() {
        setTimeout(notifyHeight, 500);
    });
    </script>
    <?php endif; ?>

</body>

</html>