<!doctype html>
<html lang="id" data-bs-theme="<?= ui_theme() ?>" data-theme="<?= ui_theme() ?>">
<head>
<?= view('partials/head') ?>
<link rel="stylesheet" href="<?= base_url('assets/vendor/datatables/dataTables.bootstrap5.min.css') ?>">
<?= $this->renderSection('head') ?>
</head>
<body class="manage">
<?= view('partials/scene') ?>
<?= view('partials/manage_nav') ?>
<?= view('partials/flash') ?>
<main class="container pb-5"><?= $this->renderSection('content') ?></main>
<script src="<?= base_url('assets/vendor/jquery/jquery.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/datatables/dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/datatables/dataTables.bootstrap5.min.js') ?>"></script>
<?= view('partials/scripts') ?>
<?= $this->renderSection('scripts') ?>
</body>
</html>
