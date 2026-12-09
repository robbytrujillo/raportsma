<?php
/**
 * pages/kokurikuler/bulk.php
 * Input nilai Kokurikuler — wali kelas
 * Tab 1: Nilai Komponen (kewargaan, argumentasi, tanggung jawab, menulis)
 * Tab 2: Prestasi (1-5, boleh kosong) + Catatan Wali + Sikap
 * Export/Import Excel per tab
 */
require_once __DIR__ . '/../../auth.php';
require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../excel.php';

require_role(['super_admin','admin','wali_kelas']);

$user     = current_user();
$role     = $user['role'];

$ta_aktif = db_row('SELECT * FROM tahun_ajaran WHERE is_aktif = 1 LIMIT 1');
$ta_list  = db_query('SELECT * FROM tahun_ajaran ORDER BY id DESC');

$_unit_f   = get_user_unit_filter($user);
$_unit_sql = $_unit_f['sql'];

$ta_id    = (int)($_GET['ta']    ?? ($ta_aktif['id'] ?? 0));
$kelas_id = (int)($_GET['kelas'] ?? 0);
$aktif_tab = in_array($_GET['tab'] ?? '', ['prestasi']) ? 'prestasi' : 'komponen';

// ── Helpers ──────────────────────────────────────────────────────
function kok_predikat(float $na, array $sekolah): string {
    $ka = (float)($sekolah['kriteria_a_min'] ?? 92);
    $kb = (float)($sekolah['kriteria_b_min'] ?? 83);
    $kc = (float)($sekolah['kriteria_c_min'] ?? 76);
    if ($na >= $ka) return 'sangat baik';
    if ($na >= $kb) return 'baik';
    if ($na >= $kc) return 'cukup';
    return 'kurang';
}

$sekolah_cfg = sekolah_info();
$komponen_kok = [
    'kewargaan'      => 'Kewargaan Nasional',
    'argumentasi'    => 'Penyampaian Argumentasi',
    'tanggung_jawab' => 'Bertanggung Jawab',
    'menulis'        => 'Menulis',
];
$predikat_opts = ['SANGAT BAIK','BAIK','CUKUP','KURANG'];

// ── EXPORT EXCEL: Tab Komponen ────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'komponen' && $kelas_id && $ta_id) {
    $kelas_e  = db_row('SELECT * FROM kelas WHERE id=:id',[':id'=>$kelas_id]);
    $ta_e     = db_row('SELECT * FROM tahun_ajaran WHERE id=:id',[':id'=>$ta_id]);
    $siswa_e  = db_query(
        "SELECT u.id,u.nama_lengkap,s.nis FROM users u INNER JOIN siswa s ON s.user_id=u.id
         WHERE s.kelas_id=:kid ORDER BY u.nama_lengkap", [':kid'=>$kelas_id]
    );
    $existing_e = [];
    foreach (db_query("SELECT * FROM kokurikuler_mapel WHERE kelas_id=:kid AND tahun_ajaran_id=:ta",[':kid'=>$kelas_id,':ta'=>$ta_id]) as $r)
        $existing_e[$r['siswa_user_id']] = $r;

    $cols = [
        ['header'=>'No',       'field'=>'no',   'width'=>5,  'required'=>false,'type'=>'number','format'=>'0'],
        ['header'=>'NIS',      'field'=>'nis',  'width'=>16, 'required'=>true, 'type'=>'text',  'format'=>'@'],
        ['header'=>'Nama Murid','field'=>'nama','width'=>30, 'required'=>false,'type'=>'text',  'format'=>'@'],
        ['header'=>'Kewargaan Nasional',      'field'=>'kewargaan',      'width'=>18,'required'=>false,'type'=>'number','format'=>'0.00'],
        ['header'=>'Penyampaian Argumentasi', 'field'=>'argumentasi',    'width'=>22,'required'=>false,'type'=>'number','format'=>'0.00'],
        ['header'=>'Bertanggung Jawab',       'field'=>'tanggung_jawab', 'width'=>18,'required'=>false,'type'=>'number','format'=>'0.00'],
        ['header'=>'Menulis',                 'field'=>'menulis',        'width'=>14,'required'=>false,'type'=>'number','format'=>'0.00'],
        ['header'=>'Nilai Akhir','field'=>'nilai_akhir','width'=>12,'required'=>false,'type'=>'number','format'=>'0.00'],
        ['header'=>'Predikat',  'field'=>'predikat',    'width'=>14,'required'=>false,'type'=>'text',  'format'=>'@'],
    ];
    $rows_e = [];
    foreach ($siswa_e as $i => $s) {
        $ex = $existing_e[$s['id']] ?? null;
        $rows_e[] = [
            $i+1, $s['nis'], $s['nama_lengkap'],
            $ex['kewargaan'] ?? '', $ex['argumentasi'] ?? '',
            $ex['tanggung_jawab'] ?? '', $ex['menulis'] ?? '',
            $ex['nilai_akhir'] ?? '', $ex['predikat'] ?? '',
        ];
    }
    $fn = 'kokurikuler_komponen_'.preg_replace('/[^a-z0-9]/i','_',$kelas_e['nama_kelas']).'_'.date('Ymd').'.xlsx';
    xlsx_template($fn, [
        'title'     => 'Nilai Komponen Kokurikuler',
        'info_rows' => [['Kelas',$kelas_e['nama_kelas']],['Tahun Ajaran',$ta_e['nama'].' Sem.'.$ta_e['semester']]],
        'columns'   => $cols,
        'examples'  => $rows_e,
        'note'      => 'Isi kolom Kewargaan-Menulis (0-100). Nilai Akhir & Predikat otomatis saat import.',
    ]);
    exit;
}

