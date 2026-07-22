<?php
/** User profile and password change. */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_login();

$user   = current_user();
$errors = [];
$flash  = pull_flash();

// Account details for display.
$stmt = $conn->prepare('SELECT username, role, created_at FROM users WHERE id = ?');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$account = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $current  = (string)($_POST['current_password'] ?? '');
    $new      = (string)($_POST['new_password']     ?? '');
    $confirm  = (string)($_POST['confirm_password'] ?? '');

    // Always re-check the current password before allowing a change.
    $stmt = $conn->prepare('SELECT password FROM users WHERE id = ?');
    $stmt->bind_param('i', $user['id']);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($current === '' || !$row || !password_verify($current, $row['password'])) {
        $errors['current_password'] = 'Passwordi aktual nuk eshte i sakte.';
    }

    if ($new === '') {
        $errors['new_password'] = 'Passwordi i ri eshte i detyrueshem.';
    } elseif (strlen($new) < 8) {
        $errors['new_password'] = 'Passwordi duhet te kete te pakten 8 karaktere.';
    } elseif (!preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) {
        $errors['new_password'] = 'Passwordi duhet te permbaje te pakten nje shkronje dhe nje numer.';
    } elseif ($new === $current) {
        $errors['new_password'] = 'Passwordi i ri duhet te jete i ndryshem nga aktuali.';
    }

    if ($new !== $confirm) {
        $errors['confirm_password'] = 'Passwordet nuk perputhen.';
    }

    if (!$errors) {
        try {
            $hash = password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]);
            $stmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->bind_param('si', $hash, $user['id']);
            $stmt->execute();
            $stmt->close();

            audit('password_change', $user['id'], 'Ndryshoi passwordin', 'user');
            // New session ID after a credential change.
            session_regenerate_id(true);
            set_flash('Passwordi u ndryshua me sukses.');
            redirect('profile.php');
        } catch (mysqli_sql_exception $e) {
            error_log('Password change failed: ' . $e->getMessage());
            $errors['general'] = 'Ndryshimi deshtoi. Provoni perseri.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profili – Shkolla</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'nav.php'; ?>

<div class="container">
  <div class="page-header">
    <h1 class="page-title">Profili im</h1>
    <a href="view.php" class="btn btn-outline">Kthehu</a>
  </div>

  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div>
  <?php endif; ?>

  <div class="card form-card">
    <div class="card-header">Detajet e llogarise</div>
    <div class="card-body">
      <dl class="detail-list">
        <dt>Username</dt><dd><?= e($account['username']) ?></dd>
        <dt>Roli</dt><dd><span class="badge badge-blue"><?= e($account['role']) ?></span></dd>
        <dt>Krijuar me</dt><dd><?= e($account['created_at']) ?></dd>
      </dl>
    </div>
  </div>

  <div class="card form-card" style="margin-top:1.5rem;">
    <div class="card-header">Ndrysho passwordin</div>
    <div class="card-body">
      <?php if ($errors): ?>
        <div class="alert alert-danger" role="alert">
          <?= e($errors['general'] ?? 'Ju lutem korrigjoni gabimet me poshte.') ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="profile.php" novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="current_password">Passwordi aktual</label>
          <input type="password" id="current_password" name="current_password"
                 class="form-control <?= isset($errors['current_password']) ? 'is-invalid' : '' ?>"
                 autocomplete="current-password" required>
          <?php if (isset($errors['current_password'])): ?>
            <p class="field-error"><?= e($errors['current_password']) ?></p>
          <?php endif; ?>
        </div>
        <div class="form-group">
          <label for="new_password">Passwordi i ri</label>
          <input type="password" id="new_password" name="new_password"
                 class="form-control <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>"
                 autocomplete="new-password" required>
          <?php if (isset($errors['new_password'])): ?>
            <p class="field-error"><?= e($errors['new_password']) ?></p>
          <?php endif; ?>
        </div>
        <div class="form-group">
          <label for="confirm_password">Konfirmo passwordin e ri</label>
          <input type="password" id="confirm_password" name="confirm_password"
                 class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                 autocomplete="new-password" required>
          <?php if (isset($errors['confirm_password'])): ?>
            <p class="field-error"><?= e($errors['confirm_password']) ?></p>
          <?php endif; ?>
        </div>
        <button type="submit" class="btn btn-primary btn-full">Ndrysho Passwordin</button>
      </form>
    </div>
  </div>
</div>
</body>
</html>
