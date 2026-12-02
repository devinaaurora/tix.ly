<?= $this->extend('layouts/manage') ?>
<?= $this->section('content') ?>
<?= view('manage/_head', ['heading' => 'Pengaturan', 'sub' => 'Konfigurasi aplikasi yang berlaku untuk seluruh transaksi baru.']) ?>
<div class="row g-4"><div class="col-lg-7">
<form class="card-x" method="post" action="<?= manage_url('settings') ?>"><?= csrf_field() ?>
  <div class="card-head"><h5>Umum</h5></div><div class="card-body">
    <div class="row g-3 mb-3"><div class="col-md-5"><label class="form-label">Nama aplikasi</label><input class="form-control" name="app_name" value="<?= esc($s['app_name']) ?>"></div><div class="col-md-7"><label class="form-label">Email bantuan</label><input class="form-control" name="support_email" value="<?= esc($s['support_email']) ?>"></div></div>
    <label class="form-label">Tagline</label><input class="form-control" name="tagline" value="<?= esc($s['tagline']) ?>">
  </div>
  <div class="card-head border-top"><h5>Transaksi</h5></div><div class="card-body">
    <div class="row g-3 mb-3">
      <div class="col-md-6"><label class="form-label">Biaya admin per pesanan (Rp)</label><input class="form-control" type="number" min="0" name="admin_fee" value="<?= (int) $s['admin_fee'] ?>"></div>
      <div class="col-md-6"><label class="form-label">Batas waktu pembayaran (menit)</label><input class="form-control" type="number" min="1" name="expiry_minutes" value="<?= (int) $s['expiry_minutes'] ?>"></div>
    </div>
    <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="ap" name="require_approval" value="1" <?= $s['require_approval'] ? 'checked' : '' ?>><label class="form-check-label" for="ap">Acara dari organizer wajib disetujui admin sebelum tayang</label></div>
  </div>
  <div class="card-body pt-0"><button class="btn btn-primary">Simpan pengaturan</button></div>
</form></div>
<div class="col-lg-5"><div class="panel-sky p-4 small">
  <h6><i class="bi bi-gear"></i> Konfigurasi di <code>.env</code></h6>
  <div class="kv"><span>Server key gateway</span><span class="mono">payment.serverKey</span></div>
  <div class="kv"><span>Mode simulator</span><span class="mono"><?= esc(env('payment.simulatorTransport', 'internal')) ?></span></div>
  <div class="kv"><span>SMTP email</span><span><?= env('email.SMTPHost') ? 'aktif' : 'outbox (lokal)' ?></span></div>
  <div class="kv"><span>Environment</span><span class="mono"><?= ENVIRONMENT ?></span></div>
  <p class="mt-3 mb-0 text-muted">Rahasia (server key, password DB) disimpan di <code>.env</code> yang tidak masuk version control.</p>
</div></div></div>
<?= $this->endSection() ?>
