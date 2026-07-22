<?php
/** New user registration. */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

if (is_logged_in()) {
    redirect('view.php');
}

$errors   = [];
$success  = false;
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username  = trim((string)($_POST['username']  ?? ''));
    $password  = (string)($_POST['password']  ?? '');
    $password2 = (string)($_POST['password2'] ?? '');

    if ($username === '') {
        $errors['username'] = 'Username eshte i detyrueshem.';
    } elseif (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
        $errors['username'] = 'Username duhet te kete 3-50 karaktere: shkronja, numra, pike, vije ose underscore.';
    }

    if ($password === '') {
        $errors['password'] = 'Passwordi eshte i detyrueshem.';
    } elseif (strlen($password) < 8) {
        $errors['password'] = 'Passwordi duhet te kete te pakten 8 karaktere.';
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors['password'] = 'Passwordi duhet te permbaje te pakten nje shkronje dhe nje numer.';
    }

    if ($password2 === '') {
        $errors['password2'] = 'Konfirmimi i passwordit eshte i detyrueshem.';
    } elseif ($password !== $password2) {
        $errors['password2'] = 'Passwordet nuk perputhen.';
    }

    if (!$errors) {
        $stmt = $conn->prepare('SELECT id FROM users WHERE username = ?');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $taken = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($taken) {
            $errors['username'] = 'Ky username ekziston tashme.';
        } else {
            try {
                $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                $stmt = $conn->prepare('INSERT INTO users (username, password, role) VALUES (?, ?, ?)');
                $role = 'user'; // New accounts are never administrators.
                $stmt->bind_param('sss', $username, $hash, $role);
                $stmt->execute();
                $newId = (int)$conn->insert_id;
                $stmt->close();

                audit('register', $newId, "Krijoi llogarine {$username}", 'user');
                $success = true;
            } catch (mysqli_sql_exception $e) {
                error_log('Registration failed: ' . $e->getMessage());
                $errors['general'] = 'Regjistrimi deshtoi. Provoni perseri.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Regjistrohu – Shkolla</title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
  <div class="auth-card">
    <div class="auth-header">
      <div class="logo">Shkolla</div>
      <h1>Krijo llogari</h1>
      <p>Student Management System</p>
    </div>
    <div class="auth-body">
      <?php if ($success): ?>
        <div class="alert alert-success" role="alert">
          Llogaria u krijua me sukses. <a href="login.php">Hyr tani</a>.
        </div>
      <?php else: ?>
        <?php if ($errors): ?>
          <div class="alert alert-danger" role="alert">
            <?= e($errors['general'] ?? 'Ju lutem korrigjoni gabimet me poshte.') ?>
          </div>
        <?php endif; ?>

        <form method="POST" action="register.php" novalidate>
          <?= csrf_field() ?>
          <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username"
                   class="form-control <?= isset($errors['username']) ? 'is-invalid' : '' ?>"
                   value="<?= e($username) ?>" autocomplete="username" required autofocus>
            <?php if (isset($errors['username'])): ?>
              <p class="field-error"><?= e($errors['username']) ?></p>
            <?php endif; ?>
          </div>
          <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password"
                   class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                   autocomplete="new-password" required>
            <?php if (isset($errors['password'])): ?>
              <p class="field-error"><?= e($errors['password']) ?></p>
            <?php else: ?>
              <p class="muted small">Te pakten 8 karaktere, me shkronja dhe numra.</p>
            <?php endif; ?>
          </div>
          <div class="form-group">
            <label for="password2">Konfirmo Passwordin</label>
            <input type="password" id="password2" name="password2"
                   class="form-control <?= isset($errors['password2']) ? 'is-invalid' : '' ?>"
                   autocomplete="new-password" required>
            <?php if (isset($errors['password2'])): ?>
              <p class="field-error"><?= e($errors['password2']) ?></p>
            <?php endif; ?>
          </div>
          <button type="submit" class="btn btn-success btn-full">Regjistrohu</button>
        </form>
      <?php endif; ?>
    </div>
    <div class="auth-footer">
      Ke llogari? <a href="login.php">Hyr ketu</a>
    </div>
  </div>
</body>
</html>
