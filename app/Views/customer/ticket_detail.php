<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="container" style="max-width:920px">
  <div class="page-head pb-3">
    <div class="crumb"><a href="<?= site_url('customer/tickets') ?>">Tiket saya</a> / <?= esc($t['ticket_code']) ?></div>
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3"><h1>E-Ticket</h1><?= view('partials/stepper', ['step' => 6]) ?></div>
  </div>
  <?= view('partials/eticket', ['t' => $t]) ?>
  <div class="row g-3 mt-2">
    <div class="col-md-8"><div class="panel-cream p-3 small h-100">Acara berlangsung di <?= esc($t['address']) ?>, <?= esc($t['city']) ?>.<br><span class="text-muted">Datang 30 menit lebih awal. Satu QR hanya bisa dipindai sekali.</span></div></div>
    <div class="col-md-4 d-grid gap-2">
      <a class="btn btn-primary" href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>" target="_blank"><i class="bi bi-download"></i> Unduh PDF</a>
      <a class="btn btn-ghost" href="<?= site_url('customer/bookings/' . $t['booking_code']) ?>">Lihat pesanan</a>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
