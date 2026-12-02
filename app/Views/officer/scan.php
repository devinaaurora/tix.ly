<?= $this->extend('layouts/main') ?>
<?php $this->setVar('bare', true) ?>
<?= $this->section('content') ?>
<div class="container">
  <div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-3">
    <div><span class="small-caps">Ticket Officer · <?= esc(auth_user('name')) ?></span><h1 class="mt-1">Pindai <span class="squiggle">tiket</span></h1></div>
    <?php if ($events): ?>
    <form method="get" class="d-flex gap-2 align-items-center"><label class="small text-muted text-nowrap">Acara</label>
      <select name="event" class="form-select" onchange="this.form.submit()" style="min-width:280px">
        <?php foreach ($events as $e): ?><option value="<?= $e['id'] ?>" <?= $event && $event['id'] == $e['id'] ? 'selected' : '' ?>><?= esc($e['event_name']) ?>, <?= tgl($e['event_date'], false) ?></option><?php endforeach; ?>
      </select></form>
    <?php endif; ?>
  </div>

  <?php if (! $event): ?>
    <div class="card-x empty"><img src="<?= base_url('assets/img/locked.svg') ?>" alt=""><h5>Belum ada acara yang ditugaskan</h5><p>Minta admin atau organizer menugaskan akunmu ke sebuah acara agar bisa memvalidasi tiket.</p></div>
  <?php else: ?>
  <div class="row g-4">
    <div class="col-lg-7">
      <div class="scan-stage mb-3">
        <div id="reader"></div>
        <div id="scanIdle" class="text-center position-absolute p-4"><img src="<?= base_url('assets/img/scanner-idle.svg') ?>" width="200" alt=""><p class="mt-3 mb-3" style="color:var(--sky)">Arahkan kamera ke QR Code pada e-ticket peserta.</p><button class="btn btn-peach" id="startCam"><i class="bi bi-camera-video"></i> Aktifkan kamera</button></div>
        <div class="scan-frame"></div><div class="scan-line" id="scanLine" hidden></div>
      </div>
      <form id="manualForm" class="card-x p-3 d-flex gap-2 align-items-center">
        <i class="bi bi-keyboard fs-5 text-muted ms-1"></i>
        <input class="form-control mono" id="manualToken" placeholder="Tempel token / isi QR (TIXLY:…)" autocomplete="off">
        <button class="btn btn-primary text-nowrap">Validasi</button>
      </form>
    </div>
    <div class="col-lg-5">
      <div id="result" class="result-card idle mb-3 d-flex flex-column justify-content-center text-center">
        <i class="bi bi-upc-scan fs-1 mb-2"></i><div>Hasil validasi tampil di sini.</div>
      </div>
      <div class="stat mb-3" style="height:auto">
        <div class="label"><?= esc($event['event_name']) ?></div>
        <div class="value"><span id="present"><?= $stats['present'] ?></span> <span class="fs-5 text-muted">/ <span id="total"><?= $stats['total'] ?></span> hadir</span></div>
        <div class="progress-x mt-2"><span id="bar" style="width:<?= $stats['total'] ? round($stats['present'] / $stats['total'] * 100) : 0 ?>%"></span></div>
      </div>
      <div class="card-x"><div class="card-head"><h6>Check-in terakhir</h6><a href="<?= site_url('officer/history') ?>" class="small">Riwayat</a></div>
        <div class="card-body py-2" id="recent">
          <?php if (! $recent): ?><p class="small text-muted my-2">Belum ada pemindaian.</p><?php endif; ?>
          <?php foreach ($recent as $r): ?>
            <div class="d-flex justify-content-between align-items-center py-2" style="border-bottom:1px dashed var(--line)"><span class="small"><b class="d-block"><?= esc($r['attendee_name']) ?></b><span class="mono text-muted"><?= esc($r['ticket_code']) ?></span> · <?= date('H:i:s', strtotime($r['checkin_time'])) ?></span><?= status_badge($r['status']) ?></div>
          <?php endforeach; ?>
        </div></div>
    </div>
  </div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<?php if ($event): ?>
