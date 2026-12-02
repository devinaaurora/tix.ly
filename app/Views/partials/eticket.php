<?php $state = $t['status']; ?>
<div class="eticket <?= $state ?>">
  <div class="main">
    <div class="d-flex justify-content-between align-items-start gap-2">
      <span class="small-caps"><img src="<?= base_url('assets/img/logo-mark.svg') ?>" width="24" alt=""> E-Ticket · <?= esc($t['ticket_name']) ?></span>
      <?= status_badge($state) ?>
    </div>
    <h3><?= esc($t['event_name']) ?></h3>
    <div class="grid">
      <div><label>Peserta</label><span><?= esc($t['attendee_name']) ?></span></div>
      <div><label>Tanggal</label><span><?= tgl($t['event_date']) ?></span></div>
      <div><label>Waktu</label><span><?= jam($t['start_time']) ?> sampai <?= jam($t['end_time']) ?> WIB</span></div>
      <div><label>Lokasi</label><span><?= esc($t['venue']) ?></span></div>
      <div><label>No. Tiket</label><span class="mono"><?= esc($t['ticket_code']) ?></span></div>
      <div><label>No. Booking</label><span class="mono"><?= esc($t['booking_code']) ?></span></div>
    </div>
    <?php if ($state === 'used'): ?><span class="stamp stamp-ink void">Check-in <?= date('H:i', strtotime($t['used_at'])) ?></span><?php endif; ?>
    <?php if ($state === 'cancelled'): ?><span class="stamp stamp-danger void">Dibatalkan</span><?php endif; ?>
  </div>
  <div class="side">
    <div class="qr"><?= $t['qr'] ?></div>
    <div class="small text-muted mt-2 text-center">Tunjukkan QR ke petugas</div>
  </div>
</div>
