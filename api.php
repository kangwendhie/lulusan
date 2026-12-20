<?php
/**
 * Endpoint ringan untuk hitung mundur: memberi tahu browser apakah
 * pengumuman sudah dibuka menurut jam server. Tidak membuka sesi agar
 * tetap ringan saat diakses banyak siswa bersamaan.
 */
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

if (!is_installed()) {
    json_out(['ok' => false, 'pesan' => 'Aplikasi belum dipasang.'], 503);
}

$aksi = (string)($_GET['aksi'] ?? 'status');
if ($aksi !== 'status') {
    json_out(['ok' => false, 'pesan' => 'Aksi tidak dikenal.'], 404);
}

$st = announce_state();
json_out([
    'ok' => true,
    'state' => $st['state'],
    'now' => ms($st['now']),
    'open' => $st['open'] ? ms($st['open']) : null,
    'close' => $st['close'] ? ms($st['close']) : null,
]);
