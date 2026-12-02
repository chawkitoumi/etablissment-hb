<?php
require_once __DIR__ . '/../includes/auth.php';
protegerPage('ADMIN');

$isSuper  = ($_SESSION['role'] ?? '') === 'SUPER_ADMIN';
$fullName = htmlspecialchars(trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? '')), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - École Habib Bourguiba</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="admin-body">
<?php require_once __DIR__ . '/../includes/password_widget.php'; ?>
<div class="admin-layout">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header"><a href="#" class="logo"><div class="logo-icon"><i data-lucide="graduation-cap"></i></div><span class="logo-text">École Habib Bourguiba</span></a></div>
        <div class="sidebar-nav">
            <a href="#" class="nav-item active" data-target="dashboard"><i data-lucide="layout-dashboard"></i> Tableau de bord</a>
            <a href="#" class="nav-item" data-target="pending"><i data-lucide="shield-check"></i> Comptes en attente <span class="badge-count" id="b-pending" style="display:none">0</span></a>
            <a href="#" class="nav-item" data-target="prereg"><i data-lucide="user-plus"></i> Pré-inscriptions <span class="badge-count" id="b-prereg" style="display:none">0</span></a>

            <div class="nav-divider">Gestion</div>
            <a href="#" class="nav-item" data-target="users"><i data-lucide="users"></i> Utilisateurs</a>
            <a href="#" class="nav-item" data-target="list_students"><i data-lucide="graduation-cap"></i> Dossiers élèves</a>
            <a href="#" class="nav-item" data-target="list_teachers"><i data-lucide="presentation"></i> Dossiers enseignants</a>
            <a href="#" class="nav-item" data-target="list_parents"><i data-lucide="user-check"></i> Dossiers parents</a>

            <div class="nav-divider">Structure</div>
            <a href="#" class="nav-item" data-target="classes"><i data-lucide="school"></i> Classes</a>
            <a href="#" class="nav-item" data-target="subjects"><i data-lucide="book"></i> Matières</a>
            <a href="#" class="nav-item" data-target="rooms"><i data-lucide="door-open"></i> Salles</a>
            <a href="#" class="nav-item" data-target="assignments"><i data-lucide="link"></i> Affectations enseignants</a>
            <a href="#" class="nav-item" data-target="timetable"><i data-lucide="calendar"></i> Emploi du temps</a>

            <div class="nav-divider">Pédagogie</div>
            <a href="#" class="nav-item" data-target="evaluations"><i data-lucide="clipboard-check"></i> Évaluations</a>
            <a href="#" class="nav-item" data-target="report_cards"><i data-lucide="file-text"></i> Bulletins</a>

            <div class="nav-divider">Administration</div>
            <a href="#" class="nav-item" data-target="payments"><i data-lucide="wallet"></i> Paiements</a>
            <a href="#" class="nav-item" data-target="announcements"><i data-lucide="megaphone"></i> Annonces</a>
            <a href="#" class="nav-item" data-target="messages"><i data-lucide="message-square"></i> Messagerie <span class="badge-count" data-unread-badge style="display:none">0</span></a>
            <a href="#" class="nav-item" data-target="reclamations"><i data-lucide="clipboard-list"></i> Réclamations</a>
            <a href="#" class="nav-item" data-target="audit"><i data-lucide="history"></i> Journal d'activité</a>
            <?php if ($isSuper): ?>
            <div class="nav-divider">Super administrateur</div>
            <a href="super_admin.php" class="nav-item"><i data-lucide="building-2"></i> Gestion des écoles</a>
            <?php endif; ?>
        </div>
        <div class="sidebar-footer">
            <a href="#" class="logout-btn" onclick="openPwdModal();return false;"><i data-lucide="key-round"></i> Mot de passe</a>
            <a href="../api/auth/logout.php" class="logout-btn"><i data-lucide="log-out"></i> Déconnexion</a>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div class="topbar-left"><button class="mobile-toggle" id="mobile-toggle"><i data-lucide="menu"></i></button><h2 id="page-title">Tableau de bord</h2></div>
            <div class="topbar-right">
                <?php if ($isSuper): ?><select id="school-select" title="École cible pour les créations" style="min-width:190px"></select><?php endif; ?>
                <div class="user-profile"><img src="https://ui-avatars.com/api/?name=<?= urlencode($fullName ?: 'Admin') ?>&background=6366f1&color=fff" alt=""><span><?= $fullName ?: 'Direction' ?></span></div>
            </div>
        </header>

        <div class="content-wrapper">
            <!-- DASHBOARD -->
            <div class="view-section active" id="view-dashboard">
                <div class="page-header"><div><h1>Tableau de bord</h1><p>Vue d'ensemble de l'établissement.</p></div></div>
                <div class="kpi-grid" id="dash-kpis"></div>
                <div class="grid-2">
                    <div class="card"><div class="card-header-fun"><h3>Élèves par classe</h3></div><div id="dash-classes"></div></div>
                    <div class="card"><div class="card-header-fun"><h3>Dernières actions</h3><a href="#" class="link-sm" onclick="goTo('audit');return false;">Journal complet</a></div><div class="dash-list" id="dash-activity"></div></div>
                </div>
                <div class="card"><div class="card-header-fun"><h3>Derniers paiements</h3></div><div class="dash-list" id="dash-payments"></div></div>
            </div>

            <!-- COMPTES EN ATTENTE -->
            <div class="view-section" id="view-pending">
                <div class="page-header"><div><h1>Comptes en attente</h1><p>Demandes d'inscription à valider (enseignants, parents, élèves, comptables).</p></div></div>
                <div class="card table-card" id="pending-table"></div>
            </div>

            <!-- PRÉ-INSCRIPTIONS -->
            <div class="view-section" id="view-prereg">
                <div class="page-header"><div><h1>Pré-inscriptions</h1><p>Demandes d'inscription d'enfants déposées par les parents.</p></div></div>
                <div class="card table-card" id="prereg-table"></div>
            </div>

            <!-- VUE GÉNÉRIQUE CRUD -->
            <div class="view-section" id="view-generic">
                <div class="page-header"><div><h1 id="g-title"></h1><p id="g-sub"></p></div><button class="btn btn-primary" id="g-add"><i data-lucide="plus"></i> Ajouter</button></div>
                <div class="toolbar"><input type="search" id="g-search" placeholder="Rechercher…"><select id="g-filter" style="display:none"></select></div>
                <div class="card table-card" id="g-table"></div>
            </div>

            <!-- ÉVALUATIONS -->
            <div class="view-section" id="view-evaluations">
                <div class="page-header"><div><h1>Évaluations</h1><p>Toutes les évaluations de l'établissement (créées par les enseignants).</p></div></div>
                <div class="card table-card" id="eval-table"></div>
            </div>

            <!-- BULLETINS -->
            <div class="view-section" id="view-report_cards">
                <div class="page-header"><div><h1>Bulletins</h1><p>Génération automatique à partir des notes, avec classement et mention.</p></div></div>
                <div class="card" style="padding:16px;margin-bottom:16px">
                    <div class="toolbar" style="margin:0"><strong>Générer les bulletins d'une classe :</strong>
                        <select id="rc-class"></select><select id="rc-tri"><option>T1</option><option>T2</option><option>T3</option></select>
                        <button class="btn btn-primary btn-sm" onclick="generateClass()"><i data-lucide="wand-2"></i> Générer</button></div>
                </div>
                <div class="toolbar"><select id="rc-filter-class" onchange="loadReportCards()"></select><select id="rc-filter-tri" onchange="loadReportCards()"><option value="">Tous trimestres</option><option>T1</option><option>T2</option><option>T3</option></select></div>
                <div class="card table-card" id="rc-table"></div>
                <div id="rc-detail" style="margin-top:16px"></div>
            </div>

            <!-- PAIEMENTS -->
            <div class="view-section" id="view-payments">
                <div class="page-header"><div><h1>Paiements</h1><p>Suivi des encaissements (la saisie courante se fait dans l'espace comptable).</p></div></div>
                <div class="card table-card" id="pay-table"></div>
            </div>

            <!-- MESSAGERIE -->
            <div class="view-section" id="view-messages"><div class="page-header"><div><h1>Messagerie</h1></div></div><div id="msg-root"></div></div>

            <!-- JOURNAL -->
            <div class="view-section" id="view-audit">
                <div class="page-header"><div><h1>Journal d'activité</h1><p>Toutes les actions effectuées sur la plateforme (création, modification, suppression, validation…).</p></div>
                    <button class="btn btn-outline" onclick="exportAudit()"><i data-lucide="download"></i> Exporter CSV</button></div>
                <div class="toolbar">
                    <input type="search" id="au-q" placeholder="Rechercher…">
                    <select id="au-action"><option value="">Toutes actions</option><option value="CREATE">Création</option><option value="UPDATE">Modification</option><option value="DELETE">Suppression</option><option value="APPROVE">Validation</option><option value="REJECT">Rejet</option><option value="GENERATE">Génération</option><option value="CANCEL">Annulation</option><option value="LOGIN">Connexion</option><option value="REGISTER">Inscription</option></select>
                    <select id="au-role"><option value="">Tous rôles</option><option value="ADMIN">Admin</option><option value="COMPTABLE">Comptable</option><option value="ENSEIGNANT">Enseignant</option><option value="PARENT">Parent</option><option value="ELEVE">Élève</option></select>
                    <input type="date" id="au-from" title="Du"><input type="date" id="au-to" title="Au">
                    <button class="btn btn-primary btn-sm" onclick="loadAudit(0)">Filtrer</button>
                </div>
                <div class="card table-card" id="au-table"></div>
                <div class="toolbar" style="justify-content:center;margin-top:12px"><button class="btn btn-outline btn-sm" id="au-prev">← Précédent</button><span id="au-page"></span><button class="btn btn-outline btn-sm" id="au-next">Suivant →</button></div>
            </div>
        </div>
    </main>
</div>

<!-- Modale générique -->
<div class="modal-overlay" id="g-modal"><div class="modal-content">
    <button class="modal-close" onclick="UI.closeModal('g-modal')"><i data-lucide="x"></i></button>
    <h2 id="g-modal-title"></h2>
    <form id="g-form"><div id="g-fields"></div>
        <div class="form-actions"><button type="button" class="btn btn-outline" onclick="UI.closeModal('g-modal')">Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div></form>
</div></div>

<!-- Modale approbation pré-inscription -->
<div class="modal-overlay" id="pre-modal"><div class="modal-content">
    <button class="modal-close" onclick="UI.closeModal('pre-modal')"><i data-lucide="x"></i></button>
    <h2>Accepter l'inscription</h2>
    <p style="margin-bottom:12px">Enfant : <strong id="pre-name"></strong></p>
    <div class="form-group"><label>Classe d'affectation</label><select id="pre-class"></select></div>
    <div class="form-actions"><button class="btn btn-outline" onclick="UI.closeModal('pre-modal')">Annuler</button><button class="btn btn-primary" onclick="confirmPre()">Accepter et créer le dossier</button></div>
</div></div>

<script src="../assets/js/common.js"></script>
<script src="../assets/js/messenger.js"></script>
<script src="../assets/js/bulletin.js"></script>
<script>
const { esc, fmtDate, fmtNote, fmtTND, api, post, put, del, fail, showToast, badge, MODES, CATS } = UI;
const A = '../api/';
const IS_SUPER = <?= $isSuper ? 'true' : 'false' ?>;
const ROLES = { ADMIN: 'Administrateur', COMPTABLE: 'Comptable', ENSEIGNANT: 'Enseignant', PARENT: 'Parent', ELEVE: 'Élève', SUPER_ADMIN: 'Super admin' };
const STATUTS = ['ACTIF', 'EN_ATTENTE', 'REJETE'];
const JOURS = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
const cache = {};
const schoolId = () => IS_SUPER ? (+document.getElementById('school-select').value || null) : null;
const withSchool = (b) => { const s = schoolId(); return s ? { ...b, school_id: s } : b; };

/* ---------- listes de référence (mises en cache brièvement) ---------- */
const REF = {
    classes:  async () => (await api(A + 'classes.php')).map(c => ({ v: c.id, l: c.nom })),
    parents:  async () => (await api(A + 'users.php?action=get_parents')).map(p => ({ v: p.id, l: `${p.prenom} ${p.nom}` })),
    niveaux:  async () => (await api(A + 'accounting.php?action=niveaux')).map(n => ({ v: n.id, l: n.libelle })),
    subjects: async () => (await api(A + 'subjects.php')).map(s => ({ v: s.id, l: s.nom })),
    rooms:    async () => (await api(A + 'rooms.php')).map(r => ({ v: r.id, l: r.nom })),
    teachers: async () => (await api(A + 'list_teachers.php')).map(t => ({ v: t.profile_id, l: `${t.prenom} ${t.nom}` })),
    students: async () => (await api(A + 'list_students.php')).map(s => ({ v: s.profile_id, l: `${s.prenom} ${s.nom}` + (s.classe_nom ? ' — ' + s.classe_nom : '') })),
};
async function ref(name) { return REF[name](); }

/* ---------- définition des entités CRUD ---------- */
const avatar = (p, n, sub) => `<div style="display:flex;align-items:center;gap:10px"><img src="https://ui-avatars.com/api/?name=${encodeURIComponent((p || '') + ' ' + (n || ''))}&background=6366f1&color=fff&size=36" style="width:36px;height:36px;border-radius:50%" alt=""><div><strong>${esc((p || '') + ' ' + (n || ''))}</strong>${sub ? `<br><small style="color:var(--text-muted)">${esc(sub)}</small>` : ''}</div></div>`;
const ENT = {
    users: { title: 'Utilisateurs', sub: 'Tous les comptes de la plateforme.', api: 'users.php', idKey: 'id', filter: { k: 'role', opts: Object.entries(ROLES).filter(([k]) => k !== 'SUPER_ADMIN') },
        cols: [{ h: 'Utilisateur', r: u => avatar(u.prenom, u.nom, u.email) }, { h: 'Rôle', r: u => `<span class="badge-cat">${esc(ROLES[u.role] || u.role)}</span>` }, { h: 'Téléphone', r: u => esc(u.telephone || '—') }, { h: 'Statut', r: u => badge(u.statut) }],
        fields: () => [
            { k: 'nom', l: 'Nom', req: 1 }, { k: 'prenom', l: 'Prénom' }, { k: 'email', l: 'Email', t: 'email', req: 1 }, { k: 'telephone', l: 'Téléphone', t: 'tel' },
            { k: 'role', l: 'Rôle', t: 'select', req: 1, createOnly: 1, opts: Object.entries(ROLES).filter(([k]) => !['SUPER_ADMIN', ...(IS_SUPER ? [] : ['ADMIN'])].includes(k)).map(([v, l]) => ({ v, l })) },
            { k: 'statut', l: 'Statut', t: 'select', opts: STATUTS.map(v => ({ v, l: v })) },
            { k: 'password', l: 'Mot de passe (vide = généré automatiquement)', t: 'password', createOnly: 1 },
            { k: 'specialite', l: 'Spécialité (enseignant)', showIf: f => f.role === 'ENSEIGNANT', createOnly: 1 },
            { k: 'class_id', l: 'Classe (élève)', t: 'select', ref: 'classes', showIf: f => f.role === 'ELEVE', createOnly: 1 },
            { k: 'parent_id', l: 'Parent (élève)', t: 'select', ref: 'parents', showIf: f => f.role === 'ELEVE', createOnly: 1 },
        ], editBody: (r, b) => ({ ...b, id: r.id }) },
    list_students: { title: 'Dossiers élèves', sub: 'Chaque élève avec sa classe et son parent.', api: 'list_students.php', idKey: 'profile_id', filter: { k: 'class_id', ref: 'classes', label: 'Toutes les classes' },
        cols: [{ h: 'Élève', r: s => avatar(s.prenom, s.nom, s.matricule) }, { h: 'Classe', r: s => esc(s.classe_nom || '—') }, { h: 'Parent', r: s => esc(s.parent_nom || '—') }, { h: 'Naissance', r: s => fmtDate(s.date_naissance) }, { h: 'Statut', r: s => badge(s.statut) }],
        fields: () => [{ k: 'nom', l: 'Nom', req: 1 }, { k: 'prenom', l: 'Prénom', req: 1 }, { k: 'email', l: 'Email', t: 'email', req: 1 }, { k: 'telephone', l: 'Téléphone', t: 'tel' },
            { k: 'date_naissance', l: 'Date de naissance', t: 'date' }, { k: 'sexe', l: 'Sexe', t: 'select', opts: [{ v: 'M', l: 'Garçon' }, { v: 'F', l: 'Fille' }] },
            { k: 'class_id', l: 'Classe', t: 'select', ref: 'classes' }, { k: 'parent_id', l: 'Parent', t: 'select', ref: 'parents' }],
        editBody: (r, b) => ({ ...b, profile_id: r.profile_id, user_id: r.user_id }) },
    list_teachers: { title: 'Dossiers enseignants', sub: 'Enseignants et leur spécialité.', api: 'list_teachers.php', idKey: 'profile_id',
        cols: [{ h: 'Enseignant', r: t => avatar(t.prenom, t.nom, t.email) }, { h: 'Matricule', r: t => esc(t.matricule || '—') }, { h: 'Spécialité', r: t => esc(t.specialite || '—') }, { h: 'Téléphone', r: t => esc(t.telephone || '—') }],
        fields: () => [{ k: 'nom', l: 'Nom', req: 1 }, { k: 'prenom', l: 'Prénom', req: 1 }, { k: 'email', l: 'Email', t: 'email', req: 1 }, { k: 'telephone', l: 'Téléphone', t: 'tel' }, { k: 'specialite', l: 'Spécialité' }],
        editBody: (r, b) => ({ ...b, profile_id: r.profile_id, user_id: r.user_id }) },
    list_parents: { title: 'Dossiers parents', sub: 'Parents et tuteurs.', api: 'list_parents.php', idKey: 'profile_id',
        cols: [{ h: 'Parent', r: p => avatar(p.prenom, p.nom, p.email) }, { h: 'Lien', r: p => esc(p.lien_parente || '—') }, { h: 'Téléphone', r: p => esc(p.telephone || '—') }],
        fields: () => [{ k: 'nom', l: 'Nom', req: 1 }, { k: 'prenom', l: 'Prénom', req: 1 }, { k: 'email', l: 'Email', t: 'email', req: 1 }, { k: 'telephone', l: 'Téléphone', t: 'tel' },
            { k: 'lien_parente', l: 'Lien de parenté', t: 'select', opts: [{ v: 'PERE', l: 'Père' }, { v: 'MERE', l: 'Mère' }, { v: 'TUTEUR', l: 'Tuteur' }] }],
        editBody: (r, b) => ({ ...b, profile_id: r.profile_id, user_id: r.user_id }) },
    classes: { title: 'Classes', sub: 'Classes de l\'année scolaire.', api: 'classes.php', idKey: 'id',
        cols: [{ h: 'Classe', r: c => `<strong>${esc(c.nom)}</strong>` }, { h: 'Niveau', r: c => esc(c.niveau_libelle || '—') }, { h: 'Effectif', r: c => `${c.effectif ?? 0} / ${c.capacite}` }, { h: 'Année', r: c => esc(c.annee_scolaire) }],
        fields: () => [{ k: 'nom', l: 'Nom de la classe', req: 1 }, { k: 'niveau_id', l: 'Niveau', t: 'select', ref: 'niveaux', req: 1 }, { k: 'capacite', l: 'Capacité', t: 'number', def: 30 }],
        editBody: (r, b) => ({ ...b, id: r.id }) },
    subjects: { title: 'Matières', sub: 'Matières enseignées et coefficients.', api: 'subjects.php', idKey: 'id',
        cols: [{ h: 'Matière', r: s => `<strong>${esc(s.nom)}</strong>` }, { h: 'Coefficient', r: s => s.coefficient }],
        fields: () => [{ k: 'nom', l: 'Nom', req: 1 }, { k: 'coefficient', l: 'Coefficient', t: 'number', step: '1', def: 1 }], editBody: (r, b) => ({ ...b, id: r.id }) },
    rooms: { title: 'Salles', sub: 'Salles de classe et capacités.', api: 'rooms.php', idKey: 'id',
        cols: [{ h: 'Salle', r: s => `<strong>${esc(s.nom)}</strong>` }, { h: 'Capacité', r: s => s.capacite }],
        fields: () => [{ k: 'nom', l: 'Nom', req: 1 }, { k: 'capacite', l: 'Capacité', t: 'number', def: 30 }], editBody: (r, b) => ({ ...b, id: r.id }) },
    assignments: { title: 'Affectations enseignants', sub: 'Détermine quelles classes et matières chaque enseignant peut gérer (notes, devoirs, appel).', api: 'assignments.php', idKey: 'id', noEdit: 1,
        cols: [{ h: 'Enseignant', r: a => `<strong>${esc(a.enseignant_nom)}</strong>` }, { h: 'Classe', r: a => esc(a.classe_nom) }, { h: 'Matière', r: a => esc(a.matiere_nom) }],
        fields: () => [{ k: 'teacher_id', l: 'Enseignant', t: 'select', ref: 'teachers', req: 1 }, { k: 'class_id', l: 'Classe', t: 'select', ref: 'classes', req: 1 }, { k: 'subject_id', l: 'Matière', t: 'select', ref: 'subjects', req: 1 }] },
    timetable: { title: 'Emploi du temps', sub: 'Planning hebdomadaire des cours.', api: 'timetable.php', idKey: 'id', noEdit: 1,
        cols: [{ h: 'Jour', r: t => `<strong>${esc(t.jour)}</strong>` }, { h: 'Horaire', r: t => `${esc(String(t.heure_debut).slice(0, 5))} – ${esc(String(t.heure_fin).slice(0, 5))}` }, { h: 'Classe', r: t => esc(t.classe || '—') }, { h: 'Matière', r: t => esc(t.matiere || '—') }, { h: 'Enseignant', r: t => esc(t.enseignant || '—') }, { h: 'Salle', r: t => esc(t.salle || '—') }],
        fields: () => [{ k: 'class_id', l: 'Classe', t: 'select', ref: 'classes', req: 1 }, { k: 'subject_id', l: 'Matière', t: 'select', ref: 'subjects', req: 1 }, { k: 'teacher_id', l: 'Enseignant', t: 'select', ref: 'teachers', req: 1 },
            { k: 'room_id', l: 'Salle', t: 'select', ref: 'rooms', req: 1 }, { k: 'jour', l: 'Jour', t: 'select', opts: JOURS.map(v => ({ v, l: v })), req: 1 },
            { k: 'heure_debut', l: 'Début', t: 'time', req: 1, def: '08:00' }, { k: 'heure_fin', l: 'Fin', t: 'time', req: 1, def: '09:00' }] },
    announcements: { title: 'Annonces', sub: 'Communications destinées aux parents, enseignants et élèves.', api: 'announcements.php', idKey: 'id', noEdit: 1,
        cols: [{ h: 'Titre', r: a => `<strong>${esc(a.title)}</strong><br><small>${esc(String(a.content).slice(0, 90))}</small>` }, { h: 'Type', r: a => `<span class="badge-cat">${esc(a.type)}</span>` }, { h: 'Public', r: a => esc(a.audience) }, { h: 'Date', r: a => fmtDate(a.created_at) }],
        fields: () => [{ k: 'title', l: 'Titre', req: 1 }, { k: 'content', l: 'Contenu', t: 'textarea', req: 1 },
            { k: 'type', l: 'Type', t: 'select', opts: ['INFORMATION', 'URGENT', 'EVENEMENT'].map(v => ({ v, l: v })) }, { k: 'audience', l: 'Public', t: 'select', opts: ['TOUS', 'PARENTS', 'ENSEIGNANTS', 'ELEVES'].map(v => ({ v, l: v })) }] },
    reclamations: { title: 'Réclamations', sub: 'Demandes et réclamations reçues.', api: 'reclamations.php', idKey: 'id', noAdd: 1, noEdit: 1,
        cols: [{ h: 'Date', r: r => fmtDate(r.date) }, { h: 'Auteur', r: r => esc(r.user || '—') }, { h: 'Sujet', r: r => `<strong>${esc(r.sujet)}</strong><br><small>${esc(r.description)}</small>` },
            { h: 'Statut', r: r => `<select onchange="setReclamation(${r.id}, this.value)">${['OUVERTE', 'EN_COURS', 'RESOLUE', 'FERMEE'].map(s => `<option value="${s}" ${r.statut === s ? 'selected' : ''}>${s}</option>`).join('')}</select>` }] },
};

let G = { key: null, rows: [], editing: null, fields: [] };

async function openEntity(key) {
    const e = ENT[key]; G.key = key; G.editing = null;
    document.getElementById('g-title').textContent = e.title; document.getElementById('g-sub').textContent = e.sub;
    document.getElementById('g-add').style.display = e.noAdd ? 'none' : '';
    document.getElementById('g-search').value = '';
    const f = document.getElementById('g-filter');
    if (e.filter) {
        const opts = e.filter.opts ? e.filter.opts.map(([v, l]) => ({ v, l })) : await ref(e.filter.ref);
        f.innerHTML = `<option value="">${esc(e.filter.label || 'Tous')}</option>` + opts.map(o => `<option value="${esc(o.v)}">${esc(o.l)}</option>`).join(''); f.style.display = '';
    } else f.style.display = 'none';
    await reloadEntity();
}
async function reloadEntity() { const e = ENT[G.key]; G.rows = await api(A + e.api); renderEntity(); }
function renderEntity() {
    const e = ENT[G.key], q = document.getElementById('g-search').value.toLowerCase(), fv = document.getElementById('g-filter').value;
    const rows = G.rows.filter(r => (!q || JSON.stringify(r).toLowerCase().includes(q)) && (!fv || !e.filter || String(r[e.filter.k]) === fv));
    const cols = [...e.cols, { h: 'Actions', r: r => `${e.noEdit ? '' : `<button class="btn btn-outline btn-sm" onclick="editRow('${esc(r[e.idKey])}')"><i data-lucide="pencil"></i></button>`}
        ${G.key === 'reclamations' || e.noDelete ? '' : ''}<button class="btn btn-outline btn-sm" onclick="deleteRow('${esc(r[e.idKey])}')"><i data-lucide="trash-2"></i></button>` }];
    document.getElementById('g-table').innerHTML = UI.table(cols, rows, 'Aucun enregistrement.'); UI.icons();
}
document.getElementById('g-search').addEventListener('input', renderEntity);
document.getElementById('g-filter').addEventListener('change', renderEntity);
document.getElementById('g-add').addEventListener('click', () => openForm(null));
const rowById = (id) => G.rows.find(r => String(r[ENT[G.key].idKey]) === String(id));
const editRow = (id) => openForm(rowById(id));

async function openForm(row) {
    const e = ENT[G.key]; G.editing = row;
    G.fields = e.fields();
    for (const f of G.fields) if (f.ref) f.opts = await ref(f.ref);
    document.getElementById('g-modal-title').textContent = (row ? 'Modifier — ' : 'Ajouter — ') + e.title.toLowerCase();
    const vals = {}; G.fields.forEach(f => vals[f.k] = row ? (row[f.k] ?? '') : (f.def ?? ''));
    G.vals = vals; drawFields(); UI.openModal('g-modal');
}
function drawFields() {
    const wrap = document.getElementById('g-fields');
    wrap.innerHTML = G.fields.filter(f => !(G.editing && f.createOnly) && (!f.showIf || f.showIf(G.vals))).map(f => {
        const v = G.vals[f.k] ?? '', id = 'gf-' + f.k, req = f.req ? 'required' : '';
        let input;
        if (f.t === 'select') input = `<select id="${id}" ${req}><option value="">— Choisir —</option>${(f.opts || []).map(o => `<option value="${esc(o.v)}" ${String(o.v) === String(v) ? 'selected' : ''}>${esc(o.l)}</option>`).join('')}</select>`;
        else if (f.t === 'textarea') input = `<textarea id="${id}" rows="4" ${req}>${esc(v)}</textarea>`;
        else input = `<input id="${id}" type="${f.t || 'text'}" value="${esc(v)}" ${req} ${f.step ? `step="${f.step}"` : ''} ${f.t === 'password' ? 'autocomplete="new-password"' : ''}>`;
        return `<div class="form-group"><label>${esc(f.l)}</label>${input}</div>`;
    }).join('');
    G.fields.forEach(f => { const el = document.getElementById('gf-' + f.k); if (el) el.addEventListener('input', () => { G.vals[f.k] = el.value; if (G.fields.some(x => x.showIf)) { const act = document.activeElement?.id; if (f.k === 'role') drawFields(); } }); });
}
document.getElementById('g-form').addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const e = ENT[G.key], body = {};
    G.fields.forEach(f => { if (G.editing && f.createOnly) return; if (f.showIf && !f.showIf(G.vals)) return; const v = G.vals[f.k]; if (v !== '' && v !== undefined) body[f.k] = f.t === 'number' ? +v : v; });
    try {
        const r = G.editing ? await put(A + e.api, e.editBody ? e.editBody(G.editing, body) : body) : await post(A + e.api, withSchool(body));
        UI.closeModal('g-modal');
        const tmp = r.mot_de_passe_temporaire || r.temp_password;
        showToast(tmp ? `Créé. Mot de passe temporaire : ${tmp}` : (r.message || 'Enregistré.'));
        if (tmp) window.prompt('Mot de passe temporaire (à communiquer à l\'utilisateur) :', tmp);
        await reloadEntity(); refreshBadges();
    } catch (err) { fail(err); }
});
async function deleteRow(id) {
    if (!UI.confirmAction('Confirmer la suppression ? Cette action sera enregistrée dans le journal.')) return;
    try { const r = await del(A + ENT[G.key].api + '?id=' + encodeURIComponent(id)); showToast(r.message || 'Supprimé.'); await reloadEntity(); refreshBadges(); } catch (e) { fail(e); }
}
async function setReclamation(id, statut) { try { await put(A + 'reclamations.php', { id, statut }); showToast('Statut mis à jour.'); } catch (e) { fail(e); } }

