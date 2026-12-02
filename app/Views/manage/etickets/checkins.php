<?= $this->extend('layouts/manage') ?>
<?= $this->section('content') ?>
<?= view('manage/_head', ['heading' => 'Rekap <span class="squiggle">kehadiran</span>', 'sub' => 'Check-in peserta per acara dan riwayat pemindaian QR.', 'actions' => '<a class="btn btn-primary" href="' . site_url('officer/scan') . '"><i class="bi bi-qr-code-scan"></i> Pindai tiket</a>']) ?>
<div class="row g-3 mb-4">
  <?php if (! $recap): ?><div class="col-12"><div class="card-x empty"><p class="mb-0">Belum ada tiket terbit.</p></div></div><?php endif; ?>
  <?php foreach ($recap as $r): $pct = $r['total'] ? round($r['present'] / $r['total'] * 100) : 0; ?>
    <div class="col-md-6 col-lg-4"><div class="stat">
      <div class="label"><?= esc(character_limiter($r['event_name'], 36, '…')) ?></div><div class="small text-muted"><?= tgl($r['event_date'], false) ?></div>
      <div class="value mt-2"><?= (int) $r['present'] ?> <span class="fs-6 text-muted">/ <?= (int) $r['total'] ?> hadir</span></div>
      <div class="progress-x peach mt-2"><span style="width:<?= $pct ?>%"></span></div><div class="foot"><?= $pct ?>% tingkat kehadiran</div>
    </div></div>
  <?php endforeach; ?>
</div>
<div class="card-x"><div class="card-head"><h5>Riwayat pemindaian</h5></div><div class="table-responsive"><table class="table table-x js-table" data-page-length="10">
  <thead><tr><th>Waktu</th><th>Tiket</th><th>Peserta</th><th>Acara</th><th>Petugas</th><th>Hasil</th><th>Catatan</th></tr></thead>
  <tbody><?php foreach ($log as $r): ?><tr><td class="small text-nowrap" data-order="<?= $r['checkin_time'] ?>"><?= tgl($r['checkin_time'], false, true) ?></td><td class="mono small"><?= esc($r['ticket_code']) ?></td><td><?= esc($r['attendee_name']) ?></td><td class="small"><?= esc(character_limiter($r['event_name'], 26, '…')) ?></td><td class="small"><?= esc($r['officer_name']) ?></td><td><?= status_badge($r['status']) ?></td><td class="small text-muted"><?= esc($r['note']) ?></td></tr><?php endforeach; ?></tbody>
</table></div></div>
<?= $this->endSection() ?>
