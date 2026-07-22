<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: view.php");
    exit();
}

require_once 'connect-db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Ju lutem plotesoni te gjitha fushat.';
    } else {
        $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user   = $result->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            header("Location: view.php");
            exit();
        } else {
            $error = 'Username ose password i gabuar.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login – Shkolla</title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
  <div class="auth-card">
    <div class="auth-header">
      <div class="logo">S</div>
      <h1>Shkolla</h1>
      <p>Student Management System</p>
    </div>
    <div class="auth-body">
      <h2>Hyrja ne sistem</h2>

      <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="login.php">
        <div class="form-group">
          <label for="username">Username</label>
          <input type="text" id="username" name="username" class="form-control"
                 placeholder="Shkruaj username-in"
                 value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                 required autofocus>
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" class="form-control"
                 placeholder="Shkruaj passwordin" required>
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
