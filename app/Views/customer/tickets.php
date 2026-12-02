<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="container">
  <div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div><div class="crumb"><a href="<?= site_url('customer/dashboard') ?>">Dashboard</a> / Tiket</div><h1>Tiket <span class="squiggle">saya</span></h1></div>
    <div class="d-flex gap-2">
      <a class="chip <?= $tab === 'upcoming' ? 'active' : '' ?>" href="<?= site_url('customer/tickets') ?>">Akan datang</a>
      <a class="chip <?= $tab === 'past' ? 'active' : '' ?>" href="<?= site_url('customer/tickets?tab=past') ?>">Riwayat</a>
    </div>
  </div>
  <?php if (! $tickets): ?>
    <div class="card-x empty"><img src="<?= base_url('assets/img/empty-tickets.svg') ?>" alt=""><h5><?= $tab === 'past' ? 'Belum ada riwayat tiket' : 'Belum ada tiket aktif' ?></h5><p>E-ticket akan muncul otomatis setelah pembayaranmu terverifikasi.</p><a class="btn btn-primary" href="<?= site_url('events') ?>">Cari acara</a></div>
  <?php else: ?>
    <div class="d-grid gap-4">
      <?php foreach ($tickets as $t): ?>
        <div>
          <?= view('partials/eticket', ['t' => $t]) ?>
          <div class="d-flex gap-2 mt-2 justify-content-end">
            <a class="btn btn-ghost btn-sm" href="<?= site_url('customer/tickets/' . $t['ticket_code']) ?>"><i class="bi bi-arrows-fullscreen"></i> Perbesar</a>
            <a class="btn btn-soft btn-sm" href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>" target="_blank"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
