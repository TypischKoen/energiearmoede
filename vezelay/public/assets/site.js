document.documentElement.classList.add('js');

// Voorpagina: alleen weken tonen die vrij zijn voor het gekozen huis
const pick = document.querySelector('.pickbar');
if (pick) {
  const sel = pick.elements.from, all = [...sel.options];
  const fill = () => {
    const h = pick.elements.house.value, old = sel.value;
    sel.replaceChildren(...all.filter(o => o.dataset.free.split(' ').includes(h)));
    if ([...sel.options].some(o => o.value === old)) sel.value = old; else sel.selectedIndex = 0;
  };
  pick.addEventListener('change', e => { if (e.target.name === 'house') fill(); });
  fill();
}

// Prijs bijwerken tijdens het invullen
const form = document.querySelector('form[data-quote]');
if (form) {
  const box = document.getElementById('quote'), err = form.querySelector('.err'), send = form.querySelector('aside .btn');
  const lang = document.documentElement.lang; let timer, run = 0;
  const update = async () => {
    const mine = ++run, p = new URLSearchParams({ lang });
    for (const k of ['house', 'from', 'weeks', 'adults', 'children', 'sheets_single', 'sheets_double', 'kitchen', 'towels']) p.set(k, form.elements[k].value);
    if (form.elements.dog.checked) p.set('dog', '1');
    try {
      const r = await fetch(form.dataset.quote + '?' + p), d = await r.json();
      if (mine !== run) return;
      if (d.html) box.innerHTML = d.html; else box.textContent = '';
      const msg = d.message || (d.free === false ? form.dataset.taken : '');
      err.textContent = msg || ''; err.hidden = !msg; send.disabled = !!msg;
    } catch { document.documentElement.classList.remove('js'); }
  };
  form.addEventListener('input', e => { if (!['name', 'email', 'phone', 'message', 'agree', 'website'].includes(e.target.name)) { clearTimeout(timer); timer = setTimeout(update, 250); } });
}

// Foto's groot bekijken
const links = [...document.querySelectorAll('.gallery a')];
if (links.length && window.HTMLDialogElement) {
  const d = document.createElement('dialog'); d.className = 'view';
  d.innerHTML = '<img alt=""><div><button type="button" aria-label="←">←</button><span></span><button type="button" aria-label="→">→</button><button type="button" aria-label="×">×</button></div>';
  document.body.append(d);
  const [prev, next, close] = d.querySelectorAll('button'); let i = 0;
  const show = n => { i = (n + links.length) % links.length; const im = links[i].querySelector('img'); d.querySelector('img').src = links[i].href; d.querySelector('img').alt = im.alt; d.querySelector('span').textContent = im.alt; };
  links.forEach((a, n) => a.addEventListener('click', e => { if (e.metaKey || e.ctrlKey) return; e.preventDefault(); show(n); d.showModal(); }));
  const all = document.querySelector('.allpics'); // eerst vijf, de rest als je erom vraagt
  if (all) { const g = links[0].parentElement; g.classList.add('few'); all.hidden = false; all.firstElementChild.addEventListener('click', () => { g.classList.remove('few'); all.remove(); links[5].focus(); }); }
  prev.onclick = () => show(i - 1); next.onclick = () => show(i + 1); close.onclick = () => d.close();
  d.addEventListener('keydown', e => { if (e.key === 'ArrowLeft') show(i - 1); if (e.key === 'ArrowRight') show(i + 1); });
}

// Zoeken in de vragen
const find = document.querySelector('.find');
if (find) {
  find.hidden = false;
  const norm = s => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''), none = document.querySelector('.none');
  const items = [...document.querySelectorAll('.faqs details')].map(d => [d, norm(d.textContent)]), secs = [...document.querySelectorAll('.faqs section')];
  find.querySelector('input').addEventListener('input', e => {
    const w = norm(e.target.value).split(/\s+/).filter(Boolean);
    let n = 0; for (const [d, s] of items) { const hit = w.every(x => s.includes(x)); d.hidden = !hit; d.open = hit && w.length > 0 && norm(e.target.value).length > 2; if (hit) n++; }
    for (const s of secs) s.hidden = !s.querySelector('details:not([hidden])');
    none.hidden = n > 0;
  });
}
for (const b of document.querySelectorAll('[data-print]')) { b.hidden = false; b.addEventListener('click', () => print()); }

