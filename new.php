<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'connect-db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstname = trim($_POST['firstname'] ?? '');
    $lastname  = trim($_POST['lastname']  ?? '');
    $age       = (int)($_POST['age']      ?? 0);

    if ($firstname === '' || $lastname === '' || $age <= 0) {
        $error = 'GABIM: Plotesoji te gjitha fushat sakte!';
    } elseif ($age < 5 || $age > 100) {
        $error = 'GABIM: Mosha duhet te jete ndermjet 5 dhe 100.';
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO players (firstname, lastname, age) VALUES (?, ?, ?)"
        );
        $stmt->bind_param("ssi", $firstname, $lastname, $age);

        if ($stmt->execute()) {
            header("Location: view.php?msg=Studenti+u+shtua+me+sukses");
            exit();
        } else {
            $error = 'Shtimi deshtoi. Provo perseri.';
        }
        $stmt->close();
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

      <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="new.php">
        <div class="form-row">
          <div class="form-group">
            <label for="firstname">Emri *</label>
            <input type="text" id="firstname" name="firstname" class="form-control"
                   placeholder="p.sh. Arta"
                   value="<?= htmlspecialchars($_POST['firstname'] ?? '') ?>" required>
          </div>
          <div class="form-group">
            <label for="lastname">Mbiemri *</label>
            <input type="text" id="lastname" name="lastname" class="form-control"
                   placeholder="p.sh. Hoxha"
                   value="<?= htmlspecialchars($_POST['lastname'] ?? '') ?>" required>
          </div>
        </div>
        <div class="form-group">
          <label for="age">Mosha *</label>
          <input type="number" id="age" name="age" class="form-control"
                 placeholder="p.sh. 16" min="5" max="100"
                 value="<?= htmlspecialchars($_POST['age'] ?? '') ?>" required>
        </div>
        <p style="font-size:.82rem;color:var(--muted);margin-bottom:1rem;">* jane te detyruara</p>
        <button type="submit" class="btn btn-success btn-full">Shto Studentin</button>
      </form>

    </div>
  </div>
</div>
</body>
</html>
