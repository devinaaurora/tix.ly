<?= $this->extend('layouts/manage') ?>
<?= $this->section('content') ?>
<?= view('manage/_head', ['heading' => 'Kategori acara', 'sub' => 'Dipakai untuk pengelompokan & filter di halaman pelanggan.']) ?>
<div class="row g-4">
  <div class="col-lg-8"><div class="card-x"><div class="table-responsive"><table class="table table-x">
    <thead><tr><th>Ikon</th><th>Kategori</th><th>Deskripsi</th><th>Acara</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $i => $c): ?>
      <tr><td><span class="cat-tile p-0 border-0 bg-transparent"><span class="blob blob-<?= $i % 5 ?>" style="width:40px;height:40px;font-size:1rem"><i class="bi bi-<?= esc($c['icon']) ?>"></i></span></span></td>
        <td><b><?= esc($c['category_name']) ?></b><div class="small text-muted mono"><?= esc($c['slug']) ?></div></td><td class="small"><?= esc($c['description']) ?></td><td><?= $c['total'] ?></td>
        <td class="text-end text-nowrap"><button class="btn btn-soft btn-sm" data-bs-toggle="collapse" data-bs-target="#c<?= $c['id'] ?>"><i class="bi bi-pencil"></i></button>
          <form class="d-inline" method="post" action="<?= manage_url('categories/' . $c['id']) ?>" data-confirm="Hapus kategori?"><?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><button class="btn btn-ghost btn-sm"><i class="bi bi-trash"></i></button></form></td></tr>
      <tr class="collapse" id="c<?= $c['id'] ?>"><td colspan="5" style="background:var(--paper)">
        <form method="post" action="<?= manage_url('categories/' . $c['id']) ?>" class="row g-2"><?= csrf_field() ?><input type="hidden" name="_method" value="PUT">
          <div class="col-md-4"><input class="form-control form-control-sm" name="category_name" value="<?= esc($c['category_name']) ?>"></div><div class="col-md-2"><input class="form-control form-control-sm" name="icon" value="<?= esc($c['icon']) ?>"></div>
          <div class="col-md-4"><input class="form-control form-control-sm" name="description" value="<?= esc($c['description']) ?>"></div><div class="col-md-2 d-grid"><button class="btn btn-primary btn-sm">Simpan</button></div></form></td></tr>
    <?php endforeach; ?></tbody></table></div></div></div>
  <div class="col-lg-4"><form class="card-x" method="post" action="<?= manage_url('categories') ?>"><?= csrf_field() ?>
    <div class="card-head"><h5>Kategori baru</h5></div><div class="card-body">
      <div class="mb-3"><label class="form-label">Nama</label><input class="form-control" name="category_name" required></div>
      <div class="mb-3"><label class="form-label">Ikon <span class="text-muted fw-normal">(Bootstrap Icons)</span></label><input class="form-control" name="icon" placeholder="mic, music-note-beamed, …"></div>
      <div class="mb-3"><label class="form-label">Deskripsi</label><input class="form-control" name="description"></div>
      <button class="btn btn-primary w-100">Tambah</button></div></form></div>
</div>
<?= $this->endSection() ?>
