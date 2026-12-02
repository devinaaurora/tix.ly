<?= $this->extend('layouts/manage') ?>
<?= $this->section('content') ?>
<?php
$actions = '';
if ($b['status'] === 'pending') {
  $actions .= '<form method="post" action="' . manage_url('bookings/' . $b['booking_code'] . '/confirm') . '" data-confirm="Konfirmasi pembayaran manual untuk pesanan ini? E-ticket akan langsung diterbitkan.">' . csrf_field() . '<button class="btn btn-primary"><i class="bi bi-patch-check"></i> Konfirmasi manual</button></form>';
  $actions .= '<form method="post" action="' . manage_url('bookings/' . $b['booking_code'] . '/cancel') . '" data-confirm="Batalkan pesanan & lepas stok?">' . csrf_field() . '<button class="btn btn-danger-soft">Batalkan</button></form>';
}
if ($b['status'] === 'paid' && $isAdmin) {
  $actions .= '<form method="post" action="' . manage_url('bookings/' . $b['booking_code'] . '/refund') . '" data-confirm="Proses refund? Tiket yang belum dipakai akan dibatalkan.">' . csrf_field() . '<button class="btn btn-danger-soft"><i class="bi bi-arrow-counterclockwise"></i> Refund</button></form>';
}
?>
<?= view('manage/_head', ['crumb' => '<a href="' . manage_url('bookings') . '">Pemesanan</a> / Detail', 'heading' => '<span class="mono">' . esc($b['booking_code']) . '</span> ' . status_badge($b['status']), 'actions' => $actions]) ?>
<div class="row g-4">
  <div class="col-lg-5">
    <div class="card-x mb-4"><div class="card-head"><h5>Ringkasan</h5></div><div class="card-body">
      <div class="kv"><span>Acara</span><span><?= esc($b['event_name']) ?></span></div>
      <div class="kv"><span>Tanggal acara</span><span><?= tgl($b['event_date']) ?></span></div>
      <div class="kv"><span>Pemesan</span><span><?= esc($b['customer_name']) ?></span></div>
      <div class="kv"><span>Kontak</span><span><?= esc($b['customer_email']) ?><br><?= esc($b['customer_phone']) ?></span></div>
      <div class="kv"><span>Akun</span><span><?= esc($b['user_name']) ?></span></div>
      <div class="kv"><span>Dipesan</span><span><?= tgl($b['booking_date'], false, true) ?></span></div>
      <div class="kv"><span>Batas bayar</span><span><?= tgl($b['expired_at'], false, true) ?></span></div>
      <?php if ($b['paid_at']): ?><div class="kv"><span>Lunas</span><span><?= tgl($b['paid_at'], false, true) ?></span></div><?php endif; ?>
      <hr class="perf">
      <?php foreach ($items as $it): ?><div class="kv"><span><?= esc($it['ticket_name']) ?> × <?= $it['quantity'] ?> (@<?= rupiah($it['unit_price']) ?>)</span><span><?= rupiah($it['subtotal']) ?></span></div><?php endforeach; ?>
      <div class="kv"><span>Biaya admin</span><span><?= rupiah($b['admin_fee'], false) ?></span></div>
      <div class="kv"><span>Diskon</span><span><?= rupiah($b['discount'], false) ?></span></div>
      <div class="kv"><span class="fw-bold text-ink">Total</span><span class="fs-5"><?= rupiah($b['total_amount'], false) ?></span></div>
    </div></div>
  </div>
  <div class="col-lg-7">
    <div class="card-x mb-4"><div class="card-head"><h5>Pembayaran</h5></div><div class="table-responsive"><table class="table table-x">
      <thead><tr><th>Referensi</th><th>Metode</th><th>Nominal</th><th>Status</th><th>Waktu</th></tr></thead><tbody>
      <?php if (! $payments): ?><tr><td colspan="5" class="text-center text-muted py-3">Belum ada percobaan pembayaran.</td></tr><?php endif; ?>
      <?php foreach ($payments as $p): ?><tr><td class="mono small"><?= esc($p['payment_reference']) ?><?php if ($p['va_number']): ?><div class="text-muted"><?= esc($p['va_number']) ?></div><?php endif; ?></td><td><?= \App\Models\PaymentModel::METHODS[$p['payment_method']] ?> <span class="small text-muted"><?= strtoupper((string) $p['payment_channel']) ?></span></td><td><?= rupiah($p['amount'], false) ?></td><td><?= status_badge($p['payment_status']) ?></td><td class="small"><?= tgl($p['paid_at'] ?: $p['created_at'], false, true) ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div>
    <div class="card-x mb-4"><div class="card-head"><h5>E-ticket (<?= count($tickets) ?>)</h5></div><div class="table-responsive"><table class="table table-x">
      <thead><tr><th>Kode</th><th>Peserta</th><th>Kategori</th><th>Status</th></tr></thead><tbody>
      <?php if (! $tickets): ?><tr><td colspan="4" class="text-center text-muted py-3">E-ticket terbit setelah pembayaran terverifikasi.</td></tr><?php endif; ?>
      <?php foreach ($tickets as $t): ?><tr><td class="mono small"><?= esc($t['ticket_code']) ?></td><td><?= esc($t['attendee_name']) ?><div class="small text-muted"><?= esc($t['attendee_email']) ?></div></td><td><?= esc($t['ticket_name']) ?></td><td><?= status_badge($t['status']) ?><?php if ($t['used_at']): ?><div class="small text-muted"><?= date('d/m H:i', strtotime($t['used_at'])) ?></div><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div>
    <?php if ($logs): ?>
    <div class="card-x"><div class="card-head"><h5>Log callback gateway</h5><span class="small text-muted">audit & idempotency</span></div><div class="card-body">
      <ul class="timeline mb-0"><?php foreach ($logs as $l): ?><li class="<?= $l['signature_valid'] ? '' : 'peach' ?>"><span class="mono small"><?= esc($l['gateway_event_id']) ?></span>, <?= esc($l['result']) ?><small><?= tgl($l['processed_at'], false, true) ?> · signature <?= $l['signature_valid'] ? 'valid' : 'TIDAK valid' ?></small></li><?php endforeach; ?></ul>
    </div></div>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
