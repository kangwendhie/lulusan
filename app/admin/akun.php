<?php
declare(strict_types=1);

$errors = [];
if (is_post()) {
    $nama = input_str('nama');
    $username = strtolower(input_str('username'));
    $lama = (string)($_POST['password_lama'] ?? '');
    $baru = (string)($_POST['password_baru'] ?? '');
    $ulang = (string)($_POST['password_ulang'] ?? '');
    $me = row('SELECT * FROM admins WHERE id = ?', [$ADMIN['id']]);
    if (!password_verify($lama, $me['password'])) {
        $errors[] = 'Password saat ini salah.';
    }
    if ($nama === '') {
        $errors[] = 'Nama wajib diisi.';
    }
    if (!preg_match('/^[a-z0-9._-]{3,40}$/', $username)) {
        $errors[] = 'Username 3–40 karakter: huruf kecil, angka, titik, garis bawah, atau strip.';
    } elseif (val('SELECT id FROM admins WHERE username = ? AND id <> ?', [$username, $ADMIN['id']])) {
        $errors[] = 'Username sudah dipakai.';
    }
    if ($baru !== '' && strlen($baru) < 8) {
        $errors[] = 'Password baru minimal 8 karakter.';
    }
    if ($baru !== $ulang) {
        $errors[] = 'Konfirmasi password baru tidak sama.';
    }
    if (!$errors) {
        q('UPDATE admins SET nama = ?, username = ? WHERE id = ?', [$nama, $username, $ADMIN['id']]);
        if ($baru !== '') {
            q('UPDATE admins SET password = ? WHERE id = ?', [password_hash($baru, PASSWORD_DEFAULT), $ADMIN['id']]);
            session_regenerate_id(true);
        }
        flash('success', 'Akun diperbarui.');
        redirect(admin_url('akun'));
    }
}

admin_header('Akun Admin', 'akun');
if ($errors): ?>
    <div class="alert alert-danger"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<form method="post" action="<?= e(admin_url('akun')) ?>" class="panel form-grid narrow">
    <?= csrf_field() ?>
    <label class="fld span-2"><span>Nama</span><input type="text" name="nama" value="<?= e(input_str('nama', $ADMIN['nama'])) ?>" required></label>
    <label class="fld span-2"><span>Username</span><input type="text" name="username" value="<?= e(input_str('username', $ADMIN['username'])) ?>" required autocomplete="username"></label>
    <label class="fld"><span>Password baru</span><input type="password" name="password_baru" autocomplete="new-password" placeholder="kosongkan bila tidak diganti"></label>
    <label class="fld"><span>Ulangi password baru</span><input type="password" name="password_ulang" autocomplete="new-password"></label>
    <label class="fld span-2"><span>Password saat ini <i>*</i></span><input type="password" name="password_lama" required autocomplete="current-password"></label>
    <div class="form-actions span-2"><button class="btn btn-primary">Simpan</button></div>
    <p class="hint span-2">Terakhir masuk: <?= e($ADMIN['last_login'] ?: '–') ?></p>
</form>
<?php
admin_footer();
