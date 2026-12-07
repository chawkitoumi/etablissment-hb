<?php
require_once __DIR__ . '/../includes/auth.php';
protegerPage('ENSEIGNANT');
$fullName = htmlspecialchars(trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? '')), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Enseignant - École Habib Bourguiba</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/themes.css">
    <link rel="stylesheet" href="../assets/css/components.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="admin-body teacher-theme">
<?php require_once __DIR__ . '/../includes/password_widget.php'; ?>
<div class="admin-layout">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="#" class="logo">
                <div class="logo-icon"><i data-lucide="presentation"></i></div>
                <span class="logo-text">Espace Prof</span>
            </a>
        </div>
        <div class="user-mini">
            <img src="https://ui-avatars.com/api/?name=<?= urlencode($fullName ?: 'Prof') ?>&background=7c3aed&color=fff" alt="">
            <div><strong><?= $fullName ?: 'Enseignant' ?></strong><span id="teacher-spec">Enseignant</span></div>
        </div>
        <nav class="sidebar-nav">
            <a href="#" class="nav-item active" data-target="dashboard"><i data-lucide="layout-dashboard"></i> Vue d'ensemble</a>
            <a href="#" class="nav-item" data-target="classes"><i data-lucide="users"></i> Mes classes</a>
            <a href="#" class="nav-item" data-target="grades"><i data-lucide="award"></i> Évaluations &amp; notes</a>
            <a href="#" class="nav-item" data-target="stats"><i data-lucide="bar-chart-3"></i> Statistiques</a>
            <a href="#" class="nav-item" data-target="homework"><i data-lucide="book-marked"></i> Devoirs</a>
            <a href="#" class="nav-item" data-target="absences"><i data-lucide="user-x"></i> Faire l'appel</a>
            <a href="#" class="nav-item" data-target="timetable"><i data-lucide="calendar"></i> Emploi du temps</a>
            <a href="#" class="nav-item" data-target="announcements"><i data-lucide="megaphone"></i> Annonces</a>
            <a href="#" class="nav-item" data-target="messages"><i data-lucide="message-square"></i> Messagerie <span class="badge-count" data-unread-badge style="display:none">0</span></a>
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
                <h2 id="page-title">Vue d'ensemble</h2>
            </div>
            <div class="topbar-right">
                <div class="user-profile">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($fullName ?: 'Prof') ?>&background=7c3aed&color=fff" alt="">
                    <span><?= $fullName ?: 'Enseignant' ?></span>
                </div>
            </div>
        </header>
        <div class="content-wrapper">

            <!-- VUE D'ENSEMBLE -->
            <div class="view-section active" id="view-dashboard">
                <div class="hero">
                    <div>
                        <h1 id="dash-hello">Bonjour</h1>
                        <p id="dash-sub">Voici l'état de vos classes.</p>
                    </div>
                    <div style="display:flex;gap:10px;flex-wrap:wrap">
                        <button class="btn" style="background:#fff;color:#7c3aed" onclick="goTo('absences')">
                            <i data-lucide="user-check"></i> Faire l'appel
                        </button>
                        <button class="btn" style="background:rgba(255,255,255,.2);color:#fff" onclick="goTo('grades');setTimeout(openEval,150)">
                            <i data-lucide="plus"></i> Évaluation
                        </button>
                        <button class="btn" style="background:rgba(255,255,255,.2);color:#fff" onclick="goTo('homework');setTimeout(openHw,150)">
                            <i data-lucide="plus"></i> Devoir
                        </button>
                    </div>
                </div>
                <div class="kpi-grid" id="dash-kpis"></div>
                <div class="grid-2-1">
                    <div class="card">
                        <div class="panel-title"><h3>Moyennes des dernières évaluations</h3><small>/ 20</small></div>
                        <div id="dash-evol"></div>
                    </div>
                    <div class="card">
                        <div class="panel-title"><h3>Cours d'aujourd'hui</h3></div>
                        <div class="timeline" id="dash-courses"></div>
                    </div>
                </div>
                <div class="grid-3">
                    <div class="card"><div class="panel-title"><h3>Moyenne par classe</h3></div><div id="dash-classavg"></div></div>
                    <div class="card"><div class="panel-title"><h3>Élèves à accompagner</h3><small>moy. &lt; 10</small></div><div class="todo-list" id="dash-risk"></div></div>
                    <div class="card"><div class="panel-title"><h3>Annonces</h3></div><div class="dash-list" id="dash-ann"></div></div>
                </div>
            </div>

            <!-- MES CLASSES -->
            <div class="view-section" id="view-classes">
                <div class="page-header"><div><h1>Mes classes</h1><p>Classes et matières qui vous sont affectées.</p></div></div>
                <div class="card table-card" id="classes-table"></div>
                <div class="card" id="students-card" style="display:none;margin-top:16px">
                    <div class="card-header-fun">
                        <h3 id="students-title">Élèves</h3>
                        <button class="btn btn-outline btn-sm" onclick="exportStudents()"><i data-lucide="download"></i> CSV</button>
                    </div>
                    <div id="students-table"></div>
                </div>
            </div>

            <!-- ÉVALUATIONS -->
            <div class="view-section" id="view-grades">
                <div class="page-header">
                    <div><h1>Évaluations &amp; notes</h1><p>Créez une évaluation puis saisissez les notes.</p></div>
                    <button class="btn btn-primary" onclick="openEval()"><i data-lucide="plus"></i> Nouvelle évaluation</button>
                </div>
                <div class="card table-card" id="evals-table"></div>
                <div class="card" id="grades-card" style="display:none;margin-top:16px">
                    <div class="card-header-fun"><h3 id="grades-title">Saisie des notes</h3></div>
                    <div id="grades-table"></div>
                    <div class="form-actions" style="padding:14px">
                        <button class="btn btn-outline" onclick="exportGrades()"><i data-lucide="download"></i> CSV</button>
                        <button class="btn btn-outline" onclick="closeGrades()">Fermer</button>
                        <button class="btn btn-primary" onclick="saveGrades()"><i data-lucide="save"></i> Enregistrer les notes</button>
                    </div>
                </div>
            </div>

            <!-- STATISTIQUES -->
            <div class="view-section" id="view-stats">
                <div class="page-header"><div><h1>Statistiques de classe</h1><p>Moyennes, classement et répartition des résultats.</p></div></div>
                <div class="toolbar">
                    <select id="stats-class"></select>
                    <select id="stats-tri"><option>T1</option><option>T2</option><option>T3</option></select>
                    <button class="btn btn-primary btn-sm" onclick="loadStats()">Afficher</button>
                </div>
                <div id="stats-out"></div>
            </div>

            <!-- DEVOIRS -->
            <div class="view-section" id="view-homework">
                <div class="page-header">
                    <div><h1>Devoirs</h1><p>Devoirs publiés pour vos classes.</p></div>
                    <button class="btn btn-primary" onclick="openHw()"><i data-lucide="plus"></i> Nouveau devoir</button>
                </div>
                <div class="card table-card" id="hw-table"></div>
            </div>

            <!-- APPEL -->
            <div class="view-section" id="view-absences">
                <div class="page-header"><div><h1>Faire l'appel</h1><p>Marquez les absences et retards.</p></div></div>
                <div class="toolbar">
                    <select id="att-class"></select>
                    <input type="date" id="att-date">
                    <button class="btn btn-primary btn-sm" onclick="loadAttendance()">Charger</button>
                </div>
                <div class="card table-card" id="att-table"></div>
                <div class="form-actions" id="att-actions" style="display:none;margin-top:12px">
                    <button class="btn btn-primary" onclick="saveAttendance()"><i data-lucide="save"></i> Enregistrer l'appel</button>
                </div>
            </div>

            <!-- EMPLOI DU TEMPS -->
            <div class="view-section" id="view-timetable">
                <div class="page-header"><div><h1>Emploi du temps</h1></div></div>
                <div class="card table-card" id="tt-table"></div>
            </div>

            <!-- ANNONCES -->
            <div class="view-section" id="view-announcements">
                <div class="page-header"><div><h1>Annonces</h1></div></div>
                <div class="card"><div class="dash-list" id="ann-list"></div></div>
            </div>

            <!-- MESSAGERIE -->
            <div class="view-section" id="view-messages">
                <div class="page-header"><div><h1>Messagerie</h1></div></div>
                <div id="msg-root"></div>
            </div>
        </div>
    </main>