// ── EXPORT EXCEL: Tab Prestasi ────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'prestasi' && $kelas_id && $ta_id) {
    $kelas_e  = db_row('SELECT * FROM kelas WHERE id=:id',[':id'=>$kelas_id]);
    $ta_e     = db_row('SELECT * FROM tahun_ajaran WHERE id=:id',[':id'=>$ta_id]);
    $siswa_e  = db_query(
        "SELECT u.id,u.nama_lengkap,s.nis FROM users u INNER JOIN siswa s ON s.user_id=u.id
         WHERE s.kelas_id=:kid ORDER BY u.nama_lengkap", [':kid'=>$kelas_id]
    );
    $existing_e = [];
    foreach (db_query("SELECT * FROM kokurikuler WHERE kelas_id=:kid AND tahun_ajaran_id=:ta",[':kid'=>$kelas_id,':ta'=>$ta_id]) as $r)
        $existing_e[$r['siswa_user_id']] = $r;

    $cols = [
        ['header'=>'No',  'field'=>'no',  'width'=>5, 'required'=>false,'type'=>'number','format'=>'0'],
        ['header'=>'NIS', 'field'=>'nis', 'width'=>16,'required'=>true, 'type'=>'text',  'format'=>'@'],
        ['header'=>'Nama Murid','field'=>'nama','width'=>30,'required'=>false,'type'=>'text','format'=>'@'],
        ['header'=>'Prestasi 1','field'=>'p1','width'=>22,'required'=>false,'type'=>'text','format'=>'@'],
        ['header'=>'Keterangan 1','field'=>'k1','width'=>28,'required'=>false,'type'=>'text','format'=>'@'],
        ['header'=>'Prestasi 2','field'=>'p2','width'=>22,'required'=>false,'type'=>'text','format'=>'@'],
        ['header'=>'Keterangan 2','field'=>'k2','width'=>28,'required'=>false,'type'=>'text','format'=>'@'],
        ['header'=>'Prestasi 3','field'=>'p3','width'=>22,'required'=>false,'type'=>'text','format'=>'@'],
        ['header'=>'Keterangan 3','field'=>'k3','width'=>28,'required'=>false,'type'=>'text','format'=>'@'],
        ['header'=>'Prestasi 4','field'=>'p4','width'=>22,'required'=>false,'type'=>'text','format'=>'@'],
        ['header'=>'Keterangan 4','field'=>'k4','width'=>28,'required'=>false,'type'=>'text','format'=>'@'],
        ['header'=>'Prestasi 5','field'=>'p5','width'=>22,'required'=>false,'type'=>'text','format'=>'@'],
        ['header'=>'Keterangan 5','field'=>'k5','width'=>28,'required'=>false,'type'=>'text','format'=>'@'],
        ['header'=>'Catatan Wali','field'=>'catatan_wali','width'=>36,'required'=>false,'type'=>'text','format'=>'@'],
        ['header'=>'Catatan Kokurikuler','field'=>'catatan_kokurikuler','width'=>40,'required'=>false,'type'=>'text','format'=>'@'],
        ['header'=>'Sikap Spiritual','field'=>'spiritual','width'=>16,'required'=>false,'type'=>'dropdown',
         'dropdown'=>['SANGAT BAIK','BAIK','CUKUP','KURANG']],
        ['header'=>'Sikap Sosial','field'=>'sosial','width'=>16,'required'=>false,'type'=>'dropdown',
         'dropdown'=>['SANGAT BAIK','BAIK','CUKUP','KURANG']],
    ];
    $rows_e = [];
    foreach ($siswa_e as $i => $s) {
        $ex = $existing_e[$s['id']] ?? null;
        $rows_e[] = [
            $i+1, $s['nis'], $s['nama_lengkap'],
            $ex['prestasi_1']??'', $ex['ket_1']??'',
            $ex['prestasi_2']??'', $ex['ket_2']??'',
            $ex['prestasi_3']??'', $ex['ket_3']??'',
            $ex['prestasi_4']??'', $ex['ket_4']??'',
            $ex['prestasi_5']??'', $ex['ket_5']??'',
            $ex['catatan_wali']??'', $ex['catatan_kokurikuler']??'',
            $ex['sikap_spiritual']??'', $ex['sikap_sosial']??'',
        ];
    }
    $fn = 'kokurikuler_prestasi_'.preg_replace('/[^a-z0-9]/i','_',$kelas_e['nama_kelas']).'_'.date('Ymd').'.xlsx';
    xlsx_template($fn, [
        'title'     => 'Prestasi & Catatan Wali Kokurikuler',
        'info_rows' => [['Kelas',$kelas_e['nama_kelas']],['Tahun Ajaran',$ta_e['nama'].' Sem.'.$ta_e['semester']]],
        'columns'   => $cols,
        'examples'  => $rows_e,
        'note'      => 'Isi kolom yang diperlukan saja. Prestasi 1-5 boleh dikosongkan. Catatan Kokurikuler = narasi kegiatan kokurikuler.',
    ]);
    exit;
}

// ── POST: simpan deskripsi sikap dari halaman kokurikuler ─────────────────
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='simpan_desk_sikap_kok') {
    if (!verify_csrf()) { flash('error','Token tidak valid.'); header('Location: /kokurikuler.bulk?ta='.$ta_id.'&kelas='.$kelas_id.'&tab=prestasi'); exit; }
    $desk = ['spiritual'=>[],'sosial'=>[]];
    foreach (['SANGAT BAIK','BAIK','CUKUP','KURANG'] as $pred) {
        $k = strtolower(str_replace(' ','_',$pred));
        $desk['spiritual'][$pred] = trim($_POST['sp_'.$k] ?? '');
        $desk['sosial'][$pred]    = trim($_POST['so_'.$k] ?? '');
    }
    $aktif = isset($_POST['deskripsi_sikap_aktif']) ? 1 : 0;
    $exists = db_row('SELECT id FROM sekolah_info LIMIT 1');
    if ($exists) {
        db_execute('UPDATE sekolah_info SET deskripsi_sikap=:ds, deskripsi_sikap_aktif=:ak WHERE id=:id',
            [':ds'=>json_encode($desk,JSON_UNESCAPED_UNICODE),':ak'=>$aktif,':id'=>$exists['id']]);
    } else {
        db_execute('INSERT INTO sekolah_info (deskripsi_sikap,deskripsi_sikap_aktif) VALUES (:ds,:ak)',
            [':ds'=>json_encode($desk,JSON_UNESCAPED_UNICODE),':ak'=>$aktif]);
    }
    // Bust sekolah_info cache
    flash('success','Deskripsi sikap berhasil disimpan.');
    $p_ta = (int)($_POST['tahun_ajaran_id']??$ta_id);
    $p_kelas = (int)($_POST['kelas_id']??$kelas_id);
    header('Location: /kokurikuler.bulk?ta='.$p_ta.'&kelas='.$p_kelas.'&tab=prestasi#desk-sikap'); exit;
}

// ── IMPORT EXCEL: Tab Komponen ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='import_komponen') {
    if (!verify_csrf()) { flash('error','Token tidak valid.'); header('Location: /kokurikuler.bulk?ta='.$ta_id.'&kelas='.$kelas_id.'&tab=komponen'); exit; }
    $p_ta    = (int)($_POST['tahun_ajaran_id']??0);
    $p_kelas = (int)($_POST['kelas_id']??0);
    $file = $_FILES['file_import'] ?? null;
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) { flash('error','File tidak valid.'); header('Location: /kokurikuler.bulk?ta='.$p_ta.'&kelas='.$p_kelas.'&tab=komponen'); exit; }
    try { $rows = excel_parse($file, 4); } catch (\Throwable $e) {
        flash('error','Gagal membaca file Excel: '.$e->getMessage());
        header('Location: /kokurikuler.bulk?ta='.$p_ta.'&kelas='.$p_kelas.'&tab=komponen'); exit;
    }
    if (!empty($rows['error'])) { flash('error', $rows['error']); header('Location: /kokurikuler.bulk?ta='.$p_ta.'&kelas='.$p_kelas.'&tab=komponen'); exit; }
    if (isset($rows['rows'])) $rows = $rows['rows'];
    $saved = $skipped = 0;
    foreach ($rows as $row) {
        $nis = ltrim(trim($row[1] ?? ''), "'");
        if (!$nis) continue;
        $siswa = db_row("SELECT u.id FROM users u INNER JOIN siswa s ON s.user_id=u.id WHERE s.nis=:nis AND s.kelas_id=:kid",[':nis'=>$nis,':kid'=>$p_kelas]);
        if (!$siswa) { $skipped++; continue; }
        $sid = (int)$siswa['id'];
        $kew  = $row[3]!=='' ? (float)$row[3] : null;
        $arg  = $row[4]!=='' ? (float)$row[4] : null;
        $tj   = $row[5]!=='' ? (float)$row[5] : null;
        $men  = $row[6]!=='' ? (float)$row[6] : null;
        $komp = array_filter([$kew,$arg,$tj,$men], fn($v)=>$v!==null);
        $na   = count($komp)>0 ? round(array_sum($komp)/count($komp),2) : null;
        $pred = $na!==null ? kok_predikat($na,$sekolah_cfg) : null;
        try {
            db_execute(
                "INSERT INTO kokurikuler_mapel (siswa_user_id,kelas_id,tahun_ajaran_id,kewargaan,argumentasi,tanggung_jawab,menulis,nilai_akhir,predikat,updated_by)
                 VALUES (:sid,:kid,:ta,:kew,:arg,:tj,:men,:na,:pred,:uid)
                 ON DUPLICATE KEY UPDATE kewargaan=VALUES(kewargaan),argumentasi=VALUES(argumentasi),
                 tanggung_jawab=VALUES(tanggung_jawab),menulis=VALUES(menulis),
                 nilai_akhir=VALUES(nilai_akhir),predikat=VALUES(predikat),updated_by=VALUES(updated_by)",
                [':sid'=>$sid,':kid'=>$p_kelas,':ta'=>$p_ta,':kew'=>$kew,':arg'=>$arg,
                 ':tj'=>$tj,':men'=>$men,':na'=>$na,':pred'=>$pred,':uid'=>$user['id']]
            );
            $saved++;
        } catch (\Throwable $e) { $skipped++; error_log('import_komponen row error: '.$e->getMessage()); }
    }
    flash('success',"Import komponen: $saved murid diperbarui".($skipped?" ($skipped gagal/tidak ditemukan)":'').'.');
    header('Location: /kokurikuler.bulk?ta='.$p_ta.'&kelas='.$p_kelas.'&tab=komponen'); exit;
}

