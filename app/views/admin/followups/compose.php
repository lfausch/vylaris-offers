<?php
$title = 'Nachfassen: ' . $offer['number'];
$subtitle = e($offer['title']) . ' · ' . e(customer_name($offer['customer'])) . ' (' . e($offer['customer']['email'] ?? '') . ')';
$back = ['admin/followups', 'Nachfassen'];
include APP_DIR . '/views/partials/page-header.php';
?>
<form method="post" action="<?= e(url('admin/offers/' . $offer['id'] . '/followup')) ?>" class="reveal grid max-w-3xl gap-4">
  <?= csrf_field() ?>
  <div class="card p-5 sm:p-6">
    <div class="grid gap-4">
      <div><label class="label" for="subject">Betreff</label><input class="input" id="subject" name="subject" value="<?= e($draft['subject']) ?>" maxlength="190"></div>
      <div>
        <p class="label">Text</p>
        <p class="mb-1.5 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-500 ring-1 ring-slate-200">Anrede (z. B. «Guten Tag …») wird automatisch vorangestellt.</p>
        <textarea class="input" name="text" rows="9" required><?= e($draft['text']) ?></textarea>
        <p class="hint">Darunter erscheint die Schaltfläche «Offerte ansehen» mit dem Link. Die Vorlage lässt sich unter Einstellungen › Offerten ändern.</p>
      </div>
    </div>
  </div>
  <div class="flex flex-wrap gap-2">
    <button class="btn btn-primary"><i class="bx bx-send"></i>Nachfass-Mail senden</button>
    <a href="<?= e(url('admin/followups')) ?>" class="btn btn-ghost">Abbrechen</a>
  </div>
</form>
