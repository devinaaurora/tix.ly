<?php
$path  = trim(service('uri')->getPath(), '/');
$admin = is_role('admin');
$base  = $admin ? 'admin' : 'organizer';
$is    = static fn (string $p) => str_starts_with($path, $p);
$items = [
  ['dashboard', 'Dashboard', 'grid-1x2'],
  ['events', 'Acara & Tiket', 'calendar-event'],
  ['bookings', 'Pemesanan', 'receipt'],
  ['payments', 'Pembayaran', 'credit-card-2-front'],
  ['etickets', 'E-Ticket', 'ticket-perforated'],
  ['checkins', 'Check-in', 'person-check'],
  ['reports', 'Laporan', 'file-earmark-bar-graph'],
];
$adminItems = [
  ['users', 'Pengguna', 'people'],
  ['categories', 'Kategori', 'tags'],
  ['logs', 'Log Audit', 'journal-text'],
  ['settings', 'Pengaturan', 'sliders'],
];
?>
<div class="topbar-wrap"><div class="container">
<header class="topbar">
  <div class="inner">
    <?= view('partials/brand') ?>
    <span class="stamp <?= $admin ? 'stamp-ink' : 'stamp-peach' ?> d-none d-sm-inline-flex"><?= $admin ? 'Super Admin' : 'Organizer' ?></span>
    <div class="ms-auto d-flex align-items-center gap-2">
      <a href="<?= site_url('officer/scan') ?>" class="btn btn-soft btn-sm d-none d-md-inline-flex"><i class="bi bi-qr-code-scan"></i> Pindai QR</a>
      <a href="<?= site_url('/') ?>" class="btn btn-ghost btn-sm d-none d-md-inline-flex" target="_blank"><i class="bi bi-box-arrow-up-right"></i> Lihat situs</a>
      <?= view('partials/user_menu') ?>
    </div>
  </div>
</header>
<nav class="subnav">
  <div class="scroller">
    <?php foreach ($items as [$seg, $label, $icon]): ?>
      <a href="<?= site_url("$base/$seg") ?>" class="<?= $is("$base/$seg") || ($seg === 'dashboard' && $path === $base) || ($seg === 'events' && $is("$base/tickets")) ? 'active' : '' ?>"><i class="bi bi-<?= $icon ?>"></i><?= $label ?></a>
    <?php endforeach; ?>
    <?php if ($admin): ?><span class="sep"></span>
      <?php foreach ($adminItems as [$seg, $label, $icon]): ?>
        <a href="<?= site_url("$base/$seg") ?>" class="<?= $is("$base/$seg") ? 'active' : '' ?>"><i class="bi bi-<?= $icon ?>"></i><?= $label ?></a>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</nav>
</div></div>
