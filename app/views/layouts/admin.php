<?php
$me = Auth::user();
$path = Router::currentPath();
$active = static function (string $prefix, bool $exact = false) use ($path): string {
    $hit = $exact ? $path === $prefix : ($path === $prefix || str_starts_with($path, $prefix . '/'));
    return $hit ? ' is-active' : '';
};
$newOrders = (int) DB::val("SELECT COUNT(*) FROM orders WHERE status = 'new'");
$newInq = InquiryService::newCount();
$newMsgs = PortalMessage::unreadForTeam();
$followUps = FollowUpService::count();
$openInv = (int) DB::val("SELECT COUNT(*) FROM invoices WHERE status = 'sent' AND due_date < CURDATE()");
$isAdmin = $me && $me['role'] === 'admin';
$tips = ['admin/orders' => 'Neue Aufträge', 'admin/invoices' => 'Überfällige Rechnungen', 'admin/inquiries' => 'Neue Anfragen', 'admin/messages' => 'Ungelesene Kundennachrichten', 'admin/followups' => 'Offerten zum Nachfassen'];
// Einträge: [Pfad, Label, Icon, Zähler|null, Zählerfarbe]
$groups = [
    ['sales', 'Verkauf', 'bx-store-alt', true, [
        ['admin/offers', 'Offerten', 'bx-file', null],
        ['admin/followups', 'Nachfassen', 'bx-send', $followUps ?: null],
        ['admin/orders', 'Aufträge', 'bx-package', $newOrders ?: null],
        ['admin/invoices', 'Rechnungen', 'bx-receipt', $openInv ?: null],
        ['admin/subscriptions', 'Abos', 'bx-sync', null],
    ]],
    ['crm', 'Kunden', 'bx-group', true, [
        ['admin/inquiries', 'Anfragen', 'bx-envelope-open', $newInq ?: null],
        ['admin/portal', 'Kundenportal', 'bx-window-open', null],
        ['admin/messages', 'Nachrichten', 'bx-message-square-dots', $newMsgs ?: null],
        ['admin/customers', 'Kunden', 'bx-user-pin', null],
    ]],
    ['catalog', 'Katalog', 'bx-category', false, [
        ['admin/areas', 'Produktbereiche', 'bx-category', null],
        ['admin/templates', 'Positionsvorlagen', 'bx-bookmarks', null],
        ['admin/doc-templates', 'Dokumentvorlagen', 'bx-layout', null],
        ['admin/taxes', 'Steuervorlagen', 'bx-receipt', null],
        ['admin/shipping', 'Versandarten', 'bx-car', null],
    ]],
];
if ($isAdmin) {
    // Heikle Bereiche (Benutzer, Einstellungen, Steuern, Mail-Protokoll) sind Administratoren vorbehalten.
    $groups[] = ['manage', 'Verwaltung', 'bx-briefcase-alt-2', false, [
        ['admin/reports', 'Berichte', 'bx-bar-chart-alt-2', null],
        ['admin/users', 'Benutzer', 'bx-user-check', null],
        ['admin/website', 'Webseite', 'bx-layout', null],
        ['admin/integrations', 'Integrationen', 'bx-plug', null],
        ['admin/ai', 'KI-Assistent', 'bx-bot', null],
    ]];
    $groups[] = ['system', 'System', 'bx-cog', false, [
        ['admin/settings', 'Einstellungen', 'bx-slider-alt', null],
        ['admin/update', 'Update', 'bx-cloud-download', UpdateService::badge() ?: null],
        ['admin/health', 'Systemstatus', 'bx-pulse', HealthService::badge() ?: null],
        ['admin/mail-log', 'E-Mail-Protokoll', 'bx-envelope', null],
        ['admin/audit', 'Audit-Log', 'bx-shield-quarter', null],
    ]];
} else {
    $groups[2][4] = array_values(array_filter($groups[2][4], static fn ($n) => $n[0] !== 'admin/taxes'));
}
$groups = array_values(array_filter($groups, static fn ($g) => $g[4] !== []));
$pwaApp = 'admin';
$themeable = true;
$siteName = Brand::name();
$brandLogo = Brand::logoUrl();
// Brotkrumen: Gruppe › Bereich › (aktuelle Seite)
$crumbs = [];
foreach ($groups as [$gk, $gLabel, , , $gItems]) {
    foreach ($gItems as $it) {
        if ($active('/' . $it[0]) !== '') {
            $crumbs = $gLabel === $it[1] ? [[$it[1], url($it[0])]] : [[$gLabel, null], [$it[1], url($it[0])]];
            if ($path !== '/' . $it[0] && !empty($title) && $title !== $it[1]) { $crumbs[] = [(string) $title, null]; }
            break 2;
        }
    }
}
if ($crumbs === [] && !empty($title)) { $crumbs = [[(string) $title, null]]; }
$alerts = array_values(array_filter([
    ['admin/orders', 'Neue Aufträge', 'bx-package', $newOrders],
    ['admin/followups', 'Offerten nachfassen', 'bx-send', $followUps],
    ['admin/invoices', 'Überfällige Rechnungen', 'bx-receipt', $openInv],
    ['admin/inquiries', 'Neue Anfragen', 'bx-envelope-open', $newInq],
    ['admin/messages', 'Ungelesene Nachrichten', 'bx-message-square-dots', $newMsgs],
], static fn ($a) => $a[3] > 0));
$alertSum = array_sum(array_column($alerts, 3));
$tab = static fn (string $href, string $label, string $icon, bool $on, int $n = 0): string =>
    '<a href="' . e(url($href)) . '" class="' . ($on ? 'is-active' : '') . '"' . ($on ? ' aria-current="page"' : '') . '><i class="bx ' . $icon . '"></i><span>' . e($label) . '</span>'
    . ($n > 0 ? '<b class="absolute right-[calc(50%-1.35rem)] top-1.5 grid min-w-4 place-items-center rounded-full bg-brand-600 px-1 text-[10px] font-semibold leading-4 text-white">' . $n . '</b>' : '') . '</a>';
