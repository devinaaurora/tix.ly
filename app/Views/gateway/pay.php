<!doctype html>
<html lang="id" data-bs-theme="<?= ui_theme() ?>" data-theme="<?= ui_theme() ?>">
<head><?= view('partials/head') ?></head>
<body class="gw">
<?= view('partials/scene') ?>
<?php $p = $payment; $b = $booking; $m = $p['payment_method']; ?>
<div class="gw-top"><div class="container d-flex align-items-center justify-content-between" style="max-width:980px">
  <div class="d-flex align-items-center gap-2"><i class="bi bi-shield-lock-fill" style="color:#C0D6ED"></i><b>tix.ly Pay</b><span class="gw-badge">SANDBOX</span></div>
  <span class="small opacity-75">Merchant: <?= esc(app_setting('app_name')) ?> · Ref <span class="mono"><?= esc($p['payment_reference']) ?></span></span>
</div></div>

<div class="container py-4" style="max-width:980px">
  <div class="flash flash-info mb-4"><i class="bi bi-info-circle-fill"></i><div><b>Simulator payment gateway.</b> Halaman ini meniru checkout penyedia pembayaran. Tombol di bawah mengirim <i>webhook</i> bertanda tangan HMAC-SHA256 ke <code>/webhooks/payment</code>, cara kerjanya mengikuti gateway sungguhan.</div></div>
  <div class="row g-4">
    <div class="col-lg-7">
      <div class="gw-card p-4">
        <div class="d-flex justify-content-between align-items-start mb-3">
          <div><div class="small text-muted">Metode</div><h4 class="mb-0"><?= \App\Models\PaymentModel::METHODS[$m] ?> · <?= esc($channel) ?></h4></div>
          <?= status_badge($p['payment_status']) ?>
        </div>
        <?php if ($p['payment_status'] === 'pending'): ?>
          <?php if ($m === 'qris'): ?>
            <div class="text-center my-3"><div class="d-inline-block p-3 rounded-4" style="width:240px;background:#fff;box-shadow:0 0 40px -8px rgba(192,138,165,.6)"><?= $qr ?></div>
              <div class="small text-muted mt-2">Pindai dengan aplikasi bank / e-wallet apa pun</div></div>
          <?php elseif ($m === 'ewallet'): ?>
            <div class="text-center my-4"><div class="display-6"><i class="bi bi-phone"></i></div><p class="mb-0">Notifikasi pembayaran dikirim ke aplikasi <b><?= esc($channel) ?></b> nomor <span class="mono"><?= esc(substr($b['customer_phone'], 0, 4)) ?>•••<?= esc(substr($b['customer_phone'], -3)) ?></span>.</p></div>
          <?php else: ?>
            <label class="small text-muted"><?= $m === 'virtual_account' ? 'Nomor Virtual Account' : 'Nomor rekening tujuan' ?></label>
            <div class="va-box mb-3 d-flex justify-content-between align-items-center"><span><?= esc($p['va_number']) ?></span><i class="bi bi-copy text-muted fs-5"></i></div>
            <ol class="small text-muted ps-3"><li>Buka m-banking / ATM <?= esc($channel) ?>.</li><li>Pilih menu <?= $m === 'virtual_account' ? 'Virtual Account' : 'Transfer' ?>, masukkan nomor di atas.</li><li>Pastikan nominal sesuai: <b><?= rupiah($p['amount'], false) ?></b>.</li></ol>
          <?php endif; ?>
          <hr>
          <div class="small fw-bold mb-2">Simulasikan respons gateway</div>
          <div class="d-flex gap-2 flex-wrap">
            <form method="post" action="<?= site_url('pay/' . $p['payment_reference']) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="paid"><button class="btn btn-primary"><i class="bi bi-check2-circle"></i> Pembayaran berhasil</button></form>
            <form method="post" action="<?= site_url('pay/' . $p['payment_reference']) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="failed"><button class="btn btn-danger-soft"><i class="bi bi-x-circle"></i> Pembayaran gagal</button></form>
          </div>
        <?php else: ?>
          <p class="text-muted">Transaksi ini sudah berstatus <b><?= esc($p['payment_status']) ?></b>.</p>
          <a href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>" class="btn btn-primary">Kembali ke pesanan</a>
        <?php endif; ?>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="gw-card p-4">
        <div class="small text-muted">Total pembayaran</div>
        <div class="display-6 fw-bold mb-1" style="font-family:var(--font-body)"><?= rupiah($p['amount'], false) ?></div>
        <div class="small text-muted mb-3">Bayar sebelum <b><?= tgl($p['expired_at'], true, true) ?> WIB</b> · <span class="countdown fs-6" data-countdown="<?= date('c', strtotime($p['expired_at'])) ?>">--:--</span></div>
        <div class="kv"><span>Merchant</span><span>tix.ly</span></div>
        <div class="kv"><span>Order ID</span><span class="mono"><?= esc($b['booking_code']) ?></span></div>
        <div class="kv"><span>Deskripsi</span><span><?= esc(character_limiter($b['event_name'], 28, '…')) ?></span></div>
        <div class="kv"><span>Pelanggan</span><span><?= esc($b['customer_name']) ?></span></div>
        <a href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>" class="btn btn-ghost w-100 mt-3">Ganti metode / kembali</a>
      </div>
    </div>
  </div>
</div>
<?= view('partials/scripts') ?>
</body>
</html>
