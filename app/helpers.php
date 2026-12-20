<?php
/**
 * Fungsi bantu umum.
 */
declare(strict_types=1);

/* ------------------------------------------------------------------ output */

function e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Teks multi-baris aman untuk HTML. */
function nl(string $v): string
{
    return nl2br(e($v), false);
}

function str_cut(string $s, int $len): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($s, 0, $len);
    }
    return substr($s, 0, $len);
}

function upper(string $s): string
{
    return function_exists('mb_strtoupper') ? mb_strtoupper($s) : strtoupper($s);
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

/** Path dasar aplikasi relatif dari domain, mis. "" atau "/kelulusan". */
function base_path(): string
{
    static $base = null;
    if ($base === null) {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        if (basename($dir) === 'admin') {
            $dir = str_replace('\\', '/', dirname($dir));
        }
        $base = rtrim($dir, '/.');
    }
    return $base;
}

function url_to(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = APP_ROOT . '/' . ltrim($path, '/');
    $v = is_file($file) ? (string)filemtime($file) : APP_VERSION;
    return url_to($path) . '?v=' . $v;
}

/** URL file di uploads/, atau '' bila kosong/filenya sudah tidak ada. */
function upload_url(string $file): string
{
    $file = basename($file);
    if ($file === '' || !is_file(UPLOAD_DIR . '/' . $file)) {
        return '';
    }
    return url_to('uploads/' . rawurlencode($file)) . '?v=' . filemtime(UPLOAD_DIR . '/' . $file);
}

function admin_url(string $page = 'dashboard', array $params = []): string
{
    return url_to('admin/index.php') . '?' . http_build_query(['p' => $page] + $params);
}

/* ------------------------------------------------------------------- input */

function input(string $key, $default = null)
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function input_str(string $key, string $default = ''): string
{
    $v = input($key, $default);
    return is_string($v) ? $v : $default;
}

function input_int(string $key, int $default = 0): int
{
    $v = input($key);
    return is_numeric($v) ? (int)$v : $default;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function nn(?string $v): ?string
{
    $v = trim((string)$v);
    return $v === '' ? null : $v;
}

/* ------------------------------------------------------------ flash & csrf */

function flash(string $type, string $msg): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'msg' => $msg];
}

function flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($t) && !empty($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $t);
}

/* ----------------------------------------------------------------- request */

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (($_SERVER['SERVER_PORT'] ?? '') === '443') {
        return true;
    }
    return strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

function client_ip(): string
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    if (is_installed() && setting('percaya_proxy') === '1') {
        $cands = [
            $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '',
            explode(',', (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))[0],
            $_SERVER['HTTP_X_REAL_IP'] ?? '',
        ];
        foreach ($cands as $c) {
            $c = trim((string)$c);
            if ($c !== '' && filter_var($c, FILTER_VALIDATE_IP)) {
                return $c;
            }
        }
    }
    return $ip;
}

function send_security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