/* ---------- Dashboard ---------- */
async function loadDashboard() {
    const k = (await api(A + 'dashboard.php')).kpis;
    document.getElementById('dash-kpis').innerHTML = [
        ['graduation-cap', 'bg-blue', k.total_eleves, 'Élèves'], ['presentation', 'bg-green', k.total_enseignants, 'Enseignants'], ['user-check', 'bg-orange', k.total_parents, 'Parents'], ['school', 'bg-blue', k.total_classes, 'Classes'],
        ['wallet', 'bg-green', fmtTND(k.total_encaisse), 'Encaissé'], ['alert-circle', 'bg-red', fmtTND(k.reste_a_payer), `Reste à encaisser${k.taux_recouvrement !== null ? ' · ' + k.taux_recouvrement + '% recouvré' : ''}`],
        ['shield-check', 'bg-orange', k.comptes_en_attente, 'Comptes à valider'], ['user-plus', 'bg-orange', k.preinscriptions_en_attente, 'Pré-inscriptions à traiter'],
        ['clipboard-list', 'bg-red', k.reclamations_ouvertes, 'Réclamations ouvertes'], ['user-x', 'bg-red', k.absences_semaine, 'Absences (7 jours)'],
    ].map(([i, c, v, l]) => `<div class="kpi-card"><div class="kpi-icon ${c}"><i data-lucide="${i}"></i></div><h3>${esc(v)}</h3><p>${esc(l)}</p></div>`).join('');
    document.getElementById('dash-classes').innerHTML = UI.barChart(k.eleves_par_classe.map(c => ({ label: c.classe, value: +c.effectif })));
    document.getElementById('dash-activity').innerHTML = k.activite_recente.length ? k.activite_recente.map(a => `<div class="dash-item"><div class="dash-info"><h4>${esc(a.description || a.action)}</h4><p>${esc(a.user_nom || 'Système')} · ${fmtDate(a.created_at)}</p></div></div>`).join('') : '<div style="padding:20px;color:var(--text-muted)">Aucune activité.</div>';
    document.getElementById('dash-payments').innerHTML = k.derniers_paiements.length ? k.derniers_paiements.map(p => `<div class="dash-item"><div class="dash-info"><h4>${esc(p.eleve)}</h4><p>${fmtDate(p.date_paiement)}</p></div><strong class="text-green">${fmtTND(p.montant)}</strong></div>`).join('') : '<div style="padding:20px;color:var(--text-muted)">Aucun paiement.</div>';
    setBadge('b-pending', k.comptes_en_attente); setBadge('b-prereg', k.preinscriptions_en_attente); UI.icons();
}
function setBadge(id, n) { const b = document.getElementById(id); b.textContent = n; b.style.display = n ? '' : 'none'; }
async function refreshBadges() { try { const k = (await api(A + 'dashboard.php')).kpis; setBadge('b-pending', k.comptes_en_attente); setBadge('b-prereg', k.preinscriptions_en_attente); } catch (e) {} }

