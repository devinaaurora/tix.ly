<?php
/** Stiker dekoratif melayang ala tema terang. $set = 'hero' | 'auth' */
$set = $set ?? 'hero';
$ticket = '<svg viewBox="0 0 120 70"><path d="M12 6h96a8 8 0 0 1 8 8v12a9 9 0 0 0 0 18v12a8 8 0 0 1-8 8H12a8 8 0 0 1-8-8V44a9 9 0 0 0 0-18V14a8 8 0 0 1 8-8z" fill="#F2D3E1" stroke="#40222E" stroke-width="3"/><path d="M84 10v50" stroke="#40222E" stroke-width="2.5" stroke-dasharray="5 5"/><rect x="18" y="22" width="48" height="8" rx="4" fill="#40222E"/><rect x="18" y="38" width="32" height="7" rx="3.5" fill="#8C2F4F"/></svg>';
$note   = '<svg viewBox="0 0 90 80"><path d="M10 8h70a8 8 0 0 1 8 8v34a8 8 0 0 1-8 8H38l-16 16v-16H10a8 8 0 0 1-8-8V16a8 8 0 0 1 8-8z" fill="#C0D6ED" stroke="#40222E" stroke-width="3"/><path d="M52 20v20a7 7 0 1 1-4-6V24l-14 3v17a7 7 0 1 1-4-6V22z" fill="#40222E"/></svg>';
$star   = '<svg viewBox="0 0 60 60"><path d="M30 3c2 15 10 25 27 27-17 2-25 12-27 27-2-15-10-25-27-27 17-2 25-12 27-27z" fill="#FFF6CF" stroke="#40222E" stroke-width="3" stroke-linejoin="round"/></svg>';
$qr     = '<svg viewBox="0 0 70 70"><rect x="3" y="3" width="64" height="64" rx="12" fill="#fff" stroke="#40222E" stroke-width="3"/><g fill="#40222E"><rect x="13" y="13" width="16" height="16" rx="3"/><rect x="41" y="13" width="16" height="16" rx="3"/><rect x="13" y="41" width="16" height="16" rx="3"/><rect x="41" y="41" width="7" height="7"/><rect x="50" y="50" width="7" height="7"/><rect x="34" y="34" width="6" height="6"/></g></svg>';
$heart  = '<svg viewBox="0 0 70 64"><path d="M35 58C12 42 4 32 4 20A15 15 0 0 1 35 13a15 15 0 0 1 31 7c0 12-8 22-31 38z" fill="#8C2F4F" stroke="#40222E" stroke-width="3" stroke-linejoin="round"/><circle cx="22" cy="20" r="5" fill="#F2D3E1"/></svg>';
$items = $set === 'auth'
  ? [[$ticket, 'left:6%;top:16%;width:120px', -12, 0], [$note, 'right:8%;top:12%;width:90px', 8, 2], [$star, 'left:14%;bottom:18%;width:56px', 0, 3], [$qr, 'right:12%;bottom:22%;width:70px', 10, 1], [$heart, 'right:26%;top:8%;width:46px', -10, 2]]
  : [[$ticket, 'left:4%;top:34px;width:130px', -12, 0], [$note, 'right:5%;top:24px;width:96px', 8, 2], [$star, 'left:16%;top:250px;width:54px', 0, 3], [$qr, 'right:15%;top:270px;width:66px', 10, 1], [$heart, 'right:24%;top:-6px;width:44px', -10, 2]];
?>
<?php foreach ($items as [$svg, $pos, $rot, $d]): ?>
  <span class="sticker d-none d-md-block s-d<?= $d ?>" style="<?= $pos ?>;--r:<?= $rot ?>deg" aria-hidden="true"><?= $svg ?></span>
<?php endforeach; ?>
