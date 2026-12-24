/**
 * Globale Interaktionen – ohne Abhängigkeiten.
 * Scroll-Einblendungen, Dropdowns, Modals, Bestätigungen, Ladezustände,
 * Toasts, mobile Navigation, Tabellen-Links, Kopieren in die Zwischenablage.
 */
(() => {
  'use strict';

  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const $ = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));

  /* ------------------------------------------------ Scroll-Einblendung */
  const reveal = (root = document) => {
    const els = $$('.reveal:not(.is-visible)', root);
    if (reduceMotion || !('IntersectionObserver' in window)) {
      els.forEach((el) => el.classList.add('is-visible'));
      return;
    }
    const io = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          io.unobserve(entry.target);
        }
      });
    }, { rootMargin: '0px 0px -40px 0px', threshold: 0.05 });
    els.forEach((el) => io.observe(el));
  };
  window.appReveal = reveal;

  /* ------------------------------------------------ Toasts */
  const dismissToast = (t) => {
    if (!t || t.classList.contains('is-leaving')) return;
    t.classList.add('is-leaving');
    setTimeout(() => t.remove(), reduceMotion ? 0 : 260);
  };
  const initToasts = (root = document) => {
    $$('.toast', root).forEach((t) => {
      if (t.dataset.toastReady) return;
      t.dataset.toastReady = '1';
      const ms = parseInt(t.dataset.timeout || '5000', 10);
      if (ms <= 0) return;   // dauerhaft: nur manuell schliessen
      let timer = setTimeout(() => dismissToast(t), ms);
      let started = Date.now(), left = ms;
      const tm = document.createElement('span');
      tm.className = 'toast-time';
      tm.style.animationDuration = ms + 'ms';
      if (!reduceMotion) t.appendChild(tm);
      const pause = () => { clearTimeout(timer); left = Math.max(1500, left - (Date.now() - started)); tm.style.animationPlayState = 'paused'; };
      const resume = () => { started = Date.now(); timer = setTimeout(() => dismissToast(t), left); tm.style.animationPlayState = 'running'; };
      t.addEventListener('mouseenter', pause);
      t.addEventListener('mouseleave', resume);
      t.addEventListener('focusin', pause);
      t.addEventListener('focusout', resume);
    });
  };
  /* window.toast(text, typ = success|error|warning|info, { timeout: ms (0 = dauerhaft), action: { label, href | onClick } }) */
  window.toast = (message, type = 'success', opts = {}) => {
    const wrap = $('#toasts');
    if (!wrap) return alert(message);
    const icons = { success: ['bx-check-circle', 'text-emerald-600 bg-emerald-50'], error: ['bx-error-circle', 'text-rose-600 bg-rose-50'], warning: ['bx-error', 'text-amber-600 bg-amber-50'], info: ['bx-info-circle', 'text-sky-600 bg-sky-50'] };
    // Stapel begrenzen: ältester Hinweis weicht, wenn mehr als 4 offen sind.
    const open = $$('.toast:not(.is-leaving)', wrap);
    if (open.length >= 4) dismissToast(open[0]);
    const [icon, cls] = icons[type] || icons.info;
    const el = document.createElement('div');
    el.className = 'toast pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl bg-surface p-4 shadow-lift border border-slate-200';
    el.setAttribute('role', type === 'error' ? 'alert' : 'status');
    el.dataset.timeout = String(opts.timeout !== undefined ? opts.timeout : (type === 'error' || type === 'warning' ? 8000 : 4000));
    el.innerHTML = `<span class="grid size-8 shrink-0 place-items-center rounded-lg ${cls}"><i class="bx ${icon} text-xl"></i></span>
      <p class="flex-1 pt-1 text-sm leading-relaxed text-slate-700"></p>
      <button type="button" class="-mr-1 -mt-1 grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" data-toast-close aria-label="Schliessen"><i class="bx bx-x text-xl"></i></button>`;
    $('p', el).textContent = message;
    if (opts.action && opts.action.label) {
      const a = document.createElement(opts.action.href ? 'a' : 'button');
      if (opts.action.href) a.href = opts.action.href; else a.type = 'button';
      a.className = 'toast-action';
      a.textContent = opts.action.label;
      if (opts.action.onClick) a.addEventListener('click', () => { opts.action.onClick(); dismissToast(el); });
      el.insertBefore(a, $('[data-toast-close]', el));
    }
    wrap.appendChild(el);
    initToasts(wrap);
  };

  /* ------------------------------------------------ Modals */
  let lastFocus = null;
  const openModal = (modal) => {
    if (!modal) return;
    lastFocus = document.activeElement;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('modal-open');
    const focusable = $('[autofocus], input:not([type=hidden]):not([disabled]), select, textarea, button:not([data-modal-close])', $('.modal-panel', modal));
    setTimeout(() => focusable && focusable.focus({ preventScroll: true }), reduceMotion ? 0 : 60);
  };
  const closeModal = (modal) => {
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    if (!$('.modal.is-open')) document.body.classList.remove('modal-open');
    if (lastFocus && lastFocus.focus) lastFocus.focus({ preventScroll: true });
  };
  window.appModal = { open: openModal, close: closeModal };

  /** Formular im Modal mit Daten befüllen (Bearbeiten) oder leeren (Neu). */
  const fillForm = (form, data) => {
    form.reset();
    $$('[data-error]', form).forEach((e) => e.remove());
    const defaults = form.dataset.defaults ? JSON.parse(form.dataset.defaults) : {};
    const values = Object.assign({}, defaults, data || {});
    Object.entries(values).forEach(([key, val]) => {
      $$(`[name="${CSS.escape(key)}"]`, form).forEach((field) => {
        if (field.type === 'checkbox') field.checked = !!Number(val) || val === true;
        else if (field.type === 'radio') field.checked = String(field.value) === String(val);
        else field.value = val ?? '';
      });
    });
    if (!data || !data.id) { const idField = $('[name="id"]', form); if (idField) idField.value = ''; }
    form.dispatchEvent(new Event('modal:filled'));
  };

  /* ------------------------------------------------ Darstellung: Farbschema + Dichte */
  const pref = {
    get(k, d) { try { return localStorage.getItem(k) || d; } catch (e) { return d; } },
    set(k, v) { try { localStorage.setItem(k, v); } catch (e) { /* ohne Speicher weiter */ } },
  };
  const darkMq = window.matchMedia('(prefers-color-scheme: dark)');
  const isDark = () => document.documentElement.classList.contains('dark');
  const syncSegs = () => {
    const t = pref.get('theme', 'auto'), d = pref.get('density', 'comfortable');
    $$('[data-theme]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.theme === t ? 'true' : 'false'));
    $$('[data-density]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.density === d ? 'true' : 'false'));
  };
  const applyTheme = (t) => {
    pref.set('theme', t);
    document.documentElement.classList.toggle('dark', t === 'dark' || (t === 'auto' && darkMq.matches));
    syncSegs();
  };
  const applyDensity = (d) => {
    pref.set('density', d);
    document.documentElement.classList.toggle('compact', d === 'compact');
    syncSegs();
  };
  syncSegs();
  const onSchemeChange = () => { if (pref.get('theme', 'auto') === 'auto') applyTheme('auto'); };
  if (darkMq.addEventListener) darkMq.addEventListener('change', onSchemeChange);
  // Beim Drucken immer hell
  let wasDark = false;
  window.addEventListener('beforeprint', () => { wasDark = isDark(); document.documentElement.classList.remove('dark'); });
  window.addEventListener('afterprint', () => { if (wasDark) document.documentElement.classList.add('dark'); });
  document.addEventListener('click', (ev) => {
    const t = ev.target;
    const th = t.closest('[data-theme]');
    if (th) return applyTheme(th.dataset.theme);
    const de = t.closest('[data-density]');
    if (de) return applyDensity(de.dataset.density);
    if (t.closest('[data-theme-toggle]')) return applyTheme(isDark() ? 'light' : 'dark');
    if (t.closest('[data-palette-help]') && window.appShortcutHelp) { $$('[data-dropdown].is-open').forEach((dd) => dd.classList.remove('is-open')); window.appShortcutHelp(); }
  });

  /* ------------------------------------------------ Ausklappbare Seitenleiste */
  const navStore = {
    get(k) { try { return localStorage.getItem('nav:' + k); } catch (e) { return null; } },
    set(k, v) { try { localStorage.setItem('nav:' + k, v); } catch (e) { /* ohne Speicher weiter */ } },
  };
  function setNavGroup(g, open) {
    g.toggleAttribute('data-open', open);
    const b = $('.nav-group-btn', g);
    if (b) b.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  function toggleNavGroup(g) {
    const open = !g.hasAttribute('data-open');
    setNavGroup(g, open);
    navStore.set(g.dataset.navGroup, open ? '1' : '0');
  }
  const initNav = () => {
    const nav = $('[data-nav]');
    if (!nav) return;
    nav.classList.add('no-anim');
    $$('.nav-group', nav).forEach((g) => {
      // Gruppe mit der aktuellen Seite bleibt immer offen; sonst gilt die gemerkte Wahl bzw. der Standard.
      if (g.dataset.hasActive === '1') return setNavGroup(g, true);
      const saved = navStore.get(g.dataset.navGroup);
      setNavGroup(g, saved === null ? g.dataset.default === '1' : saved === '1');
    });
    requestAnimationFrame(() => requestAnimationFrame(() => nav.classList.remove('no-anim')));
    // Aktiver Eintrag sichtbar halten (lange Navigation)
    const act = $('.nav-link.is-active', nav);
    if (act && act.scrollIntoView) act.scrollIntoView({ block: 'nearest' });
  };
  initNav();

  /* Navigation anpassen: Favoriten (Stern) und ausgeblendete Gruppen (Auge), pro Browser gemerkt */
  const navCustom = () => {
    const nav = $('[data-nav]');
    if (!nav) return;
    const read = (k) => { try { const v = JSON.parse(navStore.get(k) || '[]'); return Array.isArray(v) ? v : []; } catch (e) { return []; } };
    let favs = read('favs'), hidden = read('hidden');
    const links = () => $$('.nav-link-sub[href]', nav);
    const keyOf = (a) => a.getAttribute('href');
    const paint = () => {
      const box = $('[data-nav-favs]', nav), list = $('[data-nav-favs-list]', nav);
      list.replaceChildren();
      const items = favs.map((h) => links().find((a) => keyOf(a) === h)).filter(Boolean);
      items.forEach((a) => {
        const c = document.createElement('a');
        c.href = a.href; c.className = 'nav-link' + (a.classList.contains('is-active') ? ' is-active' : '');
        c.innerHTML = a.querySelector('i').outerHTML + '<span class="flex-1"></span>';
        c.querySelector('span').textContent = a.querySelector('span').textContent;
        list.appendChild(c);
      });
      box.hidden = items.length === 0;
      $$('.nav-group', nav).forEach((g) => { g.hidden = hidden.includes(g.dataset.navGroup) && !document.body.classList.contains('nav-editing') && g.dataset.hasActive !== '1'; g.classList.toggle('is-muted', hidden.includes(g.dataset.navGroup)); });
      $$('.nav-star', nav).forEach((b) => { const on = favs.includes(b.dataset.href); b.classList.toggle('is-on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); b.firstElementChild.className = 'bx ' + (on ? 'bxs-star' : 'bx-star'); });
      $$('.nav-eye', nav).forEach((b) => { const off = hidden.includes(b.dataset.group); b.firstElementChild.className = 'bx ' + (off ? 'bx-hide' : 'bx-show'); b.setAttribute('aria-pressed', off ? 'true' : 'false'); });
    };
    const decorate = () => {
      links().forEach((a) => {
        if (a.querySelector('.nav-star')) return;
        const b = document.createElement('button'); b.type = 'button'; b.className = 'nav-star'; b.dataset.href = keyOf(a); b.setAttribute('aria-label', 'Als Favorit markieren'); b.innerHTML = '<i class="bx bx-star"></i>';
        a.appendChild(b);
      });
      $$('.nav-group-btn', nav).forEach((btn) => {
        if (btn.querySelector('.nav-eye')) return;
        const e = document.createElement('span'); e.className = 'nav-eye'; e.setAttribute('role', 'button'); e.tabIndex = 0; e.dataset.group = btn.closest('.nav-group').dataset.navGroup; e.setAttribute('aria-label', 'Gruppe ausblenden'); e.innerHTML = '<i class="bx bx-show"></i>';
        btn.insertBefore(e, btn.lastElementChild);
      });
    };
    nav.addEventListener('click', (ev) => {
      const star = ev.target.closest('.nav-star');
      if (star) { ev.preventDefault(); ev.stopPropagation(); const h = star.dataset.href; favs = favs.includes(h) ? favs.filter((x) => x !== h) : [...favs, h]; navStore.set('favs', JSON.stringify(favs)); paint(); return; }
      const eye = ev.target.closest('.nav-eye');
      if (eye) { ev.preventDefault(); ev.stopPropagation(); const g = eye.dataset.group; hidden = hidden.includes(g) ? hidden.filter((x) => x !== g) : [...hidden, g]; navStore.set('hidden', JSON.stringify(hidden)); paint(); return; }
      const ed = ev.target.closest('[data-nav-edit]');
      if (ed) {
        const on = !document.body.classList.contains('nav-editing');
        document.body.classList.toggle('nav-editing', on);
        ed.setAttribute('aria-pressed', on ? 'true' : 'false');
        $('[data-nav-edit-label]', ed).textContent = on ? 'Fertig' : 'Navigation anpassen';
        if (on) decorate();
        paint();
      }
    }, true);
    decorate(); paint();
  };
  navCustom();

  /* ------------------------------------------------ Bestätigungsdialog */
  const confirmModal = () => $('#confirm-modal');
  const askConfirm = (text, okLabel, variant) => new Promise((resolve) => {
    const m = confirmModal();
    if (!m) return resolve(window.confirm(text));
    $('[data-confirm-text]', m).textContent = text;
    const ok = $('[data-confirm-ok]', m);
    ok.textContent = okLabel || 'Bestätigen';
    ok.className = 'btn ' + (variant === 'primary' ? 'btn-primary' : 'btn-danger');
    const icon = $('[data-confirm-icon]', m);
    icon.className = 'grid size-11 shrink-0 place-items-center rounded-xl text-2xl ' + (variant === 'primary' ? 'bg-brand-50 text-brand-600' : 'bg-rose-50 text-rose-600');
    icon.innerHTML = `<i class="bx ${variant === 'primary' ? 'bx-help-circle' : 'bx-error'}"></i>`;
    const cleanup = (result) => {
      ok.removeEventListener('click', onOk);
      m.removeEventListener('modal:closed', onCancel);
      closeModal(m);
      resolve(result);
    };
    const onOk = () => cleanup(true);
    const onCancel = () => cleanup(false);
    ok.addEventListener('click', onOk);
    m.addEventListener('modal:closed', onCancel, { once: true });
    openModal(m);
    setTimeout(() => ok.focus(), 80);
  });

  /* ------------------------------------------------ Ladezustand */
  const setLoading = (btn, on = true) => {
    if (!btn) return;
    btn.classList.toggle('is-loading', on);
    btn.disabled = on;
    btn.setAttribute('aria-busy', on ? 'true' : 'false');
  };
  window.setLoading = setLoading;

  /* ------------------------------------------------ Event-Delegation */
  document.addEventListener('click', (ev) => {
    const t = ev.target;

    const toastClose = t.closest('[data-toast-close]');
    if (toastClose) return dismissToast(toastClose.closest('.toast'));

    const opener = t.closest('[data-modal-open]');
    if (opener) {
      ev.preventDefault();
      const modal = document.getElementById(opener.dataset.modalOpen);
      if (!modal) return;
      const form = $('form', modal);
      if (form && opener.hasAttribute('data-fill')) fillForm(form, opener.dataset.fill ? JSON.parse(opener.dataset.fill) : null);
      const heading = $('[data-modal-heading]', modal);
      if (heading && opener.dataset.modalTitle) heading.textContent = opener.dataset.modalTitle;
      return openModal(modal);
    }

    const closer = t.closest('[data-modal-close]');
    if (closer) {
      const modal = closer.closest('.modal');
      closeModal(modal);
      modal && modal.dispatchEvent(new Event('modal:closed'));
      return;
    }

    const ddToggle = t.closest('[data-dropdown-toggle]');
    $$('[data-dropdown].is-open').forEach((dd) => {
      if (!ddToggle || dd !== ddToggle.closest('[data-dropdown]')) {
        if (!dd.contains(t) || t.closest('.dropdown-item')) {
          dd.classList.remove('is-open');
          const b = $('[data-dropdown-toggle]', dd); b && b.setAttribute('aria-expanded', 'false');
        }
      }
    });
    if (ddToggle) {
      ev.preventDefault();
      const dd = ddToggle.closest('[data-dropdown]');
      const open = dd.classList.toggle('is-open');
      ddToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      // In scrollbaren Tabellen würde das Menü abgeschnitten: dort fixiert positionieren.
      const menu = $('.dropdown-menu', dd);
      if (open && menu && dd.closest('.overflow-x-auto')) {
        const r = ddToggle.getBoundingClientRect();
        const mh = menu.offsetHeight || 200, mw = menu.offsetWidth || 208;
        menu.style.position = 'fixed';
        menu.style.left = Math.max(8, Math.min(r.left, window.innerWidth - mw - 8)) + 'px';
        menu.style.top = (r.bottom + mh + 12 > window.innerHeight ? Math.max(8, r.top - mh - 6) : r.bottom + 6) + 'px';
        menu.style.right = 'auto';
      }
      return;
    }

    const grpBtn = t.closest('.nav-group-btn');
    if (grpBtn) { ev.preventDefault(); toggleNavGroup(grpBtn.closest('.nav-group')); return; }

    if (t.closest('[data-sidebar-open]')) return document.body.classList.add('sidebar-open');
    if (t.closest('[data-sidebar-close]')) return document.body.classList.remove('sidebar-open');

    const copy = t.closest('[data-copy]');
    if (copy) {
      ev.preventDefault();
      const text = copy.dataset.copy;
      const done = () => {
        const icon = $('i', copy);
        const prev = icon ? icon.className : null;
        if (icon) icon.className = 'bx bx-check text-emerald-600';
        window.toast(copy.dataset.copyLabel || 'Link in die Zwischenablage kopiert.', 'success');
        setTimeout(() => { if (icon && prev) icon.className = prev; }, 1600);
      };
      if (navigator.clipboard) navigator.clipboard.writeText(text).then(done, () => window.prompt('Link kopieren:', text));
      else window.prompt('Link kopieren:', text);
      return;
    }

    const printBtn = t.closest('[data-print]');
    if (printBtn) { ev.preventDefault(); window.print(); return; }

    const row = t.closest('tr[data-href]');
    if (row && !t.closest('a, button, input, select, textarea, form, label')) {
      if (ev.metaKey || ev.ctrlKey) window.open(row.dataset.href, '_blank');
      else window.location.href = row.dataset.href;
    }
  });

  document.addEventListener('keydown', (ev) => {
    if (ev.key === 'Escape') {
      const open = $$('.modal.is-open').pop();
      if (open) { closeModal(open); open.dispatchEvent(new Event('modal:closed')); return; }
      $$('[data-dropdown].is-open').forEach((dd) => dd.classList.remove('is-open'));
      document.body.classList.remove('sidebar-open');
    }
    if (ev.key === 'Enter' && ev.target.matches('tr[data-href]')) window.location.href = ev.target.dataset.href;
  });

  /* Rückgängig statt Bestätigungsdialog: Aktion wird mit Verzögerung ausgeführt (data-undo="Text").
     Verlässt man die Seite vorher, wird sie sofort im Hintergrund ausgeführt. */
  let pendingUndo = null;
  const commitUndo = (p, viaFetch) => {
    if (!p || p.done) return;
    p.done = true;
    clearTimeout(p.timer);
    p.el.remove();
    pendingUndo = null;
    p.form.dataset.undone = '1';
    if (viaFetch) {
      try { fetch(p.form.action, { method: 'POST', body: new FormData(p.form), keepalive: true, credentials: 'same-origin' }); } catch (e) { /* egal */ }
      return;
    }
    if (p.btn) setLoading(p.btn, true);
    HTMLFormElement.prototype.submit.call(p.form);
  };
  const startUndo = (form, submitter) => {
    if (pendingUndo) commitUndo(pendingUndo, false);
    const secs = 6;
    const text = (form.dataset.undo.split('?')[0] || 'Aktion').trim();
    const el = document.createElement('div');
    el.className = 'undo-bar';
    el.setAttribute('role', 'status');
    el.innerHTML = '<i class="bx bx-time-five text-lg text-slate-300"></i><span class="undo-text"></span><button type="button" class="undo-btn">Rückgängig</button><span class="undo-progress"></span>';
    $('.undo-text', el).textContent = text + ' …';
    el.style.setProperty('--undo-secs', secs + 's');
    document.body.appendChild(el);
    const p = { form, el, btn: submitter || $('[type=submit], button:not([type])', form), done: false, timer: setTimeout(() => commitUndo(p, false), secs * 1000) };
    pendingUndo = p;
    $('.undo-btn', el).addEventListener('click', () => {
      clearTimeout(p.timer); p.done = true; el.remove(); pendingUndo = null;
      window.toast('Rückgängig gemacht – nichts wurde geändert.', 'info');
    });
  };
  window.addEventListener('scroll', () => { $$('[data-dropdown].is-open').forEach((dd) => { if (dd.closest('.overflow-x-auto') || dd.closest('.table')) dd.classList.remove('is-open'); }); }, { passive: true, capture: true });
  window.addEventListener('pagehide', () => { if (pendingUndo) commitUndo(pendingUndo, true); });

  /* Inline-Bearbeitung: <span data-inline data-url data-field data-type data-prefix data-value> mit .ie-view und .ie-btn */
  const initInline = (box) => {
    if (box.classList.contains('is-editing')) return;
    const view = $('.ie-view', box);
    const orig = box.dataset.value || '';
    const input = document.createElement('input');
    input.type = box.dataset.type || 'text';
    input.value = orig;
    input.className = 'input !min-h-8 !py-1 text-sm ie-input';
    input.setAttribute('aria-label', box.dataset.label || 'Wert');
    box.classList.add('is-editing');
    view.hidden = true; $('.ie-btn', box).hidden = true;
    box.appendChild(input); input.focus(); input.select();
    let busy = false, closed = false;
    const close = () => { if (closed) return; closed = true; input.remove(); view.hidden = false; $('.ie-btn', box).hidden = false; box.classList.remove('is-editing'); };
    const save = async () => {
      if (busy || closed) return;
      const v = input.value.trim();
      if (v === orig) return close();
      busy = true; input.disabled = true;
      try {
        const body = new URLSearchParams({ field: box.dataset.field, value: v, _csrf: $('meta[name="csrf-token"]').content });
        const res = await fetch(box.dataset.url, { method: 'POST', body, credentials: 'same-origin', headers: { Accept: 'application/json' } });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.ok) { window.toast(data.error || 'Speichern fehlgeschlagen.', 'error'); busy = false; input.disabled = false; input.focus(); return; }
        box.dataset.value = data.value;
        const pre = box.dataset.prefix || '';
        if (data.value === '') {
          view.innerHTML = '';
          const em = document.createElement('span'); em.className = 'text-slate-400'; em.textContent = (box.dataset.label || '') + ' hinzufügen'; view.appendChild(em);
        } else {
          view.innerHTML = '';
          const a = document.createElement('a');
          a.className = ['email', 'url'].includes(box.dataset.type) ? 'link' : 'hover:text-brand-700';
          a.href = pre + (pre === 'tel:' ? data.value.replace(/[^+\d]/g, '') : data.value);
          a.textContent = box.dataset.type === 'url' ? data.value.replace(/^https?:\/\//, '') : data.value;
          if (box.dataset.type === 'url') { a.target = '_blank'; a.rel = 'noopener noreferrer'; }
          view.appendChild(a);
        }
        window.toast((box.dataset.label || 'Wert') + ' gespeichert.', 'success');
        close();
      } catch (e) { window.toast('Keine Verbindung – nicht gespeichert.', 'error'); busy = false; input.disabled = false; }
    };
    input.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); save(); } if (e.key === 'Escape') { e.stopPropagation(); close(); } });
    input.addEventListener('blur', () => setTimeout(save, 120));
  };
  document.addEventListener('click', (ev) => {
    const b = ev.target.closest('[data-inline-edit]');
    if (b) { ev.preventDefault(); initInline(b.closest('[data-inline]')); }
  });

  /* Formulare: Bestätigung + Ladezustand + Doppelklick-Schutz */
  document.addEventListener('submit', async (ev) => {
    const form = ev.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (ev.defaultPrevented) return;   // z. B. clientseitige Prüfung (Unterschrift) hat das Absenden gestoppt
    if (form.dataset.undo && !form.dataset.undone) {
      ev.preventDefault();
      startUndo(form, ev.submitter);
      return;
    }
    if (form.dataset.confirm && !form.dataset.confirmed) {
      ev.preventDefault();
      const ok = await askConfirm(form.dataset.confirm, form.dataset.confirmLabel, form.dataset.confirmVariant);
      if (ok) {
        form.dataset.confirmed = '1';
        const btn = ev.submitter || $('[type=submit], button:not([type])', form);
        setLoading(btn, true);
        HTMLFormElement.prototype.submit.call(form);
      }
      return;
    }
    if (form.dataset.submitting) { ev.preventDefault(); return; }
    form.dataset.submitting = '1';
    const btn = ev.submitter || $('[type=submit], button:not([type])', form);
    if (btn && !form.hasAttribute('data-no-loading')) setLoading(btn, true);
    // Bei Zurück-Navigation (bfcache) wieder freigeben.
    setTimeout(() => { delete form.dataset.submitting; }, 8000);
  });

  window.addEventListener('pageshow', (ev) => {
    if (ev.persisted) $$('.btn.is-loading').forEach((b) => setLoading(b, false));
  });

  /* Ein-/Ausklappen gesteuert durch Checkbox: data-collapse-toggle="#id" */
  const syncCollapse = (cb) => {
    const target = $(cb.dataset.collapseToggle);
    if (!target) return;
    const open = cb.type === 'checkbox' ? cb.checked !== cb.hasAttribute('data-collapse-invert') : true;
    target.classList.toggle('is-open', open);
    $$('input, select, textarea', target).forEach((f) => { if (!f.hasAttribute('data-keep-enabled')) f.disabled = !open; });
  };
  document.addEventListener('change', (ev) => {
    if (ev.target.matches('[data-collapse-toggle]')) syncCollapse(ev.target);
    if (ev.target.matches('[data-autosubmit]')) ev.target.form && ev.target.form.requestSubmit();
  });

  /* ------------------------------------------------ Start */
  document.addEventListener('DOMContentLoaded', () => {
    reveal();
    initToasts();
    $$('[data-collapse-toggle]').forEach(syncCollapse);
    $$('tr[data-href]').forEach((r) => r.setAttribute('tabindex', '0'));

    const auto = $('[data-auto-open]');
    if (auto) setTimeout(() => { window.location.href = auto.getAttribute('href'); }, 700);

    const modalToOpen = $('[data-open-on-load]');
    if (modalToOpen) openModal(modalToOpen);
  });
})();