/* ---------- Comptes en attente ---------- */
async function loadPending() {
    const rows = await api(A + 'pending_accounts.php');
    document.getElementById('pending-table').innerHTML = UI.table([
        { h: 'Utilisateur', r: u => avatar(u.prenom, u.nom, u.email) }, { h: 'Rôle', r: u => `<span class="badge-cat">${esc(ROLES[u.role] || u.role)}</span>` },
        { h: 'Téléphone', r: u => esc(u.telephone || '—') }, { h: 'Demande du', r: u => fmtDate(u.date) },
        { h: 'Décision', r: u => `<button class="btn btn-primary btn-sm" onclick="decide(${u.id},'approve')">Approuver</button> <button class="btn btn-outline btn-sm" onclick="decide(${u.id},'reject')">Refuser</button>` },
    ], rows, 'Aucune demande en attente.');
}
async function decide(id, action) {
    if (action === 'reject' && !UI.confirmAction('Refuser ce compte ?')) return;
    try { const r = await post(A + 'pending_accounts.php', { id, action }); showToast(r.message); loadPending(); refreshBadges(); } catch (e) { fail(e); }
}

/* ---------- Pré-inscriptions ---------- */
let PRE = [], PRE_ID = null;
async function loadPrereg() {
    PRE = await api(A + 'pre_registrations.php');
    document.getElementById('prereg-table').innerHTML = UI.table([
        { h: 'Enfant', r: r => `<strong>${esc(r.prenom + ' ' + r.nom)}</strong><br><small>${fmtDate(r.date_naissance)}</small>` }, { h: 'Niveau', r: r => esc(r.niveau_libelle || '—') },
        { h: 'Parent', r: r => esc(r.parent_nom) + (r.parent_telephone ? `<br><small>${esc(r.parent_telephone)}</small>` : '') }, { h: 'Déposée le', r: r => fmtDate(r.created_at) }, { h: 'Statut', r: r => badge(r.statut) },
        { h: 'Décision', r: r => r.statut === 'EN_ATTENTE' ? `<button class="btn btn-primary btn-sm" onclick="openPre(${r.id})">Accepter</button> <button class="btn btn-outline btn-sm" onclick="rejectPre(${r.id})">Refuser</button>` : '' },
    ], PRE, "Aucune demande d'inscription.");
}
async function openPre(id) {
    const r = PRE.find(x => x.id == id); PRE_ID = id;
    document.getElementById('pre-name').textContent = `${r.prenom} ${r.nom}`;
    const cl = await api(A + 'classes.php');
    document.getElementById('pre-class').innerHTML = '<option value="">Automatique (selon le niveau)</option>' + cl.map(c => `<option value="${c.id}" ${r.niveau_id && c.niveau_id == r.niveau_id ? 'selected' : ''}>${esc(c.nom)}</option>`).join('');
    UI.openModal('pre-modal');
}
async function confirmPre() {
    try { const r = await post(A + 'pre_registrations.php', { id: PRE_ID, action: 'approve', class_id: document.getElementById('pre-class').value || null });
          UI.closeModal('pre-modal'); showToast(r.message); loadPrereg(); refreshBadges(); } catch (e) { fail(e); }
}
async function rejectPre(id) { if (!UI.confirmAction('Refuser cette demande ?')) return; try { await post(A + 'pre_registrations.php', { id, action: 'reject' }); showToast('Demande refusée.'); loadPrereg(); refreshBadges(); } catch (e) { fail(e); } }

