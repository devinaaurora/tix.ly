<?php $ts = strtotime($e['event_date']); $bln = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']; ?>
<a href="<?= site_url('events/' . $e['slug']) ?>" class="ev-card">
  <div class="poster">
    <img src="<?= poster_url($e['poster']) ?>" alt="Poster <?= esc($e['event_name']) ?>" loading="lazy">
    <div class="date-tag"><b><?= date('j', $ts) ?></b><small><?= $bln[(int) date('n', $ts)] ?></small></div>
    <span class="cat-tag"><?= esc($e['category_name']) ?></span>
  </div>
  <div class="body">
    <h3><?= esc($e['event_name']) ?></h3>
    <div class="meta">
      <span><i class="bi bi-clock"></i> <?= tgl($e['event_date']) ?> · <?= jam($e['start_time']) ?></span>
      <span><i class="bi bi-geo-alt"></i> <?= esc($e['venue']) ?>, <?= esc($e['city']) ?></span>
    </div>
  </div>
  <div class="stub">
    <div class="price">
      <small>Mulai dari</small>
      <?php if ((int) $e['available_qty'] <= 0 && $e['min_price'] !== null): ?>
        <b class="text-muted">Habis terjual</b>
      <?php else: ?>
        <b><?= $e['min_price'] === null ? 'Belum ada' : rupiah($e['min_price']) ?></b>
      <?php endif; ?>
    </div>
    <span class="go"><i class="bi bi-arrow-up-right"></i></span>
  </div>
</a>
