<?php
declare(strict_types=1);

$s = settings();
$kelas = rows("SELECT COALESCE(kelas, '') AS kelas, COUNT(*) AS n FROM siswa WHERE status = 'LULUS' GROUP BY COALESCE(kelas, '') ORDER BY kelas");
$totalLulus = array_sum(array_column($kelas, 'n'));

admin_header('Cetak SKL', 'skl');
?>
<?php if ($s['skl_aktif'] !== '1'): ?>
    <div class="alert alert-warning"><?= icon('alert', 18) ?> <span>Unduh SKL oleh siswa sedang <b>nonaktif</b>. Admin tetap dapat mencetak dari halaman ini. Aktifkan di <a href="<?= e(admin_url('pengaturan', ['tab' => 'skl'])) ?>">Pengaturan → SKL</a>.</span></div>
<?php endif; ?>
<div class="grid-2">
    <section class="panel">
        <h3>Cetak massal</h3>
        <p class="muted">Satu halaman per siswa berstatus LULUS, urut nama. Gunakan <i>Simpan sebagai PDF</i> di dialog cetak untuk membuat file PDF.</p>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Kelas</th><th class="num">Siswa lulus</th><th></th></tr></thead>
                <tbody>
                <tr><td><b>Semua kelas</b></td><td class="num"><?= $totalLulus ?></td><td class="right"><a class="btn btn-primary btn-sm" target="_blank" href="<?= e(url_to('skl.php?semua=1')) ?>"><?= icon('printer', 15) ?> Cetak</a></td></tr>
                <?php foreach ($kelas as $k): if ($k['kelas'] === '') { continue; } ?>
                    <tr><td><?= e($k['kelas']) ?></td><td class="num"><?= (int)$k['n'] ?></td><td class="right"><a class="btn btn-light btn-sm" target="_blank" href="<?= e(url_to('skl.php?semua=1&kelas=' . rawurlencode($k['kelas']))) ?>"><?= icon('printer', 15) ?> Cetak</a></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <section class="panel">
        <h3>Isi surat</h3>
        <dl class="kv">
            <dt>Judul</dt><dd><?= e($s['skl_judul']) ?></dd>
            <dt>Nomor</dt><dd><?= e($s['skl_nomor'] ?: '–') ?></dd>
            <dt>Tanggal surat</dt><dd><?= e(tgl_indo($s['skl_tanggal'])) ?></dd>
            <dt>Penandatangan</dt><dd><?= e($s['kepala_jabatan']) ?>: <?= e($s['kepala_nama']) ?><?= $s['kepala_nip'] ? ' (NIP ' . e($s['kepala_nip']) . ')' : '' ?></dd>
            <dt>Kertas</dt><dd><?= e($s['skl_kertas']) ?></dd>
            <dt>Tanda tangan/stempel</dt><dd><?= $s['ttd'] ? 'Gambar TTD ✓' : 'Tanpa gambar TTD' ?> · <?= $s['stempel'] ? 'Stempel ✓' : 'Tanpa stempel' ?></dd>
        </dl>
        <a class="btn btn-light" href="<?= e(admin_url('pengaturan', ['tab' => 'skl'])) ?>"><?= icon('settings', 16) ?> Ubah format SKL</a>
    </section>
</div>
<?php
admin_footer();