/* ---------- Évaluations / paiements (lecture) ---------- */
async function loadEvaluations() {
    const rows = await api(A + 'evaluations.php');
    document.getElementById('eval-table').innerHTML = UI.table([
        { h: 'Date', r: e => fmtDate(e.date_eval) }, { h: 'Évaluation', r: e => `<strong>${esc(e.titre)}</strong>` }, { h: 'Classe', r: e => esc(e.classe_nom || '—') }, { h: 'Matière', r: e => esc(e.matiere_nom || '—') },
        { h: 'Enseignant', r: e => esc(e.enseignant_nom || '—') }, { h: 'Trim.', r: e => esc(e.trimestre) }, { h: 'Barème / coef.', r: e => `${e.bareme} / ${e.coefficient}` },
        { h: '', r: e => `<button class="btn btn-outline btn-sm" onclick="deleteEvaluation(${e.id})"><i data-lucide="trash-2"></i></button>` },
    ], rows, 'Aucune évaluation.'); UI.icons();
}
async function deleteEvaluation(id) { if (!UI.confirmAction('Supprimer cette évaluation et ses notes ?')) return; try { await del(A + 'evaluations.php?id=' + id); showToast('Évaluation supprimée.'); loadEvaluations(); } catch (e) { fail(e); } }
async function loadPayments() {
    const rows = await api(A + 'payments.php');
    document.getElementById('pay-table').innerHTML = UI.table([
        { h: 'N° reçu', r: p => `<strong>${esc(p.recu_numero)}</strong>` }, { h: 'Élève', r: p => esc(p.eleve) }, { h: 'Montant', r: p => fmtTND(p.montant) }, { h: 'Date', r: p => fmtDate(p.date_paiement) },
        { h: 'Mode', r: p => esc(MODES[p.mode_paiement] || p.mode_paiement) }, { h: 'Statut', r: p => badge(p.statut) },
        { h: '', r: p => p.statut === 'VALIDE' ? `<button class="btn btn-outline btn-sm" onclick="cancelPay(${p.id})">Annuler</button>` : '' },
    ], rows, 'Aucun paiement.');
}
async function cancelPay(id) { if (!UI.confirmAction('Annuler ce paiement ?')) return; try { await put(A + 'payments.php', { id }); showToast('Paiement annulé.'); loadPayments(); } catch (e) { fail(e); } }

