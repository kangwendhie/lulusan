<?php
/**
 * Installer Pengumuman Kelulusan.
 * Membuat database SQLite, pengaturan awal, dan akun admin.
 * HAPUS FILE INI SETELAH INSTALASI SELESAI.
 */
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

send_security_headers();
no_cache();

$installed = is_installed();
$checks = [
    ['PHP 8.0 atau lebih baru', PHP_VERSION_ID >= 80000, 'Versi terpasang: ' . PHP_VERSION, true],
    ['Ekstensi pdo_sqlite', extension_loaded('pdo_sqlite'), 'Aktifkan di aaPanel: App Store → PHP → Setting → Install extensions', true],
    ['Folder storage/ dapat ditulis', is_dir(STORAGE_DIR) && is_writable(STORAGE_DIR), 'Atur owner www dan permission 755 pada folder storage/', true],
    ['Folder uploads/ dapat ditulis', is_dir(UPLOAD_DIR) && is_writable(UPLOAD_DIR), 'Atur owner www dan permission 755 pada folder uploads/', true],
    ['Ekstensi mbstring', extension_loaded('mbstring'), 'Disarankan (untuk huruf kapital nama dengan aksen)', false],
    ['Ekstensi zip', class_exists('ZipArchive'), 'Disarankan, untuk impor file Excel .xlsx (tanpa ini tetap bisa impor CSV)', false],
];
$sqliteVer = '';
if (extension_loaded('pdo_sqlite')) {
    try {
        $sqliteVer = (string)(new PDO('sqlite::memory:'))->query('SELECT sqlite_version()')->fetchColumn();
        $checks[] = ['SQLite 3.7.11 atau lebih baru', version_compare($sqliteVer, '3.7.11', '>='), 'Versi: ' . $sqliteVer, true];
    } catch (Throwable) {
    }
}
$ready = !array_filter($checks, fn($c) => $c[3] && !$c[1]);

$errors = [];
$done = false;
$deleted = false;
$v = [
    'nama_sekolah' => input_str('nama_sekolah', 'SMA Negeri 1 Contoh'),
    'tahun_pelajaran' => input_str('tahun_pelajaran', default_settings()['tahun_pelajaran']),
    'waktu_buka' => input_str('waktu_buka', default_settings()['waktu_buka']),
    'zona_waktu' => input_str('zona_waktu', 'Asia/Jakarta'),
    'admin_nama' => input_str('admin_nama', 'Administrator'),
    'admin_user' => strtolower(input_str('admin_user', 'admin')),
    'contoh' => is_post() ? isset($_POST['contoh']) : true,
];

