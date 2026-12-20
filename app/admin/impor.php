<?php
declare(strict_types=1);

$templateCols = ['nomor_peserta', 'nisn', 'nis', 'password', 'nama', 'jk', 'tempat_lahir', 'tanggal_lahir', 'kelas', 'jurusan', 'nama_ortu', 'status', 'nilai', 'keterangan', 'tautan'];

if (input_str('template') === '1') {
    send_csv('template-data-kelulusan.csv', $templateCols, [
        ['12-001-001-8', '0081234567', '2101', 'k7m2qa', 'Ahmad Fauzi', 'L', 'Bandung', '15-03-2009', 'XII IPA 1', 'IPA', 'Budi Santoso', 'LULUS', '86,75', '', ''],
        ['12-001-002-7', '0087654321', '2102', '', 'Siti Aminah', 'P', 'Garut', '02-11-2008', 'XII IPS 1', 'IPS', 'Hasan', 'TIDAK LULUS', '', 'Silakan temui wali kelas.', ''],
    ]);
}

/** Nama kolom alternatif yang sering dipakai sekolah. */
$alias = [
    'no_peserta' => 'nomor_peserta', 'nomor_ujian' => 'nomor_peserta', 'no_ujian' => 'nomor_peserta', 'nopes' => 'nomor_peserta', 'nomor' => 'nomor_peserta',
    'no_induk' => 'nis', 'nipd' => 'nis', 'nomor_induk' => 'nis',
    'nama_lengkap' => 'nama', 'nama_siswa' => 'nama', 'nama_peserta' => 'nama', 'nama_peserta_didik' => 'nama',
    'l_p' => 'jk', 'lp' => 'jk', 'jenis_kelamin' => 'jk', 'gender' => 'jk',
    'tempat' => 'tempat_lahir', 'tmp_lahir' => 'tempat_lahir', 'tgl_lahir' => 'tanggal_lahir', 'tanggal' => 'tanggal_lahir', 'tgl' => 'tanggal_lahir',
    'rombel' => 'kelas', 'rombongan_belajar' => 'kelas',
    'program' => 'jurusan', 'kompetensi_keahlian' => 'jurusan', 'peminatan' => 'jurusan', 'prodi' => 'jurusan',
    'orang_tua' => 'nama_ortu', 'nama_orang_tua' => 'nama_ortu', 'nama_ayah' => 'nama_ortu', 'wali' => 'nama_ortu', 'nama_wali' => 'nama_ortu',
    'keterangan_lulus' => 'status', 'hasil' => 'status', 'status_kelulusan' => 'status', 'kelulusan' => 'status',
    'rata_rata' => 'nilai', 'nilai_rata_rata' => 'nilai', 'rerata' => 'nilai', 'nilai_akhir' => 'nilai',
    'catatan' => 'keterangan', 'pesan' => 'keterangan',
    'pass' => 'password', 'kata_sandi' => 'password', 'sandi' => 'password', 'pin' => 'password', 'password_login' => 'password',
    'link' => 'tautan', 'url' => 'tautan', 'link_dokumen' => 'tautan',
];

