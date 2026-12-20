<?php
/**
 * Halaman publik pengumuman kelulusan.
 * - Sebelum waktu buka : hitung mundur (dikunci di sisi server).
 * - Setelah dibuka     : formulir cek kelulusan.
 * - Setelah ditutup    : pesan penutupan (opsional).
 */
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

if (!is_installed()) {
    redirect(url_to('install.php'));
}
start_session();
send_security_headers();
no_cache();

$st = announce_state();
$s = settings();
$admin = current_admin();

// Mode pratinjau: admin dapat mencoba cek kelulusan sebelum waktu buka.
if ($admin && isset($_GET['pratinjau'])) {
    $_SESSION['pratinjau'] = $_GET['pratinjau'] === '1';
    unset($_SESSION['hasil_id']);
    redirect(url_to('index.php'));
}
$preview = $admin && !empty($_SESSION['pratinjau']);
$canCheck = $st['state'] === 'buka' || $preview;

if (isset($_GET['ulang'])) {
    unset($_SESSION['hasil_id']);
    redirect(url_to('index.php'));
}

$error = null;
$oldKey = '';
$oldTgl = ['d' => '', 'm' => '', 'y' => ''];
$mode = array_key_exists($s['mode_verifikasi'], verif_modes()) ? $s['mode_verifikasi'] : 'tgl_lahir';
$verifTgl = $mode === 'tgl_lahir';
$verifPass = $mode === 'nis_password';
$labelKey = $verifPass ? $s['label_nis'] : $s['label_nomor'];

if (is_post()) {
    $oldKey = str_cut(input_str('nomor'), 40);
    $oldTgl = ['d' => input_str('tgl_d'), 'm' => input_str('tgl_m'), 'y' => input_str('tgl_y')];
    $limit = max(3, (int)$s['batas_percobaan']);

    if (!csrf_valid()) {
        $error = 'Sesi halaman sudah kedaluwarsa. Silakan muat ulang halaman lalu coba lagi.';
    } elseif (!$canCheck) {
        $error = $st['state'] === 'tutup' ? 'Masa pengumuman sudah ditutup.' : 'Pengumuman belum dibuka. Tunggu hingga hitung mundur selesai.';
    } elseif (!$preview && failed_attempts('gagal', 10) >= $limit) {
        log_akses(null, $oldKey, 'blokir');
        $error = 'Terlalu banyak percobaan yang salah dari jaringan Anda. Silakan tunggu 10 menit lalu coba lagi.';
    } else {
        $key = clean_key($oldKey);
        $tgl = null;
        if ($verifTgl) {
            $d = (int)$oldTgl['d'];
            $m = (int)$oldTgl['m'];
            $y = (int)$oldTgl['y'];
            $tgl = checkdate($m, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $m, $d) : null;
        }
        $pass = trim((string)($_POST['password'] ?? ''));
        if ($key === '' || strlen($key) < 2) {
            $error = 'Masukkan ' . $labelKey . ' dengan benar.';
        } elseif ($verifTgl && $tgl === null) {
            $error = 'Pilih tanggal lahir dengan lengkap.';
        } elseif ($verifPass && $pass === '') {
            $error = 'Masukkan password Anda.';
        } else {
            $found = $verifPass
                ? rows('SELECT * FROM siswa WHERE nis = ? LIMIT 5', [$key])
                : rows('SELECT * FROM siswa WHERE nomor_peserta = ? OR nisn = ? LIMIT 5', [$key, $key]);
            $siswa = null;
            foreach ($found as $f) {
                $ok = match ($mode) {
                    'tgl_lahir' => (string)$f['tanggal_lahir'] === $tgl,
                    'nis_password' => (string)$f['password'] !== '' && hash_equals((string)$f['password'], $pass),
                    default => true,
                };
                if ($ok) {
                    $siswa = $f;
                    break;
                }
            }
            if ($siswa) {
                if (!$preview) {
                    $now = now_str();
                    q('UPDATE siswa SET dilihat = dilihat + 1, dilihat_terakhir = ?, dilihat_pertama = COALESCE(dilihat_pertama, ?) WHERE id = ?', [$now, $now, $siswa['id']]);
                    log_akses((int)$siswa['id'], $key, 'ok');
                }
                session_regenerate_id(true);
                $_SESSION['hasil_id'] = (int)$siswa['id'];
                redirect(url_to('index.php') . '#hasil');
            }
            if (!$preview) {
                log_akses(null, $key, 'gagal');
            }
            $error = match ($mode) {
                'tgl_lahir' => 'Data tidak ditemukan. Periksa kembali ' . $labelKey . ' dan tanggal lahir Anda.',
                'nis_password' => $labelKey . ' atau password salah. Periksa kembali, perhatikan huruf besar/kecil.',
                default => 'Data tidak ditemukan. Periksa kembali ' . $labelKey . ' Anda.',
            };
        }
    }
}

