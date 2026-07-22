<?php
$current = basename($_SERVER['PHP_SELF']);
?>
<nav>
  <div class="nav-inner">
    <a href="view.php" class="nav-brand">Shkolla</a>
    <div class="nav-links">
      <a href="view.php" class="<?= $current === 'view.php' ? 'active' : '' ?>">Students</a>
      <?php if (isset($_SESSION['user_id'])): ?>
        <a href="new.php" class="<?= $current === 'new.php' ? 'active' : '' ?>">+ Add</a>
        <span class="nav-user"><?= htmlspecialchars($_SESSION['username']) ?></span>
        <a href="logout.php">Logout</a>
      <?php else: ?>
        <a href="login.php"    class="<?= $current === 'login.php'    ? 'active' : '' ?>">Login</a>
        <a href="register.php" class="<?= $current === 'register.php' ? 'active' : '' ?>">Register</a>
      <?php endif; ?>
    </div>
  </div>
</nav>
