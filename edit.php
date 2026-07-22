<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'connect-db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!is_numeric($_POST['id'] ?? '')) {
        echo 'Error: ID i pavlefshëm.';
        exit();
    }

    $id        = (int)$_POST['id'];
    $firstname = trim($_POST['firstname'] ?? '');
    $lastname  = trim($_POST['lastname']  ?? '');
    $age       = (int)($_POST['age']      ?? 0);

    if ($firstname === '' || $lastname === '' || $age <= 0) {
        $error = 'ERROR: Ju lutem plotesoni te gjitha fushat sakte!';
    } elseif ($age < 5 || $age > 100) {
        $error = 'ERROR: Mosha duhet te jete ndermjet 5 dhe 100.';
    } else {
        $stmt = $conn->prepare(
            "UPDATE players SET firstname=?, lastname=?, age=? WHERE id=?"
        );
        $stmt->bind_param("ssii", $firstname, $lastname, $age, $id);

        if ($stmt->execute()) {
            header("Location: view.php?msg=Studenti+u+perditesua+me+sukses");
            exit();
        } else {
            $error = 'Perditesimi deshtoi. Provo perseri.';
        }
        $stmt->close();
    }

    $row = [
        'id'        => $id,
        'firstname' => $firstname,
        'lastname'  => $lastname,
        'age'       => $age,
    ];

} else {

    if (!isset($_GET['id']) || !is_numeric($_GET['id']) || (int)$_GET['id'] <= 0) {
        echo 'Error: ID i pavlefshëm.';
        exit();
    }

    $id   = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM players WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row    = $result->fetch_assoc();
    $stmt->close();

    if (!$row) {
        echo 'Error: Studenti nuk u gjet.';
        exit();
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
    <h1 class="page-title">Edito Studentin <small>#<?= (int)$row['id'] ?></small></h1>
    <a href="view.php" class="btn btn-outline">Kthehu</a>
  </div>

  <div class="card form-card">
    <div class="card-header">Ndrysho informacionin</div>
    <div class="card-body">

      <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="edit.php">
        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">

        <div class="form-group">
          <label>ID</label>
          <input type="text" class="form-control" value="<?= (int)$row['id'] ?>" disabled>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="firstname">Emri *</label>
            <input type="text" id="firstname" name="firstname" class="form-control"
                   value="<?= htmlspecialchars($row['firstname']) ?>" required>
          </div>
          <div class="form-group">
            <label for="lastname">Mbiemri *</label>
            <input type="text" id="lastname" name="lastname" class="form-control"
                   value="<?= htmlspecialchars($row['lastname']) ?>" required>
          </div>
        </div>

        <div class="form-group">
          <label for="age">Mosha *</label>
          <input type="number" id="age" name="age" class="form-control"
                 min="5" max="100"
                 value="<?= (int)$row['age'] ?>" required>
        </div>

        <p style="font-size:.82rem;color:var(--muted);margin-bottom:1rem;">* jane te detyruara</p>
        <button type="submit" class="btn btn-primary btn-full">Ruaj Ndryshimet</button>
      </form>

    </div>
  </div>
</div>
</body>
</html>
