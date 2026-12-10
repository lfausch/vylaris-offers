/** Hinweis auf ähnliche Kunden beim Erfassen (Firma, Name, Telefon). */
(() => {
  'use strict';
  const form = document.querySelector('form[data-dup-url]');
  const box = form && form.querySelector('[data-dup-hint]');
  if (!form || !box) return;
  const val = (n) => (form.elements[n] ? form.elements[n].value.trim() : '');
  let timer, last = '';
  const check = async () => {
    const q = new URLSearchParams({ company: val('company'), first_name: val('first_name'), last_name: val('last_name'), phone: val('phone'), mobile: val('mobile'), exclude: form.dataset.dupExclude || '0' });
    const key = q.toString();
    if (key === last) return;
    last = key;
    try {
      const res = await fetch(form.dataset.dupUrl + '?' + key, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
      const data = await res.json();
      box.replaceChildren();
      if (!data.items || !data.items.length) { box.hidden = true; return; }
      box.hidden = false;
      const wrap = document.createElement('div');
      wrap.className = 'flex gap-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800';
      wrap.innerHTML = '<i class="bx bx-info-circle mt-0.5 text-lg"></i><div class="min-w-0"><p class="font-medium">Gibt es diesen Kunden schon?</p><ul class="mt-1 space-y-0.5"></ul></div>';
      const ul = wrap.querySelector('ul');
      data.items.forEach((it) => {
        const li = document.createElement('li');
        const a = document.createElement('a');
        a.href = it.url; a.target = '_blank'; a.rel = 'noopener'; a.className = 'underline font-medium';
        a.textContent = it.name + ' (' + it.no + ')';
        li.append(a, document.createTextNode(' – ' + it.why + (it.city ? ', ' + it.city : '')));
        ul.appendChild(li);
      });
      box.appendChild(wrap);
    } catch (e) { /* Hinweis ist optional */ }
  };
  form.addEventListener('input', (e) => {
    if (!['company', 'first_name', 'last_name', 'phone', 'mobile'].includes(e.target.name)) return;
    clearTimeout(timer); timer = setTimeout(check, 450);
  });
  check();
})();