function no_cache(): void
{
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    no_cache();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/* ------------------------------------------------------------------- waktu */

function zona_list(): array
{
    return [
        'Asia/Jakarta' => 'WIB (Asia/Jakarta, UTC+7)',
        'Asia/Makassar' => 'WITA (Asia/Makassar, UTC+8)',
        'Asia/Jayapura' => 'WIT (Asia/Jayapura, UTC+9)',
    ];
}

function app_tz(): DateTimeZone
{
    static $tz = null;
    if ($tz === null) {
        $name = is_installed() ? setting('zona_waktu', 'Asia/Jakarta') : 'Asia/Jakarta';
        try {
            $tz = new DateTimeZone($name);
        } catch (Throwable) {
            $tz = new DateTimeZone('Asia/Jakarta');
        }
        date_default_timezone_set($tz->getName());
    }
    return $tz;
}

function tz_label(): string
{
    return match (app_tz()->getName()) {
        'Asia/Jakarta' => 'WIB',
        'Asia/Makassar' => 'WITA',
        'Asia/Jayapura' => 'WIT',
        default => app_tz()->getName(),
    };
}

function now_dt(): DateTimeImmutable
{
    return new DateTimeImmutable('now', app_tz());
}

function now_str(): string
{
    return now_dt()->format('Y-m-d H:i:s');
}

/** Ubah "2027-05-04T15:00" / "2027-05-04 15:00" menjadi DateTimeImmutable. */
function parse_local(?string $v): ?DateTimeImmutable
{
    $v = trim((string)$v);
    if ($v === '') {
        return null;
    }
    $v = str_replace('T', ' ', $v);
    foreach (['Y-m-d H:i:s', 'Y-m-d H:i'] as $f) {
        $d = DateTimeImmutable::createFromFormat('!' . $f, $v, app_tz());
        if ($d !== false) {
            return $d;
        }
    }
    return null;
}

/**
 * Status pengumuman saat ini.
 * @return array{state:string, open:?DateTimeImmutable, close:?DateTimeImmutable, now:DateTimeImmutable}
 */
function announce_state(): array
{
    $now = now_dt();
    $open = parse_local(setting('waktu_buka'));
    $close = parse_local(setting('waktu_tutup'));
    if ($open === null || $now < $open) {
        $state = 'belum';
    } elseif ($close !== null && $now >= $close) {
        $state = 'tutup';
    } else {
        $state = 'buka';
    }
    return ['state' => $state, 'open' => $open, 'close' => $close, 'now' => $now];
}

function ms(DateTimeInterface $d): int
{
    return (int)$d->format('U') * 1000;
}

function nama_bulan(int $m): string
{
    return ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus',
        'September', 'Oktober', 'November', 'Desember'][$m] ?? '';
}

/** Format tanggal Indonesia, mis. "Senin, 4 Mei 2027 pukul 15.00 WIB". */
function tgl_indo($date, bool $hari = false, bool $jam = false): string
{
    if ($date === null || $date === '') {
        return '';
    }
    if (!$date instanceof DateTimeInterface) {
        $s = (string)$date;
        $date = parse_local($s) ?? DateTimeImmutable::createFromFormat('!Y-m-d', substr($s, 0, 10), app_tz());
        if (!$date) {
            return $s;
        }
    }
    $namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][(int)$date->format('w')];
    $out = (int)$date->format('j') . ' ' . nama_bulan((int)$date->format('n')) . ' ' . $date->format('Y');
    if ($hari) {
        $out = $namaHari . ', ' . $out;
    }
    if ($jam) {
        $out .= ' pukul ' . $date->format('H.i') . ' ' . tz_label();
    }
    return $out;
}

/* ------------------------------------------------------------ data & label */

function status_list(): array
{
    return ['LULUS' => 'Lulus', 'TIDAK LULUS' => 'Tidak Lulus', 'DITUNDA' => 'Ditunda'];
}

/** Terjemahkan teks status dari file impor. */
function normalize_status(?string $v, ?string $default = null): ?string
{
    $v = strtolower(trim((string)$v));
    $v = preg_replace('/[^a-z0-9]+/', ' ', $v);
    $v = trim((string)$v);
    if ($v === '') {
        return $default;
    }
    if (in_array($v, ['lulus', 'l', '1', 'y', 'ya', 'yes', 'lls'], true)) {
        return 'LULUS';
    }
    if (in_array($v, ['tidak lulus', 'tidak', 'tl', 'tdk lulus', 'belum lulus', '0', 'n', 'no', 'gagal'], true)) {
        return 'TIDAK LULUS';
    }
    if (in_array($v, ['ditunda', 'tunda', 'pending', 'proses', 'd', 'hubungi sekolah'], true)) {
        return 'DITUNDA';
    }
    return null;
}

function normalize_jk(?string $v): ?string
{
    $v = strtoupper(trim((string)$v));
    if ($v === '') {
        return null;
    }
    if (in_array($v, ['L', 'LK', 'LAKI-LAKI', 'LAKI LAKI', 'PRIA', 'M'], true)) {
        return 'L';
    }
    if (in_array($v, ['P', 'PR', 'PEREMPUAN', 'WANITA', 'F'], true)) {
        return 'P';
    }
    return null;
}

