<?php
declare(strict_types=1);

$tabs = [
    'identitas' => 'Identitas Sekolah',
    'jadwal' => 'Jadwal',
    'tampilan' => 'Tampilan & Pesan',
    'skl' => 'Surat Keterangan Lulus',
    'keamanan' => 'Verifikasi & Keamanan',
];
$tab = input_str('tab', 'identitas');
if (!isset($tabs[$tab])) {
    $tab = 'identitas';
}

$fields = [
    'identitas' => ['nama_sekolah', 'npsn', 'kop_instansi', 'alamat', 'kota', 'telepon', 'email', 'website', 'tahun_pelajaran'],
    'jadwal' => ['waktu_buka', 'waktu_tutup', 'zona_waktu'],
    'tampilan' => ['judul', 'subjudul', 'tema', 'latar_gelap', 'info_sebelum', 'info_tutup', 'pesan_lulus', 'pesan_tidak_lulus', 'pesan_ditunda', 'label_nilai', 'footer'],
    'skl' => ['skl_judul', 'skl_nomor', 'skl_pembuka', 'skl_penutup', 'skl_tanggal', 'skl_kertas', 'kepala_jabatan', 'kepala_nama', 'kepala_nip'],
    'keamanan' => ['mode_verifikasi', 'label_nomor', 'label_nis', 'batas_percobaan'],
];
$checkboxes = [
    'tampilan' => ['tampil_nilai', 'tampil_statistik'],
    'skl' => ['skl_aktif', 'skl_pasfoto'],
    'keamanan' => ['percaya_proxy'],
];
$images = ['identitas' => ['logo'], 'tampilan' => ['latar'], 'skl' => ['ttd', 'stempel']];
$imageMaxMb = ['latar' => 8];

$errors = [];
if (is_post()) {
    $save = [];
    foreach ($fields[$tab] as $f) {
        $save[$f] = str_replace("\r\n", "\n", input_str($f));
    }
    foreach ($checkboxes[$tab] ?? [] as $f) {
        $save[$f] = isset($_POST[$f]) ? '1' : '0';
    }
    // validasi per tab
    if ($tab === 'identitas' && $save['nama_sekolah'] === '') {
        $errors[] = 'Nama sekolah wajib diisi.';
    }
    if ($tab === 'jadwal') {
        if (!isset(zona_list()[$save['zona_waktu']])) {
            $save['zona_waktu'] = 'Asia/Jakarta';
        }
        // tafsirkan waktu dengan zona yang dipilih
        $tz = new DateTimeZone($save['zona_waktu']);
        $parse = function (string $v) use ($tz): ?DateTimeImmutable {
            $d = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $v, $tz);
            return $d ?: null;
        };
        $open = $parse($save['waktu_buka']);
        if (!$open) {
            $errors[] = 'Isi waktu buka pengumuman dengan benar.';
        }
        if ($save['waktu_tutup'] !== '') {
            $close = $parse($save['waktu_tutup']);
            if (!$close) {
                $errors[] = 'Format waktu tutup tidak valid.';
            } elseif ($open && $close <= $open) {
                $errors[] = 'Waktu tutup harus setelah waktu buka.';
            }
        }
    }
    if ($tab === 'tampilan') {
        if (!isset(theme_list()[$save['tema']])) {
            $save['tema'] = 'aurora';
        }
        $save['latar_gelap'] = (string)max(0, min(95, (int)$save['latar_gelap']));
    }
    if ($tab === 'skl') {
        $save['skl_kertas'] = $save['skl_kertas'] === 'F4' ? 'F4' : 'A4';
        if ($save['skl_tanggal'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $save['skl_tanggal'])) {
            $errors[] = 'Tanggal surat tidak valid.';
        }
    }
    if ($tab === 'keamanan') {
        if (!isset(verif_modes()[$save['mode_verifikasi']])) {
            $save['mode_verifikasi'] = 'tgl_lahir';
        }
        if ($save['label_nis'] === '') {
            $save['label_nis'] = 'NIS';
        }
        $save['batas_percobaan'] = (string)max(3, min(500, (int)$save['batas_percobaan']));
        if ($save['label_nomor'] === '') {
            $save['label_nomor'] = 'Nomor Peserta / NISN';
        }
    }
    // gambar
    if (!$errors) {
        foreach ($images[$tab] ?? [] as $img) {
            try {
                if (isset($_POST['hapus_' . $img])) {
                    delete_upload(setting($img));
                    $save[$img] = '';
                }
                $new = upload_image($img, $img, $imageMaxMb[$img] ?? 2);
                if ($new !== null) {
                    delete_upload(setting($img));
                    $save[$img] = $new;
                }
            } catch (RuntimeException $ex) {
                $errors[] = $ex->getMessage();
            }
        }
    }
    if (!$errors) {
        settings_save($save);
        flash('success', 'Pengaturan ' . strtolower($tabs[$tab]) . ' disimpan.');
        redirect(admin_url('pengaturan', ['tab' => $tab]));
    }
}

