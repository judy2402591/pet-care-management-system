<?php
/**
 * Recursive menu renderer: an item with children becomes a drop-down group
 * whose entries are rendered by this same template.
 *
 * @var \PetCare\Models\MenuItem[] $items
 * @var string $page current page name (e.g. "pets")
 * @var bool $root true for the outermost <nav>
 */
use PetCare\Core\View;

$isCurrent = static fn (?string $url): bool => $url !== null && basename($url, '.php') === $page;
?>
<?php if ($root): ?><nav class="main-nav" id="mainNav" aria-label="Main navigation"><?php else: ?><div class="submenu"><?php endif; ?>
<?php foreach ($items as $item): ?>
<?php if ($item->hasChildren()): ?>
  <div class="nav-group">
    <button class="nav-parent" type="button" aria-expanded="false"><?= View::e($item->title) ?> <span aria-hidden="true">▾</span></button>
    <?= View::render('partials/menu', ['items' => $item->children(), 'page' => $page, 'root' => false]) ?>
  </div>
<?php else: ?>
  <a href="<?= View::e($item->url) ?>"<?= $isCurrent($item->url) ? ' class="active" aria-current="page"' : '' ?>><?= View::e($item->title) ?></a>
<?php endif; ?>
<?php endforeach; ?>
<?php if ($root): ?></nav><?php else: ?></div><?php endif; ?>
