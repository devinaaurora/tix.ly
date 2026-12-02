<!doctype html>
<html lang="id" data-bs-theme="<?= ui_theme() ?>" data-theme="<?= ui_theme() ?>">
<head>
<?= view('partials/head') ?>
<?= $this->renderSection('head') ?>
</head>
<body>
<?= view('partials/scene') ?>
<?php if (! ($noNav ?? false)): ?><?= view('partials/navbar') ?><?php endif; ?>
<?= view('partials/flash') ?>
<main><?= $this->renderSection('content') ?></main>
<?php if (! ($bare ?? false)): ?><?= view('partials/footer') ?><?php endif; ?>
<?= view('partials/scripts') ?>
<?= $this->renderSection('scripts') ?>
</body>
</html>
