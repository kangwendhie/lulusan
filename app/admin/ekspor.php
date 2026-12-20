<?php
declare(strict_types=1);

$where = [];
$par = [];
$fq = input_str('q');
$fk = input_str('kelas');
$fs = input_str('status');
if ($fq !== '') {
    $where[] = '(nama LIKE ? OR nomor_peserta LIKE ? OR nisn LIKE ? OR nis LIKE ?)';
    array_push($par, "%$fq%", "%$fq%", "%$fq%", "%$fq%");
}
if ($fk !== '') {
    $where[] = 'kelas = ?';
    $par[] = $fk;
}
if (isset(status_list()[$fs])) {
    $where[] = 'status = ?';
    $par[] = $fs;
}
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$cols = siswa_fields();
$data = rows('SELECT ' . implode(',', $cols) . ", dilihat, dilihat_pertama, dilihat_terakhir FROM siswa $w ORDER BY kelas, nama", $par);
foreach ($data as &$r) {
    $r['tanggal_lahir'] = $r['tanggal_lahir'] ? date('d-m-Y', strtotime($r['tanggal_lahir'])) : '';
}
unset($r);
send_csv('data-kelulusan-' . now_dt()->format('Ymd-His') . '.csv', array_merge($cols, ['dilihat', 'dilihat_pertama', 'dilihat_terakhir']), $data);
