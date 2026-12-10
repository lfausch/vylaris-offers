<?php
$title = 'Nachfassen';
$subtitle = $days > 0
    ? 'Versendete Offerten ohne Antwort nach ' . $days . ' ' . ($days === 1 ? 'Tag' : 'Tagen') . '. Geöffnete zuerst.'
    : 'Das Nachfassen ist ausgeschaltet. Sie können es unter Einstellungen › Offerten aktivieren.';
include APP_DIR . '/views/partials/page-header.php';
?>
<div class="reveal card overflow-hidden">
  <?php if (!$due): ?>
    <div class="empty-state"><i class="bx bx-check-circle"></i><p class="font-semibold text-slate-900">Nichts nachzufassen</p><p class="mt-1 text-sm text-slate-500">Alle versendeten Offerten sind beantwortet oder noch nicht lange genug offen.</p></div>
  <?php else: ?>
  <div class="overflow-x-auto"><table class="table">
    <thead><tr><th>Offerte</th><th class="hidden md:table-cell">Kunde</th><th>Stand</th><th class="num">Betrag</th><th class="w-px"></th></tr></thead>
    <tbody>
    <?php foreach ($due as $r): ?>
      <tr>
        <td><a class="block max-w-[260px] truncate font-medium text-slate-900 hover:text-brand-700" href="<?= e(url('admin/offers/' . $r['id'])) ?>"><?= e($r['title']) ?></a><p class="text-xs text-slate-500"><?= e($r['number']) ?></p></td>
        <td class="hidden md:table-cell"><span class="block max-w-[200px] truncate"><?= e(customer_name($r)) ?></span></td>
        <td>
          <span class="text-slate-600"><?= $r['followed_up'] ? 'Zuletzt nachgefasst' : 'Versendet' ?> vor <?= (int) $r['days_since'] ?> <?= (int) $r['days_since'] === 1 ? 'Tag' : 'Tagen' ?></span>
          <p class="mt-0.5"><?= $r['viewed_at'] ? '<span class="badge badge-sky"><i class="bx bx-show"></i>geöffnet</span>' : '<span class="badge badge-slate"><i class="bx bx-hide"></i>nicht geöffnet</span>' ?></p>
        </td>
        <td class="num font-semibold text-slate-900"><?= money($r['total'], $r['currency']) ?></td>
        <td class="text-right">
          <div class="flex items-center justify-end gap-1.5">
            <a href="<?= e(url('admin/offers/' . $r['id'] . '/followup')) ?>" class="btn btn-primary btn-sm"><i class="bx bx-send"></i>Nachfassen</a>
            <div class="relative" data-dropdown>
              <button type="button" class="btn btn-secondary btn-sm btn-icon" data-dropdown-toggle aria-haspopup="true" aria-expanded="false" aria-label="Später erinnern"><i class="bx bx-time-five"></i></button>
              <div class="dropdown-menu right-0 w-52" role="menu">
                <p class="px-2.5 pb-1 pt-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Später erinnern</p>
                <?php foreach ([[3, 'In 3 Tagen'], [7, 'In 7 Tagen'], [14, 'In 14 Tagen'], [90, 'Nicht mehr erinnern']] as [$d, $l]): ?>
                  <form method="post" action="<?= e(url('admin/offers/' . $r['id'] . '/followup/snooze')) ?>" data-no-loading><?= csrf_field() ?><input type="hidden" name="days" value="<?= $d ?>"><button class="dropdown-item" role="menuitem"><i class="bx <?= $d >= 90 ? 'bx-bell-off' : 'bx-time' ?>"></i><?= e($l) ?></button></form>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</div>