$hasil = null;
if ($canCheck && !empty($_SESSION['hasil_id'])) {
    $hasil = row('SELECT * FROM siswa WHERE id = ?', [(int)$_SESSION['hasil_id']]);
}

$stat = null;
if ($s['tampil_statistik'] === '1' && $st['state'] !== 'belum') {
    $stat = row("SELECT COUNT(*) AS total, SUM(CASE WHEN status = 'LULUS' THEN 1 ELSE 0 END) AS lulus FROM siswa");
}

$theme = array_key_exists($s['tema'], theme_list()) ? $s['tema'] : 'aurora';
$logo = $s['logo'] !== '' ? upload_url($s['logo']) : '';
$latar = $s['latar'] !== '' ? upload_url($s['latar']) : '';
$shade = max(0, min(95, (int)$s['latar_gelap'])) / 100;
$title = $s['judul'] . ' ' . $s['nama_sekolah'];
$tahunIni = (int)now_dt()->format('Y');

?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($s['judul'] . ' ' . $s['subjudul'] . ' ' . $s['nama_sekolah'] . ' Tahun Pelajaran ' . $s['tahun_pelajaran']) ?>">
<meta name="theme-color" content="#070b1a">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($s['subjudul'] . ' — Tahun Pelajaran ' . $s['tahun_pelajaran']) ?>">
<?php if ($logo): ?>
<link rel="icon" href="<?= e($logo) ?>">
<meta property="og:image" content="<?= e($logo) ?>">
<?php else: ?>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.9em' font-size='90'%3E%F0%9F%8E%93%3C/text%3E%3C/svg%3E">
<?php endif; ?>
<?php if ($latar): ?><link rel="preload" href="<?= e($latar) ?>" as="image"><?php endif; ?>
<link rel="preload" href="<?= e(asset('assets/fonts/PlusJakartaSans.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<body class="theme-<?= e($theme) ?> state-<?= e($hasil ? 'hasil' : $st['state']) ?>">
<div class="bg<?= $latar ? ' has-photo' : '' ?>" aria-hidden="true">
    <?php if ($latar): ?>
        <span class="photo" style="background-image: url('<?= e($latar) ?>')"></span>
        <span class="photo-shade" style="opacity: <?= e((string)$shade) ?>"></span>
    <?php endif; ?>
    <span class="blob b1"></span><span class="blob b2"></span><span class="blob b3"></span>
    <span class="grid"></span>
</div>

<?php if ($preview): ?>
<div class="preview-bar">
    <?= icon('eye', 16) ?> Mode pratinjau admin: cek kelulusan bisa dicoba sebelum waktu buka dan tidak dicatat di log.
    <a href="<?= e(url_to('index.php?pratinjau=0')) ?>">Matikan</a> · <a href="<?= e(admin_url()) ?>">Panel admin</a>
</div>
<?php endif; ?>

<header class="topbar">
    <div class="brand">
        <?php if ($logo): ?>
            <img src="<?= e($logo) ?>" alt="Logo <?= e($s['nama_sekolah']) ?>" class="brand-logo">
        <?php else: ?>
            <span class="brand-logo brand-fallback"><?= icon('cap', 22) ?></span>
        <?php endif; ?>
        <div>
            <div class="brand-name"><?= e($s['nama_sekolah']) ?></div>
            <?php if ($s['npsn'] !== ''): ?><div class="brand-sub">NPSN <?= e($s['npsn']) ?></div><?php endif; ?>
        </div>
    </div>
    <div class="clock" data-clock data-now="<?= ms($st['now']) ?>" title="Waktu server">
        <?= icon('clock', 16) ?> <span data-clock-text><?= e($st['now']->format('H:i:s')) ?></span> <?= e(tz_label()) ?>
    </div>
