<?php /** Kartu coverflow untuk sebuah acara. $e = data acara, $href = tujuan, $extra = html tambahan (opsional) */ ?>
<a class="cf-card" href="<?= $href ?? site_url('events/' . $e['slug']) ?>">
  <img class="bg" src="<?= poster_url($e['poster']) ?>" alt="" draggable="false">
  <div class="cf-top">
    <span class="cf-glass"><i class="bi bi-<?= esc($e['category_icon'] ?? 'stars') ?>"></i> <?= esc($e['category_name'] ?? 'Acara') ?></span>
    <span class="cf-play"><i class="bi bi-arrow-up-right"></i></span>
  </div>
  <span class="cf-center-icon"><i class="bi bi-<?= $icon ?? 'ticket-perforated' ?>"></i></span>
  <div class="cf-body">
    <span class="cf-glass"><i class="bi bi-calendar3"></i> <?= tgl($e['event_date']) ?></span>
    <h3><?= esc($e['event_name']) ?></h3>
    <div class="cf-meta"><i class="bi bi-geo-alt"></i> <?= esc($e['venue']) ?>, <?= esc($e['city']) ?></div>
    <?= $extra ?? '<div class="cf-meta mt-1">Mulai <b class="text-ink">' . ($e['min_price'] === null ? 'Belum ada' : rupiah($e['min_price'])) . '</b></div>' ?>
  </div>
</a>
