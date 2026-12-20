<?php
declare(strict_types=1);

if (is_post() && input_str('aksi') === 'bersihkan') {
    $hari = max(0, input_int('hari'));
    if ($hari === 0) {
        q('DELETE FROM log_akses');
    } else {
        q('DELETE FROM log_akses WHERE waktu < ?', [now_dt()->modify("-$hari days")->format('Y-m-d H:i:s')]);
    }
    try {
        db()->exec('VACUUM');
    } catch (Throwable) {
    }
    flash('success', 'Log akses dibersihkan.');
    redirect(admin_url('log'));
}

$labels = ['ok' => ['Berhasil', 'ok'], 'gagal' => ['Gagal', 'no'], 'blokir' => ['Diblokir', 'warn'], 'login_gagal' => ['Login admin gagal', 'warn']];
$fh = input_str('hasil');
$fq = input_str('q');
$where = [];
$par = [];
if (isset($labels[$fh])) {
    $where[] = 'l.hasil = ?';
    $par[] = $fh;
}
if ($fq !== '') {
    $where[] = '(l.kunci LIKE ? OR l.ip LIKE ? OR s.nama LIKE ?)';
    array_push($par, "%$fq%", "%$fq%", "%$fq%");
}
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$total = (int)val("SELECT COUNT(*) FROM log_akses l LEFT JOIN siswa s ON s.id = l.siswa_id $w", $par);
$per = 50;
$page = max(1, input_int('page', 1));
$list = rows("SELECT l.*, s.nama, s.kelas FROM log_akses l LEFT JOIN siswa s ON s.id = l.siswa_id $w ORDER BY l.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $par);
$topIp = rows("SELECT ip, COUNT(*) AS n FROM log_akses WHERE hasil IN ('gagal', 'blokir') AND waktu >= ? GROUP BY ip ORDER BY n DESC LIMIT 5", [now_dt()->modify('-1 day')->format('Y-m-d H:i:s')]);

admin_header('Log Akses', 'log');
?>
<div class="toolbar">
    <form method="get" action="<?= e(url_to('admin/index.php')) ?>" class="filters">
        <input type="hidden" name="p" value="log">
        <div class="search"><?= icon('search', 16) ?><input type="search" name="q" value="<?= e($fq) ?>" placeholder="Cari nomor, nama, atau IP…"></div>
        <select name="hasil" data-autosubmit>
            <option value="">Semua hasil</option>
            <?php foreach ($labels as $k => [$v]): ?><option value="<?= e($k) ?>" <?= $fh === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-light">Terapkan</button>
    </form>
    <form method="post" action="<?= e(admin_url('log')) ?>" class="filters" data-confirm="Bersihkan log akses?">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="bersihkan">
        <select name="hari">
            <option value="30">Hapus log lebih dari 30 hari</option>
            <option value="7">Hapus log lebih dari 7 hari</option>
            <option value="0">Hapus semua log</option>
        </select>
        <button class="btn btn-light"><?= icon('trash', 16) ?> Bersihkan</button>
    </form>
</div>

<?php if ($topIp): ?>
    <div class="panel">
        <h3>IP dengan percobaan gagal terbanyak (24 jam)</h3>
        <div class="chips"><?php foreach ($topIp as $t): ?><a class="chip chip-muted" href="<?= e(admin_url('log', ['q' => $t['ip']])) ?>"><?= e($t['ip']) ?> · <?= (int)$t['n'] ?>×</a><?php endforeach; ?></div>
        <p class="hint">Satu IP bisa dipakai banyak siswa (mis. Wi-Fi sekolah). Batas percobaan gagal diatur di Pengaturan → Keamanan.</p>
    </div>
<?php endif; ?>

<section class="panel panel-flush">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Waktu</th><th>Hasil</th><th>Nomor dimasukkan</th><th>Siswa</th><th>IP</th><th>Perangkat</th></tr></thead>
            <tbody>
            <?php if (!$list): ?><tr><td colspan="6" class="empty">Belum ada log.</td></tr><?php endif; ?>
            <?php foreach ($list as $r): [$lbl, $cls] = $labels[$r['hasil']] ?? [$r['hasil'], 'muted']; ?>
                <tr>
                    <td class="nowrap"><?= e($r['waktu']) ?></td>
                    <td><span class="badge badge-<?= $cls ?>"><?= e($lbl) ?></span></td>
                    <td class="mono"><?= e($r['kunci']) ?></td>
                    <td><?= $r['nama'] ? '<a href="' . e(admin_url('siswa_form', ['id' => $r['siswa_id']])) . '">' . e($r['nama']) . '</a> <small class="muted">' . e($r['kelas']) . '</small>' : '<span class="muted">–</span>' ?></td>
                    <td class="mono"><?= e($r['ip']) ?></td>
                    <td class="ua" title="<?= e($r['user_agent']) ?>"><?= e(str_cut((string)$r['user_agent'], 60)) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= pagination($total, $page, $per, array_filter(['p' => 'log', 'hasil' => $fh, 'q' => $fq])) ?>
</section>
<?php
admin_footer();
