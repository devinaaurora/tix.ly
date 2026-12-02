<?= $this->extend('layouts/manage') ?>
<?= $this->section('content') ?>
<?= view('manage/_head', ['heading' => 'Pembayaran', 'sub' => 'Histori seluruh percobaan pembayaran dari payment gateway.']) ?>
<div class="row g-3 mb-4">
  <div class="col-md-4"><div class="stat accent"><div class="label">Diterima (Paid)</div><div class="value"><?= rupiah($sum['paid'], false) ?></div></div></div>
  <div class="col-md-4"><div class="stat"><div class="label">Menunggu pembayaran</div><div class="value"><?= rupiah($sum['pending'], false) ?></div></div></div>
  <div class="col-md-4"><div class="stat"><div class="label">Gagal / kedaluwarsa</div><div class="value"><?= $sum['failed'] ?> <span class="fs-6 text-muted">transaksi</span></div></div></div>
</div>
<div class="d-flex flex-wrap gap-2 mb-3">
  <?php foreach (['' => 'Semua', 'paid' => 'Paid', 'pending' => 'Pending', 'failed' => 'Failed', 'expired' => 'Expired', 'refunded' => 'Refunded'] as $k => $v): ?><a class="chip <?= $status === $k ? 'active' : '' ?>" href="<?= manage_url('payments' . ($k ? '?status=' . $k : '')) ?>"><?= $v ?></a><?php endforeach; ?>
</div>
<div class="card-x"><div class="table-responsive"><table class="table table-x js-table" data-order='[[5,"desc"]]' data-page-length="15">
  <thead><tr><th>Referensi</th><th>Booking</th><th>Metode</th><th class="text-end">Nominal</th><th>Status</th><th>Dibuat</th><th>Dibayar</th></tr></thead>
  <tbody><?php foreach ($rows as $p): ?>
    <tr><td class="mono small"><?= esc($p['payment_reference']) ?></td><td><a class="mono small" href="<?= manage_url('bookings/' . $p['booking_code']) ?>"><?= esc($p['booking_code']) ?></a><div class="small text-muted"><?= esc(character_limiter($p['event_name'], 24, '…')) ?></div></td>
      <td><?= \App\Models\PaymentModel::METHODS[$p['payment_method']] ?><div class="small text-muted"><?= strtoupper((string) $p['payment_channel']) ?></div></td>
      <td class="text-end fw-semibold" data-order="<?= $p['amount'] ?>"><?= rupiah($p['amount'], false) ?></td><td><?= status_badge($p['payment_status']) ?></td>
      <td class="small text-nowrap" data-order="<?= $p['created_at'] ?>"><?= tgl($p['created_at'], false, true) ?></td><td class="small text-nowrap"><?= $p['paid_at'] ? tgl($p['paid_at'], false, true) : '-' ?></td></tr>
  <?php endforeach; ?></tbody>
</table></div></div>
<?= $this->endSection() ?>
