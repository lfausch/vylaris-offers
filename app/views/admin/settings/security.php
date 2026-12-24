<?php
// Einstellungen → Sicherheit: drei Sicherheitsmodi für gespeicherte Daten.
$cur = FieldCrypt::mode();
$status = DataEncryption::status();
$problem = DataEncryption::keyProblem();
$fingerprint = DataEncryption::keyOk() ? Crypto::fingerprint() : '';
$backup = (string) Settings::get('encryption_backup_done', '');
$auto = Settings::get('encryption_auto', '') === '1';
$pct = static fn(int $d, int $t): int => $t > 0 ? (int) floor($d * 100 / $t) : 100;
$modes = [
    'minimal' => ['Minimal', 'bx-lock-open-alt', 'Nur die hochsensiblen Geheimnisse sind geschützt (siehe unten, in jedem Modus). Notizen, IBAN, Anhänge und Personendaten liegen im Klartext; bereits verschlüsselte Daten werden beim Umstellen entschlüsselt.', 'Schnellster Betrieb, wenn der Hoster Datenbank und Dateien bereits schützt.'],
    'standard' => ['Standard', 'bx-lock-alt', 'Verschlüsselt Notizen (Kunden, Aufträge, Kundenbemerkungen), die IBAN sowie alle Anhänge und Unterschriften mit AES-256-GCM. Suche, Filter und Listen funktionieren unverändert.', 'Empfohlen: guter Schutz bei vollem Funktionsumfang.'],
    'maximum' => ['Maximum', 'bx-shield-quarter', 'Verschlüsselt alle Personen- und Inhaltsfelder: Namen, Firma, Adresse und E-Mail der Kunden, Titel, Texte und Positionen von Offerten, Aufträgen und Rechnungen, Lieferdaten, Zahlungsnotizen, Verlauf und Portal-Nachrichten, dazu Notizen, IBAN, Anhänge und Unterschriften.', 'Suche und Sortierung sind in diesem Modus abgeschaltet (ausgegraut). Nummern, Beträge, Daten und Status bleiben lesbar, damit Berechnungen, Mahnwesen und Berichte funktionieren.'],
];
?>
<section class="reveal card max-w-4xl p-5 sm:p-6">
  <h2 class="text-sm font-semibold text-slate-900"><i class="bx bx-lock-alt align-middle text-slate-400"></i> Sicherheitsmodus</h2>
  <p class="mt-1 text-sm text-slate-500">Bestimmt, welche gespeicherten Daten mit dem App-Schlüssel verschlüsselt werden. Beim Wechsel werden bestehende Daten automatisch umgewandelt, in beide Richtungen. Vorher wird ein Datenbank-Backup erstellt und jeder Wert vor dem Überschreiben geprüft.</p>
  <?php if ($problem): ?><p class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-700"><i class="bx bx-error-circle align-middle"></i> <?= e($problem) ?></p><?php endif; ?>
  <form method="post" action="<?= e(url('admin/encryption/mode')) ?>" class="mt-4">
    <?= csrf_field() ?>
    <div class="grid gap-3 md:grid-cols-3">
      <?php foreach ($modes as $k => [$label, $icon, $desc, $hint]): ?>
        <label class="flex cursor-pointer flex-col rounded-xl border p-4 text-sm <?= $cur === $k ? 'border-brand-500 bg-brand-50/40' : 'border-slate-200 hover:border-slate-300' ?>">
          <span class="flex items-center gap-2 font-semibold text-slate-900"><input type="radio" name="security_mode" value="<?= e($k) ?>" <?= $cur === $k ? 'checked' : '' ?>><i class="bx <?= e($icon) ?> text-lg text-slate-500"></i><?= e($label) ?><?= $cur === $k ? ' <span class="ml-auto text-xs font-normal text-emerald-700">aktiv</span>' : '' ?></span>
          <span class="mt-2 text-xs leading-relaxed text-slate-600"><?= e($desc) ?></span>
          <span class="mt-2 text-xs text-slate-400"><?= e($hint) ?></span>
        </label>
      <?php endforeach; ?>
    </div>
    <label class="mt-4 flex items-start gap-2 text-sm"><input type="checkbox" name="confirm_key" value="1" class="mt-0.5"> <span>Ich habe <code>app/config.php</code> (App-Schlüssel) getrennt vom Backup gesichert. Ohne diesen Schlüssel sind verschlüsselte Daten nicht wiederherstellbar.</span></label>
    <div class="mt-4 flex flex-wrap items-center gap-3">
      <button class="btn btn-primary" <?= $problem ? 'disabled data-tip="' . e($problem) . '"' : '' ?>><i class="bx bx-transfer"></i> Modus anwenden</button>
      <?php if (!$status['all_done']): ?><button class="btn btn-secondary" name="resume" value="1" <?= $problem ? 'disabled data-tip="' . e($problem) . '"' : '' ?>><i class="bx bx-play"></i> Umwandlung fortsetzen</button><?php endif; ?>
    </div>
  </form>
