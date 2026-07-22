<?php
/** Dashboard with summary statistics. */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/src/students.php';
require_login();

$stats  = student_stats($conn);
$recent = list_students($conn, '', '', '', 'created_at', 'DESC', 5, 0);
$flash  = pull_flash();
?>
<!DOCTYPE html>
<html lang="sq">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Paneli – Shkolla</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'nav.php'; ?>

<div class="container">
  <div class="page-header">
    <h1 class="page-title">Paneli</h1>
    <a href="new.php" class="btn btn-primary">+ Shto student</a>
  </div>

  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div>
  <?php endif; ?>

  <div class="stat-grid">
    <div class="stat-card">
      <div class="stat-value"><?= $stats['total'] ?></div>
      <div class="stat-label">Studente gjithsej</div>
    </div>
    <div class="stat-card">
      <div class="stat-value"><?= $stats['active'] ?></div>
      <div class="stat-label">Aktive</div>
    </div>
    <div class="stat-card">
      <div class="stat-value"><?= $stats['graduated'] ?></div>
      <div class="stat-label">Te diplomuar</div>
    </div>
    <div class="stat-card">
      <div class="stat-value"><?= $stats['inactive'] ?></div>
      <div class="stat-label">Joaktive</div>
    </div>
    <div class="stat-card">
      <div class="stat-value"><?= $stats['avg_age'] ?></div>
      <div class="stat-label">Mosha mesatare</div>
    </div>
    <div class="stat-card">
      <div class="stat-value"><?= $stats['recent'] ?></div>
      <div class="stat-label">Shtuar 7 ditet e fundit</div>
    </div>
  </div>

  <div class="card" style="margin-top:1.5rem;">
    <div class="card-header">Studentet me te fundit</div>
    <?php if (!$recent): ?>
      <div class="empty-state"><p>Nuk ka studente ende.</p></div>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>ID</th><th>Emri</th><th>Mbiemri</th><th>Klasa</th><th>Statusi</th><th>Krijuar</th></tr>
        </thead>
        <tbody>
          <?php foreach ($recent as $row): ?>
          <tr>
            <td data-label="ID"><?= (int)$row['id'] ?></td>
            <td data-label="Emri"><?= e($row['firstname']) ?></td>
            <td data-label="Mbiemri"><?= e($row['lastname']) ?></td>
            <td data-label="Klasa"><?= $row['class'] ? e($row['class']) : '—' ?></td>
            <td data-label="Statusi"><span class="badge badge-<?= e($row['status']) ?>"><?= e($row['status']) ?></span></td>
            <td data-label="Krijuar"><?= e($row['created_at']) ?></td>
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
