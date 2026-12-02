<?php
require_once __DIR__ . '/../includes/auth.php';
protegerPage('ELEVE');
$fullName = htmlspecialchars(trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? '')), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Élève - École Habib Bourguiba</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="admin-body student-theme">
<?php require_once __DIR__ . '/../includes/password_widget.php'; ?>
<div class="admin-layout">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header"><a href="#" class="logo"><div class="logo-icon"><i data-lucide="graduation-cap"></i></div><span class="logo-text">Espace Élève</span></a></div>
        <div class="user-mini">
            <img src="https://ui-avatars.com/api/?name=<?= urlencode($fullName ?: 'Eleve') ?>&background=6366f1&color=fff" alt="">
            <div><strong><?= $fullName ?: 'Élève' ?></strong><span id="stu-class">Élève</span></div>
        </div>
        <nav class="sidebar-nav">
            <a href="#" class="nav-item active" data-target="dashboard"><i data-lucide="home"></i> Mon accueil</a>
            <a href="#" class="nav-item" data-target="homework"><i data-lucide="book-open"></i> Mes devoirs</a>
            <a href="#" class="nav-item" data-target="grades"><i data-lucide="award"></i> Mes notes</a>
            <a href="#" class="nav-item" data-target="bulletins"><i data-lucide="file-text"></i> Mes bulletins</a>
            <a href="#" class="nav-item" data-target="timetable"><i data-lucide="calendar"></i> Emploi du temps</a>
            <a href="#" class="nav-item" data-target="attendance"><i data-lucide="user-x"></i> Mes absences</a>
            <a href="#" class="nav-item" data-target="announcements"><i data-lucide="megaphone"></i> Annonces</a>
            <a href="#" class="nav-item" data-target="messages"><i data-lucide="message-circle"></i> Messagerie <span class="badge-count" data-unread-badge style="display:none">0</span></a>
        </nav>
        <div class="sidebar-footer">
            <a href="#" class="logout-btn" onclick="openPwdModal();return false;"><i data-lucide="key-round"></i> Mot de passe</a>
            <a href="../api/auth/logout.php" class="logout-btn"><i data-lucide="log-out"></i> Déconnexion</a>
        </div>
    </aside>
    <main class="main-content">
        <header class="topbar"><div class="topbar-left"><button class="mobile-toggle" id="mobile-toggle"><i data-lucide="menu"></i></button><h2 id="page-title">Mon accueil</h2></div></header>
        <div class="content-wrapper">
            <div class="view-section active" id="view-dashboard">
                <div class="page-header"><div><h1 id="hello">Bonjour</h1><p>Voici un résumé de ta scolarité.</p></div></div>
                <div class="kpi-grid" id="kpis"></div>
                <div class="card"><div class="card-header-fun"><h3>Prochains devoirs</h3><a href="#" class="link-sm" onclick="goTo('homework');return false;">Tout voir</a></div><div class="dash-list" id="dash-hw"></div></div>
            </div>
            <div class="view-section" id="view-homework"><div class="page-header"><div><h1>Mes devoirs</h1></div></div><div class="card table-card" id="hw-table"></div></div>
            <div class="view-section" id="view-grades">
                <div class="page-header"><div><h1>Mes notes</h1></div></div>
                <div class="tabs" id="tri-tabs"><button data-t="T1" class="active">Trimestre 1</button><button data-t="T2">Trimestre 2</button><button data-t="T3">Trimestre 3</button></div>
                <div id="grades-out"></div>
            </div>
            <div class="view-section" id="view-bulletins">
                <div class="page-header"><div><h1>Mes bulletins</h1></div></div>
                <div class="card table-card" id="bul-table"></div><div id="bul-detail" style="margin-top:16px"></div>
            </div>
            <div class="view-section" id="view-timetable"><div class="page-header"><div><h1>Emploi du temps</h1></div></div><div class="card table-card" id="tt-table"></div></div>
            <div class="view-section" id="view-attendance"><div class="page-header"><div><h1>Mes absences et retards</h1></div></div><div class="card table-card" id="att-table"></div></div>
            <div class="view-section" id="view-announcements"><div class="page-header"><div><h1>Annonces</h1></div></div><div class="card"><div class="dash-list" id="ann-list"></div></div></div>
            <div class="view-section" id="view-messages"><div class="page-header"><div><h1>Messagerie</h1></div></div><div id="msg-root"></div></div>
        </div>
    </main>