</div>

<!-- Modales -->
<div class="modal-overlay" id="eval-modal"><div class="modal-content">
    <button class="modal-close" onclick="UI.closeModal('eval-modal')"><i data-lucide="x"></i></button>
    <h2>Nouvelle évaluation</h2>
    <form id="eval-form">
        <div class="form-group"><label>Titre</label><input type="text" id="ev-titre" required></div>
        <div class="form-group"><label>Classe / matière</label><select id="ev-assign" required></select></div>
        <div class="form-row">
            <div class="form-group"><label>Type</label><select id="ev-type"><option value="CONTINU">Contrôle continu</option><option value="EXAMEN">Examen</option></select></div>
            <div class="form-group"><label>Trimestre</label><select id="ev-tri"><option>T1</option><option>T2</option><option>T3</option></select></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Date</label><input type="date" id="ev-date" required></div>
            <div class="form-group"><label>Barème</label><input type="number" id="ev-bareme" value="20" min="1" step="0.5"></div>
            <div class="form-group"><label>Coefficient</label><input type="number" id="ev-coef" value="1" min="0.5" step="0.5"></div>
        </div>
        <div class="form-actions"><button type="button" class="btn btn-outline" onclick="UI.closeModal('eval-modal')">Annuler</button><button class="btn btn-primary" type="submit">Créer</button></div>
    </form>
