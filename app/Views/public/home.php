<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $f = $featured[0] ?? ($upcoming[0] ?? null); ?>
<section class="hero hero-center">
  <div class="container position-relative">
    <?= view('partials/stickers', ['set' => 'hero']) ?>
    <span class="bubble b-md d-none d-lg-block" style="left:20%;top:150px"></span>
    <span class="bubble b-sm d3 d-none d-lg-block" style="right:30%;top:320px"></span>
    <div class="text-center mx-auto" style="max-width:860px">
      <h1><span class="l1">Amankan kursimu</span><br>sebelum keduluan.</h1>
      <div class="hero-cats"><span class="sparkle peach"></span> Seminar · Konser · Festival · Komunitas <span class="sparkle"></span></div>
      <p class="lead mx-auto mb-4">Tiket acara yang kamu incar bisa dibayar langsung dari HP. QR-nya masuk ke akunmu dan tinggal ditunjukkan di pintu masuk, tanpa antre di loket.</p>
      <form class="hero-search mx-auto" action="<?= site_url('events') ?>" method="get">
        <div class="input-icon flex-grow-1"><i class="bi bi-search"></i><input class="form-control" name="q" placeholder="Cari nama acara atau venue"></div>
        <span class="divider d-none d-sm-block"></span>
        <select class="form-select d-none d-sm-block" name="city" style="max-width:150px">
          <option value="">Semua kota</option>
          <?php foreach ($cities as $c): ?><option><?= esc($c) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-peach">Cari</button>
      </form>
      <div class="hero-stats justify-content-center">
        <div><b><?= count($upcoming) ?>+</b><span>acara tayang</span></div>
        <div><b><?= count($categories) ?></b><span>kategori</span></div>
        <div><b>≤ 1 mnt</b><span>e-ticket terbit</span></div>
      </div>
    </div>
  </div>
</section>

<section class="position-relative pb-4">
  <div class="container">
    <div class="cflow" data-cflow data-autoplay="0" style="--cf-w:330px;--cf-h:500px">
      <div class="cflow-stage">
        <?php foreach ($upcoming as $e): ?><?= view('partials/cf_event', ['e' => $e]) ?><?php endforeach; ?>
      </div>
      <div class="cflow-nav">
        <button class="arrow" type="button" data-prev aria-label="Sebelumnya"><i class="bi bi-chevron-left"></i></button>
        <div class="cflow-dots"></div>
        <button class="arrow" type="button" data-next aria-label="Berikutnya"><i class="bi bi-chevron-right"></i></button>
      </div>
    </div>
    <div class="text-center mt-4">
      <a href="<?= site_url('events') ?>" class="btn btn-ghost px-4">Lihat Semua</a>
      <div class="mt-2"><a href="#kategori" class="scroll-down" aria-label="Gulir ke kategori"><i class="bi bi-chevron-down"></i></a></div>
    </div>
  </div>
  <?= view('partials/forest') ?>
</section>

<div class="band mt-5" aria-hidden="true"><div class="track">
  <?php for ($i = 0; $i < 2; $i++): ?><span>Cari acara</span><span>Pilih tiket</span><span>Checkout</span><span>Bayar</span><span>Terverifikasi</span><span>E-ticket QR siap dipakai</span><?php endfor; ?>
</div></div>

<section class="section" id="kategori">
  <div class="container">
    <div class="section-title"><div><h2>Mau datang ke acara <span class="text-pink">apa?</span></h2><p>Jelajahi berdasarkan kategori.</p></div></div>
    <div class="row g-3">
      <?php foreach ($categories as $i => $c): ?>
        <div class="col-6 col-md-4 col-lg">
          <a class="cat-tile" href="<?= site_url('events?category=' . $c['slug']) ?>">
            <span class="blob blob-<?= $i % 5 ?>"><i class="bi bi-<?= esc($c['icon']) ?>"></i></span>
            <span><b><?= esc($c['category_name']) ?></b><small><?= (int) $c['total'] ?> acara</small></span>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if (count($featured) > 1 || $f): $ff = $featured[1] ?? $f; ?>
<section class="pb-2">
  <div class="container">
    <div class="feature">
      <div class="poster"><img src="<?= poster_url($ff['poster']) ?>" alt=""></div>
      <div class="info d-flex flex-column justify-content-center">
        <span class="bubble b-lg" style="right:-40px;top:-40px"></span>
        <span class="stamp stamp-ink align-self-start mb-3">✦ Sorotan</span>
        <h3><?= esc($ff['event_name']) ?></h3>
        <p class="meta mb-1"><i class="bi bi-calendar3 me-2"></i><?= tgl($ff['event_date']) ?> · <?= jam($ff['start_time']) ?> sampai <?= jam($ff['end_time']) ?> WIB</p>
        <p class="meta"><i class="bi bi-geo-alt me-2"></i><?= esc($ff['venue']) ?>, <?= esc($ff['city']) ?></p>
        <p class="text-muted mb-4"><?= esc(character_limiter(strip_tags($ff['description']), 150, '…')) ?></p>
        <div class="d-flex align-items-center gap-3">
          <a href="<?= site_url('events/' . $ff['slug']) ?>" class="btn btn-orb">Pesan tiket <span class="orb-ic"><i class="bi bi-chevron-right"></i></span></a>
          <span class="text-muted">mulai <b class="text-ink"><?= rupiah($ff['min_price']) ?></b></span>
        </div>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <div class="section-title">
      <div><h2>Lagi ramai <span class="text-pink">dipesan</span></h2><p>Acara dengan penjualan tiket tertinggi.</p></div>
      <a href="<?= site_url('events?sort=popular') ?>" class="btn btn-ghost btn-sm">Lihat semua <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-4">
      <?php foreach ($popular as $e): ?><div class="col-sm-6 col-lg-3"><?= view('partials/event_card', ['e' => $e]) ?></div><?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section pt-0">
  <div class="container">
    <div class="section-title">
      <div><h2>Baru <span class="text-pink">ditambahkan</span></h2><p>Segar dari penyelenggara.</p></div>
      <a href="<?= site_url('events') ?>" class="btn btn-ghost btn-sm">Jelajahi acara <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-4">
      <?php foreach ($latest as $e): ?><div class="col-sm-6 col-lg-4"><?= view('partials/event_card', ['e' => $e]) ?></div><?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section pt-0">
  <div class="container">
    <div class="panel-sky p-4 p-lg-5 position-relative overflow-hidden">
      <span class="bubble b-lg" style="right:8%;top:-50px"></span><span class="bubble b-sm d2" style="right:30%;bottom:20px"></span>
      <div class="row align-items-center g-4 position-relative">
        <div class="col-lg-7">
          <span class="small-caps">Untuk penyelenggara</span>
          <h2 class="mt-2">Kelola acaramu dari satu dashboard.</h2>
          <p class="text-muted mb-0">Penyelenggara bisa mengatur kategori tiket dan kuota sendiri, lalu memantau penjualan serta kehadiran peserta langsung dari dashboard.</p>
        </div>
        <div class="col-lg-5 text-lg-end">
          <a href="<?= site_url('about') ?>" class="btn btn-orb btn-lg">Lihat cara kerjanya <span class="orb-ic"><i class="bi bi-chevron-right"></i></span></a>
        </div>
      </div>
    </div>
  </div>
</section>
<?= $this->endSection() ?>
