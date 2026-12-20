<?php
declare(strict_types=1);

$id = input_int('id');
$siswa = $id ? row('SELECT * FROM siswa WHERE id = ?', [$id]) : null;
if ($id && !$siswa) {
    flash('danger', 'Data siswa tidak ditemukan.');
    redirect(admin_url('siswa'));
}

$errors = [];
$data = $siswa ?? array_fill_keys(siswa_fields(), '');
if (!$siswa) {
    $data['status'] = 'LULUS';
}

if (is_post()) {
    if (input_str('aksi') === 'hapus' && $siswa) {
        q('DELETE FROM siswa WHERE id = ?', [$id]);
        flash('success', 'Data ' . $siswa['nama'] . ' dihapus.');
        redirect(admin_url('siswa'));
    }
    $in = [];
    foreach (siswa_fields() as $f) {
        $in[$f] = input_str($f);
    }
    [$clean, $errors] = siswa_clean($in, null);
    if (!$errors && ($c = siswa_conflict($clean, $id ?: null))) {
        $errors[] = $c;
    }
    if (!$errors) {
        if ($siswa) {
            siswa_update($id, $clean);
            flash('success', 'Data ' . $clean['nama'] . ' diperbarui.');
        } else {
            $id = siswa_insert($clean);
            flash('success', 'Siswa ' . $clean['nama'] . ' ditambahkan.');
        }
        redirect(input_str('lanjut') === '1' ? admin_url('siswa_form') : admin_url('siswa'));
    }
    $data = $in;
}

$statuses = status_list();
$kelasList = array_column(rows("SELECT DISTINCT kelas FROM siswa WHERE kelas IS NOT NULL AND kelas <> '' ORDER BY kelas"), 'kelas');
$jurusanList = array_column(rows("SELECT DISTINCT jurusan FROM siswa WHERE jurusan IS NOT NULL AND jurusan <> '' ORDER BY jurusan"), 'jurusan');

