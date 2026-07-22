<?php
session_start();
require_once 'connect-db.php';

$per_page   = 3;
$page       = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset     = ($page - 1) * $per_page;

$total_res  = $conn->query("SELECT COUNT(*) FROM players");
$total      = (int)$total_res->fetch_row()[0];
$total_pages = ceil($total / $per_page);

$stmt = $conn->prepare("SELECT * FROM players ORDER BY id ASC LIMIT ? OFFSET ?");
$stmt->bind_param("ii", $per_page, $offset);
$stmt->execute();
$players = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="sq">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Studentet me Faqe – Shkolla</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .pagination { display:flex; gap:.4rem; margin-top:1.2rem; flex-wrap:wrap; }
    .pagination a, .pagination span {
      padding:.35rem .75rem; border-radius:var(--radius);
      font-size:.875rem; text-decoration:none;
      border:1.5px solid var(--border); color:var(--text);
    }
    .pagination a:hover { background:var(--blue); color:#fff; border-color:var(--blue); }
    .pagination .current { background:var(--blue); color:#fff; border-color:var(--blue); font-weight:600; }
    .pagination .disabled { color:var(--muted); pointer-events:none; }
  </style>
</head>
<body>
<?php include 'nav.php'; ?>

<div class="container">
  <div class="page-header">
    <h1 class="page-title">
      Studentet
      <small>Faqja <?= $page ?> / <?= $total_pages ?></small>
    </h1>
    <a href="view.php" class="btn btn-outline">Shiko te gjitha</a>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Emri</th>
            <th>Mbiemri</th>
            <th>Mosha</th>
            <?php if (isset($_SESSION['user_id'])): ?><th>Veprimet</th><?php endif; ?>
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
                   onclick="return confirm('Fshi studentin?')">Fshi</a>
              </div>
            </td>
            <?php endif; ?>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="pagination">
    <?php if ($page > 1): ?>
      <a href="?page=<?= $page - 1 ?>">&laquo; Para</a>
    <?php else: ?>
      <span class="disabled">&laquo; Para</span>
    <?php endif; ?>

    <?php for ($p = 1; $p <= $total_pages; $p++): ?>
      <?php if ($p === $page): ?>
        <span class="current"><?= $p ?></span>
      <?php else: ?>
        <a href="?page=<?= $p ?>"><?= $p ?></a>
      <?php endif; ?>
    <?php endfor; ?>

    <?php if ($page < $total_pages): ?>
      <a href="?page=<?= $page + 1 ?>">Pas &raquo;</a>
    <?php else: ?>
      <span class="disabled">Pas &raquo;</span>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
