<?php
$title = 'Doppelte Kunden';
$subtitle = 'Kunden mit gleichem Firmennamen, Namen oder gleicher Telefonnummer. Beim Zusammenführen wechseln alle Belege zum behaltenen Kunden.';
$back = ['admin/customers', 'Kunden'];
include APP_DIR . '/views/partials/page-header.php';
?>
<?php if (!$groups): ?>
  <div class="reveal card"><div class="empty-state"><i class="bx bx-check-circle"></i><p class="font-semibold text-slate-900">Keine Duplikate gefunden</p><p class="mt-1 text-sm text-slate-500">Alle Kunden sind eindeutig.</p></div></div>
<?php endif; ?>
<div class="space-y-5">
<?php foreach ($groups as $g): $rows = $g['rows']; ?>
  <section class="reveal card overflow-hidden">
    <div class="card-header"><h2 class="card-title"><i class="bx bx-group"></i>Mögliche Duplikate</h2><span class="badge badge-amber"><?= e($g['why']) ?></span></div>
    <ul class="divide-y divide-slate-100">
      <?php foreach ($rows as $c): ?>
        <li class="flex flex-wrap items-center gap-3 px-5 py-3.5">
          <div class="min-w-0 flex-1">
            <a href="<?= e(url('admin/customers/' . $c['id'])) ?>" class="font-medium text-slate-900 hover:text-brand-700"><?= e(customer_name($c)) ?></a>
            <p class="text-xs text-slate-500"><?= e($c['customer_no']) ?> · <?= e($c['email']) ?><?= $c['phone'] ? ' · ' . e($c['phone']) : '' ?> · <?= (int) $c['n_offers'] ?> Offerten, <?= (int) $c['n_invoices'] ?> Rechnungen</p>
          </div>
          <?php foreach ($rows as $other): if ((int) $other['id'] === (int) $c['id']) { continue; } ?>
            <form method="post" action="<?= e(url('admin/customers/merge')) ?>" data-confirm="<?= e($other['customer_no'] . ' (' . customer_name($other) . ') in ' . $c['customer_no'] . ' (' . customer_name($c) . ') zusammenführen? ' . $other['customer_no'] . ' wird danach gelöscht, alle Belege wechseln zu ' . $c['customer_no'] . '.') ?>" data-confirm-label="Zusammenführen" data-confirm-variant="primary"><?= csrf_field() ?>
              <input type="hidden" name="keep" value="<?= (int) $c['id'] ?>"><input type="hidden" name="drop" value="<?= (int) $other['id'] ?>">
              <button class="btn btn-secondary btn-sm"><i class="bx bx-merge"></i><?= e($other['customer_no']) ?> hierher</button>
            </form>
          <?php endforeach; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endforeach; ?>
</div>