// ── IMPORT EXCEL: Tab Prestasi ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='import_prestasi') {
    if (!verify_csrf()) { flash('error','Token tidak valid.'); header('Location: /kokurikuler.bulk?ta='.$ta_id.'&kelas='.$kelas_id.'&tab=prestasi'); exit; }
    $p_ta    = (int)($_POST['tahun_ajaran_id']??0);
    $p_kelas = (int)($_POST['kelas_id']??0);
    $file = $_FILES['file_import'] ?? null;
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) { flash('error','File tidak valid.'); header('Location: /kokurikuler.bulk?ta='.$p_ta.'&kelas='.$p_kelas.'&tab=prestasi'); exit; }
    try { $rows = excel_parse($file, 4); } catch (\Throwable $e) {
        flash('error','Gagal membaca file Excel: '.$e->getMessage());
        header('Location: /kokurikuler.bulk?ta='.$p_ta.'&kelas='.$p_kelas.'&tab=prestasi'); exit;
    }
    if (!empty($rows['error'])) { flash('error', $rows['error']); header('Location: /kokurikuler.bulk?ta='.$p_ta.'&kelas='.$p_kelas.'&tab=prestasi'); exit; }
    if (isset($rows['rows'])) $rows = $rows['rows'];
    $saved = $skipped = 0;
    foreach ($rows as $row) {
        $nis = ltrim(trim($row[1] ?? ''), "'");
        if (!$nis) continue;
        $siswa = db_row("SELECT u.id FROM users u INNER JOIN siswa s ON s.user_id=u.id WHERE s.nis=:nis AND s.kelas_id=:kid",[':nis'=>$nis,':kid'=>$p_kelas]);
        if (!$siswa) { $skipped++; continue; }
        $sid = (int)$siswa['id'];
        $cw  = trim($row[13]??'');
        $ckk = trim($row[14]??'');
        $ss  = trim($row[15]??''); $so = trim($row[16]??'');
        if (!in_array($ss,$predikat_opts)) $ss = null;
        if (!in_array($so,$predikat_opts)) $so = null;
        try {
            db_execute(
                "INSERT INTO kokurikuler (siswa_user_id,kelas_id,tahun_ajaran_id,
                 prestasi_1,ket_1,prestasi_2,ket_2,prestasi_3,ket_3,prestasi_4,ket_4,prestasi_5,ket_5,
                 catatan_wali,sikap_spiritual,sikap_sosial,updated_by)
                 VALUES (:sid,:kid,:ta,:p1,:k1,:p2,:k2,:p3,:k3,:p4,:k4,:p5,:k5,:cw,:ss,:so,:uid)
                 ON DUPLICATE KEY UPDATE
                 prestasi_1=VALUES(prestasi_1),ket_1=VALUES(ket_1),prestasi_2=VALUES(prestasi_2),ket_2=VALUES(ket_2),
                 prestasi_3=VALUES(prestasi_3),ket_3=VALUES(ket_3),prestasi_4=VALUES(prestasi_4),ket_4=VALUES(ket_4),
                 prestasi_5=VALUES(prestasi_5),ket_5=VALUES(ket_5),
                 catatan_wali=VALUES(catatan_wali),sikap_spiritual=VALUES(sikap_spiritual),
                 sikap_sosial=VALUES(sikap_sosial),updated_by=VALUES(updated_by)",
                [':sid'=>$sid,':kid'=>$p_kelas,':ta'=>$p_ta,
                 ':p1'=>trim($row[3]??''),':k1'=>trim($row[4]??''),
                 ':p2'=>trim($row[5]??''),':k2'=>trim($row[6]??''),
                 ':p3'=>trim($row[7]??''),':k3'=>trim($row[8]??''),
                 ':p4'=>trim($row[9]??''),':k4'=>trim($row[10]??''),
                 ':p5'=>trim($row[11]??''),':k5'=>trim($row[12]??''),
                 ':cw'=>$cw,':ss'=>$ss,':so'=>$so,':uid'=>$user['id']]
            );
            // catatan_kokurikuler terpisah (kolom baru, mungkin belum ada)
            try {
                db_execute(
                    "UPDATE kokurikuler SET catatan_kokurikuler=:ckk
                     WHERE siswa_user_id=:sid AND kelas_id=:kid AND tahun_ajaran_id=:ta",
                    [':ckk'=>$ckk,':sid'=>$sid,':kid'=>$p_kelas,':ta'=>$p_ta]
                );
            } catch (\Throwable $e2) { /* kolom belum ada — abaikan */ }
            $saved++;
        } catch (\Throwable $e) { $skipped++; error_log('import_prestasi row error: '.$e->getMessage()); }
    }
    flash('success',"Import prestasi: $saved murid diperbarui".($skipped?" ($skipped gagal/tidak ditemukan)":'').'.');
    header('Location: /kokurikuler.bulk?ta='.$p_ta.'&kelas='.$p_kelas.'&tab=prestasi'); exit;
}

