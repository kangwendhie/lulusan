<?php
/**
 * Kartu login siswa (NIS + password): buat password massal dan cetak kartu.
 */
declare(strict_types=1);

$s = settings();
$kelas = input_str('kelas');

if (is_post()) {
    $aksi = input_str('aksi');
    $whereK = $kelas !== '' ? ' AND kelas = ?' : '';
    $parK = $kelas !== '' ? [$kelas] : [];
    if ($aksi === 'buat_kosong') {
        $ids = array_column(rows("SELECT id FROM siswa WHERE (password IS NULL OR password = '')$whereK", $parK), 'id');
    } elseif ($aksi === 'buat_semua') {
        if (input_str('konfirmasi') !== 'GANTI') {
            flash('danger', 'Ketik GANTI untuk membuat ulang semua password.');
            redirect(admin_url('kartu', array_filter(['kelas' => $kelas])));
        }
        $ids = array_column(rows("SELECT id FROM siswa WHERE 1 = 1$whereK", $parK), 'id');
    } else {
        $ids = [];
    }
    if ($ids) {
        $pdo = db();
        $pdo->beginTransaction();
        $st = $pdo->prepare('UPDATE siswa SET password = ?, updated_at = ? WHERE id = ?');
        foreach ($ids as $id) {
            $st->execute([generate_password(), now_str(), $id]);
        }
        $pdo->commit();
        flash('success', 'Password dibuat untuk ' . count($ids) . ' siswa.');
    } else {
        flash('info', 'Tidak ada siswa yang perlu dibuatkan password.');
    }
    redirect(admin_url('kartu', array_filter(['kelas' => $kelas])));
}

$where = $kelas !== '' ? 'WHERE kelas = ?' : '';
$par = $kelas !== '' ? [$kelas] : [];

