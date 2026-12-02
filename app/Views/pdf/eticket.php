<!doctype html>
<html><head><meta charset="utf-8">
<style>
  @page { margin: 28px 30px; }
  body { font-family: "DejaVu Sans", sans-serif; color: #40222E; font-size: 11px; }
  .ticket { border: 1.5px solid #40222E; border-radius: 14px; margin-bottom: 22px; page-break-inside: avoid; overflow: hidden; }
  .band { height: 8px; }
  .band td { height: 8px; padding: 0; }
  table { border-collapse: collapse; width: 100%; }
  .main { padding: 16px 18px; vertical-align: top; }
  .side { width: 190px; background: #F4EEF3; border-left: 2px dashed #C9B7C5; text-align: center; vertical-align: middle; padding: 14px; }
  .caps { font-size: 8px; letter-spacing: 1.5px; text-transform: uppercase; color: #806A7D; font-weight: bold; }
  h2 { font-family: "DejaVu Serif", serif; font-size: 19px; margin: 6px 0 12px; }
  .grid td { padding: 4px 8px 6px 0; vertical-align: top; width: 33%; }
  .grid b { display: block; font-size: 11px; }
  .mono { font-family: "DejaVu Sans Mono", monospace; }
  .stamp { display: inline-block; border: 1.5px solid #8C2F4F; color: #8C2F4F; background: #F4E4EC; padding: 3px 7px; border-radius: 5px; font-size: 8px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; }
  .stamp.used { border-color: #40222E; color: #40222E; background: #F4EEF3; }
  .stamp.cancelled { border-color: #8C2F4F; color: #8C2F4F; background: #F7E3EA; }
  .note { font-size: 9px; color: #806A7D; margin-top: 10px; }
  .head { margin-bottom: 14px; }
  .brand { font-family: "DejaVu Serif", serif; font-size: 16px; font-weight: bold; }
</style></head>
<body>
<table class="head"><tr><td><span class="brand">tix.ly</span> <span class="caps">· e-ticket</span></td><td style="text-align:right" class="caps">Dicetak <?= date('d/m/Y H:i') ?> WIB</td></tr></table>
<?php foreach ($tickets as $t): ?>
<div class="ticket">
  <table class="band"><tr><td style="background:#C08AA5"></td><td style="background:#625A80"></td><td style="background:#8C2F4F"></td></tr></table>
  <table><tr>
    <td class="main">
      <table><tr><td><span class="caps">E-ticket · <?= esc($t['ticket_name']) ?></span></td><td style="text-align:right"><span class="stamp <?= $t['status'] ?>"><?= ['valid' => 'Valid', 'used' => 'Terpakai', 'cancelled' => 'Dibatalkan'][$t['status']] ?></span></td></tr></table>
      <h2><?= esc($t['event_name']) ?></h2>
      <table class="grid">
        <tr><td><span class="caps">Peserta</span><b><?= esc($t['attendee_name']) ?></b></td><td><span class="caps">Tanggal</span><b><?= tgl($t['event_date']) ?></b></td><td><span class="caps">Waktu</span><b><?= jam($t['start_time']) ?> sampai <?= jam($t['end_time']) ?> WIB</b></td></tr>
        <tr><td colspan="2"><span class="caps">Lokasi</span><b><?= esc($t['venue']) ?>, <?= esc($t['address']) ?>, <?= esc($t['city']) ?></b></td><td><span class="caps">Kategori</span><b><?= esc($t['ticket_name']) ?></b></td></tr>
        <tr><td><span class="caps">No. Tiket</span><b class="mono"><?= esc($t['ticket_code']) ?></b></td><td><span class="caps">No. Booking</span><b class="mono"><?= esc($t['booking_code']) ?></b></td><td><span class="caps">Status validasi</span><b><?= $t['status'] === 'used' ? 'Check-in ' . date('d/m H:i', strtotime($t['used_at'])) : ($t['status'] === 'valid' ? 'Belum digunakan' : 'Dibatalkan') ?></b></td></tr>
      </table>
      <div class="note">Satu tiket berlaku untuk satu peserta dan satu kali check-in. Jangan bagikan QR Code ini.</div>
    </td>
    <td class="side">
      <img src="<?= $t['qr'] ?>" style="width:150px;height:150px">
      <div class="caps" style="margin-top:6px">Pindai saat masuk</div>
    </td>
  </tr></table>
</div>
<?php endforeach; ?>
</body></html>