// ── POST: simpan nilai komponen & prestasi ────────────────────────
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='simpan_kokurikuler') {
    if (!verify_csrf()) { flash('error','Token tidak valid.'); header('Location: /kokurikuler.bulk?ta='.$ta_id.'&kelas='.$kelas_id); exit; }
    $p_ta    = (int)($_POST['tahun_ajaran_id']??0);
    $p_kelas = (int)($_POST['kelas_id']??0);
    $siswa_ids = $_POST['siswa_ids'] ?? [];
    $saved = 0;
    foreach ($siswa_ids as $sid) {
        $sid = (int)$sid; if (!$sid) continue;
        // Komponen
        $kew = $_POST["kewargaan_$sid"]!=='' ? (float)$_POST["kewargaan_$sid"] : null;
        $arg = $_POST["argumentasi_$sid"]!=='' ? (float)$_POST["argumentasi_$sid"] : null;
        $tj  = $_POST["tanggung_jawab_$sid"]!=='' ? (float)$_POST["tanggung_jawab_$sid"] : null;
        $men = $_POST["menulis_$sid"]!=='' ? (float)$_POST["menulis_$sid"] : null;
        $komp = array_filter([$kew,$arg,$tj,$men],fn($v)=>$v!==null);
        $na   = count($komp)>0 ? round(array_sum($komp)/count($komp),2) : null;
        $pred = $na!==null ? kok_predikat($na,$sekolah_cfg) : null;
        db_execute(
            "INSERT INTO kokurikuler_mapel (siswa_user_id,kelas_id,tahun_ajaran_id,kewargaan,argumentasi,tanggung_jawab,menulis,nilai_akhir,predikat,updated_by)
             VALUES (:sid,:kid,:ta,:kew,:arg,:tj,:men,:na,:pred,:uid)
             ON DUPLICATE KEY UPDATE kewargaan=VALUES(kewargaan),argumentasi=VALUES(argumentasi),
             tanggung_jawab=VALUES(tanggung_jawab),menulis=VALUES(menulis),
             nilai_akhir=VALUES(nilai_akhir),predikat=VALUES(predikat),updated_by=VALUES(updated_by)",
            [':sid'=>$sid,':kid'=>$p_kelas,':ta'=>$p_ta,
             ':kew'=>$kew,':arg'=>$arg,':tj'=>$tj,':men'=>$men,
             ':na'=>$na,':pred'=>$pred,':uid'=>$user['id']]
        );
        // Prestasi & catatan (boleh kosong semua)
        $p = []; for ($i=1;$i<=5;$i++) { $p["p$i"]=trim($_POST["prestasi_{$i}_$sid"]??''); $p["k$i"]=trim($_POST["ket_{$i}_$sid"]??''); }
        $cw  = trim($_POST["catatan_wali_$sid"]??'');
        $ckk = trim($_POST["catatan_kokurikuler_$sid"]??'');
        $ss = $_POST["sikap_spiritual_$sid"]??null; $so = $_POST["sikap_sosial_$sid"]??null;
        if (!in_array($ss,$predikat_opts)) $ss=null;
        if (!in_array($so,$predikat_opts)) $so=null;
        // Simpan kokurikuler — dua tahap:
        // Tahap 1: kolom inti yang selalu ada (tanpa catatan_kokurikuler agar aman jika kolom belum ada)
        db_execute(
            "INSERT INTO kokurikuler (siswa_user_id,kelas_id,tahun_ajaran_id,
             prestasi_1,ket_1,prestasi_2,ket_2,prestasi_3,ket_3,prestasi_4,ket_4,prestasi_5,ket_5,
             catatan_wali,sikap_spiritual,sikap_sosial,updated_by)
             VALUES (:sid,:kid,:ta,:p1,:k1,:p2,:k2,:p3,:k3,:p4,:k4,:p5,:k5,:cw,:ss,:so,:uid)
             ON DUPLICATE KEY UPDATE
             prestasi_1=VALUES(prestasi_1),ket_1=VALUES(ket_1),prestasi_2=VALUES(prestasi_2),ket_2=VALUES(ket_2),
             prestasi_3=VALUES(prestasi_3),ket_3=VALUES(ket_3),prestasi_4=VALUES(prestasi_4),ket_4=VALUES(ket_4),
             prestasi_5=VALUES(prestasi_5),ket_5=VALUES(ket_5),
             catatan_wali=VALUES(catatan_wali),
             sikap_spiritual=VALUES(sikap_spiritual),sikap_sosial=VALUES(sikap_sosial),updated_by=VALUES(updated_by)",
            [':sid'=>$sid,':kid'=>$p_kelas,':ta'=>$p_ta,
             ':p1'=>$p['p1'],':k1'=>$p['k1'],':p2'=>$p['p2'],':k2'=>$p['k2'],
             ':p3'=>$p['p3'],':k3'=>$p['k3'],':p4'=>$p['p4'],':k4'=>$p['k4'],
             ':p5'=>$p['p5'],':k5'=>$p['k5'],
             ':cw'=>$cw,':ss'=>$ss,':so'=>$so,':uid'=>$user['id']]
        );
        // Tahap 2: update catatan_kokurikuler secara terpisah (kolom baru, mungkin belum ada)
        try {
            db_execute(
                "UPDATE kokurikuler SET catatan_kokurikuler=:ckk
                 WHERE siswa_user_id=:sid AND kelas_id=:kid AND tahun_ajaran_id=:ta",
                [':ckk'=>$ckk,':sid'=>$sid,':kid'=>$p_kelas,':ta'=>$p_ta]
            );
        } catch (\Throwable $e) { /* kolom belum ada — abaikan */ }
        $saved++;
    }
    $back_tab = $_POST['active_tab'] ?? 'komponen';
    flash('success',"Data kokurikuler $saved murid berhasil disimpan.");
    header('Location: /kokurikuler.bulk?ta='.$p_ta.'&kelas='.$p_kelas.'&tab='.$back_tab); exit;
}

// ── Ambil daftar kelas ────────────────────────────────────────────
if (in_array($role,['admin','super_admin'])) {
    $kelas_list = db_query("SELECT * FROM kelas k WHERE k.tahun_ajaran_id=:ta {$_unit_sql} ORDER BY k.nama_kelas",[':ta'=>$ta_id]);
} else {
    $kelas_list = db_query("SELECT * FROM kelas k WHERE k.tahun_ajaran_id=:ta AND k.wali_kelas_id=:uid {$_unit_sql} ORDER BY k.nama_kelas",[':ta'=>$ta_id,':uid'=>$user['id']]);
    if (empty($kelas_list))
        $kelas_list = db_query("SELECT * FROM kelas k WHERE k.tahun_ajaran_id=:ta {$_unit_sql} ORDER BY k.nama_kelas",[':ta'=>$ta_id]);
}

$kelas_info = $kelas_id ? db_row('SELECT * FROM kelas WHERE id=:id',[':id'=>$kelas_id]) : null;
$ta_now     = $ta_id    ? db_row('SELECT * FROM tahun_ajaran WHERE id=:id',[':id'=>$ta_id]) : null;

