<div class="forest" aria-hidden="true">
  <svg viewBox="0 0 1440 220" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M0 150 L120 80 L230 140 L360 60 L500 150 L640 90 L780 160 L920 70 L1060 150 L1200 90 L1320 140 L1440 100 V220 H0Z" fill="#2E2337" opacity=".8"/>
    <g fill="#271F30">
      <?php for ($i = 0; $i < 48; $i++): $x = $i * 31 + ($i % 3) * 7; $h = 60 + (($i * 37) % 70); ?>
        <path d="M<?= $x ?> 220 L<?= $x + 13 ?> <?= 220 - $h ?> L<?= $x + 26 ?> 220Z"/>
      <?php endfor; ?>
    </g>
    <path d="M0 200 C 240 180 420 210 720 196 S 1200 180 1440 200 V220 H0Z" fill="#231D2A"/>
  </svg>
</div>
