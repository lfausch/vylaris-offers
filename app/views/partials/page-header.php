<?php
/** @var string $title  @var ?string $subtitle  @var ?string $actions  @var ?array $back [url,label] */
?>
<div class="reveal mb-5 flex flex-col gap-3 sm:mb-6 md:flex-row md:items-end md:justify-between">
  <div class="min-w-0">
    <?php if (!empty($back)): ?>
      <a href="<?= e(url($back[0])) ?>" class="mb-1.5 inline-flex items-center gap-0.5 text-[13px] font-medium text-slate-500 transition-colors hover:text-slate-900">
        <i class="bx bx-chevron-left text-lg"></i><?= e($back[1]) ?>
      </a>
    <?php endif; ?>
    <h1 class="truncate text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl"><?= $titleHtml ?? e($title) ?></h1>
    <?php if (!empty($subtitle)): ?><p class="mt-1 text-sm text-slate-500"><?= $subtitle ?></p><?php endif; ?>
  </div>
  <?php if (!empty($actions)): ?><div class="flex flex-wrap items-center gap-2"><?= $actions ?></div><?php endif; ?>
</div>