</div></div>

<div class="modal-overlay" id="mp-modal"><div class="modal-content">
    <button class="modal-close" onclick="UI.closeModal('mp-modal')"><i data-lucide="x"></i></button>
    <h2>Écrire au parent de <span id="mp-name"></span></h2>
    <form id="mp-form">
        <div class="form-group"><label>Objet</label><input id="mp-subject" required></div>
        <div class="form-group"><label>Message</label><textarea id="mp-body" rows="5" required></textarea></div>
        <div class="form-actions"><button type="button" class="btn btn-outline" onclick="UI.closeModal('mp-modal')">Annuler</button><button class="btn btn-primary" type="submit"><i data-lucide="send"></i> Envoyer</button></div>
    </form>
</div></div>

<div class="modal-overlay" id="msgc-modal"><div class="modal-content">
    <button class="modal-close" onclick="UI.closeModal('msgc-modal')"><i data-lucide="x"></i></button>
    <h2>Message aux familles</h2>
    <p class="text-muted" id="msgc-sub" style="margin-bottom:12px"></p>
    <form id="msgc-form">
        <div class="form-group"><label>Objet</label><input type="text" id="msgc-subject" maxlength="200" required></div>
        <div class="form-group"><label>Message</label><textarea id="msgc-body" rows="5" required></textarea></div>
        <div class="form-actions"><button type="button" class="btn btn-outline" onclick="UI.closeModal('msgc-modal')">Annuler</button><button class="btn btn-primary" type="submit"><i data-lucide="send"></i> Envoyer à toute la classe</button></div>
    </form>
</div></div>
<div class="modal-overlay" id="hw-modal"><div class="modal-content">
    <button class="modal-close" onclick="UI.closeModal('hw-modal')"><i data-lucide="x"></i></button>
    <h2>Nouveau devoir</h2>
    <form id="hw-form">
        <div class="form-group"><label>Titre</label><input type="text" id="hw-titre" required></div>
        <div class="form-group"><label>Classe / matière</label><select id="hw-assign" required></select></div>
        <div class="form-group"><label>À rendre le</label><input type="date" id="hw-date" required></div>
        <div class="form-group"><label>Consignes</label><textarea id="hw-desc" rows="4"></textarea></div>
        <div class="form-actions"><button type="button" class="btn btn-outline" onclick="UI.closeModal('hw-modal')">Annuler</button><button class="btn btn-primary" type="submit">Publier</button></div>
    </form>
</div></div>

<script src="../assets/js/common.js"></script>
<script src="../assets/js/charts.js"></script>
<script src="../assets/js/messenger.js"></script>
<script>
const { esc, fmtDate, fmtNote, api, post, del, fail, showToast, badge } = UI;
const P = '../api/portal_teacher.php?action=';
let S = { classes: [], evalId: null, gradeRows: [], attRows: [] };

