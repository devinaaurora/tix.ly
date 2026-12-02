<?= $this->extend('layouts/manage') ?>
<?= $this->section('content') ?>
<?= view('manage/_head', ['heading' => 'Pemesanan', 'sub' => 'Semua transaksi pemesanan beserta statusnya.']) ?>
<form class="card-x p-3 mb-3 row g-2 mx-0 align-items-center" method="get">
  <div class="col-md-4"><div class="input-icon"><i class="bi bi-search"></i><input class="form-control" name="q" value="<?= esc($f['q']) ?>" placeholder="Kode booking, nama, atau email"></div></div>
  <div class="col-md-3"><select class="form-select" name="event"><option value="">Semua acara</option><?php foreach ($events as $id => $n): ?><option value="<?= $id ?>" <?= $f['event'] == $id ? 'selected' : '' ?>><?= esc($n) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><select class="form-select" name="status"><option value="">Semua status</option><?php foreach (['pending' => 'Menunggu', 'paid' => 'Lunas', 'expired' => 'Kedaluwarsa', 'cancelled' => 'Dibatalkan', 'refunded' => 'Refund'] as $k => $v): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2 d-grid"><button class="btn btn-primary">Filter</button></div>
</form>
<div class="card-x"><div class="table-responsive"><table class="table table-x js-table" data-order='[[1,"desc"]]' data-page-length="15">
  <thead><tr><th>Booking</th><th>Waktu</th><th>Pemesan</th><th>Acara</th><th class="text-end">Total</th><th>Status</th><th></th></tr></thead>
  <tbody><?php foreach ($bookings as $b): ?>
    <tr>
      <td class="mono small"><a href="<?= manage_url('bookings/' . $b['booking_code']) ?>"><?= esc($b['booking_code']) ?></a></td>
      <td data-order="<?= $b['created_at'] ?>" class="small text-nowrap"><?= tgl($b['created_at'], false, true) ?></td>
      <td><?= esc($b['customer_name']) ?><div class="small text-muted"><?= esc($b['customer_email']) ?></div></td>
      <td class="small"><?= esc(character_limiter($b['event_name'], 30, '…')) ?></td>
      <td class="text-end fw-semibold" data-order="<?= $b['total_amount'] ?>"><?= rupiah($b['total_amount'], false) ?></td>
      <td><?= status_badge($b['status']) ?></td>
      <td class="text-end"><a class="btn btn-ghost btn-sm" href="<?= manage_url('bookings/' . $b['booking_code']) ?>">Detail</a></td>
    </tr>
  <?php endforeach; ?></tbody>
</table></div></div>
<?= $this->endSection() ?>
