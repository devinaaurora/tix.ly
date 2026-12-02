<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="container">
  <div class="page-head">
    <div class="crumb"><a href="<?= site_url('customer/dashboard') ?>">Dashboard</a> / Pesanan</div>
    <h1>Riwayat <span class="squiggle">pesanan</span></h1>
  </div>
  <div class="d-flex flex-wrap gap-2 mb-4">
    <?php foreach (['' => 'Semua', 'pending' => 'Menunggu bayar', 'paid' => 'Lunas', 'expired' => 'Kedaluwarsa', 'cancelled' => 'Dibatalkan', 'refunded' => 'Refund'] as $k => $v): ?>
      <a class="chip <?= $status === $k ? 'active' : '' ?>" href="<?= site_url('customer/bookings' . ($k ? '?status=' . $k : '')) ?>"><?= $v ?></a>
    <?php endforeach; ?>
  </div>
  <?php if (! $bookings): ?>
    <div class="card-x empty"><img src="<?= base_url('assets/img/empty-bookings.svg') ?>" alt=""><h5>Belum ada pesanan</h5><p>Pesanan yang kamu buat akan muncul di sini lengkap dengan status pembayarannya.</p><a class="btn btn-primary" href="<?= site_url('events') ?>">Cari acara</a></div>
  <?php else: ?>
    <div class="d-grid gap-3">
      <?php foreach ($bookings as $b): ?>
        <a href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>" class="card-x p-3 d-flex flex-wrap flex-md-nowrap align-items-center gap-3 text-ink">
          <img src="<?= poster_url($b['poster']) ?>" class="thumb" style="width:84px;height:64px" alt="">
          <div class="flex-grow-1">
            <div class="d-flex align-items-center gap-2 mb-1"><span class="mono small text-blue"><?= esc($b['booking_code']) ?></span><?= status_badge($b['status']) ?></div>
            <b><?= esc($b['event_name']) ?></b>
            <div class="small text-muted"><?= tgl($b['event_date']) ?> · <?= esc($b['venue']) ?></div>
          </div>
          <div class="text-md-end">
            <div class="fw-bold"><?= rupiah($b['total_amount']) ?></div>
            <div class="small text-muted"><?= $b['status'] === 'pending' ? 'Bayar sebelum ' . date('H:i', strtotime($b['expired_at'])) : tgl($b['booking_date'], false, true) ?></div>
          </div>
          <i class="bi bi-chevron-right text-muted d-none d-md-block"></i>
        </a>
      <?php endforeach; ?>
    </div>
    <div class="d-flex justify-content-center mt-4"><?= $pager->links() ?></div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
