<?php
/** Create a new student. */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/src/students.php';
require_login();

$errors = [];
$values = ['firstname' => '', 'lastname' => '', 'age' => '', 'email' => '', 'class' => '', 'status' => 'active'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    // Keep what the user typed so the form can be redisplayed.
    $values = array_merge($values, array_intersect_key($_POST, $values));
    [$student, $errors] = validate_student($_POST);

    if ($student !== null) {
        try {
            $id = create_student($conn, $student);
            audit('create', $id, "Krijoi studentin {$student['firstname']} {$student['lastname']}");
            set_flash('Studenti u shtua me sukses.');
            redirect('view.php');
        } catch (mysqli_sql_exception $e) {
            error_log('Create student failed: ' . $e->getMessage());
            $errors['general'] = 'Shtimi deshtoi. Provoni perseri.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Shto Student – Shkolla</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'nav.php'; ?>

<div class="container">
  <div class="page-header">
    <h1 class="page-title">Shto Student te Ri</h1>
    <a href="view.php" class="btn btn-outline">Kthehu</a>
  </div>

  <div class="card form-card">
    <div class="card-header">Informacioni i studentit</div>
    <div class="card-body">
      <?php if ($errors): ?>
        <div class="alert alert-danger" role="alert">
          <?= e($errors['general'] ?? 'Ju lutem korrigjoni gabimet e shenuara me poshte.') ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="new.php" novalidate>
        <?= csrf_field() ?>
        <?php include '_form_fields.php'; ?>
        <button type="submit" class="btn btn-success btn-full">Shto Studentin</button>
      </form>
    </div>
  </div>
</div>
</body>
</html>
