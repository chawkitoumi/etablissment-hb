<?php
require_once __DIR__ . '/../includes/auth.php';
protegerPage('PARENT');
$fullName = htmlspecialchars(trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? '')), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Parent - École Habib Bourguiba</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/themes.css">
    <link rel="stylesheet" href="../assets/css/components.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="admin-body parent-theme">
<?php require_once __DIR__ . '/../includes/password_widget.php'; ?>
<div class="admin-layout">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="#" class="logo">
                <div class="logo-icon"><i data-lucide="heart-handshake"></i></div>
                <span class="logo-text">Espace Parent</span>
            </a>
        </div>
        <div class="user-mini">
            <img src="https://ui-avatars.com/api/?name=<?= urlencode($fullName ?: 'Parent') ?>&background=9333ea&color=fff" alt="">
            <div><strong><?= $fullName ?: 'Parent' ?></strong><span>Parent</span></div>
        </div>
        <nav class="sidebar-nav">
            <a href="#" class="nav-item active" data-target="dashboard"><i data-lucide="layout-dashboard"></i> Tableau de bord</a>
            <a href="#" class="nav-item" data-target="grades"><i data-lucide="award"></i> Notes &amp; bulletins</a>
            <a href="#" class="nav-item" data-target="homework"><i data-lucide="book-marked"></i> Devoirs</a>
            <a href="#" class="nav-item" data-target="absences"><i data-lucide="calendar-x"></i> Absences</a>
            <a href="#" class="nav-item" data-target="payments"><i data-lucide="wallet"></i> Paiements &amp; reçus</a>
            <a href="#" class="nav-item" data-target="timetable"><i data-lucide="clock"></i> Emploi du temps</a>
            <a href="#" class="nav-item" data-target="announcements"><i data-lucide="megaphone"></i> Annonces</a>
            <a href="#" class="nav-item" data-target="messages"><i data-lucide="message-square"></i> Messagerie <span class="badge-count" data-unread-badge style="display:none">0</span></a>
            <div class="nav-divider">Démarches</div>
            <a href="#" class="nav-item" data-target="pre-registration"><i data-lucide="user-plus"></i> Pré-inscription</a>
            <a href="#" class="nav-item" data-target="reclamations"><i data-lucide="clipboard-list"></i> Réclamations</a>
        </nav>
        <div class="sidebar-footer">
            <a href="#" class="logout-btn" onclick="openPwdModal();return false;"><i data-lucide="key-round"></i> Mot de passe</a>
            <a href="../api/auth/logout.php" class="logout-btn"><i data-lucide="log-out"></i> Déconnexion</a>
        </div>
    </aside>
    <main class="main-content">
        <header class="topbar">
            <div class="topbar-left">
                <button class="mobile-toggle" id="mobile-toggle"><i data-lucide="menu"></i></button>
                <h2 id="page-title">Tableau de bord</h2>
            </div>
            <div class="topbar-right">
                <select id="child-select" style="min-width:200px;min-height:38px;padding:6px 12px;border-radius:10px;border:1px solid var(--border-strong);background:var(--surface);color:var(--text);font-size:13px" title="Enfant"></select>
                <div class="user-profile">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($fullName ?: 'Parent') ?>&background=9333ea&color=fff" alt="">
                    <span><?= $fullName ?: 'Parent' ?></span>
                </div>
            </div>
        </header>
        <div class="content-wrapper">

            <div class="view-section active" id="view-dashboard">
                <div class="hero">
                    <div><h1 id="hello">Bonjour</h1><p>Suivez la scolarité de vos enfants, en toute sérénité.</p></div>
                    <div id="hero-chips" style="display:flex;gap:10px;flex-wrap:wrap"></div>
                </div>
                <div class="kpi-grid" id="fam-kpis"></div>
                <div id="children-cards"></div>
                <div class="grid-2" id="fam-charts"></div>
            </div>

            <div class="view-section" id="view-grades">
                <div class="page-header"><div><h1>Notes &amp; bulletins</h1><p class="child-label"></p></div></div>
                <div class="tabs" id="tri-tabs"><button data-t="T1" class="active">Trimestre 1</button><button data-t="T2">Trimestre 2</button><button data-t="T3">Trimestre 3</button></div>
                <div id="grades-out"></div>
                <div class="card table-card" style="margin-top:16px">
                    <div class="card-header-fun"><h3>Bulletins</h3></div>
                    <div id="bul-table"></div>
                </div>
                <div id="bul-detail" style="margin-top:16px"></div>
            </div>

            <div class="view-section" id="view-homework"><div class="page-header"><div><h1>Devoirs</h1><p class="child-label"></p></div></div><div class="card table-card" id="hw-table"></div></div>

            <div class="view-section" id="view-absences"><div class="page-header"><div><h1>Absences &amp; retards</h1><p class="child-label"></p></div></div><div class="card table-card" id="att-table"></div></div>

            <div class="view-section" id="view-payments">
                <div class="page-header"><div><h1>Paiements &amp; reçus</h1><p class="child-label"></p></div></div>
                <div class="kv" id="fin-kv" style="margin-bottom:16px"></div>
                <div class="card table-card" id="fin-table"></div>
                <div class="card" id="fin-ech" style="margin-top:16px"></div>
            </div>

            <div class="view-section" id="view-timetable"><div class="page-header"><div><h1>Emploi du temps</h1><p class="child-label"></p></div></div><div class="card table-card" id="tt-table"></div></div>

            <div class="view-section" id="view-announcements"><div class="page-header"><div><h1>Annonces</h1></div></div><div class="card"><div class="dash-list" id="ann-list"></div></div></div>

            <div class="view-section" id="view-messages"><div class="page-header"><div><h1>Messagerie</h1></div></div><div id="msg-root"></div></div>

            <div class="view-section" id="view-pre-registration">
                <div class="page-header"><div><h1>Pré-inscription d'un enfant</h1><p>Votre demande sera examinée par l'administration.</p></div></div>
                <div class="card" style="padding:20px">
                    <form id="pre-form">
                        <div class="form-row">
                            <div class="form-group"><label>Nom</label><input id="pr-nom" required></div>
                            <div class="form-group"><label>Prénom</label><input id="pr-prenom" required></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label>Date de naissance</label><input type="date" id="pr-dn"></div>
                            <div class="form-group"><label>Sexe</label><select id="pr-sexe"><option value="">—</option><option value="M">Garçon</option><option value="F">Fille</option></select></div>
                            <div class="form-group"><label>Niveau souhaité</label><select id="pr-niveau"></select></div>
                        </div>
                        <button class="btn btn-primary" type="submit"><i data-lucide="send"></i> Envoyer la demande</button>
                    </form>
                </div>
                <div class="card table-card" id="pre-table" style="margin-top:16px"></div>
            </div>

            <div class="view-section" id="view-reclamations">
                <div class="page-header"><div><h1>Réclamations</h1></div></div>
                <div class="card" style="padding:20px">
                    <form id="rec-form">
                        <div class="form-group"><label>Sujet</label><input id="rc-sujet" required></div>
                        <div class="form-group"><label>Description</label><textarea id="rc-desc" rows="4" required></textarea></div>
                        <button class="btn btn-primary" type="submit"><i data-lucide="send"></i> Envoyer</button>
                    </form>
                </div>
                <div class="card table-card" id="rec-table" style="margin-top:16px"></div>
            </div>
        </div>
    </main>