?><!doctype html>
<html lang="de" class="h-full bg-slate-50 antialiased">
<head><?php include APP_DIR . '/views/partials/head.php'; ?></head>
<body class="h-full bg-slate-50 font-sans text-slate-800">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[90] btn btn-primary">Zum Inhalt springen</a>

<!-- Mobile Off-Canvas -->
<div class="sidebar-backdrop fixed inset-0 z-40 bg-black/45 backdrop-blur-[2px] lg:hidden" data-sidebar-close></div>

<aside id="sidebar" class="sidebar fixed inset-y-0 left-0 z-50 flex w-72 flex-col border-r border-slate-200 bg-surface lg:translate-x-0">
  <div class="flex h-14 shrink-0 items-center gap-3 border-b border-slate-200 px-4">
    <a href="<?= e(url('admin')) ?>" class="flex min-w-0 items-center gap-3" aria-label="Zum Dashboard">
      <?php if ($brandLogo !== ''): ?>
        <img src="<?= e($brandLogo) ?>" alt="" class="size-8 shrink-0 rounded-lg object-contain">
      <?php else: ?>
        <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-brand-600 text-white"><i class="bx bx-file text-lg"></i></span>
      <?php endif; ?>
      <span class="min-w-0">
        <span class="block truncate text-sm font-semibold leading-tight text-slate-900"><?= e($siteName) ?></span>
        <span class="block truncate text-[11px] leading-tight text-slate-500"><?= e(Brand::tagline()) ?></span>
      </span>
    </a>
    <button type="button" class="btn btn-ghost btn-icon ml-auto lg:hidden" data-sidebar-close aria-label="Menü schliessen"><i class="bx bx-x text-2xl"></i></button>
  </div>
  <nav class="flex-1 overflow-y-auto px-3 py-3" aria-label="Hauptnavigation" data-nav>
    <div class="space-y-0.5">
      <a href="<?= e(url('admin')) ?>" class="nav-link<?= $active('/admin', true) ?>"<?= $active('/admin', true) ? ' aria-current="page"' : '' ?>><i class="bx bx-grid-alt"></i><span class="flex-1">Dashboard</span></a>
    </div>
    <div class="nav-favs mt-1" data-nav-favs hidden><p class="section-label !pt-3">Favoriten</p><div class="space-y-0.5" data-nav-favs-list></div></div>
    <?php foreach ($groups as [$gk, $gLabel, $gIcon, $gOpen, $gItems]):
      $hasActive = false; $sum = 0;
      foreach ($gItems as $it) { if ($active('/' . $it[0]) !== '') { $hasActive = true; } $sum += is_numeric($it[3] ?? null) ? (int) $it[3] : (($it[3] ?? null) ? 1 : 0); }
      $open = $hasActive || $gOpen; ?>
      <div class="nav-group mt-1" data-nav-group="<?= e($gk) ?>" data-default="<?= $gOpen ? '1' : '0' ?>" data-has-active="<?= $hasActive ? '1' : '0' ?>"<?= $open ? ' data-open' : '' ?>>
        <button type="button" class="nav-group-btn" aria-expanded="<?= $open ? 'true' : 'false' ?>" aria-controls="nav-<?= e($gk) ?>">
          <i class="bx <?= $gIcon ?>"></i><span class="flex-1 text-left"><?= e($gLabel) ?></span>
          <?php if ($sum): ?><span class="nav-group-badge rounded-full bg-brand-600 px-1.5 py-0.5 text-[10px] font-semibold text-white" data-tip="Offene Hinweise"><?= $sum ?></span><?php endif; ?>
          <i class="bx bx-chevron-down nav-chevron"></i>
        </button>
        <div class="nav-group-body" id="nav-<?= e($gk) ?>"><div class="min-h-0 overflow-hidden"><div class="nav-sub space-y-0.5 pb-1 pt-0.5">
          <?php foreach ($gItems as $it): [$href, $label, $icon] = $it; $count = $it[3] ?? null; ?>
            <a href="<?= e(url($href)) ?>" class="nav-link nav-link-sub<?= $active('/' . $href) ?>"<?= $active('/' . $href) ? ' aria-current="page"' : '' ?>><i class="bx <?= $icon ?>"></i><span class="flex-1"><?= e($label) ?></span>
              <?php if (!empty($count)): ?><span class="rounded-full <?= in_array($href, ['admin/orders', 'admin/invoices', 'admin/inquiries', 'admin/followups'], true) ? 'bg-brand-600' : 'bg-amber-500' ?> px-2 py-0.5 text-[11px] font-semibold text-white" data-tip="<?= e($tips[$href] ?? 'Offene Hinweise') ?>"><?= e((string) $count) ?></span><?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div></div></div>
      </div>
    <?php endforeach; ?>
    <div class="mt-3 border-t border-slate-100 pt-3">
      <a href="<?= e(url('portal')) ?>" target="_blank" rel="noopener" class="nav-link"><i class="bx bx-link-external"></i>Kundenportal öffnen</a>
      <button type="button" class="nav-link w-full cursor-pointer" data-nav-edit aria-pressed="false"><i class="bx bx-customize"></i><span class="flex-1 text-left" data-nav-edit-label>Navigation anpassen</span></button>
    </div>
  </nav>
  <?php if (Pwa::enabled()): ?><button type="button" hidden data-pwa-install class="mx-4 mb-2 inline-flex items-center justify-center gap-2 rounded-lg bg-brand-50 px-3 py-2 text-xs font-semibold text-brand-700 transition hover:bg-brand-100"><i class="bx bx-download text-base"></i>App installieren</button><?php endif; ?>
  <p class="shrink-0 px-5 pb-1.5 pt-1 text-left text-[11px] text-slate-400"><a href="<?= e(url('admin/changelog')) ?>" class="hover:text-slate-600" data-tip="Änderungsprotokoll">Version <?= e(UpdateService::current()) ?></a></p>
