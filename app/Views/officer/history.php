<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="container">
  <div class="page-head"><span class="small-caps">Ticket Officer</span><h1 class="mt-1">Riwayat <span class="squiggle">check-in</span></h1></div>
  <div class="card-x"><div class="table-responsive"><table class="table table-x">
    <thead><tr><th>Waktu</th><th>Kode tiket</th><th>Peserta</th><th>Kategori</th><th>Acara</th><th>Petugas</th><th>Hasil</th><th>Catatan</th></tr></thead>
    <tbody>
      <?php if (! $rows): ?><tr><td colspan="8" class="text-center text-muted py-4">Belum ada riwayat.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): ?><tr><td class="text-nowrap"><?= tgl($r['checkin_time'], false, true) ?></td><td class="mono small"><?= esc($r['ticket_code']) ?></td><td><?= esc($r['attendee_name']) ?></td><td><?= esc($r['ticket_name']) ?></td><td><?= esc($r['event_name']) ?></td><td><?= esc($r['officer_name']) ?></td><td><?= status_badge($r['status']) ?></td><td class="small text-muted"><?= esc($r['note']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div>
</div>
<?= $this->endSection() ?>
