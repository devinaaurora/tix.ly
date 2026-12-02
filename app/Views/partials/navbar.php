<?php
$path = trim(service('uri')->getPath(), '/');
$is   = static fn (string $p) => $p === '' ? $path === '' : str_starts_with($path, $p);
$u    = auth_user();
$links = ($u['role'] ?? '') === 'officer'
  ? [['officer/scan', 'Pindai Tiket', 'qr-code-scan'], ['officer/history', 'Riwayat', 'clock-history']]
  : array_merge([['', 'Beranda', 'house'], ['events', 'Acara', 'stars']],
      $u && in_array($u['role'], ['customer', 'admin'], true)
        ? [['customer/tickets', 'Tiket Saya', 'ticket-perforated'], ['customer/bookings', 'Pesanan', 'receipt']]
        : [['about', 'Cara Kerja', 'signpost-split']]);
?>
<div class="topbar-wrap"><div class="container">
<header class="topbar">
  <div class="inner">
    <?= view('partials/brand') ?>
    <nav class="nav-links ms-2">
      <?php foreach ($links as [$href, $label]): ?>
        <a href="<?= site_url($href) ?>" class="<?= $is($href) || ($href === 'customer/bookings' && $is('customer/checkout')) ? 'active' : '' ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="ms-auto d-flex align-items-center gap-2"><?= view('partials/user_menu') ?>
      <button class="burger" type="button" data-bs-toggle="offcanvas" data-bs-target="#mainMenu" aria-label="Buka menu"><span></span></button>
    </div>
  </div>
</header>
</div></div>
<div class="offcanvas offcanvas-end" tabindex="-1" id="mainMenu" aria-labelledby="mainMenuLabel">
  <div class="offcanvas-header"><span class="brand" id="mainMenuLabel"><span class="brand-badge"><img src="<?= base_url('assets/img/logo-mark.svg') ?>" alt=""></span> <?= esc(app_setting('app_name')) ?></span><button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button></div>
  <div class="offcanvas-body d-flex flex-column">
    <nav class="menu-list d-grid gap-1">
      <?php foreach ($links as [$href, $label, $icon]): ?><a href="<?= site_url($href) ?>" class="<?= $is($href) ? 'active' : '' ?>"><i class="bi bi-<?= $icon ?>"></i><?= $label ?></a><?php endforeach; ?>
      <?php if ($u && in_array($u['role'], ['admin', 'organizer'], true)): ?><a href="<?= site_url(($u['role'] === 'admin' ? 'admin' : 'organizer') . '/dashboard') ?>"><i class="bi bi-kanban"></i>Panel <?= $u['role'] === 'admin' ? 'Admin' : 'Organizer' ?></a><?php endif; ?>
      <?php if ($u): ?><a href="<?= site_url('profile') ?>"><i class="bi bi-person"></i>Profil</a><?php endif; ?>
    </nav>
    <div class="mt-auto pt-4">
      <?php if (! $u): ?><div class="d-grid gap-2"><a class="btn btn-peach" href="<?= site_url('register') ?>">Daftar gratis</a><a class="btn btn-ghost" href="<?= site_url('login') ?>">Masuk</a></div>
      <?php else: ?><form action="<?= site_url('logout') ?>" method="post"><?= csrf_field() ?><button class="btn btn-ghost w-100"><i class="bi bi-box-arrow-right"></i> Keluar</button></form><?php endif; ?>
    </div>
  </div>
</div>
