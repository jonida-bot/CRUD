<?php
/** Student list with search, filter, sorting and pagination. */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/src/students.php';

const PER_PAGE = 10;

$search = trim((string)($_GET['q']      ?? ''));
$status = trim((string)($_GET['status'] ?? ''));
$class  = trim((string)($_GET['class']  ?? ''));
$sort   = (string)($_GET['sort'] ?? 'id');
$dir    = strtoupper((string)($_GET['dir'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
$sort   = array_key_exists($sort, SORTABLE_COLUMNS) ? $sort : 'id';

$page   = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;
$page   = max(1, $page);

$total      = count_students($conn, $search, $status, $class);
$totalPages = max(1, (int)ceil($total / PER_PAGE));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * PER_PAGE;

$students = list_students($conn, $search, $status, $class, $sort, $dir, PER_PAGE, $offset);
$classes  = list_classes($conn);
$flash    = pull_flash();

/** Build a link that keeps the current filters. */
function link_with(array $overrides): string
{
    $params = array_merge($_GET, $overrides);
    $params = array_filter($params, static fn($v) => $v !== '' && $v !== null);
    return '?' . http_build_query($params);
}

/** Header cell that toggles sort direction. */
function sort_header(string $key, string $label, string $sort, string $dir): string
{
    $nextDir = ($sort === $key && $dir === 'ASC') ? 'DESC' : 'ASC';
    $arrow   = $sort === $key ? ($dir === 'ASC' ? ' &uarr;' : ' &darr;') : '';
    $url     = link_with(['sort' => $key, 'dir' => $nextDir, 'page' => 1]);
    $aria    = $sort === $key ? ($dir === 'ASC' ? 'ascending' : 'descending') : 'none';
    return '<th aria-sort="' . $aria . '"><a class="sort-link" href="' . e($url) . '">' . $label . $arrow . '</a></th>';
}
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
    <h1 class="page-title">Studentet <small><?= (int)$total ?> rekord</small></h1>
    <?php if (is_logged_in()): ?>
      <a href="new.php" class="btn btn-primary">+ Shto student</a>
    <?php endif; ?>
  </div>

  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div>
  <?php endif; ?>

  <?php if (!is_logged_in()): ?>
    <div class="alert alert-info">Po shikoni si vizitor. <a href="login.php">Hyni</a> per te shtuar, edituar ose fshire te dhena.</div>
  <?php endif; ?>

  <div class="card filter-card">
    <div class="card-body">
      <form method="GET" action="view.php" class="filter-form">
        <div class="form-group">
          <label for="q">Kerko</label>
          <input type="search" id="q" name="q" class="form-control"
                 placeholder="Emer, mbiemer ose email" value="<?= e($search) ?>">
        </div>
        <div class="form-group">
          <label for="status">Statusi</label>
          <select id="status" name="status" class="form-control">
            <option value="">Te gjithe</option>
            <?php foreach (STUDENT_STATUSES as $s): ?>
              <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="class">Klasa</label>
          <select id="class" name="class" class="form-control">
            <option value="">Te gjitha</option>
            <?php foreach ($classes as $c): ?>
              <option value="<?= e($c) ?>" <?= $class === $c ? 'selected' : '' ?>><?= e($c) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-actions">
          <button type="submit" class="btn btn-primary">Filtro</button>
          <a href="view.php" class="btn btn-outline">Pastro</a>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <?php if (!$students): ?>
      <div class="empty-state">
        <p>
          <?php if ($search !== '' || $status !== '' || $class !== ''): ?>
            Asnje student nuk perputhet me kerkimin.
          <?php else: ?>
            Nuk ka studente ende.<?= is_logged_in() ? ' <a href="new.php">Shto te parin!</a>' : '' ?>
          <?php endif; ?>
        </p>
      </div>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <caption class="sr-only">Lista e studenteve</caption>
        <thead>
          <tr>
            <?= sort_header('id', 'ID', $sort, $dir) ?>
            <?= sort_header('firstname', 'Emri', $sort, $dir) ?>
            <?= sort_header('lastname', 'Mbiemri', $sort, $dir) ?>
            <?= sort_header('age', 'Mosha', $sort, $dir) ?>
            <th>Email</th>
            <?= sort_header('class', 'Klasa', $sort, $dir) ?>
            <?= sort_header('status', 'Statusi', $sort, $dir) ?>
            <?php if (is_logged_in()): ?><th>Veprimet</th><?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($students as $row): ?>
          <tr>
            <td data-label="ID"><?= (int)$row['id'] ?></td>
            <td data-label="Emri"><?= e($row['firstname']) ?></td>
            <td data-label="Mbiemri"><?= e($row['lastname']) ?></td>
            <td data-label="Mosha"><span class="badge badge-blue"><?= (int)$row['age'] ?></span></td>
            <td data-label="Email"><?= $row['email'] ? e($row['email']) : '<span class="muted">—</span>' ?></td>
            <td data-label="Klasa"><?= $row['class'] ? e($row['class']) : '<span class="muted">—</span>' ?></td>
            <td data-label="Statusi"><span class="badge badge-<?= e($row['status']) ?>"><?= e($row['status']) ?></span></td>
            <?php if (is_logged_in()): ?>
            <td data-label="Veprimet">
              <div class="td-actions">
                <a href="edit.php?id=<?= (int)$row['id'] ?>" class="btn btn-warning btn-sm">Edito</a>
                <?php if (is_admin()): ?>
                <form method="POST" action="delete.php"
                      onsubmit="return confirm('Jeni i sigurt qe doni ta fshini kete student?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Fshi</button>
                </form>
                <?php endif; ?>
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

  <?php if ($totalPages > 1): ?>
  <nav class="pagination" aria-label="Faqet">
    <?php if ($page > 1): ?>
      <a href="<?= e(link_with(['page' => $page - 1])) ?>">&laquo; Para</a>
    <?php else: ?>
      <span class="disabled">&laquo; Para</span>
    <?php endif; ?>

    <?php
      $start = max(1, $page - 2);
      $end   = min($totalPages, $page + 2);
      for ($p = $start; $p <= $end; $p++):
    ?>
      <?php if ($p === $page): ?>
        <span class="current" aria-current="page"><?= $p ?></span>
      <?php else: ?>
        <a href="<?= e(link_with(['page' => $p])) ?>"><?= $p ?></a>
      <?php endif; ?>
    <?php endfor; ?>

    <?php if ($page < $totalPages): ?>
      <a href="<?= e(link_with(['page' => $page + 1])) ?>">Pas &raquo;</a>
    <?php else: ?>
      <span class="disabled">Pas &raquo;</span>
    <?php endif; ?>
  </nav>
  <p class="muted small">Faqja <?= $page ?> nga <?= $totalPages ?></p>
  <?php endif; ?>
</div>
</body>
</html>
