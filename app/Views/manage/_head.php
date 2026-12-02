<?php $center = $center ?? false; ?>
<div class="page-head <?= $center ? 'centered' : 'd-flex flex-wrap justify-content-between align-items-end gap-3' ?>">
  <div>
    <?php if (! empty($crumb)): ?><div class="crumb"><?= $crumb ?></div><?php endif; ?>
    <h1><?= $heading ?></h1>
    <?php if (! empty($sub)): ?><p class="text-muted mb-0 mt-1"><?= $sub ?></p><?php endif; ?>
  </div>
  <?php if (! empty($actions)): ?><div class="d-flex flex-wrap gap-2 head-actions"><?= $actions ?></div><?php endif; ?>
</div>