</section>

<section class="reveal card mt-6 max-w-4xl p-5 sm:p-6">
  <h2 class="text-sm font-semibold text-slate-900"><i class="bx bx-key align-middle text-slate-400"></i> In jedem Modus geschützt</h2>
  <p class="mt-1 text-sm text-slate-500">Hochsensible Daten sind unabhängig vom gewählten Modus immer geschützt:</p>
  <ul class="mt-3 grid gap-2 text-sm text-slate-600 sm:grid-cols-2">
    <li><i class="bx bx-check align-middle text-emerald-600"></i> <strong>Passwörter</strong> und Wiederherstellungscodes: nur als Hash gespeichert</li>
    <li><i class="bx bx-check align-middle text-emerald-600"></i> <strong>API-Token</strong>, Anmelde- und Einmalcodes: nur als SHA-256-Hash (nicht umkehrbar, sicherer als Verschlüsselung)</li>
    <li><i class="bx bx-check align-middle text-emerald-600"></i> <strong>Zugangsdaten und Schlüssel:</strong> SMTP-Passwort, Mollie, Stripe, KI-Schlüssel, SSO-Secret (AES-256-GCM)</li>
    <li><i class="bx bx-check align-middle text-emerald-600"></i> <strong>2FA-Geheimnisse</strong>, Webhook-Secrets und Monitoring-Token (AES-256-GCM)</li>
  </ul>
</section>

<section class="reveal card mt-6 max-w-4xl p-5 sm:p-6">
  <h2 class="text-sm font-semibold text-slate-900"><i class="bx bx-bar-chart-alt-2 align-middle text-slate-400"></i> Stand der Umwandlung (Modus «<?= e(DataEncryption::LABELS[$cur]) ?>»)</h2>
  <div class="mt-4 space-y-4">
    <?php foreach ($status['areas'] as [$label, $d, $t]): ?>
      <div>
        <div class="flex items-center justify-between text-sm"><span><?= e($label) ?></span><span class="text-slate-500"><?= (int) $d ?> von <?= (int) $t ?></span></div>
        <div class="mt-1 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-emerald-500" style="width: <?= $pct((int) $d, (int) $t) ?>%"></div></div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php if ($status['all_done']): ?>
    <p class="mt-4 text-sm text-emerald-700"><i class="bx bx-check-circle align-middle"></i> Alle Daten entsprechen dem gewählten Modus.</p>
  <?php elseif ($auto): ?>
    <p class="mt-4 text-sm text-slate-600"><i class="bx bx-time-five align-middle"></i> Die Umwandlung läuft weiter; der Cron setzt sie fort.</p>
  <?php endif; ?>
  <p class="mt-4 text-xs text-slate-500">Fingerabdruck des App-Schlüssels: <code><?= e($fingerprint ?: 'nicht verfügbar') ?></code>. Backups enthalten verschlüsselte Daten und sind nur mit demselben Schlüssel lesbar.<?php if ($backup): ?> Sicherheits-Backup der letzten Umstellung: <code><?= e($backup) ?></code> (enthält ggf. Klartext – nach erfolgreicher Prüfung löschen).<?php endif; ?></p>
</section>
