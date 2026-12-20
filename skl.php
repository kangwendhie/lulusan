<?php
/**
 * Surat Keterangan Lulus (SKL) siap cetak.
 * - Siswa : SKL miliknya sendiri, setelah berhasil cek kelulusan.
 * - Admin : ?id=ID untuk satu siswa, ?semua=1[&kelas=...] untuk cetak massal.
 */
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

if (!is_installed()) {
    redirect(url_to('install.php'));
}
start_session();
send_security_headers();
no_cache();

$s = settings();
$admin = current_admin();
$list = [];

if ($admin && (isset($_GET['id']) || isset($_GET['semua']))) {
    if (isset($_GET['id'])) {
        $r = row('SELECT * FROM siswa WHERE id = ?', [(int)$_GET['id']]);
        $list = $r ? [$r] : [];
    } else {
        $kelas = trim((string)($_GET['kelas'] ?? ''));
        $list = $kelas === ''
            ? rows("SELECT * FROM siswa WHERE status = 'LULUS' ORDER BY kelas, nama")
            : rows("SELECT * FROM siswa WHERE status = 'LULUS' AND kelas = ? ORDER BY nama", [$kelas]);
    }
} else {
    $st = announce_state();
    $preview = $admin && !empty($_SESSION['pratinjau']);
    $id = (int)($_SESSION['hasil_id'] ?? 0);
    $r = $id ? row('SELECT * FROM siswa WHERE id = ?', [$id]) : null;
    $allowed = $r && $r['status'] === 'LULUS' && $s['skl_aktif'] === '1' && ($st['state'] === 'buka' || $preview);
    if (!$allowed) {
        http_response_code(403);
        echo '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Akses ditolak</title>'
            . '<body style="font-family:system-ui,sans-serif;display:grid;place-items:center;min-height:90vh;text-align:center;color:#334155">'
            . '<div><h1 style="font-size:1.4rem">Surat keterangan tidak dapat dibuka</h1><p>Silakan cek kelulusan terlebih dahulu di halaman pengumuman.</p>'
            . '<p><a href="' . e(url_to('index.php')) . '">Kembali ke halaman pengumuman</a></p></div></body>';
        exit;
    }
    $list = [$r];
}

$kertas = $s['skl_kertas'] === 'F4' ? 'F4' : 'A4';
$logo = $s['logo'] !== '' ? upload_url($s['logo']) : '';
$ttd = $s['ttd'] !== '' ? upload_url($s['ttd']) : '';
$stempel = $s['stempel'] !== '' ? upload_url($s['stempel']) : '';
$kop = array_values(array_filter(array_map('trim', explode("\n", $s['kop_instansi'])), fn($l) => $l !== ''));
$tglSurat = tgl_indo($s['skl_tanggal'] !== '' ? $s['skl_tanggal'] : now_dt()->format('Y-m-d'));
$kontak = implode(' · ', array_filter([
    $s['telepon'] !== '' ? 'Telp. ' . $s['telepon'] : '',
    $s['email'] !== '' ? 'Email: ' . $s['email'] : '',
    $s['website'] !== '' ? $s['website'] : '',
]));
$judulDok = count($list) === 1 ? 'SKL ' . $list[0]['nama'] : 'SKL ' . count($list) . ' siswa';
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judulDok) ?></title>
<link rel="stylesheet" href="<?= e(asset('assets/css/skl.css')) ?>">
<style>@page { size: <?= $kertas === 'F4' ? '215mm 330mm' : 'A4' ?>; margin: 0; }
.sheet { width: <?= $kertas === 'F4' ? '215mm' : '210mm' ?>; min-height: <?= $kertas === 'F4' ? '330mm' : '297mm' ?>; }</style>
</head>
<body>
<div class="toolbar">
    <div><strong><?= e($judulDok) ?></strong> · Kertas <?= $kertas ?></div>
    <div>
        <?php if (!$list): ?><span>Tidak ada siswa berstatus LULUS untuk dicetak.</span><?php endif; ?>
        <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>