/** Bersihkan nomor peserta / NISN yang diketik pengguna. */
function clean_key(string $v): string
{
    return strtoupper(preg_replace('/\s+/', '', trim($v)) ?? '');
}

function theme_list(): array
{
    return [
        'aurora' => ['Aurora (biru–ungu)', '#6366f1', '#22d3ee'],
        'emerald' => ['Emerald (hijau–toska)', '#10b981', '#a3e635'],
        'sunset' => ['Sunset (oranye–merah muda)', '#f97316', '#ec4899'],
        'royal' => ['Royal (ungu–emas)', '#8b5cf6', '#f59e0b'],
        'ocean' => ['Ocean (biru laut)', '#0ea5e9', '#2dd4bf'],
    ];
}

function placeholders(string $tpl, array $siswa = []): string
{
    $map = [
        '{sekolah}' => setting('nama_sekolah'),
        '{tahun}' => setting('tahun_pelajaran'),
        '{kota}' => setting('kota'),
        '{nama}' => $siswa['nama'] ?? '',
        '{nomor_peserta}' => $siswa['nomor_peserta'] ?? '',
        '{nisn}' => $siswa['nisn'] ?? '',
        '{nis}' => $siswa['nis'] ?? '',
        '{kelas}' => $siswa['kelas'] ?? '',
    ];
    return strtr($tpl, $map);
}

function initials(string $nama): string
{
    $parts = preg_split('/\s+/', trim($nama)) ?: [];
    $s = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $s .= str_cut($p, 1);
    }
    return upper($s);
}

/* ------------------------------------------------------------------ upload */

/**
 * Simpan gambar unggahan ke folder uploads/. Mengembalikan nama file baru
 * atau null bila tidak ada file yang diunggah.
 */
function upload_image(string $field, string $prefix, int $maxMb = 2): ?string
{
    $f = $_FILES[$field] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        throw new RuntimeException('Ukuran gambar melebihi batas unggah server (upload_max_filesize). Perkecil gambar atau naikkan batasnya di pengaturan PHP aaPanel.');
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        throw new RuntimeException('Gagal mengunggah gambar (kode ' . (int)$f['error'] . ').');
    }
    if ($f['size'] > $maxMb * 1024 * 1024) {
        throw new RuntimeException('Ukuran gambar maksimal ' . $maxMb . ' MB.');
    }
    $info = @getimagesize($f['tmp_name']);
    $ext = match ($info[2] ?? 0) {
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_WEBP => 'webp',
        IMAGETYPE_GIF => 'gif',
        default => null,
    };
    if ($ext === null) {
        throw new RuntimeException('File harus berupa gambar PNG, JPG, WEBP, atau GIF.');
    }
    $name = $prefix . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        throw new RuntimeException('Folder uploads/ tidak dapat ditulis.');
    }
    return $name;
}

function delete_upload(string $file): void
{
    $file = basename($file);
    if ($file !== '' && is_file(UPLOAD_DIR . '/' . $file)) {
        @unlink(UPLOAD_DIR . '/' . $file);
    }
}

/* -------------------------------------------------------------- pencatatan */

