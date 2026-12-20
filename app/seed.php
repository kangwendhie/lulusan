<?php
/**
 * Data siswa contoh untuk mencoba aplikasi.
 */
declare(strict_types=1);

function seed_contoh(PDO $pdo, string $now): void
{
    $data = [
        // nomor_peserta, nisn, nis, nama, jk, tempat, tgl, kelas, jurusan, ortu, status, nilai, keterangan
        ['12-001-001-8', '0081234501', '2301', 'Ahmad Fauzi Ramadhan', 'L', 'Bandung', '2008-03-15', 'XII MIPA 1', 'MIPA', 'Budi Santoso', 'LULUS', '88,40', null],
        ['12-001-002-7', '0081234502', '2302', 'Siti Nur Aisyah', 'P', 'Garut', '2008-11-02', 'XII MIPA 1', 'MIPA', 'Hasanudin', 'LULUS', '91,25', null],
        ['12-001-003-6', '0081234503', '2303', 'Rizky Pratama', 'L', 'Cimahi', '2008-07-21', 'XII MIPA 1', 'MIPA', 'Agus Pratama', 'LULUS', '84,10', null],
        ['12-001-004-5', '0081234504', '2304', 'Dewi Lestari', 'P', 'Sumedang', '2009-01-09', 'XII MIPA 2', 'MIPA', 'Wahyu Hidayat', 'LULUS', '86,75', null],
        ['12-001-005-4', '0081234505', '2305', 'Muhammad Iqbal', 'L', 'Bandung', '2008-05-30', 'XII MIPA 2', 'MIPA', 'Iwan Setiawan', 'DITUNDA', '79,50', 'Silakan melengkapi administrasi di ruang Tata Usaha.'],
        ['12-001-006-3', '0081234506', '2306', 'Nabila Putri Azzahra', 'P', 'Tasikmalaya', '2008-09-12', 'XII MIPA 2', 'MIPA', 'Dedi Kurniawan', 'LULUS', '93,00', null],
        ['12-001-007-2', '0081234507', '2307', 'Fajar Nugraha', 'L', 'Subang', '2008-12-25', 'XII IPS 1', 'IPS', 'Ujang Suryana', 'LULUS', '82,60', null],
        ['12-001-008-1', '0081234508', '2308', 'Intan Permatasari', 'P', 'Bandung', '2008-04-04', 'XII IPS 1', 'IPS', 'Yayan Sopyan', 'LULUS', '87,20', null],
        ['12-001-009-9', '0081234509', '2309', 'Andi Saputra', 'L', 'Purwakarta', '2008-08-17', 'XII IPS 1', 'IPS', 'Rahmat Hidayat', 'TIDAK LULUS', '68,30', 'Silakan temui wali kelas untuk informasi lebih lanjut.'],
        ['12-001-010-8', '0081234510', '2310', 'Putri Ayu Wulandari', 'P', 'Cianjur', '2009-02-14', 'XII IPS 2', 'IPS', 'Asep Saepudin', 'LULUS', '85,90', null],
        ['12-001-011-7', '0081234511', '2311', 'Bagus Setiawan', 'L', 'Bandung', '2008-06-06', 'XII IPS 2', 'IPS', 'Eko Prasetyo', 'LULUS', '80,45', null],
        ['12-001-012-6', '0081234512', '2312', 'Zahra Khairunnisa', 'P', 'Bekasi', '2008-10-28', 'XII IPS 2', 'IPS', 'Hendra Gunawan', 'LULUS', '90,15', null],
    ];
    $st = $pdo->prepare('INSERT INTO siswa (nomor_peserta, nisn, nis, nama, jk, tempat_lahir, tanggal_lahir, kelas, jurusan, nama_ortu, status, nilai, keterangan, password, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($data as $r) {
        $r[0] = strtoupper($r[0]);
        $st->execute(array_merge($r, [generate_password(), $now, $now]));
    }
}
