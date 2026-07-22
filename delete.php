<?php
/** Delete a student. POST only, administrators only. */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/src/students.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    fail_page(405, 'Metoda nuk lejohet. Fshirja kerkon nje kerkese POST.');
}

require_admin();
verify_csrf();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id < 1) {
    set_flash('ID i pavlefshem.', 'danger');
    redirect('view.php');
}

$student = find_student($conn, $id);

try {
    if ($student !== null && delete_student($conn, $id)) {
        audit('delete', $id, "Fshiu studentin {$student['firstname']} {$student['lastname']}");
        set_flash('Studenti u fshi me sukses.');
    } else {
        set_flash('Studenti nuk u gjet.', 'danger');
    }
} catch (mysqli_sql_exception $e) {
    error_log('Delete student failed: ' . $e->getMessage());
    set_flash('Fshirja deshtoi. Provoni perseri.', 'danger');
}

redirect('view.php');
