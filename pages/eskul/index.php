<?php
/**
 * pages/eskul/index.php
 * Master Data Nama Ekstrakurikuler
 * Akses: admin, super_admin, koordinator ekstrakurikuler (guru + status=koordinator)
 */
require_once __DIR__ . '/../../auth.php';
require_once __DIR__ . '/../../db.php';

// Koordinator ekstrakurikuler juga boleh kelola
$user = current_user();
$role = $user['role'];
$guru_det = ($role === 'guru')
    ? db_row('SELECT status FROM guru WHERE user_id=:uid', [':uid'=>$user['id']])
    : null;
$guru_status = $guru_det['status'] ?? 'guru';

if (!in_array($role, ['admin','super_admin'])
    && !($role === 'guru' && $guru_status === 'koordinator')) {
    flash('error','Akses ditolak.'); header('Location:/dashboard'); exit;
}

$tipe_map = [
    'wajib'    => ['Wajib',    'badge-blue'],
    'pilihan'  => ['Pilihan',  'badge-green'],
    'tambahan' => ['Tambahan', 'badge-purple'],
];
$unit_map = ['putra'=>'Putra','putri'=>'Putri','campuran'=>'Campuran'];

// ── POST: save ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { flash('error','Token tidak valid.'); header('Location:/eskul'); exit; }

    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id    = (int)($_POST['id'] ?? 0);
        $nama  = trim($_POST['nama'] ?? '');
        $tipe  = in_array($_POST['tipe']??'', array_keys($tipe_map)) ? $_POST['tipe'] : 'pilihan';
        $unit  = in_array($_POST['unit']??'', array_keys($unit_map)) ? $_POST['unit'] : 'campuran';
        $desk  = trim($_POST['deskripsi'] ?? '');
        $urut  = max(0, (int)($_POST['urutan'] ?? 0));
        $aktif = isset($_POST['is_aktif']) ? 1 : 0;

        if (!$nama) { flash('error','Nama ekstrakurikuler wajib diisi.'); header('Location:/eskul'); exit; }

        // Cek duplikat nama+tipe (selain ID saat edit)
        $dup = db_row('SELECT id FROM eskul_jenis WHERE nama=:n AND tipe=:t AND id!=:id',
            [':n'=>$nama,':t'=>$tipe,':id'=>$id]);
        if ($dup) { flash('error',"Nama \"$nama\" dengan tipe $tipe sudah ada."); header('Location:/eskul'); exit; }

        if ($id) {
            db_execute(
                'UPDATE eskul_jenis SET nama=:n,tipe=:t,unit=:u,deskripsi=:d,urutan=:ur,is_aktif=:a WHERE id=:id',
                [':n'=>$nama,':t'=>$tipe,':u'=>$unit,':d'=>$desk,':ur'=>$urut,':a'=>$aktif,':id'=>$id]
            );
            flash('success',"Ekstrakurikuler \"$nama\" berhasil diperbarui.");
        } else {
            db_execute(
                'INSERT INTO eskul_jenis (nama,tipe,unit,deskripsi,urutan,is_aktif,created_by) VALUES (:n,:t,:u,:d,:ur,:a,:cb)',
                [':n'=>$nama,':t'=>$tipe,':u'=>$unit,':d'=>$desk,':ur'=>$urut,':a'=>$aktif,':cb'=>$user['id']]
            );
            flash('success',"Ekstrakurikuler \"$nama\" berhasil ditambahkan.");
        }
        header('Location:/eskul'); exit;

    } elseif ($action === 'toggle_aktif') {
        $id  = (int)($_POST['id'] ?? 0);
        $cur = (int)(db_row('SELECT is_aktif FROM eskul_jenis WHERE id=:id',[':id'=>$id])['is_aktif'] ?? 1);
        db_execute('UPDATE eskul_jenis SET is_aktif=:a WHERE id=:id',[':a'=>$cur?0:1,':id'=>$id]);
        flash('success', $cur ? 'Ekstrakurikuler dinonaktifkan.' : 'Ekstrakurikuler diaktifkan.');
        header('Location:/eskul'); exit;

    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        // Cek apakah masih dipakai di nilai
        $used = db_row(
            "SELECT COUNT(*) as n FROM ekstrakurikuler
             WHERE eskul_wajib=(SELECT nama FROM eskul_jenis WHERE id=:id LIMIT 1)
                OR eskul_pilihan=(SELECT nama FROM eskul_jenis WHERE id=:id LIMIT 1)
                OR eskul_tambahan=(SELECT nama FROM eskul_jenis WHERE id=:id LIMIT 1)",
            [':id'=>$id]
        );
        if (($used['n'] ?? 0) > 0) {
            flash('error','Ekstrakurikuler masih digunakan di data nilai murid, tidak bisa dihapus. Nonaktifkan saja.');
        } else {
            db_execute('DELETE FROM eskul_jenis WHERE id=:id',[':id'=>$id]);
            flash('success','Ekstrakurikuler berhasil dihapus.');
        }
        header('Location:/eskul'); exit;
    }
}