/* ---------- Bulletins ---------- */
let RC = [];
async function loadRcView() {
    const cl = await ref('classes');
    document.getElementById('rc-class').innerHTML = cl.map(c => `<option value="${c.v}">${esc(c.l)}</option>`).join('');
    document.getElementById('rc-filter-class').innerHTML = '<option value="">Toutes les classes</option>' + cl.map(c => `<option value="${c.v}">${esc(c.l)}</option>`).join('');
    await loadReportCards();
}
async function loadReportCards() {
    const c = document.getElementById('rc-filter-class').value, t = document.getElementById('rc-filter-tri').value;
    RC = await api(A + 'report_cards.php?' + new URLSearchParams({ ...(c && { class_id: c }), ...(t && { trimestre: t }) }));
    document.getElementById('rc-detail').innerHTML = '';
    document.getElementById('rc-table').innerHTML = UI.table([
        { h: 'Élève', r: b => `<strong>${esc(b.eleve_nom)}</strong>` }, { h: 'Classe', r: b => esc(b.classe_nom || '—') }, { h: 'Trim.', r: b => esc(b.trimestre) },
        { h: 'Moyenne', r: b => `<strong class="${UI.noteClass(b.moyenne_generale)}">${fmtNote(b.moyenne_generale)}</strong>` }, { h: 'Rang', r: b => b.rang ? `${b.rang} / ${b.effectif_classe}` : '—' }, { h: 'Mention', r: b => esc(b.mention || '—') },
        { h: 'Actions', r: b => `<button class="btn btn-primary btn-sm" onclick="openRc(${b.id})">Voir</button> <button class="btn btn-outline btn-sm" onclick="deleteRc(${b.id})"><i data-lucide="trash-2"></i></button>` },
    ], RC, 'Aucun bulletin. Générez ceux d\'une classe ci-dessus.'); UI.icons();
}
async function generateClass() {
    const class_id = +document.getElementById('rc-class').value, trimestre = document.getElementById('rc-tri').value;
    if (!class_id) return showToast('Choisissez une classe.', 'warning');
    try { const r = await post(A + 'report_cards.php', { action: 'generate_class', class_id, trimestre }); showToast(r.message); loadReportCards(); } catch (e) { fail(e); }
}
async function openRc(id) {
    const b = await api(A + 'report_cards.php?id=' + id); window._rc = b;
    document.getElementById('rc-detail').innerHTML = Bulletin.html(b, b.eleve_nom) + `
        <div class="card" style="margin-top:12px;padding:14px"><div class="form-group"><label>Appréciation du conseil de classe</label><textarea id="rc-appr" rows="3">${esc(b.appreciation || '')}</textarea></div>
        <div class="form-actions"><button class="btn btn-outline" onclick="Bulletin.print(window._rc)"><i data-lucide="printer"></i> Imprimer / PDF</button><button class="btn btn-primary" onclick="saveAppr(${b.id})">Enregistrer l'appréciation</button></div></div>`;
    UI.icons(); document.getElementById('rc-detail').scrollIntoView({ behavior: 'smooth' });
}
async function saveAppr(id) { try { await put(A + 'report_cards.php', { id, appreciation: document.getElementById('rc-appr').value }); showToast('Appréciation enregistrée.'); loadReportCards(); } catch (e) { fail(e); } }
async function deleteRc(id) { if (!UI.confirmAction('Supprimer ce bulletin ?')) return; try { await del(A + 'report_cards.php?id=' + id); showToast('Bulletin supprimé.'); loadReportCards(); } catch (e) { fail(e); } }

