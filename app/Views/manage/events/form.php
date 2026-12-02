<?= $this->extend('layouts/manage') ?>
<?= $this->section('content') ?>
<?php $e = $event ?? []; $v = static fn ($k, $d = '') => old($k, $e[$k] ?? $d); ?>
<?= view('manage/_head', ['crumb' => '<a href="' . manage_url('events') . '">Acara</a> / ' . ($event ? 'Ubah' : 'Baru'), 'heading' => $event ? 'Ubah acara' : 'Tambah <span class="squiggle">acara</span>']) ?>
<form method="post" action="<?= $event ? manage_url('events/' . $e['id']) : manage_url('events') ?>" enctype="multipart/form-data" class="row g-4">
  <?= csrf_field() ?>
  <?php if ($event): ?><input type="hidden" name="_method" value="PUT"><?php endif; ?>
  <div class="col-lg-8">
    <div class="card-x mb-4"><div class="card-head"><h5>Informasi acara</h5></div><div class="card-body">
      <div class="mb-3"><label class="form-label">Nama acara</label><input class="form-control" name="event_name" value="<?= esc($v('event_name')) ?>" required></div>
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label">Kategori acara</label><select class="form-select" name="category_id" required><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= (string) $v('category_id') === (string) $c['id'] ? 'selected' : '' ?>><?= esc($c['category_name']) ?></option><?php endforeach; ?></select></div>
        <?php if ($isAdmin): ?><div class="col-md-6"><label class="form-label">Penyelenggara</label><select class="form-select" name="organizer_id"><?php foreach ($organizers as $o): ?><option value="<?= $o['id'] ?>" <?= (string) $v('organizer_id', auth_user('id')) === (string) $o['id'] ? 'selected' : '' ?>><?= esc($o['name']) ?> (<?= role_label($o['role_name']) ?>)</option><?php endforeach; ?></select></div><?php endif; ?>
      </div>
      <div class="mb-0"><label class="form-label">Deskripsi</label><textarea class="form-control" name="description" rows="7" required><?= esc($v('description')) ?></textarea><div class="form-text">Minimal 20 karakter. Baris baru dipertahankan.</div></div>
    </div></div>
    <div class="card-x"><div class="card-head"><h5>Jadwal & lokasi</h5></div><div class="card-body">
      <div class="row g-3 mb-3">
        <div class="col-md-4"><label class="form-label">Tanggal</label><input class="form-control" type="date" name="event_date" value="<?= esc($v('event_date')) ?>" required></div>
        <div class="col-md-4"><label class="form-label">Mulai</label><input class="form-control" type="time" name="start_time" value="<?= esc(substr((string) $v('start_time'), 0, 5)) ?>" required></div>
        <div class="col-md-4"><label class="form-label">Selesai</label><input class="form-control" type="time" name="end_time" value="<?= esc(substr((string) $v('end_time'), 0, 5)) ?>" required></div>
      </div>
      <div class="row g-3 mb-3">
        <div class="col-md-8"><label class="form-label">Venue</label><input class="form-control" name="venue" value="<?= esc($v('venue')) ?>" required></div>
        <div class="col-md-4"><label class="form-label">Kota</label><input class="form-control" name="city" value="<?= esc($v('city')) ?>" required></div>
      </div>
      <label class="form-label">Alamat lengkap</label><input class="form-control" name="address" value="<?= esc($v('address')) ?>" required>
    </div></div>
  </div>
  <div class="col-lg-4">
    <div class="card-x mb-4"><div class="card-head"><h5>Poster</h5></div><div class="card-body">
      <img data-poster-preview src="<?= poster_url($e['poster'] ?? null) ?>" class="w-100 rounded-4 mb-3" style="aspect-ratio:4/3;object-fit:cover" alt="">
      <input class="form-control" type="file" name="poster" accept="image/jpeg,image/png,image/webp" data-poster-input>
      <div class="form-text">JPG/PNG/WEBP, maks 2 MB. Nama file diacak otomatis.</div>
    </div></div>
    <div class="panel-sky p-3 small mb-3"><i class="bi bi-info-circle text-blue"></i> Acara baru tersimpan sebagai <b>draft</b>. Tambahkan kategori tiket lalu <?= $isAdmin ? 'tayangkan' : 'ajukan publikasi ke admin' ?>.</div>
    <div class="d-grid gap-2"><button class="btn btn-primary btn-lg"><?= $event ? 'Simpan perubahan' : 'Simpan acara' ?></button><a href="<?= $event ? manage_url('events/' . $e['id']) : manage_url('events') ?>" class="btn btn-ghost">Batal</a></div>
  </div>
</form>
<?= $this->endSection() ?>