</aside>

<div class="app-main">
  <header class="topbar">
    <button type="button" class="btn btn-ghost btn-icon lg:hidden" data-sidebar-open aria-label="Menü öffnen"><i class="bx bx-menu text-2xl"></i></button>
    <nav class="crumb hidden flex-1 lg:flex" aria-label="Brotkrumen">
      <?php foreach ($crumbs as $ci => [$cLabel, $cUrl]): ?>
        <?php if ($ci > 0): ?><i class="bx bx-chevron-right"></i><?php endif; ?>
        <?php if ($cUrl && $ci < count($crumbs) - 1): ?><a href="<?= e($cUrl) ?>"><?= e($cLabel) ?></a><?php else: ?><span><?= e($cLabel) ?></span><?php endif; ?>
      <?php endforeach; ?>
    </nav>
    <p class="min-w-0 flex-1 truncate text-sm font-semibold text-slate-900 lg:hidden"><?= e($crumbs !== [] ? end($crumbs)[0] : $siteName) ?></p>

    <button type="button" class="hidden h-9 w-64 items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 text-left text-sm text-slate-500 transition-colors hover:border-slate-300 hover:bg-surface md:flex xl:w-80" data-palette-open aria-label="Suche und Befehle öffnen">
      <i class="bx bx-search text-lg"></i><span class="flex-1">Suchen …</span><kbd class="rounded border border-slate-200 bg-surface px-1.5 py-0.5 text-[10px] font-medium text-slate-400">Strg K</kbd>
    </button>
    <button type="button" class="btn btn-ghost btn-icon md:hidden" data-palette-open aria-label="Suchen"><i class="bx bx-search text-xl"></i></button>

    <div class="relative" data-dropdown>
      <button type="button" class="btn btn-primary btn-sm !min-h-9 !px-3" data-dropdown-toggle aria-haspopup="true" aria-expanded="false"><i class="bx bx-plus"></i><span class="hidden sm:inline">Neu</span><i class="bx bx-chevron-down !text-base opacity-80"></i></button>
      <div class="dropdown-menu right-0 w-64" role="menu">
        <a href="<?= e(url('admin/offers/new')) ?>" class="dropdown-item" role="menuitem"><i class="bx bx-file"></i>Offerte</a>
        <a href="<?= e(url('admin/customers/new')) ?>" class="dropdown-item" role="menuitem"><i class="bx bx-user-plus"></i>Kunde</a>
        <p class="px-2.5 pb-1 pt-2.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Mit Assistent</p>
        <a href="<?= e(url('admin/offers/new?wizard=1')) ?>" class="dropdown-item" role="menuitem"><i class="bx bx-magic-wand"></i>Offerte – Schritt für Schritt</a>
        <a href="<?= e(url('admin/customers/new?wizard=1')) ?>" class="dropdown-item" role="menuitem"><i class="bx bx-magic-wand"></i>Kunde – Schritt für Schritt</a>
      </div>
    </div>

    <div class="relative" data-dropdown>
      <button type="button" class="btn btn-ghost btn-icon relative" data-dropdown-toggle aria-haspopup="true" aria-expanded="false" aria-label="Hinweise"><i class="bx bx-bell text-xl"></i><?php if ($alertSum): ?><span class="absolute right-1 top-1 grid min-w-4 place-items-center rounded-full bg-brand-600 px-1 text-[10px] font-semibold leading-4 text-white ring-2 ring-surface"><?= $alertSum > 99 ? '99+' : $alertSum ?></span><?php endif; ?></button>
      <div class="dropdown-menu right-0 w-72" role="menu">
        <p class="px-2.5 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Hinweise</p>
        <?php foreach ($alerts as [$aHref, $aLabel, $aIcon, $aN]): ?>
          <a href="<?= e(url($aHref)) ?>" class="dropdown-item" role="menuitem"><i class="bx <?= $aIcon ?>"></i><span class="flex-1"><?= e($aLabel) ?></span><span class="rounded-full bg-brand-50 px-2 py-0.5 text-xs font-semibold text-brand-700"><?= (int) $aN ?></span></a>
        <?php endforeach; ?>
        <?php if (!$alerts): ?><p class="flex items-center gap-2 px-2.5 py-3 text-sm text-slate-500"><i class="bx bx-check-circle text-lg text-emerald-500"></i>Alles erledigt.</p><?php endif; ?>
        <a href="<?= e(url('admin')) ?>#todo" class="dropdown-item mt-1 border-t border-slate-100 !rounded-t-none" role="menuitem"><i class="bx bx-task"></i>Heute zu tun</a>
      </div>
    </div>

    <button type="button" class="btn btn-ghost btn-icon hidden sm:inline-flex" data-theme-toggle aria-label="Dunkelmodus umschalten" data-tip="Hell / Dunkel" data-tip-pos="bottom"><i class="bx bx-moon text-xl ico-light"></i><i class="bx bx-sun text-xl ico-dark"></i></button>

    <?php if ($me): ?>
    <div class="relative" data-dropdown>
      <button type="button" class="flex items-center gap-2 rounded-full p-0.5 transition-colors hover:bg-slate-100" data-dropdown-toggle aria-haspopup="true" aria-expanded="false" aria-label="Benutzermenü">
        <span class="grid size-8 place-items-center rounded-full bg-brand-600 text-xs font-semibold text-white"><?= e(initials($me['name'])) ?></span>
      </button>
      <div class="dropdown-menu right-0 w-72" role="menu">
        <div class="px-2.5 pb-2 pt-1.5">
          <p class="truncate text-sm font-semibold text-slate-900"><?= e($me['name']) ?></p>
          <p class="truncate text-xs text-slate-500"><?= $me['role'] === 'admin' ? 'Administrator' : 'Team' ?><?= !empty($me['email']) ? ' · ' . e($me['email']) : '' ?></p>
        </div>
        <a href="<?= e(url('admin/profile')) ?>" class="dropdown-item" role="menuitem"><i class="bx bx-user"></i>Mein Profil</a>
        <div class="my-1.5 border-t border-slate-100"></div>
        <p class="px-2.5 pb-1 pt-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Darstellung</p>
        <div class="seg mx-2.5 mb-2 flex" data-theme-seg role="group" aria-label="Farbschema">
          <button type="button" data-theme="light" aria-pressed="false"><i class="bx bx-sun"></i>Hell</button>
          <button type="button" data-theme="auto" aria-pressed="false"><i class="bx bx-desktop"></i>Auto</button>
          <button type="button" data-theme="dark" aria-pressed="false"><i class="bx bx-moon"></i>Dunkel</button>
        </div>
        <div class="seg mx-2.5 mb-2 flex" data-density-seg role="group" aria-label="Dichte">
          <button type="button" data-density="comfortable" aria-pressed="false"><i class="bx bx-menu"></i>Komfortabel</button>
          <button type="button" data-density="compact" aria-pressed="false"><i class="bx bx-menu-alt-left"></i>Kompakt</button>
        </div>
        <button type="button" class="dropdown-item" data-palette-help role="menuitem"><i class="bx bx-command"></i>Tastenkürzel<kbd class="ml-auto rounded border border-slate-200 px-1.5 text-[10px] text-slate-400">?</kbd></button>
        <div class="my-1.5 border-t border-slate-100"></div>
        <form method="post" action="<?= e(url('admin/logout')) ?>"><?= csrf_field() ?>
          <button class="dropdown-item" role="menuitem"><i class="bx bx-log-out"></i>Abmelden</button>
        </form>
      </div>
    </div>
    <?php endif; ?>
  </header>
  <main id="main" class="mx-auto max-w-[88rem] px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
    <?= $content ?>
  </main>
