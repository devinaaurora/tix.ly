<?php $labels = [1 => 'Cari acara', 'Pilih tiket', 'Checkout', 'Pembayaran', 'Verifikasi', 'E-ticket']; ?>
<div class="stepper">
  <?php foreach ($labels as $n => $l): ?>
    <span class="s <?= $n < $step ? 'done' : ($n === $step ? 'now' : '') ?>"><span class="n"><?= $n < $step ? '<i class="bi bi-check"></i>' : $n ?></span><span class="d-none d-md-inline"><?= $l ?></span></span>
    <?php if ($n < 6): ?><span class="bar"></span><?php endif; ?>
  <?php endforeach; ?>
</div>
