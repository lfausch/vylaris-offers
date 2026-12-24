<?php
$title = 'Aufträge';
$subtitle = 'Aufträge entstehen automatisch, sobald ein Kunde eine Offerte annimmt.';
$actions = ListExportController::button('orders', $status, $q);
include APP_DIR . '/views/partials/page-header.php';
$filters = ['active' => 'In Arbeit', '' => 'Alle'] + array_map(static fn($s) => $s[0], Status::ORDER);
$filters['fulfilled'] = 'Geliefert';
?>
<div class="reveal mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
  <nav class="-mx-1 flex gap-1 overflow-x-auto px-1 pb-1" aria-label="Statusfilter">
    <?php foreach ($filters as $k => $label): ?>
      <a href="?<?= e(http_build_query(array_filter(['status' => $k, 'q' => $q, 'owner' => $owner]))) ?>" class="tab shrink-0<?= $status === $k ? ' is-active' : '' ?>"><?= e($label) ?> <span class="text-xs text-slate-400"><?= $counts[$k] ?? 0 ?></span></a>
    <?php endforeach; ?>
  </nav>
  <form method="get" class="flex flex-col gap-2 sm:flex-row lg:items-center" role="search">
    <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
    <?php $withNone = true; include APP_DIR . '/views/partials/owner-filter.php'; ?>
    <div class="relative lg:w-72"><i class="bx bx-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-lg text-slate-400"></i>
    <input class="input pl-10" type="search" name="q" value="<?= e($q) ?>" placeholder="<?= search_off() ? 'Suche im Modus «Maximum» deaktiviert' : 'Nummer, Titel, Kunde, Tracking …' ?>"<?= search_disabled_attrs() ?>></div>
  </form>
</div>
<div class="reveal card overflow-hidden">
  <?php if (!$orders): ?>
<?php $icon = 'bx-package'; $title = 'Keine Aufträge'; $text = $q || ($status !== 'active' && $status !== '') ? 'Mit diesen Filtern gibt es keine Treffer.' : 'Hier erscheinen angenommene Offerten.'; $filtered = (bool) ($q || ($status !== 'active' && $status !== '')); include APP_DIR . '/views/partials/empty-state.php'; ?>
  <?php else: ?>
  <div class="overflow-x-auto">
    <table class="table">
      <thead><tr><th>Auftrag</th><th class="hidden md:table-cell">Kunde</th><th class="hidden lg:table-cell">Eingang</th><th class="hidden md:table-cell">Verantwortlich</th><th class="hidden sm:table-cell">Lieferung</th><th>Status</th><th class="text-right">Betrag</th></tr></thead>
      <tbody>
      <?php foreach ($orders as $o): ?>
        <tr class="row-link" data-href="<?= e(url('admin/orders/' . $o['id'])) ?>">
          <td>
            <div class="flex items-center gap-3">
              <span class="hidden size-9 shrink-0 place-items-center rounded-lg bg-slate-100 text-lg text-slate-500 sm:grid"><i class="bx <?= e($o['area_icon'] ?: 'bx-category') ?>"></i></span>
              <div class="min-w-0">
                <a href="<?= e(url('admin/orders/' . $o['id'])) ?>" class="block max-w-[260px] truncate font-medium text-slate-900 hover:text-brand-700"><?= e($o['title']) ?></a>
                <p class="text-xs text-slate-500"><?= e($o['number']) ?><span class="md:hidden"> · <?= e(customer_name($o)) ?></span></p>
              </div>
            </div>
          </td>
          <td class="hidden md:table-cell"><span class="block max-w-[200px] truncate"><?= e(customer_name($o)) ?></span></td>
          <td class="hidden lg:table-cell text-slate-500"><?= fmt_date($o['created_at']) ?></td>
          <td class="hidden max-w-[170px] md:table-cell"><?= person_chip($o['responsible_label']) ?></td>
          <td class="hidden sm:table-cell">
            <?php if ($o['area_type'] === 'physical'): ?>
              <?= Status::badge('shipping', $o['shipping_status'] ?: 'pending') ?>
            <?php else: ?>
              <span class="badge <?= $o['download_url'] || $o['access_info'] ? 'badge-emerald' : 'badge-slate' ?>"><i class="bx bx-cloud"></i><?= $o['download_url'] || $o['access_info'] ? 'bereit' : 'ausstehend' ?></span>
            <?php endif; ?>
          </td>
          <td>
            <div class="relative inline-block" data-dropdown>
              <button type="button" class="group inline-flex items-center gap-1 rounded-full focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/25" data-dropdown-toggle aria-haspopup="true" aria-expanded="false" aria-label="Status ändern" data-tip="Status ändern"><?= Status::badge('order', $o['status'], $o['area_type']) ?><i class="bx bx-chevron-down -ml-0.5 text-sm text-slate-400 group-hover:text-slate-600"></i></button>
              <div class="dropdown-menu left-0 w-52" role="menu">
                <p class="px-2.5 pb-1 pt-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Status ändern</p>
                <?php foreach (Status::ORDER as $sk => $sv): ?>
                  <form method="post" action="<?= e(url('admin/orders/' . $o['id'] . '/status')) ?>" data-no-loading><?= csrf_field() ?>
                    <input type="hidden" name="status" value="<?= e($sk) ?>"><input type="hidden" name="inline" value="1">
                    <button class="dropdown-item" role="menuitem"<?= $o['status'] === $sk ? ' aria-current="true"' : '' ?>><i class="bx <?= e($sv[2]) ?>"></i><span class="flex-1"><?= e(Status::label('order', $sk, $o['area_type'])) ?></span><?php if ($o['status'] === $sk): ?><i class="bx bx-check !text-brand-600"></i><?php endif; ?></button>
                  </form>
                <?php endforeach; ?>
              </div>
            </div>
          </td>
          <td class="text-right font-semibold text-slate-900 tabular"><?= money($o['total'], $o['currency']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
