<?= $this->extend('layouts/manage') ?>
<?= $this->section('content') ?>
<?php $s = $stats; $pct = $s['participants'] ? round($s['present'] / $s['participants'] * 100) : 0; $soldPct = $s['quota'] ? round($s['sold'] / $s['quota'] * 100) : 0; ?>
<?= view('manage/_head', [
  'center'  => true,
  'heading' => 'Halo, ' . esc(explode(' ', auth_user('name'))[0]) . ' <span class="sparkle peach"></span>',
  'sub'     => $isAdmin ? 'Ini ringkasan acara dan transaksi di tix.ly hari ini.' : 'Ini ringkasan acara yang kamu kelola hari ini.',
  'actions' => '<a href="' . manage_url('events/new') . '" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Acara baru</a><a href="' . manage_url('reports') . '" class="btn btn-ghost"><i class="bi bi-download"></i> Laporan</a>',
]) ?>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3"><div class="stat accent"><div class="label">Pendapatan (lunas)</div><div class="value"><?= rupiah($s['revenue'], false) ?></div><div class="foot"><?= $s['paid_count'] ?> transaksi berhasil</div><span class="ic" style="background:rgba(244,186,163,.2);color:var(--peach)"><i class="bi bi-cash-stack"></i></span></div></div>
  <div class="col-6 col-xl-3"><div class="stat"><div class="label">Tiket terjual</div><div class="value"><?= number_format($s['sold'], 0, ',', '.') ?></div>
    <div class="progress-x mt-2"><span style="width:<?= $soldPct ?>%"></span></div><div class="foot"><?= $soldPct ?>% dari <?= number_format($s['quota'], 0, ',', '.') ?> kuota · sisa <?= number_format($s['available'], 0, ',', '.') ?></div><span class="ic" style="background:var(--sky-soft);color:var(--blue-deep)"><i class="bi bi-ticket-perforated"></i></span></div></div>
  <div class="col-6 col-xl-3"><div class="stat"><div class="label">Acara</div><div class="value"><?= $s['total_events'] ?></div><div class="foot"><?= $s['pending'] ?> pesanan menunggu bayar</div><span class="ic" style="background:var(--cream);color:#9B7B3E"><i class="bi bi-calendar-event"></i></span></div></div>
  <div class="col-6 col-xl-3"><div class="stat"><div class="label">Kehadiran (check-in)</div><div class="value"><?= $s['present'] ?><span class="fs-6 text-muted"> / <?= $s['participants'] ?></span></div>
    <div class="progress-x peach mt-2"><span style="width:<?= $pct ?>%"></span></div><div class="foot"><?= $pct ?>% peserta sudah hadir</div><span class="ic" style="background:var(--peach-soft);color:var(--peach-deep)"><i class="bi bi-person-check"></i></span></div></div>
</div>

