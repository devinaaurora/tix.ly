<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$b = $booking;
$pending = $b['status'] === 'pending';
$icons = ['virtual_account' => 'bank', 'qris' => 'qr-code', 'ewallet' => 'wallet2', 'bank_transfer' => 'arrow-left-right'];
$labels = \App\Models\PaymentModel::METHODS;
$lastPending = null; foreach ($payments as $p) { if ($p['payment_status'] === 'pending') { $lastPending = $p; break; } }
?>
<div class="container">
  <div class="page-head pb-3">
    <div class="crumb"><a href="<?= site_url('customer/bookings') ?>">Riwayat pesanan</a> / <?= esc($b['booking_code']) ?></div>
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
      <div><h1 class="d-flex align-items-center gap-3">Pesanan <span class="mono fs-4 text-blue"><?= esc($b['booking_code']) ?></span></h1></div>
      <?= view('partials/stepper', ['step' => $step]) ?>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-lg-7">
      <?php if ($pending): ?>
        <div class="panel-peach p-4 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
          <div><div class="small-caps" style="color:var(--butter)">Selesaikan pembayaran dalam</div><div class="countdown" data-countdown="<?= date('c', strtotime($b['expired_at'])) ?>" data-reload="1">--:--</div>
            <div class="small text-muted">Bayar sebelum <?= tgl($b['expired_at'], true, true) ?> WIB</div></div>
          <div class="text-end"><div class="small text-muted">Total tagihan</div><div class="display fs-2"><?= rupiah($b['total_amount']) ?></div></div>
        </div>

        <div class="card-x mb-4">
          <div class="card-head"><h5>Pilih metode pembayaran</h5><span class="stamp stamp-blue">via tix.ly Pay</span></div>
          <div class="card-body">
            <form action="<?= site_url('customer/payments') ?>" method="post" id="payForm"><?= csrf_field() ?>
              <input type="hidden" name="booking_code" value="<?= esc($b['booking_code']) ?>">
              <div class="row g-3">
                <?php $first = true; foreach ($methods as $m => $channels): ?>
                  <div class="col-md-6">
                    <label class="method-opt">
                      <input type="radio" name="method" value="<?= $m ?>" <?= $first ? 'checked' : '' ?> data-method>
                      <span class="box"><span class="ic"><i class="bi bi-<?= $icons[$m] ?>"></i></span>
                        <span class="flex-grow-1"><b class="d-block"><?= $labels[$m] ?></b><span class="small text-muted"><?= implode(' · ', $channels) ?></span></span></span>
                    </label>
                  </div>
                <?php $first = false; endforeach; ?>
              </div>
              <div class="mt-3">
                <label class="form-label">Bank / penyedia</label>
                <select class="form-select" name="channel" data-channel>
                  <?php foreach ($methods as $m => $channels): foreach ($channels as $k => $v): ?>
                    <option value="<?= $k ?>" data-for="<?= $m ?>"><?= $v ?></option>
                  <?php endforeach; endforeach; ?>
                </select>
              </div>
              <button class="btn btn-primary btn-lg w-100 mt-4">Bayar <?= rupiah($b['total_amount']) ?> <i class="bi bi-lock-fill"></i></button>
            </form>
            <?php if ($lastPending): ?>
              <a href="<?= site_url('pay/' . $lastPending['payment_reference']) ?>" class="btn btn-ghost w-100 mt-2">Lanjutkan pembayaran <?= $labels[$lastPending['payment_method']] ?> yang sudah dibuat</a>
            <?php endif; ?>
          </div>
        </div>
      <?php elseif ($b['status'] === 'paid'): ?>
        <div class="card-x p-4 mb-4 d-flex flex-wrap align-items-center gap-4">
          <img src="<?= base_url('assets/img/success.svg') ?>" width="120" alt="">
          <div class="flex-grow-1">
            <span class="stamp stamp-blue stamp-tilt mb-2">Pembayaran terverifikasi</span>
            <h3 class="mt-2 mb-1">E-ticket siap digunakan!</h3>
            <p class="text-muted mb-3">Lunas pada <?= tgl($b['paid_at'], true, true) ?> WIB. Salinan e-ticket juga dikirim ke <b><?= esc($b['customer_email']) ?></b>.</p>
            <div class="d-flex flex-wrap gap-2">
              <a class="btn btn-primary" href="<?= site_url('customer/tickets/' . $b['booking_code'] . '/pdf') ?>" target="_blank"><i class="bi bi-download"></i> Unduh semua (PDF)</a>
              <a class="btn btn-ghost" href="<?= site_url('customer/bookings/' . $b['booking_code'] . '/receipt') ?>" target="_blank"><i class="bi bi-receipt"></i> Bukti transaksi</a>
            </div>
          </div>
        </div>
        <h4 class="mb-3">E-ticket (<?= count($tickets) ?>)</h4>
        <div class="d-grid gap-2 mb-4">
          <?php foreach ($tickets as $t): ?>
            <a href="<?= site_url('customer/tickets/' . $t['ticket_code']) ?>" class="card-x p-3 d-flex align-items-center gap-3 text-ink">
              <span class="d-grid" style="width:44px;height:44px;place-items:center;border-radius:12px;background:var(--sky-soft)"><i class="bi bi-qr-code fs-5 text-blue"></i></span>
              <span class="flex-grow-1"><b class="d-block"><?= esc($t['attendee_name']) ?></b><span class="small text-muted mono"><?= esc($t['ticket_code']) ?> · <?= esc($t['ticket_name']) ?></span></span>
              <?= status_badge($t['status']) ?><i class="bi bi-chevron-right text-muted"></i>
            </a>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="card-x empty mb-4">
          <img src="<?= base_url('assets/img/empty-tickets.svg') ?>" width="170" alt="">
          <h5>Pesanan <?= strtolower(strip_tags(status_badge($b['status']))) ?></h5>
          <p><?= $b['status'] === 'expired' ? 'Batas waktu pembayaran terlewati, kuota tiket sudah dikembalikan.' : ($b['status'] === 'refunded' ? 'Dana pesanan ini telah dikembalikan.' : 'Pesanan ini dibatalkan.') ?></p>
          <a href="<?= site_url('events/' . $b['event_slug']) ?>" class="btn btn-primary">Pesan ulang</a>
        </div>
      <?php endif; ?>

      <?php if ($payments): ?>
      <div class="card-x">
        <div class="card-head"><h5>Riwayat pembayaran</h5></div>
        <div class="table-responsive"><table class="table table-x">
          <thead><tr><th>Referensi</th><th>Metode</th><th>Nominal</th><th>Status</th></tr></thead>
          <tbody><?php foreach ($payments as $p): ?>
            <tr><td class="mono small"><?= esc($p['payment_reference']) ?></td><td><?= $labels[$p['payment_method']] ?> <span class="text-muted small"><?= strtoupper((string) $p['payment_channel']) ?></span></td><td><?= rupiah($p['amount'], false) ?></td><td><?= status_badge($p['payment_status']) ?></td></tr>
          <?php endforeach; ?></tbody>
        </table></div>
      </div>
      <?php endif; ?>
    </div>

    <div class="col-lg-5">
      <div class="sticky-side">
        <div class="card-x overflow-hidden">
          <img src="<?= poster_url($b['poster']) ?>" style="width:100%;height:150px;object-fit:cover" alt="">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2"><h5 class="mb-0"><?= esc($b['event_name']) ?></h5><?= status_badge($b['status']) ?></div>
            <p class="small text-muted mb-3"><i class="bi bi-calendar3"></i> <?= tgl($b['event_date']) ?> · <?= jam($b['start_time']) ?> &nbsp; <i class="bi bi-geo-alt"></i> <?= esc($b['venue']) ?></p>
            <hr class="perf my-3">
            <?php foreach ($items as $it): ?><div class="kv"><span><?= esc($it['ticket_name']) ?> × <?= $it['quantity'] ?> <small class="text-muted">(@<?= rupiah($it['unit_price']) ?>)</small></span><span><?= rupiah($it['subtotal']) ?></span></div><?php endforeach; ?>
            <div class="kv"><span>Biaya admin</span><span><?= rupiah($b['admin_fee'], false) ?></span></div>
            <?php if ((float) $b['discount'] > 0): ?><div class="kv"><span>Diskon</span><span>-<?= rupiah($b['discount'], false) ?></span></div><?php endif; ?>
            <div class="kv"><span class="fw-bold text-ink">Total</span><span class="fs-5"><?= rupiah($b['total_amount']) ?></span></div>
            <hr class="perf my-3">
            <div class="kv"><span>Pemesan</span><span><?= esc($b['customer_name']) ?></span></div>
            <div class="kv"><span>Email</span><span><?= esc($b['customer_email']) ?></span></div>
            <div class="kv"><span>Dipesan</span><span><?= tgl($b['booking_date'], false, true) ?></span></div>
            <?php if ($pending): ?>
              <form action="<?= site_url('customer/bookings/' . $b['booking_code'] . '/cancel') ?>" method="post" data-confirm="Batalkan pesanan ini? Kuota tiket akan dilepas."><?= csrf_field() ?>
                <button class="btn btn-danger-soft btn-sm w-100 mt-3">Batalkan pesanan</button></form>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(() => {
  const ch = document.querySelector('[data-channel]'); if (!ch) return;
  const sync = () => {
    const m = document.querySelector('[data-method]:checked').value; let first = null;
    ch.querySelectorAll('option').forEach(o => { const on = o.dataset.for === m; o.hidden = !on; if (on && !first) first = o; });
    if (ch.selectedOptions[0].hidden) ch.value = first.value;
    ch.closest('div').style.display = m === 'qris' ? 'none' : '';
  };
  document.querySelectorAll('[data-method]').forEach(r => r.addEventListener('change', sync)); sync();
})();
</script>
<?= $this->endSection() ?>
