<?php
declare(strict_types=1);

$statuses = status_list();

// ---- aksi massal
if (is_post()) {
    $aksi = input_str('aksi');
    $ids = array_values(array_filter(array_map('intval', (array)($_POST['ids'] ?? []))));
    if ($aksi === 'hapus_semua') {
        if (input_str('konfirmasi') !== 'HAPUS') {
            flash('danger', 'Ketik HAPUS untuk mengonfirmasi penghapusan semua data siswa.');
        } else {
            $n = (int)val('SELECT COUNT(*) FROM siswa');
            q('DELETE FROM siswa');
            flash('success', $n . ' data siswa dihapus.');
        }
    } elseif (!$ids) {
        flash('warning', 'Pilih minimal satu siswa.');
    } else {
        $in = implode(',', array_fill(0, count($ids), '?'));
        if ($aksi === 'hapus') {
            q("DELETE FROM siswa WHERE id IN ($in)", $ids);
            flash('success', count($ids) . ' siswa dihapus.');
        } elseif (isset($statuses[$aksi])) {
            q("UPDATE siswa SET status = ?, updated_at = ? WHERE id IN ($in)", array_merge([$aksi, now_str()], $ids));
            flash('success', count($ids) . ' siswa diubah menjadi ' . $statuses[$aksi] . '.');
        } elseif ($aksi === 'buat_password') {
            $st = db()->prepare('UPDATE siswa SET password = ?, updated_at = ? WHERE id = ?');
            foreach ($ids as $id) {
                $st->execute([generate_password(), now_str(), $id]);
            }
            flash('success', 'Password baru dibuat untuk ' . count($ids) . ' siswa. Cetak kartu login di menu Kartu Login.');
        } elseif ($aksi === 'reset_lihat') {
            q("UPDATE siswa SET dilihat = 0, dilihat_pertama = NULL, dilihat_terakhir = NULL WHERE id IN ($in)", $ids);
            flash('success', 'Riwayat dilihat untuk ' . count($ids) . ' siswa direset.');
        }
    }
    redirect(admin_url('siswa', array_filter(['q' => input_str('q'), 'kelas' => input_str('kelas'), 'status' => input_str('status'), 'page' => input_str('page')])));
}

// ---- filter & daftar
$fq = input_str('q');
$fk = input_str('kelas');
$fs = input_str('status');
$fl = input_str('lihat');
$where = [];
$par = [];
if ($fq !== '') {
    $where[] = '(nama LIKE ? OR nomor_peserta LIKE ? OR nisn LIKE ? OR nis LIKE ?)';
    $like = '%' . $fq . '%';
    array_push($par, $like, $like, $like, $like);
}
if ($fk !== '') {
    if ($fk === '(tanpa kelas)') {
        $where[] = "(kelas IS NULL OR kelas = '')";
    } else {
        $where[] = 'kelas = ?';
        $par[] = $fk;
    }
}
if (isset($statuses[$fs])) {
    $where[] = 'status = ?';
    $par[] = $fs;
}
if ($fl === '1') {
    $where[] = 'dilihat > 0';
} elseif ($fl === '0') {
    $where[] = 'dilihat = 0';
}
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$total = (int)val("SELECT COUNT(*) FROM siswa $w", $par);
$per = 50;
$page = max(1, input_int('page', 1));
$pages = max(1, (int)ceil($total / $per));
$page = min($page, $pages);
$list = rows("SELECT * FROM siswa $w ORDER BY kelas, nama LIMIT $per OFFSET " . (($page - 1) * $per), $par);
$kelasList = array_column(rows("SELECT DISTINCT kelas FROM siswa WHERE kelas IS NOT NULL AND kelas <> '' ORDER BY kelas"), 'kelas');
$params = array_filter(['p' => 'siswa', 'q' => $fq, 'kelas' => $fk, 'status' => $fs, 'lihat' => $fl]);

admin_header('Data Siswa', 'siswa');
?>
<div class="toolbar">
    <form method="get" action="<?= e(url_to('admin/index.php')) ?>" class="filters">
        <input type="hidden" name="p" value="siswa">
        <div class="search"><?= icon('search', 16) ?><input type="search" name="q" value="<?= e($fq) ?>" placeholder="Cari nama, nomor peserta, NISN…"></div>
        <select name="kelas" data-autosubmit>
            <option value="">Semua kelas</option>
            <?php foreach ($kelasList as $k): ?><option value="<?= e($k) ?>" <?= $fk === $k ? 'selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?>
        </select>
        <select name="status" data-autosubmit>
            <option value="">Semua status</option>
            <?php foreach ($statuses as $k => $v): ?><option value="<?= e($k) ?>" <?= $fs === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
        </select>
        <select name="lihat" data-autosubmit>
            <option value="">Semua</option>
            <option value="1" <?= $fl === '1' ? 'selected' : '' ?>>Sudah melihat</option>
            <option value="0" <?= $fl === '0' ? 'selected' : '' ?>>Belum melihat</option>
        </select>
        <button class="btn btn-light">Terapkan</button>
    </form>
    <div class="toolbar-actions">
        <a class="btn btn-light" href="<?= e(admin_url('ekspor', array_filter(['q' => $fq, 'kelas' => $fk, 'status' => $fs]))) ?>"><?= icon('download', 16) ?> Ekspor CSV</a>
        <a class="btn btn-light" href="<?= e(admin_url('impor')) ?>"><?= icon('upload', 16) ?> Impor</a>
        <a class="btn btn-primary" href="<?= e(admin_url('siswa_form')) ?>"><?= icon('plus', 16) ?> Tambah Siswa</a>
    </div>
