<?php
/**
 * Leerer Zustand. Variablen:
 *  $icon, $title, $text            Pflicht
 *  $filtered (bool)                Liste ist durch Suche/Filter leer: bietet «Filter zurücksetzen» an
 *  $resetUrl                       Ziel von «Filter zurücksetzen» (Standard: aktuelle Seite ohne Parameter)
 *  $actionHref, $actionLabel, $actionIcon   nächste Aktion für den Normalfall (nicht bei gefilterter Ansicht)
 */
$filtered = $filtered ?? false;
$resetUrl = $resetUrl ?? strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '?');
?>
<div class="empty-state" role="status">
  <i class="bx <?= e($icon ?? 'bx-info-circle') ?>"></i>
  <p class="font-semibold text-slate-900"><?= e($title ?? '') ?></p>
  <?php if (!empty($text)): ?><p class="mt-1 max-w-sm text-sm text-slate-500"><?= e($text) ?></p><?php endif; ?>
  <?php if ($filtered): ?>
    <a href="<?= e($resetUrl) ?>" class="btn btn-secondary mt-5"><i class="bx bx-filter-alt"></i>Filter zurücksetzen</a>
  <?php elseif (!empty($actionHref)): ?>
    <a href="<?= e($actionHref) ?>" class="btn btn-primary mt-5"><i class="bx <?= e($actionIcon ?? 'bx-plus') ?>"></i><?= e($actionLabel ?? '') ?></a>
  <?php endif; ?>
</div>
