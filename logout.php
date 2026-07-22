<?php
/** Log out. POST only, so a link or image cannot end a session. */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    fail_page(405, 'Metoda nuk lejohet. Dalja kerkon nje kerkese POST.');
}

verify_csrf();

if (is_logged_in()) {
    audit('logout', current_user()['id'], 'Dalje nga sistemi', 'user');
}

destroy_session();
set_flash('Dolet me sukses.');
redirect('login.php');