$siswa_list = [];
if ($kelas_id) {
    $siswa_list = db_query(
        "SELECT u.id,u.nama_lengkap,s.nis FROM users u INNER JOIN siswa s ON s.user_id=u.id
         WHERE s.kelas_id=:kid ORDER BY u.nama_lengkap",[':kid'=>$kelas_id]);
}

$existing_mapel = []; $existing_kok = [];
if ($kelas_id && $ta_id) {
    foreach (db_query("SELECT * FROM kokurikuler_mapel WHERE kelas_id=:kid AND tahun_ajaran_id=:ta",[':kid'=>$kelas_id,':ta'=>$ta_id]) as $r)
        $existing_mapel[$r['siswa_user_id']] = $r;
    foreach (db_query("SELECT * FROM kokurikuler WHERE kelas_id=:kid AND tahun_ajaran_id=:ta",[':kid'=>$kelas_id,':ta'=>$ta_id]) as $r)
        $existing_kok[$r['siswa_user_id']] = $r;
}

$qs_base = '?ta='.$ta_id.'&kelas='.$kelas_id;
?>

<div class="page-content">

<!-- PAGE HEADER -->
<div class="page-header">
    <div>
        <h1 class="page-title">Input Nilai Kokurikuler</h1>
        <p class="page-subtitle">Form wali kelas — komponen nilai, prestasi, catatan &amp; sikap</p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <?php if ($kelas_id): ?>
        <a href="/kokurikuler.bulk<?= $qs_base ?>&tab=komponen&export=komponen"
           class="btn btn-secondary" style="border-radius:30px" target="_blank">
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
            </svg>
            Export <?= $aktif_tab==='prestasi'?'Prestasi':'Komponen' ?>
        </a>
        <?php endif; ?>
        <a href="/raport" class="btn btn-secondary" style="border-radius:30px">
            <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <polyline points="15 18 9 12 15 6"/>
            </svg>
            Kembali
        </a>
    </div>
</div>

<!-- FILTER -->
<form method="GET" action="index.php" class="card mb-4">
    <div class="card-body">
        <input type="hidden" name="page" value="kokurikuler.bulk">
        <input type="hidden" name="tab" value="<?= $aktif_tab ?>">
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
            <div class="form-group mb-0 flex items-end">
                <button type="submit" class="btn btn-primary w-100" style="border-radius:30px">Tampilkan</button>
            </div>
        </div>
    </div>
</form>

<?php if (!$kelas_id): ?>
<div class="card">
    <div class="card-body empty-state">
        <svg width="48" height="48" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" class="mx-auto mb-3">
            <path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/>
        </svg>
        <p>Pilih <strong>Kelas</strong> untuk memulai input kokurikuler.</p>
    </div>
</div>
<?php else: ?>

<!-- INFO BAR -->
<div class="card mb-4" style="border-left:4px solid #f97316">
    <div class="card-body py-3">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-2 text-sm">
            <div class="flex gap-2">
                <span class="text-gray-400 w-32 flex-shrink-0">Kelas</span>
                <span class="font-bold text-gray-800">: <?= e($kelas_info['nama_kelas'] ?? '-') ?></span>
            </div>
            <div class="flex gap-2">
                <span class="text-gray-400 w-32 flex-shrink-0">Tahun Ajaran</span>
                <span class="font-bold text-gray-800">: <?= e(($ta_now['nama']??'-').' Sem.'.($ta_now['semester']??'')) ?></span>
            </div>
            <div class="flex gap-2">
                <span class="text-gray-400 w-32 flex-shrink-0">Jumlah Murid</span>
                <span class="font-bold text-orange-600">: <?= count($siswa_list) ?> murid</span>
            </div>
        </div>
    </div>
</div>

<?php if (empty($siswa_list)): ?>
<div class="card"><div class="card-body empty-state"><p>Tidak ada murid di kelas ini.</p></div></div>
<?php else: ?>

<!-- ══════ TOOLBAR TABS + IMPORT ══════ -->
<div style="display:flex;align-items:center;gap:8px;margin-bottom:16px;flex-wrap:wrap">
    <!-- Tab buttons -->
    <button type="button" id="tabBtnKomponen" onclick="switchTab('komponen')"
        class="btn <?= $aktif_tab==='komponen'?'btn-primary':'btn-secondary' ?>" style="border-radius:30px">
        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 3v18"/>
        </svg>
        Nilai Komponen
    </button>
    <button type="button" id="tabBtnPrestasi" onclick="switchTab('prestasi')"
        class="btn <?= $aktif_tab==='prestasi'?'btn-primary':'btn-secondary' ?>" style="border-radius:30px">
        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/>
        </svg>
        Prestasi &amp; Catatan Wali
    </button>

    <div style="flex:1"></div>

    <!-- Import & Export per tab -->
    <div id="toolsKomponen" style="display:<?= $aktif_tab==='komponen'?'flex':'none' ?>;gap:6px;align-items:center">
        <!-- Import Komponen -->
        <button type="button" onclick="document.getElementById('modalImportKomponen').style.display='flex'"
            class="btn btn-sm btn-secondary" style="border-radius:30px">
            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
            </svg>
            Import Excel
        </button>
        <!-- Export Komponen -->
        <a href="/kokurikuler.bulk<?= $qs_base ?>&export=komponen" target="_blank"
            class="btn btn-sm btn-secondary" style="border-radius:30px">
            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
            </svg>
            Export / Template
        </a>
    </div>
    <div id="toolsPrestasi" style="display:<?= $aktif_tab==='prestasi'?'flex':'none' ?>;gap:6px;align-items:center">
        <!-- Import Prestasi -->
        <button type="button" onclick="document.getElementById('modalImportPrestasi').style.display='flex'"
            class="btn btn-sm btn-secondary" style="border-radius:30px">
            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
            </svg>
            Import Excel
        </button>
        <!-- Export Prestasi -->
        <a href="/kokurikuler.bulk<?= $qs_base ?>&export=prestasi" target="_blank"
            class="btn btn-sm btn-secondary" style="border-radius:30px">
            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
            </svg>
            Export / Template
        </a>
    </div>
</div>

<!-- ══════ FORM GLOBAL ══════ -->
<form method="POST" action="/kokurikuler.bulk" id="formKok">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="simpan_kokurikuler">
    <input type="hidden" name="tahun_ajaran_id" value="<?= $ta_id ?>">
    <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
    <input type="hidden" name="active_tab" id="activeTabInput" value="<?= $aktif_tab ?>">
    <?php foreach ($siswa_list as $s): ?>
    <input type="hidden" name="siswa_ids[]" value="<?= $s['id'] ?>">
    <?php endforeach; ?>

    <!-- ════ TAB: NILAI KOMPONEN ════ -->
    <div id="tabKomponen" style="display:<?= $aktif_tab==='komponen'?'block':'none' ?>">
        <div class="card">
            <div class="card-header">
                <span class="flex items-center gap-2">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/>
                        <path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>
                    </svg>
                    Nilai Komponen Kokurikuler — <?= e($kelas_info['nama_kelas']) ?>
                </span>
                <div class="flex gap-2">
                    <button type="button" onclick="isiRataKok()" class="btn btn-sm btn-secondary" style="border-radius:30px">
                        <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/>
                        </svg>
                        Isi Rata-rata
                    </button>
                    <button type="submit" class="btn btn-sm btn-primary" style="border-radius:30px">
                        <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/>
                            <polyline points="17 21 17 13 7 13 7 21"/>
                        </svg>
                        Simpan Semua
                    </button>
                </div>
            </div>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width:36px">No</th>
                            <th style="min-width:160px">Nama Murid</th>
                            <?php foreach ($komponen_kok as $key => $label): ?>
                            <th style="width:120px;text-align:center;font-size:.75rem"><?= $label ?></th>
                            <?php endforeach; ?>
                            <th style="width:90px;text-align:center">Nilai Akhir</th>
                            <th style="width:110px;text-align:center">Predikat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($siswa_list as $i => $s): ?>
                        <?php
                            $nm = $existing_mapel[$s['id']] ?? null;
                            $na_val   = $nm ? (float)$nm['nilai_akhir'] : null;
                            $pred_val = $nm['predikat'] ?? '';
                            $predColor = match($pred_val) {
                                'sangat baik' => '#16a34a', 'baik' => '#2563eb',
                                'cukup' => '#d97706', default => '#dc2626',
                            };
                        ?>
                        <tr>
                            <td class="text-gray-400 text-xs text-center"><?= $i+1 ?></td>
                            <td>
                                <div class="font-semibold text-sm"><?= e($s['nama_lengkap']) ?></div>
                                <div class="text-xs text-gray-400"><?= e($s['nis']) ?></div>
                            </td>
                            <?php foreach ($komponen_kok as $key => $lbl): ?>
                            <td style="padding:4px 6px">
                                <input type="number" name="<?= $key ?>_<?= $s['id'] ?>"
                                    min="0" max="100" step="0.01"
                                    value="<?= $nm ? ($nm[$key] !== null ? $nm[$key] : '') : '' ?>"
                                    class="kok-input form-control text-center"
                                    style="min-width:80px;font-size:.85rem;font-weight:500"
                                    data-sid="<?= $s['id'] ?>"
                                    onchange="hitungKokBaris(<?= $s['id'] ?>)">
                            </td>
                            <?php endforeach; ?>
                            <td style="padding:4px 6px">
                                <input type="number" id="kokNA_<?= $s['id'] ?>"
                                    value="<?= $na_val !== null ? number_format($na_val,2,'.','') : '' ?>"
                                    class="form-control text-center font-bold"
                                    style="min-width:72px;font-size:.88rem;background:#fff7ed;border-color:#fed7aa;color:#ea580c;font-weight:700"
                                    readonly tabindex="-1">
                            </td>
                            <td style="text-align:center;padding:4px 8px">
                                <span id="kokPred_<?= $s['id'] ?>"
                                    style="font-size:.82rem;font-weight:700;color:<?= $pred_val?$predColor:'#9ca3af' ?>">
                                    <?= $pred_val ? ucwords($pred_val) : '—' ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div><!-- /tabKomponen -->

    <!-- ════ TAB: PRESTASI & CATATAN WALI ════ -->
    <div id="tabPrestasi" style="display:<?= $aktif_tab==='prestasi'?'block':'none' ?>">
        <div class="card">
            <div class="card-header">
                <span class="flex items-center gap-2">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/>
                    </svg>
                    Prestasi, Catatan Wali &amp; Sikap — <?= e($kelas_info['nama_kelas']) ?>
                </span>
                <button type="submit" class="btn btn-sm btn-primary" style="border-radius:30px">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/>
                        <polyline points="17 21 17 13 7 13 7 21"/>
                    </svg>
                    Simpan Semua
                </button>
            </div>

            <!-- Card CRUD Deskripsi Sikap — satu kali di atas daftar murid -->
            <?php
            $ref_ds      = $sekolah_cfg['deskripsi_sikap_arr'] ?? [];
            $ref_aktif   = $sekolah_cfg['deskripsi_sikap_aktif'] ?? true;
            $pred_keys_r = ['SANGAT BAIK'=>'sangat_baik','BAIK'=>'baik','CUKUP'=>'cukup','KURANG'=>'kurang'];
            ?>
            <div id="desk-sikap" style="margin:12px 16px;border:1px solid #fde68a;border-radius:10px;overflow:hidden">
              <div style="background:#fef9ec;padding:10px 14px;display:flex;align-items:center;justify-content:space-between;gap:8px;border-bottom:1px solid #fde68a">
                <div style="font-weight:700;font-size:.85rem;color:#92400e">📋 Deskripsi Sikap Spiritual &amp; Sosial</div>
                <div style="display:flex;align-items:center;gap:10px">
                  <span style="font-size:.75rem;color:<?= $ref_aktif?'#16a34a':'#dc2626' ?>;font-weight:600">
                    <?= $ref_aktif ? '● Aktif' : '○ Nonaktif' ?>
                  </span>
                  <button type="button" onclick="toggleDeskSikap()" style="font-size:.72rem;padding:3px 10px;border:1px solid #d97706;background:#fff;border-radius:20px;cursor:pointer;color:#92400e">
                    Edit / Ubah
                  </button>
                </div>
              </div>
              <!-- Mode baca (default) -->
              <div id="deskSikapView" style="padding:10px 14px">
                <table style="width:100%;border-collapse:collapse;font-size:.75rem">
                  <tr style="background:#fef3c7">
                    <th style="border:1px solid #fcd34d;padding:3px 8px;text-align:center;width:90px">Predikat</th>
                    <th style="border:1px solid #fcd34d;padding:3px 8px">Spiritual</th>
                    <th style="border:1px solid #fcd34d;padding:3px 8px">Sosial</th>
                  </tr>
                  <?php foreach (['SANGAT BAIK','BAIK','CUKUP','KURANG'] as $pred): ?>
                  <tr>
                    <td style="border:1px solid #fcd34d;padding:3px 8px;font-weight:700;text-align:center;vertical-align:top"><?= $pred ?></td>
                    <td style="border:1px solid #fcd34d;padding:3px 8px;vertical-align:top;line-height:1.5"><?= htmlspecialchars($ref_ds['spiritual'][$pred] ?? '') ?></td>
                    <td style="border:1px solid #fcd34d;padding:3px 8px;vertical-align:top;line-height:1.5"><?= htmlspecialchars($ref_ds['sosial'][$pred] ?? '') ?></td>
                  </tr>
                  <?php endforeach; ?>
                </table>
              </div>
              <!-- Mode edit (tersembunyi) -->
              <div id="deskSikapEdit" style="display:none;padding:10px 14px">
                <form method="POST">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="simpan_desk_sikap_kok">
                  <input type="hidden" name="tahun_ajaran_id" value="<?= $ta_id ?>">
                  <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
                  <table style="width:100%;border-collapse:collapse;font-size:.8rem;margin-bottom:10px">
                    <tr style="background:#fef3c7">
                      <th style="border:1px solid #fcd34d;padding:4px 8px;width:90px">Predikat</th>
                      <th style="border:1px solid #fcd34d;padding:4px 8px">Deskripsi Spiritual</th>
                      <th style="border:1px solid #fcd34d;padding:4px 8px">Deskripsi Sosial</th>
                    </tr>
                    <?php foreach (['SANGAT BAIK','BAIK','CUKUP','KURANG'] as $pred): $pk = $pred_keys_r[$pred]; ?>
                    <tr>
                      <td style="border:1px solid #fcd34d;padding:4px 8px;font-weight:700;vertical-align:top;padding-top:8px"><?= $pred ?></td>
                      <td style="border:1px solid #fcd34d;padding:4px 6px">
                        <textarea name="sp_<?= $pk ?>" rows="3" class="form-control" style="font-size:.78rem;line-height:1.5"><?= htmlspecialchars($ref_ds['spiritual'][$pred] ?? '') ?></textarea>
                      </td>
                      <td style="border:1px solid #fcd34d;padding:4px 6px">
                        <textarea name="so_<?= $pk ?>" rows="3" class="form-control" style="font-size:.78rem;line-height:1.5"><?= htmlspecialchars($ref_ds['sosial'][$pred] ?? '') ?></textarea>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  </table>
                  <div style="display:flex;align-items:center;justify-content:space-between;gap:10px">
                    <label style="display:flex;align-items:center;gap:6px;font-size:.8rem;cursor:pointer">
                      <input type="checkbox" name="deskripsi_sikap_aktif" value="1" <?= $ref_aktif?'checked':'' ?> style="accent-color:#16a34a;width:14px;height:14px">
                      Aktif di rapor &amp; form
                    </label>
                    <div style="display:flex;gap:8px">
                      <button type="button" onclick="toggleDeskSikap()" style="padding:5px 14px;border:1px solid #d1d5db;background:#fff;border-radius:20px;font-size:.78rem;cursor:pointer">
                        Batal
                      </button>
                      <button type="submit" class="btn btn-primary" style="padding:5px 16px;border-radius:20px;font-size:.78rem">
                        💾 Simpan Deskripsi
                      </button>
                    </div>
                  </div>
                </form>
              </div>
            </div>
            <script>
            function toggleDeskSikap() {
                var v = document.getElementById('deskSikapView');
                var e = document.getElementById('deskSikapEdit');
                if (e.style.display === 'none') { v.style.display='none'; e.style.display='block'; }
                else { v.style.display='block'; e.style.display='none'; }
            }
            </script>

            <?php foreach ($siswa_list as $i => $s): ?>
            <?php $kd = $existing_kok[$s['id']] ?? null; ?>
            <div class="border-b" style="border-color:#f3f4f6">
                <div style="background:#fafafa;padding:10px 16px;display:flex;align-items:center;gap:10px;cursor:pointer"
                    onclick="togglePrestasiBaris(<?= $s['id'] ?>)">
                    <div style="width:28px;height:28px;border-radius:50%;background:linear-gradient(135deg,#f97316,#ea580c);
                        display:flex;align-items:center;justify-content:center;color:#fff;font-size:.7rem;font-weight:700;flex-shrink:0">
                        <?= $i+1 ?>
                    </div>
                    <div style="flex:1">
                        <div class="font-semibold text-sm text-gray-800"><?= e($s['nama_lengkap']) ?></div>
                        <div class="text-xs text-gray-400"><?= e($s['nis']) ?></div>
                    </div>
                    <?php
                        // badge preview prestasi yang sudah diisi
                        $pFilled = 0;
                        if ($kd) for ($pi=1;$pi<=5;$pi++) if (!empty($kd["prestasi_$pi"])) $pFilled++;
                    ?>
                    <?php if ($kd): ?>
                    <span class="badge badge-green" style="font-size:.65rem">
                        Sudah diisi<?= $pFilled?" · $pFilled prestasi":'' ?>
                    </span>
                    <?php else: ?>
                    <span class="badge badge-gray" style="font-size:.65rem">Belum diisi</span>
                    <?php endif; ?>
                    <svg id="chevPrestasi_<?= $s['id'] ?>" width="14" height="14" fill="none" stroke="#9ca3af" stroke-width="2"
                        viewBox="0 0 24 24" style="transition:transform .2s;flex-shrink:0">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </div>
                <div id="prestasiBody_<?= $s['id'] ?>" style="display:none;padding:16px;background:#fff">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- PRESTASI 1-5 (semua opsional) -->
                        <div>
                            <h4 style="font-size:.85rem;font-weight:700;color:#374151;margin-bottom:8px;display:flex;align-items:center;gap:5px">
                                <svg width="13" height="13" fill="none" stroke="#f97316" stroke-width="2" viewBox="0 0 24 24">
                                    <circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/>
                                </svg>
                                Data Prestasi
                                <span style="font-size:.7rem;font-weight:400;color:#9ca3af">(boleh kosong)</span>
                            </h4>
                            <div style="border:1px solid #e5e7eb;border-radius:8px;overflow:hidden">
                                <table style="width:100%;border-collapse:collapse;font-size:.82rem">
                                    <thead>
                                        <tr style="background:#f9fafb">
                                            <th style="padding:6px 10px;text-align:left;border-bottom:1px solid #e5e7eb;width:36%">Prestasi</th>
                                            <th style="padding:6px 10px;text-align:left;border-bottom:1px solid #e5e7eb">Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php for ($p = 1; $p <= 5; $p++): ?>
                                        <tr style="border-bottom:1px solid #f9fafb">
                                            <td style="padding:5px 8px">
                                                <input type="text" name="prestasi_<?= $p ?>_<?= $s['id'] ?>"
                                                    value="<?= e($kd["prestasi_$p"] ?? '') ?>"
                                                    class="form-control" style="padding:5px 8px;font-size:.8rem"
                                                    placeholder="Prestasi <?= $p ?> (opsional)">
                                            </td>
                                            <td style="padding:5px 8px">
                                                <input type="text" name="ket_<?= $p ?>_<?= $s['id'] ?>"
                                                    value="<?= e($kd["ket_$p"] ?? '') ?>"
                                                    class="form-control" style="padding:5px 8px;font-size:.8rem"
                                                    placeholder="Keterangan...">
                                            </td>
                                        </tr>
                                        <?php endfor; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <!-- CATATAN & SIKAP -->
                        <div>
                            <h4 style="font-size:.85rem;font-weight:700;color:#374151;margin-bottom:8px;display:flex;align-items:center;gap:5px">
                                <svg width="13" height="13" fill="none" stroke="#f97316" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                                    <polyline points="14 2 14 8 20 8"/>
                                </svg>
                                Kokurikuler <span style="font-size:.7rem;font-weight:400;color:#9ca3af">(C. pada rapor)</span>
                            </h4>
                            <textarea name="catatan_kokurikuler_<?= $s['id'] ?>" rows="3"
                                class="form-control text-sm mb-3"
                                placeholder="Narasi kegiatan kokurikuler murid..."><?= e($kd['catatan_kokurikuler'] ?? '') ?></textarea>
                            <h4 style="font-size:.85rem;font-weight:700;color:#374151;margin-bottom:8px;display:flex;align-items:center;gap:5px">
                                <svg width="13" height="13" fill="none" stroke="#f97316" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                                    <polyline points="14 2 14 8 20 8"/>
                                </svg>
                                Catatan Wali Kelas
                            </h4>
                            <textarea name="catatan_wali_<?= $s['id'] ?>" rows="4"
                                class="form-control text-sm mb-3"
                                placeholder="Tetap semangat dan fokus dalam KBM..."><?= e($kd['catatan_wali'] ?? '') ?></textarea>
                            <h4 style="font-size:.85rem;font-weight:700;color:#374151;margin-bottom:8px;display:flex;align-items:center;gap:5px">
                                <svg width="13" height="13" fill="none" stroke="#f97316" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                                </svg>
                                Sikap
                            </h4>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="form-label text-xs">Sikap Spiritual</label>
                                    <select name="sikap_spiritual_<?= $s['id'] ?>" class="form-control" style="font-size:.82rem">
                                        <option value="">-- Pilih --</option>
                                        <?php foreach ($predikat_opts as $po): ?>
                                        <option value="<?= $po ?>" <?= ($kd['sikap_spiritual']??'')===$po?'selected':'' ?>><?= $po ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label text-xs">Sikap Sosial</label>
                                    <select name="sikap_sosial_<?= $s['id'] ?>" class="form-control" style="font-size:.82rem">
                                        <option value="">-- Pilih --</option>
                                        <?php foreach ($predikat_opts as $po): ?>
                                        <option value="<?= $po ?>" <?= ($kd['sikap_sosial']??'')===$po?'selected':'' ?>><?= $po ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

            <div style="padding:12px 16px;background:#fafafa;border-top:1px solid #e5e7eb;display:flex;justify-content:flex-end">
                <button type="submit" class="btn btn-primary" style="border-radius:30px">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/>
                        <polyline points="17 21 17 13 7 13 7 21"/>
                    </svg>
                    Simpan Semua Data
                </button>
            </div>
        </div>
    </div><!-- /tabPrestasi -->
</form>

<?php endif; ?>
<?php endif; ?>
</div>

<!-- ══════ MODAL ISI RATA-RATA ══════ -->
<div id="modalRataKok" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9999;align-items:center;justify-content:center">
    <div style="background:#fff;border-radius:16px;padding:28px;width:420px;max-width:95vw;box-shadow:0 20px 60px rgba(0,0,0,.2)">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:14px">
            <div style="width:36px;height:36px;border-radius:10px;background:#fff7ed;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <svg width="18" height="18" fill="none" stroke="#f97316" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/>
                </svg>
            </div>
            <div>
                <h3 style="font-size:1rem;font-weight:700;color:#1f2937;margin:0">Isi Rata-rata</h3>
                <p style="font-size:.8rem;color:#6b7280;margin:2px 0 0">Konfirmasi pengisian otomatis</p>
            </div>
        </div>
        <div style="background:#fff7ed;border:1px solid #fed7aa;border-radius:8px;padding:10px 14px;margin-bottom:16px;font-size:.82rem;color:#9a3412">
            Akan mengisi <strong id="rataInfoCount">-</strong> secara otomatis dengan nilai rata-rata dari murid yang sudah terisi pada kolom yang sama.<br>
            <span style="color:#6b7280;font-size:.78rem">Nilai yang sudah terisi tidak akan diubah.</span>
        </div>
        <div style="display:flex;gap:8px;justify-content:flex-end">
            <button type="button" onclick="document.getElementById('modalRataKok').style.display='none'"
                class="btn btn-secondary" style="border-radius:30px">Batal</button>
            <button type="button" onclick="doIsiRataKok()"
                class="btn btn-primary" style="border-radius:30px">
                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/>
                </svg>
                Ya, Isi Sekarang
            </button>
        </div>
    </div>
</div>

<!-- ══════ MODAL IMPORT KOMPONEN ══════ -->
<div id="modalImportKomponen" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:9999;align-items:center;justify-content:center">
    <div style="background:#fff;border-radius:16px;padding:28px;width:460px;max-width:95vw;box-shadow:0 20px 60px rgba(0,0,0,.2)">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
            <h3 style="font-size:1rem;font-weight:700;color:#1f2937;margin:0">Import Excel — Nilai Komponen</h3>
            <button onclick="document.getElementById('modalImportKomponen').style.display='none'"
                style="border:none;background:none;cursor:pointer;font-size:1.3rem;color:#9ca3af">&times;</button>
        </div>
        <div style="background:#fff7ed;border:1px solid #fed7aa;border-radius:8px;padding:10px 14px;margin-bottom:16px;font-size:.8rem;color:#9a3412">
            <strong>Format kolom:</strong> No, NIS, Nama Murid, Kewargaan, Argumentasi, Tanggung Jawab, Menulis, Nilai Akhir, Predikat<br>
            <span style="color:#6b7280">Kolom Nilai Akhir &amp; Predikat boleh kosong — akan dihitung ulang otomatis.</span>
        </div>
        <div style="display:flex;gap:8px;margin-bottom:16px">
            <a href="/kokurikuler.bulk<?= $qs_base ?>&export=komponen" target="_blank"
                class="btn btn-sm btn-secondary" style="border-radius:30px;flex:1;text-align:center">
                <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                </svg>
                Download Template
            </a>
        </div>
        <form method="POST" action="/kokurikuler.bulk" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="import_komponen">
            <input type="hidden" name="tahun_ajaran_id" value="<?= $ta_id ?>">
            <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
            <div class="form-group mb-3">
                <label class="form-label">Pilih File Excel (.xlsx)</label>
                <input type="file" name="file_import" accept=".xlsx,.xls" class="form-control" required>
            </div>
            <div class="flex gap-2 justify-end">
                <button type="button" onclick="document.getElementById('modalImportKomponen').style.display='none'"
                    class="btn btn-secondary" style="border-radius:30px">Batal</button>
                <button type="submit" class="btn btn-primary" style="border-radius:30px">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                    </svg>
                    Import Sekarang
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ══════ MODAL IMPORT PRESTASI ══════ -->
<div id="modalImportPrestasi" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:9999;align-items:center;justify-content:center">
    <div style="background:#fff;border-radius:16px;padding:28px;width:500px;max-width:95vw;box-shadow:0 20px 60px rgba(0,0,0,.2)">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
            <h3 style="font-size:1rem;font-weight:700;color:#1f2937;margin:0">Import Excel — Prestasi &amp; Catatan</h3>
            <button onclick="document.getElementById('modalImportPrestasi').style.display='none'"
                style="border:none;background:none;cursor:pointer;font-size:1.3rem;color:#9ca3af">&times;</button>
        </div>
        <div style="background:#fff7ed;border:1px solid #fed7aa;border-radius:8px;padding:10px 14px;margin-bottom:16px;font-size:.8rem;color:#9a3412">
            <strong>Format kolom:</strong> No, NIS, Nama, Prestasi 1–5, Keterangan 1–5, Catatan Wali, Sikap Spiritual, Sikap Sosial<br>
            <span style="color:#6b7280">Semua kolom prestasi boleh dikosongkan.</span>
        </div>
        <div style="display:flex;gap:8px;margin-bottom:16px">
            <a href="/kokurikuler.bulk<?= $qs_base ?>&export=prestasi" target="_blank"
                class="btn btn-sm btn-secondary" style="border-radius:30px;flex:1;text-align:center">
                <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                </svg>
                Download Template
            </a>
        </div>
        <form method="POST" action="/kokurikuler.bulk" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="import_prestasi">
            <input type="hidden" name="tahun_ajaran_id" value="<?= $ta_id ?>">
            <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
            <div class="form-group mb-3">
                <label class="form-label">Pilih File Excel (.xlsx)</label>
                <input type="file" name="file_import" accept=".xlsx,.xls" class="form-control" required>
            </div>
            <div class="flex gap-2 justify-end">
                <button type="button" onclick="document.getElementById('modalImportPrestasi').style.display='none'"
                    class="btn btn-secondary" style="border-radius:30px">Batal</button>
                <button type="submit" class="btn btn-primary" style="border-radius:30px">
                    <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                    </svg>
                    Import Sekarang
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const KA = <?= (float)($sekolah_cfg['kriteria_a_min']??92) ?>;
const KB = <?= (float)($sekolah_cfg['kriteria_b_min']??83) ?>;
const KC = <?= (float)($sekolah_cfg['kriteria_c_min']??76) ?>;

function hitungKokBaris(sid) {
    const fields = ['kewargaan','argumentasi','tanggung_jawab','menulis'];
    let sum = 0, cnt = 0;
    fields.forEach(f => {
        const el = document.querySelector(`[name="${f}_${sid}"]`);
        if (el && el.value !== '') { sum += parseFloat(el.value)||0; cnt++; }
    });
    const na = cnt > 0 ? Math.round(sum/cnt*100)/100 : null;
    const naEl = document.getElementById('kokNA_'+sid);
    if (naEl) naEl.value = na !== null ? na.toFixed(2) : '';
    const predEl = document.getElementById('kokPred_'+sid);
    if (predEl) {
        if (na !== null) {
            let pred, color;
            if (na >= KA)      { pred='Sangat Baik'; color='#16a34a'; }
            else if (na >= KB) { pred='Baik';        color='#2563eb'; }
            else if (na >= KC) { pred='Cukup';       color='#d97706'; }
            else               { pred='Kurang';      color='#dc2626'; }
            predEl.textContent = pred;
            predEl.style.color = color;
        } else {
            predEl.textContent = '—';
            predEl.style.color = '#9ca3af';
        }
    }
}

function isiRataKok() {
    const fields = ['kewargaan','argumentasi','tanggung_jawab','menulis'];
    let totals = {}, cnts = {};
    fields.forEach(f => { totals[f]=0; cnts[f]=0; });

    // Hitung rata-rata dari field yang sudah terisi
    document.querySelectorAll('.kok-input').forEach(el => {
        const f = el.name.replace(/_\d+$/,'');
        if (el.value !== '') { totals[f]+=parseFloat(el.value)||0; cnts[f]++; }
    });

    // Hitung berapa field kosong yang akan diisi
    let emptyCount = 0;
    document.querySelectorAll('.kok-input').forEach(el => {
        if (el.value !== '') return;
        const f = el.name.replace(/_\d+$/,'');
        if (cnts[f] > 0) emptyCount++;
    });

    // Jika tidak ada yang kosong, beri tahu user
    if (emptyCount === 0) {
        const hasData = Object.values(cnts).some(c => c > 0);
        if (!hasData) {
            alert('Belum ada nilai yang diisi. Isi sebagian nilai terlebih dahulu, lalu gunakan Isi Rata-rata untuk melengkapi yang kosong.');
        } else {
            alert('Semua field nilai sudah terisi. Tidak ada yang perlu dilengkapi dengan rata-rata.');
        }
        return;
    }

    // Tampilkan modal konfirmasi
    document.getElementById('rataInfoCount').textContent = emptyCount + ' field kosong';
    document.getElementById('modalRataKok').style.display = 'flex';
}

function doIsiRataKok() {
    document.getElementById('modalRataKok').style.display = 'none';
    const fields = ['kewargaan','argumentasi','tanggung_jawab','menulis'];
    let totals = {}, cnts = {};
    fields.forEach(f => { totals[f]=0; cnts[f]=0; });
    document.querySelectorAll('.kok-input').forEach(el => {
        const f = el.name.replace(/_\d+$/,'');
        if (el.value !== '') { totals[f]+=parseFloat(el.value)||0; cnts[f]++; }
    });
    document.querySelectorAll('.kok-input').forEach(el => {
        if (el.value !== '') return;
        const f = el.name.replace(/_\d+$/,'');
        const sid = el.dataset.sid;
        if (cnts[f]>0) { el.value = (totals[f]/cnts[f]).toFixed(2); hitungKokBaris(sid); }
    });
}

function switchTab(tab) {
    ['komponen','prestasi'].forEach(t => {
        const el = document.getElementById('tab'+t.charAt(0).toUpperCase()+t.slice(1));
        const tools = document.getElementById('tools'+t.charAt(0).toUpperCase()+t.slice(1));
        const btn   = document.getElementById('tabBtn'+t.charAt(0).toUpperCase()+t.slice(1));
        if (el) el.style.display = t===tab ? 'block' : 'none';
        if (tools) tools.style.display = t===tab ? 'flex' : 'none';
        if (btn) {
            btn.className = (t===tab ? 'btn btn-primary' : 'btn btn-secondary');
            btn.style.borderRadius = '30px';
        }
    });
    const inp = document.getElementById('activeTabInput');
    if (inp) inp.value = tab;
}

function togglePrestasiBaris(sid) {
    const body = document.getElementById('prestasiBody_'+sid);
    const chev = document.getElementById('chevPrestasi_'+sid);
    if (!body) return;
    const open = body.style.display !== 'none';
    body.style.display = open ? 'none' : 'block';
    if (chev) chev.style.transform = open ? 'rotate(0deg)' : 'rotate(180deg)';
}
</script>
