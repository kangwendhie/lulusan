<?php
/**
 * Autentikasi admin.
 */
declare(strict_types=1);

const ADMIN_IDLE_LIMIT = 7200; // detik tanpa aktivitas sebelum keluar otomatis

function current_admin(): ?array
{
    static $admin = false;
    if ($admin === false) {
        $id = $_SESSION['admin_id'] ?? null;
        $admin = $id ? row('SELECT id, nama, username, last_login FROM admins WHERE id = ?', [(int)$id]) : null;
        if ($admin && isset($_SESSION['admin_seen']) && time() - (int)$_SESSION['admin_seen'] > ADMIN_IDLE_LIMIT) {
            unset($_SESSION['admin_id'], $_SESSION['admin_seen']);
            $admin = null;
        }
    }
    return $admin;
}

function is_admin(): bool
{
    return current_admin() !== null;
}

function require_admin(): array
{
    $a = current_admin();
    if (!$a) {
        if (!empty($_SESSION['admin_seen'])) {
            flash('warning', 'Sesi berakhir karena lama tidak ada aktivitas. Silakan masuk kembali.');
        }
        redirect(admin_url('login'));
    }
    $_SESSION['admin_seen'] = time();
    return $a;
}

function admin_login(string $username, string $password): bool
{
    $a = row('SELECT * FROM admins WHERE username = ?', [$username]);
    if (!$a || !password_verify($password, $a['password'])) {
        return false;
    }
    if (password_needs_rehash($a['password'], PASSWORD_DEFAULT)) {
        q('UPDATE admins SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $a['id']]);
    }
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int)$a['id'];
    $_SESSION['admin_seen'] = time();
    q('UPDATE admins SET last_login = ? WHERE id = ?', [now_str(), $a['id']]);
    return true;
}

function admin_logout(): void
{
    unset($_SESSION['admin_id'], $_SESSION['admin_seen'], $_SESSION['pratinjau']);
    session_regenerate_id(true);
}