// ── Filter ────────────────────────────────────────────────────────
$filter_tipe = $_GET['tipe'] ?? '';
$filter_unit = $_GET['unit'] ?? '';
$search      = trim($_GET['q'] ?? '');

$where = '1=1';
$params = [];
if ($filter_tipe && isset($tipe_map[$filter_tipe])) { $where .= ' AND tipe=:tipe'; $params[':tipe']=$filter_tipe; }
if ($filter_unit && isset($unit_map[$filter_unit])) { $where .= ' AND unit=:unit'; $params[':unit']=$filter_unit; }
if ($search) { $where .= ' AND nama LIKE :q'; $params[':q']="%$search%"; }

$eskul_list = db_query(
    "SELECT * FROM eskul_jenis WHERE $where ORDER BY tipe, urutan, nama",
    $params
);

// Statistik
$stats = db_query('SELECT tipe, COUNT(*) as n, SUM(is_aktif) as aktif FROM eskul_jenis GROUP BY tipe');
$stat_map = [];
foreach ($stats as $s) $stat_map[$s['tipe']] = $s;
?>

<div class="page-content">

    <div class="page-header">
        <div>
            <h1 class="page-title">Master Ekstrakurikuler</h1>
            <p class="page-subtitle">Kelola nama dan jenis kegiatan ekstrakurikuler</p>
        </div>
        <button onclick="openModalEskul()" class="btn btn-primary" style="border-radius:30px">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
            </svg>
            Tambah Ekstrakurikuler
        </button>
    </div>

    <!-- STAT CARDS -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-5">
        <?php foreach ($tipe_map as $t => [$lbl, $cls]): ?>
        <?php $st = $stat_map[$t] ?? ['n'=>0,'aktif'=>0]; ?>
        <div class="card"
            style="border-top:3px solid <?= match($t){'wajib'=>'#2563eb','pilihan'=>'#16a34a',default=>'#7c3aed'} ?>">
            <div class="card-body py-3">
                <div style="display:flex;align-items:center;justify-content:space-between">
                    <div>
                        <div
                            style="font-size:.75rem;color:#9ca3af;font-weight:600;text-transform:uppercase;letter-spacing:.05em">
                            Ekstrakurikuler <?= $lbl ?>
                        </div>
                        <div style="font-size:1.6rem;font-weight:800;color:#1f2937;line-height:1.1">
                            <?= $st['n'] ?>
                        </div>
                        <div style="font-size:.75rem;color:#6b7280">
                            <?= $st['aktif'] ?> aktif
                        </div>
                    </div>
                    <div style="width:44px;height:44px;border-radius:12px;
                    background:<?= match($t){'wajib'=>'#eff6ff','pilihan'=>'#f0fdf4',default=>'#f5f3ff'} ?>;
                    display:flex;align-items:center;justify-content:center">
                        <svg width="22" height="22" fill="none"
                            stroke="<?= match($t){'wajib'=>'#2563eb','pilihan'=>'#16a34a',default=>'#7c3aed'} ?>"
                            stroke-width="1.8" viewBox="0 0 24 24">
                            <?php if ($t==='wajib'): ?>
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                            <?php elseif ($t==='pilihan'): ?>
                            <circle cx="12" cy="8" r="6" />
                            <path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11" />
                            <?php else: ?>
                            <polygon
                                points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
                            <?php endif; ?>
                        </svg>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- FILTER + TABEL -->
    <div class="card">
        <div class="card-header">
            <form method="GET" action="index.php" class="flex gap-2 flex-wrap items-end">
                <input type="hidden" name="page" value="eskul">
                <div>
                    <label class="form-label">Cari Nama</label>
                    <input type="text" name="q" value="<?= e($search) ?>" placeholder="Nama eskul..."
                        class="form-control" style="max-width:200px;border-radius:30px">
                </div>
                <div>
                    <label class="form-label">Jenis</label>
                    <select name="tipe" class="form-control" style="border-radius:30px" onchange="this.form.submit()">
                        <option value="">Semua</option>
                        <?php foreach ($tipe_map as $v => [$l,$c]): ?>
                        <option value="<?= $v ?>" <?= $filter_tipe===$v?'selected':'' ?>><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label">Unit</label>
                    <select name="unit" class="form-control" style="border-radius:30px" onchange="this.form.submit()">
                        <option value="">Semua</option>
                        <?php foreach ($unit_map as $v => $l): ?>
                        <option value="<?= $v ?>" <?= $filter_unit===$v?'selected':'' ?>><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex gap-2 items-end">
                    <button type="submit" class="btn btn-primary btn-sm" style="border-radius:30px">Cari</button>
                    <?php if ($search||$filter_tipe||$filter_unit): ?>
                    <a href="/eskul" class="btn btn-secondary btn-sm" style="border-radius:30px">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
            <span class="text-sm text-gray-500"><?= count($eskul_list) ?> ekstrakurikuler</span>
        </div>

        <?php if (empty($eskul_list)): ?>
        <div class="card-body empty-state">
            <svg width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"
                class="mx-auto mb-3">
                <circle cx="12" cy="8" r="6" />
                <path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11" />
            </svg>
            <p>Belum ada data ekstrakurikuler. <a href="#" onclick="openModalEskul()" style="color:#f97316">Tambah
                    sekarang</a></p>
        </div>
        <?php else: ?>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:36px">#</th>
                        <th style="width:160px">Nama</th>
                        <th style="width:90px;text-align:center">Jenis</th>
                        <th style="width:80px;text-align:center">Unit</th>
                        <th style="width:52px;text-align:center">Urut</th>
                        <th>Deskripsi</th>
                        <th style="width:76px;text-align:center">Status</th>
                        <th style="width:138px;text-align:center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($eskul_list as $i => $ek): ?>
                    <?php [$tl,$tc] = $tipe_map[$ek['tipe']] ?? ['?','badge-gray']; ?>
                    <tr style="<?= !$ek['is_aktif'] ? 'opacity:.55' : '' ?>">
                        <td class="text-gray-400 text-xs text-center"><?= $i+1 ?></td>
                        <!-- Nama saja — tanpa deskripsi di sini -->
                        <td>
                            <div class="font-semibold text-sm text-gray-800"><?= e($ek['nama']) ?></div>
                        </td>
                        <td class="text-center">
                            <span class="badge <?= $tc ?>"><?= $tl ?></span>
                        </td>
                        <td class="text-center">
                            <?php $uc = ['putra'=>'badge-blue','putri'=>'badge-orange','campuran'=>'badge-gray']; ?>
                            <span class="badge <?= $uc[$ek['unit']]??'badge-gray' ?>" style="font-size:.7rem">
                                <?= ucfirst($ek['unit']) ?>
                            </span>
                        </td>
                        <td class="text-center text-gray-400 text-sm"><?= $ek['urutan'] ?: '—' ?></td>
                        <!-- Deskripsi di kolom sendiri, dapat ruang lebih luas -->
                        <td class="text-xs text-gray-500" style="max-width:0;white-space:normal">
                            <?= $ek['deskripsi'] ? e(mb_strimwidth($ek['deskripsi'],0,120,'…')) : '<span style="color:#d1d5db">—</span>' ?>
                        </td>
                        <td class="text-center">
                            <span class="badge <?= $ek['is_aktif'] ? 'badge-green' : 'badge-red' ?>">
                                <?= $ek['is_aktif'] ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <!-- Aksi: tombol dalam satu baris, tidak wrap ke bawah -->
                        <td style="white-space:nowrap;text-align:center">
                            <!-- <button onclick='editEskul(<?= json_encode($ek) ?>)' class="btn btn-sm btn-secondary"
                                style="border-radius:30px;padding:3px 10px"> -->
                            <button onclick='editEskul(<?= json_encode($ek) ?>)' class="btn btn-sm btn-secondary"
                                style="border-radius:30px;padding:3px 10px;width:auto; display:inline-flex; align-items:center; gap:4px;">
                                <svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2.5"
                                    viewBox="0 0 24 24" style="vertical-align:-1px">
                                    <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7" />
                                    <path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z" />
                                </svg>
                                Edit
                            </button>
                            <!-- Toggle aktif/nonaktif -->
                            <form method="POST" action="/eskul" style="display:inline-block;margin-left:3px"
                                onsubmit="return confirm('<?= $ek['is_aktif']?'Nonaktifkan':'Aktifkan' ?> \"
                                <?= e($ek['nama']) ?>\"?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle_aktif">
                                <input type="hidden" name="id" value="<?= $ek['id'] ?>">
                                <button type="submit"
                                    class="btn btn-sm <?= $ek['is_aktif']?'btn-warning':'btn-success' ?>"
                                    style="border-radius:30px;padding:3px 10px">
                                    <?= $ek['is_aktif'] ? 'Nonaktif' : 'Aktifkan' ?>
                                </button>
                            </form>
                            <!-- Hapus -->
                            <form method="POST" action="/eskul" style="display:inline-block;margin-left:3px"
                                onsubmit="return confirm('Hapus \" <?= e($ek['nama']) ?>\"? Data yang sudah terikat ke
                                nilai murid tidak bisa dihapus.')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $ek['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger"
                                    style="border-radius:30px;padding:3px 10px">
                                    <svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2.5"
                                        viewBox="0 0 24 24" style="vertical-align:-1px">
                                        <polyline points="3 6 5 6 21 6" />
                                        <path d="M19 6l-1 14H6L5 6" />
                                        <path d="M10 11v6M14 11v6M9 6V4h6v2" />
                                    </svg>
                                    Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

