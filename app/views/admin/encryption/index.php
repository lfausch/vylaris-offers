<?php
$title = 'Datenverschlüsselung';
$subtitle = 'Notizen, IBAN, Anhänge und Unterschriften werden mit AES-256-GCM und dem App-Schlüssel verschlüsselt gespeichert.';
$pct = static fn(int $d, int $t): int => $t > 0 ? (int) floor($d * 100 / $t) : 100;
$items = [
    ['Notizen in Kunden, Aufträgen und Offerten', 'bx-note', $status['rows_done'], $status['rows_total']],
    ['Bankverbindung (IBAN)', 'bx-credit-card', $status['settings_done'], $status['settings_total']],
    ['Anhänge und Unterschriften (Dateien)', 'bx-file', $status['files_done'], $status['files_total']],
];
?>
<div class="grid gap-5 lg:grid-cols-3">
  <div class="lg:col-span-2 space-y-5">
    <section class="card p-5 sm:p-6">
      <h2 class="text-sm font-semibold text-slate-900"><i class="bx bx-lock-alt align-middle text-slate-400"></i> Stand</h2>
      <?php if ($problem): ?>
        <p class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-700"><i class="bx bx-error-circle align-middle"></i> <?= e($problem) ?></p>
      <?php endif; ?>
      <div class="mt-4 space-y-4">
        <?php foreach ($items as [$label, $icon, $d, $t]): ?>
          <div>
            <div class="flex items-center justify-between text-sm"><span><i class="bx <?= e($icon) ?> align-middle text-slate-400"></i> <?= e($label) ?></span><span class="text-slate-500"><?= (int) $d ?> von <?= (int) $t ?></span></div>
            <div class="mt-1 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-emerald-500" style="width: <?= $pct((int) $d, (int) $t) ?>%"></div></div>
          </div>
        <?php endforeach; ?>
      </div>
      <?php if ($status['all_done']): ?>
        <p class="mt-4 text-sm text-emerald-700"><i class="bx bx-check-circle align-middle"></i> Alle bestehenden Daten sind verschlüsselt.</p>
      <?php elseif ($auto): ?>
        <p class="mt-4 text-sm text-slate-600"><i class="bx bx-time-five align-middle"></i> Die Umwandlung läuft weiter; der Cron setzt sie fort.</p>
      <?php endif; ?>
    </section>

    <?php if (!$status['all_done']): ?>
    <section class="card p-5 sm:p-6">
      <h2 class="text-sm font-semibold text-slate-900"><i class="bx bx-transfer align-middle text-slate-400"></i> Bestehende Daten verschlüsseln</h2>
      <ul class="mt-2 list-disc pl-5 text-xs leading-relaxed text-slate-600">
        <li>Vor dem Start wird ein Datenbank-Backup in den Update-Ordner geschrieben.</li>
        <li>Jeder Wert wird nach dem Verschlüsseln zur Kontrolle wieder entschlüsselt und mit dem Original verglichen; nur bei Übereinstimmung wird überschrieben.</li>
        <li>Der Vorgang ist wiederholbar und kann gefahrlos abbrechen.</li>
        <li>Backups (SQL und ZIP) enthalten die Daten danach ebenfalls verschlüsselt und lassen sich nur mit demselben App-Schlüssel nutzen.</li>
      </ul>
      <form method="post" action="<?= e(url('admin/encryption/start')) ?>" class="mt-4 space-y-3">
        <?= csrf_field() ?>
        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="confirm_key" value="1" class="mt-0.5"> <span>Ich habe <code>app/config.php</code> (App-Schlüssel) separat gesichert. Ohne diesen Schlüssel sind verschlüsselte Daten nicht wiederherstellbar.</span></label>
        <button class="btn btn-primary" <?= $problem ? 'disabled' : '' ?>><i class="bx bx-lock-alt"></i> Jetzt verschlüsseln</button>
      </form>
    </section>
    <?php endif; ?>
  </div>

  <aside class="space-y-5">
    <section class="card p-5 sm:p-6 text-sm text-slate-600">
      <h2 class="text-sm font-semibold text-slate-900"><i class="bx bx-key align-middle text-slate-400"></i> App-Schlüssel</h2>
      <p class="mt-2 text-xs">Fingerabdruck: <code><?= e($fingerprint ?: 'nicht verfügbar') ?></code></p>
      <?php if ($backup): ?><p class="mt-2 text-xs">Sicherheits-Backup: <code><?= e($backup) ?></code>. Nach erfolgreicher Prüfung löschen, da es noch unverschlüsselte Daten enthält.</p><?php endif; ?>
      <form method="post" action="<?= e(url('admin/encryption/toggle')) ?>" class="mt-4">
        <?= csrf_field() ?>
        <label class="flex items-start gap-2 text-xs"><input type="checkbox" name="data_encryption" value="1" <?= $enabled ? 'checked' : '' ?> class="mt-0.5"> <span>Neue Daten verschlüsselt speichern</span></label>
        <button class="btn mt-3"><i class="bx bx-save"></i> Speichern</button>
      </form>
    </section>
  </aside>
</div>