$report = null;
if (is_post()) {
    $mode = input_str('mode') === 'ganti' ? 'ganti' : 'gabung';
    $defStatus = normalize_status(input_str('status_default'), 'LULUS');
    $genPass = isset($_POST['buat_password']);
    try {
        $f = $_FILES['file'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            throw new RuntimeException('Pilih file .xlsx atau .csv yang akan diimpor.');
        }
        if ($f['size'] > 10 * 1024 * 1024) {
            throw new RuntimeException('Ukuran file maksimal 10 MB.');
        }
        $rowsIn = rows_assoc(read_spreadsheet($f['tmp_name'], (string)$f['name']));
        if (!$rowsIn) {
            throw new RuntimeException('File kosong atau baris judul kolom tidak ditemukan.');
        }
        $mapped = [];
        foreach ($rowsIn as $r) {
            $m = [];
            foreach ($r as $k => $v) {
                $m[$alias[$k] ?? $k] = $m[$alias[$k] ?? $k] ?? $v;
            }
            $mapped[] = $m;
        }
        if (!array_key_exists('nama', $mapped[0])) {
            throw new RuntimeException('Kolom "nama" tidak ditemukan. Pastikan baris pertama berisi judul kolom sesuai template.');
        }

        $report = ['baru' => 0, 'ubah' => 0, 'lewat' => 0, 'error' => []];
        $pdo = db();
        $pdo->beginTransaction();
        if ($mode === 'ganti') {
            q('DELETE FROM siswa');
        }
        $seen = [];
        foreach ($mapped as $i => $m) {
            $line = $i + 2;
            [$d, $err] = siswa_clean($m, $defStatus, 'parse_tanggal');
            if ($err) {
                $report['lewat']++;
                $report['error'][] = 'Baris ' . $line . ($d['nama'] !== '' ? ' (' . $d['nama'] . ')' : '') . ': ' . implode(' ', $err);
                continue;
            }
            $keys = [$d['nomor_peserta'] ? 'n:' . $d['nomor_peserta'] : null, $d['nisn'] ? 's:' . $d['nisn'] : null, $d['nis'] ? 'i:' . $d['nis'] : null];
            foreach ($keys as $k) {
                if ($k !== null && isset($seen[$k])) {
                    $report['lewat']++;
                    $report['error'][] = 'Baris ' . $line . ' (' . $d['nama'] . '): nomor peserta/NISN/NIS sama dengan baris ' . $seen[$k] . ' di file ini.';
                    continue 2;
                }
            }
            foreach ($keys as $k) {
                if ($k !== null) {
                    $seen[$k] = $line;
                }
            }
            // perbarui bila nomor peserta / NISN sudah ada
            $existing = null;
            if ($d['nomor_peserta']) {
                $existing = val('SELECT id FROM siswa WHERE nomor_peserta = ?', [$d['nomor_peserta']]);
            }
            if (!$existing && $d['nisn']) {
                $existing = val('SELECT id FROM siswa WHERE nisn = ?', [$d['nisn']]);
            }
            if (!$existing && $d['nis']) {
                $existing = val('SELECT id FROM siswa WHERE nis = ?', [$d['nis']]);
            }
            if ($existing) {
                // kolom yang tidak ada atau kosong di file tidak menimpa data lama
                $old = row('SELECT * FROM siswa WHERE id = ?', [$existing]);
                foreach (siswa_fields() as $c) {
                    if (!array_key_exists($c, $m) || trim((string)$m[$c]) === '') {
                        $d[$c] = $old[$c];
                    }
                }
                if ($c2 = siswa_conflict($d, (int)$existing)) {
                    $report['lewat']++;
                    $report['error'][] = 'Baris ' . $line . ' (' . $d['nama'] . '): ' . $c2;
                    continue;
                }
                if ($genPass && (string)$d['password'] === '') {
                    $d['password'] = generate_password();
                }
                siswa_update((int)$existing, $d);
                $report['ubah']++;
            } else {
                if ($genPass && (string)$d['password'] === '') {
                    $d['password'] = generate_password();
                }
                if ($c2 = siswa_conflict($d)) {
                    $report['lewat']++;
                    $report['error'][] = 'Baris ' . $line . ' (' . $d['nama'] . '): ' . $c2;
                    continue;
                }
                siswa_insert($d);
                $report['baru']++;
            }
        }
        $pdo->commit();
        flash('success', 'Impor selesai: ' . $report['baru'] . ' ditambahkan, ' . $report['ubah'] . ' diperbarui, ' . $report['lewat'] . ' dilewati.');
    } catch (Throwable $ex) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        $report = null;
        flash('danger', $ex->getMessage());
    }
}