</div>

<!-- Mobile Tab-Leiste -->
<nav class="tabbar" aria-label="Schnellzugriff">
  <?= $tab('admin', 'Start', 'bx-grid-alt', $path === '/admin') ?>
  <?= $tab('admin/offers', 'Offerten', 'bx-file', $active('/admin/offers') !== '') ?>
  <?= $tab('admin/orders', 'Aufträge', 'bx-package', $active('/admin/orders') !== '', $newOrders) ?>
  <?= $tab('admin/invoices', 'Rechnungen', 'bx-receipt', $active('/admin/invoices') !== '', $openInv) ?>
  <button type="button" data-sidebar-open aria-label="Menü öffnen"><i class="bx bx-dots-horizontal-rounded"></i><span>Mehr</span></button>
</nav>

<?php include APP_DIR . '/views/partials/flash.php'; ?>
<?php include APP_DIR . '/views/partials/confirm-modal.php'; ?>
<?php if (empty($noChangelog)) include APP_DIR . '/views/partials/changelog-modal.php'; ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<script src="<?= e(asset('js/ux.js')) ?>" defer></script>
<?php if ($me): ?><script src="<?= e(asset('js/palette.js')) ?>" data-search-url="<?= e(url('admin/search')) ?>" data-base="<?= e(url('')) ?>" data-admin="<?= $isAdmin ? '1' : '0' ?>" data-search-off="<?= search_off() ? '1' : '0' ?>" defer></script><?php endif; ?>
<?php if (Pwa::enabled()): ?><script src="<?= e(asset('js/pwa.js')) ?>" defer></script><?php endif; ?>
<?php if (!empty($scripts)) foreach ((array) $scripts as $s): ?><script src="<?= e(asset($s)) ?>" defer></script><?php endforeach; ?>
<script src="<?= e(asset('js/wizard.js')) ?>" defer></script>
</body>
</html>