// Lichtpad in de basiliek, als je de foto aanraakt
for (const s of document.querySelectorAll('.sun')) s.addEventListener('pointerenter', () => {
  if (s.children.length < 2) s.append(Object.assign(new Image(1200, 1472), { src: s.dataset.light, alt: '' }));
}, { once: true });

// Kano die met je mee de rivier afzakt. Wijs een plek aan en hij peddelt erheen
const boat = document.querySelector('.boat');
if (boat) {
  const course = boat.parentElement, flows = [...course.querySelectorAll('.flow')], stops = [...course.querySelectorAll('li')], calm = matchMedia('(prefers-reduced-motion:reduce)');
  let svg, path, len, down, marks, now = 0, aim = null, busy = false;
  const setup = () => {
    svg = flows.find(f => f.getBoundingClientRect().width > 0); path = svg.firstElementChild; len = path.getTotalLength(); down = svg.classList.contains('down');
    const n = 280, line = Array.from({ length: n + 1 }, (_, i) => { const p = path.getPointAtLength(len * i / n); return down ? p.y : p.x; });
    marks = stops.map((s, i) => Math.max(0, line.findIndex(v => v >= 100 + 200 * i - (s.matches('.here') ? 72 : 0))) / n); // bij de huizen legt hij naast het bordje aan
  };
  const put = () => {
    const v = svg.viewBox.baseVal, r = svg.getBoundingClientRect(), o = course.getBoundingClientRect();
    const [a, b] = [now, Math.min(1, now + .006)].map(q => { const p = path.getPointAtLength(q * len); return [r.left - o.left + p.x / v.width * r.width, r.top - o.top + p.y / v.height * r.height]; });
    boat.style.transform = `translate(${a[0]}px,${a[1]}px) rotate(${Math.atan2(b[1] - a[1], b[0] - a[0])}rad)`;
  };
  const goal = () => {
    if (aim !== null) return marks[aim];
    const o = course.getBoundingClientRect(), H = innerHeight, p = down ? (H * .55 - o.top) / o.height : (H - o.top - o.height * .35) / (H * .85);
    return Math.max(.035, Math.min(.965, p));
  };
  const step = () => { const d = goal() - now; busy = Math.abs(d) > .0006 && !calm.matches; now += busy ? d * .055 : d; boat.classList.toggle('go', busy && d > .004); put(); if (busy) requestAnimationFrame(step); };
  const wake = () => { if (!busy) { busy = true; requestAnimationFrame(step); } };
  boat.hidden = false; setup(); now = goal(); put();
  stops.forEach((s, i) => { const a = s.querySelector('a'); for (const [e, on] of [['pointerenter', 1], ['pointerleave', 0]]) s.addEventListener(e, v => { if (v.pointerType === 'mouse') { aim = on ? i : null; wake(); } }); a.addEventListener('focus', () => { aim = i; wake(); }); a.addEventListener('blur', () => { aim = null; wake(); }); });
  addEventListener('scroll', wake, { passive: true }); addEventListener('resize', () => { setup(); wake(); });
}

// De schatkaart: op de x klikken, of het goede woord typen
const x = document.querySelector('.x');
if (x && window.HTMLDialogElement) {
  const open = () => {
    let d = document.querySelector('.schat');
    if (!d) {
      d = document.createElement('dialog'); d.className = 'schat';
      const a = Object.assign(document.createElement('a'), { href: x.dataset.to, textContent: x.dataset.more });
      d.append(Object.assign(new Image(780, 1100), { src: x.dataset.map, alt: x.getAttribute('aria-label') }), a);
      d.addEventListener('click', e => { if (e.target !== a) d.close(); }); document.body.append(d);
    }
    if (!d.open) d.showModal();
  };
  x.addEventListener('click', open); let typed = '';
  addEventListener('keydown', e => { if (e.target.matches('input,textarea,select') || e.key.length > 1) return; typed = (typed + e.key.toLowerCase()).slice(-5); if (/(graal|grail|gral)$/.test(typed)) open(); });
}

// Een link naar de vergelijking klapt hem ook open
const openCmp = () => { const d = document.getElementById('vergelijk'); if (d && location.hash === '#vergelijk') { d.open = true; d.scrollIntoView(); } };
openCmp(); addEventListener('hashchange', openCmp);