/* ---------- Journal d'activité ---------- */
let AU = { offset: 0, limit: 25, total: 0, rows: [] };
async function loadAudit(offset = AU.offset) {
    AU.offset = offset;
    const p = new URLSearchParams({ limit: AU.limit, offset });
    [['au-q', 'q'], ['au-action', 'action'], ['au-role', 'role'], ['au-from', 'date_from'], ['au-to', 'date_to']].forEach(([id, k]) => { const v = document.getElementById(id).value; if (v) p.set(k, v); });
    const d = await api(A + 'audit_logs.php?' + p); AU.rows = d.rows; AU.total = d.total;
    document.getElementById('au-table').innerHTML = UI.table([
        { h: 'Date', r: l => `${fmtDate(l.created_at)}<br><small>${esc(String(l.created_at).slice(11, 19))}</small>` },
        { h: 'Utilisateur', r: l => `<strong>${esc(l.user_nom || 'Système')}</strong><br><small>${esc(ROLES[l.user_role] || l.user_role || '')}</small>` },
        { h: 'Action', r: l => `<span class="action-pill action-${esc(l.action)}">${esc(l.action)}</span>` },
        { h: 'Détail', r: l => esc(l.description || l.entity) },
        { h: 'IP', r: l => `<small>${esc(l.ip_address || '')}</small>` },
    ], d.rows, 'Aucune entrée dans le journal.');
    const pages = Math.max(1, Math.ceil(AU.total / AU.limit));
    document.getElementById('au-page').textContent = `Page ${Math.floor(offset / AU.limit) + 1} / ${pages} — ${AU.total} entrée(s)`;
    document.getElementById('au-prev').disabled = offset <= 0; document.getElementById('au-next').disabled = offset + AU.limit >= AU.total;
}
document.getElementById('au-prev').addEventListener('click', () => loadAudit(Math.max(0, AU.offset - AU.limit)).catch(fail));
document.getElementById('au-next').addEventListener('click', () => loadAudit(AU.offset + AU.limit).catch(fail));
document.getElementById('au-q').addEventListener('keydown', (e) => { if (e.key === 'Enter') loadAudit(0).catch(fail); });
function exportAudit() { UI.downloadCSV('journal-activite.csv', ['Date', 'Utilisateur', 'Rôle', 'Action', 'Détail', 'IP'], AU.rows.map(l => [l.created_at, l.user_nom, l.user_role, l.action, l.description, l.ip_address])); }

