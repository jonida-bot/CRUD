<?php
/** Edit an existing student. */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/src/students.php';
require_login();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if ($id === false || $id === null || $id < 1) {
        fail_page(400, 'ID i pavlefshem.');
    }

    $existing = find_student($conn, $id);
    if ($existing === null) {
        fail_page(404, 'Studenti nuk u gjet.');
    }

    [$student, $errors] = validate_student($_POST, $id);

    if ($student !== null) {
        try {
            if (update_student($conn, $id, $student)) {
                audit('update', $id, "Perditesoi studentin {$student['firstname']} {$student['lastname']}");
                set_flash('Studenti u perditesua me sukses.');
                redirect('view.php');
            }
            fail_page(404, 'Studenti nuk u gjet.');
        } catch (mysqli_sql_exception $e) {
            error_log('Update student failed: ' . $e->getMessage());
            $errors['general'] = 'Perditesimi deshtoi. Provoni perseri.';
        }
    }

    // Redisplay the submitted values.
    $values = array_merge($existing, array_intersect_key($_POST, $existing));
    $values['id'] = $id;
} else {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($id === false || $id === null || $id < 1) {
        fail_page(400, 'ID i pavlefshem.');
    }
    $values = find_student($conn, $id);
    if ($values === null) {
        fail_page(404, 'Studenti nuk u gjet.');
    }
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edito Studentin – Shkolla</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'nav.php'; ?>

<div class="container">
  <div class="page-header">
    <h1 class="page-title">Edito Studentin <small>#<?= (int)$values['id'] ?></small></h1>
    <a href="view.php" class="btn btn-outline">Kthehu</a>
  </div>

  <div class="card form-card">
    <div class="card-header">Ndrysho informacionin</div>
    <div class="card-body">
      <?php if ($errors): ?>
        <div class="alert alert-danger" role="alert">
          <?= e($errors['general'] ?? 'Ju lutem korrigjoni gabimet e shenuara me poshte.') ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="edit.php" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$values['id'] ?>">
        <?php include '_form_fields.php'; ?>
        <button type="submit" class="btn btn-primary btn-full">Ruaj Ndryshimet</button>
      </form>
    </div>
  </div>
</div>
</body>
</html>
