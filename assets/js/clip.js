/** Lesezeichen-Fenster: nimmt den Seiteninhalt per postMessage entgegen und legt die Position in die Zwischenablage. */
(() => {
  'use strict';
  const root = document.getElementById('clip');
  if (!root || root.dataset.ready !== '1') return;
  const $ = (s) => root.querySelector(s);
  let handled = false;
  const fail = (msg) => { $('[data-clip-wait]').classList.add('hidden'); const e = $('[data-clip-error]'); e.textContent = msg; e.classList.remove('hidden'); $('[data-clip-sub]').textContent = 'Fehlgeschlagen'; };

  window.addEventListener('message', async (ev) => {
    const d = ev.data;
    if (handled || !d || d.vo !== 'clip' || ev.source !== window.opener || typeof d.html !== 'string' || typeof d.url !== 'string') return;
    handled = true;
    try { $('[data-clip-sub]').textContent = new URL(d.url).hostname; } catch (e) { $('[data-clip-sub]').textContent = 'Seite empfangen'; }
    $('[data-clip-wait] span').textContent = 'Die KI liest die Seite …';
    const body = new FormData();
    body.append('_csrf', document.querySelector('meta[name="csrf-token"]').content);
    body.append('url', d.url);
    body.append('html', d.html);
    try {
      const res = await fetch(root.dataset.saveUrl, { method: 'POST', body, credentials: 'same-origin', headers: { Accept: 'application/json' } });
      const json = await res.json().catch(() => ({}));
      if (!res.ok || !json.ok) return fail(json.error || 'Der Import ist fehlgeschlagen.');
      const it = json.item;
      $('[data-clip-wait]').classList.add('hidden');
      $('[data-clip-title]').textContent = it.title;
      $('[data-clip-price]').textContent = it.unit_price ? it.unit_price + ' pro ' + it.unit : 'Kein Preis gefunden';
      $('[data-clip-desc]').textContent = it.description;
      if (it.image_url) { const img = $('[data-clip-img]'); img.src = it.image_url; img.classList.remove('hidden'); }
      $('[data-clip-new]').href = root.dataset.newUrl + '?clips=1';
      $('[data-clip-result]').classList.remove('hidden');
      $('[data-clip-sub]').textContent = 'Übernommen';
    } catch (e) { fail('Keine Verbindung zum Server.'); }
  });
  root.addEventListener('click', (e) => { if (e.target.closest('[data-clip-close]')) window.close(); });
  // Dem öffnenden Fenster melden, dass wir bereit sind.
  if (window.opener) { try { window.opener.postMessage({ vo: 'clip-ready' }, '*'); } catch (e) { /* ignorieren */ } }
  else $('[data-clip-hint]').classList.remove('hidden');
  setTimeout(() => { if (!handled && window.opener) fail('Es kamen keine Seitendaten an. Bitte das Lesezeichen erneut auf der Produktseite anklicken.'); }, 20000);
})();
