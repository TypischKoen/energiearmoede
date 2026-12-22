// Eerst vragen, dan pas doen
document.addEventListener('click', e => { const b = e.target.closest('[data-confirm]'); if (b && !confirm(b.dataset.confirm)) e.preventDefault(); });
// Waarschuwen als je wegklikt zonder op te slaan
for (const f of document.querySelectorAll('[data-guard]')) { let dirty = false; f.addEventListener('input', () => dirty = true); f.addEventListener('submit', () => dirty = false); addEventListener('beforeunload', e => { if (dirty) e.preventDefault(); }); }
