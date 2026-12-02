<?php $errors = session('errors'); ?>
<?php if (session('success') || session('error') || session('info') || $errors): ?>
<div class="container mt-3">
  <?php if (session('success')): ?><div class="flash flash-success mb-2"><i class="bi bi-check-circle-fill"></i><div><?= esc(session('success')) ?></div></div><?php endif; ?>
  <?php if (session('error')): ?><div class="flash flash-error mb-2"><i class="bi bi-exclamation-octagon-fill"></i><div><?= esc(session('error')) ?></div></div><?php endif; ?>
  <?php if (session('info')): ?><div class="flash flash-info mb-2"><i class="bi bi-info-circle-fill"></i><div><?= esc(session('info')) ?></div></div><?php endif; ?>
  <?php if ($errors): ?>
    <div class="flash flash-error mb-2"><i class="bi bi-exclamation-triangle-fill"></i>
      <div><b>Ada isian yang perlu diperbaiki.</b><ul class="mb-0 ps-3 mt-1"><?php foreach ((array) $errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul></div>
    </div>
  <?php endif; ?>
</div>
<?php endif; ?>