</div><!-- /page-content -->

<!-- ══════ MODAL TAMBAH/EDIT EKSTRAKURIKULER ══════ -->
<!-- Struktur wajib: modal-overlay (wrapper) → modal (konten) -->
<div id="modalEskul" class="modal-overlay" onclick="if(event.target===this)Modal.close('modalEskul')">
    <div class="modal" style="max-width:520px">
        <div class="modal-header">
            <h3 id="modalEskulTitle" style="margin:0;font-size:1rem;font-weight:700">Tambah Ekstrakurikuler</h3>
            <button onclick="Modal.close('modalEskul')"
                style="border:none;background:none;font-size:1.4rem;line-height:1;cursor:pointer;color:#9ca3af;padding:0 4px"
                aria-label="Tutup">&times;</button>
        </div>
        <form method="POST" action="/eskul" id="formEskulModal">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="eskulId" value="">
            <div class="modal-body">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="form-group md:col-span-2">
                        <label class="form-label">Nama Ekstrakurikuler <span class="text-red-500">*</span></label>
                        <input type="text" name="nama" id="eskulNama" class="form-control" placeholder="contoh: Pramuka"
                            required maxlength="150">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jenis</label>
                        <select name="tipe" id="eskulTipe" class="form-control">
                            <?php foreach ($tipe_map as $v => [$l,$c]): ?>
                            <option value="<?= $v ?>"><?= $l ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-gray-400 text-xs mt-1" style="display:block">
                            <strong>Wajib</strong>: semua murid &nbsp;|&nbsp;
                            <strong>Pilihan</strong>: pilih salah satu &nbsp;|&nbsp;
                            <strong>Tambahan</strong>: ekstra
                        </small>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Unit</label>
                        <select name="unit" id="eskulUnit" class="form-control">
                            <?php foreach ($unit_map as $v => $l): ?>
                            <option value="<?= $v ?>"><?= $l ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Urutan tampil</label>
                        <input type="number" name="urutan" id="eskulUrutan" class="form-control" min="0" max="99"
                            value="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <label
                            style="display:flex;align-items:center;gap:8px;padding:9px 12px;
                            background:#f0fdf4;border:1.5px solid #bbf7d0;border-radius:10px;cursor:pointer;margin-top:4px">
                            <input type="checkbox" name="is_aktif" id="eskulAktif" value="1" checked
                                style="width:16px;height:16px;accent-color:#16a34a">
                            <span style="font-size:.85rem;font-weight:600;color:#15803d">Aktif</span>
                        </label>
                    </div>
                    <div class="form-group md:col-span-2">
                        <label class="form-label">Deskripsi <span
                                class="text-gray-400 font-normal">(opsional)</span></label>
                        <textarea name="deskripsi" id="eskulDeskripsi" rows="2" class="form-control text-sm"
                            placeholder="Deskripsi singkat kegiatan..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="Modal.close('modalEskul')" class="btn btn-secondary"
                    style="border-radius:30px">Batal</button>
                <button type="submit" class="btn btn-primary" style="border-radius:30px">
                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5"
                        viewBox="0 0 24 24">
                        <path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z" />
                        <polyline points="17 21 17 13 7 13 7 21" />
                    </svg>
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openModalEskul() {
    document.getElementById('modalEskulTitle').textContent = 'Tambah Ekstrakurikuler';
    document.getElementById('eskulId').value = '';
    document.getElementById('eskulNama').value = '';
    document.getElementById('eskulTipe').value = 'pilihan';
    document.getElementById('eskulUnit').value = 'campuran';
    document.getElementById('eskulUrutan').value = '0';
    document.getElementById('eskulAktif').checked = true;
    document.getElementById('eskulDeskripsi').value = '';
    Modal.open('modalEskul');
}

function editEskul(data) {
    document.getElementById('modalEskulTitle').textContent = 'Edit Ekstrakurikuler';
    document.getElementById('eskulId').value = data.id;
    document.getElementById('eskulNama').value = data.nama;
    document.getElementById('eskulTipe').value = data.tipe;
    document.getElementById('eskulUnit').value = data.unit;
    document.getElementById('eskulUrutan').value = data.urutan || 0;
    document.getElementById('eskulAktif').checked = data.is_aktif == 1;
    document.getElementById('eskulDeskripsi').value = data.deskripsi || '';
    Modal.open('modalEskul');
}
</script>