<?php
/** Audit log viewer. Administrators only. */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_admin();

const AUDIT_PER_PAGE = 25;

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;
$page = max(1, $page);

$total      = (int)$conn->query('SELECT COUNT(*) AS c FROM audit_log')->fetch_assoc()['c'];
$totalPages = max(1, (int)ceil($total / AUDIT_PER_PAGE));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * AUDIT_PER_PAGE;

$limit = AUDIT_PER_PAGE;
$stmt  = $conn->prepare(
    'SELECT username, action, entity, entity_id, details, ip_address, created_at
     FROM audit_log ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?'
);
$stmt->bind_param('ii', $limit, $offset);
$stmt->execute();
$entries = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="sq">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Historiku – Shkolla</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'nav.php'; ?>

<div class="container">
  <div class="page-header">
    <h1 class="page-title">Historiku i veprimeve <small><?= $total ?> rekord</small></h1>
    <a href="view.php" class="btn btn-outline">Kthehu</a>
  </div>

  <div class="card">
    <?php if (!$entries): ?>
      <div class="empty-state"><p>Nuk ka veprime te regjistruara.</p></div>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Data</th><th>Perdoruesi</th><th>Veprimi</th><th>Objekti</th><th>Detaje</th><th>IP</th></tr>
        </thead>
        <tbody>
          <?php foreach ($entries as $row): ?>
          <tr>
            <td data-label="Data"><?= e($row['created_at']) ?></td>
            <td data-label="Perdoruesi"><?= e($row['username']) ?></td>
            <td data-label="Veprimi"><span class="badge badge-blue"><?= e($row['action']) ?></span></td>
            <td data-label="Objekti"><?= e($row['entity']) ?><?= $row['entity_id'] ? ' #' . (int)$row['entity_id'] : '' ?></td>
            <td data-label="Detaje"><?= e((string)$row['details']) ?></td>
            <td data-label="IP"><?= e((string)$row['ip_address']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

  <?php if ($totalPages > 1): ?>
  <nav class="pagination" aria-label="Faqet">
    <?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>">&laquo; Para</a>
    <?php else: ?><span class="disabled">&laquo; Para</span><?php endif; ?>
    <span class="current"><?= $page ?> / <?= $totalPages ?></span>
    <?php if ($page < $totalPages): ?><a href="?page=<?= $page + 1 ?>">Pas &raquo;</a>
    <?php else: ?><span class="disabled">Pas &raquo;</span><?php endif; ?>
  </nav>
  <?php endif; ?>
</div>
</body>
</html>
