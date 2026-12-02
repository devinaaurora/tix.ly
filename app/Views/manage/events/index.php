<?= $this->extend('layouts/manage') ?>
<?= $this->section('content') ?>
<?= view('manage/_head', ['heading' => 'Acara & <span class="squiggle">tiket</span>', 'sub' => 'Kelola acara, kategori tiket, kuota, dan publikasi.',
  'actions' => '<a href="' . manage_url('events/new') . '" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah acara</a>']) ?>
<div class="d-flex flex-wrap gap-2 mb-3 align-items-center">
  <a class="chip <?= $status === '' ? 'active' : '' ?>" href="<?= manage_url('events') ?>">Semua <span class="count"><?= array_sum($counts) ?></span></a>
  <?php foreach (['published' => 'Tayang', 'pending' => 'Menunggu', 'draft' => 'Draft', 'archived' => 'Arsip'] as $k => $v): ?>
    <a class="chip <?= $status === $k ? 'active' : '' ?>" href="<?= manage_url('events?status=' . $k) ?>"><?= $v ?> <span class="count"><?= $counts[$k] ?></span></a>
  <?php endforeach; ?>
</div>
<div class="card-x"><div class="table-responsive"><table class="table table-x js-table" data-order='[[2,"desc"]]'>
  <thead><tr><th>Acara</th><th>Kategori</th><th>Tanggal</th><th>Venue</th><th>Terjual</th><th>Status</th><th></th></tr></thead>
  <tbody><?php foreach ($events as $e): $quota = (int) $e['sold_total'] + (int) $e['available_qty']; ?>
    <tr>
      <td><div class="d-flex gap-2 align-items-center"><img src="<?= poster_url($e['poster']) ?>" class="thumb" alt=""><div><a class="fw-semibold text-ink" href="<?= manage_url('events/' . $e['id']) ?>"><?= esc($e['event_name']) ?></a><?php if ($e['is_featured']): ?> <i class="bi bi-star-fill text-peach small" title="Unggulan"></i><?php endif; ?><?php if ($isAdmin): ?><div class="small text-muted"><?= esc($e['organizer_name']) ?></div><?php endif; ?></div></div></td>
      <td class="small"><?= esc($e['category_name']) ?></td>
      <td data-order="<?= $e['event_date'] ?>" class="small text-nowrap"><?= tgl($e['event_date'], false) ?><br><span class="text-muted"><?= jam($e['start_time']) ?></span></td>
      <td class="small"><?= esc($e['venue']) ?><br><span class="text-muted"><?= esc($e['city']) ?></span></td>
      <td style="min-width:120px"><span class="small fw-semibold"><?= (int) $e['sold_total'] ?></span><span class="small text-muted"> / <?= $quota ?></span><div class="progress-x mt-1"><span style="width:<?= $quota ? round($e['sold_total'] / $quota * 100) : 0 ?>%"></span></div></td>
      <td><?= status_badge($e['status']) ?></td>
      <td class="text-end text-nowrap"><a class="btn btn-ghost btn-sm" href="<?= manage_url('events/' . $e['id']) ?>">Kelola</a> <a class="btn btn-soft btn-sm" href="<?= manage_url('events/' . $e['id'] . '/edit') ?>" title="Ubah"><i class="bi bi-pencil"></i></a></td>
    </tr>
  <?php endforeach; ?></tbody>
</table></div></div>
<?= $this->endSection() ?>