async function loadAssignments() { if (!S.classes.length) S.classes = await api(P + 'classes'); return S.classes; }
function assignOptions() { return S.classes.map(c => `<option value="${c.class_id}|${c.subject_id}">${esc(c.classe_nom)} — ${esc(c.matiere_nom)}</option>`).join(''); }
function classOptions() { const seen = new Set(); return S.classes.filter(c => !seen.has(c.class_id) && seen.add(c.class_id)).map(c => `<option value="${c.class_id}">${esc(c.classe_nom)}</option>`).join(''); }

/* ---------- Vue d'ensemble ---------- */
async function loadDashboard() {
    const d = await api(P + 'overview'); const g = d.graphiques;
    document.getElementById('dash-hello').textContent = `Bonjour ${d.teacher.prenom} 👋`;
    document.getElementById('dash-sub').textContent = d.cours_du_jour.length ? `Vous avez ${d.cours_du_jour.length} cours aujourd'hui.` : "Pas de cours planifié aujourd'hui.";
    if (d.teacher.specialite) document.getElementById('teacher-spec').textContent = d.teacher.specialite;
    const k = d.kpis;
    const card = (i, c, v, l, x = '') => `<div class="kpi-card"><div class="kpi-top"><div class="kpi-icon ${c}"><i data-lucide="${i}"></i></div>${x}</div><h3>${esc(v)}</h3><p>${esc(l)}</p></div>`;
    document.getElementById('dash-kpis').innerHTML =
        card('users', 'bg-blue', k.eleves, 'Élèves suivis') +
        card('school', 'bg-green', k.classes, 'Classes') +
        card('clipboard-check', 'bg-orange', k.a_corriger, 'Évaluations sans notes', k.a_corriger ? '<span class="delta down">à saisir</span>' : '<span class="delta up">à jour</span>') +
        card('user-x', 'bg-red', g.absences_semaine, 'Absences (7 jours)') +
        card('book-marked', 'bg-blue', k.devoirs_actifs, 'Devoirs en cours');
    document.getElementById('dash-evol').innerHTML = Charts.area(
        g.evolution.map(e => e.titre.length > 12 ? e.titre.slice(0, 11) + '…' : e.titre),
        [{ name: 'Moyenne', color: '#7c3aed', data: g.evolution.map(e => +e.moyenne) }],
        { max: 20, empty: 'Aucune évaluation notée pour le moment.' }
    );
    document.getElementById('dash-courses').innerHTML = d.cours_du_jour.length
        ? d.cours_du_jour.map(c => `<div class="tl-item"><h4>${esc(c.matiere)} — ${esc(c.classe)}</h4><p>${esc(String(c.heure_debut).slice(0, 5))} – ${esc(String(c.heure_fin).slice(0, 5))} · ${esc(c.salle || '—')}</p></div>`).join('')
        : '<div class="chart-empty">Journée libre 🎉</div>';
    document.getElementById('dash-classavg').innerHTML = Charts.hbars(
        g.par_classe.map(c => ({ label: c.classe, value: +c.moyenne, color: +c.moyenne >= 10 ? '#7c3aed' : '#ef4444' })),
        { max: 20, format: v => v.toFixed(1), empty: 'Aucune note.' }
    );
    document.getElementById('dash-risk').innerHTML = g.en_difficulte.length
        ? g.en_difficulte.map(s => `<div class="todo alert" onclick="goTo('stats')"><i data-lucide="alert-triangle" style="width:16px"></i>${esc(s.eleve)} <small style="color:var(--muted)">${esc(s.classe)}</small><b>${(+s.moyenne).toFixed(1)}</b></div>`).join('')
        : '<div class="chart-empty">Aucun élève en difficulté 👏</div>';
    loadAnnouncements('dash-ann').catch(() => {});
    UI.icons();
}

/* ---------- Classes ---------- */
async function loadClasses() {
    S.classes = await api(P + 'classes');
    document.getElementById('classes-table').innerHTML = UI.table([
        { h: 'Classe', r: c => `<strong>${esc(c.classe_nom)}</strong>` },
        { h: 'Matière', r: c => esc(c.matiere_nom) },
        { h: 'Effectif', r: c => c.effectif },
        { h: '', r: c => `<button class="btn btn-outline btn-sm" onclick="showStudents(${c.class_id}, '${esc(c.classe_nom)}')">Voir les élèves</button>
            <button class="btn btn-outline btn-sm" onclick="openMsgClass(${c.class_id}, '${esc(c.classe_nom)}')"><i data-lucide="megaphone"></i> Message aux familles</button>` },
    ], S.classes, "Aucune classe ne vous est encore affectée. Contactez l'administration.");
}

