<?php
declare(strict_types=1);

$s = settings();
$st = announce_state();
$tot = row("SELECT COUNT(*) AS total,
    SUM(CASE WHEN status = 'LULUS' THEN 1 ELSE 0 END) AS lulus,
    SUM(CASE WHEN status = 'TIDAK LULUS' THEN 1 ELSE 0 END) AS tidak,
    SUM(CASE WHEN status = 'DITUNDA' THEN 1 ELSE 0 END) AS tunda,
    SUM(CASE WHEN dilihat > 0 THEN 1 ELSE 0 END) AS sudah,
    SUM(dilihat) AS total_lihat
    FROM siswa") ?? [];
$total = (int)($tot['total'] ?? 0);
$pct = fn($n) => $total > 0 ? round((int)$n / $total * 100, 1) : 0;
$perKelas = rows("SELECT COALESCE(NULLIF(kelas, ''), '(tanpa kelas)') AS kelas, COUNT(*) AS total,
    SUM(CASE WHEN status = 'LULUS' THEN 1 ELSE 0 END) AS lulus,
    SUM(CASE WHEN status = 'TIDAK LULUS' THEN 1 ELSE 0 END) AS tidak,
    SUM(CASE WHEN status = 'DITUNDA' THEN 1 ELSE 0 END) AS tunda,
    SUM(CASE WHEN dilihat > 0 THEN 1 ELSE 0 END) AS sudah
    FROM siswa GROUP BY COALESCE(NULLIF(kelas, ''), '(tanpa kelas)') ORDER BY kelas");
$hariIni = now_dt()->format('Y-m-d');
$akses = row("SELECT SUM(CASE WHEN hasil = 'ok' THEN 1 ELSE 0 END) AS ok,
    SUM(CASE WHEN hasil = 'gagal' THEN 1 ELSE 0 END) AS gagal,
    SUM(CASE WHEN hasil = 'blokir' THEN 1 ELSE 0 END) AS blokir
    FROM log_akses WHERE waktu >= ?", [$hariIni . ' 00:00:00']) ?? [];
$recent = rows("SELECT l.*, s.nama, s.kelas FROM log_akses l LEFT JOIN siswa s ON s.id = l.siswa_id
    WHERE l.hasil IN ('ok', 'gagal', 'blokir') ORDER BY l.id DESC LIMIT 8");

$warnings = [];
if (is_file(APP_ROOT . '/install.php')) {
    $warnings[] = 'File <b>install.php</b> masih ada. Hapus file tersebut dari folder website demi keamanan.';
}
if ($total === 0) {
    $warnings[] = 'Belum ada data siswa. Tambahkan lewat menu <a href="' . e(admin_url('impor')) . '">Impor Data</a> atau <a href="' . e(admin_url('siswa_form')) . '">Tambah Siswa</a>.';
}
if (!$st['open']) {
    $warnings[] = 'Waktu buka pengumuman belum diatur. Atur di <a href="' . e(admin_url('pengaturan')) . '">Pengaturan</a>.';
}
if ($s['mode_verifikasi'] === 'nis_password') {
    $tanpa = (int)val("SELECT COUNT(*) FROM siswa WHERE password IS NULL OR password = '' OR nis IS NULL OR nis = ''");
    if ($tanpa > 0) {
        $warnings[] = $tanpa . ' siswa belum punya NIS atau password, sehingga tidak bisa login. Buka <a href="' . e(admin_url('kartu')) . '">Kartu Login</a> untuk membuat password.';
    }
}
if (!is_https()) {
    $warnings[] = 'Situs belum memakai HTTPS. Aktifkan SSL (Let\'s Encrypt) di aaPanel agar data siswa terlindungi.';
}

admin_header('Dashboard', 'dashboard');
foreach ($warnings as $w): ?>
    <div class="alert alert-warning"><?= icon('alert', 18) ?> <span><?= $w ?></span></div>
<?php endforeach; ?>

<section class="panel hero-panel state-<?= e($st['state']) ?>">
    <div>
        <div class="kicker">Status pengumuman</div>
        <?php if ($st['state'] === 'belum'): ?>
            <h2>Dibuka dalam <span data-countdown-mini data-target="<?= $st['open'] ? ms($st['open']) : 0 ?>" data-now="<?= ms($st['now']) ?>">…</span></h2>
            <p><?= $st['open'] ? e(tgl_indo($st['open'], true, true)) : 'Jadwal belum diatur' ?></p>
        <?php elseif ($st['state'] === 'buka'): ?>
            <h2>Pengumuman sedang dibuka</h2>
            <p>Sejak <?= e(tgl_indo($st['open'], true, true)) ?><?= $st['close'] ? ' sampai ' . e(tgl_indo($st['close'], true, true)) : '' ?></p>
        <?php else: ?>
            <h2>Pengumuman sudah ditutup</h2>
            <p>Ditutup <?= e(tgl_indo($st['close'], true, true)) ?></p>
        <?php endif; ?>
    </div>
    <div class="hero-actions">
        <a class="btn btn-light" href="<?= e(admin_url('pengaturan', ['tab' => 'jadwal'])) ?>"><?= icon('calendar', 16) ?> Ubah jadwal</a>
        <a class="btn btn-primary" href="<?= e(url_to('index.php?pratinjau=1')) ?>" target="_blank" rel="noopener"><?= icon('eye', 16) ?> Pratinjau</a>
    </div>
</section>

<div class="stat-grid">
    <div class="stat"><span class="stat-ic ic-blue"><?= icon('users', 20) ?></span><div><small>Total siswa</small><strong><?= $total ?></strong></div></div>
    <div class="stat"><span class="stat-ic ic-green"><?= icon('check', 20) ?></span><div><small>Lulus</small><strong><?= (int)($tot['lulus'] ?? 0) ?></strong><em><?= $pct($tot['lulus'] ?? 0) ?>%</em></div></div>
    <div class="stat"><span class="stat-ic ic-red"><?= icon('x', 20) ?></span><div><small>Tidak lulus</small><strong><?= (int)($tot['tidak'] ?? 0) ?></strong><em><?= $pct($tot['tidak'] ?? 0) ?>%</em></div></div>
    <div class="stat"><span class="stat-ic ic-amber"><?= icon('clock', 20) ?></span><div><small>Ditunda</small><strong><?= (int)($tot['tunda'] ?? 0) ?></strong><em><?= $pct($tot['tunda'] ?? 0) ?>%</em></div></div>
</div>

<div class="grid-2">
    <section class="panel">
        <h3>Siswa yang sudah melihat hasil</h3>
        <div class="big-progress">
            <div class="bp-num"><?= (int)($tot['sudah'] ?? 0) ?><small> / <?= $total ?></small></div>
            <div class="bar"><span style="width: <?= $pct($tot['sudah'] ?? 0) ?>%"></span></div>
            <p class="muted"><?= $pct($tot['sudah'] ?? 0) ?>% siswa sudah membuka hasilnya · total <?= (int)($tot['total_lihat'] ?? 0) ?> kali dilihat</p>
        </div>
        <div class="mini-stats">
            <div><strong><?= (int)($akses['ok'] ?? 0) ?></strong><small>Cek berhasil hari ini</small></div>
            <div><strong><?= (int)($akses['gagal'] ?? 0) ?></strong><small>Cek gagal hari ini</small></div>
            <div><strong><?= (int)($akses['blokir'] ?? 0) ?></strong><small>Diblokir hari ini</small></div>
        </div>
    </section>
    <section class="panel">
        <div class="panel-head"><h3>Akses terbaru</h3><a href="<?= e(admin_url('log')) ?>" class="link">Semua log →</a></div>
        <?php if (!$recent): ?>
            <p class="muted">Belum ada akses.</p>
        <?php else: ?>
            <ul class="feed">
                <?php foreach ($recent as $r): ?>
                    <li>
                        <span class="badge badge-<?= $r['hasil'] === 'ok' ? 'ok' : ($r['hasil'] === 'gagal' ? 'no' : 'warn') ?>"><?= e($r['hasil'] === 'ok' ? 'Berhasil' : ($r['hasil'] === 'gagal' ? 'Gagal' : 'Blokir')) ?></span>
                        <div><strong><?= e($r['nama'] ?? $r['kunci']) ?></strong><small><?= e($r['kelas'] ?? '') ?> · <?= e(substr($r['waktu'], 0, 16)) ?> · <?= e($r['ip']) ?></small></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<section class="panel">
    <h3>Rekap per kelas</h3>
    <?php if (!$perKelas): ?>
        <p class="muted">Belum ada data.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Kelas</th><th class="num">Siswa</th><th class="num">Lulus</th><th class="num">Tidak lulus</th><th class="num">Ditunda</th><th>Sudah melihat</th></tr></thead>
                <tbody>
                <?php foreach ($perKelas as $k): $p = (int)$k['total'] > 0 ? round((int)$k['sudah'] / (int)$k['total'] * 100) : 0; ?>
                    <tr>
                        <td><a href="<?= e(admin_url('siswa', ['kelas' => $k['kelas']])) ?>"><?= e($k['kelas']) ?></a></td>
                        <td class="num"><?= (int)$k['total'] ?></td>
                        <td class="num"><?= (int)$k['lulus'] ?></td>
                        <td class="num"><?= (int)$k['tidak'] ?></td>
                        <td class="num"><?= (int)$k['tunda'] ?></td>
                        <td><div class="bar bar-sm"><span style="width: <?= $p ?>%"></span></div><small class="muted"><?= (int)$k['sudah'] ?> (<?= $p ?>%)</small></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php
admin_footer();