</div>

<?php foreach ($list as $sw):
    $ttl = trim(($sw['tempat_lahir'] ?? '') . ($sw['tanggal_lahir'] ? ', ' . tgl_indo($sw['tanggal_lahir']) : ''), ', ');
    $rowsData = [
        'Nama' => upper((string)$sw['nama']),
        'Tempat, Tanggal Lahir' => $ttl,
        'Nomor Induk Siswa' => $sw['nis'],
        'NISN' => $sw['nisn'],
        'Nomor Peserta' => $sw['nomor_peserta'],
        'Kelas' => trim(($sw['kelas'] ?? '') . ($sw['jurusan'] ? ' / ' . $sw['jurusan'] : ''), ' /'),
        'Nama Orang Tua/Wali' => $sw['nama_ortu'],
    ];
    if ($s['tampil_nilai'] === '1' && (string)$sw['nilai'] !== '') {
        $rowsData[$s['label_nilai']] = $sw['nilai'];
    }
    ?>
<section class="sheet">
    <header class="kop">
        <?php if ($logo): ?><img class="kop-logo" src="<?= e($logo) ?>" alt=""><?php endif; ?>
        <div class="kop-text">
            <?php foreach ($kop as $line): ?><div class="kop-line"><?= e($line) ?></div><?php endforeach; ?>
            <div class="kop-school"><?= e(upper($s['nama_sekolah'])) ?></div>
            <?php if ($s['npsn'] !== ''): ?><div class="kop-small">NPSN: <?= e($s['npsn']) ?></div><?php endif; ?>
            <div class="kop-small"><?= e($s['alamat']) ?></div>
            <?php if ($kontak !== ''): ?><div class="kop-small"><?= e($kontak) ?></div><?php endif; ?>
        </div>
    </header>

    <h1 class="doc-title"><?= e(upper($s['skl_judul'])) ?></h1>
    <?php if (trim($s['skl_nomor']) !== ''): ?><p class="doc-no">Nomor: <?= e(placeholders($s['skl_nomor'], $sw)) ?></p><?php endif; ?>

    <p class="para"><?= e(placeholders($s['skl_pembuka'], $sw)) ?></p>

    <table class="data">
        <?php foreach ($rowsData as $k => $v): if ((string)$v === '') { continue; } ?>
            <tr><td class="k"><?= e($k) ?></td><td class="c">:</td><td class="v"><?= e($v) ?></td></tr>
        <?php endforeach; ?>
    </table>

    <p class="para center">dinyatakan</p>
    <div class="verdict">LULUS</div>
    <p class="para"><?= e(placeholders($s['skl_penutup'], $sw)) ?></p>
    <p class="para">Demikian surat keterangan ini dibuat untuk dapat dipergunakan sebagaimana mestinya.</p>

    <div class="sign">
        <?php if ($s['skl_pasfoto'] === '1'): ?>
            <div class="photo">Pas foto<br>3 × 4</div>
        <?php else: ?>
            <div></div>
        <?php endif; ?>
        <div class="sign-box">
            <div><?= e($s['kota']) ?>, <?= e($tglSurat) ?></div>
            <div><?= e($s['kepala_jabatan']) ?>,</div>
            <div class="sign-space">
                <?php if ($stempel): ?><img class="stamp" src="<?= e($stempel) ?>" alt=""><?php endif; ?>
                <?php if ($ttd): ?><img class="ttd" src="<?= e($ttd) ?>" alt=""><?php endif; ?>
            </div>
            <div class="sign-name"><?= e($s['kepala_nama']) ?></div>
            <?php if ($s['kepala_nip'] !== ''): ?><div>NIP. <?= e($s['kepala_nip']) ?></div><?php endif; ?>
        </div>
    </div>
    <footer class="doc-foot">Dokumen ini dicetak dari laman pengumuman kelulusan <?= e($s['nama_sekolah']) ?> pada <?= e(tgl_indo(now_dt(), false, true)) ?>.</footer>
</section>
<?php endforeach; ?>
</body>
</html>