async function showStudents(cid, nom) {
    const rows = await api(P + 'students&class_id=' + cid);
    document.getElementById('students-card').style.display = '';
    document.getElementById('students-title').textContent = `Élèves de ${nom}`;
    document.getElementById('students-table').innerHTML = UI.table([
        { h: 'Matricule', r: s => esc(s.matricule || '—') },
        { h: 'Élève', r: s => `<strong>${esc(s.nom + ' ' + s.prenom)}</strong>` },
        { h: 'Moyenne', r: s => `<strong class="${UI.noteClass(s.moyenne)}">${fmtNote(s.moyenne)}</strong>` },
        { h: 'Absences', r: s => +s.absences ? `<span class="status-badge danger">${s.absences}</span>` : '<span class="status-badge success">0</span>' },
        { h: 'Parent', r: s => esc(s.parent_nom || '—') },
        { h: '', r: s => s.parent_user_id ? `<button class="btn btn-outline btn-sm" onclick="writeParent(${s.parent_user_id}, '${esc(s.prenom)}')"><i data-lucide="mail"></i> Écrire au parent</button>` : '' },
    ], rows, 'Aucun élève.');
    window._studentRows = rows;
    UI.icons();
}

function exportStudents() {
    const r = window._studentRows || [];
    UI.downloadCSV('eleves.csv', ['Matricule', 'Nom', 'Prénom', 'Moyenne', 'Absences'],
        r.map(s => [s.matricule, s.nom, s.prenom, s.moyenne, s.absences]));
}

let _msgTo = null;
function writeParent(uid, prenom) {
    _msgTo = uid;
    document.getElementById('mp-name').textContent = prenom;
    document.getElementById('mp-subject').value = 'Concernant ' + prenom;
    document.getElementById('mp-body').value = '';
    UI.openModal('mp-modal');
}

document.getElementById('mp-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
        await post('../api/messages.php', {
            receiver_id: _msgTo,
            subject: document.getElementById('mp-subject').value,
            body: document.getElementById('mp-body').value
        });
        UI.closeModal('mp-modal');
        showToast('Message envoyé (le parent reçoit aussi un e-mail).');
    } catch (err) { fail(err); }
});

/* ---------- Évaluations ---------- */
async function loadEvals() {
    await loadAssignments();
    const rows = await api(P + 'evaluations');
    document.getElementById('evals-table').innerHTML = UI.table([
        { h: 'Titre', r: e => `<strong>${esc(e.titre)}</strong>` },
        { h: 'Classe', r: e => esc(e.classe_nom) },
        { h: 'Matière', r: e => esc(e.matiere_nom) },
        { h: 'Date', r: e => fmtDate(e.date_eval) },
        { h: 'Trim.', r: e => esc(e.trimestre) },
        { h: 'Notes saisies', r: e => e.nb_notes },
        { h: 'Moyenne /20', r: e => `<span class="${UI.noteClass(e.moyenne)}">${fmtNote(e.moyenne)}</span>` },
        { h: 'Actions', r: e => `<div class="actions-cell">
            <button class="btn btn-primary btn-sm" onclick="openGrades(${e.id})">Saisir les notes</button>
            <button class="btn btn-outline btn-sm" onclick='editEval(${JSON.stringify({ id: e.id, titre: e.titre, type: e.type, trimestre: e.trimestre, date_eval: e.date_eval, bareme: e.bareme, coefficient: e.coefficient, class_id: e.class_id, subject_id: e.subject_id }).replace(/'/g, "&#39;")})'>Modifier</button>
            <button class="btn btn-outline btn-sm" onclick="deleteEval(${e.id})">Supprimer</button>
        </div>` },
    ], rows, 'Aucune évaluation créée.');
}

