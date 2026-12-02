<?php $d = static fn ($k, $def = '') => $t[$k] ?? $def; $start = $t ? date('Y-m-d\TH:i', strtotime($t['sale_start'])) : date('Y-m-d\TH:i'); $end = $t ? date('Y-m-d\TH:i', strtotime($t['sale_end'])) : date('Y-m-d\T23:59', strtotime($event['event_date'] . ' -1 day')); ?>
<form method="post" action="<?= $action ?>" class="row g-2 align-items-end"><?= csrf_field() ?>
  <?php if ($t): ?><input type="hidden" name="_method" value="PUT"><?php endif; ?>
  <div class="col-md-3"><label class="form-label">Nama</label><input class="form-control form-control-sm" name="ticket_name" value="<?= esc($d('ticket_name')) ?>" placeholder="Early Bird / Regular / VIP" required></div>
  <div class="col-md-2"><label class="form-label">Harga (Rp)</label><input class="form-control form-control-sm" type="number" min="0" step="500" name="price" value="<?= esc((string) (int) $d('price', 0)) ?>" required></div>
  <div class="col-md-2"><label class="form-label">Kuota</label><input class="form-control form-control-sm" type="number" min="1" name="quota" value="<?= esc((string) $d('quota', 100)) ?>" required></div>
  <div class="col-md-2"><label class="form-label">Maks/pesanan</label><input class="form-control form-control-sm" type="number" min="1" max="20" name="max_per_order" value="<?= esc((string) $d('max_per_order', 5)) ?>" required></div>
  <div class="col-md-3"><label class="form-label">Status</label><select class="form-select form-select-sm" name="status"><option value="active">Aktif</option><option value="inactive" <?= $d('status') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option></select></div>
  <div class="col-md-3"><label class="form-label">Mulai dijual</label><input class="form-control form-control-sm" type="datetime-local" name="sale_start" value="<?= $start ?>" required></div>
  <div class="col-md-3"><label class="form-label">Selesai dijual</label><input class="form-control form-control-sm" type="datetime-local" name="sale_end" value="<?= $end ?>" required></div>
  <div class="col-md-4"><label class="form-label">Keterangan</label><input class="form-control form-control-sm" name="description" value="<?= esc($d('description')) ?>" placeholder="Fasilitas / benefit"></div>
  <div class="col-md-2 d-grid"><button class="btn btn-primary btn-sm"><?= $t ? 'Simpan' : 'Tambah' ?></button></div>
</form>
