<?php
/**
 * Koneksi SQLite (PDO) dan fungsi kueri singkat.
 *
 * SQL di aplikasi ini sengaja dibuat kompatibel dengan SQLite 3.7.x ke atas
 * (tanpa UPSERT, partial index, maupun window function) agar tetap jalan di
 * server lama.
 */
declare(strict_types=1);

function db_file(): string
{
    $name = app_config()['db'] ?? 'kelulusan.sqlite';
    return STORAGE_DIR . '/' . basename($name);
}

function db_connect(string $file): PDO
{
    $pdo = new PDO('sqlite:' . $file, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 10,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 10000');
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA synchronous = NORMAL');
    $pdo->exec('PRAGMA foreign_keys = ON');
    return $pdo;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = db_connect(db_file());
        db_migrate($pdo);
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function rows(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function row(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function val(string $sql, array $params = [])
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

/** Buat tabel bila belum ada. */
function db_create_schema(PDO $pdo): void
{
    $pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS settings (
    key   TEXT PRIMARY KEY,
    value TEXT
);
CREATE TABLE IF NOT EXISTS admins (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    nama       TEXT NOT NULL,
    username   TEXT NOT NULL UNIQUE,
    password   TEXT NOT NULL,
    last_login TEXT,
    created_at TEXT
);
CREATE TABLE IF NOT EXISTS siswa (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    nomor_peserta    TEXT,
    nisn             TEXT,
    nis              TEXT,
    nama             TEXT NOT NULL,
    jk               TEXT,
    tempat_lahir     TEXT,
    tanggal_lahir    TEXT,
    kelas            TEXT,
    jurusan          TEXT,
    nama_ortu        TEXT,
    password         TEXT,
    status           TEXT NOT NULL DEFAULT 'LULUS',
    nilai            TEXT,
    keterangan       TEXT,
    tautan           TEXT,
    dilihat          INTEGER NOT NULL DEFAULT 0,
    dilihat_pertama  TEXT,
    dilihat_terakhir TEXT,
    created_at       TEXT,
    updated_at       TEXT
);
CREATE INDEX IF NOT EXISTS ix_siswa_nomor ON siswa(nomor_peserta);
CREATE INDEX IF NOT EXISTS ix_siswa_nisn ON siswa(nisn);
CREATE INDEX IF NOT EXISTS ix_siswa_kelas ON siswa(kelas, nama);
CREATE INDEX IF NOT EXISTS ix_siswa_nis ON siswa(nis);
CREATE TABLE IF NOT EXISTS log_akses (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    siswa_id   INTEGER,
    kunci      TEXT,
    ip         TEXT,
    user_agent TEXT,
    hasil      TEXT NOT NULL,
    waktu      TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS ix_log_ip ON log_akses(ip, hasil, waktu);
CREATE INDEX IF NOT EXISTS ix_log_waktu ON log_akses(waktu);
SQL);
}

const SCHEMA_VERSION = 2;

/**
 * Perbarui struktur database lama secara otomatis (mis. setelah update
 * aplikasi atau memulihkan backup dari versi sebelumnya).
 */
function db_migrate(PDO $pdo): void
{
    $v = (int)$pdo->query("SELECT value FROM settings WHERE key = 'schema_version'")->fetchColumn();
    if ($v >= SCHEMA_VERSION) {
        return;
    }
    $pdo->beginTransaction();
    try {
        if ($v < 2) {
            $cols = array_column($pdo->query('PRAGMA table_info(siswa)')->fetchAll(PDO::FETCH_ASSOC), 'name');
            if (!in_array('password', $cols, true)) {
                $pdo->exec('ALTER TABLE siswa ADD COLUMN password TEXT');
            }
            $pdo->exec('CREATE INDEX IF NOT EXISTS ix_siswa_nis ON siswa(nis)');
            // NIS disimpan rapi (huruf besar, tanpa spasi) agar cocok saat login
            $pdo->exec("UPDATE siswa SET nis = UPPER(REPLACE(TRIM(nis), ' ', '')) WHERE nis IS NOT NULL");
            $pdo->exec("UPDATE siswa SET nis = NULL WHERE nis = ''");
        }
        $pdo->prepare('INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)')->execute(['schema_version', (string)SCHEMA_VERSION]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/* --------------------------------------------------------------- pengaturan */

function default_settings(): array
{
    $tahun = (int)date('Y');
    $bulan = (int)date('n');
    $tpAwal = $bulan >= 7 ? $tahun : $tahun - 1;
    return [
        'nama_sekolah' => 'SMA Negeri 1 Contoh',
        'npsn' => '',
        'kop_instansi' => "PEMERINTAH PROVINSI CONTOH\nDINAS PENDIDIKAN DAN KEBUDAYAAN",
        'alamat' => 'Jl. Pendidikan No. 1, Kota Contoh',
        'kota' => 'Kota Contoh',
        'telepon' => '',
        'email' => '',
        'website' => '',
        'logo' => '',
        'tahun_pelajaran' => $tpAwal . '/' . ($tpAwal + 1),
        'judul' => 'Pengumuman Kelulusan',
        'subjudul' => 'Peserta Didik Kelas XII',
        'waktu_buka' => date('Y-m-d\TH:i', strtotime('+7 days 15:00')),
        'waktu_tutup' => '',
        'zona_waktu' => 'Asia/Jakarta',
        'info_sebelum' => 'Hasil kelulusan dapat dilihat setelah hitung mundur selesai. Siapkan Nomor Peserta/NISN dan tanggal lahir Anda.',
        'info_tutup' => 'Masa pengumuman kelulusan secara daring telah berakhir. Silakan hubungi sekolah untuk informasi lebih lanjut.',
        'pesan_lulus' => 'Selamat! Kerja keras Anda terbayar. Teruslah belajar, jaga nama baik sekolah, dan rayakan kelulusan dengan cara yang positif.',
        'pesan_tidak_lulus' => 'Tetap semangat. Hasil ini bukan akhir dari segalanya. Silakan hubungi wali kelas atau bagian kesiswaan untuk informasi dan langkah selanjutnya.',
        'pesan_ditunda' => 'Status kelulusan Anda masih dalam proses. Silakan hubungi wali kelas atau bagian kesiswaan sekolah.',
        'mode_verifikasi' => 'tgl_lahir',
        'label_nomor' => 'Nomor Peserta / NISN',
        'label_nis' => 'NIS',
        'tampil_nilai' => '0',
        'label_nilai' => 'Rata-rata Nilai',
        'tampil_statistik' => '0',
        'tema' => 'aurora',
        'latar' => '',
        'latar_gelap' => '60',
        'footer' => '',
        'batas_percobaan' => '20',
        'percaya_proxy' => '0',
        'skl_aktif' => '1',
        'skl_judul' => 'SURAT KETERANGAN LULUS',
        'skl_nomor' => '400.3.11/___/SMA/' . ($tpAwal + 1),
        'skl_pembuka' => 'Yang bertanda tangan di bawah ini, Kepala {sekolah}, menerangkan bahwa:',
        'skl_penutup' => 'dari satuan pendidikan {sekolah} Tahun Pelajaran {tahun} berdasarkan hasil rapat dewan guru dan kriteria kelulusan yang telah ditetapkan. Surat keterangan ini berlaku sementara sampai diterbitkannya ijazah.',
        'skl_tanggal' => date('Y-m-d'),
        'skl_kertas' => 'A4',
        'skl_pasfoto' => '1',
        'kepala_jabatan' => 'Kepala Sekolah',
        'kepala_nama' => 'Nama Kepala Sekolah, S.Pd., M.Pd.',
        'kepala_nip' => '',
        'ttd' => '',
        'stempel' => '',
    ];
}

function settings(bool $reload = false): array
{
    static $cache = null;
    if ($cache === null || $reload) {
        $cache = default_settings();
        foreach (rows('SELECT key, value FROM settings') as $r) {
            $cache[$r['key']] = (string)$r['value'];
        }
    }
    return $cache;
}

function setting(string $key, string $default = ''): string
{
    return settings()[$key] ?? $default;
}

function settings_save(array $values): void
{
    $st = db()->prepare('INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)');
    foreach ($values as $k => $v) {
        $st->execute([(string)$k, (string)$v]);
    }
    settings(true);
}