</header>

<main class="wrap">
    <section class="hero">
        <span class="pill"><?= icon('cap', 16) ?> Tahun Pelajaran <?= e($s['tahun_pelajaran']) ?></span>
        <h1><span class="grad"><?= e($s['judul']) ?></span></h1>
        <p class="lead"><?= e($s['subjudul']) ?></p>
    </section>

    <?php if ($hasil): ?>
        <?php
        $status = $hasil['status'];
        $cls = $status === 'LULUS' ? 'ok' : ($status === 'TIDAK LULUS' ? 'no' : 'wait');
        $pesan = $status === 'LULUS' ? $s['pesan_lulus'] : ($status === 'TIDAK LULUS' ? $s['pesan_tidak_lulus'] : $s['pesan_ditunda']);
        $label = $status === 'DITUNDA' ? 'DITUNDA' : $status;
        $ttl = trim(($hasil['tempat_lahir'] ?? '') . ($hasil['tanggal_lahir'] ? ', ' . tgl_indo($hasil['tanggal_lahir']) : ''), ', ');
        $kelas = trim(($hasil['kelas'] ?? '') . ($hasil['jurusan'] ? ' · ' . $hasil['jurusan'] : ''), ' ·');
        ?>
        <section id="hasil" class="card result result-<?= $cls ?>" <?= $cls === 'ok' ? 'data-confetti' : '' ?>>
            <div class="result-head">
                <div class="seal">
                    <?= icon($cls === 'ok' ? 'check' : ($cls === 'no' ? 'x' : 'clock'), 40) ?>
                </div>
                <p class="result-kicker">
                    <?= $cls === 'ok' ? 'Selamat, Anda dinyatakan' : ($cls === 'no' ? 'Berdasarkan hasil rapat, Anda dinyatakan' : 'Status kelulusan Anda') ?>
                </p>
                <h2 class="result-status"><?= e($label) ?></h2>
            </div>

            <div class="student">
                <div class="avatar"><?= e(initials($hasil['nama'])) ?></div>
                <div>
                    <div class="student-name"><?= e($hasil['nama']) ?></div>
                    <div class="student-meta"><?= e($kelas !== '' ? $kelas : $s['nama_sekolah']) ?></div>
                </div>
            </div>

            <dl class="facts">
                <?php if ($hasil['nomor_peserta']): ?><div><dt>Nomor Peserta</dt><dd><?= e($hasil['nomor_peserta']) ?></dd></div><?php endif; ?>
                <?php if ($hasil['nisn']): ?><div><dt>NISN</dt><dd><?= e($hasil['nisn']) ?></dd></div><?php endif; ?>
                <?php if ($hasil['nis']): ?><div><dt>NIS</dt><dd><?= e($hasil['nis']) ?></dd></div><?php endif; ?>
                <?php if ($ttl !== ''): ?><div><dt>Tempat, Tanggal Lahir</dt><dd><?= e($ttl) ?></dd></div><?php endif; ?>
                <?php if ($s['tampil_nilai'] === '1' && (string)$hasil['nilai'] !== ''): ?><div><dt><?= e($s['label_nilai']) ?></dt><dd><?= e($hasil['nilai']) ?></dd></div><?php endif; ?>
            </dl>

            <p class="result-msg"><?= nl($pesan) ?></p>
            <?php if ((string)$hasil['keterangan'] !== ''): ?>
                <div class="note"><?= icon('info', 18) ?><div><?= nl((string)$hasil['keterangan']) ?></div></div>
            <?php endif; ?>

            <div class="actions">
                <?php if ($status === 'LULUS' && $s['skl_aktif'] === '1'): ?>
                    <a class="btn btn-primary" href="<?= e(url_to('skl.php')) ?>" target="_blank" rel="noopener"><?= icon('printer', 18) ?> Cetak Surat Keterangan Lulus</a>
                <?php endif; ?>
                <?php if ((string)$hasil['tautan'] !== '' && preg_match('#^https?://#i', (string)$hasil['tautan'])): ?>
                    <a class="btn btn-ghost" href="<?= e($hasil['tautan']) ?>" target="_blank" rel="noopener noreferrer"><?= icon('link', 18) ?> Unduh Dokumen</a>
                <?php endif; ?>
                <a class="btn btn-ghost" href="<?= e(url_to('index.php?ulang=1')) ?>"><?= icon($verifPass ? 'logout' : 'refresh', 18) ?> <?= $verifPass ? 'Keluar' : 'Cek nomor lain' ?></a>
            </div>
        </section>

    <?php elseif ($st['state'] === 'belum' && !$preview): ?>
        <section class="card countdown-card">
            <p class="eyebrow"><?= icon('lock', 16) ?> Pengumuman dibuka dalam</p>
            <div class="countdown" data-countdown data-target="<?= $st['open'] ? ms($st['open']) : 0 ?>" data-now="<?= ms($st['now']) ?>" data-status-url="<?= e(url_to('api.php?aksi=status')) ?>">
                <?php
                $diff = $st['open'] ? max(0, (int)$st['open']->format('U') - (int)$st['now']->format('U')) : 0;
                $parts = ['d' => [intdiv($diff, 86400), 'Hari'], 'h' => [intdiv($diff % 86400, 3600), 'Jam'], 'm' => [intdiv($diff % 3600, 60), 'Menit'], 's' => [$diff % 60, 'Detik']];
                foreach ($parts as $k => [$v, $lbl]): ?>
                    <div class="cd-item"><span class="cd-num" data-unit="<?= $k ?>"><?= str_pad((string)$v, 2, '0', STR_PAD_LEFT) ?></span><span class="cd-lbl"><?= $lbl ?></span></div>
                <?php endforeach; ?>
            </div>
            <?php if ($st['open']): ?>
                <p class="open-at"><?= icon('calendar', 18) ?> <?= e(tgl_indo($st['open'], true, true)) ?></p>
            <?php else: ?>
                <p class="open-at">Jadwal pengumuman belum ditetapkan.</p>
            <?php endif; ?>
            <div class="opening" data-opening hidden><span class="spinner"></span> Membuka pengumuman…</div>
            <?php if (trim($s['info_sebelum']) !== ''): ?>
                <p class="muted"><?= nl($s['info_sebelum']) ?></p>
            <?php endif; ?>
        </section>

    <?php elseif ($st['state'] === 'tutup' && !$preview): ?>
        <section class="card center">
            <div class="seal seal-muted"><?= icon('lock', 36) ?></div>
            <h2>Pengumuman Telah Ditutup</h2>
            <p class="muted"><?= nl($s['info_tutup']) ?></p>
            <?php if ($st['close']): ?><p class="open-at"><?= icon('calendar', 18) ?> Ditutup <?= e(tgl_indo($st['close'], true, true)) ?></p><?php endif; ?>
        </section>

    <?php else: ?>
        <section class="card form-card">
            <h2>Cek Hasil Kelulusan</h2>
            <p class="muted">
                <?php if ($verifPass): ?>
                    Masuk dengan <?= e($labelKey) ?> dan password yang dibagikan oleh sekolah.
                <?php else: ?>
                    Masukkan <?= e($labelKey) ?><?= $verifTgl ? ' dan tanggal lahir' : '' ?> sesuai data sekolah.
                <?php endif; ?>
            </p>

            <?php if ($error): ?>
                <div class="alert" role="alert"><?= icon('info', 18) ?> <span><?= e($error) ?></span></div>
            <?php endif; ?>

            <form method="post" action="<?= e(url_to('index.php')) ?>" class="check-form" data-check-form autocomplete="off" novalidate>
                <?= csrf_field() ?>
                <label class="field">
                    <span><?= e($labelKey) ?></span>
                    <div class="input-icon">
                        <?= icon($verifPass ? 'user' : 'search', 20) ?>
                        <input type="text" name="nomor" value="<?= e($oldKey) ?>" placeholder="<?= $verifPass ? 'Masukkan ' . e($labelKey) . ' Anda' : 'Contoh: 12-001-001-8 atau 0081234567' ?>" required maxlength="40" inputmode="text" autocapitalize="characters" spellcheck="false" autofocus<?= $verifPass ? ' autocomplete="username"' : '' ?>>
                    </div>
                </label>
                <?php if ($verifPass): ?>
                    <label class="field">
                        <span>Password</span>
                        <div class="input-icon has-toggle">
                            <?= icon('key', 20) ?>
                            <input type="password" name="password" placeholder="Masukkan password" required maxlength="64" autocapitalize="off" autocorrect="off" spellcheck="false" autocomplete="current-password" data-password>
                            <button type="button" class="pw-toggle" data-pw-toggle aria-label="Tampilkan password" title="Tampilkan password"><span class="show"><?= icon('eye', 20) ?></span><span class="hide"><?= icon('eye-off', 20) ?></span></button>
                        </div>
                    </label>
                <?php endif; ?>
                <?php if ($verifTgl): ?>
                    <fieldset class="field">
                        <legend>Tanggal Lahir</legend>
                        <div class="dob">
                            <select name="tgl_d" aria-label="Tanggal" required>
                                <option value="">Tgl</option>
                                <?php for ($i = 1; $i <= 31; $i++): ?><option value="<?= $i ?>" <?= (int)$oldTgl['d'] === $i ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?>
                            </select>
                            <select name="tgl_m" aria-label="Bulan" required>
                                <option value="">Bulan</option>
                                <?php for ($i = 1; $i <= 12; $i++): ?><option value="<?= $i ?>" <?= (int)$oldTgl['m'] === $i ? 'selected' : '' ?>><?= nama_bulan($i) ?></option><?php endfor; ?>
                            </select>
                            <select name="tgl_y" aria-label="Tahun" required>
                                <option value="">Tahun</option>
                                <?php for ($i = $tahunIni - 10; $i >= $tahunIni - 30; $i--): ?><option value="<?= $i ?>" <?= (int)$oldTgl['y'] === $i ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?>
                            </select>
                        </div>
                    </fieldset>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary btn-lg btn-block" data-submit>
                    <?= icon($verifPass ? 'lock' : 'search', 20) ?> <span><?= $verifPass ? 'Masuk &amp; Lihat Hasil' : 'Lihat Hasil' ?></span>
                </button>
            </form>
            <?php if ($stat && (int)$stat['total'] > 0): ?>
                <div class="stats">
                    <div><strong><?= (int)$stat['total'] ?></strong><span>Peserta</span></div>
                    <div><strong><?= (int)$stat['lulus'] ?></strong><span>Lulus</span></div>
                    <div><strong><?= round((int)$stat['lulus'] / (int)$stat['total'] * 100, 1) ?>%</strong><span>Persentase</span></div>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>

<footer class="foot">
    <div class="foot-info">
        <?php if ($s['alamat'] !== ''): ?><span><?= icon('pin', 15) ?> <?= e($s['alamat']) ?></span><?php endif; ?>
        <?php if ($s['telepon'] !== ''): ?><span><?= icon('phone', 15) ?> <?= e($s['telepon']) ?></span><?php endif; ?>
        <?php if ($s['email'] !== ''): ?><span><?= icon('mail', 15) ?> <?= e($s['email']) ?></span><?php endif; ?>
        <?php if ($s['website'] !== ''): ?><span><?= icon('globe', 15) ?> <?= e($s['website']) ?></span><?php endif; ?>
    </div>
    <div class="foot-copy"><?= $s['footer'] !== '' ? nl($s['footer']) : '© ' . $tahunIni . ' ' . e($s['nama_sekolah']) ?></div>
</footer>

<canvas class="confetti" aria-hidden="true"></canvas>
<script src="<?= e(asset('assets/js/app.js')) ?>" defer></script>
</body>
</html>
