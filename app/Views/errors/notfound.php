<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="container"><div class="empty py-5">
  <img src="<?= base_url('assets/img/not-found.svg') ?>" style="width:280px" alt="">
  <h1 class="mt-2">Tiketnya sobek…</h1>
  <p><?= esc($message && ! str_starts_with($message, "Can't find") && ! str_contains($message, 'Controller') ? $message : 'Halaman yang kamu cari tidak ditemukan.') ?></p>
  <a href="<?= site_url('/') ?>" class="btn btn-primary">Ke beranda</a> <a href="<?= site_url('events') ?>" class="btn btn-ghost">Jelajahi acara</a>
</div></div>
<?= $this->endSection() ?>
