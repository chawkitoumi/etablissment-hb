/* assets/js/charts.js — mini bibliothèque de graphiques SVG (sans dépendance, animée en CSS) */
(function (root) {
    'use strict';
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const PALETTE = ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#06b6d4', '#ec4899', '#8b5cf6', '#84cc16'];
    let uid = 0;
    const nice = (max) => { if (max <= 0) return 1; const p = Math.pow(10, Math.floor(Math.log10(max))); const n = max / p; return (n <= 1 ? 1 : n <= 2 ? 2 : n <= 5 ? 5 : 10) * p; };
    const fmt = (n) => { n = +n; return Math.abs(n) >= 1000 ? (n / 1000).toLocaleString('fr-FR', { maximumFractionDigits: 1 }) + 'k' : n.toLocaleString('fr-FR', { maximumFractionDigits: 1 }); };
    const empty = (msg = 'Pas encore de données') => `<div class="chart-empty">${esc(msg)}</div>`;

    /** Courbes / aires lissées. series: [{name,color,data:[...]}] */
    function area(labels, series, o = {}) {
        if (!labels.length || !series.length) return empty(o.empty);
        const W = 560, H = o.height || 230, pl = 44, pr = 14, pt = 16, pb = 30, id = 'g' + (++uid);
        const all = series.flatMap(s => s.data.filter(v => v !== null && v !== undefined));
        if (!all.length) return empty(o.empty);
        const top = o.max || nice(Math.max(...all, 1)), min = o.min ?? 0;
        const x = (i) => pl + (labels.length === 1 ? (W - pl - pr) / 2 : i * (W - pl - pr) / (labels.length - 1));
        const y = (v) => pt + (H - pt - pb) * (1 - (v - min) / (top - min || 1));
        let g = '';
        for (let i = 0; i <= 4; i++) { const v = min + (top - min) * i / 4, yy = y(v); g += `<line x1="${pl}" x2="${W - pr}" y1="${yy}" y2="${yy}" class="ch-grid"/><text x="${pl - 8}" y="${yy + 4}" class="ch-ax" text-anchor="end">${fmt(v)}</text>`; }
        const step = Math.ceil(labels.length / 8);
        labels.forEach((l, i) => { if (i % step === 0 || i === labels.length - 1) g += `<text x="${x(i)}" y="${H - 8}" class="ch-ax" text-anchor="middle">${esc(l)}</text>`; });
        let paths = '', defs = '';
        series.forEach((s, k) => {
            const c = s.color || PALETTE[k % PALETTE.length];
            const pts = s.data.map((v, i) => v === null || v === undefined ? null : [x(i), y(v), v, i]).filter(Boolean);
            if (!pts.length) return;
            let d = `M${pts[0][0]},${pts[0][1]}`;
            for (let i = 1; i < pts.length; i++) { const [x0, y0] = pts[i - 1], [x1, y1] = pts[i], cx = (x0 + x1) / 2; d += ` C${cx},${y0} ${cx},${y1} ${x1},${y1}`; }
            defs += `<linearGradient id="${id}-${k}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="${c}" stop-opacity=".28"/><stop offset="1" stop-color="${c}" stop-opacity="0"/></linearGradient>`;
            if (o.fill !== false) paths += `<path d="${d} L${pts[pts.length - 1][0]},${y(min)} L${pts[0][0]},${y(min)} Z" fill="url(#${id}-${k})" class="ch-fade"/>`;
            paths += `<path d="${d}" fill="none" stroke="${c}" stroke-width="2.6" stroke-linecap="round" class="ch-draw" pathLength="1"/>`;
            pts.forEach(([px, py, v, i]) => { paths += `<circle cx="${px}" cy="${py}" r="4" fill="#fff" stroke="${c}" stroke-width="2.4" class="ch-dot"><title>${esc(s.name ? s.name + ' — ' : '')}${esc(labels[i])} : ${esc(o.unit ? v.toLocaleString('fr-FR') + ' ' + o.unit : v)}</title></circle>`; });
        });
        const legend = series.length > 1 ? `<div class="chart-legend">${series.map((s, k) => `<span><i style="background:${s.color || PALETTE[k % PALETTE.length]}"></i>${esc(s.name)}</span>`).join('')}</div>` : '';
        return `${legend}<svg viewBox="0 0 ${W} ${H}" class="ch-svg" role="img"><defs>${defs}</defs>${g}${paths}</svg>`;
    }

    /** Barres verticales groupées. */
    function bars(labels, series, o = {}) {
        if (!labels.length || !series.length) return empty(o.empty);
        const W = 560, H = o.height || 230, pl = 44, pr = 10, pt = 16, pb = 34;
        const top = o.max || nice(Math.max(...series.flatMap(s => s.data), 1));
        const gw = (W - pl - pr) / labels.length, bw = Math.min(34, gw * 0.72 / series.length);
        const y = (v) => pt + (H - pt - pb) * (1 - v / top);
        let g = '';
        for (let i = 0; i <= 4; i++) { const v = top * i / 4, yy = y(v); g += `<line x1="${pl}" x2="${W - pr}" y1="${yy}" y2="${yy}" class="ch-grid"/><text x="${pl - 8}" y="${yy + 4}" class="ch-ax" text-anchor="end">${fmt(v)}</text>`; }
        labels.forEach((l, i) => {
            const cx = pl + gw * i + gw / 2;
            g += `<text x="${cx}" y="${H - 12}" class="ch-ax" text-anchor="middle">${esc(String(l).length > 9 ? String(l).slice(0, 8) + '…' : l)}</text>`;
            series.forEach((s, k) => {
                const v = +s.data[i] || 0, c = s.color || PALETTE[k % PALETTE.length], bx = cx - (bw * series.length) / 2 + k * bw, by = y(v);
                g += `<rect x="${bx + 1}" y="${by}" width="${bw - 2}" height="${Math.max(0, y(0) - by)}" rx="5" fill="${c}" class="ch-bar" style="animation-delay:${i * 40}ms"><title>${esc(s.name ? s.name + ' — ' : '')}${esc(l)} : ${esc(v.toLocaleString('fr-FR'))}${o.unit ? ' ' + esc(o.unit) : ''}</title></rect>`;
            });
        });
        const legend = series.length > 1 ? `<div class="chart-legend">${series.map((s, k) => `<span><i style="background:${s.color || PALETTE[k % PALETTE.length]}"></i>${esc(s.name)}</span>`).join('')}</div>` : '';
        return `${legend}<svg viewBox="0 0 ${W} ${H}" class="ch-svg" role="img">${g}</svg>`;
    }

    /** Barres horizontales : items [{label,value,color?,sub?}] */
    function hbars(items, o = {}) {
        if (!items.length) return empty(o.empty);
        const m = o.max || Math.max(...items.map(i => +i.value), 1);
        return `<div class="hbars">${items.map((i, k) => `<div class="hb"><div class="hb-top"><span>${esc(i.label)}</span><b>${esc(o.format ? o.format(i.value) : i.value)}</b></div>
            <div class="hb-track"><div class="hb-fill" style="width:${Math.max(2, +i.value / m * 100)}%;background:${i.color || PALETTE[k % PALETTE.length]}"></div></div>${i.sub ? `<small>${esc(i.sub)}</small>` : ''}</div>`).join('')}</div>`;
    }

    /** Anneau de répartition : items [{label,value,color?}] */
    function donut(items, o = {}) {
        const data = items.filter(i => +i.value > 0);
        const total = data.reduce((s, i) => s + +i.value, 0);
        if (!total) return empty(o.empty);
        const R = 70, r = 46, C = 2 * Math.PI * ((R + r) / 2), sw = R - r;
        let off = 0, segs = '';
        data.forEach((i, k) => {
            const len = +i.value / total * C, c = i.color || PALETTE[k % PALETTE.length];
            segs += `<circle cx="90" cy="90" r="${(R + r) / 2}" fill="none" stroke="${c}" stroke-width="${sw}" stroke-dasharray="${Math.max(0, len - 2)} ${C - Math.max(0, len - 2)}" stroke-dashoffset="${-off}" transform="rotate(-90 90 90)" class="ch-seg"><title>${esc(i.label)} : ${esc((+i.value).toLocaleString('fr-FR'))} (${Math.round(+i.value / total * 100)}%)</title></circle>`;
            off += len;
        });
        const center = `<text x="90" y="86" text-anchor="middle" class="ch-big">${esc(o.center ?? fmt(total))}</text><text x="90" y="104" text-anchor="middle" class="ch-sub">${esc(o.centerLabel || 'Total')}</text>`;
        return `<div class="donut-wrap"><svg viewBox="0 0 180 180" class="ch-donut" role="img">${segs}${center}</svg>
            <div class="donut-legend">${data.map((i, k) => `<div><i style="background:${i.color || PALETTE[k % PALETTE.length]}"></i><span>${esc(i.label)}</span><b>${Math.round(+i.value / total * 100)}%</b></div>`).join('')}</div></div>`;
    }

    /** Jauge circulaire. */
    function ring(value, max, o = {}) {
        const size = o.size || 120, sw = o.stroke || 11, r = (size - sw) / 2, C = 2 * Math.PI * r, pct = max ? Math.max(0, Math.min(1, value / max)) : 0, c = o.color || '#6366f1';
        return `<div class="ring" style="width:${size}px;height:${size}px"><svg viewBox="0 0 ${size} ${size}" width="${size}" height="${size}"><circle cx="${size / 2}" cy="${size / 2}" r="${r}" fill="none" stroke="${o.track || '#eceef6'}" stroke-width="${sw}"/>
            <circle cx="${size / 2}" cy="${size / 2}" r="${r}" fill="none" stroke="${c}" stroke-width="${sw}" stroke-linecap="round" stroke-dasharray="${C * pct} ${C}" transform="rotate(-90 ${size / 2} ${size / 2})" class="ch-ring"/></svg>
            <div class="ring-label"><b>${esc(o.text ?? Math.round(pct * 100) + '%')}</b>${o.sub ? `<small>${esc(o.sub)}</small>` : ''}</div></div>`;
    }

    /** Radar (profil par matière). series: [{name,color,data}] — valeurs sur 0..max */
    function radar(labels, series, o = {}) {
        if (labels.length < 3 || !series.length) return empty(o.empty || 'Pas assez de matières');
        const S = 260, cx = S / 2, cy = S / 2, R = 92, max = o.max || 20, n = labels.length;
        const pt = (i, v) => { const a = -Math.PI / 2 + 2 * Math.PI * i / n; return [cx + R * v / max * Math.cos(a), cy + R * v / max * Math.sin(a)]; };
        let g = '';
        [0.25, 0.5, 0.75, 1].forEach(f => { g += `<polygon points="${labels.map((_, i) => pt(i, max * f).join(',')).join(' ')}" class="ch-web"/>`; });
        labels.forEach((l, i) => { const [x, y] = pt(i, max), [lx, ly] = pt(i, max * 1.2); g += `<line x1="${cx}" y1="${cy}" x2="${x}" y2="${y}" class="ch-web"/><text x="${lx}" y="${ly + 3}" text-anchor="middle" class="ch-ax">${esc(String(l).slice(0, 11))}</text>`; });
        series.forEach((s, k) => { const c = s.color || PALETTE[k % PALETTE.length]; g += `<polygon points="${s.data.map((v, i) => pt(i, +v || 0).join(',')).join(' ')}" fill="${c}" fill-opacity=".18" stroke="${c}" stroke-width="2.2" class="ch-fade"/>`; });
        const legend = series.length > 1 ? `<div class="chart-legend">${series.map((s, k) => `<span><i style="background:${s.color || PALETTE[k % PALETTE.length]}"></i>${esc(s.name)}</span>`).join('')}</div>` : '';
        return `${legend}<svg viewBox="0 0 ${S} ${S}" class="ch-svg ch-radar" role="img">${g}</svg>`;
    }

    /** Mini courbe pour KPI. */
    function spark(data, color = '#6366f1') {
        const d = data.filter(v => v !== null && v !== undefined);
        if (d.length < 2) return '';
        const W = 100, H = 32, max = Math.max(...d), min = Math.min(...d), rng = max - min || 1;
        const p = d.map((v, i) => `${(i / (d.length - 1) * W).toFixed(1)},${(H - 3 - (v - min) / rng * (H - 6)).toFixed(1)}`);
        return `<svg viewBox="0 0 ${W} ${H}" class="spark" preserveAspectRatio="none"><polyline points="${p.join(' ')}" fill="none" stroke="${color}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>`;
    }

    root.Charts = { area, bars, hbars, donut, ring, radar, spark, PALETTE };
})(typeof window !== 'undefined' ? window : globalThis);
