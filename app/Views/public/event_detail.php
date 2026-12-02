<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $fee = (int) app_setting('admin_fee'); $canBuy = $event['status'] === 'published' && ! $isPast; ?>
<div class="container">
  <div class="page-head pb-3">
    <div class="crumb"><a href="<?= site_url('/') ?>">Beranda</a> / <a href="<?= site_url('events?category=' . $event['category_slug']) ?>"><?= esc($event['category_name']) ?></a> / Detail</div>
    <?= view('partials/stepper', ['step' => 2]) ?>
  </div>
  <?php if ($event['status'] !== 'published'): ?>
    <div class="flash flash-info mb-3"><i class="bi bi-eye"></i><div>Ini tampilan pratinjau. Acara masih berstatus <b><?= esc($event['status']) ?></b> dan belum terlihat oleh pelanggan.</div></div>
  <?php endif; ?>

  <div class="row g-4 g-lg-5">
    <div class="col-lg-7">
      <div class="detail-hero mb-4"><img src="<?= poster_url($event['poster']) ?>" alt="Poster <?= esc($event['event_name']) ?>"></div>
      <span class="chip mb-3"><i class="bi bi-<?= esc($event['category_icon']) ?>"></i> <?= esc($event['category_name']) ?></span>
      <h1 style="font-size:2.4rem" class="mb-2"><?= esc($event['event_name']) ?></h1>
      <p class="text-muted">Diselenggarakan oleh <b class="text-ink"><?= esc($event['organizer_name']) ?></b></p>

      <ul class="info-list card-x px-4 py-1 my-4">
        <li><span class="ic"><i class="bi bi-calendar3"></i></span><div><b><?= tgl($event['event_date']) ?></b><span><?= jam($event['start_time']) ?> sampai <?= jam($event['end_time']) ?> WIB</span></div></li>
        <li><span class="ic" style="background:var(--peach-soft);color:var(--peach-deep)"><i class="bi bi-geo-alt"></i></span><div><b><?= esc($event['venue']) ?></b><span><?= esc($event['address']) ?>, <?= esc($event['city']) ?></span></div></li>
        <li><span class="ic" style="background:var(--cream);color:#9B7B3E"><i class="bi bi-ticket-perforated"></i></span><div><b><?= (int) $event['available_qty'] ?> tiket tersisa</b><span>E-ticket QR dikirim otomatis setelah pembayaran terverifikasi</span></div></li>
      </ul>

      <h4 class="mb-2">Tentang acara</h4>
      <div class="prose mb-4"><?= esc($event['description']) ?></div>

      <div class="panel-sky p-3 d-flex gap-3 align-items-start">
        <i class="bi bi-shield-check fs-4 text-blue"></i>
        <div class="small"><b>Setiap tiket hanya berlaku untuk satu orang dan sekali masuk.</b><br><span class="text-muted">QR Code berisi token acak yang diverifikasi di server, jadi tiket yang sudah dipindai tidak bisa dipakai lagi.</span></div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="sticky-side">
        <form action="<?= site_url('customer/checkout/' . $event['slug']) ?>" method="get">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <h4 class="mb-0">Pilih tiket</h4>
            <span class="small text-muted">maks. per pesanan tertera</span>
          </div>
          <div data-ticket-picker data-fee="<?= $fee ?>">
            <?php if (! $tickets): ?><div class="card-x empty py-4"><p class="mb-0">Kategori tiket belum tersedia.</p></div><?php endif; ?>
            <?php foreach ($tickets as $t): $open = $t['state'] === 'open' && $canBuy; ?>
              <div class="ticket-opt <?= $open ? '' : 'disabled' ?>" data-ticket data-price="<?= (float) $t['price'] ?>">
                <div class="flex-grow-1">
                  <div class="d-flex align-items-center gap-2 mb-1"><span class="name"><?= esc($t['ticket_name']) ?></span><?php if ($t['state'] !== 'open'): ?><?= status_badge($t['state']) ?><?php endif; ?></div>
                  <?php if ($t['description']): ?><div class="desc"><?= esc($t['description']) ?></div><?php endif; ?>
                  <div class="desc mt-1">
                    <?php if ($t['state'] === 'upcoming'): ?>Dibuka <?= tgl($t['sale_start'], false, true) ?>
                    <?php elseif ($t['state'] === 'open'): ?><span class="left"><?= $t['available'] <= 20 ? 'Sisa ' . $t['available'] . ' tiket!' : $t['available'] . ' tersedia' ?></span> · maks <?= (int) $t['max_per_order'] ?>/pesanan · s.d. <?= tgl($t['sale_end'], false) ?>
                    <?php endif; ?>
                  </div>
                </div>
                <div class="text-end">
                  <div class="price mb-2"><?= rupiah($t['price']) ?></div>
                  <div class="qty">
                    <button type="button" data-step="-1" <?= $open ? '' : 'disabled' ?> aria-label="Kurangi">−</button>
                    <input type="number" name="q[<?= $t['id'] ?>]" value="0" min="0" max="<?= $open ? min((int) $t['max_per_order'], $t['available']) : 0 ?>" <?= $open ? '' : 'disabled' ?> aria-label="Jumlah <?= esc($t['ticket_name']) ?>">
                    <button type="button" data-step="1" <?= $open ? '' : 'disabled' ?> aria-label="Tambah">+</button>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="order-box mt-4">
            <div class="small-caps" style="color:var(--peach)">Ringkasan</div>
            <div class="row-x mt-2"><span>Jumlah tiket</span><span data-sum-qty>0</span></div>
            <div class="row-x"><span>Subtotal</span><span data-sum-sub>-</span></div>
            <div class="row-x"><span>Biaya admin</span><span data-sum-fee>Rp0</span></div>
            <div class="total"><span>Total</span><b data-sum-total>Rp0</b></div>
            <button class="btn btn-peach w-100 mt-3" data-checkout-btn disabled <?= $canBuy ? '' : 'hidden' ?>>Lanjut ke checkout <i class="bi bi-arrow-right"></i></button>
            <?php if (! $canBuy): ?><div class="mt-3 small" style="color:var(--sky)">Penjualan untuk acara ini sudah ditutup.</div><?php endif; ?>
            <?php if (! auth_user()): ?><div class="mt-2 small" style="color:var(--sky)"><i class="bi bi-info-circle"></i> Kamu akan diminta masuk/daftar dulu.</div><?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </div>

  <?php if ($related): ?>
    <div class="section pb-0">
      <div class="section-title"><div><h2>Acara serupa</h2></div></div>
      <div class="row g-4"><?php foreach ($related as $e): ?><div class="col-md-4"><?= view('partials/event_card', ['e' => $e]) ?></div><?php endforeach; ?></div>
    </div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
