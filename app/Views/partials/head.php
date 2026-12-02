<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-header" content="<?= csrf_header() ?>">
<meta name="csrf-hash" content="<?= csrf_hash() ?>">
<title><?= esc($title ?? 'tix.ly') ?> · <?= esc(app_setting('app_name', 'tix.ly')) ?></title>
<meta name="theme-color" content="#231D2A">
<link rel="icon" href="<?= base_url('favicon.svg') ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap/bootstrap.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=8">
<link rel="stylesheet" href="<?= base_url('assets/css/app-light.css') ?>?v=4">