</div>

<div class="modal-overlay" id="just-modal"><div class="modal-content">
    <button class="modal-close" onclick="UI.closeModal('just-modal')"><i data-lucide="x"></i></button>
    <h2>Justifier une absence</h2>
    <form id="just-form">
        <input type="hidden" id="just-date">
        <div class="form-group"><label>Motif</label><textarea id="just-motif" rows="3" required></textarea></div>
        <div class="form-actions">
            <button type="button" class="btn btn-outline" onclick="UI.closeModal('just-modal')">Annuler</button>
            <button class="btn btn-primary" type="submit">Envoyer</button>
        </div>
    </form>
</div></div>

<script src="../assets/js/common.js"></script>
<script src="../assets/js/charts.js"></script>
<script src="../assets/js/messenger.js"></script>
<script src="../assets/js/bulletin.js"></script>
<script>
const { esc, fmtDate, fmtNote, fmtTND, api, post, fail, showToast, badge, MODES } = UI;
const P = '../api/portal_parent.php?action=';
let KIDS = [], KID = null, GR = null;
const sid = () => KID ? KID.id : 0;
const kidName = () => KID ? `${KID.prenom} ${KID.nom}` : '';

async function loadKids() {
    const d = await api(P + 'children'); KIDS = d.children;
    const sel = document.getElementById('child-select');
    sel.innerHTML = KIDS.length ? KIDS.map(c => `<option value="${c.id}">${esc(c.prenom + ' ' + c.nom)}</option>`).join('') : '<option value="">Aucun enfant inscrit</option>';
    KID = KIDS.find(c => c.id == (KID ? KID.id : sel.value)) || KIDS[0] || null;
    if (KID) sel.value = KID.id;
    return d;
}

