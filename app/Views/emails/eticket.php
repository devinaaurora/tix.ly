<!doctype html>
<html><body style="margin:0;background:#FAF7FA;font-family:Arial,sans-serif;color:#40222E">
<table width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px">
<table width="560" cellpadding="0" cellspacing="0" style="background:#fff;border:1px solid #E8DDE6;border-radius:16px;overflow:hidden">
  <tr><td style="background:#231D2A;color:#EFEAF1;padding:18px 24px;font-size:20px;font-weight:bold">tix.ly <span style="font-size:12px;color:#625A80;font-weight:normal">· E-ticket kamu sudah terbit</span></td></tr>
  <tr><td style="padding:22px 24px">
    <p style="margin:0 0 10px">Halo <b><?= esc($booking['customer_name']) ?></b>,</p>
    <p style="margin:0 0 16px">Pembayaran pesanan <b><?= esc($booking['booking_code']) ?></b> sudah terverifikasi. Berikut e-ticket untuk <b><?= esc($booking['event_name']) ?></b> pada <?= tgl($booking['event_date']) ?>, <?= jam($booking['start_time']) ?> WIB di <?= esc($booking['venue']) ?>.</p>
    <?php foreach ($tickets as $t): ?>
      <table width="100%" style="border:1px dashed #D8C8D4;border-radius:12px;margin-bottom:12px"><tr>
        <td style="padding:12px"><div style="font-size:11px;color:#806A7D;text-transform:uppercase;letter-spacing:1px"><?= esc($t['ticket_name']) ?></div><div style="font-weight:bold;font-size:15px"><?= esc($t['attendee_name']) ?></div><div style="font-family:monospace;color:#8C2F4F"><?= esc($t['ticket_code']) ?></div></td>
        <td width="120" align="center" style="background:#F4EEF3;padding:8px"><img src="<?= $t['qr'] ?>" width="110" height="110" alt="QR"></td>
      </tr></table>
    <?php endforeach; ?>
    <p style="font-size:12px;color:#806A7D;margin:16px 0 0">Tunjukkan QR Code kepada petugas saat masuk. Satu QR hanya berlaku untuk satu kali check-in.</p>
  </td></tr>
</table></td></tr></table></body></html>
