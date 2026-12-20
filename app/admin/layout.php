<?php
/**
 * Tata letak panel admin.
 */
declare(strict_types=1);

function admin_nav(): array
{
    return [
        'dashboard' => ['Dashboard', 'home'],
        'siswa' => ['Data Siswa', 'users'],
        'impor' => ['Impor Data', 'upload'],
        'pengaturan' => ['Pengaturan', 'settings'],
        'skl' => ['Cetak SKL', 'printer'],
        'kartu' => ['Kartu Login', 'key'],
        'log' => ['Log Akses', 'list'],
        'data' => ['Backup & Reset', 'database'],
        'akun' => ['Akun Admin', 'user'],
    ];
}

function admin_header(string $title, string $active = ''): void
{
    $admin = current_admin();
    $s = settings();
    $st = announce_state();
    $stLabel = ['belum' => ['Belum dibuka', 'warn'], 'buka' => ['Sedang dibuka', 'ok'], 'tutup' => ['Ditutup', 'muted']][$st['state']];
    ?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · Admin Pengumuman Kelulusan</title>
<link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
</head>
<body class="<?= $admin ? 'has-side' : 'auth' ?>">
<?php if ($admin): ?>
<aside class="side" id="side">
    <div class="side-brand">
        <?php if (upload_url($s['logo']) !== ''): ?>
            <img src="<?= e(upload_url($s['logo'])) ?>" alt="">
        <?php else: ?>
            <span class="side-logo"><?= icon('cap', 20) ?></span>
        <?php endif; ?>
        <div>
            <strong>Kelulusan</strong>
            <small><?= e($s['nama_sekolah']) ?></small>
        </div>
    </div>
    <nav>
        <?php foreach (admin_nav() as $key => [$label, $ic]): ?>
            <a href="<?= e(admin_url($key)) ?>" class="<?= $active === $key ? 'active' : '' ?>"><?= icon($ic, 18) ?> <?= e($label) ?></a>
        <?php endforeach; ?>
        <hr>
        <a href="<?= e(url_to('index.php')) ?>" target="_blank" rel="noopener"><?= icon('external', 18) ?> Lihat Halaman</a>
        <a href="<?= e(url_to('index.php?pratinjau=1')) ?>" target="_blank" rel="noopener"><?= icon('eye', 18) ?> Pratinjau Cek</a>
    </nav>
    <form method="post" action="<?= e(admin_url('logout')) ?>" class="side-foot">
        <?= csrf_field() ?>
        <div class="who"><span class="who-av"><?= e(initials($admin['nama'])) ?></span><div><strong><?= e($admin['nama']) ?></strong><small>@<?= e($admin['username']) ?></small></div></div>
        <button type="submit" class="btn btn-light btn-sm" title="Keluar"><?= icon('logout', 16) ?></button>
    </form>
</aside>
<div class="side-backdrop" data-side-close></div>
<div class="main">
    <header class="top">
        <button type="button" class="btn btn-light btn-icon menu-btn" data-side-toggle aria-label="Menu"><?= icon('menu', 20) ?></button>
        <h1><?= e($title) ?></h1>
        <span class="chip chip-<?= $stLabel[1] ?>" title="Status pengumuman"><span class="dot"></span><?= e($stLabel[0]) ?></span>
    </header>
    <div class="content">
<?php else: ?>
<div class="auth-wrap">
<?php endif; ?>
    <?php foreach (flashes() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>" data-dismiss><?= e($f['msg']) ?></div>
    <?php endforeach;
}

function admin_footer(): void
{
    $admin = current_admin();
    if ($admin): ?>
    </div>
    <footer class="foot">Pengumuman Kelulusan v<?= e(APP_VERSION) ?> · PHP <?= e(PHP_VERSION) ?> · SQLite <?= e((string)db()->query('SELECT sqlite_version()')->fetchColumn()) ?></footer>
</div>
<?php else: ?>
</div>
<?php endif; ?>
<script src="<?= e(asset('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
<?php
}

/** Tombol POST kecil (hapus, dll.) dengan konfirmasi. */
function post_button(string $action, array $fields, string $label, string $class = 'btn-light', string $confirm = ''): string
{
    $h = '<form method="post" action="' . e($action) . '" class="inline"' . ($confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . csrf_field();
    foreach ($fields as $k => $v) {
        $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
    return $h . '<button type="submit" class="btn btn-sm ' . e($class) . '">' . $label . '</button></form>';
}

function pagination(int $total, int $page, int $per, array $params, string $pageKey = 'page'): string
{
    $pages = (int)ceil($total / max(1, $per));
    if ($pages <= 1) {
        return '';
    }
    $h = '<nav class="pager">';
    $mk = function (int $n, string $label, bool $active = false, bool $disabled = false) use ($params, $pageKey): string {
        if ($disabled) {
            return '<span class="disabled">' . $label . '</span>';
        }
        $url = admin_url($params['p'], array_merge(array_diff_key($params, ['p' => 1, $pageKey => 1]), [$pageKey => $n]));
        return '<a href="' . e($url) . '" class="' . ($active ? 'active' : '') . '">' . $label . '</a>';
    };
    $h .= $mk($page - 1, '‹', false, $page <= 1);
    $start = max(1, $page - 2);
    $end = min($pages, $page + 2);
    if ($start > 1) {
        $h .= $mk(1, '1') . ($start > 2 ? '<span class="gap">…</span>' : '');
    }
    for ($i = $start; $i <= $end; $i++) {
        $h .= $mk($i, (string)$i, $i === $page);
    }
    if ($end < $pages) {
        $h .= ($end < $pages - 1 ? '<span class="gap">…</span>' : '') . $mk($pages, (string)$pages);
    }
    $h .= $mk($page + 1, '›', false, $page >= $pages);
    return $h . '</nav>';
}
