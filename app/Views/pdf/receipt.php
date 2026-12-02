<!doctype html>
<html><head><meta charset="utf-8">
<style>
  @page { margin: 26px; }
  body { font-family: "DejaVu Sans", sans-serif; color: #40222E; font-size: 10.5px; }
  table { border-collapse: collapse; width: 100%; }
  .brand { font-family: "DejaVu Serif", serif; font-size: 18px; font-weight: bold; }
  .caps { font-size: 8px; letter-spacing: 1.5px; text-transform: uppercase; color: #806A7D; font-weight: bold; }
  .box { border: 1px solid #E8DDE6; border-radius: 10px; padding: 12px; margin-top: 12px; }
  .items td, .items th { padding: 6px 4px; border-bottom: 1px dashed #D8C8D4; text-align: left; }
  .items th { font-size: 8px; letter-spacing: 1px; text-transform: uppercase; color: #806A7D; }
  .r { text-align: right !important; }
  .total td { font-size: 13px; font-weight: bold; border-bottom: 0; padding-top: 10px; }
  .lunas { border: 2px solid #8C2F4F; color: #8C2F4F; font-weight: bold; padding: 4px 10px; border-radius: 6px; font-size: 12px; letter-spacing: 2px; }
  .mono { font-family: "DejaVu Sans Mono", monospace; }
</style></head><body>
<table><tr><td><div class="brand">tix.ly</div><div class="caps">Bukti transaksi</div></td><td class="r"><span class="lunas"><?= $booking['status'] === 'refunded' ? 'REFUND' : 'LUNAS' ?></span></td></tr></table>
<div class="box"><table>
  <tr><td><span class="caps">No. Booking</span><br><b class="mono"><?= esc($booking['booking_code']) ?></b></td><td><span class="caps">Referensi bayar</span><br><b class="mono"><?= esc($payment['payment_reference'] ?? '-') ?></b></td></tr>
  <tr><td style="padding-top:8px"><span class="caps">Pemesan</span><br><b><?= esc($booking['customer_name']) ?></b><br><?= esc($booking['customer_email']) ?></td>
      <td style="padding-top:8px"><span class="caps">Metode · Dibayar</span><br><b><?= $payment ? \App\Models\PaymentModel::METHODS[$payment['payment_method']] . ' ' . strtoupper((string) $payment['payment_channel']) : '-' ?></b><br><?= tgl($booking['paid_at'], true, true) ?> WIB</td></tr>
</table></div>
<div class="box">
  <span class="caps">Acara</span><br><b style="font-size:12px"><?= esc($booking['event_name']) ?></b><br><?= tgl($booking['event_date']) ?> · <?= jam($booking['start_time']) ?> WIB · <?= esc($booking['venue']) ?>
  <table class="items" style="margin-top:10px">
    <tr><th>Tiket</th><th class="r">Qty</th><th class="r">Harga</th><th class="r">Subtotal</th></tr>
    <?php foreach ($items as $it): ?><tr><td><?= esc($it['ticket_name']) ?></td><td class="r"><?= $it['quantity'] ?></td><td class="r"><?= rupiah($it['unit_price'], false) ?></td><td class="r"><?= rupiah($it['subtotal'], false) ?></td></tr><?php endforeach; ?>
    <tr><td colspan="3">Biaya admin</td><td class="r"><?= rupiah($booking['admin_fee'], false) ?></td></tr>
    <?php if ((float) $booking['discount'] > 0): ?><tr><td colspan="3">Diskon</td><td class="r">-<?= rupiah($booking['discount'], false) ?></td></tr><?php endif; ?>
    <tr class="total"><td colspan="3">Total dibayar</td><td class="r"><?= rupiah($booking['total_amount'], false) ?></td></tr>
  </table>
</div>
<p class="caps" style="margin-top:14px">Dokumen ini dibuat otomatis oleh sistem dan sah tanpa tanda tangan.</p>
</body></html>
