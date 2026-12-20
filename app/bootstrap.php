<?php
/**
 * Pemuat utama aplikasi Pengumuman Kelulusan.
 * Dipanggil oleh setiap halaman yang dapat diakses dari web.
 */
declare(strict_types=1);

if (PHP_VERSION_ID < 80000) {
    http_response_code(500);
    exit('Aplikasi ini membutuhkan PHP 8.0 atau lebih baru.');
}

define('APP_ROOT', dirname(__DIR__));
define('APP_VERSION', '1.0.0');
define('STORAGE_DIR', APP_ROOT . '/storage');
define('UPLOAD_DIR', APP_ROOT . '/uploads');
define('CONFIG_FILE', STORAGE_DIR . '/config.php');

ini_set('display_errors', '0');
ini_set('log_errors', '1');
if (is_dir(STORAGE_DIR) && is_writable(STORAGE_DIR)) {
    ini_set('error_log', STORAGE_DIR . '/error.log');
}
error_reporting(E_ALL);
mb_internal_encoding_safe();

require __DIR__ . '/helpers.php';
require __DIR__ . '/db.php';
require __DIR__ . '/auth.php';

function mb_internal_encoding_safe(): void
{
    if (function_exists('mb_internal_encoding')) {
        mb_internal_encoding('UTF-8');
    }
}

function is_installed(): bool
{
    return is_file(CONFIG_FILE);
}

/** Isi storage/config.php (nama file database dan kunci aplikasi). */
function app_config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = is_installed() ? (array)require CONFIG_FILE : [];
    }
    return $cfg;
}

/** Tulis storage/config.php. */
function write_config(array $cfg): void
{
    $php = "<?php\n// Dibuat otomatis oleh aplikasi. Jangan dibagikan atau dihapus.\nreturn " . var_export($cfg, true) . ";\n";
    if (@file_put_contents(CONFIG_FILE, $php, LOCK_EX) === false) {
        throw new RuntimeException('Tidak dapat menulis storage/config.php. Pastikan folder storage/ bisa ditulis.');
    }
    @chmod(CONFIG_FILE, 0640);
    if (function_exists('opcache_invalidate')) {
        @opcache_invalidate(CONFIG_FILE, true);
    }
}

/** Memulai sesi PHP dengan pengaturan cookie yang aman. */
function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $dir = STORAGE_DIR . '/sessions';
    if (!is_dir($dir)) {
        @mkdir($dir, 0770, true);
    }
    if (is_dir($dir) && is_writable($dir)) {
        session_save_path($dir);
        // folder sesi sendiri: pastikan file sesi lama tetap dibersihkan
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '200');
        ini_set('session.gc_maxlifetime', '14400');
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('PKL_SID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => (base_path() === '' ? '/' : base_path() . '/'),
        'httponly' => true,
        'secure' => is_https(),
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** Zona waktu default sebelum pengaturan terbaca. */
date_default_timezone_set('Asia/Jakarta');
