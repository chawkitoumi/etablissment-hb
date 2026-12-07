/* assets/js/common.js — utilitaires partagés par les espaces enseignant / élève / parent / comptable */
(function () {
    'use strict';

    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const $  = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => [...r.querySelectorAll(s)];
    const icons = () => { if (window.lucide) window.lucide.createIcons(); };

    const fmtTND  = (n) => `${Number(n || 0).toLocaleString('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: 3 })} TND`;
    const fmtDate = (d) => { if (!d) return '—'; const x = new Date(String(d).replace(' ', 'T')); return isNaN(x) ? esc(d) : x.toLocaleDateString('fr-FR'); };
    const fmtNote = (n) => (n === null || n === undefined || n === '') ? '—' : Number(n).toLocaleString('fr-FR', { maximumFractionDigits: 2 });
    const todayISO = () => new Date().toISOString().slice(0, 10);
    const monthLabel = (ym) => { const [y, m] = ym.split('-'); return ['Jan','Fév','Mar','Avr','Mai','Juin','Juil','Août','Sep','Oct','Nov','Déc'][+m - 1] + ' ' + y.slice(2); };

    /** Appel API : renvoie le JSON, lève une Error avec le message serveur en cas d'échec. */
    async function api(url, options = {}) {
        const opts = Object.assign({ credentials: 'same-origin', headers: {} }, options);
        if (opts.body && typeof opts.body !== 'string') {
            opts.body = JSON.stringify(opts.body);
            opts.headers['Content-Type'] = 'application/json';
        }
        let res;
        try { res = await fetch(url, opts); } catch (e) { throw new Error('Serveur injoignable.'); }
        if (res.status === 401) { window.location.href = '/pages/welcome.php'; throw new Error('Session expirée.'); }
        let data = null;
        try { data = await res.json(); } catch (e) { throw new Error('Réponse invalide du serveur.'); }
        if (!res.ok || (data && data.success === false)) throw new Error((data && data.error) || 'Erreur serveur.');
        return data;
    }
    const post = (url, body) => api(url, { method: 'POST', body });
    const put  = (url, body) => api(url, { method: 'PUT', body });
    const del  = (url) => api(url, { method: 'DELETE' });

    function showToast(message, type = 'success') {
        let c = $('.toast-container');
        if (!c) { c = document.createElement('div'); c.className = 'toast-container'; document.body.appendChild(c); }
        const t = document.createElement('div');
        t.className = `toast ${type}`;
        const ic = type === 'success' ? 'check-circle' : (type === 'warning' ? 'alert-triangle' : 'alert-circle');
        t.innerHTML = `<i data-lucide="${ic}"></i><span>${esc(message)}</span>`;
        c.appendChild(t); icons();
        setTimeout(() => t.classList.add('show'), 10);
        setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 300); }, 3800);
    }
    const fail = (e) => showToast(e && e.message ? e.message : 'Erreur', 'error');

    const openModal  = (id) => { const m = document.getElementById(id); if (m) m.classList.add('active'); };
    const closeModal = (id) => { const m = document.getElementById(id); if (m) m.classList.remove('active'); };

    /** Confirmation simple (évite les suppressions accidentelles). */
    const confirmAction = (msg) => window.confirm(msg);

    const STATUS = {
        VALIDE: ['success', 'Validé'], ANNULE: ['danger', 'Annulé'], ACTIF: ['success', 'Actif'],
        EN_ATTENTE: ['warning', 'En attente'], ACCEPTEE: ['success', 'Acceptée'], REFUSEE: ['danger', 'Refusée'],
        OUVERTE: ['warning', 'Ouverte'], EN_COURS: ['info', 'En cours'], RESOLUE: ['success', 'Résolue'], FERMEE: ['muted', 'Fermée'],
        ABSENT: ['danger', 'Absent'], RETARD: ['warning', 'Retard'],
    };
    const badge = (s) => { const [c, l] = STATUS[s] || ['muted', s || '—']; return `<span class="status-badge ${c}">${esc(l)}</span>`; };

    const MODES = { ESPECES: 'Espèces', VIREMENT: 'Virement', MOBILE_MONEY: 'Mobile money', CHEQUE: 'Chèque' };
    const CATS  = { SALAIRES: 'Salaires', FOURNITURES: 'Fournitures', MAINTENANCE: 'Maintenance', ELECTRICITE_EAU: 'Électricité / Eau', TRANSPORT: 'Transport', AUTRE: 'Autre' };

    const noteClass = (n) => { if (n === null || n === undefined || n === '') return ''; n = +n; return n >= 14 ? 'text-green' : (n >= 10 ? '' : 'text-red'); };

    /** Navigation par onglets : data-target → #view-<target>. `hooks[target]()` est appelé à l'affichage. */
    function setupNav(titles, hooks = {}) {
        const items = $$('.nav-item[data-target]');
        const show = (target) => {
            items.forEach(n => n.classList.toggle('active', n.dataset.target === target));
            $$('.view-section').forEach(v => v.classList.remove('active'));
            const v = document.getElementById('view-' + target);
            if (v) v.classList.add('active');
            const t = $('#page-title'); if (t && titles[target]) t.textContent = titles[target];
            if (window.innerWidth <= 768) $('#sidebar')?.classList.remove('active');
            if (hooks[target]) Promise.resolve(hooks[target]()).catch(fail);
            icons();
        };
        items.forEach(it => it.addEventListener('click', (e) => { e.preventDefault(); show(it.dataset.target); }));
        $('#mobile-toggle')?.addEventListener('click', () => $('#sidebar').classList.toggle('active'));
        document.addEventListener('click', (e) => { if (e.target.classList?.contains('modal-overlay')) e.target.classList.remove('active'); });
        window.goTo = show;
        return show;
    }

    /** Tableau HTML. cols = [{h:'Titre', r:(row)=>html}] */
    function table(cols, rows, empty = 'Aucune donnée.') {
        if (!rows || !rows.length) return `<div class="empty-state">${esc(empty)}</div>`;
        return `<table class="data-table"><thead><tr>${cols.map(c => `<th>${esc(c.h)}</th>`).join('')}</tr></thead>
                <tbody>${rows.map((r, i) => `<tr>${cols.map(c => `<td>${c.r(r, i)}</td>`).join('')}</tr>`).join('')}</tbody></table>`;
    }

    /** Histogramme simple en CSS (classes .chart-bars / .chart-bar existantes). */
    function barChart(items, { valueFmt = (v) => v, max = null } = {}) {
        if (!items.length) return '<div style="padding:28px;text-align:center;color:var(--text-muted)">Pas encore de données.</div>';
        const m = max || Math.max(...items.map(i => i.value), 1);
        return `<div class="chart-bars">${items.map(i => {
            const h = Math.max(4, Math.round(i.value / m * 100));
            return `<div class="chart-bar-wrap"><div class="chart-bar" style="height:${h}%"><span class="chart-bar-value">${esc(valueFmt(i.value))}</span></div><span class="chart-bar-label">${esc(i.label)}</span></div>`;
        }).join('')}</div>`;
    }

    /** Imprime un fragment HTML (reçu, bulletin…) — l'utilisateur peut « Enregistrer en PDF ». */
    function printHtml(html) {
        let z = document.getElementById('print-zone');
        if (!z) { z = document.createElement('div'); z.id = 'print-zone'; document.body.appendChild(z); }
        z.innerHTML = html;
        document.body.classList.add('printing-doc');
        const done = () => { document.body.classList.remove('printing-doc'); z.innerHTML = ''; window.removeEventListener('afterprint', done); };
        window.addEventListener('afterprint', done);
        window.print();
    }


    /** Grille hebdomadaire d'emploi du temps. rows: {jour, heure_debut, heure_fin, matiere, enseignant?, classe?, salle?} */
    function timetableGrid(rows, { empty = "Pas d'emploi du temps pour le moment." } = {}) {
        if (!rows || !rows.length) return `<div class="empty-state">${esc(empty)}</div>`;
        const DAYS = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
        const today = DAYS[(new Date().getDay() + 6) % 7];
        const hh = (r) => String(r.heure_debut).slice(0, 5);
        const slots = [...new Map(rows.map(r => [hh(r), String(r.heure_fin).slice(0, 5)])).entries()].sort((a, b) => a[0].localeCompare(b[0]));
        const days = DAYS.filter(d => d !== 'Samedi' || rows.some(r => r.jour === 'Samedi'));
        let h = `<div class="tt-wrap"><div class="tt-grid" style="grid-template-columns:90px repeat(${days.length},minmax(130px,1fr))"><div class="tt-corner"></div>`;
        days.forEach(d => h += `<div class="tt-day" ${d === today ? 'style="box-shadow:0 0 0 3px #e9d5ff"' : ''}>${d}${d === today ? ' •' : ''}</div>`);
        slots.forEach(([d0, f]) => {
            h += `<div class="tt-hour">${d0}<br>${f}</div>`;
            days.forEach(d => {
                const c = rows.find(r => r.jour === d && hh(r) === d0);
                h += c ? `<div class="tt-cell filled"><strong>${esc(c.matiere || '')}</strong>${c.classe ? `<small>${esc(c.classe)}</small>` : ''}${c.enseignant ? `<small>${esc(c.enseignant)}</small>` : ''}<small>${esc(c.salle || '')}</small></div>` : '<div class="tt-cell"></div>';
            });
        });
        return h + '</div></div>';
    }

    /** Télécharge un CSV (séparateur ; + BOM pour Excel). */
    function downloadCSV(filename, headers, rows) {
        const q = (v) => '"' + String(v ?? '').replace(/"/g, '""') + '"';
        const csv = '\uFEFF' + [headers, ...rows].map(r => r.map(q).join(';')).join('\r\n');
        const a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
        a.download = filename; document.body.appendChild(a); a.click(); a.remove();
    }

    window.UI = { printHtml, downloadCSV, esc, $, $$, icons, fmtTND, fmtDate, fmtNote, todayISO, monthLabel, api, post, put, del, showToast, fail,
                  openModal, closeModal, confirmAction, badge, MODES, CATS, noteClass, setupNav, table, barChart, timetableGrid };
    window.showToast = showToast;
})();
