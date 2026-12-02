<?= $this->extend('layouts/manage') ?>
<?= $this->section('content') ?>
<?= view('manage/_head', ['heading' => 'Log audit', 'sub' => 'Aktivitas penting pengguna & riwayat notifikasi payment gateway.']) ?>
<div class="d-flex gap-2 mb-3"><a class="chip <?= $tab === 'activity' ? 'active' : '' ?>" href="<?= manage_url('logs') ?>">Aktivitas pengguna</a><a class="chip <?= $tab === 'payment' ? 'active' : '' ?>" href="<?= manage_url('logs?tab=payment') ?>">Callback pembayaran</a></div>
<div class="card-x"><div class="table-responsive">
<?php if ($tab === 'activity'): ?>
  <table class="table table-x js-table" data-page-length="15" data-order='[[0,"desc"]]'><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Keterangan</th><th>IP</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr><td class="small text-nowrap" data-order="<?= $r['id'] ?>"><?= tgl($r['created_at'], false, true) ?></td><td><?= esc($r['name'] ?? 'Sistem') ?><div class="small text-muted"><?= role_label($r['role_name'] ?? '') ?></div></td><td><span class="mono small"><?= esc($r['activity']) ?></span></td><td class="small"><?= esc($r['description']) ?></td><td class="mono small"><?= esc($r['ip_address']) ?></td></tr><?php endforeach; ?>
  </tbody></table>
<?php else: ?>
  <table class="table table-x js-table" data-page-length="15" data-order='[[0,"desc"]]'><thead><tr><th>Waktu</th><th>Event ID</th><th>Referensi</th><th>Signature</th><th>Hasil</th><th>Payload</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr><td class="small text-nowrap" data-order="<?= $r['id'] ?>"><?= tgl($r['processed_at'], false, true) ?></td><td class="mono small"><?= esc($r['gateway_event_id']) ?></td><td class="mono small"><?= esc($r['payment_reference'] ?? '-') ?></td><td><?= $r['signature_valid'] ? '<span class="stamp stamp-blue">Valid</span>' : '<span class="stamp stamp-danger">Invalid</span>' ?></td><td class="small" style="min-width:240px"><?= esc($r['result']) ?></td><td style="max-width:200px"><code class="small d-block text-truncate" style="font-size:.7rem"><?= esc($r['payload']) ?></code></td></tr><?php endforeach; ?>
  </tbody></table>
<?php endif; ?>
</div></div>
<?= $this->endSection() ?>