<script src="<?= base_url('assets/vendor/html5-qrcode/html5-qrcode.min.js') ?>"></script>
<script>
(() => {
  const EVENT_ID = <?= (int) $event['id'] ?>;
  const VALIDATE_URL = '<?= site_url('officer/scan/validate') ?>';
  const box = document.getElementById('result');
  let busy = false, lastToken = '', lastAt = 0;

  async function validate(token) {
    if (busy) return; const now = Date.now();
    if (token === lastToken && now - lastAt < 3000) return; // cegah double-scan beruntun
    busy = true; lastToken = token; lastAt = now;
    const csrf = TIXLY.csrf();
    const body = new URLSearchParams({ token, event_id: EVENT_ID });
    try {
      const res = await fetch(VALIDATE_URL, { method: 'POST', headers: { [csrf.header]: csrf.hash, 'X-Requested-With': 'XMLHttpRequest' }, body });
      const d = await res.json(); TIXLY.setCsrf(d.csrf); render(d);
    } catch (e) { render({ ok: false, message: 'Koneksi gagal, coba lagi.' }); }
    busy = false;
  }
  function render(d) {
    const t = d.ticket;
    box.className = 'result-card mb-3 ' + (d.ok ? 'ok' : 'err');
    box.innerHTML = `<div class="d-flex align-items-center gap-2 mb-2"><i class="bi ${d.ok ? 'bi-check-circle-fill text-success' : 'bi-x-octagon-fill text-danger'} fs-3"></i><span class="stamp ${d.ok ? 'stamp-blue' : 'stamp-danger'}">${d.ok ? 'Valid' : 'Ditolak'}</span></div>
      <div class="big mb-1">${t ? escapeHtml(t.name) : (d.ok ? '' : 'Tiket tidak valid')}</div>
      <div class="mb-2">${escapeHtml(d.message)}</div>
      ${t ? `<div class="small"><span class="mono">${t.code}</span> · ${escapeHtml(t.category)}<br>Booking <span class="mono">${t.booking}</span></div>` : ''}`;
    if (d.stats) {
      document.getElementById('present').textContent = d.stats.present;
      document.getElementById('total').textContent = d.stats.total;
      document.getElementById('bar').style.width = (d.stats.total ? Math.round(d.stats.present / d.stats.total * 100) : 0) + '%';
    }
    if (t) {
      const row = document.createElement('div');
      row.className = 'd-flex justify-content-between align-items-center py-2'; row.style.borderBottom = '1px dashed var(--line)';
      row.innerHTML = `<span class="small"><b class="d-block">${escapeHtml(t.name)}</b><span class="mono text-muted">${t.code}</span> · ${new Date().toLocaleTimeString('id-ID')}</span><span class="stamp ${d.ok ? 'stamp-blue' : 'stamp-danger'}">${d.ok ? 'Berhasil' : 'Ditolak'}</span>`;
      const list = document.getElementById('recent'); list.querySelector('p')?.remove(); list.prepend(row);
    }
    if (navigator.vibrate) navigator.vibrate(d.ok ? 80 : [60, 40, 60]);
  }
  const escapeHtml = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  document.getElementById('manualForm').addEventListener('submit', (e) => { e.preventDefault(); const v = document.getElementById('manualToken').value.trim(); if (v) validate(v); });
  document.getElementById('startCam').addEventListener('click', async () => {
    const scanner = new Html5Qrcode('reader');
    try {
      await scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: 240 }, (text) => validate(text));
      document.getElementById('scanIdle').hidden = true; document.getElementById('scanLine').hidden = false;
    } catch (err) { render({ ok: false, message: 'Kamera tidak dapat diakses: ' + err + '. Gunakan input manual.' }); }
  });
})();
</script>
<?php endif; ?>
<?= $this->endSection() ?>
