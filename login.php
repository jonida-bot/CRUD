<?php
/** User login. */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

if (is_logged_in()) {
    redirect('view.php');
}

const MAX_LOGIN_ATTEMPTS = 5;
const LOGIN_LOCKOUT_TIME = 300; // 5 minutes

$error    = '';
$username = '';
$flash    = pull_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    // Simple per-session throttle to slow down password guessing.
    $attempts   = (int)($_SESSION['login_attempts'] ?? 0);
    $lockedTill = (int)($_SESSION['login_locked_until'] ?? 0);

    if ($lockedTill > time()) {
        $error = 'Shume perpjekje te deshtuara. Provoni perseri pas ' . ceil(($lockedTill - time()) / 60) . ' minutash.';
    } elseif ($username === '' || $password === '') {
        $error = 'Ju lutem plotesoni te gjitha fushat.';
    } else {
        $stmt = $conn->prepare('SELECT id, username, password, role FROM users WHERE username = ?');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            // Prevent session fixation: new ID for the authenticated session.
            session_regenerate_id(true);
            $_SESSION['user_id']       = (int)$user['id'];
            $_SESSION['username']      = $user['username'];
            $_SESSION['role']          = $user['role'];
            $_SESSION['last_activity'] = time();
            unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);

            audit('login', (int)$user['id'], 'Hyrje e suksesshme', 'user');
            set_flash('Mire se erdhe, ' . $user['username'] . '!');
            redirect('view.php');
        }

        // Same message for unknown user and wrong password: no account enumeration.
        $attempts++;
        $_SESSION['login_attempts'] = $attempts;
        if ($attempts >= MAX_LOGIN_ATTEMPTS) {
            $_SESSION['login_locked_until'] = time() + LOGIN_LOCKOUT_TIME;
            $_SESSION['login_attempts']     = 0;
        }
        error_log('Failed login attempt for username: ' . $username);
        $error = 'Username ose password i gabuar.';
    }
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Hyrje – Shkolla</title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
  <div class="auth-card">
    <div class="auth-header">
      <div class="logo">Shkolla</div>
      <h1>Hyrje ne sistem</h1>
      <p>Student Management System</p>
    </div>
    <div class="auth-body">
      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="login.php">
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="username">Username</label>
          <input type="text" id="username" name="username" class="form-control"
                 value="<?= e($username) ?>" autocomplete="username" required autofocus>
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" class="form-control"
                 autocomplete="current-password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-full">Hyr</button>
      </form>
    </div>
    <div class="auth-footer">
      Nuk ke llogari? <a href="register.php">Regjistrohu ketu</a>
    </div>
  </div>
</body>
</html>
