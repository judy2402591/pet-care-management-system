<?php
/** @var string $title @var string $page @var ?\PetCare\Models\User $user @var array $menu @var string $content */
use PetCare\Core\View;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="PetCare management system">
  <title><?= View::e($title) ?> | PetCare</title>
  <link rel="stylesheet" href="style.css">
</head>
<body data-page="<?= View::e($page) ?>">
  <?= View::render('partials/header', ['user' => $user, 'menu' => $menu, 'page' => $page]) ?>
  <main id="app" class="main-wrap"><?= $content ?></main>
  <?= View::render('partials/footer') ?>
  <div id="toast" class="toast" role="status" aria-live="polite"></div>
  <script src="js/api.js"></script>
  <script src="js/ui.js"></script>
  <script src="js/views.js"></script>
  <script src="js/forms.js"></script>
  <script src="js/widgets.js"></script>
  <script src="js/app.js"></script>
</body>
</html>
