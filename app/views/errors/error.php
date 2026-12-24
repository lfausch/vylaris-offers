<?php
$title = $title ?? 'Fehler';
$status = (int) $status;
// Zustand => [Symbol, Farbe, Hinweis zur Behebung, Seite neu laden anbieten]
[$icon, $tone, $hint, $retry] = match (true) {
    $status === 404 => ['bx-search-alt', 'amber', 'Prüfen Sie die Adresse auf Tippfehler oder gehen Sie zur Startseite zurück. Der Eintrag wurde möglicherweise gelöscht oder verschoben.', false],
    $status === 403 => ['bx-lock-alt', 'amber', 'Ihr Konto hat für diese Seite keine Berechtigung. Wenden Sie sich an eine Administratorin oder einen Administrator, wenn Sie Zugriff benötigen.', false],
    $status === 401 => ['bx-log-in-circle', 'amber', 'Bitte melden Sie sich an, um fortzufahren.', false],
    $status === 419 => ['bx-time-five', 'amber', 'Die Sitzung oder das Formular ist abgelaufen. Laden Sie die Seite neu und senden Sie das Formular erneut; Ihre Eingaben bleiben im Browser meist erhalten.', true],
    $status === 429 => ['bx-timer', 'amber', 'Es gab zu viele Anfragen in kurzer Zeit. Warten Sie einen Moment und versuchen Sie es dann erneut.', true],
    $status === 503 => ['bx-wrench', 'amber', 'Der Dienst ist vorübergehend nicht verfügbar, etwa wegen Wartungsarbeiten. Versuchen Sie es in einigen Minuten erneut.', true],
    $status >= 500 => ['bx-error-alt', 'rose', 'Das Problem liegt nicht bei Ihnen. Versuchen Sie es erneut; besteht es weiter, nennen Sie der Administration die Fehlernummer.', true],
    default => ['bx-info-circle', 'amber', 'Die Anfrage konnte nicht verarbeitet werden. Prüfen Sie Ihre Eingaben und versuchen Sie es erneut.', false],
};
?>
<div class="reveal w-full max-w-lg text-center" role="alert">
  <span class="mx-auto grid size-16 place-items-center rounded-xl <?= $tone === 'rose' ? 'bg-rose-50 text-rose-600' : 'bg-amber-50 text-amber-600' ?> text-4xl">
    <i class="bx <?= e($icon) ?>"></i>
  </span>
  <p class="mt-6 text-sm font-semibold text-slate-400">Fehler <?= $status ?></p>
  <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900"><?= e($title) ?></h1>
  <p class="mt-3 text-[15px] leading-relaxed text-slate-600"><?= e($message) ?></p>
  <p class="mx-auto mt-3 max-w-md text-sm leading-relaxed text-slate-500"><?= e($hint) ?></p>
  <?php if (!empty($ref)): ?>
    <p class="mt-4 text-sm text-slate-500">Fehlernummer:
      <button type="button" class="err-ref" data-copy="<?= e($ref) ?>" data-copy-label="Fehlernummer kopiert." data-tip="Fehlernummer kopieren"><code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-slate-700"><?= e($ref) ?></code><i class="bx bx-copy text-base text-slate-400"></i></button>
    </p>
  <?php endif; ?>
  <div class="err-actions mt-8">
    <a href="javascript:history.back()" class="btn btn-secondary"><i class="bx bx-arrow-back"></i>Zurück</a>
    <?php if ($retry): ?><a href="" class="btn btn-primary"><i class="bx bx-refresh"></i><?= $status === 419 ? 'Neu laden' : 'Erneut versuchen' ?></a><?php endif; ?>
    <a href="<?= e(url('')) ?>" class="btn btn-secondary"><i class="bx bx-home"></i>Zur Startseite</a>
  </div>
  <?php if (!empty($debug)): ?>
    <pre class="mt-8 max-h-96 overflow-auto rounded-xl bg-[#0b1220] p-4 text-left text-xs leading-relaxed text-[#e2e8f0]"><?= e($debug::class . ': ' . $debug->getMessage() . "\n" . $debug->getFile() . ':' . $debug->getLine() . "\n\n" . $debug->getTraceAsString()) ?></pre>
  <?php endif; ?>
</div>