admin_header($siswa ? 'Ubah Data Siswa' : 'Tambah Siswa', 'siswa');
?>
<p class="back"><a href="<?= e(admin_url('siswa')) ?>">← Kembali ke daftar siswa</a></p>
<?php if ($errors): ?>
    <div class="alert alert-danger"><b>Periksa kembali isian:</b><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="post" action="<?= e(admin_url('siswa_form', $id ? ['id' => $id] : [])) ?>" class="panel form-grid">
    <?= csrf_field() ?>
    <h3 class="span-2">Identitas</h3>
    <label class="fld span-2"><span>Nama lengkap <i>*</i></span><input type="text" name="nama" value="<?= e($data['nama']) ?>" required maxlength="150"></label>
    <label class="fld"><span>Nomor peserta</span><input type="text" name="nomor_peserta" value="<?= e($data['nomor_peserta']) ?>" maxlength="40" class="mono"></label>
    <label class="fld"><span>NISN</span><input type="text" name="nisn" value="<?= e($data['nisn']) ?>" maxlength="20" inputmode="numeric" class="mono"></label>
    <label class="fld"><span>NIS</span><input type="text" name="nis" value="<?= e($data['nis']) ?>" maxlength="30" class="mono"></label>
    <label class="fld"><span>Password login siswa</span>
        <div class="pw-cell">
            <input type="text" name="password" value="<?= e($data['password']) ?>" maxlength="64" autocomplete="off" spellcheck="false" placeholder="<?= setting('mode_verifikasi') === 'nis_password' ? 'wajib untuk login NIS + password' : 'opsional' ?>">
            <button type="button" class="btn btn-light" data-gen-password="password" title="Buat password acak"><?= icon('key', 16) ?> Buat</button>
        </div>
    </label>
    <label class="fld"><span>Jenis kelamin</span>
        <select name="jk"><option value="">–</option><option value="L" <?= $data['jk'] === 'L' ? 'selected' : '' ?>>Laki-laki</option><option value="P" <?= $data['jk'] === 'P' ? 'selected' : '' ?>>Perempuan</option></select>
    </label>
    <label class="fld"><span>Tempat lahir</span><input type="text" name="tempat_lahir" value="<?= e($data['tempat_lahir']) ?>"></label>
    <label class="fld"><span>Tanggal lahir</span><input type="date" name="tanggal_lahir" value="<?= e($data['tanggal_lahir']) ?>"></label>
    <label class="fld"><span>Kelas</span><input type="text" name="kelas" value="<?= e($data['kelas']) ?>" list="dl-kelas" placeholder="mis. XII IPA 1"></label>
    <label class="fld"><span>Jurusan / Program</span><input type="text" name="jurusan" value="<?= e($data['jurusan']) ?>" list="dl-jurusan"></label>
    <label class="fld span-2"><span>Nama orang tua / wali</span><input type="text" name="nama_ortu" value="<?= e($data['nama_ortu']) ?>"></label>
    <p class="hint span-2">Isi minimal salah satu dari Nomor Peserta, NISN, atau NIS. Cara siswa masuk mengikuti <a href="<?= e(admin_url('pengaturan', ['tab' => 'keamanan'])) ?>">mode verifikasi</a>: nomor peserta/NISN + tanggal lahir, atau NIS + password.</p>

    <h3 class="span-2">Hasil kelulusan</h3>
    <div class="fld span-2"><span>Status <i>*</i></span>
        <div class="seg">
            <?php foreach ($statuses as $k => $v): ?>
                <label class="seg-<?= $k === 'LULUS' ? 'ok' : ($k === 'TIDAK LULUS' ? 'no' : 'warn') ?>"><input type="radio" name="status" value="<?= e($k) ?>" <?= ($data['status'] ?: 'LULUS') === $k ? 'checked' : '' ?>><span><?= e($v) ?></span></label>
            <?php endforeach; ?>
        </div>
    </div>
    <label class="fld"><span><?= e(setting('label_nilai')) ?></span><input type="text" name="nilai" value="<?= e($data['nilai']) ?>" placeholder="opsional"></label>
    <label class="fld"><span>Tautan dokumen</span><input type="url" name="tautan" value="<?= e($data['tautan']) ?>" placeholder="https://… (opsional, mis. SKHU/ijazah di Google Drive)"></label>
    <label class="fld span-2"><span>Catatan khusus untuk siswa</span><textarea name="keterangan" rows="3" placeholder="opsional, tampil di halaman hasil siswa ini saja"><?= e($data['keterangan']) ?></textarea></label>

    <div class="form-actions span-2">
        <button class="btn btn-primary">Simpan</button>
        <?php if (!$siswa): ?><button class="btn btn-light" name="lanjut" value="1">Simpan &amp; tambah lagi</button><?php endif; ?>
        <a class="btn btn-ghost" href="<?= e(admin_url('siswa')) ?>">Batal</a>
    </div>
    <datalist id="dl-kelas"><?php foreach ($kelasList as $k): ?><option value="<?= e($k) ?>"><?php endforeach; ?></datalist>
    <datalist id="dl-jurusan"><?php foreach ($jurusanList as $k): ?><option value="<?= e($k) ?>"><?php endforeach; ?></datalist>
</form>

<?php if ($siswa): ?>
    <section class="panel info-row">
        <div><small>Dilihat</small><strong><?= (int)$siswa['dilihat'] ?> kali</strong></div>
        <div><small>Pertama dilihat</small><strong><?= e($siswa['dilihat_pertama'] ?: '–') ?></strong></div>
        <div><small>Terakhir dilihat</small><strong><?= e($siswa['dilihat_terakhir'] ?: '–') ?></strong></div>
        <div class="info-actions">
            <?php if ($siswa['status'] === 'LULUS'): ?><a class="btn btn-light btn-sm" target="_blank" href="<?= e(url_to('skl.php?id=' . $id)) ?>"><?= icon('printer', 15) ?> Cetak SKL</a><?php endif; ?>
            <?= post_button(admin_url('siswa_form', ['id' => $id]), ['aksi' => 'hapus'], icon('trash', 15) . ' Hapus', 'btn-danger', 'Hapus data ' . $siswa['nama'] . '?') ?>
        </div>
    </section>
<?php endif; ?>
<?php
admin_footer();