document.getElementById('child-select').addEventListener('change', (e) => {
    KID = KIDS.find(c => c.id == e.target.value) || null;
    document.querySelectorAll('.child-label').forEach(p => p.textContent = kidName());
    const active = document.querySelector('.nav-item.active')?.dataset.target;
    if (hooks[active]) hooks[active]().catch(fail);
});

function needKid(el) {
    if (!KID) {
        document.getElementById(el).innerHTML = '<div class="chart-empty" style="padding:24px">Aucun enfant rattaché à votre compte. Utilisez « Pré-inscription » pour en déclarer un.</div>';
        return false;
    }
    return true;
}

async function loadDashboard() {
    const d = await loadKids();
    document.getElementById('hello').textContent = 'Bonjour 👋';
    document.querySelectorAll('.child-label').forEach(p => p.textContent = kidName());
    const tot = KIDS.reduce((a, c) => ({
        att: a.att + c.finance.attendu,
        pay: a.pay + c.finance.paye,
        reste: a.reste + c.finance.reste,
        abs: a.abs + c.overview.absences_non_justifiees
    }), { att: 0, pay: 0, reste: 0, abs: 0 });
    document.getElementById('hero-chips').innerHTML =
        `<span class="pill"><i data-lucide="users"></i> ${KIDS.length} enfant(s)</span>` +
        (tot.reste > 0
            ? `<span class="pill" style="background:rgba(255,255,255,.34)"><i data-lucide="wallet"></i> Reste ${fmtTND(tot.reste)}</span>`
            : '<span class="pill"><i data-lucide="check-circle"></i> Scolarité à jour</span>');
    const card = (i, c, v, l) => `<div class="kpi-card"><div class="kpi-icon ${c}"><i data-lucide="${i}"></i></div><h3>${esc(v)}</h3><p>${esc(l)}</p></div>`;
    document.getElementById('fam-kpis').innerHTML = KIDS.length
        ? card('users', 'bg-blue', KIDS.length, 'Enfants scolarisés') +
          card('wallet', 'bg-green', fmtTND(tot.pay), 'Total payé') +
          card('alert-circle', tot.reste > 0 ? 'bg-red' : 'bg-green', fmtTND(tot.reste), 'Reste à payer') +
          card('user-x', 'bg-orange', tot.abs, 'Absences à justifier')
        : '';
    document.getElementById('children-cards').innerHTML = KIDS.length
        ? KIDS.map(c => {
            const o = c.overview, ev = o.evolution;
            return `<div class="child-card">
                <div class="child-head">
                    <div class="child-avatar">${esc((c.prenom[0] || '') + (c.nom[0] || ''))}</div>
                    <div style="flex:1;min-width:0">
                        <h3 style="margin:0">${esc(c.prenom + ' ' + c.nom)}</h3>
                        <span class="chip">${esc(c.classe_nom || 'Sans classe')}</span>
                    </div>
                    <button class="btn btn-outline btn-sm" onclick="selectKid(${c.id},'grades')">Voir les notes</button>
                </div>
                <div style="display:grid;grid-template-columns:auto 1fr 1fr;gap:22px;align-items:center" class="child-grid">
                    <div style="text-align:center">${Charts.ring(o.moyenne ?? 0, 20, { size: 112, text: o.moyenne === null ? '—' : fmtNote(o.moyenne), sub: 'moyenne ' + (o.trimestre || ''), color: (o.moyenne ?? 0) >= 10 ? '#8b5cf6' : '#ef4444' })}</div>
                    <div class="kv" style="grid-template-columns:1fr 1fr">
                        <div><small>Rang</small><b>${o.rang ? o.rang + 'e' : '—'}</b></div>
                        <div><small>Mention</small><b style="font-size:16px">${esc(o.mention || '—')}</b></div>
                        <div><small>Absences</small><b>${o.absences}</b></div>
                        <div><small>À justifier</small><b class="${o.absences_non_justifiees ? 'text-red' : ''}">${o.absences_non_justifiees}</b></div>
                    </div>
                    <div>
                        <small style="color:var(--muted)">Évolution</small>
                        ${Charts.area(['T1', 'T2', 'T3'], [{ data: [ev.T1, ev.T2, ev.T3].map(v => v === null ? null : +v), color: '#8b5cf6' }], { max: 20, height: 140, empty: 'Pas encore de moyenne' })}
                    </div>
                </div>
                ${o.devoirs_a_venir.length
                    ? `<div style="margin-top:14px"><strong>📚 Prochains devoirs</strong>${o.devoirs_a_venir.slice(0, 3).map(h => `<div style="margin-top:6px;font-size:13.5px">• ${esc(h.titre)} <span style="color:var(--muted)">(${esc(h.matiere)})</span> — ${fmtDate(h.date_limite)}</div>`).join('')}</div>`
                    : ''}
            </div>`;
        }).join('')
        : '<div class="card" style="padding:24px;text-align:center;color:var(--muted)">Aucun enfant rattaché à votre compte. Utilisez « Pré-inscription » pour en déclarer un.</div>';
    document.getElementById('fam-charts').innerHTML = KIDS.length
        ? `<div class="card">
                <div class="panel-title"><h3>💳 Situation financière</h3><small>année en cours</small></div>
                ${Charts.donut([{ label: 'Payé', value: tot.pay, color: '#159b72' }, { label: 'Reste à payer', value: tot.reste, color: '#f59e0b' }], { center: tot.att ? Math.round(tot.pay / tot.att * 100) + '%' : '—', centerLabel: 'réglé' })}
            </div>
            <div class="card">
                <div class="panel-title"><h3>🏅 Moyennes comparées</h3></div>
                ${Charts.bars(KIDS.map(c => c.prenom), [{ name: 'Moyenne', color: '#8b5cf6', data: KIDS.map(c => +(c.overview.moyenne || 0)) }], { max: 20 })}
            </div>`
        : '';
    UI.icons();
}

