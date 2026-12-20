<?php
/**
 * Panel admin (front controller): admin/index.php?p=halaman
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

if (!is_installed()) {
    redirect(url_to('install.php'));
}
start_session();
send_security_headers();
no_cache();
require APP_ROOT . '/app/admin/layout.php';
require APP_ROOT . '/app/spreadsheet.php';

$pages = [
    'login', 'logout', 'dashboard', 'siswa', 'siswa_form', 'impor', 'ekspor',
    'pengaturan', 'log', 'skl', 'kartu', 'akun', 'data',
];
$p = (string)($_GET['p'] ?? 'dashboard');
if (!in_array($p, $pages, true)) {
    $p = 'dashboard';
}

if ($p !== 'login') {
    $ADMIN = require_admin();
}

// Semua POST di panel admin wajib membawa token CSRF.
if (is_post() && !csrf_valid()) {
    flash('danger', 'Sesi formulir kedaluwarsa. Silakan ulangi.');
    redirect(admin_url($p === 'login' ? 'login' : $p));
}

try {
    require APP_ROOT . '/app/admin/' . $p . '.php';
} catch (Throwable $ex) {
    error_log('[admin:' . $p . '] ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    admin_header('Terjadi kesalahan');
    echo '<div class="alert alert-danger">Terjadi kesalahan: ' . e($ex->getMessage()) . '</div>';
    admin_footer();
}
