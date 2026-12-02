<!doctype html>
<html><head><meta charset="utf-8">
<style>
  @page { margin: 26px 28px; }
  body { font-family: "DejaVu Sans", sans-serif; color: #40222E; font-size: 9.5px; }
  table { border-collapse: collapse; width: 100%; }
  h1 { font-family: "DejaVu Serif", serif; font-size: 18px; margin: 0; }
  .caps { font-size: 8px; letter-spacing: 1.5px; text-transform: uppercase; color: #806A7D; font-weight: bold; }
  .data th { background: #8C2F4F; color: #fff; text-align: left; padding: 6px; font-size: 8.5px; }
  .data td { padding: 5px 6px; border-bottom: 1px solid #EEE4EC; }
  .data tr:nth-child(even) td { background: #FAF7FA; }
  .sum td { padding: 4px 0; font-size: 10.5px; }
  .band td { height: 5px; padding: 0; }
</style></head><body>
<table class="band"><tr><td style="background:#C08AA5"></td><td style="background:#625A80"></td><td style="background:#8C2F4F"></td></tr></table>
<table style="margin:12px 0"><tr>
  <td><div class="caps">tix.ly · Laporan</div><h1><?= esc($report['title']) ?></h1></td>
  <td style="text-align:right;font-size:9px">Periode: <b><?= ($filters['from'] || $filters['to']) ? esc(($filters['from'] ?: '…') . ' s.d. ' . ($filters['to'] ?: '…')) : 'Semua periode' ?></b><br>Cakupan: <?= esc($scopeLabel) ?><br>Dicetak: <?= date('d/m/Y H:i') ?> WIB</td>
</tr></table>
<table class="data">
  <tr><th>#</th><?php foreach ($report['columns'] as $c): ?><th><?= esc($c) ?></th><?php endforeach; ?></tr>
  <?php if (! $report['rows']): ?><tr><td colspan="<?= count($report['columns']) + 1 ?>" style="text-align:center;padding:14px">Tidak ada data.</td></tr><?php endif; ?>
  <?php foreach ($report['rows'] as $i => $r): ?><tr><td><?= $i + 1 ?></td><?php foreach ($r as $v): ?><td><?= esc((string) $v) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
</table>
<table class="sum" style="margin-top:12px;width:50%">
  <?php foreach ($report['summary'] as $k => $v): ?><tr><td class="caps" style="width:55%"><?= esc($k) ?></td><td><b><?= esc((string) $v) ?></b></td></tr><?php endforeach; ?>
</table>
</body></html>