$s = is_post() ? array_merge(settings(), array_map('strval', array_intersect_key($_POST, settings()))) : settings();
$st = announce_state();

function img_field(string $name, string $label, string $current, string $hint, bool $wide = false): void
{
    ?>
    <div class="fld img-fld">
        <span><?= e($label) ?></span>
        <div class="img-row">
            <div class="img-prev<?= $wide ? ' img-wide' : '' ?>"><?php if (upload_url($current) !== ''): ?><img src="<?= e(upload_url($current)) ?>" alt=""><?php elseif ($current !== ''): ?><small>File hilang, unggah ulang</small><?php else: ?><small>Belum ada</small><?php endif; ?></div>
            <div class="stack-sm">
                <input type="file" name="<?= e($name) ?>" accept="image/png,image/jpeg,image/webp,image/gif">
                <small class="hint"><?= e($hint) ?></small>
                <?php if ($current !== ''): ?><label class="check"><input type="checkbox" name="hapus_<?= e($name) ?>" value="1"> Hapus gambar</label><?php endif; ?>
            </div>
        </div>
    </div>
    <?php
}

admin_header('Pengaturan', 'pengaturan');
?>
<nav class="tabs">
    <?php foreach ($tabs as $k => $v): ?>
        <a href="<?= e(admin_url('pengaturan', ['tab' => $k])) ?>" class="<?= $tab === $k ? 'active' : '' ?>"><?= e($v) ?></a>
    <?php endforeach; ?>
</nav>

<?php if ($errors): ?>
    <div class="alert alert-danger"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="post" action="<?= e(admin_url('pengaturan', ['tab' => $tab])) ?>" enctype="multipart/form-data" class="panel form-grid">
    <?= csrf_field() ?>

<?php if ($tab === 'identitas'): ?>
    <label class="fld span-2"><span>Nama sekolah <i>*</i></span><input type="text" name="nama_sekolah" value="<?= e($s['nama_sekolah']) ?>" required></label>
    <label class="fld"><span>NPSN</span><input type="text" name="npsn" value="<?= e($s['npsn']) ?>"></label>
    <label class="fld"><span>Tahun pelajaran</span><input type="text" name="tahun_pelajaran" value="<?= e($s['tahun_pelajaran']) ?>" placeholder="2026/2027"></label>
    <label class="fld span-2"><span>Baris kop di atas nama sekolah</span><textarea name="kop_instansi" rows="2" placeholder="PEMERINTAH PROVINSI …&#10;DINAS PENDIDIKAN …"><?= e($s['kop_instansi']) ?></textarea><small class="hint">Satu baris per enter. Dipakai di kop SKL.</small></label>
    <label class="fld span-2"><span>Alamat</span><input type="text" name="alamat" value="<?= e($s['alamat']) ?>"></label>
    <label class="fld"><span>Kota/kabupaten (untuk tanggal surat)</span><input type="text" name="kota" value="<?= e($s['kota']) ?>"></label>
    <label class="fld"><span>Telepon</span><input type="text" name="telepon" value="<?= e($s['telepon']) ?>"></label>
    <label class="fld"><span>Email</span><input type="email" name="email" value="<?= e($s['email']) ?>"></label>
    <label class="fld"><span>Website</span><input type="text" name="website" value="<?= e($s['website']) ?>"></label>
    <div class="span-2"><?php img_field('logo', 'Logo sekolah', $s['logo'], 'PNG transparan disarankan, persegi, maks. 2 MB.'); ?></div>

