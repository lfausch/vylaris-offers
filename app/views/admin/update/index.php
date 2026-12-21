<?php
$title = 'Update';
$subtitle = 'Neue Versionen aus GitHub-Releases einspielen (Kanal Stable oder Beta) – mit Sicherung und Rückgängig-Funktion.';
$repo = UpdateService::repo();
$avail = UpdateService::available();
$channel = UpdateService::channel();
$cur = UpdateService::current();
$checked = (int) Settings::get('update_checked_at', '0');
$err = (string) Settings::get('update_error', '');
$fmt = static fn (int $t) => $t ? date('d.m.Y H:i', $t) : '–';
$isBeta = str_contains($cur, '-');
$latestPre = $latest && !empty($latest['prerelease']);
$entries = array_slice(Changelog::all(), 0, 2);
$phpOk = version_compare(PHP_VERSION, '8.3.0', '>=');
$actions = '';
if ($repo !== '') {
    $actions = '<form method="post" action="' . e(url('admin/update/check')) . '">' . csrf_field() . '<button class="btn btn-secondary"><i class="bx bx-refresh"></i>Jetzt prüfen</button></form>';
}
include APP_DIR . '/views/partials/page-header.php';
?>
<div class="grid gap-6 xl:grid-cols-3">
  <div class="space-y-6 xl:col-span-2">

    <!-- Status -->
    <section class="reveal card overflow-hidden">
      <div class="flex flex-wrap items-start gap-4 p-5 sm:p-6">
        <span class="grid size-12 shrink-0 place-items-center rounded-2xl <?= $avail ? 'bg-amber-50 text-amber-600' : ($repo === '' ? 'bg-slate-100 text-slate-500' : 'bg-emerald-50 text-emerald-600') ?>">
          <i class="bx <?= $avail ? 'bx-cloud-download' : ($repo === '' ? 'bx-block' : 'bx-check-circle') ?> text-2xl"></i>
        </span>
        <div class="min-w-0 flex-1">
          <h2 class="text-lg font-semibold tracking-tight text-slate-900">
            <?php if ($avail && $latest): ?>Version <?= e($latest['version']) ?> ist verfügbar<?php elseif ($repo === ''): ?>Updates sind nicht eingerichtet<?php else: ?>Sie sind auf dem neuesten Stand<?php endif; ?>
          </h2>
          <p class="mt-0.5 text-sm text-slate-500">
            <?php if ($avail && $latest): ?>
              Sie verwenden <span class="font-mono"><?= e($cur) ?></span>. Vor der Installation wird automatisch eine Sicherung erstellt.
            <?php elseif ($repo === ''): ?>Es ist keine Update-Quelle eingetragen.
            <?php else: ?>Es gibt im Kanal «<?= $channel === 'beta' ? 'Beta' : 'Stable' ?>» keine neuere Version.<?php endif; ?>
          </p>
        </div>
        <?php if ($avail && $latest): ?>
        <form method="post" action="<?= e(url('admin/update/install')) ?>" data-confirm="Version <?= e($latest['version']) ?> jetzt installieren? Vorher wird automatisch eine Sicherung (Datenbank und Programmdateien) erstellt."><?= csrf_field() ?>
          <button class="btn btn-primary"><i class="bx bx-cloud-download"></i>Installieren</button></form>
        <?php endif; ?>
      </div>

      <dl class="grid grid-cols-2 border-t border-slate-100 text-sm sm:grid-cols-4">
        <div class="border-b border-r border-slate-100 p-4 sm:border-b-0">
          <dt class="text-xs font-medium uppercase tracking-wider text-slate-400">Installiert</dt>
          <dd class="mt-1 flex items-center gap-1.5 font-mono font-semibold text-slate-900"><?= e($cur) ?><?php if ($isBeta): ?><span class="badge badge-amber font-sans">Beta</span><?php endif; ?></dd>
        </div>
        <div class="border-b border-slate-100 p-4 sm:border-b-0 sm:border-r">
          <dt class="text-xs font-medium uppercase tracking-wider text-slate-400">Neueste</dt>
          <dd class="mt-1 flex items-center gap-1.5 font-mono font-semibold text-slate-900"><?= $latest ? e($latest['version']) : '–' ?><?php if ($latestPre): ?><span class="badge badge-amber font-sans">Beta</span><?php endif; ?></dd>
        </div>
        <div class="border-r border-slate-100 p-4">
          <dt class="text-xs font-medium uppercase tracking-wider text-slate-400">Kanal</dt>
          <dd class="mt-1 flex items-center gap-1.5 font-semibold text-slate-900"><i class="bx <?= $channel === 'beta' ? 'bx-rocket' : 'bx-check-shield' ?> text-slate-400"></i><?= $channel === 'beta' ? 'Beta' : 'Stable' ?></dd>
        </div>
        <div class="p-4">
          <dt class="text-xs font-medium uppercase tracking-wider text-slate-400">Zuletzt geprüft</dt>
          <dd class="mt-1 font-semibold text-slate-900"><?= e($fmt($checked)) ?></dd>
        </div>
      </dl>

      <?php if ($err !== ''): ?><p class="mx-5 mb-5 flex items-start gap-2 rounded-xl bg-rose-50 px-3.5 py-2.5 text-sm text-rose-800 ring-1 ring-rose-200 sm:mx-6"><i class="bx bx-error-circle mt-0.5"></i><span><?= e($err) ?></span></p><?php endif; ?>
      <?php if (!$zipOk): ?><p class="mx-5 mb-5 flex items-start gap-2 rounded-xl bg-rose-50 px-3.5 py-2.5 text-sm text-rose-800 ring-1 ring-rose-200 sm:mx-6"><i class="bx bx-error-circle mt-0.5"></i><span>Die PHP-Erweiterung «zip» fehlt – in Plesk unter PHP-Einstellungen aktivieren.</span></p><?php endif; ?>
    </section>

    <!-- Neue Version: Release-Notizen -->
    <?php if ($avail && $latest): ?>
    <section class="reveal card p-5 sm:p-6">
      <div class="flex flex-wrap items-center gap-2">
        <h2 class="text-base font-semibold text-slate-900"><i class="bx bx-gift align-middle text-slate-400"></i> Neu in Version <?= e($latest['version']) ?></h2>
        <?php if ($latestPre): ?><span class="badge badge-amber">Vorabversion</span><?php endif; ?>
        <?php if ($latest['published']): ?><span class="ml-auto text-xs text-slate-400"><?= e(date('d.m.Y', strtotime($latest['published']))) ?></span><?php endif; ?>
      </div>
      <?php if ($latestPre): ?><p class="mt-3 flex items-start gap-2 rounded-xl bg-amber-50 px-3.5 py-2.5 text-sm text-amber-800 ring-1 ring-amber-200"><i class="bx bx-rocket mt-0.5"></i><span>Dies ist eine Vorabversion zum Testen und kann noch Fehler enthalten.</span></p><?php endif; ?>
      <?php if (!UpdateService::sameMajor($latest['version'], APP_VERSION)): ?><p class="mt-3 flex items-start gap-2 rounded-xl bg-amber-50 px-3.5 py-2.5 text-sm text-amber-800 ring-1 ring-amber-200"><i class="bx bx-info-circle mt-0.5"></i><span>Hauptversions-Sprung – Release-Hinweise lesen. Die Automatik installiert so ein Update nicht.</span></p><?php endif; ?>
      <?php $notes = Changelog::notesHtml((string) $latest['notes']); ?>
      <?php if ($notes !== ''): ?><div><?= $notes ?></div>
      <?php else: ?><p class="mt-3 text-sm text-slate-500">Zu dieser Version liegen keine Release-Notizen vor.</p><?php endif; ?>
      <?php if (!empty($latest['url'])): ?><p class="mt-4 text-xs"><a class="inline-flex items-center gap-1 text-brand-600 hover:underline" href="<?= e($latest['url']) ?>" target="_blank" rel="noopener noreferrer"><i class="bx bxl-github"></i>Release auf GitHub ansehen</a></p><?php endif; ?>
    </section>
    <?php endif; ?>

    <!-- Änderungsprotokoll der installierten Versionen -->
    <section class="reveal card p-5 sm:p-6">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-base font-semibold text-slate-900"><i class="bx bx-list-check align-middle text-slate-400"></i> Änderungsprotokoll</h2>
        <a href="<?= e(url('admin/changelog')) ?>" class="inline-flex items-center gap-1 text-sm font-medium text-brand-600 hover:underline">Alle Versionen<i class="bx bx-chevron-right"></i></a>
      </div>
      <p class="mt-1 text-sm text-slate-500">Die letzten Neuerungen der installierten Software.</p>
      <?php if (!$entries): ?>
        <div class="empty-state"><i class="bx bx-gift"></i><p class="text-sm text-slate-500">Noch kein Änderungsprotokoll vorhanden.</p></div>
      <?php else: ?><div class="mt-4"><?php include APP_DIR . '/views/partials/changelog-entries.php'; ?></div><?php endif; ?>
    </section>

    <!-- Einstellungen -->
    <form method="post" action="<?= e(url('admin/update')) ?>" class="reveal card p-5 sm:p-6"><?= csrf_field() ?>
      <h2 class="text-base font-semibold text-slate-900"><i class="bx bx-cog align-middle text-slate-400"></i> Einstellungen</h2>
      <fieldset class="mt-4">
        <legend class="text-sm font-medium text-slate-900">Update-Kanal</legend>
        <div class="mt-2 grid gap-3 sm:grid-cols-2">
          <label class="flex cursor-pointer items-start gap-3 rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200/70 transition-colors hover:bg-slate-100/70"><input type="radio" class="mt-0.5 size-4 accent-indigo-600" name="update_channel" value="stable" <?= $channel === 'stable' ? 'checked' : '' ?>>
            <span><span class="block text-sm font-medium text-slate-900"><i class="bx bx-check-shield align-middle text-slate-400"></i> Stable</span><span class="block text-xs text-slate-500">Nur geprüfte, reguläre Releases. Empfohlen für den Alltag.</span></span></label>
          <label class="flex cursor-pointer items-start gap-3 rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200/70 transition-colors hover:bg-slate-100/70"><input type="radio" class="mt-0.5 size-4 accent-indigo-600" name="update_channel" value="beta" <?= $channel === 'beta' ? 'checked' : '' ?>>
            <span><span class="block text-sm font-medium text-slate-900"><i class="bx bx-rocket align-middle text-slate-400"></i> Beta</span><span class="block text-xs text-slate-500">Zusätzlich Vorabversionen (Pre-Releases) zum Testen. Können noch Fehler enthalten.</span></span></label>
        </div>
        <p class="mt-2 text-xs text-slate-400">Beim Wechsel auf Stable wird nicht zurückgestuft: Eine installierte Beta wird durch die nächste Stable-Version abgelöst.</p>
      </fieldset>
      <label class="mt-4 flex cursor-pointer items-start gap-3 rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200/70 transition-colors hover:bg-slate-100/70"><input type="checkbox" class="mt-0.5 size-4 rounded accent-indigo-600" name="update_auto" value="1" <?= Settings::get('update_auto', '0') === '1' ? 'checked' : '' ?>>
        <span><span class="block text-sm font-medium text-slate-900">Updates automatisch installieren</span><span class="block text-xs text-slate-500">Der Cronjob (<code>cron.php</code>) installiert neue Versionen des gewählten Kanals derselben Hauptversion selbstständig, mit Sicherung. Hauptversions-Sprünge (z. B. 1.x → 2.0) immer manuell. Ohne Cronjob erfolgt keine Automatik.<?= $channel === 'beta' ? ' Im Kanal Beta werden dabei auch Vorabversionen eingespielt.' : '' ?></span></span></label>
      <p class="mt-3 text-xs text-slate-400">Die Update-Quelle ist fest vorgegeben und kann hier nicht geändert werden.</p>
      <div class="mt-5 flex justify-end"><button class="btn btn-primary"><i class="bx bx-save"></i>Speichern</button></div>
    </form>
  </div>

  <aside class="space-y-6">
    <section class="reveal card p-5 sm:p-6">
      <h2 class="text-sm font-semibold text-slate-900"><i class="bx bx-server align-middle text-slate-400"></i> Systemprüfung</h2>
      <ul class="mt-3 space-y-2 text-sm">
        <?php foreach ([
            ['PHP ' . PHP_VERSION, $phpOk, $phpOk ? 'Version passt' : 'PHP 8.3 oder neuer empfohlen'],
            ['Erweiterung «zip»', $zipOk, $zipOk ? 'vorhanden' : 'fehlt'],
            ['Update-Quelle', $repo !== '', $repo !== '' ? $repo : 'nicht eingetragen'],
        ] as [$label, $ok, $hint]): ?>
          <li class="flex items-start gap-2.5"><i class="bx <?= $ok ? 'bx-check-circle text-emerald-500' : 'bx-error-circle text-rose-500' ?> mt-0.5 text-lg"></i><span><span class="block font-medium text-slate-800"><?= e($label) ?></span><span class="block text-xs text-slate-500"><?= e($hint) ?></span></span></li>
        <?php endforeach; ?>
      </ul>
    </section>

    <section class="reveal card p-5 sm:p-6">
      <h2 class="text-sm font-semibold text-slate-900"><i class="bx bx-history align-middle text-slate-400"></i> Letztes Update</h2>
      <?php if ($last): ?>
        <p class="mt-2 text-sm text-slate-600"><?= !empty($last['rollback']) ? 'Zurückgesetzt auf' : 'Aktualisiert auf' ?> <strong class="font-mono"><?= e((string) $last['to']) ?></strong> (von <span class="font-mono"><?= e((string) $last['from']) ?></span>)<br><span class="text-xs text-slate-400"><?= e($fmt((int) $last['at'])) ?> · <?= e((string) ($last['by'] ?? '')) ?></span></p>
      <?php else: ?><p class="mt-2 text-sm text-slate-500">Noch kein Update installiert.</p><?php endif; ?>
      <?php if ($backups): ?>
        <p class="mt-4 text-xs font-semibold uppercase tracking-wider text-slate-400">Sicherungen</p>
        <ul class="mt-1 space-y-1 text-sm text-slate-600"><?php foreach ($backups as $b): ?><li>Version <span class="font-mono"><?= e($b['version']) ?></span> · <?= e(date('d.m.Y H:i', $b['time'])) ?><?= $b['db'] ? ' · mit Datenbank' : '' ?></li><?php endforeach; ?></ul>
        <form method="post" action="<?= e(url('admin/update/rollback')) ?>" class="mt-4" data-confirm="Programmdateien auf Version <?= e($backups[0]['version']) ?> zurücksetzen? Die Datenbank bleibt unverändert."><?= csrf_field() ?>
          <button class="btn btn-secondary btn-sm"><i class="bx bx-undo"></i>Auf Version <?= e($backups[0]['version']) ?> zurücksetzen</button></form>
        <p class="mt-2 text-xs text-slate-400">Die Datenbank-Sicherungen liegen in <code>storage/update/</code> (nicht öffentlich erreichbar).</p>
      <?php endif; ?>
    </section>

    <section class="reveal card p-5 sm:p-6 text-sm text-slate-600">
      <h2 class="text-sm font-semibold text-slate-900"><i class="bx bx-shield-quarter align-middle text-slate-400"></i> Sicherheit</h2>
      <p class="mt-2 text-xs leading-relaxed">Wer Zugriff auf das Repository oder das Release hat, kann Programmcode einspielen. Schützen Sie das GitHub-Konto mit 2FA und verwenden Sie ein schreibgeschütztes Token. Unverändert bleiben <code>app/config.php</code>, <code>storage/</code> und die Daten.</p>
      <p class="mt-2 text-xs"><a class="text-brand-700 hover:underline" href="<?= e(url('admin/settings?tab=security')) ?>"><i class="bx bx-lock-alt align-middle"></i> Sicherheitsmodus</a></p>
    </section>
  </aside>
</div>