/* --------------------------------------------------------- halaman cetak */
if (input_str('cetak') === '1') {
    $list = rows("SELECT * FROM siswa $where ORDER BY kelas, nama", $par);
    $site = (is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url_to('');
    $logo = $s['logo'] !== '' ? upload_url($s['logo']) : '';
    $open = parse_local($s['waktu_buka']);
    ?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kartu Login<?= $kelas !== '' ? ' ' . e($kelas) : '' ?></title>
<style>
@page { size: A4; margin: 10mm; }
* { box-sizing: border-box; }
body { margin: 0; font: 10pt/1.35 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: #0f172a; background: #e5e7eb; }
.bar { position: sticky; top: 0; display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: .7rem 1.2rem; background: #0f172a; color: #e2e8f0; font-size: 14px; }
.bar button { font: inherit; font-weight: 700; padding: .5rem 1rem; border: 0; border-radius: 9px; background: linear-gradient(110deg, #6366f1, #22d3ee); color: #fff; cursor: pointer; }
.page { width: 190mm; margin: 10mm auto; display: grid; grid-template-columns: 1fr 1fr; gap: 5mm; }
.card { height: 64mm; border: 1px dashed #94a3b8; border-radius: 4mm; padding: 4mm 5mm; background: #fff; display: flex; flex-direction: column; break-inside: avoid; page-break-inside: avoid; position: relative; overflow: hidden; }
.card::before { content: ""; position: absolute; inset: 0 0 auto 0; height: 3mm; background: linear-gradient(90deg, #4f46e5, #06b6d4); }
.head { display: flex; gap: 3mm; align-items: center; margin-top: 1mm; padding-bottom: 2mm; border-bottom: 1px solid #e2e8f0; }
.head img { width: 10mm; height: 10mm; object-fit: contain; }
.head b { display: block; font-size: 9.5pt; }
.head small { color: #64748b; font-size: 7.5pt; }
.name { font-weight: 800; font-size: 11pt; margin: 2mm 0 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.cls { color: #64748b; font-size: 8.5pt; }
.cred { display: grid; grid-template-columns: auto 1fr; gap: 1mm 3mm; margin: 2.5mm 0; padding: 2mm 3mm; background: #f1f5f9; border-radius: 2mm; }
.cred span { color: #64748b; font-size: 8.5pt; align-self: center; }
.cred code { font: 700 12.5pt/1.2 ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; letter-spacing: .06em; }
.foot { margin-top: auto; font-size: 7.5pt; color: #475569; }
.foot b { color: #0f172a; word-break: break-all; }
.none { color: #e11d48; font-size: 9pt; font-weight: 700; }
@media print { body { background: #fff; } .bar { display: none; } .page { margin: 0 auto; } }
</style>
</head>
<body>
<div class="bar"><span><b>Kartu Login</b> · <?= count($list) ?> siswa<?= $kelas !== '' ? ' · ' . e($kelas) : '' ?> · 8 kartu per halaman A4</span><button type="button" onclick="window.print()">Cetak / Simpan PDF</button></div>
<div class="page">
<?php foreach ($list as $r): ?>
    <div class="card">
        <div class="head">
            <?php if ($logo): ?><img src="<?= e($logo) ?>" alt=""><?php endif; ?>
            <div><b><?= e($s['nama_sekolah']) ?></b><small>Kartu Login <?= e($s['judul']) ?> · TP <?= e($s['tahun_pelajaran']) ?></small></div>
        </div>
        <div class="name"><?= e($r['nama']) ?></div>
        <div class="cls"><?= e(trim($r['kelas'] . ($r['jurusan'] ? ' · ' . $r['jurusan'] : ''), ' ·')) ?></div>
        <div class="cred">
            <span><?= e($s['label_nis']) ?></span><code><?= $r['nis'] !== null && $r['nis'] !== '' ? e($r['nis']) : '<i class="none">belum ada</i>' ?></code>
            <span>Password</span><code><?= (string)$r['password'] !== '' ? e($r['password']) : '<i class="none">belum ada</i>' ?></code>
        </div>
        <div class="foot">Buka <b><?= e($site) ?></b><?= $open ? '<br>mulai ' . e(tgl_indo($open, true, true)) : '' ?>. Jangan berikan kartu ini kepada orang lain.</div>
    </div>
<?php endforeach; ?>
</div>
</body>
</html>
<?php
    exit;
}

/* --------------------------------------------------------- halaman admin */
$kelasList = rows("SELECT COALESCE(kelas, '') AS kelas, COUNT(*) AS n,
    SUM(CASE WHEN password IS NULL OR password = '' THEN 1 ELSE 0 END) AS tanpa_pass,
    SUM(CASE WHEN nis IS NULL OR nis = '' THEN 1 ELSE 0 END) AS tanpa_nis
    FROM siswa GROUP BY COALESCE(kelas, '') ORDER BY kelas");
$sum = ['n' => 0, 'tanpa_pass' => 0, 'tanpa_nis' => 0];
foreach ($kelasList as $k) {
    foreach ($sum as $key => $_) {
        $sum[$key] += (int)$k[$key];
    }
}

admin_header('Kartu Login', 'kartu');
if ($s['mode_verifikasi'] !== 'nis_password'): ?>
    <div class="alert alert-info"><?= icon('info', 18) ?> <span>Mode verifikasi saat ini: <b><?= e(verif_modes()[$s['mode_verifikasi']] ?? $s['mode_verifikasi']) ?></b>. Password baru dipakai siswa setelah Anda memilih <b>NIS + password</b> di <a href="<?= e(admin_url('pengaturan', ['tab' => 'keamanan'])) ?>">Pengaturan → Verifikasi &amp; Keamanan</a>.</span></div>
<?php endif; ?>
<?php if ($sum['tanpa_nis'] > 0): ?>
    <div class="alert alert-warning"><?= icon('alert', 18) ?> <span><?= $sum['tanpa_nis'] ?> siswa belum punya NIS sehingga tidak bisa login dengan NIS + password. Lengkapi lewat <a href="<?= e(admin_url('impor')) ?>">Impor Data</a> atau ubah datanya satu per satu.</span></div>
<?php endif; ?>

<div class="stat-grid">
    <div class="stat"><span class="stat-ic ic-blue"><?= icon('users', 20) ?></span><div><small>Total siswa</small><strong><?= $sum['n'] ?></strong></div></div>
    <div class="stat"><span class="stat-ic ic-green"><?= icon('key', 20) ?></span><div><small>Sudah punya password</small><strong><?= $sum['n'] - $sum['tanpa_pass'] ?></strong></div></div>
    <div class="stat"><span class="stat-ic ic-amber"><?= icon('alert', 20) ?></span><div><small>Belum punya password</small><strong><?= $sum['tanpa_pass'] ?></strong></div></div>
    <div class="stat"><span class="stat-ic ic-red"><?= icon('user', 20) ?></span><div><small>Belum punya NIS</small><strong><?= $sum['tanpa_nis'] ?></strong></div></div>
</div>

<div class="grid-2">
    <section class="panel stack">
        <h3><?= icon('key', 18) ?> Buat password</h3>
        <p class="muted">Password berisi 6 huruf kecil/angka yang mudah dibaca (tanpa 0/o, 1/l/i). Password juga bisa diisi manual di data siswa atau lewat kolom <code>password</code> saat impor.</p>
        <form method="post" action="<?= e(admin_url('kartu')) ?>" class="row-form">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="buat_kosong">
            <select name="kelas" style="max-width: 220px"><option value="">Semua kelas</option><?php foreach ($kelasList as $k): if ($k['kelas'] === '') { continue; } ?><option value="<?= e($k['kelas']) ?>"><?= e($k['kelas']) ?></option><?php endforeach; ?></select>
            <button class="btn btn-primary"><?= icon('key', 16) ?> Buat untuk yang belum punya</button>
        </form>
        <details class="danger-zone">
            <summary><?= icon('refresh', 16) ?> Buat ulang password semua siswa</summary>
            <form method="post" action="<?= e(admin_url('kartu')) ?>" class="row-form">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="buat_semua">
                <p class="muted">Password lama tidak berlaku lagi dan kartu yang sudah dibagikan harus dicetak ulang. Ketik <b>GANTI</b> untuk melanjutkan.</p>
                <select name="kelas" style="max-width: 200px"><option value="">Semua kelas</option><?php foreach ($kelasList as $k): if ($k['kelas'] === '') { continue; } ?><option value="<?= e($k['kelas']) ?>"><?= e($k['kelas']) ?></option><?php endforeach; ?></select>
                <input type="text" name="konfirmasi" placeholder="GANTI" required autocomplete="off">
                <button class="btn btn-danger">Buat ulang</button>
            </form>
        </details>
    </section>

    <section class="panel">
        <h3><?= icon('printer', 18) ?> Cetak kartu login</h3>
        <p class="muted">8 kartu per halaman A4, berisi nama, kelas, NIS, password, dan alamat situs. Gunting lalu bagikan ke siswa, atau simpan sebagai PDF.</p>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Kelas</th><th class="num">Siswa</th><th class="num">Tanpa password</th><th></th></tr></thead>
                <tbody>
                <tr><td><b>Semua kelas</b></td><td class="num"><?= $sum['n'] ?></td><td class="num"><?= $sum['tanpa_pass'] ?></td><td class="right"><a class="btn btn-primary btn-sm" target="_blank" href="<?= e(admin_url('kartu', ['cetak' => 1])) ?>"><?= icon('printer', 15) ?> Cetak</a></td></tr>
                <?php foreach ($kelasList as $k): if ($k['kelas'] === '') { continue; } ?>
                    <tr><td><?= e($k['kelas']) ?></td><td class="num"><?= (int)$k['n'] ?></td><td class="num"><?= (int)$k['tanpa_pass'] ?: '–' ?></td><td class="right"><a class="btn btn-light btn-sm" target="_blank" href="<?= e(admin_url('kartu', ['cetak' => 1, 'kelas' => $k['kelas']])) ?>"><?= icon('printer', 15) ?> Cetak</a></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="hint">Daftar password juga ikut dalam <a href="<?= e(admin_url('ekspor')) ?>">ekspor CSV</a>.</p>
    </section>
</div>
<?php
admin_footer();