</div>

<form method="post" action="<?= e(admin_url('siswa')) ?>" class="panel panel-flush" data-bulk>
    <?= csrf_field() ?>
    <input type="hidden" name="q" value="<?= e($fq) ?>"><input type="hidden" name="kelas" value="<?= e($fk) ?>">
    <input type="hidden" name="status" value="<?= e($fs) ?>"><input type="hidden" name="page" value="<?= $page ?>">
    <div class="bulk">
        <span><b><?= $total ?></b> siswa<?= $where ? ' (difilter)' : '' ?> · <span data-selected-count>0</span> dipilih</span>
        <div class="bulk-actions">
            <select name="aksi" required>
                <option value="">Aksi untuk yang dipilih…</option>
                <?php foreach ($statuses as $k => $v): ?><option value="<?= e($k) ?>">Ubah status: <?= e($v) ?></option><?php endforeach; ?>
                <option value="buat_password">Buat password baru</option>
                <option value="reset_lihat">Reset riwayat dilihat</option>
                <option value="hapus">Hapus</option>
            </select>
            <button class="btn btn-light btn-sm" data-confirm-bulk>Jalankan</button>
        </div>
    </div>
    <div class="table-wrap">
        <table class="table table-hover">
            <thead>
            <tr>
                <th class="chk"><input type="checkbox" data-check-all aria-label="Pilih semua"></th>
                <th>Nama</th><th>No. Peserta</th><th>NISN</th><th>NIS</th><th>Tgl Lahir</th><th>Kelas</th><th>Status</th><th class="num">Dilihat</th><th></th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$list): ?>
                <tr><td colspan="10" class="empty">Tidak ada data siswa.</td></tr>
            <?php endif; ?>
            <?php foreach ($list as $r): ?>
                <tr>
                    <td class="chk"><input type="checkbox" name="ids[]" value="<?= (int)$r['id'] ?>" aria-label="Pilih <?= e($r['nama']) ?>"></td>
                    <td><a href="<?= e(admin_url('siswa_form', ['id' => $r['id']])) ?>" class="strong"><?= e($r['nama']) ?></a><?php if ($r['keterangan']): ?> <span class="tag" title="<?= e($r['keterangan']) ?>">catatan</span><?php endif; ?></td>
                    <td class="mono"><?= e($r['nomor_peserta']) ?></td>
                    <td class="mono"><?= e($r['nisn']) ?></td>
                    <td class="mono"><?= e($r['nis']) ?><?php if ((string)$r['password'] === ''): ?> <span class="tag" title="Belum punya password login">tanpa password</span><?php endif; ?></td>
                    <td class="nowrap"><?= e($r['tanggal_lahir'] ? date('d-m-Y', strtotime($r['tanggal_lahir'])) : '') ?></td>
                    <td><?= e(trim($r['kelas'] . ($r['jurusan'] ? ' · ' . $r['jurusan'] : ''), ' ·')) ?></td>
                    <td><span class="badge badge-<?= $r['status'] === 'LULUS' ? 'ok' : ($r['status'] === 'TIDAK LULUS' ? 'no' : 'warn') ?>"><?= e($statuses[$r['status']] ?? $r['status']) ?></span></td>
                    <td class="num" title="<?= e($r['dilihat_pertama'] ? 'Pertama: ' . $r['dilihat_pertama'] . ' · Terakhir: ' . $r['dilihat_terakhir'] : 'Belum dilihat') ?>"><?= (int)$r['dilihat'] ?: '<span class="muted">–</span>' ?></td>
                    <td class="row-actions">
                        <?php if ($r['status'] === 'LULUS'): ?><a class="btn btn-light btn-sm btn-icon" title="Cetak SKL" target="_blank" href="<?= e(url_to('skl.php?id=' . (int)$r['id'])) ?>"><?= icon('printer', 15) ?></a><?php endif; ?>
                        <a class="btn btn-light btn-sm btn-icon" title="Ubah" href="<?= e(admin_url('siswa_form', ['id' => $r['id']])) ?>"><?= icon('edit', 15) ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= pagination($total, $page, $per, $params) ?>
</form>

<details class="panel danger-zone">
    <summary><?= icon('trash', 16) ?> Hapus semua data siswa</summary>
    <form method="post" action="<?= e(admin_url('siswa')) ?>" class="row-form">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="hapus_semua">
        <p class="muted">Semua data siswa akan dihapus permanen. Unduh <a href="<?= e(admin_url('data')) ?>">backup</a> terlebih dahulu. Ketik <b>HAPUS</b> untuk melanjutkan.</p>
        <input type="text" name="konfirmasi" placeholder="HAPUS" autocomplete="off" required>
        <button class="btn btn-danger">Hapus semua</button>
    </form>
</details>
<?php
admin_footer();