<?php if ($slides): ?>
<section class="cflow-bare mb-4 position-relative">
  <span class="bubble b-md" style="left:6%;bottom:40px"></span><span class="bubble b-sm d2" style="right:14%;top:30px"></span>
  <div class="cflow-head"><span class="small-caps">Sorotan acara</span><p class="small text-muted mb-0 mt-1">Geser kartunya untuk melihat acara lain.</p></div>
  <div>
    <div class="cflow" data-cflow style="--cf-w:270px;--cf-h:420px">
      <div class="cflow-stage">
        <?php foreach ($slides as $e): $q = (int) $e['sold_total'] + (int) $e['available_qty']; $pp = $q ? round($e['sold_total'] / $q * 100) : 0; ?>
          <?= view('partials/cf_event', ['e' => $e, 'href' => manage_url('events/' . $e['id']), 'icon' => 'bar-chart-line',
            'extra' => '<div class="cf-stats"><span class="cf-glass">' . (int) $e['sold_total'] . ' / ' . $q . ' terjual</span>' . status_badge($e['status']) . '</div><div class="progress-x mt-2"><span style="width:' . $pp . '%"></span></div>']) ?>
        <?php endforeach; ?>
      </div>
      <div class="cflow-nav">
        <button class="arrow" type="button" data-prev aria-label="Sebelumnya"><i class="bi bi-chevron-left"></i></button>
        <div class="cflow-dots"></div>
        <button class="arrow" type="button" data-next aria-label="Berikutnya"><i class="bi bi-chevron-right"></i></button>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($pendingApproval): ?>
  <div class="panel-peach p-3 mb-4">
    <div class="d-flex align-items-center gap-2 mb-2"><i class="bi bi-hourglass-split text-peach"></i><b><?= count($pendingApproval) ?> acara menunggu persetujuan</b></div>
    <?php foreach ($pendingApproval as $e): ?>
      <div class="d-flex flex-wrap align-items-center gap-3 bg-white rounded-4 p-2 mt-2">
        <img src="<?= poster_url($e['poster']) ?>" class="thumb" alt="">
        <div class="flex-grow-1"><b><?= esc($e['event_name']) ?></b><div class="small text-muted"><?= esc($e['organizer_name']) ?> · <?= tgl($e['event_date']) ?></div></div>
        <a href="<?= manage_url('events/' . $e['id']) ?>" class="btn btn-ghost btn-sm">Tinjau</a>
        <form method="post" action="<?= manage_url('events/' . $e['id'] . '/status') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="publish"><button class="btn btn-primary btn-sm">Setujui & tayangkan</button></form>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card-x h-100">
      <div class="card-head"><h5>Grafik penjualan · 14 hari</h5><span class="small text-muted">pendapatan & jumlah transaksi lunas</span></div>
      <div class="card-body"><canvas id="salesChart" height="120"></canvas></div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card-x h-100">
      <div class="card-head"><h5>Metode pembayaran</h5></div>
      <div class="card-body"><canvas id="methodChart" height="190"></canvas></div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="card-x h-100">
      <div class="card-head"><h5>Transaksi terbaru</h5><a href="<?= manage_url('bookings') ?>" class="small fw-semibold">Semua →</a></div>
      <div class="table-responsive"><table class="table table-x">
        <thead><tr><th>Booking</th><th>Pemesan</th><th>Acara</th><th class="text-end">Total</th><th>Status</th></tr></thead>
        <tbody><?php foreach ($s['recent'] as $r): ?>
          <tr><td><a class="mono small" href="<?= manage_url('bookings/' . $r['booking_code']) ?>"><?= esc($r['booking_code']) ?></a><div class="small text-muted"><?= tgl($r['created_at'], false, true) ?></div></td><td><?= esc($r['customer_name']) ?></td><td class="small"><?= esc(character_limiter($r['event_name'], 26, '…')) ?></td><td class="text-end fw-semibold"><?= rupiah($r['total_amount'], false) ?></td><td><?= status_badge($r['status']) ?></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card-x h-100">
      <div class="card-head"><h5>Acara populer</h5></div>
      <div class="card-body">
        <?php foreach ($s['popular'] as $i => $p): $pp = $p['quota'] ? round($p['sold'] / $p['quota'] * 100) : 0; ?>
          <div class="d-flex gap-3 align-items-center <?= $i ? 'mt-3' : '' ?>">
            <span class="display fs-4 text-peach" style="width:26px"><?= $i + 1 ?></span>
            <img src="<?= poster_url($p['poster']) ?>" class="thumb" alt="">
            <div class="flex-grow-1"><a class="fw-semibold text-ink small d-block" href="<?= manage_url('events/' . $p['id']) ?>"><?= esc(character_limiter($p['event_name'], 32, '…')) ?></a>
              <div class="progress-x mt-1"><span style="width:<?= $pp ?>%"></span></div><div class="small text-muted mt-1"><?= $p['sold'] ?> / <?= $p['quota'] ?> terjual</div></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php if ($myEvents): ?>
  <h4 class="mt-5 mb-3">Acaramu</h4>
  <div class="row g-3"><?php foreach ($myEvents as $e): ?>
    <div class="col-md-6 col-lg-4"><a href="<?= manage_url('events/' . $e['id']) ?>" class="card-x p-3 d-flex gap-3 align-items-center text-ink h-100"><img src="<?= poster_url($e['poster']) ?>" class="thumb" alt=""><div class="flex-grow-1"><b class="small d-block"><?= esc($e['event_name']) ?></b><span class="small text-muted"><?= tgl($e['event_date'], false) ?> · <?= (int) $e['sold_total'] ?> terjual</span></div><?= status_badge($e['status']) ?></a></div>
  <?php endforeach; ?></div>
<?php endif; ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/chartjs/chart.umd.js') ?>"></script>
<script>
const LIGHT = document.documentElement.dataset.theme === 'light';
Chart.defaults.font.family = 'Jakarta, sans-serif'; Chart.defaults.animation.duration = 450; Chart.defaults.color = LIGHT ? '#5B3A47' : '#A693A3'; Chart.defaults.borderColor = 'rgba(156,131,150,.15)';
const c = <?= json_encode($s['chart']) ?>;
new Chart(document.getElementById('salesChart'), {
  data: { labels: c.labels, datasets: [
    { type: 'bar', label: 'Pendapatan', data: c.revenue, backgroundColor: LIGHT ? '#F2D3E1' : 'rgba(192,138,165,.75)', borderColor: LIGHT ? '#40222E' : 'transparent', borderWidth: LIGHT ? 1.5 : 0, hoverBackgroundColor: '#C08AA5', borderRadius: 10, yAxisID: 'y' },
    { type: 'line', label: 'Transaksi', data: c.count, borderColor: LIGHT ? '#474771' : '#C0D6ED', backgroundColor: LIGHT ? '#474771' : '#C0D6ED', tension: .35, pointRadius: 3, yAxisID: 'y1' } ] },
  options: { plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } }, tooltip: { callbacks: { label: (x) => x.dataset.yAxisID === 'y' ? ' ' + TIXLY.rupiah(x.raw) : ' ' + x.raw + ' transaksi' } } },
    scales: { y: { beginAtZero: true, grid: { color: 'rgba(156,131,150,.15)' }, ticks: { callback: (v) => v >= 1e6 ? (v / 1e6) + ' jt' : (v / 1e3) + ' rb' } }, y1: { position: 'right', beginAtZero: true, grid: { display: false }, ticks: { precision: 0 } }, x: { grid: { display: false } } } }
});
const m = <?= json_encode($s['by_method']) ?>;
const names = { virtual_account: 'Virtual Account', qris: 'QRIS', ewallet: 'E-Wallet', bank_transfer: 'Transfer Bank', manual: 'Manual/Gratis' };
new Chart(document.getElementById('methodChart'), { type: 'doughnut',
  data: { labels: m.map(x => names[x.payment_method]), datasets: [{ data: m.map(x => x.n), backgroundColor: LIGHT ? ['#F2D3E1', '#C0D6ED', '#ECE7F3', '#8C2F4F', '#FFF6CF'] : ['#C08AA5', '#625A80', '#C0D6ED', '#8C2F4F', '#FEFAE0'], borderColor: LIGHT ? '#40222E' : '#2E2337', borderWidth: LIGHT ? 1.5 : 3 }] },
  options: { cutout: '62%', plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } } } });
</script>
<?= $this->endSection() ?>
