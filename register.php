<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: view.php");
    exit();
}

require_once 'connect-db.php';

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username  = trim($_POST['username']  ?? '');
    $password  = $_POST['password']  ?? '';
    $password2 = $_POST['password2'] ?? '';

    if ($username === '' || $password === '' || $password2 === '') {
        $error = 'Ju lutem plotesoni te gjitha fushat.';
    } elseif (strlen($username) < 3) {
        $error = 'Username duhet te kete te pakten 3 karaktere.';
    } elseif (strlen($password) < 6) {
        $error = 'Passwordi duhet te kete te pakten 6 karaktere.';
    } elseif ($password !== $password2) {
        $error = 'Passwordet nuk perputhen.';
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = 'Ky username ekziston tashmë.';
            $stmt->close();
        } else {
            $stmt->close();
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt   = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
            $stmt->bind_param("ss", $username, $hashed);

            if ($stmt->execute()) {
                $success = 'Llogaria u krijua! <a href="login.php">Hyr tani</a>.';
            } else {
                $error = 'Regjistrimi deshtoi. Provo perseri.';
            }
            $stmt->close();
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
      <div class="logo">S</div>
      <h1>Shkolla</h1>
      <p>Student Management System</p>
    </div>
    <div class="auth-body">
      <h2>Krijo llogari</h2>

      <?php if ($error):   ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
      <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

      <?php if (!$success): ?>
      <form method="POST" action="register.php">
        <div class="form-group">
          <label for="username">Username</label>
          <input type="text" id="username" name="username" class="form-control"
                 placeholder="Te pakten 3 karaktere"
                 value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                 required autofocus>
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" class="form-control"
                 placeholder="Te pakten 6 karaktere" required>
        </div>
        <div class="form-group">
          <label for="password2">Konfirmo Passwordin</label>
          <input type="password" id="password2" name="password2" class="form-control"
                 placeholder="Perserit passwordin" required>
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