function log_akses(?int $siswaId, string $kunci, string $hasil): void
{
    try {
        q('INSERT INTO log_akses (siswa_id, kunci, ip, user_agent, hasil, waktu) VALUES (?, ?, ?, ?, ?, ?)', [
            $siswaId,
            str_cut($kunci, 60),
            client_ip(),
            str_cut((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 250),
            $hasil,
            now_str(),
        ]);
    } catch (Throwable $e) {
        error_log('log_akses: ' . $e->getMessage());
    }
}

/** Jumlah percobaan gagal dari IP ini dalam rentang menit tertentu. */
function failed_attempts(string $hasil, int $minutes): int
{
    $since = now_dt()->modify('-' . $minutes . ' minutes')->format('Y-m-d H:i:s');
    return (int)val('SELECT COUNT(*) FROM log_akses WHERE ip = ? AND hasil = ? AND waktu >= ?', [client_ip(), $hasil, $since]);
}

/* ------------------------------------------------------------------- ikon */

/** Ikon SVG sebaris. */
function icon(string $name, int $size = 20): string
{
    $p = [
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'printer' => '<path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8" rx="1"/>',
        'refresh' => '<path d="M3 12a9 9 0 0 1 15.5-6.2L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-15.5 6.2L3 16"/><path d="M3 21v-5h5"/>',
        'link' => '<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 16v-4M12 8h.01"/>',
        'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'cap' => '<path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
        'key' => '<circle cx="7.5" cy="15.5" r="4.5"/><path d="m10.7 12.3 9.8-9.8"/><path d="m16 7 3 3"/><path d="m19 4 2 2"/>',
        'image' => '<rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/>',
        'eye-off' => '<path d="M9.9 4.2A10 10 0 0 1 12 4c6.5 0 10 8 10 8a17.6 17.6 0 0 1-2.2 3.2"/><path d="M6.6 6.6A17.5 17.5 0 0 0 2 12s3.5 8 10 8a9.7 9.7 0 0 0 5.4-1.6"/><path d="M14.1 14.1a3 3 0 1 1-4.2-4.2"/><path d="m2 2 20 20"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'pin' => '<path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z"/><circle cx="12" cy="10" r="2.5"/>',
        'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z"/>',
        'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 6-10 7L2 6"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
        'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M10 21v-6h4v6"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z"/>',
        'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'database' => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14c0 1.7 4 3 9 3s9-1.3 9-3V5"/><path d="M3 12c0 1.7 4 3 9 3s9-1.3 9-3"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'edit' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        'trash' => '<path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'external' => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
        'alert' => '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/>',
    ][$name] ?? '';
    return '<svg class="ic" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/* ------------------------------------------------------------- data siswa */

function siswa_fields(): array
{
    return ['nomor_peserta', 'nisn', 'nis', 'nama', 'jk', 'tempat_lahir', 'tanggal_lahir', 'kelas', 'jurusan',
        'nama_ortu', 'password', 'status', 'nilai', 'keterangan', 'tautan'];
}

/** Password acak yang mudah dibaca (tanpa huruf/angka yang mirip: 0/o, 1/l/i). */
function generate_password(int $len = 6): string
{
    $chars = 'abcdefghjkmnpqrstuvwxyz23456789';
    $out = '';
    for ($i = 0; $i < $len; $i++) {
        $out .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $out;
}

/** Mode verifikasi saat siswa memeriksa hasil. */
function verif_modes(): array
{
    return [
        'tgl_lahir' => 'Nomor peserta/NISN + tanggal lahir',
        'nis_password' => 'NIS + password',
        'nomor' => 'Nomor peserta/NISN saja',
    ];
}

/**
 * Rapikan dan validasi data siswa. Mengembalikan [data, daftar_kesalahan].
 * $parseDate: fungsi pengurai tanggal (form memakai Y-m-d, impor memakai parse_tanggal).
 */
function siswa_clean(array $in, ?string $defaultStatus = 'LULUS', ?callable $parseDate = null): array
{
    $err = [];
    $d = [];
    $d['nomor_peserta'] = nn(clean_key((string)($in['nomor_peserta'] ?? '')));
    $d['nisn'] = nn(preg_replace('/\s+/', '', (string)($in['nisn'] ?? '')));
    $d['nis'] = nn(clean_key((string)($in['nis'] ?? '')));
    $d['nama'] = trim(preg_replace('/\s+/', ' ', (string)($in['nama'] ?? '')) ?? '');
    $d['jk'] = normalize_jk($in['jk'] ?? null);
    $d['tempat_lahir'] = nn((string)($in['tempat_lahir'] ?? ''));
    $rawTgl = trim((string)($in['tanggal_lahir'] ?? ''));
    $d['tanggal_lahir'] = $rawTgl === '' ? null : ($parseDate ? $parseDate($rawTgl) : (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawTgl) ? $rawTgl : null));
    $d['kelas'] = nn((string)($in['kelas'] ?? ''));
    $d['jurusan'] = nn((string)($in['jurusan'] ?? ''));
    $d['nama_ortu'] = nn((string)($in['nama_ortu'] ?? ''));
    $d['password'] = nn((string)($in['password'] ?? ''));
    $d['status'] = normalize_status((string)($in['status'] ?? ''), $defaultStatus);
    $d['nilai'] = nn((string)($in['nilai'] ?? ''));
    $d['keterangan'] = nn((string)($in['keterangan'] ?? ''));
    $d['tautan'] = nn((string)($in['tautan'] ?? ''));

    if ($d['nama'] === '') {
        $err[] = 'Nama wajib diisi.';
    }
    if ($d['nomor_peserta'] === null && $d['nisn'] === null && $d['nis'] === null) {
        $err[] = 'Isi Nomor Peserta, NISN, atau NIS (minimal salah satu).';
    }
    if ($d['password'] !== null && (strlen($d['password']) < 4 || preg_match('/\s/', $d['password']))) {
        $err[] = 'Password minimal 4 karakter dan tanpa spasi.';
    }
    if ($rawTgl !== '' && $d['tanggal_lahir'] === null) {
        $err[] = 'Format tanggal lahir tidak dikenali (' . $rawTgl . ').';
    }
    if ($d['status'] === null) {
        $err[] = 'Status tidak dikenali (' . ($in['status'] ?? '') . '). Gunakan LULUS, TIDAK LULUS, atau DITUNDA.';
    }
    if ($d['tautan'] !== null && !preg_match('#^https?://#i', $d['tautan'])) {
        $err[] = 'Tautan dokumen harus diawali http:// atau https://';
    }
    foreach (['nama' => 150, 'nomor_peserta' => 40, 'nisn' => 20, 'nis' => 30, 'password' => 64, 'keterangan' => 2000, 'tautan' => 500] as $k => $max) {
        if ($d[$k] !== null && strlen((string)$d[$k]) > $max) {
            $err[] = 'Isian ' . str_replace('_', ' ', $k) . ' terlalu panjang.';
        }
    }
    return [$d, $err];
}

/** Cari siswa lain yang memakai nomor peserta / NISN yang sama. */
function siswa_conflict(array $d, ?int $exceptId = null): ?string
{
    if ($d['nomor_peserta'] !== null) {
        $id = val('SELECT id FROM siswa WHERE nomor_peserta = ? AND id <> ?', [$d['nomor_peserta'], (int)$exceptId]);
        if ($id) {
            return 'Nomor peserta ' . $d['nomor_peserta'] . ' sudah dipakai siswa lain.';
        }
    }
    if ($d['nisn'] !== null) {
        $id = val('SELECT id FROM siswa WHERE nisn = ? AND id <> ?', [$d['nisn'], (int)$exceptId]);
        if ($id) {
            return 'NISN ' . $d['nisn'] . ' sudah dipakai siswa lain.';
        }
    }
    if ($d['nis'] !== null) {
        $id = val('SELECT id FROM siswa WHERE nis = ? AND id <> ?', [$d['nis'], (int)$exceptId]);
        if ($id) {
            return 'NIS ' . $d['nis'] . ' sudah dipakai siswa lain.';
        }
    }
    return null;
}

function siswa_insert(array $d): int
{
    $cols = siswa_fields();
    $now = now_str();
    q('INSERT INTO siswa (' . implode(',', $cols) . ', created_at, updated_at) VALUES (' . implode(',', array_fill(0, count($cols) + 2, '?')) . ')',
        array_merge(array_map(fn($c) => $d[$c], $cols), [$now, $now]));
    return (int)db()->lastInsertId();
}

function siswa_update(int $id, array $d): void
{
    $cols = siswa_fields();
    q('UPDATE siswa SET ' . implode(', ', array_map(fn($c) => $c . ' = ?', $cols)) . ', updated_at = ? WHERE id = ?',
        array_merge(array_map(fn($c) => $d[$c], $cols), [now_str(), $id]));
}