/* ---------- Navigation ---------- */
const TITLES = { dashboard: 'Tableau de bord', pending: 'Comptes en attente', prereg: 'Pré-inscriptions', evaluations: 'Évaluations', report_cards: 'Bulletins', payments: 'Paiements', messages: 'Messagerie', audit: "Journal d'activité" };
const hooks = { dashboard: loadDashboard, pending: loadPending, prereg: loadPrereg, evaluations: loadEvaluations, report_cards: loadRcView, payments: loadPayments, messages: () => Messenger.init('msg-root'), audit: () => loadAudit(0) };
Object.keys(ENT).forEach(k => { TITLES[k] = ENT[k].title; });
const show = UI.setupNav(TITLES, hooks);
// Les entités CRUD partagent la vue « generic »
document.querySelectorAll('.nav-item[data-target]').forEach(it => {
    const k = it.dataset.target;
    if (ENT[k]) it.addEventListener('click', () => { document.querySelectorAll('.view-section').forEach(v => v.classList.remove('active')); document.getElementById('view-generic').classList.add('active'); openEntity(k).catch(fail); });
});

document.addEventListener('DOMContentLoaded', async () => {
    UI.icons();
    if (IS_SUPER) {
        try { const s = await api(A + 'super_admin/schools.php?action=list'); document.getElementById('school-select').innerHTML = '<option value="">École : (choisir)</option>' + s.data.map(x => `<option value="${x.id}">${esc(x.name)}</option>`).join(''); } catch (e) { /* facultatif */ }
    }
    loadDashboard().catch(fail); Messenger.refreshBadge();
});
</script>
</body>
</html>
