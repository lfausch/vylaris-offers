/** Warnt, wenn der Datensatz seit dem Öffnen des Formulars von jemand anderem geändert wurde. */
(() => {
  'use strict';
  const form = document.querySelector('form[data-version-url]');
  if (!form) return;
  let shown = false;
  const check = async () => {
    if (shown || document.hidden) return;
    try {
      const res = await fetch(form.dataset.versionUrl, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
      if (!res.ok) return;
      const data = await res.json();
      if (data.ok && data.v !== (form.dataset.version || '')) {
        shown = true;
        const bar = document.createElement('div');
        bar.className = 'col-span-full flex flex-wrap items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900';
        bar.setAttribute('role', 'alert');
        bar.innerHTML = '<i class="bx bx-error text-xl text-amber-600"></i><span class="min-w-0 flex-1"><strong>Dieser Eintrag wurde inzwischen von jemand anderem geändert.</strong> Wenn Sie jetzt speichern, werden diese Änderungen überschrieben.</span><a class="btn btn-secondary btn-sm" target="_blank" rel="noopener"><i class="bx bx-link-external"></i>Aktuelle Version öffnen</a>';
        bar.querySelector('a').href = location.href;
        form.prepend(bar);
      }
    } catch (e) { /* offline: später erneut */ }
  };
  setInterval(check, 25000);
  document.addEventListener('visibilitychange', () => { if (!document.hidden) check(); });
})();
