<?php $u = auth_user(); ?>
<?php if (! $u): ?>
  <div class="d-flex gap-2">
    <a href="<?= site_url('login') ?>" class="btn btn-ghost btn-sm">Masuk</a>
    <a href="<?= site_url('register') ?>" class="btn btn-peach btn-sm d-none d-md-inline-flex">Daftar</a>
  </div>
<?php else: ?>
  <div class="dropdown">
    <button class="user-chip dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
      <span class="avatar"><?= esc(initials($u['name'])) ?></span>
      <span class="meta d-none d-md-block"><b class="d-block" style="font-size:.84rem"><?= esc(character_limiter($u['name'], 18, '…')) ?></b><small><?= role_label($u['role']) ?></small></span>
    </button>
    <ul class="dropdown-menu dropdown-menu-end" style="min-width:230px">
      <?php if (in_array($u['role'], ['customer', 'admin'], true)): ?>
        <li><a class="dropdown-item" href="<?= site_url('customer/dashboard') ?>"><i class="bi bi-grid"></i> Dashboard saya</a></li>
        <li><a class="dropdown-item" href="<?= site_url('customer/tickets') ?>"><i class="bi bi-ticket-perforated"></i> Tiket saya</a></li>
        <li><a class="dropdown-item" href="<?= site_url('customer/bookings') ?>"><i class="bi bi-receipt"></i> Riwayat pesanan</a></li>
      <?php endif; ?>
      <?php if (in_array($u['role'], ['admin', 'organizer'], true)): ?>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item" href="<?= site_url(($u['role'] === 'admin' ? 'admin' : 'organizer') . '/dashboard') ?>"><i class="bi bi-kanban"></i> Panel <?= $u['role'] === 'admin' ? 'Admin' : 'Organizer' ?></a></li>
      <?php endif; ?>
      <?php if (in_array($u['role'], ['officer', 'admin', 'organizer'], true)): ?>
        <li><a class="dropdown-item" href="<?= site_url('officer/scan') ?>"><i class="bi bi-qr-code-scan"></i> Pindai tiket</a></li>
      <?php endif; ?>
      <li><hr class="dropdown-divider"></li>
      <li><a class="dropdown-item" href="<?= site_url('profile') ?>"><i class="bi bi-person"></i> Profil & keamanan</a></li>
      <li>
        <form action="<?= site_url('logout') ?>" method="post"><?= csrf_field() ?>
          <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right text-danger"></i> Keluar</button>
        </form>
      </li>
    </ul>
  </div>
<?php endif; ?>
