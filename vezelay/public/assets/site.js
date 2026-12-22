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

// Bootje dat met je mee de rivier afzakt
const boat = document.querySelector('.boat'), cells = [...document.querySelectorAll('.river li svg')];
if (boat && cells.length) {
  const sec = boat.closest('.river'), bez = (a, b, c, d, t) => (1 - t) ** 3 * a + 3 * (1 - t) ** 2 * t * b + 3 * (1 - t) * t * t * c + t ** 3 * d;
  const at = q => { // plek op de getekende rivier, q loopt van 0 tot 7
    const i = Math.min(cells.length - 1, Math.floor(q)), u = q - i, h = u < .5 ? 0 : 1, t = u * 2 - h;
    const x = bez(0, 18, 32, 50, t) / 100 + h / 2, y = bez(30, h ? 56 : 4, h ? 56 : 4, 30, t) / 60, s = cells[i], r = s.getBoundingClientRect(), o = sec.getBoundingClientRect();
    return getComputedStyle(s).transform === 'none' ? [r.left - o.left + x * r.width, r.top - o.top + y * r.height] : [r.left - o.left + (1 - y) * r.width, r.top - o.top + x * r.height];
  };
  let busy = false;
  const move = () => {
    busy = false; const o = cells[0].closest('ol').getBoundingClientRect(), H = innerHeight;
    const p = Math.max(.01, Math.min(.985, (H * .85 - o.top) / (H * .6 + o.height))), q = p * cells.length, [x, y] = at(q), [a, b] = at(Math.min(cells.length - .01, q + .06));
    boat.style.transform = `translate(${x}px,${y}px) rotate(${Math.atan2(b - y, a - x)}rad)`;
  };
  boat.hidden = false; move();
  addEventListener('scroll', () => { if (!busy) { busy = true; requestAnimationFrame(move); } }, { passive: true }); addEventListener('resize', move);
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
