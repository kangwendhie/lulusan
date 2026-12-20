<?php
declare(strict_types=1);

if (current_admin()) {
    redirect(admin_url());
}

$err = null;
$username = '';
if (is_post()) {
    $username = str_cut(input_str('username'), 60);
    if (failed_attempts('login_gagal', 15) >= 8) {
        $err = 'Terlalu banyak percobaan masuk. Coba lagi dalam 15 menit.';
    } elseif (admin_login($username, (string)($_POST['password'] ?? ''))) {
        redirect(admin_url());
    } else {
        log_akses(null, $username, 'login_gagal');
        $err = 'Username atau password salah.';
    }
}

$s = settings();
admin_header('Masuk');
?>
<div class="auth-card">
    <div class="auth-brand">
        <?php if (upload_url($s['logo']) !== ''): ?>
            <img src="<?= e(upload_url($s['logo'])) ?>" alt="">
        <?php else: ?>
            <span class="side-logo"><?= icon('cap', 26) ?></span>
        <?php endif; ?>
        <h1>Panel Admin</h1>
        <p><?= e($s['judul']) ?> · <?= e($s['nama_sekolah']) ?></p>
    </div>
    <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
    <form method="post" action="<?= e(admin_url('login')) ?>" class="stack">
        <?= csrf_field() ?>
        <label class="fld"><span>Username</span>
            <input type="text" name="username" value="<?= e($username) ?>" required autofocus autocomplete="username">
        </label>
        <label class="fld"><span>Password</span>
            <input type="password" name="password" required autocomplete="current-password">
        </label>
        <button type="submit" class="btn btn-primary btn-block">Masuk</button>
    </form>
    <p class="auth-foot"><a href="<?= e(url_to('index.php')) ?>">← Kembali ke halaman pengumuman</a></p>
</div>
<?php
admin_footer();
