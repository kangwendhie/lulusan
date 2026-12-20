<?php
declare(strict_types=1);

if (is_post()) {
    admin_logout();
    flash('success', 'Anda telah keluar.');
}
redirect(admin_url('login'));
