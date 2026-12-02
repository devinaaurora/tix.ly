<?= $this->extend('layouts/manage') ?>
<?= $this->section('content') ?>
<?php $e = $event; $quota = array_sum(array_column($tickets, 'quota')); $sold = array_sum(array_column($tickets, 'sold_qty')); $res = array_sum(array_column($tickets, 'reserved_qty'));
$statusBtn = static function ($action, $label, $cls, $confirm = null) use ($e) {
  return '<form method="post" action="' . manage_url('events/' . $e['id'] . '/status') . '"' . ($confirm ? ' data-confirm="' . esc($confirm, 'attr') . '"' : '') . '>' . csrf_field() . '<input type="hidden" name="action" value="' . $action . '"><button class="btn ' . $cls . '">' . $label . '</button></form>';
};
$actions = '';
if ($e['status'] === 'draft') $actions .= $statusBtn('submit', $isAdmin || ! $approval ? '<i class="bi bi-broadcast"></i> Tayangkan' : '<i class="bi bi-send"></i> Ajukan publikasi', 'btn-primary');
if ($isAdmin && $e['status'] === 'pending') $actions .= $statusBtn('publish', '<i class="bi bi-check2"></i> Setujui', 'btn-primary') . $statusBtn('reject', 'Kembalikan', 'btn-ghost');
if ($e['status'] === 'published') $actions .= $statusBtn('unpublish', 'Turunkan', 'btn-ghost');
if ($isAdmin) $actions .= $statusBtn('feature', $e['is_featured'] ? '<i class="bi bi-star-fill"></i> Unggulan' : '<i class="bi bi-star"></i> Jadikan unggulan', 'btn-soft');
$actions .= '<a href="' . site_url('events/' . $e['slug']) . '" target="_blank" class="btn btn-ghost"><i class="bi bi-eye"></i> Pratinjau</a>';
$actions .= '<a href="' . manage_url('events/' . $e['id'] . '/edit') . '" class="btn btn-ghost"><i class="bi bi-pencil"></i> Ubah</a>';
?>
<?= view('manage/_head', ['crumb' => '<a href="' . manage_url('events') . '">Acara</a> / Detail', 'heading' => esc($e['event_name']) . ' ' . status_badge($e['status']), 'actions' => $actions]) ?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-x overflow-hidden mb-4">
      <img src="<?= poster_url($e['poster']) ?>" style="width:100%;aspect-ratio:4/3;object-fit:cover" alt="">
      <div class="card-body">
        <div class="kv"><span>Kategori</span><span><?= esc($e['category_name']) ?></span></div>
        <div class="kv"><span>Tanggal</span><span><?= tgl($e['event_date']) ?></span></div>
        <div class="kv"><span>Waktu</span><span><?= jam($e['start_time']) ?> sampai <?= jam($e['end_time']) ?></span></div>
        <div class="kv"><span>Venue</span><span><?= esc($e['venue']) ?>, <?= esc($e['city']) ?></span></div>
        <div class="kv"><span>Penyelenggara</span><span><?= esc($e['organizer_name']) ?></span></div>
        <div class="kv"><span>Slug</span><span class="mono small"><?= esc($e['slug']) ?></span></div>
        <hr class="perf">
        <form method="post" action="<?= manage_url('events/' . $e['id']) ?>" data-confirm="Hapus acara ini? Jika sudah ada transaksi, acara akan diarsipkan."><?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><button class="btn btn-danger-soft btn-sm w-100"><i class="bi bi-trash"></i> Hapus / arsipkan</button></form>
        <?php if ($e['status'] !== 'archived'): ?><div class="mt-2"><?= str_replace('btn ', 'btn w-100 btn-sm ', $statusBtn('archive', '<i class="bi bi-archive"></i> Arsipkan', 'btn-ghost', 'Arsipkan acara ini?')) ?></div><?php endif; ?>
      </div>
    </div>
    <div class="card-x">
      <div class="card-head"><h6><i class="bi bi-person-badge text-blue me-1"></i> Ticket Officer</h6></div>
      <div class="card-body">
        <?php if (! $officers): ?><p class="small text-muted">Belum ada petugas ditugaskan.</p><?php endif; ?>
        <?php foreach ($officers as $o): ?>
          <div class="d-flex align-items-center gap-2 mb-2"><span class="avatar" style="width:30px;height:30px;font-size:.7rem"><?= initials($o['name']) ?></span><span class="flex-grow-1 small"><b class="d-block"><?= esc($o['name']) ?></b><span class="text-muted"><?= esc($o['email']) ?></span></span>
            <form method="post" action="<?= manage_url('events/' . $e['id'] . '/officers/' . $o['officer_id']) ?>"><?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><button class="btn btn-sm btn-ghost" title="Cabut"><i class="bi bi-x"></i></button></form></div>
        <?php endforeach; ?>
        <?php if ($allOfficers): ?>
          <form method="post" action="<?= manage_url('events/' . $e['id'] . '/officers') ?>" class="d-flex gap-2 mt-3"><?= csrf_field() ?>
            <select class="form-select form-select-sm" name="officer_id"><?php foreach ($allOfficers as $o): ?><option value="<?= $o['id'] ?>"><?= esc($o['name']) ?></option><?php endforeach; ?></select>
            <button class="btn btn-soft btn-sm">Tugaskan</button></form>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="row g-3 mb-4">
      <div class="col-4"><div class="stat"><div class="label">Kuota</div><div class="value"><?= $quota ?></div></div></div>
      <div class="col-4"><div class="stat"><div class="label">Terjual</div><div class="value"><?= $sold ?></div><div class="progress-x mt-1"><span style="width:<?= $quota ? round($sold / $quota * 100) : 0 ?>%"></span></div></div></div>
      <div class="col-4"><div class="stat"><div class="label">Direservasi · Tersedia</div><div class="value"><?= $res ?> · <?= max(0, $quota - $sold - $res) ?></div></div></div>
    </div>

    <div class="card-x mb-4">
      <div class="card-head"><h5>Kategori tiket</h5><button class="btn btn-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#newTicket"><i class="bi bi-plus-lg"></i> Tambah kategori</button></div>
      <div class="collapse <?= ! $tickets || session('errors') ? 'show' : '' ?>" id="newTicket"><div class="card-body" style="background:var(--paper);border-bottom:1px solid var(--line)">
        <?= view('manage/events/_ticket_form', ['action' => manage_url('events/' . $e['id'] . '/tickets'), 't' => null, 'event' => $e]) ?>
      </div></div>
      <div class="table-responsive"><table class="table table-x">
        <thead><tr><th>Tiket</th><th class="text-end">Harga</th><th>Kuota · Terjual · Reservasi</th><th>Periode jual</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php if (! $tickets): ?><tr><td colspan="6" class="text-center text-muted py-4">Belum ada kategori tiket.</td></tr><?php endif; ?>
          <?php foreach ($tickets as $t): ?>
          <tr>
            <td><b><?= esc($t['ticket_name']) ?></b><div class="small text-muted">maks <?= $t['max_per_order'] ?>/pesanan</div></td>
            <td class="text-end fw-semibold"><?= rupiah($t['price']) ?></td>
            <td style="min-width:170px"><span class="small"><?= $t['quota'] ?> · <b><?= $t['sold_qty'] ?></b> · <?= $t['reserved_qty'] ?></span><div class="progress-x mt-1"><span style="width:<?= $t['quota'] ? round($t['sold_qty'] / $t['quota'] * 100) : 0 ?>%"></span></div><span class="small text-muted">sisa <?= $t['available'] ?></span></td>
            <td class="small text-nowrap"><?= date('d/m/y H:i', strtotime($t['sale_start'])) ?><br><span class="text-muted">s.d. <?= date('d/m/y H:i', strtotime($t['sale_end'])) ?></span></td>
            <td><?= status_badge($t['state']) ?></td>
            <td class="text-end text-nowrap">
              <button class="btn btn-soft btn-sm" data-bs-toggle="collapse" data-bs-target="#edit<?= $t['id'] ?>"><i class="bi bi-pencil"></i></button>
              <form class="d-inline" method="post" action="<?= manage_url('tickets/' . $t['id']) ?>" data-confirm="Hapus kategori tiket ini?"><?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><button class="btn btn-ghost btn-sm"><i class="bi bi-trash"></i></button></form>
            </td>
          </tr>
          <tr class="collapse" id="edit<?= $t['id'] ?>"><td colspan="6" style="background:var(--paper)"><?= view('manage/events/_ticket_form', ['action' => manage_url('tickets/' . $t['id']), 't' => $t, 'event' => $e]) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>

    <div class="card-x">
      <div class="card-head"><h5>Pemesanan terbaru</h5><a class="small fw-semibold" href="<?= manage_url('bookings?event=' . $e['id']) ?>">Semua →</a></div>
      <div class="table-responsive"><table class="table table-x"><thead><tr><th>Booking</th><th>Pemesan</th><th class="text-end">Total</th><th>Status</th></tr></thead><tbody>
        <?php if (! $bookings): ?><tr><td colspan="4" class="text-center text-muted py-4">Belum ada pemesanan.</td></tr><?php endif; ?>
        <?php foreach ($bookings as $b): ?><tr><td><a class="mono small" href="<?= manage_url('bookings/' . $b['booking_code']) ?>"><?= esc($b['booking_code']) ?></a></td><td><?= esc($b['customer_name']) ?></td><td class="text-end"><?= rupiah($b['total_amount'], false) ?></td><td><?= status_badge($b['status']) ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
