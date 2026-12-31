/* Outils communs : recherche de rubrique, filtre et export des tableaux, mode nuit, impression. */
(function () {
  'use strict';
  const el = (tag, props = {}) => Object.assign(document.createElement(tag), props);
  const norm = s => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
  const night = document.querySelector('link[href*="midnight.css"]');
  const setNight = on => {
    document.documentElement.classList.toggle('nuit', on);
    if (night) night.disabled = !on;
    try { localStorage.setItem('hb_nuit', on ? '1' : '0'); } catch (e) {}
  };
  let saved = null;
  try { saved = localStorage.getItem('hb_nuit'); } catch (e) {}
  setNight(saved === '1');

  const dlg = el('dialog', { className: 'hb-dlg' });
  const q = el('input', { type: 'search', placeholder: 'Aller à une rubrique…' });
  q.setAttribute('aria-label', 'Chercher une rubrique');
  const list = el('div');
  const close = el('button', { type: 'button', textContent: 'Fermer', onclick: () => dlg.close() });
  dlg.append(q, list, close);
  function fill() {
    list.replaceChildren(...[...document.querySelectorAll('.nav-item[data-target], .nav-item[data-view]')]
      .map(a => [a, a.textContent.replace(/\s+\d+\s*$/, '').trim()])
      .filter(([, t]) => norm(t).includes(norm(q.value)))
      .map(([a, t]) => el('button', { type: 'button', textContent: t, onclick: () => { dlg.close(); a.click(); } })));
  }
  const open = () => { q.value = ''; fill(); dlg.showModal(); q.focus(); };
  q.addEventListener('input', fill);
  q.addEventListener('keydown', e => { if (e.key === 'Enter' && list.firstChild) list.firstChild.click(); });
  document.addEventListener('keydown', e => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); if (!dlg.open) open(); }
  });

  const dock = el('div', { className: 'hb-dock' });
  dock.append(
    el('button', { type: 'button', textContent: 'Rubriques', title: 'Ctrl+K', onclick: open }),
    el('button', { type: 'button', textContent: 'Mode nuit', onclick: () => setNight(!document.documentElement.classList.contains('nuit')) }),
    el('button', { type: 'button', textContent: 'Imprimer', onclick: () => window.print() })
  );
  document.body.append(dock, dlg);

  function exportCsv(table) {
    const head = [...(table.tHead?.rows[0]?.cells || [])].map(c => norm(c.textContent));
    const rows = [...table.rows].filter(r => !r.hidden).map(r => [...r.cells]
      .filter((c, i) => !/^actions?$/.test(head[i] || ''))
      .map(c => {
        let v = c.innerText.trim();
        if (/^[=+\-@]/.test(v)) v = "'" + v; // évite l'exécution de formules dans Excel
        return '"' + v.replace(/"/g, '""') + '"';
      }).join(';'));
    const url = URL.createObjectURL(new Blob(['\ufeff' + rows.join('\r\n')], { type: 'text/csv;charset=utf-8' }));
    el('a', { href: url, download: 'export.csv' }).click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  }
  const filter = (table, text) => [...table.tBodies].forEach(b => [...b.rows].forEach(r => { r.hidden = !norm(r.textContent).includes(norm(text)); }));
  function equip() {
    document.querySelectorAll('table').forEach(t => {
      if (t.hbBar?.isConnected) { if (t.hbBar.input.value) filter(t, t.hbBar.input.value); return; }
      if (!t.tHead || t.closest('.bulletin-sheet')) return;
      const bar = el('div', { className: 'hb-bar' });
      bar.input = el('input', { type: 'search', placeholder: 'Filtrer ce tableau…' });
      bar.input.setAttribute('aria-label', 'Filtrer ce tableau');
      bar.input.addEventListener('input', () => filter(t, bar.input.value));
      bar.append(bar.input, el('button', { type: 'button', textContent: 'Exporter (CSV)', onclick: () => exportCsv(t) }));
      t.hbBar = bar;
      t.before(bar);
    });
  }
  let timer;
  new MutationObserver(() => { clearTimeout(timer); timer = setTimeout(equip, 150); }).observe(document.body, { childList: true, subtree: true });
  equip();
})();
