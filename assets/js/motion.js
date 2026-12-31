/* motion.js — micro-interactions partagées. Sans dépendance. À charger après common.js (ou seul). */
(function () {
    'use strict';
    const $$ = (s, r = document) => [...r.querySelectorAll(s)];
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const fine = matchMedia('(hover: hover) and (pointer: fine)');
    const EASE = 'cubic-bezier(.2,.8,.2,1)';
    const dur = (ms) => reduced.matches ? 0 : ms;

    /* ---------- FLIP interruptible : repart de la position visible, même en plein vol ---------- */
    function flip(els, change) {
        const before = new Map(els.map(e => [e, e.getBoundingClientRect()]));
        els.forEach(e => e._flip?.cancel());
        change();
        els.forEach(e => {
            const a = before.get(e), b = e.getBoundingClientRect();
            const dx = a.left - b.left, dy = a.top - b.top;
            if (dx || dy) e._flip = e.animate([{ translate: `${dx}px ${dy}px` }, { translate: '0 0' }], { duration: dur(320), easing: EASE });
        });
    }

    /* ---------- Indicateur d'onglet ---------- */
    function indicators() {
        $$('.sidebar-nav, .tabs').forEach(box => {
            let ind = box.querySelector(':scope > .m-ind');
            const on = box.querySelector('.nav-item.active, button.active');
            if (!ind) {
                if (!on || !on.offsetHeight) return;
                ind = document.createElement('span'); ind.className = 'm-ind'; ind.setAttribute('aria-hidden', 'true');
                ind.style.transition = 'none';
                box.prepend(ind); box.classList.add('m-has-ind');
                requestAnimationFrame(() => requestAnimationFrame(() => ind.style.transition = ''));
            }
            if (!on || !on.offsetHeight) { ind.style.opacity = 0; return; }
            const b = box.getBoundingClientRect(), r = on.getBoundingClientRect();
            const x = r.left - b.left - box.clientLeft + box.scrollLeft, y = r.top - b.top - box.clientTop + box.scrollTop;
            Object.assign(ind.style, { opacity: 1, width: r.width + 'px', height: r.height + 'px', transform: `translate(${x}px, ${y}px)` });
        });
    }

    /* ---------- Direction du glissement ---------- */
    let lastIndex = 0;
    function slide(el, x, y) {
        el._slide?.cancel();
        el._slide = el.animate([{ opacity: 0, translate: `${x}px ${y}px` }, { opacity: 1, translate: '0 0' }], { duration: dur(300), easing: EASE });
    }
    function viewChanged() {
        const items = $$('.sidebar-nav .nav-item');
        const i = items.findIndex(n => n.classList.contains('active'));
        const view = document.querySelector('.view-section.active');
        if (i < 0 || !view || i === lastIndex) return;
        closeCard(true);
        slide(view, 0, i > lastIndex ? 28 : -28);
        lastIndex = i;
    }
    document.addEventListener('click', (e) => {
        const tab = e.target.closest('.tabs button, .auth-tab');
        if (!tab) return;
        const box = tab.parentElement, all = $$('button', box);
        const prev = all.findIndex(b => b.classList.contains('active')), next = all.indexOf(tab);
        if (prev === next) return;
        setTimeout(() => {
            let el = box.nextElementSibling;
            while (el && !el.offsetHeight) el = el.nextElementSibling;
            if (el) slide(el, next > prev ? 32 : -32, 0);
        }, 0);
    }, true);

    /* ---------- Projecteur + boutons magnétiques ---------- */
    let magnet = null;
    const release = () => { if (magnet) { magnet.style.translate = ''; magnet = null; } };
    document.addEventListener('pointermove', (e) => {
        if (e.pointerType !== 'mouse') return;
        const card = e.target.closest?.('.kpi-card, .stat-card');
        if (card) {
            const r = card.getBoundingClientRect();
            card.style.setProperty('--mx', e.clientX - r.left + 'px');
            card.style.setProperty('--my', e.clientY - r.top + 'px');
        }
        if (reduced.matches || !fine.matches) return;
        const btn = e.target.closest?.('.btn-primary, .btn-lg');
        if (btn !== magnet) release();
        if (btn && !btn.disabled && !btn.classList.contains('btn-block')) {
            const r = btn.getBoundingClientRect();
            const cl = (v) => Math.max(-4, Math.min(4, v * .12));
            magnet = btn;
            btn.style.translate = `${cl(e.clientX - r.left - r.width / 2)}px ${cl(e.clientY - r.top - r.height / 2)}px`;
        }
    }, { passive: true });
    document.documentElement.addEventListener('pointerleave', release);

    /* ---------- Icônes morphing + boutons extensibles ---------- */
    function icons() {
        const burger = document.getElementById('mobile-toggle');
        if (burger) {
            burger.innerHTML = '<svg class="m-icon m-burger" viewBox="0 0 24 24" aria-hidden="true"><path class="l1" d="M4 6h16"/><path class="l2" d="M4 12h16"/><path class="l3" d="M4 18h16"/></svg>';
            burger.setAttribute('aria-label', 'Menu');
            const side = document.getElementById('sidebar');
            if (side) new MutationObserver(() => {
                const open = side.classList.contains('active') || side.classList.contains('open');
                burger.firstChild.classList.toggle('open', open);
                burger.setAttribute('aria-expanded', open);
            }).observe(side, { attributes: true, attributeFilter: ['class'] });
        }
        const theme = document.querySelector('.topbar .btn-icon[onclick^="Theme.toggle"]');
        if (theme) theme.innerHTML = '<svg class="m-icon m-theme" viewBox="0 0 24 24" aria-hidden="true"><mask id="m-moon"><rect width="24" height="24" fill="#fff" stroke="none"/><circle class="cut" cx="17" cy="7" r="7" fill="#000" stroke="none"/></mask><circle class="core" cx="12" cy="12" r="9" mask="url(#m-moon)" stroke="none"/><path class="rays" d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>';
        $$('.topbar-right .btn-icon[title]').forEach(b => {
            const label = document.createElement('span'); label.className = 'm-label';
            label.textContent = b.title.replace(/\s*\(.*\)$/, '');
            b.setAttribute('aria-label', b.title); b.removeAttribute('title');
            b.classList.add('m-expand'); b.append(label);
        });
    }

    /* ---------- Tri animé ---------- */
    function cellValue(tr, i) {
        const t = (tr.cells[i]?.textContent || '').trim();
        const d = t.match(/^(\d{2})\/(\d{2})\/(\d{4})/);
        if (d) return +(d[3] + d[2] + d[1]);
        const n = t.replace(/[\s\u00a0\u202f]/g, '').replace(/(TND|%|\/20)$/, '').replace(',', '.');
        return /^-?\d+(\.\d+)?$/.test(n) ? +n : t;
    }
    function sortBy(th) {
        const table = th.closest('table'), body = table.tBodies[0], i = th.cellIndex;
        const desc = th.getAttribute('aria-sort') === 'ascending';
        $$('th', table).forEach(h => h.removeAttribute('aria-sort'));
        th.setAttribute('aria-sort', desc ? 'descending' : 'ascending');
        const rows = [...body.rows];
        if (rows.some(r => [...r.cells].some(c => c.colSpan > 1 || c.rowSpan > 1))) return;
        const sorted = [...rows].sort((a, b) => {
            const x = cellValue(a, i), y = cellValue(b, i);
            const c = typeof x === 'number' && typeof y === 'number' ? x - y : String(x).localeCompare(String(y), 'fr', { numeric: true });
            return desc ? -c : c;
        });
        flip(rows, () => body.append(...sorted));
    }
    function markSortable() {
        $$('.data-table thead th:not([data-sort])').forEach(th => {
            const t = th.textContent.trim();
            if (!t || /^actions?$/i.test(t) || th.querySelector('input')) return;
            th.dataset.sort = ''; th.tabIndex = 0;
        });
    }
    document.addEventListener('click', (e) => { const th = e.target.closest('th[data-sort]'); if (th) sortBy(th); });
    document.addEventListener('keydown', (e) => {
        if ((e.key === 'Enter' || e.key === ' ') && e.target.matches?.('th[data-sort]')) { e.preventDefault(); sortBy(e.target); }
    });

    /* ---------- Glisser-déposer des indicateurs (ordre mémorisé) ---------- */
    const keyOf = (c) => c.querySelector('p')?.textContent.trim() || '';
    const storeKey = (grid) => `kpi-order:${location.pathname}:${grid.id || grid.closest('[id]')?.id}`;
    const save = (grid) => { try { localStorage.setItem(storeKey(grid), JSON.stringify([...grid.children].map(keyOf))); } catch (e) {} };
    function restoreOrder() {
        $$('.kpi-grid').forEach(grid => {
            let order; try { order = JSON.parse(localStorage.getItem(storeKey(grid))); } catch (e) {}
            const cards = [...grid.children];
            cards.forEach(c => c.tabIndex = 0);
            if (!order || drag) return;
            const rank = (c) => { const i = order.indexOf(keyOf(c)); return i < 0 ? 99 : i; };
            const sorted = [...cards].sort((a, b) => rank(a) - rank(b));
            if (sorted.some((c, i) => c !== cards[i])) grid.append(...sorted);
        });
    }
    let drag = null;
    function startDrag() {
        if (!drag || drag.active) return;
        drag.active = true;
        drag.card._flip?.cancel();
        drag.card.classList.add('m-dragging');
    }
    document.addEventListener('pointerdown', (e) => {
        const card = e.target.closest('.kpi-grid > .kpi-card');
        if (!card || e.button || e.target.closest('a, button, input, select')) return;
        const r = card.getBoundingClientRect();
        drag = { card, x: e.clientX, y: e.clientY, ox: e.clientX - r.left, oy: e.clientY - r.top, id: e.pointerId, active: false };
        if (e.pointerType === 'touch') drag.hold = setTimeout(startDrag, 260);   // appui long sur mobile
    });
    document.addEventListener('pointermove', (e) => {
        if (!drag || e.pointerId !== drag.id) return;
        const moved = Math.hypot(e.clientX - drag.x, e.clientY - drag.y);
        if (!drag.active) {
            if (e.pointerType === 'touch') { if (moved > 8) endDrag(); return; }
            if (moved < 6) return;
            startDrag();
        }
        const { card } = drag, grid = card.parentElement;
        const over = [...grid.children].find(c => {
            if (c === card) return false;
            const r = c.getBoundingClientRect();
            return e.clientX > r.left && e.clientX < r.right && e.clientY > r.top && e.clientY < r.bottom;
        });
        if (over && over !== drag.over) {
            const cards = [...grid.children];
            card.style.translate = '';
            flip(cards.filter(c => c !== card), () => cards.indexOf(card) < cards.indexOf(over) ? over.after(card) : over.before(card));
        }
        drag.over = over;
        card.style.translate = '';
        const r = card.getBoundingClientRect();
        card.style.translate = `${e.clientX - drag.ox - r.left}px ${e.clientY - drag.oy - r.top}px`;
    });
    function endDrag() {
        if (!drag) return;
        const { card, active, hold } = drag; clearTimeout(hold); drag = null;
        if (!active) return;
        flip([card], () => { card.style.translate = ''; card.classList.remove('m-dragging'); });
        save(card.parentElement);
        const eat = (e) => { e.stopPropagation(); e.preventDefault(); };
        addEventListener('click', eat, { capture: true, once: true });
        setTimeout(() => removeEventListener('click', eat, true), 0);
    }
    document.addEventListener('pointerup', endDrag);
    document.addEventListener('pointercancel', endDrag);
    document.addEventListener('touchmove', (e) => { if (drag?.active) e.preventDefault(); }, { passive: false });
    document.addEventListener('keydown', (e) => {   // clavier : Alt + flèches
        const card = e.target.closest?.('.kpi-grid > .kpi-card');
        const step = { ArrowLeft: -1, ArrowUp: -1, ArrowRight: 1, ArrowDown: 1 }[e.key];
        if (!card || !e.altKey || !step) return;
        e.preventDefault();
        move(card, step); card.focus();
    });

    /* ---------- Cartes extensibles (translate + clip-path : aucun recalcul de mise en page par image) ---------- */
    const svg = (d) => `<svg class="m-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="${d}"/></svg>`;
    const GROW = svg('M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7'), SHUT = svg('M6 6l12 12M18 6L6 18');
    let open = null;
    function from(r, to) {
        const right = Math.max(0, to.width - r.width), bottom = Math.max(0, to.height - r.height);
        return { translate: `${r.left - to.left}px ${r.top - to.top}px`, clipPath: `inset(0px ${right}px ${bottom}px 0px round 14px)` };
    }
    const FULL = { translate: '0px 0px', clipPath: 'inset(0px 0px 0px 0px round 14px)' };
    function openCard(card, btn) {
        closeCard(true);
        const r = card.getBoundingClientRect();
        const ghost = card.cloneNode(false); ghost.removeAttribute('id'); ghost.style.visibility = 'hidden'; ghost.style.height = r.height + 'px';
        card.after(ghost);
        const veil = document.createElement('div'); veil.className = 'm-backdrop'; document.body.append(veil);
        veil.onclick = () => closeCard();
        card.classList.add('m-open');
        card.setAttribute('role', 'dialog'); card.setAttribute('aria-modal', 'true');
        card.setAttribute('aria-label', card.querySelector('h3')?.textContent || 'Détail');
        card._grow = card.animate([from(r, card.getBoundingClientRect()), FULL], { duration: dur(320), easing: EASE });
        requestAnimationFrame(() => veil.classList.add('on'));
        btn.innerHTML = SHUT; btn.setAttribute('aria-label', 'Réduire'); btn.focus();
        open = { card, ghost, veil, btn };
    }
    function closeCard(instant) {
        if (!open || (open.closing && !instant)) return;
        const current = open, { card, ghost, veil, btn } = current;
        current.closing = true;
        const now = getComputedStyle(card);   // état visible, même en cours d'ouverture
        const start = { translate: now.translate === 'none' ? FULL.translate : now.translate, clipPath: now.clipPath === 'none' ? FULL.clipPath : now.clipPath };
        const done = () => {
            if (open !== current) return;
            open = null;
            card._grow?.cancel();
            card.classList.remove('m-open');
            ['role', 'aria-modal', 'aria-label'].forEach(a => card.removeAttribute(a));
            ghost.remove(); veil.remove(); btn.innerHTML = GROW; btn.setAttribute('aria-label', 'Agrandir');
            if (!instant) btn.focus();
        };
        card._grow?.cancel();
        veil.classList.remove('on');
        if (instant) return done();
        const full = card.getBoundingClientRect(), ms = dur(220);   // sortie plus rapide que l'entrée
        card._grow = card.animate([start, from(ghost.getBoundingClientRect(), full)], { duration: ms, easing: EASE, fill: 'forwards' });
        setTimeout(done, ms);
    }
    function growButtons() {
        $$('.view-section .card > .panel-title').forEach(title => {
            if (title.querySelector('.m-grow')) return;
            const b = document.createElement('button');
            b.type = 'button'; b.className = 'm-grow'; b.innerHTML = GROW; b.setAttribute('aria-label', 'Agrandir');
            b.onclick = () => open?.card === title.parentElement ? closeCard() : openCard(title.parentElement, b);
            title.append(b);
        });
    }
    document.addEventListener('keydown', (e) => {
        if (!open) return;
        if (e.key === 'Escape') return closeCard();
        if (e.key !== 'Tab') return;   // le focus reste dans la carte
        const f = $$('button, a[href], input, select, textarea, [tabindex="0"]', open.card).filter(x => !x.disabled && x.offsetParent !== null);
        const first = f[0], last = f[f.length - 1];
        if (!open.card.contains(document.activeElement) || document.activeElement === (e.shiftKey ? first : last)) {
            e.preventDefault(); (e.shiftKey ? last : first)?.focus();
        }
    });

    /* ---------- Réorganiser sans glisser (WCAG 2.5.7) ---------- */
    function move(card, step) {
        const other = step < 0 ? card.previousElementSibling : card.nextElementSibling;
        if (!other) return;
        flip([...card.parentElement.children], () => step < 0 ? other.before(card) : other.after(card));
        save(card.parentElement);
    }
    function reorderControls() {
        $$('.kpi-grid').forEach(grid => {
            if (grid.children.length < 2) return;
            let t = grid.previousElementSibling;
            if (!t?.classList.contains('m-reorder')) {
                t = document.createElement('button');
                t.type = 'button'; t.className = 'm-reorder'; t.textContent = 'Réorganiser'; t.setAttribute('aria-pressed', 'false');
                t.onclick = () => {
                    const on = grid.classList.toggle('m-editing');
                    t.textContent = on ? 'Terminer' : 'Réorganiser'; t.setAttribute('aria-pressed', on);
                };
                grid.before(t);
            }
            [...grid.children].forEach(card => {
                if (card.querySelector('.m-moves')) return;
                const bar = document.createElement('div'); bar.className = 'm-moves';
                [[-1, 'Déplacer avant', 'M15 6l-6 6 6 6'], [1, 'Déplacer après', 'M9 6l6 6-6 6']].forEach(([step, label, d]) => {
                    const b = document.createElement('button');
                    b.type = 'button'; b.innerHTML = svg(d); b.setAttribute('aria-label', `${label} : ${keyOf(card)}`);
                    b.onclick = (e) => { e.stopPropagation(); move(card, step); b.focus(); };
                    bar.append(b);
                });
                card.append(bar);
            });
        });
    }

    /* ---------- Suppression avec annulation ---------- */
    const pending = new Set();
    let lastBtn = null;
    document.addEventListener('click', (e) => { const b = e.target.closest('[onclick]'); if (b && !b.closest('.m-undo')) lastBtn = b; }, true);
    function rowOf(btn) {
        const direct = btn.closest('tr, li');
        if (direct) return direct;
        for (let el = btn.parentElement; el && !el.matches('.view-section, body'); el = el.parentElement) {
            if (el.className && [...el.parentElement.children].some(s => s !== el && s.className === el.className)) return el;
        }
        return null;
    }
    const sig = (btn, row) => [btn.closest('[id]')?.id, btn.getAttribute('onclick'), row.textContent.replace(/\s+/g, '')].join('|');
    function rehide() {
        if (!pending.size) return;
        $$('.view-section [onclick]').forEach(b => {
            const row = rowOf(b);
            if (!row || row.classList.contains('m-gone')) return;
            const p = [...pending].find(p => p.sig === sig(b, row));
            if (p) { row.classList.add('m-gone'); p.rows.add(row); }
        });
    }
    const siblings = (row) => [...row.parentElement.children].filter(c => c !== row);
    function remove(message, commit, after) {
        const btn = lastBtn, row = btn?.isConnected ? rowOf(btn) : null;
        const p = { sig: row ? sig(btn, row) : null, rows: new Set(row ? [row] : []), left: 6000 };
        pending.add(p);
        if (row) {
            p.out = row.animate([{ opacity: 1, translate: '0 0' }, { opacity: 0, translate: '-40px 0' }], { duration: dur(220), easing: EASE, fill: 'forwards' });
            p.out.onfinish = () => flip(siblings(row), () => row.classList.add('m-gone'));
        }
        let c = document.querySelector('.toast-container');
        if (!c) { c = document.createElement('div'); c.className = 'toast-container'; document.body.append(c); }
        const t = document.createElement('div');
        t.className = 'toast warning m-undo'; t.setAttribute('role', 'status');
        t.innerHTML = '<span></span><button type="button">Annuler</button><i class="m-bar"></i>';
        const name = row?.cells?.[0]?.textContent.trim();
        t.firstChild.textContent = name ? `${message} (${name.slice(0, 40)})` : message;
        c.append(t); setTimeout(() => t.classList.add('show'), 10);
        const bar = t.querySelector('.m-bar').animate([{ transform: 'scaleX(1)' }, { transform: 'scaleX(0)' }], { duration: p.left, fill: 'forwards' });
        let timer, started;
        const close = () => { clearTimeout(timer); pending.delete(p); bar.cancel(); t.classList.remove('show'); setTimeout(() => t.remove(), 300); };
        const restore = () => p.rows.forEach(r => {
            if (!r.isConnected) return;
            const x = getComputedStyle(r).translate, o = getComputedStyle(r).opacity;
            const hidden = r.classList.contains('m-gone');
            p.out?.cancel();
            flip(siblings(r), () => r.classList.remove('m-gone'));
            r.animate([{ opacity: hidden ? 0 : o, translate: hidden || x === 'none' ? '-40px 0' : x }, { opacity: 1, translate: '0 0' }], { duration: dur(280), easing: EASE });
        });
        p.commit = async () => {
            if (!pending.has(p)) return;
            close();
            try { await commit(); if (after) await after(); }
            catch (e) { restore(); window.UI?.fail(e); }
        };
        p.undo = () => { if (!pending.has(p)) return; close(); restore(); };
        t.querySelector('button').onclick = p.undo;
        // le délai ne dépend pas de l'animation de la barre ; pause au survol / focus
        const go = () => { if (!pending.has(p)) return; clearTimeout(timer); started = Date.now(); timer = setTimeout(p.commit, p.left); bar.play(); };
        const hold = () => { if (!timer) return; clearTimeout(timer); timer = null; p.left -= Date.now() - started; bar.pause(); };
        go();
        t.addEventListener('pointerenter', hold); t.addEventListener('pointerleave', go);
        t.addEventListener('focusin', hold); t.addEventListener('focusout', go);
    }
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z' && !e.target.matches('input, textarea, select, [contenteditable]')) {
            const p = [...pending].pop(); if (p) { e.preventDefault(); p.undo(); }
        }
    });
    // Quitter la page confirme les suppressions en attente
    addEventListener('pagehide', () => [...pending].forEach(p => p.commit()));

    /* ---------- Démarrage ---------- */
    let queued = false;
    function refresh() {
        if (queued) return;
        queued = true;
        requestAnimationFrame(() => { queued = false; markSortable(); restoreOrder(); reorderControls(); growButtons(); rehide(); viewChanged(); indicators(); });
    }
    icons();
    lastIndex = Math.max(0, $$('.sidebar-nav .nav-item').findIndex(n => n.classList.contains('active')));
    new MutationObserver(refresh).observe(document.body, { subtree: true, childList: true, attributes: true, attributeFilter: ['class'] });
    addEventListener('resize', refresh);
    document.fonts?.ready.then(refresh);
    refresh();

    window.Motion = { remove, flip };
})();
