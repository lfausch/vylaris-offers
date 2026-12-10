<?php
/** Gemeinsamer <head>: Tailwind, Boxicons, Schrift (alles lokal, keine externen Anfragen – DSGVO), Designsystem. */
$brand = preg_match('/^#[0-9a-f]{6}$/i', (string) Settings::get('brand_color')) ? Settings::get('brand_color') : '#4f46e5';
$siteName = isset($siteName) && $siteName !== '' ? (string) $siteName : (string) Settings::get('company_name');
$pageTitle = isset($title) && $title ? $title . ' · ' . $siteName : $siteName;
$favicon = Brand::faviconUrl();
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta name="base-url" content="<?= e(rtrim(url(''), '/')) ?>">
<title><?= e($pageTitle) ?></title>
<?php if ($favicon !== ''): ?><link rel="icon" href="<?= e($favicon) ?>"><?php else: ?><link rel="icon" href="data:image/svg+xml,<?= rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><rect width="32" height="32" rx="9" fill="' . $brand . '"/><path d="M10 11h12M10 16h12M10 21h7" stroke="white" stroke-width="2.6" stroke-linecap="round"/></svg>') ?>"><?php endif; ?>
<?php if (!empty($pwaApp) && Pwa::enabled()): ?>
<link rel="manifest" href="<?= e(url($pwaApp === 'portal' ? 'portal.webmanifest' : 'manifest.webmanifest')) ?>">
<meta name="theme-color" content="<?= e($brand) ?>">
<meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="<?= e(Pwa::shortName($pwaApp)) ?>">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<link rel="apple-touch-icon" href="<?= e(url('pwa/icon/180')) ?>?v=<?= e(Pwa::iconVersion()) ?>">
<meta name="pwa-sw" content="<?= e(url('sw.js')) ?>" data-scope="<?= e(url($pwaApp === 'portal' ? 'portal/' : 'admin/')) ?>">
<?php endif; ?>
<link rel="stylesheet" href="<?= e(url('assets/vendor/inter/inter.css')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/vendor/boxicons/css/boxicons.min.css')) ?>">
<link rel="preload" href="<?= e(url('assets/vendor/inter/inter-latin-wght-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<script>document.documentElement.classList.add('js');</script>
<?php if (!empty($themeable)): ?><script>(function(){try{var l=localStorage,t=l.getItem('theme')||'auto',c=document.documentElement.classList;if(t==='dark'||(t==='auto'&&matchMedia('(prefers-color-scheme: dark)').matches))c.add('dark');if(l.getItem('density')==='compact')c.add('compact');}catch(e){}})();</script><?php endif; ?>
<script src="<?= e(url('assets/vendor/tailwind/tailwindcss-browser-4.3.3.js')) ?>"></script>
<style>:root{--brand: <?= e($brand) ?>;}</style>
<style type="text/tailwindcss">
@custom-variant dark (&:where(.dark, .dark *));
@theme {
  --font-sans: "Inter", ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
  --color-surface: var(--surface);
  --color-brand-50:  color-mix(in oklab, var(--brand) 6%, white);
  --color-brand-100: color-mix(in oklab, var(--brand) 13%, white);
  --color-brand-200: color-mix(in oklab, var(--brand) 26%, white);
  --color-brand-300: color-mix(in oklab, var(--brand) 45%, white);
  --color-brand-400: color-mix(in oklab, var(--brand) 70%, white);
  --color-brand-500: color-mix(in oklab, var(--brand) 88%, white);
  --color-brand-600: var(--brand);
  --color-brand-700: color-mix(in oklab, var(--brand) 84%, black);
  --color-brand-800: color-mix(in oklab, var(--brand) 68%, black);
  --color-brand-900: color-mix(in oklab, var(--brand) 50%, black);
  --shadow-soft: 0 1px 2px rgb(15 23 42 / 0.04);
  --shadow-lift: 0 4px 6px -2px rgb(15 23 42 / 0.05), 0 12px 28px -8px rgb(15 23 42 / 0.14);
}
@layer components {
  /* ---- Buttons: 40px / 32px, keine Press-/Hover-Verschiebung ---- */
  .btn { @apply inline-flex min-h-10 items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold whitespace-nowrap transition-colors duration-150 select-none cursor-pointer focus-visible:outline-none focus-visible:ring-4 disabled:opacity-55 disabled:cursor-not-allowed; }
  .btn i { @apply text-lg leading-none; }
  .btn-primary { @apply bg-brand-600 text-white shadow-xs hover:bg-brand-700 focus-visible:ring-brand-500/30; }
  .btn-secondary { @apply bg-surface text-slate-700 border border-slate-300 shadow-xs hover:bg-slate-50 hover:border-slate-400 hover:text-slate-900 focus-visible:ring-slate-400/25; }
  .btn-ghost { @apply text-slate-600 hover:bg-slate-100 hover:text-slate-900 focus-visible:ring-slate-300/40; }
  .btn-danger { @apply bg-rose-600 text-white shadow-xs hover:bg-rose-700 focus-visible:ring-rose-500/30; }
  .btn-success { @apply bg-emerald-600 text-white shadow-xs hover:bg-emerald-700 focus-visible:ring-emerald-500/30; }
  .btn-sm { @apply min-h-8 px-3 py-1 text-[13px] rounded-md; }
  .btn-sm i { @apply text-base; }
  .btn-lg { @apply min-h-12 px-6 py-3 text-base rounded-xl; }
  .btn-icon { @apply size-10 min-h-0 p-0; }
  .btn-sm.btn-icon { @apply size-8; }
  /* ---- Karten ---- */
  .card { @apply bg-surface rounded-xl border border-slate-200 shadow-soft; }
  .card-hover { @apply transition-colors duration-150 hover:border-slate-300 hover:shadow-sm; }
  .card-header { @apply flex items-center justify-between gap-3 px-5 py-3.5 border-b border-slate-200/70; }
  .card-title { @apply text-sm font-semibold text-slate-900 flex items-center gap-2; }
  .card-title i { @apply text-lg text-slate-400; }
  /* ---- Formulare ---- */
  .input { @apply block w-full min-h-10 rounded-lg border border-slate-300 bg-surface px-3 py-2 text-sm text-slate-900 shadow-xs placeholder:text-slate-400 transition duration-150 hover:border-slate-400 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15 focus:outline-none disabled:bg-slate-50 disabled:text-slate-500 disabled:cursor-not-allowed; }
  select.input { @apply pr-9 appearance-none bg-no-repeat; background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%2394a3b8' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.6' d='M6 8l4 4 4-4'/%3e%3c/svg%3e"); background-position: right .6rem center; background-size: 1.3em; }
  textarea.input { @apply min-h-[96px] leading-relaxed; }
  .input-error { @apply border-rose-400 hover:border-rose-500 focus:border-rose-500 focus:ring-rose-500/15; }
  .label { @apply block text-[13px] font-medium text-slate-700 mb-1.5; }
  .hint { @apply mt-1.5 text-xs text-slate-500; }
  .error-text { @apply mt-1.5 text-xs font-medium text-rose-600 flex items-center gap-1; }
  .checkbox { @apply size-4 rounded border-slate-300 text-brand-600 accent-brand-600 cursor-pointer; }
  /* ---- Badges ---- */
  .badge { @apply inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset whitespace-nowrap; }
  .badge i { @apply text-[13px]; }
  .badge-sky { @apply bg-sky-50 text-sky-700 ring-sky-600/15; }
  .badge-emerald { @apply bg-emerald-50 text-emerald-700 ring-emerald-600/15; }
  .badge-rose { @apply bg-rose-50 text-rose-700 ring-rose-600/15; }
  .badge-slate { @apply bg-slate-100 text-slate-600 ring-slate-500/15; }
  .badge-violet { @apply bg-violet-50 text-violet-700 ring-violet-600/15; }
  .badge-amber { @apply bg-amber-50 text-amber-800 ring-amber-600/20; }
  .badge-indigo { @apply bg-indigo-50 text-indigo-700 ring-indigo-600/15; }
  .badge-brand { @apply bg-brand-50 text-brand-700 ring-brand-600/15; }
  /* ---- Tabellen ---- */
  .table { @apply w-full text-sm; }
  .table th { @apply px-4 py-2.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 bg-slate-50 first:pl-5 last:pr-5 whitespace-nowrap; }
  .table td { @apply px-4 py-3 text-slate-700 align-middle border-t border-slate-100 first:pl-5 last:pr-5; }
  .table tbody tr { @apply transition-colors duration-100 hover:bg-slate-50; }
  .table tr.row-link { @apply cursor-pointer; }
  .table .num { @apply text-right tabular-nums; }
  /* ---- Navigation ---- */
  .nav-link { @apply relative flex min-h-9 items-center gap-3 rounded-lg px-3 py-1.5 text-sm font-medium text-slate-600 transition-colors duration-100 hover:bg-slate-100 hover:text-slate-900; }
  .nav-link i { @apply text-xl text-slate-400 transition-colors duration-100; }
  .nav-link:hover i { @apply text-slate-600; }
  .nav-link.is-active { @apply bg-brand-50 text-brand-700; }
  .nav-link.is-active i { @apply text-brand-600; }
  .nav-group-btn { @apply flex w-full min-h-9 items-center gap-3 rounded-lg px-3 py-1.5 text-sm font-semibold text-slate-700 transition-colors duration-100 hover:bg-slate-100 hover:text-slate-900 cursor-pointer; }
  .nav-group-btn > i:first-child { @apply text-xl text-slate-400; }
  .nav-chevron { @apply text-lg text-slate-400 transition-transform duration-200; }
  .nav-group[data-open] .nav-chevron { @apply rotate-180; }
  .nav-group[data-open] .nav-group-badge { @apply hidden; }
  .nav-group[data-has-active="1"] > .nav-group-btn { @apply text-brand-700; }
  .nav-group-body { display: grid; grid-template-rows: 0fr; transition: grid-template-rows .2s cubic-bezier(.2,.8,.2,1); }
  .nav-group[data-open] > .nav-group-body { grid-template-rows: 1fr; }
  .nav-group:not([data-open]) .nav-group-body a { visibility: hidden; transition: visibility 0s linear .2s; }
  [data-nav].no-anim *, [data-nav].no-anim *::after { transition: none !important; }
  .nav-sub { @apply ml-5 border-l border-slate-200 pl-2; }
  .nav-link-sub { @apply min-h-8 py-1; }
  .nav-link-sub i { @apply text-lg; }
  @media (prefers-reduced-motion: reduce) { .nav-group-body { transition: none; } .nav-chevron { transition: none; } }
  .tab { @apply inline-flex items-center gap-2 rounded-md px-3 py-1.5 text-sm font-medium text-slate-600 transition-colors hover:text-slate-900 hover:bg-surface/70; }
  .tab.is-active { @apply bg-surface text-slate-900 shadow-xs ring-1 ring-slate-200; }
  .kpi-icon { @apply grid size-10 place-items-center rounded-lg text-xl; }
  .dropdown-item { @apply flex w-full min-h-9 items-center gap-2.5 rounded-md px-2.5 py-1.5 text-left text-sm text-slate-700 transition-colors hover:bg-slate-100 hover:text-slate-900 cursor-pointer; }
  .dropdown-item i { @apply text-lg text-slate-400; }
  .section-label { @apply px-3 pt-5 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400; }
  .empty-state { @apply flex flex-col items-center justify-center text-center px-6 py-12; }
  .empty-state > i { @apply grid size-12 place-items-center rounded-xl bg-slate-100 text-2xl text-slate-400 mb-3; }
  .link { @apply font-medium text-brand-700 hover:text-brand-800 underline decoration-brand-300 underline-offset-2 hover:decoration-brand-600 transition-colors; }
  .dl-row { @apply flex justify-between gap-4 py-2 text-sm; }
  .dl-row dt { @apply text-slate-500; }
  .dl-row dd { @apply text-slate-900 font-medium text-right; }
  /* ---- App-Rahmen ---- */
  .topbar { @apply sticky top-0 z-30 flex h-14 items-center gap-2 border-b border-slate-200 bg-surface/90 px-3 backdrop-blur-md sm:px-5 lg:px-8; }
  .crumb { @apply flex min-w-0 items-center gap-1.5 text-sm text-slate-500; }
  .crumb a { @apply transition-colors hover:text-slate-900; }
  .crumb i { @apply text-base text-slate-300; }
  .crumb > :last-child { @apply truncate font-semibold text-slate-900; }
  .seg { @apply inline-flex gap-0.5 rounded-lg bg-slate-100 p-0.5; }
  .seg button { @apply inline-flex flex-1 items-center justify-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-medium text-slate-600 transition-colors hover:text-slate-900 cursor-pointer; }
  .seg button[aria-pressed="true"] { @apply bg-surface text-slate-900 shadow-xs; }
  .tabbar { @apply fixed inset-x-0 bottom-0 z-40 grid grid-cols-5 border-t border-slate-200 bg-surface/95 backdrop-blur-md lg:hidden; padding-bottom: env(safe-area-inset-bottom); }
  .tabbar a, .tabbar button { @apply relative flex min-h-14 flex-col items-center justify-center gap-0.5 text-[11px] font-medium text-slate-500 transition-colors cursor-pointer; }
  .tabbar i { @apply text-[22px] leading-none; }
  .tabbar .is-active { @apply text-brand-700; }
}
</style>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
