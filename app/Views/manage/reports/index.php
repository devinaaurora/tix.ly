<?= $this->extend('layouts/manage') ?>
<?= $this->section('content') ?>
<?php $qs = http_build_query(['type' => $f['type'], 'from' => $f['from'], 'to' => $f['to'], 'event_id' => $f['event_id'] ?: '']); ?>
<?= view('manage/_head', ['heading' => 'Laporan', 'sub' => 'Pilih jenis laporan, atur periode, lalu unduh PDF atau Excel.',
  'actions' => '<a class="btn btn-ghost" target="_blank" href="' . manage_url('reports/export') . '?' . $qs . '&format=pdf"><i class="bi bi-file-earmark-pdf"></i> PDF</a><a class="btn btn-primary" href="' . manage_url('reports/export') . '?' . $qs . '&format=xlsx"><i class="bi bi-file-earmark-spreadsheet"></i> Excel</a>']) ?>
<div class="d-flex flex-wrap gap-2 mb-3">
  <?php foreach ($types as $k => $v): ?><a class="chip <?= $f['type'] === $k ? 'active' : '' ?>" href="<?= manage_url('reports?' . http_build_query(['type' => $k, 'from' => $f['from'], 'to' => $f['to'], 'event_id' => $f['event_id'] ?: ''])) ?>"><?= $v ?></a><?php endforeach; ?>
</div>
<form class="card-x p-3 mb-4 row g-2 mx-0 align-items-end" method="get">
  <input type="hidden" name="type" value="<?= esc($f['type']) ?>">
  <div class="col-md-3"><label class="form-label">Dari tanggal</label><input class="form-control" type="date" name="from" value="<?= esc($f['from']) ?>"></div>
  <div class="col-md-3"><label class="form-label">Sampai tanggal</label><input class="form-control" type="date" name="to" value="<?= esc($f['to']) ?>"></div>
  <div class="col-md-4"><label class="form-label">Acara</label><select class="form-select" name="event_id"><option value="">Semua acara</option><?php foreach ($events as $id => $n): ?><option value="<?= $id ?>" <?= $f['event_id'] == $id ? 'selected' : '' ?>><?= esc($n) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2 d-grid"><button class="btn btn-primary">Terapkan</button></div>
</form>
<div class="row g-3 mb-3">
  <?php foreach ($report['summary'] as $k => $v): ?><div class="col-md"><div class="stat"><div class="label"><?= esc($k) ?></div><div class="value fs-3"><?= esc((string) $v) ?></div></div></div><?php endforeach; ?>
</div>
<div class="card-x"><div class="card-head"><h5><?= esc($report['title']) ?></h5><span class="small text-muted"><?= count($report['rows']) ?> baris</span></div>
  <div class="table-responsive"><table class="table table-x js-table" data-page-length="10">
    <thead><tr><?php foreach ($report['columns'] as $c): ?><th><?= esc($c) ?></th><?php endforeach; ?></tr></thead>
    <tbody><?php foreach ($report['rows'] as $r): ?><tr><?php foreach ($r as $v): ?><td class="small"><?= esc((string) $v) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
  </table></div></div>
<?= $this->endSection() ?>
