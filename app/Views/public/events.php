<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="container">
  <div class="page-head">
    <div class="crumb"><a href="<?= site_url('/') ?>">Beranda</a> / Jelajahi</div>
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3">
      <h1>Jelajahi <span class="squiggle">acara</span></h1>
      <span class="text-muted small"><?= $pager->getTotal() ?> acara ditemukan</span>
    </div>
  </div>

  <form method="get" class="card-x p-3 mb-3">
    <div class="row g-2 align-items-center">
      <div class="col-lg-4"><div class="input-icon"><i class="bi bi-search"></i><input class="form-control" name="q" value="<?= esc($filters['q']) ?>" placeholder="Cari nama acara, venue, kota"></div></div>
      <div class="col-6 col-lg-2"><select class="form-select" name="city"><option value="">Semua kota</option><?php foreach ($cities as $c): ?><option <?= $filters['city'] === $c ? 'selected' : '' ?>><?= esc($c) ?></option><?php endforeach; ?></select></div>
      <div class="col-6 col-lg-2"><select class="form-select" name="when">
        <option value="">Kapan saja</option><option value="week" <?= $filters['when'] === 'week' ? 'selected' : '' ?>>7 hari ke depan</option><option value="month" <?= $filters['when'] === 'month' ? 'selected' : '' ?>>30 hari ke depan</option></select></div>
      <div class="col-6 col-lg-2"><select class="form-select" name="sort">
        <option value="date">Tanggal terdekat</option><option value="popular" <?= $filters['sort'] === 'popular' ? 'selected' : '' ?>>Terpopuler</option><option value="cheap" <?= $filters['sort'] === 'cheap' ? 'selected' : '' ?>>Harga termurah</option></select></div>
      <input type="hidden" name="category" value="<?= esc($filters['category']) ?>">
      <div class="col-6 col-lg-2 d-grid"><button class="btn btn-primary">Terapkan</button></div>
    </div>
  </form>

  <div class="d-flex flex-wrap gap-2 mb-4">
    <?php $qs = static fn ($cat) => site_url('events') . '?' . http_build_query(array_filter(array_merge($filters, ['category' => $cat]))); ?>
    <a class="chip <?= $filters['category'] === '' ? 'active' : '' ?>" href="<?= $qs('') ?>">Semua</a>
    <?php foreach ($categories as $c): ?>
      <a class="chip <?= $filters['category'] === $c['slug'] ? 'active' : '' ?>" href="<?= $qs($c['slug']) ?>"><i class="bi bi-<?= esc($c['icon']) ?>"></i> <?= esc($c['category_name']) ?></a>
    <?php endforeach; ?>
  </div>

  <?php if (! $events): ?>
    <div class="card-x empty"><img src="<?= base_url('assets/img/empty-bookings.svg') ?>" width="180" alt=""><h5>Belum ada acara yang cocok</h5><p>Coba ubah kata kunci atau filter. Acara baru ditambahkan setiap minggu.</p><a class="btn btn-ghost" href="<?= site_url('events') ?>">Reset filter</a></div>
  <?php else: ?>
    <div class="row g-4">
      <?php foreach ($events as $e): ?><div class="col-sm-6 col-lg-4"><?= view('partials/event_card', ['e' => $e]) ?></div><?php endforeach; ?>
    </div>
    <div class="d-flex justify-content-center mt-4"><?= $pager->links('default', 'default_full') ?></div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