</div>
<script src="../assets/js/common.js"></script>
<script src="../assets/js/messenger.js"></script>
<script src="../assets/js/bulletin.js"></script>
<script>
const { esc, fmtDate, fmtNote, api, fail, badge } = UI;
const P = '../api/portal_student.php?action=';
let ME = null, GR = null, BULS = [];

async function loadDashboard() {
    const d = await api(P + 'overview'); ME = d.student; const o = d.overview;
    document.getElementById('hello').textContent = `Bonjour ${ME.prenom} 👋`;
    document.getElementById('stu-class').textContent = ME.classe_nom || 'Sans classe';
    document.getElementById('kpis').innerHTML = [
        ['award', 'bg-green', o.moyenne === null ? '—' : fmtNote(o.moyenne), `Moyenne ${o.trimestre || ''}`.trim()],
        ['trophy', 'bg-blue', o.rang ? o.rang + 'e' : '—', 'Rang dans la classe'],
        ['star', 'bg-orange', o.mention || '—', 'Mention'],
        ['user-x', 'bg-red', o.absences, `Absences (${o.absences_non_justifiees} non justifiées)`],
    ].map(([i, c, v, l]) => `<div class="kpi-card"><div class="kpi-icon ${c}"><i data-lucide="${i}"></i></div><h3>${esc(v)}</h3><p>${esc(l)}</p></div>`).join('');
    document.getElementById('dash-hw').innerHTML = o.devoirs_a_venir.length ? o.devoirs_a_venir.map(h => `
        <div class="dash-item"><div class="dash-icon bg-blue"><i data-lucide="book-open"></i></div><div class="dash-info"><h4>${esc(h.titre)} — ${esc(h.matiere)}</h4>
        <p>À rendre le ${fmtDate(h.date_limite)}</p></div></div>`).join('') : '<div style="padding:20px;color:var(--text-muted)">Aucun devoir à venir 🎉</div>';
    UI.icons();
}
async function loadHomework() {
    const d = await api(P + 'homework'); const today = UI.todayISO();
    document.getElementById('hw-table').innerHTML = UI.table([
        { h: 'Matière', r: h => `<strong>${esc(h.matiere)}</strong>` }, { h: 'Devoir', r: h => `${esc(h.titre)}<br><small>${esc(h.description || '')}</small>` },
        { h: 'Enseignant', r: h => esc(h.enseignant) }, { h: 'À rendre le', r: h => fmtDate(h.date_limite) },
        { h: '', r: h => h.date_limite < today ? '<span class="status-badge muted">Passé</span>' : '<span class="status-badge warning">À faire</span>' },
    ], d.homework, 'Aucun devoir.');
}
async function loadGrades() { GR = await api(P + 'grades'); renderGrades(document.querySelector('#tri-tabs .active').dataset.t); }
function renderGrades(t) {
    const m = GR.moyennes[t];
    const notes = GR.notes.filter(n => n.trimestre === t);
    document.getElementById('grades-out').innerHTML = `
        <div class="kv" style="margin-bottom:16px"><div><small>Moyenne générale ${t}</small><b class="${UI.noteClass(m.moyenne)}">${fmtNote(m.moyenne)}</b></div></div>
        <div class="card table-card"><div class="card-header-fun"><h3>Moyennes par matière</h3></div>${UI.table([
            { h: 'Matière', r: x => `<strong>${esc(x.matiere)}</strong>` }, { h: 'Coef.', r: x => x.coefficient }, { h: 'Moyenne /20', r: x => `<strong class="${UI.noteClass(x.moyenne)}">${fmtNote(x.moyenne)}</strong>` },
        ], m.matieres, 'Pas encore de notes pour ce trimestre.')}</div>
        <div class="card table-card" style="margin-top:16px"><div class="card-header-fun"><h3>Détail des évaluations</h3></div>${UI.table([
            { h: 'Date', r: x => fmtDate(x.date_eval) }, { h: 'Matière', r: x => esc(x.matiere) }, { h: 'Évaluation', r: x => esc(x.titre) },
            { h: 'Note', r: x => `<strong class="${UI.noteClass(x.note / x.bareme * 20)}">${fmtNote(x.note)}/${x.bareme}</strong>` }, { h: 'Appréciation', r: x => esc(x.commentaire || '') },
        ], notes, 'Aucune évaluation.')}</div>`;
}
document.getElementById('tri-tabs').addEventListener('click', (e) => {
    const b = e.target.closest('button'); if (!b) return;
    document.querySelectorAll('#tri-tabs button').forEach(x => x.classList.toggle('active', x === b)); renderGrades(b.dataset.t);
});
async function loadBulletins() {
    BULS = (await api(P + 'bulletins')).bulletins;
    document.getElementById('bul-detail').innerHTML = '';
    document.getElementById('bul-table').innerHTML = UI.table([
        { h: 'Année', r: b => esc(b.annee_scolaire) }, { h: 'Trimestre', r: b => esc(b.trimestre) },
        { h: 'Moyenne', r: b => `<strong class="${UI.noteClass(b.moyenne_generale)}">${fmtNote(b.moyenne_generale)}</strong>` },
        { h: 'Rang', r: b => b.rang ? `${b.rang} / ${b.effectif_classe}` : '—' }, { h: 'Mention', r: b => esc(b.mention || '—') },
        { h: '', r: b => `<button class="btn btn-primary btn-sm" onclick="openBulletin(${b.id})">Consulter</button>` },
    ], BULS, "Aucun bulletin publié pour l'instant.");
}
async function openBulletin(id) {
    const d = await api(P + 'bulletin&id=' + id); window._bul = d.bulletin;
    document.getElementById('bul-detail').innerHTML = Bulletin.html(d.bulletin, ME ? ME.prenom + ' ' + ME.nom : '') +
        `<div class="form-actions" style="margin-top:12px"><button class="btn btn-primary" onclick="Bulletin.print(window._bul, ME ? ME.prenom + ' ' + ME.nom : '')"><i data-lucide="printer"></i> Imprimer / PDF</button></div>`;
    UI.icons(); document.getElementById('bul-detail').scrollIntoView({ behavior: 'smooth' });
}
async function loadTimetable() {
    const d = (await api(P + 'timetable')).timetable;
    document.getElementById('tt-table').innerHTML = UI.table([
        { h: 'Jour', r: t => `<strong>${esc(t.jour)}</strong>` }, { h: 'Horaire', r: t => `${esc(t.heure_debut.slice(0, 5))} – ${esc(t.heure_fin.slice(0, 5))}` },
        { h: 'Matière', r: t => esc(t.matiere) }, { h: 'Enseignant', r: t => esc(t.enseignant) }, { h: 'Salle', r: t => esc(t.salle) },
    ], d, "Pas d'emploi du temps pour le moment.");
}
async function loadAttendance() {
    const d = (await api(P + 'attendance')).attendance;
    document.getElementById('att-table').innerHTML = UI.table([
        { h: 'Date', r: a => fmtDate(a.date_abs) }, { h: 'Type', r: a => badge(a.type) },
        { h: 'Justifiée', r: a => +a.justifie ? '<span class="status-badge success">Oui</span>' : '<span class="status-badge warning">Non</span>' }, { h: 'Motif', r: a => esc(a.motif || '—') },
    ], d, 'Aucune absence — bravo !');
}

UI.setupNav({ dashboard: 'Mon accueil', homework: 'Mes devoirs', grades: 'Mes notes', bulletins: 'Mes bulletins', timetable: 'Emploi du temps', attendance: 'Mes absences', announcements: 'Annonces', messages: 'Messagerie' },
    { dashboard: loadDashboard, homework: loadHomework, grades: loadGrades, bulletins: loadBulletins, timetable: loadTimetable, attendance: loadAttendance,
      announcements: () => loadAnnouncements('ann-list'), messages: () => Messenger.init('msg-root') });
document.addEventListener('DOMContentLoaded', () => { UI.icons(); loadDashboard().catch(fail); Messenger.refreshBadge(); });
</script>
</body>
</html>
