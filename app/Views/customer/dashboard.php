<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $u = auth_user(); ?>
<div class="container">
  <div class="page-head centered">
    <span class="small-caps">Dashboard customer</span>
    <h1 class="mt-1">Halo, <span class="squiggle"><?= esc(explode(' ', $u['name'])[0]) ?></span> <span class="sparkle peach"></span></h1>
    <p class="text-muted mt-1 mb-0">Tiket yang sudah kamu beli dan pesanan yang belum dibayar ada di halaman ini.</p>
  </div>
  <div class="row g-3 mb-4">
    <div class="col-md-4"><div class="stat accent"><div class="label">Tiket dimiliki</div><div class="value"><?= $stats['tickets'] ?></div><div class="foot">termasuk yang sudah dipakai</div><span class="ic" style="background:rgba(244,186,163,.2);color:var(--peach)"><i class="bi bi-ticket-perforated"></i></span></div></div>
    <div class="col-md-4"><div class="stat"><div class="label">Acara dihadiri</div><div class="value"><?= $stats['attended'] ?></div><div class="foot">berdasarkan check-in QR</div><span class="ic" style="background:var(--sky-soft);color:var(--blue-deep)"><i class="bi bi-person-check"></i></span></div></div>
    <div class="col-md-4"><div class="stat"><div class="label">Total belanja tiket</div><div class="value"><?= rupiah($stats['spent'], false) ?></div><div class="foot">dari pesanan lunas</div><span class="ic" style="background:var(--peach-soft);color:var(--peach-deep)"><i class="bi bi-wallet2"></i></span></div></div>
  </div>

  <?php if ($pending): ?>
    <?php foreach ($pending as $p): ?>
      <div class="panel-peach p-3 mb-3 d-flex flex-wrap align-items-center gap-3">
        <i class="bi bi-hourglass-split fs-4 text-peach"></i>
        <div class="flex-grow-1"><b>Pesanan <?= esc($p['event_name']) ?> belum dibayar</b><div class="small text-muted"><span class="mono"><?= esc($p['booking_code']) ?></span> · <?= rupiah($p['total_amount']) ?> · sisa waktu <span class="countdown fs-6" data-countdown="<?= date('c', strtotime($p['expired_at'])) ?>">--:--</span></div></div>
        <a class="btn btn-primary btn-sm" href="<?= site_url('customer/bookings/' . $p['booking_code']) ?>">Bayar sekarang</a>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <div class="row g-4">
    <div class="col-lg-8">
      <div class="d-flex justify-content-between align-items-end mb-3"><h4 class="mb-0">Acara mendatang</h4><a href="<?= site_url('customer/tickets') ?>" class="small fw-semibold">Semua tiket →</a></div>
      <?php if (! $byEvent): ?>
        <div class="card-x empty"><img src="<?= base_url('assets/img/empty-tickets.svg') ?>" alt=""><h5>Belum ada acara mendatang</h5><p>Yuk cari acara seru dan pesan tiketnya.</p><a href="<?= site_url('events') ?>" class="btn btn-primary">Jelajahi acara</a></div>
      <?php else: ?>
        <div class="cflow-bare position-relative">
          <span class="bubble b-md d2" style="right:20px;top:20px"></span><span class="bubble b-sm" style="left:30px;bottom:60px"></span>
          <div>
            <div class="cflow" data-cflow data-start="0" style="--cf-w:260px;--cf-h:410px">
              <div class="cflow-stage">
                <?php foreach ($byEvent as $g): $e = $g['event']; $days = (int) floor((strtotime($e['event_date']) - strtotime(date('Y-m-d'))) / 86400);
                  $e['category_name'] = count($g['tickets']) . ' tiket'; $e['category_icon'] = 'ticket-perforated'; ?>
                  <?= view('partials/cf_event', ['e' => $e, 'href' => site_url('customer/tickets/' . $g['tickets'][0]['ticket_code']), 'icon' => 'qr-code',
                    'extra' => '<div class="cf-stats"><span class="cf-glass"><i class="bi bi-hourglass-split"></i> ' . ($days === 0 ? 'Hari ini!' : $days . ' hari lagi') . '</span><span class="cf-glass">' . esc(implode(', ', array_unique(array_column($g['tickets'], 'ticket_name')))) . '</span></div>']) ?>
                <?php endforeach; ?>
              </div>
              <div class="cflow-nav">
                <button class="arrow" type="button" data-prev aria-label="Sebelumnya"><i class="bi bi-chevron-left"></i></button>
                <div class="cflow-dots"></div>
                <button class="arrow" type="button" data-next aria-label="Berikutnya"><i class="bi bi-chevron-right"></i></button>
              </div>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>
    <div class="col-lg-4">
      <div class="card-x mb-4">
        <div class="card-head"><h6>Pesanan terakhir</h6><a href="<?= site_url('customer/bookings') ?>" class="small">Semua</a></div>
        <div class="card-body py-2">
          <?php if (! $recent): ?><p class="text-muted small my-2">Belum ada pesanan.</p><?php endif; ?>
          <?php foreach ($recent as $r): ?>
            <a href="<?= site_url('customer/bookings/' . $r['booking_code']) ?>" class="d-flex justify-content-between align-items-center py-2 text-ink" style="border-bottom:1px dashed var(--line)">
              <span><span class="mono small text-blue d-block"><?= esc($r['booking_code']) ?></span><span class="small"><?= esc(character_limiter($r['event_name'], 26, '…')) ?></span></span><?= status_badge($r['status']) ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="panel-sky p-4">
        <h6 class="mb-3">Mungkin kamu suka</h6>
        <?php foreach ($suggest as $s): ?>
          <a href="<?= site_url('events/' . $s['slug']) ?>" class="d-flex gap-2 align-items-center mb-3 text-ink"><img src="<?= poster_url($s['poster']) ?>" class="thumb" alt=""><span class="small"><b class="d-block"><?= esc(character_limiter($s['event_name'], 30, '…')) ?></b><span class="text-muted"><?= tgl($s['event_date'], false) ?></span></span></a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
