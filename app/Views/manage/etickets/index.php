<?= $this->extend('layouts/manage') ?>
<?= $this->section('content') ?>
<?= view('manage/_head', ['heading' => 'E-Ticket', 'sub' => 'Tiket elektronik yang sudah diterbitkan beserta status validasinya.', 'actions' => '<a class="btn btn-soft" href="' . site_url('officer/scan') . '"><i class="bi bi-qr-code-scan"></i> Buka pemindai</a>']) ?>
<form class="d-flex flex-wrap gap-2 mb-3" method="get">
  <select class="form-select" style="max-width:320px" name="event" onchange="this.form.submit()"><option value="">Semua acara</option><?php foreach ($events as $id => $n): ?><option value="<?= $id ?>" <?= $event == $id ? 'selected' : '' ?>><?= esc($n) ?></option><?php endforeach; ?></select>
  <select class="form-select" style="max-width:200px" name="status" onchange="this.form.submit()"><option value="">Semua status</option><option value="valid" <?= $status === 'valid' ? 'selected' : '' ?>>Valid</option><option value="used" <?= $status === 'used' ? 'selected' : '' ?>>Terpakai</option><option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Dibatalkan</option></select>
</form>
<div class="card-x"><div class="table-responsive"><table class="table table-x js-table" data-page-length="15">
  <thead><tr><th>Kode tiket</th><th>Peserta</th><th>Kategori</th><th>Acara</th><th>Booking</th><th>Terbit</th><th>Status</th></tr></thead>
  <tbody><?php foreach ($rows as $t): ?>
    <tr><td class="mono small"><?= esc($t['ticket_code']) ?></td><td><?= esc($t['attendee_name']) ?><div class="small text-muted"><?= esc($t['attendee_email']) ?></div></td><td><?= esc($t['ticket_name']) ?></td><td class="small"><?= esc(character_limiter($t['event_name'], 28, '…')) ?></td>
      <td><a class="mono small" href="<?= manage_url('bookings/' . $t['booking_code']) ?>"><?= esc($t['booking_code']) ?></a></td><td class="small text-nowrap" data-order="<?= $t['issued_at'] ?>"><?= tgl($t['issued_at'], false, true) ?></td>
      <td><?= status_badge($t['status']) ?><?php if ($t['used_at']): ?><div class="small text-muted"><?= date('d/m H:i', strtotime($t['used_at'])) ?></div><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody>
</table></div></div>
<?= $this->endSection() ?>
