/**
 * UX-Schicht (ab 3.6.0): ergänzt app.js um Rückmeldungen, die ohne Zutun der einzelnen Seiten funktionieren.
 * Alle Anzeigen beruhen auf tatsächlich ermittelten Zuständen (Navigation, Online-Status, Formularzustand, Scrollposition).
 *
 *  - Ladebalken beim Seitenwechsel (verzögert, unbestimmt)
 *  - Offline-/Wieder-online-Hinweis mit echter Verbindungsprüfung
 *  - Warnung bei ungespeicherten Änderungen: <form data-warn-unsaved>
 *  - Passwortfelder: Anzeigen-Schalter, Stärkeanzeige bei autocomplete="new-password"
 *  - Zeichenzähler für textarea[maxlength], automatische Höhe für textarea.input
 *  - Fehlerfokus: erstes fehlerhaftes Feld wird sichtbar und fokussiert, aria-invalid wird gesetzt
 *  - Fokusfalle für Dialoge (.modal.is-open)
 *  - Relative Zeitangaben: <time datetime="ISO-8601 mit Zeitzone" data-rel>
 *  - Nach oben mit Lesefortschritt
 */
(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const toast = (m, t, o) => (window.toast ? window.toast(m, t, o) : undefined);

  /* ---------------------------------------------------------------- Ladebalken */
  const bar = document.createElement('div');
  bar.id = 'route-progress';
  bar.setAttribute('role', 'progressbar');
  bar.setAttribute('aria-label', 'Seite wird geladen');
  bar.hidden = true;
  let barTimer = 0;
  const startBar = () => {
    clearTimeout(barTimer);
    barTimer = setTimeout(() => { bar.hidden = false; document.documentElement.setAttribute('aria-busy', 'true'); }, 140);
  };
  const stopBar = () => { clearTimeout(barTimer); bar.hidden = true; document.documentElement.removeAttribute('aria-busy'); };
  document.addEventListener('DOMContentLoaded', () => document.body.appendChild(bar));
  document.addEventListener('click', (ev) => {
    if (ev.defaultPrevented || ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;
    const a = ev.target.closest('a[href]');
    if (!a || a.target === '_blank' || a.hasAttribute('download') || a.dataset.noProgress !== undefined) return;
    const u = new URL(a.href, location.href);
    if (u.origin !== location.origin || (u.pathname === location.pathname && u.search === location.search) || !/^https?:$/.test(u.protocol)) return;
    startBar();
  });
  document.addEventListener('submit', (ev) => {
    const f = ev.target;
    if (!(f instanceof HTMLFormElement) || f.target === '_blank' || f.hasAttribute('data-no-loading')) return;
    // Erst nach dem eigentlichen Absenden anzeigen: Handler in app.js können das Absenden noch abbrechen.
    setTimeout(() => { if (!ev.defaultPrevented) startBar(); }, 0);
  });
  window.addEventListener('pageshow', stopBar);
  window.addEventListener('pagehide', () => clearTimeout(barTimer));

  /* ---------------------------------------------------------------- Offline-Hinweis */
  let offlineEl = null;
  const showOffline = () => {
    if (offlineEl) return;
    offlineEl = document.createElement('div');
    offlineEl.className = 'net-banner';
    offlineEl.setAttribute('role', 'status');
    offlineEl.innerHTML = '<i class="bx bx-wifi-off"></i><span>Keine Verbindung. Eingaben bleiben im Formular, gespeichert wird erst wieder mit Verbindung.</span><button type="button" class="btn btn-secondary btn-sm" data-net-retry><i class="bx bx-refresh"></i>Erneut prüfen</button>';
    document.body.appendChild(offlineEl);
  };
  const hideOffline = (announce) => {
    if (!offlineEl) return;
    offlineEl.remove(); offlineEl = null;
    if (announce) toast('Verbindung wiederhergestellt.', 'success');
  };
  const probe = async () => {
    try {
      const r = await fetch(location.pathname + '?_probe=' + Date.now(), { method: 'HEAD', cache: 'no-store', credentials: 'same-origin' });
      return r.status > 0;
    } catch (e) { return false; }
  };
  window.addEventListener('offline', showOffline);
  window.addEventListener('online', () => hideOffline(true));
  document.addEventListener('click', async (ev) => {
    const b = ev.target.closest('[data-net-retry]');
    if (!b) return;
    b.disabled = true;
    const ok = await probe();
    b.disabled = false;
    if (ok) hideOffline(true); else toast('Weiterhin keine Verbindung.', 'error');
  });
  document.addEventListener('DOMContentLoaded', () => { if (navigator.onLine === false) showOffline(); });

  /* ---------------------------------------------------------------- Ungespeicherte Änderungen */
  const snap = (f) => {
    const p = [];
    new FormData(f).forEach((v, k) => { if (typeof v === 'string' && k !== '_token' && k !== '_csrf') p.push(k + '=' + v); });
    return p.join('&');
  };
  const guarded = [];
  const initGuard = (f) => {
    let base = snap(f);
    const state = { f, dirty: false };
    const update = () => {
      state.dirty = snap(f) !== base;
      f.classList.toggle('is-dirty', state.dirty);
      $$('[type=submit]', f).forEach((b) => b.classList.toggle('has-dirty', state.dirty));
    };
    f.addEventListener('input', update);
    f.addEventListener('change', update);
    f.addEventListener('submit', () => { state.dirty = false; });
    f.addEventListener('modal:filled', () => { base = snap(f); update(); });
    guarded.push(state);
  };
  window.addEventListener('beforeunload', (ev) => {
    if (guarded.some((s) => s.dirty && document.contains(s.f))) { ev.preventDefault(); ev.returnValue = ''; }
  });

  /* ---------------------------------------------------------------- Passwortfelder */
  const strength = (v) => {
    let s = 0;
    if (v.length >= 8) s++;
    if (v.length >= 12) s++;
    if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
    if (/\d/.test(v)) s++;
    if (/[^A-Za-z0-9]/.test(v)) s++;
    if (/^(.)\1+$/.test(v) || /^(1234|password|passwort|qwert)/i.test(v)) s = Math.min(s, 1);
    if (!v) return 0;
    const lvl = Math.max(1, Math.min(4, s - 1));
    return v.length < 8 ? 1 : lvl;
  };
  const initPassword = (inp) => {
    if (inp.dataset.pwReady || inp.hasAttribute('data-no-toggle')) return;
    inp.dataset.pwReady = '1';
    const wrap = document.createElement('span');
    wrap.className = 'pw-wrap';
    if (/flex/.test(getComputedStyle(inp.parentNode).display)) wrap.style.cssText = 'flex:1 1 0%;min-width:0';
    inp.parentNode.insertBefore(wrap, inp);
    wrap.appendChild(inp);
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pw-toggle';
    btn.setAttribute('aria-label', 'Passwort anzeigen');
    btn.setAttribute('aria-pressed', 'false');
    btn.innerHTML = '<i class="bx bx-show"></i>';
    wrap.appendChild(btn);
    btn.addEventListener('click', () => {
      const show = inp.type === 'password';
      inp.type = show ? 'text' : 'password';
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
      btn.setAttribute('aria-label', show ? 'Passwort verbergen' : 'Passwort anzeigen');
      btn.firstChild.className = show ? 'bx bx-hide' : 'bx bx-show';
    });
    if (inp.getAttribute('autocomplete') === 'new-password') {
      const m = document.createElement('div');
      m.className = 'pw-meter';
      m.innerHTML = '<span class="pw-bars" aria-hidden="true"><i></i><i></i><i></i><i></i></span><span class="pw-text" aria-live="polite"></span>';
      wrap.after(m);
      const labels = ['', 'Schwach', 'Mittel', 'Stark', 'Sehr stark'];
      const upd = () => {
        const s = strength(inp.value);
        m.dataset.level = String(s);
        $('.pw-text', m).textContent = s ? 'Passwortstärke: ' + labels[s] : '';
      };
      inp.addEventListener('input', upd);
      upd();
    }
  };

  /* ---------------------------------------------------------------- Textfelder */
  const initCounter = (ta) => {
    const max = parseInt(ta.getAttribute('maxlength') || '0', 10);
    if (!max || max > 20000 || ta.dataset.counterReady) return;
    ta.dataset.counterReady = '1';
    const c = document.createElement('p');
    c.className = 'char-counter';
    ta.after(c);
    const upd = () => {
      c.textContent = ta.value.length + ' / ' + max;
      c.classList.toggle('is-near', ta.value.length > max * 0.9);
    };
    ta.addEventListener('input', upd);
    upd();
  };
  const fit = (ta) => {
    if (!ta.offsetParent && !ta.scrollHeight) return;
    ta.style.height = 'auto';
    const max = Math.round(window.innerHeight * 0.6);
    ta.style.height = Math.min(ta.scrollHeight + 2, max) + 'px';
    ta.style.overflowY = ta.scrollHeight + 2 > max ? 'auto' : 'hidden';
  };
  const initAutosize = (ta) => {
    if (ta.dataset.autosizeReady || ta.hasAttribute('data-no-autosize') || !ta.classList.contains('input')) return;
    ta.dataset.autosizeReady = '1';
    ta.addEventListener('input', () => fit(ta));
    ta.addEventListener('focus', () => fit(ta));
    requestAnimationFrame(() => fit(ta));
  };

  /* ---------------------------------------------------------------- Formularfehler */
  const markInvalid = (el, on) => {
    el.classList.toggle('input-error', on);
    if (on) el.setAttribute('aria-invalid', 'true'); else el.removeAttribute('aria-invalid');
  };
  document.addEventListener('invalid', (ev) => {
    const el = ev.target;
    if (el.classList && el.classList.contains('input')) markInvalid(el, true);
  }, true);
  document.addEventListener('input', (ev) => {
    const el = ev.target;
    if (el.classList && el.classList.contains('input-error') && el.validity && el.validity.valid) markInvalid(el, false);
  });
  const focusFirstError = () => {
    const bad = $$('.input-error');
    bad.forEach((el) => el.setAttribute('aria-invalid', 'true'));
    const first = bad.find((el) => el.offsetParent !== null);
    if (!first) return;
    const err = first.parentElement && first.parentElement.querySelector('.error-text');
    if (err) {
      if (!err.id) err.id = 'err-' + Math.random().toString(36).slice(2, 8);
      first.setAttribute('aria-describedby', err.id);
    }
    first.scrollIntoView({ block: 'center', behavior: reduceMotion ? 'auto' : 'smooth' });
    try { first.focus({ preventScroll: true }); } catch (e) { /* nicht fokussierbar */ }
  };

  /* ---------------------------------------------------------------- Fokusfalle für Dialoge */
  document.addEventListener('keydown', (ev) => {
    if (ev.key !== 'Tab') return;
    const modal = $('.modal.is-open');
    if (!modal) return;
    const panel = $('.modal-panel', modal);
    if (!panel) return;
    const items = $$('a[href], button:not([disabled]), input:not([disabled]):not([type=hidden]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])', panel).filter((e) => e.offsetParent !== null);
    if (!items.length) return;
    const first = items[0], last = items[items.length - 1];
    if (!panel.contains(document.activeElement)) { ev.preventDefault(); first.focus(); }
    else if (ev.shiftKey && document.activeElement === first) { ev.preventDefault(); last.focus(); }
    else if (!ev.shiftKey && document.activeElement === last) { ev.preventDefault(); first.focus(); }
  });

  /* ---------------------------------------------------------------- Relative Zeit */
  const rtf = 'Intl' in window && Intl.RelativeTimeFormat ? new Intl.RelativeTimeFormat('de-CH', { numeric: 'auto' }) : null;
  const relTime = () => {
    if (!rtf) return;
    $$('time[data-rel][datetime]').forEach((t) => {
      const d = new Date(t.getAttribute('datetime'));
      if (isNaN(d)) return;
      if (!t.dataset.abs) t.dataset.abs = t.textContent;
      const diff = (d.getTime() - Date.now()) / 1000;
      const a = Math.abs(diff);
      let txt;
      if (a < 45) txt = 'gerade eben';
      else if (a < 3600) txt = rtf.format(Math.round(diff / 60), 'minute');
      else if (a < 86400) txt = rtf.format(Math.round(diff / 3600), 'hour');
      else if (a < 7 * 86400) txt = rtf.format(Math.round(diff / 86400), 'day');
      else txt = t.dataset.abs;
      t.textContent = txt;
      if (!t.title) t.title = t.dataset.abs;
    });
  };

  /* ---------------------------------------------------------------- Nach oben mit Lesefortschritt */
  const initTop = () => {
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'to-top';
    b.hidden = true;
    b.setAttribute('aria-label', 'Nach oben');
    b.innerHTML = '<svg viewBox="0 0 36 36" aria-hidden="true"><circle class="to-top-bg" cx="18" cy="18" r="16"/><circle class="to-top-fg" cx="18" cy="18" r="16" pathLength="100"/></svg><i class="bx bx-chevron-up"></i>';
    document.body.appendChild(b);
    const fg = $('.to-top-fg', b);
    let tick = false;
    const upd = () => {
      tick = false;
      const h = document.documentElement;
      const max = h.scrollHeight - h.clientHeight;
      const y = window.scrollY;
      b.hidden = y < 600 || max < 900;
      fg.style.strokeDasharray = '100';
      fg.style.strokeDashoffset = String(100 - Math.min(100, Math.round((y / Math.max(1, max)) * 100)));
    };
    window.addEventListener('scroll', () => { if (!tick) { tick = true; requestAnimationFrame(upd); } }, { passive: true });
    b.addEventListener('click', () => window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' }));
    upd();
  };

  /* ---------------------------------------------------------------- Start */
  const enhance = (root = document) => {
    $$('form[data-warn-unsaved]', root).forEach((f) => { if (!f.dataset.guardReady) { f.dataset.guardReady = '1'; initGuard(f); } });
    $$('input[type=password]', root).forEach(initPassword);
    $$('textarea[maxlength]', root).forEach(initCounter);
    $$('textarea.input', root).forEach(initAutosize);
  };
  window.uxEnhance = enhance;
  document.addEventListener('DOMContentLoaded', () => {
    enhance();
    focusFirstError();
    initTop();
    relTime();
    setInterval(relTime, 60000);
  });
  window.addEventListener('resize', () => $$('textarea.input[data-autosize-ready]').forEach(fit));
})();