function selectKid(id, view) {
    const kid = KIDS.find(c => c.id == id);
    if (!kid) return;
    KID = kid;
    document.getElementById('child-select').value = id;
    document.querySelectorAll('.child-label').forEach(p => p.textContent = kidName());
    goTo(view);
}

async function loadGrades() {
    if (!needKid('grades-out')) return;
    GR = await api(P + 'grades&student_id=' + sid());
    renderGrades(document.querySelector('#tri-tabs .active').dataset.t);
    const b = (await api(P + 'bulletins&student_id=' + sid())).bulletins;
    document.getElementById('bul-detail').innerHTML = '';
    document.getElementById('bul-table').innerHTML = UI.table([
        { h: 'Année', r: x => esc(x.annee_scolaire) },
        { h: 'Trimestre', r: x => esc(x.trimestre) },
        { h: 'Moyenne', r: x => `<strong class="${UI.noteClass(x.moyenne_generale)}">${fmtNote(x.moyenne_generale)}</strong>` },
        { h: 'Rang', r: x => x.rang ? `${x.rang} / ${x.effectif_classe}` : '—' },
        { h: 'Mention', r: x => esc(x.mention || '—') },
        { h: '', r: x => `<button class="btn btn-primary btn-sm" onclick="openBulletin(${x.id})">Consulter</button>` },
    ], b, 'Aucun bulletin publié.');
}

function renderGrades(t) {
    if (!GR) return;
    const m = GR.moyennes[t];
    document.getElementById('grades-out').innerHTML = `
        <div class="kv" style="margin-bottom:12px">
            <div><small>Moyenne ${t}</small><b class="${UI.noteClass(m.moyenne)}">${fmtNote(m.moyenne)}</b></div>
        </div>
        <div class="card table-card">
            ${UI.table([
                { h: 'Matière', r: x => `<strong>${esc(x.matiere)}</strong>` },
                { h: 'Coef.', r: x => x.coefficient },
                { h: 'Moyenne /20', r: x => `<strong class="${UI.noteClass(x.moyenne)}">${fmtNote(x.moyenne)}</strong>` },
            ], m.matieres, 'Pas de notes ce trimestre.')}
        </div>`;
}

document.getElementById('tri-tabs').addEventListener('click', (e) => {
    const b = e.target.closest('button'); if (!b) return;
    document.querySelectorAll('#tri-tabs button').forEach(x => x.classList.toggle('active', x === b));
    renderGrades(b.dataset.t);
});