function openEval() {
    S.editEval = null;
    document.querySelector('#eval-modal h2').textContent = 'Nouvelle évaluation';
    document.getElementById('ev-assign').innerHTML = assignOptions(); document.getElementById('ev-assign').disabled = false;
    document.getElementById('eval-form').reset();
    document.getElementById('ev-date').value = UI.todayISO();
    UI.openModal('eval-modal');
}
function editEval(e) {
    S.editEval = e.id;
    document.querySelector('#eval-modal h2').textContent = 'Modifier l\'évaluation';
    document.getElementById('ev-assign').innerHTML = assignOptions(); document.getElementById('ev-assign').value = e.class_id + '|' + e.subject_id; document.getElementById('ev-assign').disabled = true;
    document.getElementById('ev-titre').value = e.titre; document.getElementById('ev-type').value = e.type; document.getElementById('ev-tri').value = e.trimestre;
    document.getElementById('ev-date').value = String(e.date_eval).slice(0, 10); document.getElementById('ev-bareme').value = e.bareme; document.getElementById('ev-coef').value = e.coefficient;
    UI.openModal('eval-modal');
}

document.getElementById('eval-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const [cid, sid] = document.getElementById('ev-assign').value.split('|');
    try {
        await post(P + (S.editEval ? 'update_evaluation' : 'create_evaluation'), {
            id: S.editEval || undefined,
            titre: document.getElementById('ev-titre').value,
            class_id: +cid, subject_id: +sid,
            type: document.getElementById('ev-type').value,
            trimestre: document.getElementById('ev-tri').value,
            date_eval: document.getElementById('ev-date').value,
            bareme: +document.getElementById('ev-bareme').value,
            coefficient: +document.getElementById('ev-coef').value
        });
        UI.closeModal('eval-modal');
        e.target.reset();
        showToast(S.editEval ? 'Évaluation modifiée.' : 'Évaluation créée.');
        S.editEval = null; loadEvals();
    } catch (err) { fail(err); }
});

async function deleteEval(id) {
    if (!UI.confirmAction('Supprimer cette évaluation et toutes ses notes ?')) return;
    try {
        await del(P + 'delete_evaluation&id=' + id);
        showToast('Évaluation supprimée.');
        closeGrades(); loadEvals();
    } catch (e) { fail(e); }
}

async function openGrades(id) {
    const d = await api(P + 'grades&evaluation_id=' + id);
    S.evalId = id; S.gradeRows = d.rows; S.bareme = +d.evaluation.bareme;
    document.getElementById('grades-card').style.display = '';
    document.getElementById('grades-title').textContent = `${d.evaluation.titre} — notes sur ${S.bareme}`;
    document.getElementById('grades-table').innerHTML = UI.table([
        { h: 'Élève', r: s => `<strong>${esc(s.nom + ' ' + s.prenom)}</strong>` },
        { h: 'Note', r: s => `<input class="grade-input" type="number" min="0" max="${S.bareme}" step="0.25" data-sid="${s.student_id}" data-f="note" value="${s.note == null ? '' : esc(s.note)}" placeholder="/${S.bareme}">` },
        { h: 'Appréciation', r: s => `<input type="text" data-sid="${s.student_id}" data-f="commentaire" value="${esc(s.commentaire || '')}" style="min-width:220px">` },
    ], d.rows, 'Aucun élève dans cette classe.');
    document.getElementById('grades-card').scrollIntoView({ behavior: 'smooth' });
}

function exportGrades() {
    UI.downloadCSV('notes.csv', ['Matricule', 'Nom', 'Prénom', 'Note', 'Appréciation'],
        S.gradeRows.map(s => [s.matricule, s.nom, s.prenom,
            document.querySelector(`[data-sid="${s.student_id}"][data-f="note"]`)?.value ?? s.note,
            document.querySelector(`[data-sid="${s.student_id}"][data-f="commentaire"]`)?.value ?? '']));
}

function closeGrades() { document.getElementById('grades-card').style.display = 'none'; S.evalId = null; }

async function saveGrades() {
    const grades = S.gradeRows.map(s => {
        const note = document.querySelector(`[data-sid="${s.student_id}"][data-f="note"]`).value;
        const com = document.querySelector(`[data-sid="${s.student_id}"][data-f="commentaire"]`).value;
        return { student_id: s.student_id, note: note === '' ? null : +note, commentaire: com };
    });
    for (const g of grades) if (g.note !== null && (g.note < 0 || g.note > S.bareme)) return showToast(`Les notes doivent être comprises entre 0 et ${S.bareme}.`, 'error');
    try {
        const r = await post(P + 'save_grades', { evaluation_id: S.evalId, grades });
        showToast(r.message);
        loadEvals();
    } catch (e) { fail(e); }
}

