<footer class="footer">
  <div class="container py-5 position-relative">
    <span class="bubble b-md d2" style="right:4%;top:-30px"></span>
    <div class="row g-4">
      <div class="col-lg-4">
        <?= view('partials/brand') ?>
        <p class="small mt-3 mb-3" style="max-width:22rem"><?= esc(app_setting('tagline')) ?> Tersedia untuk seminar, konser, festival, sampai acara komunitas di berbagai kota.</p>
        <div class="d-flex gap-2"><span class="stamp stamp-peach">Paperless</span><span class="stamp stamp-blue">QR Check-in</span></div>
      </div>
      <div class="col-6 col-lg-2"><h6>Jelajahi</h6><ul class="list-unstyled small d-grid gap-2">
        <li><a href="<?= site_url('events') ?>">Semua acara</a></li>
        <li><a href="<?= site_url('events?when=week') ?>">Minggu ini</a></li>
        <li><a href="<?= site_url('events?sort=popular') ?>">Terpopuler</a></li></ul></div>
      <div class="col-6 col-lg-2"><h6>Akun</h6><ul class="list-unstyled small d-grid gap-2">
        <li><a href="<?= site_url('customer/tickets') ?>">Tiket saya</a></li>
        <li><a href="<?= site_url('customer/bookings') ?>">Riwayat pesanan</a></li>
        <li><a href="<?= site_url('about') ?>">Cara kerja</a></li></ul></div>
      <div class="col-lg-4"><h6>Bantuan</h6>
        <p class="small mb-1"><i class="bi bi-envelope me-2 text-pink"></i><?= esc(app_setting('support_email')) ?></p>
        <p class="small mb-0"><i class="bi bi-shield-check me-2 text-pink"></i>Pembayaran via VA, QRIS, e-wallet & transfer bank diverifikasi otomatis.</p>
      </div>
    </div>
    <hr class="my-4">
    <div class="d-flex flex-wrap justify-content-between small gap-2"><span>© <?= date('Y') ?> <?= esc(app_setting('app_name')) ?> · CodeIgniter 4</span><span>Latihan Web Framework oleh Devina Balqis Aurora (5025241034)</span></div>
  </div>
</footer>