async function openBulletin(id) {
    const d = await api(P + `bulletin&student_id=${sid()}&id=${id}`);
    window._bul = d.bulletin;
    document.getElementById('bul-detail').innerHTML = Bulletin.html(d.bulletin, kidName()) +
        `<div class="form-actions" style="margin-top:12px">
            <button class="btn btn-primary" onclick="Bulletin.print(window._bul, kidName())"><i data-lucide="printer"></i> Imprimer / PDF</button>
        </div>`;
    UI.icons();
    document.getElementById('bul-detail').scrollIntoView({ behavior: 'smooth' });
}

async function loadHomework() {
    if (!needKid('hw-table')) return;
    const d = (await api(P + 'homework&student_id=' + sid())).homework;
    document.getElementById('hw-table').innerHTML = UI.table([
        { h: 'Matière', r: h => `<strong>${esc(h.matiere)}</strong>` },
        { h: 'Devoir', r: h => `${esc(h.titre)}<br><small>${esc(h.description || '')}</small>` },
        { h: 'Enseignant', r: h => esc(h.enseignant) },
        { h: 'À rendre le', r: h => fmtDate(h.date_limite) },
    ], d, 'Aucun devoir.');
}

async function loadAbsences() {
    if (!needKid('att-table')) return;
    const d = (await api(P + 'attendance&student_id=' + sid())).attendance;
    document.getElementById('att-table').innerHTML = UI.table([
        { h: 'Date', r: a => fmtDate(a.date_abs) },
        { h: 'Type', r: a => badge(a.type) },
        { h: 'Justifiée', r: a => +a.justifie ? '<span class="status-badge success">Oui</span>' : '<span class="status-badge warning">Non</span>' },
        { h: 'Motif', r: a => esc(a.motif || '—') },
        { h: '', r: a => +a.justifie ? '' : `<button class="btn btn-outline btn-sm" onclick="openJust('${esc(String(a.date_abs).slice(0,10))}')">Justifier</button>` },
    ], d, 'Aucune absence.');
}

function openJust(date) {
    document.getElementById('just-date').value = date;
    document.getElementById('just-motif').value = '';
    UI.openModal('just-modal');
}

document.getElementById('just-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
        await post(P + 'justify_absence', {
            student_id: sid(),
            date: document.getElementById('just-date').value,
            motif: document.getElementById('just-motif').value
        });
        UI.closeModal('just-modal');
        showToast('Absence justifiée.');
        loadAbsences();
    } catch (err) { fail(err); }
});

async function loadPayments() {
    if (!needKid('fin-table')) return;
    const f = (await api(P + 'finance&student_id=' + sid())).finance;
    document.getElementById('fin-kv').innerHTML = `
        <div><small>Frais attendus (${esc(f.annee_scolaire)})</small><b>${fmtTND(f.attendu)}</b></div>
        <div><small>Déjà payé</small><b class="text-green">${fmtTND(f.paye)}</b></div>
        <div><small>Reste à payer</small><b class="${f.reste > 0 ? 'text-red' : 'text-green'}">${fmtTND(f.reste)}</b></div>`;
    document.getElementById('fin-table').innerHTML = UI.table([
        { h: 'N° reçu', r: p => `<strong>${esc(p.recu_numero)}</strong>` },
        { h: 'Date', r: p => fmtDate(p.date_paiement) },
        { h: 'Montant', r: p => fmtTND(p.montant) },
        { h: 'Mode', r: p => esc(MODES[p.mode_paiement] || p.mode_paiement) },
        { h: 'Statut', r: p => badge(p.statut) },
        { h: '', r: p => p.statut === 'VALIDE' ? `<button class="btn btn-outline btn-sm" onclick="printReceipt(${p.id})"><i data-lucide="printer"></i> Reçu</button>` : '' },
    ], f.paiements, 'Aucun paiement enregistré.');
    PAY_CACHE = f;
    document.getElementById('fin-ech').innerHTML = (f.echeances || []).length > 1 ? `<div class="panel-title"><h3>Échéancier</h3></div>` + UI.table([
        { h: 'Échéance', r: e => 'N° ' + e.n }, { h: 'Montant', r: e => fmtTND(e.montant) }, { h: 'Réglé', r: e => fmtTND(e.regle) },
        { h: 'Statut', r: e => e.statut === 'PAYE' ? '<span class="status-badge success">Payée</span>' : e.statut === 'PARTIEL' ? '<span class="status-badge warning">Partielle</span>' : '<span class="status-badge muted">À payer</span>' }
    ], f.echeances) : '';
    UI.icons();
}
let PAY_CACHE = null;
function printReceipt(id) {
    const p = (PAY_CACHE?.paiements || []).find(x => +x.id === +id); if (!p) return;
    const kid = (typeof KIDS !== 'undefined' ? KIDS : []).find(k => String(k.id) === String(sid()));
    UI.printHtml(`<div class="receipt" style="max-width:480px;margin:30px auto;border:1px solid #c4a1ff;border-radius:12px;padding:22px">
        <div class="receipt-head"><h3>Reçu de paiement</h3><small>N° ${esc(p.recu_numero)}</small></div>
        <div class="receipt-body">
            <div><span>Élève</span><strong>${esc(kid ? kid.prenom + ' ' + kid.nom : '')}</strong></div>
            <div><span>Date</span><strong>${fmtDate(p.date_paiement)}</strong></div>
            <div><span>Type</span><strong>${esc(p.type_frais || 'SCOLARITE')}</strong></div>
            <div><span>Mode</span><strong>${esc(MODES[p.mode_paiement] || p.mode_paiement)}</strong></div>
            ${p.reference ? `<div><span>Référence</span><strong>${esc(p.reference)}</strong></div>` : ''}
            <div><span>Montant</span><strong style="font-size:20px">${fmtTND(p.montant)}</strong></div>
        </div><div class="receipt-foot">Merci pour votre paiement.</div></div>`);
}

