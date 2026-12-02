<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $u = auth_user(); ?>
<div class="container">
  <div class="page-head pb-3">
    <div class="crumb"><a href="<?= site_url('events/' . $event['slug']) ?>"><i class="bi bi-arrow-left"></i> <?= esc($event['event_name']) ?></a></div>
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3"><h1>Checkout</h1><?= view('partials/stepper', ['step' => 3]) ?></div>
  </div>
  <form action="<?= site_url('customer/bookings') ?>" method="post" class="row g-4">
    <?= csrf_field() ?>
    <input type="hidden" name="event_id" value="<?= $event['id'] ?>">
    <?php foreach ($lines as $l): ?><input type="hidden" name="q[<?= $l['ticket']['id'] ?>]" value="<?= $l['qty'] ?>"><?php endforeach; ?>
    <div class="col-lg-7">
      <div class="card-x mb-4">
        <div class="card-head"><h5><i class="bi bi-person-vcard me-2 text-blue"></i>Data pemesan</h5><span class="small text-muted">E-ticket dikirim ke email ini</span></div>
        <div class="card-body">
          <div class="mb-3"><label class="form-label">Nama lengkap</label><div class="input-icon"><i class="bi bi-person"></i><input class="form-control" name="customer_name" value="<?= esc(old('customer_name', $u['name'])) ?>" required></div></div>
          <div class="row g-3">
            <div class="col-md-7"><label class="form-label">Email</label><div class="input-icon"><i class="bi bi-envelope"></i><input class="form-control" type="email" name="customer_email" value="<?= esc(old('customer_email', $u['email'])) ?>" required></div></div>
            <div class="col-md-5"><label class="form-label">No. HP</label><div class="input-icon"><i class="bi bi-telephone"></i><input class="form-control" name="customer_phone" value="<?= esc(old('customer_phone', $u['phone'])) ?>" required></div></div>
          </div>
        </div>
      </div>
      <div class="card-x">
        <div class="card-head"><h5><i class="bi bi-people me-2 text-blue"></i>Data peserta</h5><span class="small text-muted">Kosongkan bila sama dengan pemesan</span></div>
        <div class="card-body">
          <?php $n = 0; foreach ($lines as $l): for ($i = 0; $i < $l['qty']; $i++): $n++; ?>
            <div class="row g-2 align-items-end <?= $n > 1 ? 'mt-2 pt-2 border-top border-dashed' : '' ?>" style="border-color:var(--line)!important">
              <div class="col-12"><span class="small-caps">Peserta <?= $n ?> · <?= esc($l['ticket']['ticket_name']) ?></span></div>
              <div class="col-md-6"><input class="form-control" name="attendees[<?= $l['ticket']['id'] ?>][<?= $i ?>][name]" placeholder="Nama peserta" value="<?= $n === 1 ? esc($u['name']) : '' ?>"></div>
              <div class="col-md-6"><input class="form-control" type="email" name="attendees[<?= $l['ticket']['id'] ?>][<?= $i ?>][email]" placeholder="Email peserta (opsional)"></div>
            </div>
          <?php endfor; endforeach; ?>
        </div>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="sticky-side">
        <div class="card-x mb-3 overflow-hidden">
          <div class="d-flex gap-3 p-3 align-items-center">
            <img src="<?= poster_url($event['poster']) ?>" class="thumb" style="width:72px;height:72px" alt="">
            <div><b class="d-block"><?= esc($event['event_name']) ?></b><span class="small text-muted"><?= tgl($event['event_date']) ?> · <?= jam($event['start_time']) ?> · <?= esc($event['venue']) ?></span></div>
          </div>
        </div>
        <div class="order-box">
          <div class="small-caps" style="color:var(--peach)">Rincian pesanan</div>
          <?php foreach ($lines as $l): ?>
            <div class="row-x mt-2"><span><?= esc($l['ticket']['ticket_name']) ?> × <?= $l['qty'] ?></span><span><?= rupiah($l['price'] * $l['qty']) ?></span></div>
          <?php endforeach; ?>
          <div class="row-x"><span>Biaya admin</span><span><?= rupiah($summary['admin_fee'], false) ?></span></div>
          <?php if ($summary['discount'] > 0): ?><div class="row-x"><span>Diskon</span><span>-<?= rupiah($summary['discount'], false) ?></span></div><?php endif; ?>
          <div class="total"><span>Total pembayaran</span><b><?= rupiah($summary['total_amount']) ?></b></div>
          <div class="form-check mt-3 small" style="color:var(--sky)">
            <input class="form-check-input" type="checkbox" name="agree" value="1" id="agree" required>
            <label class="form-check-label" for="agree">Data sudah benar & saya setuju tiket tidak dapat dipindahtangankan.</label>
          </div>
          <button class="btn btn-peach w-100 mt-3">Buat pesanan <i class="bi bi-arrow-right"></i></button>
          <p class="small mt-2 mb-0" style="color:var(--sky)"><i class="bi bi-hourglass-split"></i> Kuota direservasi <?= (int) app_setting('expiry_minutes') ?> menit setelah pesanan dibuat.</p>
        </div>
      </div>
    </div>
  </form>
</div>
<?= $this->endSection() ?>