<?php elseif ($tab === 'jadwal'): ?>
    <div class="span-2 callout">
        <?= icon('clock', 18) ?>
        <div>Waktu server saat ini: <b><?= e(tgl_indo($st['now'], true, true)) ?></b> (<?= e($st['now']->format('H:i:s')) ?>). Halaman hasil dikunci oleh server, jadi siswa tidak bisa membukanya lebih awal dengan mengubah jam di perangkatnya.</div>
    </div>
    <label class="fld"><span>Waktu buka pengumuman <i>*</i></span><input type="datetime-local" name="waktu_buka" value="<?= e(substr($s['waktu_buka'], 0, 16)) ?>" required></label>
    <label class="fld"><span>Waktu tutup (opsional)</span><input type="datetime-local" name="waktu_tutup" value="<?= e(substr($s['waktu_tutup'], 0, 16)) ?>"><small class="hint">Kosongkan bila pengumuman dibuka terus.</small></label>
    <label class="fld"><span>Zona waktu</span>
        <select name="zona_waktu"><?php foreach (zona_list() as $k => $v): ?><option value="<?= e($k) ?>" <?= $s['zona_waktu'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
    </label>
    <div class="fld"><span>Pintasan</span>
        <div class="quick">
            <button type="button" class="btn btn-light btn-sm" data-set-now="waktu_buka">Buka sekarang</button>
            <button type="button" class="btn btn-light btn-sm" data-clear="waktu_tutup">Hapus waktu tutup</button>
        </div>
    </div>

<?php elseif ($tab === 'tampilan'): ?>
    <label class="fld"><span>Judul</span><input type="text" name="judul" value="<?= e($s['judul']) ?>"></label>
    <label class="fld"><span>Subjudul</span><input type="text" name="subjudul" value="<?= e($s['subjudul']) ?>"></label>
    <div class="fld span-2"><span>Tema warna</span>
        <div class="themes">
            <?php foreach (theme_list() as $k => [$lbl, $a, $b]): ?>
                <label class="theme"><input type="radio" name="tema" value="<?= e($k) ?>" <?= $s['tema'] === $k ? 'checked' : '' ?>>
                    <span class="swatch" style="background: linear-gradient(135deg, <?= e($a) ?>, <?= e($b) ?>)"></span><small><?= e($lbl) ?></small></label>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="span-2 bg-setting">
        <?php img_field('latar', 'Gambar latar (foto sekolah)', $s['latar'], 'JPG/PNG/WEBP mendatar, disarankan lebar ≥ 1600 px, maks. 8 MB. Kosongkan untuk memakai latar animasi bawaan.', true); ?>
        <label class="fld">
            <span>Kegelapan lapisan di atas foto: <b data-range-out><?= (int)$s['latar_gelap'] ?>%</b></span>
            <input type="range" name="latar_gelap" min="0" max="95" step="5" value="<?= (int)$s['latar_gelap'] ?>" data-range>
            <small class="hint">Makin gelap, teks makin mudah dibaca. 50–70% biasanya pas untuk foto gedung sekolah.</small>
        </label>
    </div>
    <label class="fld span-2"><span>Info saat hitung mundur</span><textarea name="info_sebelum" rows="2"><?= e($s['info_sebelum']) ?></textarea></label>
    <label class="fld span-2"><span>Pesan untuk siswa LULUS</span><textarea name="pesan_lulus" rows="3"><?= e($s['pesan_lulus']) ?></textarea></label>
    <label class="fld span-2"><span>Pesan untuk siswa TIDAK LULUS</span><textarea name="pesan_tidak_lulus" rows="3"><?= e($s['pesan_tidak_lulus']) ?></textarea></label>
    <label class="fld span-2"><span>Pesan untuk status DITUNDA</span><textarea name="pesan_ditunda" rows="2"><?= e($s['pesan_ditunda']) ?></textarea></label>
    <label class="fld span-2"><span>Pesan setelah pengumuman ditutup</span><textarea name="info_tutup" rows="2"><?= e($s['info_tutup']) ?></textarea></label>
    <label class="check span-2"><input type="checkbox" name="tampil_nilai" value="1" <?= $s['tampil_nilai'] === '1' ? 'checked' : '' ?>> Tampilkan nilai siswa di halaman hasil dan SKL</label>
    <label class="fld"><span>Label nilai</span><input type="text" name="label_nilai" value="<?= e($s['label_nilai']) ?>"></label>
    <div></div>
    <label class="check span-2"><input type="checkbox" name="tampil_statistik" value="1" <?= $s['tampil_statistik'] === '1' ? 'checked' : '' ?>> Tampilkan statistik kelulusan (jumlah peserta &amp; persentase lulus) setelah pengumuman dibuka</label>
    <label class="fld span-2"><span>Teks footer (opsional)</span><input type="text" name="footer" value="<?= e($s['footer']) ?>" placeholder="© <?= date('Y') ?> <?= e($s['nama_sekolah']) ?>"></label>

<?php elseif ($tab === 'skl'): ?>
    <label class="check span-2"><input type="checkbox" name="skl_aktif" value="1" <?= $s['skl_aktif'] === '1' ? 'checked' : '' ?>> Siswa yang LULUS dapat mencetak/mengunduh SKL dari halaman hasil</label>
    <label class="fld"><span>Judul surat</span><input type="text" name="skl_judul" value="<?= e($s['skl_judul']) ?>"></label>
    <label class="fld"><span>Nomor surat</span><input type="text" name="skl_nomor" value="<?= e($s['skl_nomor']) ?>"><small class="hint">Boleh memakai {nomor_peserta}, {nis}, {nisn}.</small></label>
    <label class="fld span-2"><span>Kalimat pembuka</span><textarea name="skl_pembuka" rows="2"><?= e($s['skl_pembuka']) ?></textarea></label>
    <label class="fld span-2"><span>Kalimat setelah "LULUS"</span><textarea name="skl_penutup" rows="3"><?= e($s['skl_penutup']) ?></textarea><small class="hint">Kode yang bisa dipakai: {sekolah}, {tahun}, {kota}, {nama}, {kelas}.</small></label>
    <label class="fld"><span>Tanggal surat</span><input type="date" name="skl_tanggal" value="<?= e($s['skl_tanggal']) ?>"></label>
    <label class="fld"><span>Ukuran kertas</span>
        <select name="skl_kertas"><option value="A4" <?= $s['skl_kertas'] === 'A4' ? 'selected' : '' ?>>A4 (210 × 297 mm)</option><option value="F4" <?= $s['skl_kertas'] === 'F4' ? 'selected' : '' ?>>F4 / Folio (215 × 330 mm)</option></select>
    </label>
    <label class="fld"><span>Jabatan penandatangan</span><input type="text" name="kepala_jabatan" value="<?= e($s['kepala_jabatan']) ?>"></label>
    <label class="fld"><span>Nama penandatangan</span><input type="text" name="kepala_nama" value="<?= e($s['kepala_nama']) ?>"></label>
    <label class="fld"><span>NIP</span><input type="text" name="kepala_nip" value="<?= e($s['kepala_nip']) ?>"></label>
    <label class="check"><input type="checkbox" name="skl_pasfoto" value="1" <?= $s['skl_pasfoto'] === '1' ? 'checked' : '' ?>> Tampilkan kotak pas foto 3×4</label>
    <div><?php img_field('ttd', 'Gambar tanda tangan', $s['ttd'], 'PNG latar transparan, maks. 2 MB.'); ?></div>
    <div><?php img_field('stempel', 'Gambar stempel', $s['stempel'], 'PNG latar transparan, maks. 2 MB.'); ?></div>
    <div class="span-2"><a class="btn btn-light btn-sm" href="<?= e(admin_url('skl')) ?>"><?= icon('printer', 15) ?> Coba cetak SKL</a></div>

<?php elseif ($tab === 'keamanan'): ?>
    <div class="fld span-2"><span>Cara siswa memeriksa hasil</span>
        <label class="radio"><input type="radio" name="mode_verifikasi" value="tgl_lahir" <?= $s['mode_verifikasi'] === 'tgl_lahir' ? 'checked' : '' ?>> <span><b>Nomor peserta/NISN + tanggal lahir</b> — orang lain tidak bisa mengintip hasil hanya dengan menebak nomor.</span></label>
        <label class="radio"><input type="radio" name="mode_verifikasi" value="nis_password" <?= $s['mode_verifikasi'] === 'nis_password' ? 'checked' : '' ?>> <span><b>NIS + password</b> (paling aman) — tiap siswa memakai password yang dibagikan sekolah. Buat password otomatis dan cetak kartu login di menu <a href="<?= e(admin_url('kartu')) ?>">Kartu Login</a>.</span></label>
        <label class="radio"><input type="radio" name="mode_verifikasi" value="nomor" <?= $s['mode_verifikasi'] === 'nomor' ? 'checked' : '' ?>> <span><b>Nomor peserta/NISN saja</b></span></label>
    </div>
    <?php
    $tanpaPass = (int)val("SELECT COUNT(*) FROM siswa WHERE password IS NULL OR password = ''");
    $tanpaNis = (int)val("SELECT COUNT(*) FROM siswa WHERE nis IS NULL OR nis = ''");
    if ($s['mode_verifikasi'] === 'nis_password' && ($tanpaPass || $tanpaNis)): ?>
        <div class="span-2 alert alert-warning"><?= icon('alert', 18) ?> <span><?= $tanpaPass ?> siswa belum punya password dan <?= $tanpaNis ?> siswa belum punya NIS. Mereka tidak bisa masuk. <a href="<?= e(admin_url('kartu')) ?>">Buat password otomatis</a>.</span></div>
    <?php endif; ?>
    <label class="fld"><span>Label kolom nomor (mode nomor peserta/NISN)</span><input type="text" name="label_nomor" value="<?= e($s['label_nomor']) ?>"></label>
    <label class="fld"><span>Label kolom NIS (mode NIS + password)</span><input type="text" name="label_nis" value="<?= e($s['label_nis']) ?>" placeholder="NIS"></label>
    <label class="fld"><span>Batas percobaan gagal per IP (10 menit)</span><input type="number" name="batas_percobaan" min="3" max="500" value="<?= e($s['batas_percobaan']) ?>"><small class="hint">Naikkan bila banyak siswa memakai Wi-Fi yang sama.</small></label>
    <label class="check span-2"><input type="checkbox" name="percaya_proxy" value="1" <?= $s['percaya_proxy'] === '1' ? 'checked' : '' ?>> Situs berada di belakang Cloudflare/reverse proxy (baca IP asli dari header <code>CF-Connecting-IP</code> / <code>X-Forwarded-For</code>)</label>
    <p class="hint span-2">Aktifkan pilihan terakhir hanya bila memang memakai proxy. Bila tidak, header tersebut bisa dipalsukan untuk menghindari pembatasan.</p>
<?php endif; ?>

    <div class="form-actions span-2"><button class="btn btn-primary">Simpan pengaturan</button></div>
</form>
<?php
admin_footer();
