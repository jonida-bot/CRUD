<?php
/** Shared navigation bar. */
$current = basename($_SERVER['PHP_SELF']);
$navUser = current_user();
?>
<nav>
  <div class="nav-inner">
    <a href="view.php" class="nav-brand">Shkolla</a>
    <button class="nav-toggle" type="button" aria-label="Menu" aria-expanded="false"
            onclick="var l=document.getElementById('navLinks');var o=l.classList.toggle('open');this.setAttribute('aria-expanded',o);">
      &#9776;
    </button>
    <div class="nav-links" id="navLinks">
      <a href="view.php" class="<?= $current === 'view.php' ? 'active' : '' ?>">Studentet</a>
      <?php if ($navUser): ?>
        <a href="dashboard.php" class="<?= $current === 'dashboard.php' ? 'active' : '' ?>">Paneli</a>
        <a href="new.php" class="<?= $current === 'new.php' ? 'active' : '' ?>">+ Shto</a>
        <?php if (is_admin()): ?>
          <a href="audit.php" class="<?= $current === 'audit.php' ? 'active' : '' ?>">Historiku</a>
        <?php endif; ?>
        <a href="profile.php" class="nav-user <?= $current === 'profile.php' ? 'active' : '' ?>">
          <?= e($navUser['username']) ?><?= is_admin() ? ' (admin)' : '' ?>
        </a>
        <form method="POST" action="logout.php" class="nav-form">
          <?= csrf_field() ?>
          <button type="submit" class="nav-link-button">Dil</button>
        </form>
      <?php else: ?>
        <a href="login.php" class="<?= $current === 'login.php' ? 'active' : '' ?>">Hyr</a>
        <a href="register.php" class="<?= $current === 'register.php' ? 'active' : '' ?>">Regjistrohu</a>
      <?php endif; ?>
    </div>
  </div>
</nav>