admin_header('Impor Data Siswa', 'impor');
if ($report && $report['error']): ?>
    <div class="alert alert-warning">
        <b><?= count($report['error']) ?> baris dilewati:</b>
        <ul class="err-list"><?php foreach (array_slice($report['error'], 0, 100) as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
        <?php if (count($report['error']) > 100): ?><p>…dan <?= count($report['error']) - 100 ?> baris lainnya.</p><?php endif; ?>
    </div>
<?php endif; ?>

<div class="grid-2">
    <form method="post" action="<?= e(admin_url('impor')) ?>" enctype="multipart/form-data" class="panel stack" data-confirm-mode>
        <?= csrf_field() ?>
        <h3>Unggah file</h3>
        <label class="drop">
            <input type="file" name="file" accept=".xlsx,.csv,.txt" required>
            <span class="drop-ic"><?= icon('upload', 28) ?></span>
            <strong data-file-name>Pilih atau seret file ke sini</strong>
            <small>Excel (.xlsx) atau CSV · maks. 10 MB</small>
        </label>
        <div class="fld"><span>Cara impor</span>
            <label class="radio"><input type="radio" name="mode" value="gabung" checked> <span><b>Tambah &amp; perbarui</b> — siswa dengan nomor peserta/NISN yang sama diperbarui (sel kosong tidak menimpa data lama), sisanya ditambahkan.</span></label>
            <label class="radio"><input type="radio" name="mode" value="ganti"> <span><b>Ganti semua</b> — hapus seluruh data siswa lama, lalu isi dengan data dari file.</span></label>
        </div>
        <label class="fld"><span>Status bila kolom status kosong</span>
            <select name="status_default"><?php foreach (status_list() as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select>
        </label>
        <label class="check"><input type="checkbox" name="buat_password" value="1" <?= setting('mode_verifikasi') === 'nis_password' ? 'checked' : '' ?>> Buatkan password acak untuk siswa yang kolom password-nya kosong</label>
        <button class="btn btn-primary"><?= icon('upload', 16) ?> Impor sekarang</button>
    </form>

    <section class="panel">
        <h3>Format file</h3>
        <p>Baris pertama berisi judul kolom. Urutan kolom bebas, hanya <code>nama</code> dan salah satu dari <code>nomor_peserta</code>/<code>nisn</code>/<code>nis</code> yang wajib.</p>
        <p><a class="btn btn-light" href="<?= e(admin_url('impor', ['template' => 1])) ?>"><?= icon('download', 16) ?> Unduh template CSV</a></p>
        <div class="table-wrap">
            <table class="table table-sm">
                <thead><tr><th>Kolom</th><th>Isi</th></tr></thead>
                <tbody>
                <tr><td><code>nomor_peserta</code></td><td>Nomor peserta ujian</td></tr>
                <tr><td><code>nisn</code></td><td>NISN (format sel sebagai <b>Teks</b> agar angka 0 di depan tidak hilang)</td></tr>
                <tr><td><code>nis</code></td><td>Nomor induk siswa (dipakai untuk login mode NIS + password)</td></tr>
                <tr><td><code>password</code></td><td>Password login siswa (opsional, bisa dibuat otomatis)</td></tr>
                <tr><td><code>nama</code></td><td>Nama lengkap <b>(wajib)</b></td></tr>
                <tr><td><code>jk</code></td><td>L / P</td></tr>
                <tr><td><code>tempat_lahir</code></td><td>Tempat lahir</td></tr>
                <tr><td><code>tanggal_lahir</code></td><td>DD-MM-YYYY, YYYY-MM-DD, atau format tanggal Excel</td></tr>
                <tr><td><code>kelas</code>, <code>jurusan</code></td><td>mis. XII IPA 1, IPA</td></tr>
                <tr><td><code>nama_ortu</code></td><td>Nama orang tua/wali (tampil di SKL)</td></tr>
                <tr><td><code>status</code></td><td>LULUS / TIDAK LULUS / DITUNDA</td></tr>
                <tr><td><code>nilai</code></td><td>Rata-rata nilai (opsional)</td></tr>
                <tr><td><code>keterangan</code></td><td>Catatan khusus untuk siswa (opsional)</td></tr>
                <tr><td><code>tautan</code></td><td>Link dokumen, mis. Google Drive (opsional)</td></tr>
                </tbody>
            </table>
        </div>
        <p class="hint">Nama kolom lain yang umum juga dikenali, misalnya <i>No Peserta</i>, <i>Nama Siswa</i>, <i>L/P</i>, <i>Tgl Lahir</i>, <i>Rombel</i>, <i>Keterangan Lulus</i>.</p>
    </section>
</div>
<?php
admin_footer();
