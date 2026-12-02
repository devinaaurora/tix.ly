<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$steps = [
  ['Mencari Event', 'Jelajahi acara berdasarkan kategori, kota, atau tanggal.', 'search', 'peach'],
  ['Memilih Tiket', 'Pilih kategori tiket (Early Bird, Regular, VIP) dan jumlahnya.', 'ticket-perforated', 'sky'],
  ['Checkout', 'Isi data pemesan & peserta. Kuota langsung direservasi untukmu.', 'person-vcard', 'cream'],
  ['Pembayaran', 'Bayar via Virtual Account, QRIS, e-wallet, atau transfer bank.', 'credit-card-2-front', 'peach'],
  ['Verifikasi', 'Payment gateway mengirim notifikasi bertanda tangan; sistem memverifikasi otomatis.', 'shield-check', 'sky'],
  ['Menerima E-Ticket', 'E-ticket ber-QR muncul di akun dan email, lalu dipindai petugas saat masuk.', 'qr-code', 'cream'],
];
$bg = ['peach' => 'var(--peach-soft)', 'sky' => 'var(--sky-soft)', 'cream' => 'var(--cream)'];
?>
<div class="container">
  <div class="page-head text-center">
    <span class="small-caps">Alur pemesanan untuk customer</span>
    <h1 class="mt-2">Cara kerja <span class="squiggle">tix.ly</span></h1>
    <p class="text-muted mx-auto mt-2" style="max-width:36rem">Proses pemesanan tiket online hingga menerima e-ticket QR Code, tanpa antre dan tanpa kertas.</p>
  </div>
  <div class="row g-4">
    <?php foreach ($steps as $i => [$t, $d, $ic, $c]): ?>
      <div class="col-md-6 col-lg-4">
        <div class="step-card">
          <div class="d-flex justify-content-between align-items-start mb-3">
            <span class="num"><?= sprintf('%02d', $i + 1) ?></span>
            <span class="d-grid" style="width:64px;height:64px;place-items:center;border-radius:42% 58% 55% 45%/50% 45% 55% 50%;background:<?= $bg[$c] ?>"><i class="bi bi-<?= $ic ?> fs-3 text-ink"></i></span>
          </div>
          <h5><?= $t ?></h5><p class="text-muted mb-0 small"><?= $d ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="row g-4 mt-2">
    <div class="col-lg-7">
      <div class="card-x p-4 h-100">
        <h4 class="mb-3">Di balik layar</h4>
        <div class="d-flex flex-wrap align-items-center gap-2 small fw-semibold">
          <span class="chip"><i class="bi bi-person"></i> Customer</span><i class="bi bi-arrow-right text-muted"></i>
          <span class="chip"><i class="bi bi-window"></i> Aplikasi tix.ly (CI4)</span><i class="bi bi-arrow-left-right text-muted"></i>
          <span class="chip"><i class="bi bi-database"></i> MySQL</span><i class="bi bi-arrow-left-right text-muted"></i>
          <span class="chip"><i class="bi bi-bank"></i> Payment Gateway</span>
        </div>
        <hr class="perf">
        <ul class="timeline mb-0">
          <li>Booking dibuat dalam <b>database transaction</b> dengan penguncian baris stok sehingga kuota tidak pernah terjual melebihi batas.</li>
          <li class="peach">Batas bayar <?= (int) app_setting('expiry_minutes') ?> menit; lewat dari itu booking kedaluwarsa dan kuota dikembalikan.</li>
          <li>Callback gateway diverifikasi signature HMAC, dicocokkan nominalnya, dan bersifat <b>idempoten</b>.</li>
          <li class="peach">Check-in atomik: dua petugas memindai tiket yang sama, hanya satu yang berhasil.</li>
        </ul>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="panel-peach p-4 h-100 d-flex flex-column justify-content-between">
        <div><h4>Siap berangkat?</h4><p class="mb-4">Ada workshop, seminar, sampai konser yang bisa kamu pesan hari ini.</p></div>
        <div class="d-flex gap-2"><a href="<?= site_url('events') ?>" class="btn btn-primary">Jelajahi acara</a><?php if (! auth_user()): ?><a href="<?= site_url('register') ?>" class="btn btn-ghost">Buat akun</a><?php endif; ?></div>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