if (!$installed && $ready && is_post()) {
    $pass = (string)($_POST['admin_pass'] ?? '');
    if ($v['nama_sekolah'] === '') {
        $errors[] = 'Nama sekolah wajib diisi.';
    }
    if (!isset(zona_list()[$v['zona_waktu']])) {
        $v['zona_waktu'] = 'Asia/Jakarta';
    }
    if (!DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $v['waktu_buka'])) {
        $errors[] = 'Isi waktu buka pengumuman dengan benar.';
    }
    if (!preg_match('/^[a-z0-9._-]{3,40}$/', $v['admin_user'])) {
        $errors[] = 'Username admin 3–40 karakter (huruf kecil, angka, titik, garis bawah, strip).';
    }
    if (strlen($pass) < 8) {
        $errors[] = 'Password admin minimal 8 karakter.';
    } elseif ($pass !== (string)($_POST['admin_pass2'] ?? '')) {
        $errors[] = 'Konfirmasi password tidak sama.';
    }

    if (!$errors) {
        $dbName = 'data-' . bin2hex(random_bytes(8)) . '.sqlite';
        $file = STORAGE_DIR . '/' . $dbName;
        try {
            $pdo = db_connect($file);
            db_create_schema($pdo);
            $pdo->beginTransaction();
            $set = $pdo->prepare('INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)');
            $values = array_merge(default_settings(), [
                'nama_sekolah' => $v['nama_sekolah'],
                'tahun_pelajaran' => $v['tahun_pelajaran'],
                'waktu_buka' => $v['waktu_buka'],
                'zona_waktu' => $v['zona_waktu'],
                'skl_tanggal' => substr($v['waktu_buka'], 0, 10),
                'schema_version' => (string)SCHEMA_VERSION,
            ]);
            foreach ($values as $k => $val) {
                $set->execute([$k, (string)$val]);
            }
            $now = (new DateTimeImmutable('now', new DateTimeZone($v['zona_waktu'])))->format('Y-m-d H:i:s');
            $pdo->prepare('INSERT INTO admins (nama, username, password, created_at) VALUES (?, ?, ?, ?)')
                ->execute([$v['admin_nama'] ?: 'Administrator', $v['admin_user'], password_hash($pass, PASSWORD_DEFAULT), $now]);
            if ($v['contoh']) {
                require __DIR__ . '/app/seed.php';
                seed_contoh($pdo, $now);
            }
            $pdo->commit();
            $pdo = null;
            write_config(['db' => $dbName, 'installed_at' => $now, 'version' => APP_VERSION]);
            $done = true;
            $deleted = @unlink(__FILE__);
        } catch (Throwable $ex) {
            $errors[] = 'Instalasi gagal: ' . $ex->getMessage();
            @unlink($file);
            @unlink($file . '-wal');
            @unlink($file . '-shm');
        }
    }
}
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Instalasi · Pengumuman Kelulusan</title>
<link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
<style>
.install { max-width: 760px; margin: 0 auto; padding: 2rem 1rem 3rem; }
.install-head { text-align: center; margin-bottom: 1.5rem; }
.install-head .side-logo { width: 64px; height: 64px; margin: 0 auto .8rem; border-radius: 18px; }
.install-head h1 { margin: 0; font-size: 1.6rem; letter-spacing: -.02em; }
.install-head p { margin: .3rem 0 0; color: var(--muted); }
.checks { list-style: none; margin: 0; padding: 0; display: grid; gap: .45rem; }
.checks li { display: flex; gap: .6rem; align-items: flex-start; }
.checks .st { width: 22px; height: 22px; border-radius: 50%; display: grid; place-items: center; color: #fff; flex: none; font-size: .75rem; font-weight: 800; margin-top: .1rem; }
.st-ok { background: var(--ok); } .st-no { background: var(--no); } .st-warn { background: var(--warn); }
.checks small { display: block; color: var(--muted); }
</style>
</head>
<body class="auth">
<div class="install">
    <div class="install-head">
        <span class="side-logo"><?= icon('cap', 30) ?></span>
        <h1>Instalasi Pengumuman Kelulusan</h1>
        <p>Versi <?= e(APP_VERSION) ?> · PHP + SQLite</p>
    </div>

<?php if ($done): ?>
    <div class="panel stack">
        <div class="alert alert-success"><?= icon('check', 18) ?> <span><b>Instalasi berhasil!</b> Database SQLite sudah dibuat di folder <code>storage/</code>.</span></div>
        <?php if ($deleted): ?>
            <p>File <code>install.php</code> sudah dihapus otomatis.</p>
        <?php else: ?>
            <div class="alert alert-warning"><?= icon('alert', 18) ?> <span><b>Penting:</b> hapus file <code>install.php</code> dari folder website lewat menu <i>Files</i> di aaPanel.</span></div>
        <?php endif; ?>
        <p>Langkah berikutnya: masuk ke panel admin, lengkapi <b>Pengaturan</b>, lalu <b>Impor Data</b> siswa.</p>
        <div class="form-actions">
            <a class="btn btn-primary" href="<?= e(url_to('admin/index.php')) ?>">Masuk panel admin</a>
            <a class="btn btn-light" href="<?= e(url_to('index.php')) ?>">Lihat halaman pengumuman</a>
        </div>
    </div>

<?php elseif ($installed): ?>
    <div class="panel stack">
        <div class="alert alert-info">Aplikasi sudah terpasang. Installer dikunci agar data tidak tertimpa.</div>
        <p>Hapus file <code>install.php</code> dari server. Untuk memasang ulang dari awal, hapus file <code>storage/config.php</code> beserta file <code>storage/data-*.sqlite</code>, lalu buka halaman ini lagi.</p>
        <div class="form-actions"><a class="btn btn-primary" href="<?= e(url_to('admin/index.php')) ?>">Ke panel admin</a></div>
    </div>

<?php else: ?>
    <section class="panel">
        <h3>1. Pemeriksaan server</h3>
        <ul class="checks">
            <?php foreach ($checks as [$label, $ok, $hint, $required]): ?>
                <li><span class="st <?= $ok ? 'st-ok' : ($required ? 'st-no' : 'st-warn') ?>"><?= $ok ? '✓' : ($required ? '✕' : '!') ?></span>
                    <div><b><?= e($label) ?></b><?= $ok ? '' : '<small>' . e($hint) . '</small>' ?><?= $ok && str_starts_with($hint, 'Versi') ? '<small>' . e($hint) . '</small>' : '' ?></div></li>
            <?php endforeach; ?>
        </ul>
        <?php if (!$ready): ?>
            <div class="alert alert-danger" style="margin-top:1rem">Perbaiki item bertanda ✕ lalu muat ulang halaman ini.</div>
        <?php endif; ?>
    </section>

    <?php if ($ready): ?>
        <?php if ($errors): ?>
            <div class="alert alert-danger"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post" class="panel form-grid" autocomplete="off">
            <h3 class="span-2">2. Data sekolah</h3>
            <label class="fld span-2"><span>Nama sekolah <i>*</i></span><input type="text" name="nama_sekolah" value="<?= e($v['nama_sekolah']) ?>" required></label>
            <label class="fld"><span>Tahun pelajaran</span><input type="text" name="tahun_pelajaran" value="<?= e($v['tahun_pelajaran']) ?>"></label>
            <label class="fld"><span>Zona waktu</span>
                <select name="zona_waktu"><?php foreach (zona_list() as $k => $lbl): ?><option value="<?= e($k) ?>" <?= $v['zona_waktu'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?></select>
            </label>
            <label class="fld span-2"><span>Waktu pengumuman dibuka <i>*</i></span><input type="datetime-local" name="waktu_buka" value="<?= e($v['waktu_buka']) ?>" required><small class="hint">Bisa diubah kapan saja dari panel admin.</small></label>

            <h3 class="span-2">3. Akun admin</h3>
            <label class="fld"><span>Nama</span><input type="text" name="admin_nama" value="<?= e($v['admin_nama']) ?>"></label>
            <label class="fld"><span>Username <i>*</i></span><input type="text" name="admin_user" value="<?= e($v['admin_user']) ?>" required></label>
            <label class="fld"><span>Password <i>*</i></span><input type="password" name="admin_pass" required minlength="8" autocomplete="new-password"></label>
            <label class="fld"><span>Ulangi password <i>*</i></span><input type="password" name="admin_pass2" required minlength="8" autocomplete="new-password"></label>

            <label class="check span-2"><input type="checkbox" name="contoh" value="1" <?= $v['contoh'] ? 'checked' : '' ?>> Isi dengan 12 data siswa contoh (bisa dihapus nanti dari menu Backup &amp; Reset)</label>
            <div class="form-actions span-2"><button class="btn btn-primary">Pasang sekarang</button></div>
        </form>
    <?php endif; ?>
<?php endif; ?>
</div>
</body>
</html>