/* ---------- Statistiques ---------- */
async function loadStatsView() {
    await loadAssignments();
    document.getElementById('stats-class').innerHTML = classOptions();
}

async function loadStats() {
    const cid = document.getElementById('stats-class').value; if (!cid) return;
    const d = await api(P + `stats&class_id=${cid}&trimestre=${document.getElementById('stats-tri').value}`);
    const dist = d.distribution;
    document.getElementById('stats-out').innerHTML = `
        <div class="kv" style="margin-bottom:16px">
            <div><small>Moyenne de la classe</small><b>${fmtNote(d.moyenne_classe)}</b></div>
            <div><small>Meilleure moyenne</small><b>${fmtNote(d.meilleure)}</b></div>
            <div><small>Moyenne la plus faible</small><b>${fmtNote(d.plus_faible)}</b></div>
            <div><small>Taux de réussite (≥ 10)</small><b>${d.taux_reussite ?? '—'}${d.taux_reussite !== null ? '%' : ''}</b></div>
        </div>
        <div class="grid-2">
            <div class="card">
                <div class="card-header-fun"><h3>Répartition des moyennes</h3></div>
                ${Charts.bars(Object.keys(dist), [{ name: 'Élèves', color: '#7c3aed', data: Object.values(dist) }])}
            </div>
            <div class="card table-card">
                <div class="card-header-fun"><h3>Classement</h3></div>
                ${UI.table([
                    { h: '#', r: (s, i) => i + 1 },
                    { h: 'Élève', r: s => esc(s.nom + ' ' + s.prenom) },
                    { h: 'Moyenne', r: s => `<strong class="${UI.noteClass(s.moyenne)}">${fmtNote(s.moyenne)}</strong>` },
                ], d.eleves, 'Aucune note.')}
            </div>
        </div>`;
}

/* ---------- Devoirs ---------- */
async function loadHomework() {
    await loadAssignments();
    const rows = await api(P + 'homework');
    document.getElementById('hw-table').innerHTML = UI.table([
        { h: 'Titre', r: h => `<strong>${esc(h.titre)}</strong><br><small>${esc(h.description || '')}</small>` },
        { h: 'Classe', r: h => esc(h.classe_nom) },
        { h: 'Matière', r: h => esc(h.matiere_nom) },
        { h: 'À rendre le', r: h => fmtDate(h.date_limite) },
        { h: '', r: h => `<button class="btn btn-outline btn-sm" onclick='editHw(${JSON.stringify({ id: h.id, titre: h.titre, description: h.description, date_limite: h.date_limite, class_id: h.class_id, subject_id: h.subject_id }).replace(/'/g, "&#39;")})'>Modifier</button>
        <button class="btn btn-outline btn-sm" onclick="deleteHw(${h.id})">Supprimer</button>` },
    ], rows, 'Aucun devoir publié.');
}

function openHw() {
    S.editHw = null; document.querySelector('#hw-modal h2').textContent = 'Nouveau devoir';
    document.getElementById('hw-assign').innerHTML = assignOptions(); document.getElementById('hw-assign').disabled = false;
    document.getElementById('hw-form').reset();
    UI.openModal('hw-modal');
}
function editHw(h) {
    S.editHw = h.id; document.querySelector('#hw-modal h2').textContent = 'Modifier le devoir';
    document.getElementById('hw-assign').innerHTML = assignOptions(); document.getElementById('hw-assign').value = h.class_id + '|' + h.subject_id; document.getElementById('hw-assign').disabled = true;
    document.getElementById('hw-titre').value = h.titre; document.getElementById('hw-date').value = String(h.date_limite).slice(0, 10); document.getElementById('hw-desc').value = h.description || '';
    UI.openModal('hw-modal');
}
function openMsgClass(cid, nom) {
    S.msgClass = cid; document.getElementById('msgc-sub').textContent = 'Destinataires : les familles de la classe ' + nom + ' (messagerie + e-mail).';
    document.getElementById('msgc-form').reset(); UI.openModal('msgc-modal');
}
document.getElementById('msgc-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
        const r = await post(P + 'message_class', { class_id: S.msgClass, subject: document.getElementById('msgc-subject').value, body: document.getElementById('msgc-body').value });
        UI.closeModal('msgc-modal'); showToast(r.message || 'Message envoyé.');
    } catch (err) { fail(err); }
});