async function loadTimetable() {
    if (!needKid('tt-table')) return;
    const d = (await api(P + 'timetable&student_id=' + sid())).timetable;
    document.getElementById('tt-table').innerHTML = UI.timetableGrid(d, { empty: "Pas d'emploi du temps." });
}

async function loadPre() {
    const [niv, rows] = await Promise.all([api(P + 'niveaux'), api(P + 'pre_registrations')]);
    document.getElementById('pr-niveau').innerHTML = '<option value="">—</option>' + niv.rows.map(n => `<option value="${n.id}">${esc(n.libelle)}</option>`).join('');
    document.getElementById('pre-table').innerHTML = UI.table([
        { h: 'Enfant', r: r => `<strong>${esc(r.prenom + ' ' + r.nom)}</strong>` },
        { h: 'Niveau', r: r => esc(r.niveau_libelle || '—') },
        { h: 'Envoyée le', r: r => fmtDate(r.created_at) },
        { h: 'Statut', r: r => badge(r.statut) },
    ], rows.rows, 'Aucune demande.');
}

document.getElementById('pre-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
        await post(P + 'pre_register', {
            nom: document.getElementById('pr-nom').value,
            prenom: document.getElementById('pr-prenom').value,
            date_naissance: document.getElementById('pr-dn').value || null,
            sexe: document.getElementById('pr-sexe').value || null,
            niveau_id: document.getElementById('pr-niveau').value || null
        });
        e.target.reset();
        showToast("Demande envoyée à l'administration.");
        loadPre();
    } catch (err) { fail(err); }
});

async function loadRec() {
    const r = await api(P + 'reclamations');
    document.getElementById('rec-table').innerHTML = UI.table([
        { h: 'Date', r: x => fmtDate(x.created_at) },
        { h: 'Sujet', r: x => `<strong>${esc(x.sujet)}</strong><br><small>${esc(x.description)}</small>` },
        { h: 'Statut', r: x => badge(x.statut) },
    ], r.rows, 'Aucune réclamation.');
}

document.getElementById('rec-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
        await post(P + 'reclamation', {
            sujet: document.getElementById('rc-sujet').value,
            description: document.getElementById('rc-desc').value
        });
        e.target.reset();
        showToast('Réclamation envoyée.');
        loadRec();
    } catch (err) { fail(err); }
});

const hooks = {
    dashboard: loadDashboard, grades: loadGrades, homework: loadHomework, absences: loadAbsences,
    payments: loadPayments, timetable: loadTimetable, announcements: () => loadAnnouncements('ann-list'),
    messages: () => Messenger.init('msg-root'), 'pre-registration': loadPre, reclamations: loadRec
};
UI.setupNav(
    { dashboard: 'Tableau de bord', grades: 'Notes & bulletins', homework: 'Devoirs', absences: 'Absences', payments: 'Paiements & reçus', timetable: 'Emploi du temps',
      announcements: 'Annonces', messages: 'Messagerie', 'pre-registration': 'Pré-inscription', reclamations: 'Réclamations' },
    hooks
);
document.addEventListener('DOMContentLoaded', () => { UI.icons(); loadDashboard().catch(fail); Messenger.refreshBadge(); });
</script>
</body>
</html>
