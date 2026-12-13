<?php
/** @var ?\PetCare\Models\User $user @var array $menu @var string $page */
use PetCare\Core\View;

$roleLabel = $user === null ? 'Guest' : ($user->isAdmin() ? 'Administrator' : 'Pet owner');
?>
<header class="site-header">
  <a class="brand" href="<?= $user ? 'home.php' : 'login.php' ?>"><span class="brand-mark" aria-hidden="true">🐾</span><span class="brand-copy"><strong>PetCare</strong><small>HAPPY PETS, HEALTHY LIVES</small></span></a>
<?php if ($user !== null): ?>
  <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="mainNav">Menu</button>
  <?= View::render('partials/menu', ['items' => $menu, 'page' => $page, 'root' => true]) ?>
  <div class="header-actions"><span class="role-chip" id="roleChip"><?= View::e($roleLabel) ?></span><a class="button button-small button-outline" href="login.php" data-logout>Sign out</a></div>
<?php else: ?>
  <div class="header-actions"><span class="role-chip" id="roleChip"><?= View::e($roleLabel) ?></span></div>
<?php endif; ?>
</header>