document.getElementById('hw-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const [cid, sid] = document.getElementById('hw-assign').value.split('|');
    try {
        await post(P + (S.editHw ? 'update_homework' : 'create_homework'), {
            id: S.editHw || undefined,
            titre: document.getElementById('hw-titre').value,
            class_id: +cid, subject_id: +sid,
            date_limite: document.getElementById('hw-date').value,
            description: document.getElementById('hw-desc').value
        });
        UI.closeModal('hw-modal');
        e.target.reset();
        showToast(S.editHw ? 'Devoir modifié.' : 'Devoir publié.');
        S.editHw = null; loadHomework();
    } catch (err) { fail(err); }
});

async function deleteHw(id) {
    if (!UI.confirmAction('Supprimer ce devoir ?')) return;
    try { await del(P + 'delete_homework&id=' + id); showToast('Devoir supprimé.'); loadHomework(); }
    catch (e) { fail(e); }
}

/* ---------- Appel ---------- */
async function loadAbsView() {
    await loadAssignments();
    document.getElementById('att-class').innerHTML = classOptions();
    if (!document.getElementById('att-date').value) document.getElementById('att-date').value = UI.todayISO();
    document.getElementById('att-date').max = UI.todayISO();
}

async function loadAttendance() {
    const cid = document.getElementById('att-class').value;
    const date = document.getElementById('att-date').value; if (!cid) return;
    S.attRows = await api(P + `attendance&class_id=${cid}&date=${date}`);
    document.getElementById('att-table').innerHTML = UI.table([
        { h: 'Élève', r: s => `<strong>${esc(s.nom + ' ' + s.prenom)}</strong>` },
        { h: 'Présence', r: s => `<div class="att-row">
            <label><input type="radio" name="a${s.student_id}" value="" ${!s.type ? 'checked' : ''}> Présent</label>
            <label><input type="radio" name="a${s.student_id}" value="ABSENT" ${s.type === 'ABSENT' ? 'checked' : ''}> Absent</label>
            <label><input type="radio" name="a${s.student_id}" value="RETARD" ${s.type === 'RETARD' ? 'checked' : ''}> Retard</label>
        </div>` },
        { h: 'Justifiée', r: s => `<input type="checkbox" data-j="${s.student_id}" ${+s.justifie ? 'checked' : ''}>` },
        { h: 'Motif', r: s => `<input type="text" data-m="${s.student_id}" value="${esc(s.motif || '')}">` },
    ], S.attRows, 'Aucun élève.');
    document.getElementById('att-actions').style.display = S.attRows.length ? '' : 'none';
}

async function saveAttendance() {
    const records = S.attRows.map(s => ({
        student_id: s.student_id,
        type: (document.querySelector(`input[name="a${s.student_id}"]:checked`)?.value) || null,
        justifie: document.querySelector(`[data-j="${s.student_id}"]`).checked,
        motif: document.querySelector(`[data-m="${s.student_id}"]`).value
    }));
    try {
        const r = await post(P + 'save_attendance', {
            class_id: +document.getElementById('att-class').value,
            date: document.getElementById('att-date').value,
            records
        });
        showToast(r.message);
    } catch (e) { fail(e); }
}

/* ---------- Emploi du temps ---------- */
async function loadTimetable() {
    const rows = await api(P + 'timetable');
    document.getElementById('tt-table').innerHTML = UI.timetableGrid(rows, { empty: 'Aucun créneau planifié.' });
}

UI.setupNav(
    { dashboard: "Vue d'ensemble", classes: 'Mes classes', grades: 'Évaluations & notes', stats: 'Statistiques', homework: 'Devoirs', absences: "Faire l'appel", timetable: 'Emploi du temps', announcements: 'Annonces', messages: 'Messagerie' },
    { dashboard: loadDashboard, classes: loadClasses, grades: loadEvals, stats: loadStatsView, homework: loadHomework, absences: loadAbsView, timetable: loadTimetable,
      announcements: () => loadAnnouncements('ann-list'), messages: () => Messenger.init('msg-root') }
);
document.addEventListener('DOMContentLoaded', () => { UI.icons(); loadDashboard().catch(fail); Messenger.refreshBadge(); });
</script>
</body>
</html>
