<?php
session_start();
require_once 'connect-db.php';

$result  = $conn->query("SELECT * FROM players ORDER BY id DESC");
$players = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="sq">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Studentet – Shkolla</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'nav.php'; ?>

<div class="container">
  <div class="page-header">
    <h1 class="page-title">
      Studentet
      <small><?= count($players) ?> rekord</small>
    </h1>
    <?php if (isset($_SESSION['user_id'])): ?>
      <a href="new.php" class="btn btn-primary">+ Shto student</a>
    <?php endif; ?>
  </div>

  <?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success"><?= htmlspecialchars($_GET["msg"]) ?></div>
  <?php endif; ?>

  <?php if (!isset($_SESSION['user_id'])): ?>
    <div class="alert alert-info">Po shikoni si vizitor. <a href="login.php">Hyni</a> per te shtuar, edituar ose fshire te dhena.</div>
  <?php endif; ?>

  <div class="card">
    <?php if (empty($players)): ?>
      <div class="empty-state">
        
        <p>Nuk ka studentë ende. <a href="new.php">Shto të parin!</a></p>
      </div>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Emri</th>
            <th>Mbiemri</th>
            <th>Mosha</th>
            <?php if (isset($_SESSION['user_id'])): ?>
            <th>Veprimet</th>
            <?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($players as $row): ?>
          <tr>
            <td><?= (int)$row['id'] ?></td>
            <td><?= htmlspecialchars($row['firstname']) ?></td>
            <td><?= htmlspecialchars($row['lastname']) ?></td>
            <td><span class="badge badge-blue"><?= (int)$row['age'] ?></span></td>
            <?php if (isset($_SESSION['user_id'])): ?>
            <td>
              <div class="td-actions">
                <a href="edit.php?id=<?= (int)$row['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                <a href="delete.php?id=<?= (int)$row['id'] ?>" class="btn btn-danger btn-sm"
                   onclick="return confirm('Jeni i sigurt qe doni ta fshini <?= htmlspecialchars(addslashes($row['firstname'])) ?>?')">
                   Fshi
                </a>
              </div>
            </td>
            <?php endif; ?>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
