<?php
declare(strict_types=1);

if (input_str('unduh') === '1') {
    // Salin database ke file sementara yang konsisten lalu kirim ke browser.
    $tmp = STORAGE_DIR . '/backup-' . bin2hex(random_bytes(6)) . '.sqlite';
    $ok = false;
    try {
        db()->exec('VACUUM INTO ' . db()->quote($tmp)); // SQLite 3.27+
        $ok = is_file($tmp);
    } catch (Throwable) {
        $ok = false;
    }
    if (!$ok) {
        try {
            db()->query('PRAGMA wal_checkpoint(FULL)')->fetchAll();
        } catch (Throwable) {
        }
        $ok = @copy(db_file(), $tmp);
    }
    if (!$ok) {
        flash('danger', 'Gagal membuat backup. Pastikan folder storage/ bisa ditulis.');
        redirect(admin_url('data'));
    }
    header('Content-Type: application/vnd.sqlite3');
    header('Content-Disposition: attachment; filename="backup-kelulusan-' . now_dt()->format('Ymd-His') . '.sqlite"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    @unlink($tmp);
    exit;
}

if (is_post()) {
    $aksi = input_str('aksi');
    if ($aksi === 'pulihkan') {
        $f = $_FILES['file'] ?? null;
        try {
            if (!$f || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
                throw new RuntimeException('Pilih file backup (.sqlite).');
            }
            $head = (string)file_get_contents($f['tmp_name'], false, null, 0, 16);
            if ($head !== "SQLite format 3\0") {
                throw new RuntimeException('File bukan database SQLite yang valid.');
            }
            $test = new PDO('sqlite:' . $f['tmp_name'], null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            foreach (['settings', 'admins', 'siswa', 'log_akses'] as $t) {
                if (!$test->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name = " . $test->quote($t))->fetchColumn()) {
                    throw new RuntimeException('File backup tidak berisi tabel "' . $t . '".');
                }
            }
            if (!(int)$test->query('SELECT COUNT(*) FROM admins')->fetchColumn()) {
                throw new RuntimeException('File backup tidak berisi akun admin.');
            }
            $test = null;
            // simpan sebagai file database baru, lalu arahkan config ke file tersebut
            $newName = 'data-' . bin2hex(random_bytes(8)) . '.sqlite';
            if (!move_uploaded_file($f['tmp_name'], STORAGE_DIR . '/' . $newName)) {
                throw new RuntimeException('Folder storage/ tidak dapat ditulis.');
            }
            $cfg = app_config();
            $oldName = $cfg['db'] ?? '';
            $cfg['db'] = $newName;
            write_config($cfg);
            foreach (['', '-wal', '-shm'] as $suf) {
                if ($oldName !== '' && is_file(STORAGE_DIR . '/' . $oldName . $suf)) {
                    @rename(STORAGE_DIR . '/' . $oldName . $suf, STORAGE_DIR . '/' . $oldName . $suf . '.lama');
                }
            }
            admin_logout();
            flash('success', 'Database dipulihkan dari backup. Silakan masuk dengan akun yang ada di backup tersebut.');
            redirect(admin_url('login'));
        } catch (Throwable $ex) {
            flash('danger', $ex->getMessage());
        }
    } elseif ($aksi === 'reset_lihat') {
        q('UPDATE siswa SET dilihat = 0, dilihat_pertama = NULL, dilihat_terakhir = NULL');
        flash('success', 'Riwayat "sudah melihat" semua siswa direset.');
    } elseif ($aksi === 'hapus_log') {
        q('DELETE FROM log_akses');
        flash('success', 'Semua log akses dihapus.');
    } elseif ($aksi === 'hapus_siswa') {
        if (input_str('konfirmasi') !== 'HAPUS') {
            flash('danger', 'Ketik HAPUS untuk mengonfirmasi.');
        } else {
            q('DELETE FROM siswa');
            q('DELETE FROM log_akses');
            flash('success', 'Semua data siswa dan log dihapus.');
        }
    }
    redirect(admin_url('data'));
}

$size = is_file(db_file()) ? filesize(db_file()) : 0;
admin_header('Backup & Reset', 'data');
?>
<div class="grid-2">
    <section class="panel stack">
        <h3><?= icon('download', 18) ?> Backup</h3>
        <p class="muted">Unduh seluruh database (pengaturan, akun admin, data siswa, log) dalam satu file <code>.sqlite</code>. Ukuran saat ini <?= number_format($size / 1024, 1, ',', '.') ?> KB.</p>
        <p><a class="btn btn-primary" href="<?= e(admin_url('data', ['unduh' => 1])) ?>"><?= icon('download', 16) ?> Unduh backup</a>
            <a class="btn btn-light" href="<?= e(admin_url('ekspor')) ?>">Ekspor data siswa (CSV)</a></p>
    </section>
    <form method="post" action="<?= e(admin_url('data')) ?>" enctype="multipart/form-data" class="panel stack" data-confirm="Pulihkan database dari file ini? Data saat ini akan diganti.">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="pulihkan">
        <h3><?= icon('upload', 18) ?> Pulihkan</h3>
        <p class="muted">Ganti database dengan file backup. Database lama disimpan di folder <code>storage/</code> dengan akhiran <code>.lama</code>.</p>
        <input type="file" name="file" accept=".sqlite,.db" required>
        <div><button class="btn btn-light"><?= icon('upload', 16) ?> Pulihkan dari backup</button></div>
    </form>
</div>

<section class="panel danger-zone open">
    <h3><?= icon('alert', 18) ?> Reset</h3>
    <div class="reset-list">
        <div>
            <div><b>Reset riwayat dilihat</b><p class="muted">Semua siswa kembali berstatus "belum melihat" (cocok setelah uji coba).</p></div>
            <?= post_button(admin_url('data'), ['aksi' => 'reset_lihat'], 'Reset', 'btn-light', 'Reset riwayat dilihat semua siswa?') ?>
        </div>
        <div>
            <div><b>Hapus semua log akses</b><p class="muted">Termasuk catatan percobaan gagal yang dipakai untuk pembatasan.</p></div>
            <?= post_button(admin_url('data'), ['aksi' => 'hapus_log'], 'Hapus log', 'btn-light', 'Hapus semua log akses?') ?>
        </div>
        <form method="post" action="<?= e(admin_url('data')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="hapus_siswa">
            <div><b>Hapus semua data siswa</b><p class="muted">Pengaturan dan akun admin tetap. Ketik <b>HAPUS</b> untuk konfirmasi.</p></div>
            <div class="row-form"><input type="text" name="konfirmasi" placeholder="HAPUS" required autocomplete="off"><button class="btn btn-danger">Hapus</button></div>
        </form>
    </div>
</section>
<?php
admin_footer();
