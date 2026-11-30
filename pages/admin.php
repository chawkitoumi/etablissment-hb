<?php
require_once __DIR__ . '/../includes/auth.php';
protegerPage('ADMIN');

$isSuper = ($_SESSION['role'] ?? '') === 'SUPER_ADMIN';
$currentUser = [
    'id'        => $_SESSION['user_id']   ?? 0,
    'nom'       => $_SESSION['nom']       ?? '',
    'prenom'    => $_SESSION['prenom']    ?? '',
    'email'     => $_SESSION['email']     ?? '',
    'role'      => $_SESSION['role']      ?? '',
    'school_id' => $_SESSION['school_id'] ?? null,
];
$fullName = htmlspecialchars(trim($currentUser['prenom'] . ' ' . $currentUser['nom']), ENT_QUOTES, 'UTF-8');

if (function_exists('currentManagedSchoolIds')) {
    $managedSchoolIds = currentManagedSchoolIds();
} else {
    $managedSchoolIds = $currentUser['school_id'] ? [(int)$currentUser['school_id']] : [];
}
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

<div class="admin-layout">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="#" class="logo">
                <div class="logo-icon"><i data-lucide="graduation-cap"></i></div>
                <span class="logo-text">École Habib Bourguiba</span>
            </a>
        </div>
        <nav class="sidebar-nav">
            <a href="#" class="nav-item active" data-target="dashboard"><i data-lucide="layout-dashboard"></i> Tableau de bord</a>
            <a href="#" class="nav-item" data-target="pending-accounts"><i data-lucide="shield-check"></i> Comptes en attente <span class="badge-count" id="pending-count" style="display:none;">0</span></a>

            <div class="nav-divider">Gestion</div>
            <a href="#" class="nav-item" data-target="users"><i data-lucide="users"></i> Utilisateurs</a>
            <a href="#" class="nav-item" data-target="list_students"><i data-lucide="graduation-cap"></i> Dossiers Élèves</a>
            <a href="#" class="nav-item" data-target="list_teachers"><i data-lucide="presentation"></i> Dossiers Enseignants</a>
            <a href="#" class="nav-item" data-target="list_parents"><i data-lucide="user-check"></i> Dossiers Parents</a>

            <div class="nav-divider">Structure</div>
            <a href="#" class="nav-item" data-target="classes"><i data-lucide="school"></i> Classes</a>
            <a href="#" class="nav-item" data-target="subjects"><i data-lucide="book"></i> Matières</a>
            <a href="#" class="nav-item" data-target="rooms"><i data-lucide="door-open"></i> Salles</a>
            <a href="#" class="nav-item" data-target="timetable"><i data-lucide="calendar"></i> Emploi du temps</a>

            <div class="nav-divider">Pédagogie</div>
            <a href="#" class="nav-item" data-target="evaluations"><i data-lucide="clipboard-check"></i> Évaluations</a>
            <a href="#" class="nav-item" data-target="dates"><i data-lucide="calendar-days"></i> Dates</a>
            <a href="#" class="nav-item" data-target="report_cards"><i data-lucide="file-text"></i> Bulletins</a>

            <div class="nav-divider">Administration</div>
            <a href="#" class="nav-item" data-target="payments"><i data-lucide="wallet"></i> Paiements</a>
            <a href="#" class="nav-item" data-target="announcements"><i data-lucide="megaphone"></i> Annonces</a>
            <a href="#" class="nav-item" data-target="messages"><i data-lucide="message-square"></i> Messagerie</a>
            <a href="#" class="nav-item" data-target="reclamations"><i data-lucide="clipboard-list"></i> Réclamations</a>
        </nav>
        <div class="sidebar-footer">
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
                <div class="user-profile">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($fullName ?: 'Admin') ?>&background=6366f1&color=fff" alt="<?= $fullName ?>">
                    <span><?= $fullName ?: 'Direction' ?></span>
                </div>
            </div>
        </header>

        <div class="content-wrapper" id="content-wrapper">

            <div class="view-section active" id="view-dashboard">
                <div class="page-header">
                    <div><h1>Tableau de bord</h1><p>Vue globale — Année scolaire 2026-2027</p></div>
                    <div class="header-actions">
                        <button class="btn btn-outline" onclick="updateDashboardKPIs()"><i data-lucide="refresh-cw"></i> Actualiser</button>
                    </div>
                </div>

                <h3 class="dash-section-title"><i data-lucide="layout-dashboard"></i> Vue globale</h3>
                <div class="kpi-grid">
                    <div class="kpi-card"><div class="kpi-icon bg-blue"><i data-lucide="users"></i></div><h3 id="kpi-students">0</h3><p>Élèves inscrits</p></div>
                    <div class="kpi-card"><div class="kpi-icon bg-green"><i data-lucide="presentation"></i></div><h3 id="kpi-teachers">0</h3><p>Enseignants</p></div>
                    <div class="kpi-card"><div class="kpi-icon bg-purple"><i data-lucide="school"></i></div><h3 id="kpi-classes">0</h3><p>Classes</p></div>
                    <div class="kpi-card"><div class="kpi-icon bg-emerald"><i data-lucide="wallet"></i></div><h3 id="kpi-revenue">0 TND</h3><p>Revenus encaissés</p></div>
                </div>

                <h3 class="dash-section-title"><i data-lucide="wallet"></i> Financier</h3>
                <div class="kpi-grid">
                    <div class="kpi-card"><div class="kpi-icon bg-orange"><i data-lucide="receipt"></i></div><h3 id="kpi-fees-expected">0 TND</h3><p>Frais attendus</p></div>
                    <div class="kpi-card"><div class="kpi-icon bg-emerald"><i data-lucide="trending-up"></i></div><h3 id="kpi-fees-collected">0 TND</h3><p>Encaissé</p></div>
                    <div class="kpi-card"><div class="kpi-icon bg-red"><i data-lucide="alert-circle"></i></div><h3 id="kpi-fees-outstanding">0 TND</h3><p>Restant à payer</p></div>
                </div>

                <div class="grid-2" style="margin-top:1.5rem;">
                    <div class="card">
                        <div class="card-header-fun"><h3>Répartition des élèves par classe</h3></div>
                        <div class="mini-bars" id="students-chart"></div>
                        <div class="dash-list" id="students-per-class-list"></div>
                    </div>
                    <div class="card">
                        <div class="card-header-fun"><h3>5 derniers paiements</h3></div>
                        <div class="dash-list" id="recent-payments-list"></div>
                    </div>
                </div>
            </div>

            <div class="view-section" id="view-pending-accounts">
                <div class="page-header">
                    <div><h1>Validation des Comptes</h1><p>Approuvez ou refusez les demandes d'inscription.</p></div>
                    <button class="btn btn-outline" onclick="renderPendingAccounts()"><i data-lucide="refresh-cw"></i> Actualiser</button>
                </div>
                <div class="card table-card">
                    <table class="data-table">
                        <thead><tr><th>Date</th><th>Demandeur</th><th>Contact</th><th>Rôle</th><th>Statut</th><th>Actions</th></tr></thead>
                        <tbody id="pending-accounts-body">
                            <tr><td colspan="6" style="text-align:center;color:#94a3b8;">Chargement...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="view-section" id="view-generic">
                <div class="page-header">
                    <div><h1 id="generic-title">Titre</h1><p id="generic-desc">Description</p></div>
                    <div class="header-actions">
                        <button class="btn btn-primary" id="btn-add"><i data-lucide="plus"></i> Ajouter</button>
                    </div>
                </div>
                <div class="card table-card">
                    <div class="filter-bar">
                        <div class="search-bar-sm"><i data-lucide="search"></i><input type="text" id="search-input" placeholder="Rechercher..."></div>
                        <select class="filter-select" id="filter-role" style="display:none;">
                            <option value="">Tous les rôles</option>
                            <option value="ENSEIGNANT">Enseignant</option>
                            <option value="PARENT">Parent</option>
                            <option value="COMPTABLE">Comptable</option>
                            <option value="ELEVE">Élève</option>
                        </select>
                        <select class="filter-select" id="filter-status" style="display:none;">
                            <option value="">Tous les statuts</option>
                            <option value="ACTIF">Actif</option>
                            <option value="EN_ATTENTE">En attente</option>
                            <option value="REJETE">Rejeté</option>
                        </select>
                    </div>
                    <table class="data-table">
                        <thead id="table-head"></thead>
                        <tbody id="table-body"></tbody>
                    </table>
                </div>
            </div>

            <div class="view-section" id="view-timetable">
                <div class="page-header">
                    <div><h1>Emploi du temps</h1><p>Détection automatique des conflits.</p></div>
                    <button class="btn btn-primary" onclick="document.getElementById('slot-modal').classList.add('active'); populateSlotSelects();"><i data-lucide="plus"></i> Nouveau créneau</button>
                </div>
                <div class="card">
                    <table class="data-table">
                        <thead><tr><th>Jour</th><th>Heure</th><th>Classe</th><th>Matière</th><th>Enseignant</th><th>Salle</th><th>Actions</th></tr></thead>
                        <tbody id="timetable-body"></tbody>
                    </table>
                </div>
            </div>

            <div class="view-section" id="view-evaluations">
                <div class="page-header">
                    <div><h1>Évaluations</h1><p>Contrôles continus, examens et notes.</p></div>
                    <div class="header-actions">
                        <button class="btn btn-outline" onclick="renderEvaluations()"><i data-lucide="refresh-cw"></i> Actualiser</button>
                        <button class="btn btn-primary" onclick="openEvaluationModal()"><i data-lucide="plus"></i> Nouvelle évaluation</button>
                    </div>
                </div>
                <div class="card table-card">
                    <div class="filter-bar">
                        <div class="search-bar-sm"><i data-lucide="search"></i><input type="text" id="search-eval" placeholder="Rechercher une évaluation..."></div>
                        <select class="filter-select" id="filter-eval-trimester">
                            <option value="">Tous les trimestres</option>
                            <option value="T1">Trimestre 1</option>
                            <option value="T2">Trimestre 2</option>
                            <option value="T3">Trimestre 3</option>
                        </select>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Titre</th><th>Classe</th><th>Matière</th><th>Enseignant</th>
                                <th>Type</th><th>Trim.</th><th>Date</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="evaluations-body">
                            <tr><td colspan="8" style="text-align:center;color:#94a3b8;">Chargement...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="view-section" id="view-dates">
                <div class="page-header">
                    <div><h1>Calendrier scolaire</h1><p>Vue mensuelle des évaluations et événements.</p></div>
                    <div class="header-actions">
                        <button class="btn btn-outline" onclick="renderCalendar()"><i data-lucide="refresh-cw"></i> Actualiser</button>
                    </div>
                </div>
                <div class="card" style="padding:1.25rem;">
                    <div class="calendar-toolbar">
                        <div style="display:flex; align-items:center; gap:.75rem;">
                            <button class="btn btn-outline" onclick="changeMonth(-1)"><i data-lucide="chevron-left"></i></button>
                            <h3 id="calendar-month-title" class="calendar-title">—</h3>
                            <button class="btn btn-outline" onclick="changeMonth(1)"><i data-lucide="chevron-right"></i></button>
                        </div>
                        <div class="calendar-legend">
                            <span style="display:inline-flex; align-items:center; gap:.3rem;">
                                <span class="legend-dot" style="background:#a855f7;"></span> Évaluations
                            </span>
                        </div>
                    </div>
                    <div class="calendar-grid" id="calendar-grid"></div>
                </div>
                <div class="card" style="margin-top:1.5rem;">
                    <div class="card-header-fun"><h3>Événements du mois</h3></div>
                    <div id="calendar-events" style="padding:.5rem 1rem;"></div>
                </div>
            </div>

            <div class="view-section" id="view-report_cards">
                <div class="page-header">
                    <div><h1>Bulletins scolaires</h1><p>Génération et consultation des bulletins.</p></div>
                    <div class="header-actions">
                        <button class="btn btn-outline" onclick="renderReportCards()"><i data-lucide="refresh-cw"></i> Actualiser</button>
                        <button class="btn btn-primary" onclick="openReportCardModal()"><i data-lucide="file-plus"></i> Générer un bulletin</button>
                    </div>
                </div>
                <div class="card table-card">
                    <div class="filter-bar">
                        <div class="search-bar-sm"><i data-lucide="search"></i><input type="text" id="search-rc" placeholder="Rechercher un élève..."></div>
                        <select class="filter-select" id="filter-rc-trimester">
                            <option value="">Tous les trimestres</option>
                            <option value="T1">Trimestre 1</option>
                            <option value="T2">Trimestre 2</option>
                            <option value="T3">Trimestre 3</option>
                        </select>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Élève</th><th>Matricule</th><th>Classe</th>
                                <th>Trimestre</th><th>Moyenne</th><th>Date</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="report-cards-body">
                            <tr><td colspan="7" style="text-align:center;color:#94a3b8;">Chargement...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="view-section" id="view-announcements">
                <div class="page-header">
                    <div><h1>Annonces</h1><p>Une annonce publiée est <strong>immuable</strong>.</p></div>
                    <button class="btn btn-primary" id="btn-add-announcement"><i data-lucide="megaphone"></i> Publier une annonce</button>
                </div>
                <div class="announcements-grid" id="announcements-list"></div>
            </div>

            <div class="view-section" id="view-messages">
                <div class="page-header"><h1>Messagerie</h1><p>Communication avec les parents et les élèves.</p></div>
                <div class="messaging-layout">
                    <div class="inbox">
                        <div class="inbox-header"><input type="text" id="search-chat" placeholder="Rechercher un contact..."></div>
                        <div class="inbox-list" id="inbox-list"></div>
                    </div>
                    <div class="chat-area">
                        <div class="chat-header"><h3 id="chat-name">Sélectionnez une conversation</h3></div>
                        <div class="chat-messages" id="chat-messages"></div>
                        <div class="chat-input">
                            <input type="text" id="chat-input-field" placeholder="Écrivez un message...">
                            <button class="btn btn-primary" id="btn-send-msg"><i data-lucide="send"></i></button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="view-section" id="view-reclamations">
                <div class="page-header"><div><h1>Réclamations</h1><p>Suivi des réclamations.</p></div></div>
                <div class="card table-card">
                    <table class="data-table">
                        <thead><tr><th>Date</th><th>Utilisateur</th><th>Sujet</th><th>Statut</th><th>Actions</th></tr></thead>
                        <tbody id="reclamations-body"></tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>
</div>

<div class="modal-overlay" id="generic-modal">
    <div class="modal-content">
        <button class="modal-close" id="close-generic-modal"><i data-lucide="x"></i></button>
        <h2 id="modal-title">Ajouter</h2>
        <form id="generic-form">
            <div id="form-fields"></div>
            <div class="form-actions">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('generic-modal').classList.remove('active')">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="profile-modal">
    <div class="modal-content" style="max-width:640px;">
        <button class="modal-close" onclick="document.getElementById('profile-modal').classList.remove('active')"><i data-lucide="x"></i></button>
        <div id="profile-detail-content"></div>
    </div>
</div>

<div class="modal-overlay" id="slot-modal">
    <div class="modal-content">
        <button class="modal-close" onclick="document.getElementById('slot-modal').classList.remove('active')"><i data-lucide="x"></i></button>
        <h2>Nouveau créneau</h2>
        <form id="slot-form">
            <div class="grid-2">
                <div class="form-group"><label>Jour</label>
                    <select id="slot-day" required>
                        <option value="Lundi">Lundi</option><option value="Mardi">Mardi</option><option value="Mercredi">Mercredi</option>
                        <option value="Jeudi">Jeudi</option><option value="Vendredi">Vendredi</option><option value="Samedi">Samedi</option>
                    </select>
                </div>
                <div class="form-group"><label>Heure début</label><input type="time" id="slot-start" required></div>
                <div class="form-group"><label>Heure fin</label><input type="time" id="slot-end" required></div>
                <div class="form-group"><label>Classe</label><select id="slot-class" required></select></div>
                <div class="form-group"><label>Matière</label><select id="slot-subject" required></select></div>
                <div class="form-group"><label>Enseignant</label><select id="slot-teacher" required></select></div>
                <div class="form-group"><label>Salle</label><select id="slot-room" required></select></div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('slot-modal').classList.remove('active')">Annuler</button>
                <button type="submit" class="btn btn-primary">Ajouter</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="announcement-modal">
    <div class="modal-content">
        <button class="modal-close" id="close-announcement-modal"><i data-lucide="x"></i></button>
        <h2>Publier une annonce</h2>
        <form id="announcement-form">
            <div class="form-group"><label>Titre</label><input type="text" id="ann-title" required></div>
            <div class="form-group"><label>Contenu</label><textarea id="ann-content" rows="4" required></textarea></div>
            <div class="grid-2">
                <div class="form-group"><label>Type</label>
                    <select id="ann-type">
                        <option value="INFORMATION">📌 Information</option>
                        <option value="URGENT">🚨 Urgent</option>
                        <option value="EVENEMENT">🎉 Événement</option>
                    </select>
                </div>
                <div class="form-group"><label>Audience</label>
                    <select id="ann-audience">
                        <option value="TOUS">Tous</option>
                        <option value="PARENTS">Parents</option>
                        <option value="ENSEIGNANTS">Enseignants</option>
                        <option value="ELEVES">Élèves</option>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('announcement-modal').classList.remove('active')">Annuler</button>
                <button type="submit" class="btn btn-primary">Publier</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="evaluation-modal">
    <div class="modal-content">
        <button class="modal-close" onclick="document.getElementById('evaluation-modal').classList.remove('active')"><i data-lucide="x"></i></button>
        <h2 id="eval-modal-title">Nouvelle évaluation</h2>
        <form id="evaluation-form">
            <input type="hidden" id="eval-id">
            <div class="form-group"><label>Titre *</label><input type="text" id="eval-titre" required maxlength="120"></div>
            <div class="grid-2">
                <div class="form-group"><label>Classe *</label><select id="eval-class" required></select></div>
                <div class="form-group"><label>Matière *</label><select id="eval-subject" required></select></div>
            </div>
            <div class="grid-2">
                <div class="form-group"><label>Enseignant</label><select id="eval-teacher"></select></div>
                <div class="form-group"><label>Type *</label>
                    <select id="eval-type" required>
                        <option value="CONTINU">Contrôle continu</option>
                        <option value="EXAMEN">Examen</option>
                    </select>
                </div>
            </div>
            <div class="grid-2">
                <div class="form-group"><label>Trimestre *</label>
                    <select id="eval-trimestre" required>
                        <option value="T1">T1</option><option value="T2">T2</option><option value="T3">T3</option>
                    </select>
                </div>
                <div class="form-group"><label>Date *</label><input type="date" id="eval-date" required></div>
            </div>
            <div class="grid-2">
                <div class="form-group"><label>Note max *</label><input type="number" id="eval-note-max" value="20" min="1" max="100" required></div>
                <div class="form-group"><label>Coefficient *</label><input type="number" id="eval-coef" value="1" min="0.5" max="10" step="0.5" required></div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('evaluation-modal').classList.remove('active')">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="grades-modal">
    <div class="modal-content modal-lg">
        <button class="modal-close" onclick="document.getElementById('grades-modal').classList.remove('active')"><i data-lucide="x"></i></button>
        <h2 id="grades-modal-title">Saisie des notes</h2>
        <p id="grades-modal-subtitle" style="color:#94a3b8;margin-bottom:1rem;"></p>
        <div id="grades-list" style="max-height:60vh; overflow-y:auto;"></div>
    </div>
</div>

<div class="modal-overlay" id="report-card-modal">
    <div class="modal-content">
        <button class="modal-close" onclick="document.getElementById('report-card-modal').classList.remove('active')"><i data-lucide="x"></i></button>
        <h2 id="rc-modal-title">Générer un bulletin</h2>
        <form id="report-card-form">
            <div class="grid-2">
                <div class="form-group"><label>Élève *</label><select id="rc-student" required></select></div>
                <div class="form-group"><label>Trimestre *</label>
                    <select id="rc-trimestre" required>
                        <option value="T1">T1</option><option value="T2">T2</option><option value="T3">T3</option>
                    </select>
                </div>
            </div>
            <div class="form-group"><label>Commentaire général</label><textarea id="rc-commentaire" rows="3" placeholder="Appréciation générale..."></textarea></div>
            <div class="form-actions">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('report-card-modal').classList.remove('active')">Annuler</button>
                <button type="submit" class="btn btn-primary"><i data-lucide="file-check"></i> Générer le bulletin</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="rc-detail-modal">
    <div class="modal-content modal-lg">
        <button class="modal-close" onclick="document.getElementById('rc-detail-modal').classList.remove('active')"><i data-lucide="x"></i></button>
        <div id="rc-detail-content"></div>
    </div>
</div>

<script>
/* ============================================================
   CONTEXTE UTILISATEUR (injecté par PHP)
   ============================================================ */
const CURRENT_USER = {
    id:          <?= (int)$currentUser['id'] ?>,
    role:        <?= json_encode($currentUser['role']) ?>,
    school_id:   <?= json_encode($currentUser['school_id']) ?>,
    isSuperAdmin:<?= $isSuper ? 'true' : 'false' ?>
};
const MANAGED_SCHOOL_IDS = <?= json_encode(array_map('intval', $managedSchoolIds)) ?>;

/* ============================================================
   HELPERS
   ============================================================ */
const $  = (sel) => document.querySelector(sel);
const $$ = (sel) => [...document.querySelectorAll(sel)];
const escapeHtml = (str) => String(str ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const fmtTND = (n) => `${Number(n || 0).toLocaleString('fr-FR')} TND`;
function refreshIcons() { if (window.lucide) lucide.createIcons(); }

function canViewUser(user) {
    if (!user) return false;
    if (CURRENT_USER.isSuperAdmin) return user.role !== 'SUPER_ADMIN';
    if (CURRENT_USER.role === 'ADMIN') {
        if (['SUPER_ADMIN','ADMIN'].includes(user.role)) return false;
        return MANAGED_SCHOOL_IDS.includes(Number(user.school_id));
    }
    return false;
}

window.showToast = function(message, type = 'success') {
    let container = $('.toast-container');
    if (!container) { container = document.createElement('div'); container.className = 'toast-container'; document.body.appendChild(container); }
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    const icon = type === 'success' ? 'check-circle' : (type === 'warning' ? 'alert-triangle' : 'alert-circle');
    toast.innerHTML = `<i data-lucide="${icon}"></i><span>${escapeHtml(message)}</span>`;
    container.appendChild(toast);
    refreshIcons();
    setTimeout(() => toast.classList.add('show'), 10);
    setTimeout(() => { toast.classList.remove('show'); setTimeout(() => toast.remove(), 300); }, 3500);
};

/* ============================================================
   DONNÉES SIMULÉES
   ============================================================ */
const MOCK = {
    users: [
        { id:0, prenom:'Super', nom:'Admin',    email:'superadmin@ecole.tn', role:'SUPER_ADMIN', statut:'ACTIF', school_id:null, telephone:'+216 00 000 000', created_at:'2024-08-01' },
        { id:1, prenom:'Ahmed', nom:'Ben Ali',  email:'admin@gmail.com',     role:'ADMIN',       statut:'ACTIF', school_id:1,    telephone:'+216 20 111 222', created_at:'2024-09-01' },
        { id:3, prenom:'Karim', nom:'Mansour',  email:'karim@ecole.tn',      role:'ENSEIGNANT',  statut:'ACTIF', school_id:1,    telephone:'+216 22 555 666', created_at:'2024-09-03' },
        { id:4, prenom:'Leila', nom:'Gharbi',   email:'leila@ecole.tn',      role:'PARENT',      statut:'ACTIF', school_id:1,    telephone:'+216 23 777 888', created_at:'2024-09-04' },
        { id:5, prenom:'Youssef',nom:'Khelifi', email:'youssef@ecole.tn',    role:'COMPTABLE',   statut:'ACTIF', school_id:1,    telephone:'+216 24 999 000', created_at:'2024-09-05' },
        { id:6, prenom:'Sami',  nom:'Khelifi',  email:'admin2@gmail.com',    role:'ADMIN',       statut:'ACTIF', school_id:2,    telephone:'+216 24 111 222', created_at:'2024-09-06' },
        { id:7, prenom:'Nadia', nom:'Mansour',  email:'prof2@ecole.tn',      role:'ENSEIGNANT',  statut:'ACTIF', school_id:2,    telephone:'+216 24 333 444', created_at:'2024-09-07' },
    ],
    list_students: [
        { profile_id:1, user_id:10, prenom:'Ali',  nom:'Ben Ali',  matricule:'ELV-001', date_naissance:'2012-05-10', sexe:'M', classe_nom:'6ème A', parent_nom:'Leila Gharbi', statut:'ACTIF', class_id:1, school_id:1 },
        { profile_id:2, user_id:11, prenom:'Ines', nom:'Trabelsi', matricule:'ELV-002', date_naissance:'2013-03-22', sexe:'F', classe_nom:'5ème B', parent_nom:'Mohamed Trabelsi', statut:'ACTIF', class_id:2, school_id:1 },
        { profile_id:3, user_id:12, prenom:'Omar', nom:'Mansour',  matricule:'ELV-003', date_naissance:'2011-11-08', sexe:'M', classe_nom:'6ème A', parent_nom:'Karim Mansour', statut:'ACTIF', class_id:1, school_id:1 },
        { profile_id:4, user_id:13, prenom:'Sara', nom:'Gharbi',   matricule:'ELV-004', date_naissance:'2012-07-15', sexe:'F', classe_nom:'6ème A', parent_nom:'Leila Gharbi', statut:'ACTIF', class_id:1, school_id:1 },
    ],
    list_teachers: [
        { profile_id:1, user_id:3,  prenom:'Karim', nom:'Mansour',  email:'karim@ecole.tn', telephone:'+216 22 555 666', specialite:'Mathématiques', matricule:'ENS-0001', statut:'ACTIF', school_id:1 },
        { profile_id:2, user_id:20, prenom:'Nadia', nom:'Bouazizi', email:'nadia@ecole.tn', telephone:'+216 25 123 456', specialite:'Français',      matricule:'ENS-0002', statut:'ACTIF', school_id:1 },
        { profile_id:3, user_id:21, prenom:'Hatem', nom:'Jelassi',  email:'hatem@ecole.tn', telephone:'+216 26 789 012', specialite:'Sciences',      matricule:'ENS-0003', statut:'ACTIF', school_id:1 },
        { profile_id:4, user_id:7,  prenom:'Nadia', nom:'Mansour',  email:'prof2@ecole.tn', telephone:'+216 24 333 444', specialite:'Français',      matricule:'ENS-0004', statut:'ACTIF', school_id:2 },
    ],
    list_parents: [
        { profile_id:1, user_id:4,  prenom:'Leila',   nom:'Gharbi',   email:'leila@ecole.tn',   telephone:'+216 23 777 888', lien_parente:'MERE', adresse:'Tunis',  statut:'ACTIF', school_id:1 },
        { profile_id:2, user_id:22, prenom:'Mohamed', nom:'Trabelsi', email:'mohamed@ecole.tn', telephone:'+216 27 345 678', lien_parente:'PERE', adresse:'Ariana', statut:'ACTIF', school_id:1 },
    ],
    classes: [
        { id:1, nom:'6ème A', annee_scolaire:'2026-2027', capacite:30, school_id:1 },
        { id:2, nom:'5ème B', annee_scolaire:'2026-2027', capacite:28, school_id:1 },
        { id:3, nom:'4ème C', annee_scolaire:'2026-2027', capacite:25, school_id:1 },
        { id:4, nom:'CP-A',   annee_scolaire:'2026-2027', capacite:28, school_id:2 },
    ],
    subjects: [
        { id:1, nom:'Mathématiques', coefficient:4, school_id:1 },
        { id:2, nom:'Français',      coefficient:3, school_id:1 },
        { id:3, nom:'Sciences',      coefficient:2, school_id:1 },
        { id:4, nom:'Français',      coefficient:3, school_id:2 },
    ],
    rooms: [
        { id:1, nom:'Salle 101', capacite:30, school_id:1 },
        { id:2, nom:'Salle 102', capacite:25, school_id:1 },
        { id:3, nom:'Salle A1',  capacite:28, school_id:2 },
    ],
    payments: [
        { id:1, date_paiement:'2026-09-15', eleve:'Ali Ben Ali',   montant:450, mode_paiement:'ESPECES', recu_numero:'REC-001', statut:'PAYE', school_id:1 },
        { id:2, date_paiement:'2026-09-16', eleve:'Ines Trabelsi', montant:450, mode_paiement:'VIREMENT',recu_numero:'REC-002', statut:'PAYE', school_id:1 },
    ],
    pending: [
        { id:1, date:'2026-09-10', prenom:'Rania', nom:'Sassi', email:'rania@email.com', telephone:'+216 30 123 456', role:'PARENT',     statut:'EN_ATTENTE', school_id:1 },
        { id:2, date:'2026-09-11', prenom:'Bilel', nom:'Hamdi', email:'bilel@email.com', telephone:'+216 31 789 012', role:'ENSEIGNANT', statut:'EN_ATTENTE', school_id:1 },
    ],
    evaluations: [
        { id:1, titre:'Contrôle continu n°1', class_id:1, classe_nom:'6ème A', subject_id:1, matiere_nom:'Mathématiques', teacher_id:1, enseignant_nom:'Karim Mansour', type:'CONTINU', trimestre:'T1', date_eval:'2026-10-05', bareme:20, coefficient:1, school_id:1 },
        { id:2, titre:'Examen de français',   class_id:2, classe_nom:'5ème B', subject_id:2, matiere_nom:'Français',      teacher_id:2, enseignant_nom:'Nadia Bouazizi', type:'EXAMEN',  trimestre:'T1', date_eval:'2026-10-12', bareme:20, coefficient:2, school_id:1 },
    ],
    grades: [],
    timetable: [
        { id:1, jour:'Lundi', heure_debut:'08:00', heure_fin:'09:00', classe:'6ème A', matiere:'Mathématiques', enseignant:'Karim Mansour', salle:'Salle 101', school_id:1 },
        { id:2, jour:'Mardi', heure_debut:'10:00', heure_fin:'11:00', classe:'5ème B', matiere:'Français',      enseignant:'Nadia Bouazizi', salle:'Salle 102', school_id:1 },
    ],
    announcements: [
        { id:1, title:'Rentrée scolaire 2026', content:'La rentrée est fixée au 15 septembre 2026.', type:'INFORMATION', audience:'TOUS',    created_at:'2026-09-01', school_id:1 },
        { id:2, title:'Réunion parents-profs', content:'Réunion le 20 octobre à 17h.',              type:'EVENEMENT',   audience:'PARENTS', created_at:'2026-09-05', school_id:1 },
    ],
    report_cards: [
        { id:1, eleve_nom:'Ali Ben Ali', matricule:'ELV-001', classe_nom:'6ème A', trimestre:'T1', moyenne_generale:15.5, date_generation:'2026-11-01', commentaire_general:'Très bon travail.', school_id:1 },
    ],
    reclamations: [
        { id:1, date:'2026-09-12', user:'Leila Gharbi', sujet:'Erreur de facturation', statut:'EN_ATTENTE', school_id:1 },
    ],
    messages: [
        { id:1, contact:'Leila Gharbi', role:'PARENT', lastMessage:'Merci pour l\'information.', unread:0, school_id:1 },
        { id:2, contact:'Karim Mansour', role:'ENSEIGNANT', lastMessage:'Le contrôle est prêt.', unread:1, school_id:1 },
    ]
};

const API = {
    users: '/api/users.php',
    list_students: '/api/list_students.php',
    list_teachers: '/api/list_teachers.php',
    list_parents: '/api/list_parents.php',
    classes: '/api/classes.php',
    subjects: '/api/subjects.php',
    rooms: '/api/rooms.php',
    payments: '/api/payments.php',
    pending: '/api/pending_accounts.php',
    evaluations: '/api/evaluations.php',
    grades: '/api/grades.php',
    timetable: '/api/timetable.php',
    announcements: '/api/announcements.php',
    report_cards: '/api/report_cards.php',
    reclamations: '/api/reclamations.php',
    dashboard: '/api/dashboard.php'
};

const originalFetch = window.fetch;
window.fetch = function(url, options = {}) {
    const endpoint = url.split('?')[0];
    const params   = new URLSearchParams(url.split('?')[1] || '');
    const id       = params.get('id');
    const method   = (options.method || 'GET').toUpperCase();

    function jsonResponse(data) {
        return Promise.resolve(new Response(JSON.stringify(data), { headers: { 'Content-Type': 'application/json' } }));
    }
    function successResponse(msg = 'OK') { return jsonResponse({ success: true, message: msg }); }
    function errorResponse(msg = 'Erreur', status = 400) {
        return Promise.resolve(new Response(JSON.stringify({ success: false, error: msg }), { status, headers: { 'Content-Type': 'application/json' } }));
    }

    if (endpoint === API.users) {
        if (method === 'GET') {
            if (id) {
                const target = MOCK.users.find(u => u.id == id);
                if (!target || !canViewUser(target)) return jsonResponse({});
                return jsonResponse(target);
            }
            return jsonResponse(MOCK.users.filter(canViewUser));
        }
        if (method === 'POST') {
            const data = JSON.parse(options.body);
            if (!CURRENT_USER.isSuperAdmin && ['SUPER_ADMIN','ADMIN'].includes(data.role)) return errorResponse("Vous n'êtes pas autorisé à créer ce rôle.", 403);
            if (MOCK.users.some(u => u.email === data.email)) return errorResponse("Cet email est déjà utilisé.", 409);
            data.id = Date.now();
            data.created_at = new Date().toISOString().slice(0,10);
            data.school_id = CURRENT_USER.isSuperAdmin ? (data.school_id ? Number(data.school_id) : null) : CURRENT_USER.school_id;
            MOCK.users.push(data);
            return successResponse('Utilisateur créé.');
        }
        if (method === 'PUT') {
            const data = JSON.parse(options.body);
            const target = MOCK.users.find(u => u.id == data.id);
            if (!target) return errorResponse('Utilisateur introuvable.', 404);
            if (!canViewUser(target)) return errorResponse('Non autorisé.', 403);
            const idx = MOCK.users.findIndex(u => u.id == data.id);
            if (idx > -1) Object.assign(MOCK.users[idx], data);
            return successResponse('Utilisateur modifié.');
        }
        if (method === 'DELETE') {
            const target = MOCK.users.find(u => u.id == id);
            if (!target) return errorResponse('Utilisateur introuvable.', 404);
            if (target.role === 'SUPER_ADMIN') return errorResponse('Le SUPER_ADMIN ne peut pas être supprimé.', 403);
            if (!canViewUser(target)) return errorResponse('Non autorisé.', 403);
            MOCK.users = MOCK.users.filter(u => u.id != id);
            return successResponse('Utilisateur supprimé.');
        }
    }

    const listsMap = {
        [API.list_students]: { arr: 'list_students', idKey: 'profile_id' },
        [API.list_teachers]: { arr: 'list_teachers', idKey: 'profile_id' },
        [API.list_parents]:  { arr: 'list_parents',  idKey: 'profile_id' },
    };
    if (listsMap[endpoint]) {
        const { arr, idKey } = listsMap[endpoint];
        const filterFn = (item) => CURRENT_USER.isSuperAdmin || MANAGED_SCHOOL_IDS.includes(Number(item.school_id));
        if (method === 'GET') {
            if (id) return jsonResponse(MOCK[arr].find(x => x[idKey] == id) || {});
            return jsonResponse(MOCK[arr].filter(filterFn));
        }
        if (method === 'POST') { const d = JSON.parse(options.body); d[idKey] = Date.now(); d.school_id = CURRENT_USER.school_id; MOCK[arr].push(d); return successResponse(); }
        if (method === 'PUT')  { const d = JSON.parse(options.body); const i = MOCK[arr].findIndex(x => x[idKey] == d[idKey]); if (i>-1) Object.assign(MOCK[arr][i], d); return successResponse(); }
        if (method === 'DELETE'){ MOCK[arr] = MOCK[arr].filter(x => x[idKey] != id); return successResponse(); }
    }

    const structMap = { [API.classes]: 'classes', [API.subjects]: 'subjects', [API.rooms]: 'rooms' };
    if (structMap[endpoint]) {
        const arr = structMap[endpoint];
        const filterFn = (item) => CURRENT_USER.isSuperAdmin || MANAGED_SCHOOL_IDS.includes(Number(item.school_id));
        if (method === 'GET') {
            if (id) return jsonResponse(MOCK[arr].find(x => x.id == id) || {});
            return jsonResponse(MOCK[arr].filter(filterFn));
        }
        if (method === 'POST') { const d = JSON.parse(options.body); d.id = Date.now(); d.school_id = CURRENT_USER.school_id; MOCK[arr].push(d); return successResponse(); }
        if (method === 'PUT')  { const d = JSON.parse(options.body); const i = MOCK[arr].findIndex(x => x.id == d.id); if (i>-1) Object.assign(MOCK[arr][i], d); return successResponse(); }
        if (method === 'DELETE'){ MOCK[arr] = MOCK[arr].filter(x => x.id != id); return successResponse(); }
    }

    if (endpoint === API.payments) {
        const filterFn = (p) => CURRENT_USER.isSuperAdmin || MANAGED_SCHOOL_IDS.includes(Number(p.school_id));
        if (method === 'GET') { if (id) return jsonResponse(MOCK.payments.find(p => p.id == id) || {}); return jsonResponse(MOCK.payments.filter(filterFn)); }
        if (method === 'POST') { const d = JSON.parse(options.body); d.id = Date.now(); d.school_id = CURRENT_USER.school_id; MOCK.payments.push(d); return successResponse(); }
        if (method === 'PUT')  { const d = JSON.parse(options.body); const i = MOCK.payments.findIndex(p => p.id == d.id); if (i>-1) Object.assign(MOCK.payments[i], d); return successResponse(); }
        if (method === 'DELETE'){ MOCK.payments = MOCK.payments.filter(p => p.id != id); return successResponse(); }
    }

    if (endpoint === API.pending) {
        const filterFn = (p) => CURRENT_USER.isSuperAdmin || MANAGED_SCHOOL_IDS.includes(Number(p.school_id));
        if (method === 'GET') return jsonResponse(MOCK.pending.filter(filterFn));
        if (method === 'POST') {
            const d = JSON.parse(options.body);
            const i = MOCK.pending.findIndex(p => p.id == d.id);
            if (i > -1) {
                if (d.action === 'approve') MOCK.pending[i].statut = 'ACTIF';
                else MOCK.pending.splice(i, 1);
            }
            return successResponse();
        }
    }

    if (endpoint === API.evaluations) {
        const filterFn = (e) => CURRENT_USER.isSuperAdmin || MANAGED_SCHOOL_IDS.includes(Number(e.school_id));
        if (method === 'GET') { if (id) return jsonResponse(MOCK.evaluations.find(e => e.id == id) || {}); return jsonResponse(MOCK.evaluations.filter(filterFn)); }
        if (method === 'POST') { const d = JSON.parse(options.body); d.id = Date.now(); d.school_id = CURRENT_USER.school_id; MOCK.evaluations.push(d); return successResponse(); }
        if (method === 'PUT')  { const d = JSON.parse(options.body); const i = MOCK.evaluations.findIndex(e => e.id == d.id); if (i>-1) Object.assign(MOCK.evaluations[i], d); return successResponse(); }
        if (method === 'DELETE'){ MOCK.evaluations = MOCK.evaluations.filter(e => e.id != id); return successResponse(); }
    }

    if (endpoint === API.grades) {
        if (method === 'GET') { const evalId = params.get('evaluation_id'); return jsonResponse(MOCK.grades.filter(g => g.evaluation_id == evalId)); }
        if (method === 'POST') {
            const d = JSON.parse(options.body);
            const i = MOCK.grades.findIndex(g => g.evaluation_id == d.evaluation_id && g.student_id == d.student_id);
            if (i > -1) MOCK.grades[i] = d; else MOCK.grades.push(d);
            return successResponse();
        }
    }

    if (endpoint === API.timetable) {
        if (method === 'GET') return jsonResponse(MOCK.timetable);
        if (method === 'POST') { const d = JSON.parse(options.body); d.id = Date.now(); d.school_id = CURRENT_USER.school_id; MOCK.timetable.push(d); return successResponse(); }
        if (method === 'DELETE'){ MOCK.timetable = MOCK.timetable.filter(t => t.id != id); return successResponse(); }
    }

    if (endpoint === API.announcements) {
        if (method === 'GET') return jsonResponse(MOCK.announcements);
        if (method === 'POST') { const d = JSON.parse(options.body); d.id = Date.now(); d.created_at = new Date().toISOString(); d.school_id = CURRENT_USER.school_id; MOCK.announcements.unshift(d); return successResponse(); }
    }

    if (endpoint === API.report_cards) {
        if (method === 'GET') { if (id) return jsonResponse(MOCK.report_cards.find(r => r.id == id) || {}); return jsonResponse(MOCK.report_cards); }
        if (method === 'POST') { const d = JSON.parse(options.body); d.id = Date.now(); d.date_generation = new Date().toISOString(); d.school_id = CURRENT_USER.school_id; MOCK.report_cards.push(d); return successResponse(); }
        if (method === 'DELETE'){ MOCK.report_cards = MOCK.report_cards.filter(r => r.id != id); return successResponse(); }
    }

    if (endpoint === API.reclamations) {
        if (method === 'GET') return jsonResponse(MOCK.reclamations);
        if (method === 'PUT') { const d = JSON.parse(options.body); const i = MOCK.reclamations.findIndex(r => r.id == d.id); if (i>-1) Object.assign(MOCK.reclamations[i], d); return successResponse(); }
    }

    if (endpoint === API.dashboard) {
        const isVisible = (item) => CURRENT_USER.isSuperAdmin || MANAGED_SCHOOL_IDS.includes(Number(item.school_id));
        const students = MOCK.list_students.filter(isVisible);
        const teachers = MOCK.list_teachers.filter(isVisible);
        const classes  = MOCK.classes.filter(isVisible);
        const payments = MOCK.payments.filter(isVisible);
        const totalEncaisse = payments.reduce((s,p) => s + (p.montant || 0), 0);
        const totalAttendu = 5000;
        return jsonResponse({
            success: true,
            kpis: {
                total_eleves: students.length,
                total_enseignants: teachers.length,
                total_classes: classes.length,
                total_encaisse: totalEncaisse,
                total_attendu: totalAttendu,
                reste_a_payer: totalAttendu - totalEncaisse,
                eleves_par_classe: classes.map(c => ({ classe: c.nom, effectif: students.filter(s => s.class_id == c.id).length })),
                derniers_paiements: payments.slice(-5).reverse().map(p => ({ eleve: p.eleve, montant: p.montant }))
            }
        });
    }

    return originalFetch.call(this, url, options);
};

/* ============================================================
   HELPERS AFFICHAGE
   ============================================================ */
const ROLE_LABELS = { SUPER_ADMIN:'Super Admin', ADMIN:'Admin', ENSEIGNANT:'Enseignant', COMPTABLE:'Comptable', PARENT:'Parent', ELEVE:'Élève' };
const ROLE_ICONS  = { SUPER_ADMIN:'crown', ADMIN:'shield', ENSEIGNANT:'book-open', COMPTABLE:'calculator', PARENT:'heart', ELEVE:'backpack' };
const AVATAR_COLORS = ['bg-blue','bg-green','bg-purple','bg-orange','bg-pink','bg-cyan'];
function avatarColor(name) { let h=0; for(const c of String(name||'?')) h=(h*31+c.charCodeAt(0))>>>0; return AVATAR_COLORS[h%AVATAR_COLORS.length]; }
function initials(prenom, nom) { return `${(prenom||'?')[0]||''}${(nom||'?')[0]||''}`.toUpperCase(); }
function roleBadge(role) { if(!role) return '-'; const label=ROLE_LABELS[role]||role; const icon=ROLE_ICONS[role]||'user'; return `<span class="role-badge role-${role}"><i data-lucide="${icon}" style="width:12px;height:12px;"></i>${escapeHtml(label)}</span>`; }
function statusBadge(status) { if(!status) return '-'; return `<span class="status-dot-badge status-${status}">${escapeHtml(status)}</span>`; }
function profileCell(prenom, nom, email) {
  const fullName = `${prenom||''} ${nom||''}`.trim() || '—';
  return `<div class="profile-cell">
    <div class="avatar-sm ${avatarColor(fullName)}">${initials(prenom, nom)}</div>
    <div class="cell-stack"><strong>${escapeHtml(fullName)}</strong>${email ? `<small>${escapeHtml(email)}</small>` : ''}</div>
  </div>`;
}
function moyClass(moy) {
  if (moy === null || moy === undefined || moy === '' || isNaN(moy)) return 'none';
  const n = parseFloat(moy);
  if (n >= 14) return 'excellent';
  if (n >= 10) return 'passable';
  return 'echec';
}

/* ============================================================
   ENTITÉS
   ============================================================ */
const entities = {
    users: {
        title: "Utilisateurs", desc: "Comptes : prénom, nom, email, téléphone, rôle, statut.",
        api: API.users,
        fields: [
            { name:'prenom', label:'Prénom', type:'text' }, { name:'nom', label:'Nom', type:'text' },
            { name:'email', label:'Email', type:'email' }, { name:'telephone', label:'Téléphone', type:'text' },
            { name:'role', label:'Rôle', type:'select', options:['ENSEIGNANT','COMPTABLE','PARENT','ELEVE'] },
            { name:'statut', label:'Statut', type:'select', options:['ACTIF','EN_ATTENTE','REJETE'] }
        ],
        renderRow: (row) => `
            <td>${profileCell(row.prenom, row.nom, row.email)}</td>
            <td>${escapeHtml(row.telephone || '—')}</td>
            <td>${roleBadge(row.role)}</td>
            <td>${statusBadge(row.statut || row.status)}</td>
            <td><small style="color:#94a3b8;">${row.created_at ? new Date(row.created_at).toLocaleDateString('fr-FR') : '—'}</small></td>
        `,
        headExtra: ['Utilisateur', 'Téléphone', 'Rôle', 'Statut', 'Créé le']
    },
    list_students: {
        title: "Dossiers Élèves", desc: "Élève : nom, prénom, naissance, sexe, matricule, classe, parent, statut.",
        api: API.list_students,
        fields: [
            { name:'nom', label:'Nom', type:'text' }, { name:'prenom', label:'Prénom', type:'text' },
            { name:'date_naissance', label:'Naissance', type:'date' }, { name:'classe_nom', label:'Classe', type:'text' },
            { name:'parent_nom', label:'Parent', type:'text' }, { name:'statut', label:'Statut', type:'text' }
        ],
        renderRow: (row) => `
            <td>${profileCell(row.prenom, row.nom, row.matricule || '')}</td>
            <td>${row.date_naissance ? new Date(row.date_naissance).toLocaleDateString('fr-FR') : '—'}</td>
            <td><span class="badge-cat">${escapeHtml(row.sexe || '—')}</span></td>
            <td>${escapeHtml(row.classe_nom || 'Non affecté')}</td>
            <td>${escapeHtml(row.parent_nom || '—')}</td>
            <td>${statusBadge(row.statut)}</td>
        `,
        headExtra: ['Élève', 'Naissance', 'Sexe', 'Classe', 'Parent', 'Statut']
    },
    list_teachers: {
        title: "Dossiers Enseignants", desc: "Enseignant : nom, prénom, email, téléphone, matricule, spécialité, statut.",
        api: API.list_teachers,
        fields: [
            { name:'nom', label:'Nom', type:'text' }, { name:'prenom', label:'Prénom', type:'text' },
            { name:'email', label:'Email', type:'text' }, { name:'specialite', label:'Spécialité', type:'text' },
            { name:'statut', label:'Statut', type:'text' }
        ],
        renderRow: (row) => `
            <td>${profileCell(row.prenom, row.nom, row.email)}</td>
            <td>${escapeHtml(row.telephone || '—')}</td>
            <td><span class="badge-cat" style="background:rgba(59,130,246,.15);color:#60a5fa;">${escapeHtml(row.specialite || '—')}</span></td>
            <td><small style="color:#94a3b8;">${escapeHtml(row.matricule || '—')}</small></td>
            <td>${statusBadge(row.statut)}</td>
        `,
        headExtra: ['Enseignant', 'Téléphone', 'Spécialité', 'Matricule', 'Statut']
    },
    list_parents: {
        title: "Dossiers Parents", desc: "Parent : nom, prénom, email, téléphone, lien de parenté, statut.",
        api: API.list_parents,
        fields: [
            { name:'nom', label:'Nom', type:'text' }, { name:'prenom', label:'Prénom', type:'text' },
            { name:'email', label:'Email', type:'text' }, { name:'telephone', label:'Téléphone', type:'text' },
            { name:'lien_parente', label:'Lien', type:'text' }, { name:'statut', label:'Statut', type:'text' }
        ],
        renderRow: (row) => `
            <td>${profileCell(row.prenom, row.nom, row.email)}</td>
            <td>${escapeHtml(row.telephone || '—')}</td>
            <td><span class="badge-cat" style="background:rgba(236,72,153,.15);color:#f472b6;">${escapeHtml(row.lien_parente || '—')}</span></td>
            <td><small style="color:#94a3b8;">${escapeHtml(row.adresse || '—')}</small></td>
            <td>${statusBadge(row.statut)}</td>
        `,
        headExtra: ['Parent', 'Téléphone', 'Lien', 'Adresse', 'Statut']
    },
    classes: {
        title: "Classes", desc: "Classe : nom, niveau, capacité.",
        api: API.classes,
        fields: [
            { name:'nom', label:'Nom de la classe', type:'text' },
            { name:'niveau', label:'Niveau', type:'text' },
            { name:'capacite', label:'Capacité', type:'number' }
        ],
        renderRow: (row) => `
            <td>${escapeHtml(row.nom || '—')}</td>
            <td>${escapeHtml(row.annee_scolaire || row.niveau || '—')}</td>
            <td>${row.capacite || 0}</td>
        `,
        headExtra: ['Nom', 'Année scolaire', 'Capacité']
    },
    subjects: {
        title: "Matières", desc: "Matière : nom, coefficient.",
        api: API.subjects,
        fields: [
            { name:'nom', label:'Nom de la matière', type:'text' },
            { name:'coefficient', label:'Coefficient', type:'number' }
        ],
        renderRow: (row) => `
            <td>${escapeHtml(row.nom || '—')}</td>
            <td><span class="badge-cat">×${row.coefficient || 1}</span></td>
        `,
        headExtra: ['Matière', 'Coefficient']
    },
    rooms: {
        title: "Salles", desc: "Salle : nom, capacité.",
        api: API.rooms,
        fields: [
            { name:'nom', label:'Nom de la salle', type:'text' },
            { name:'capacite', label:'Capacité', type:'number' }
        ],
        renderRow: (row) => `
            <td>${escapeHtml(row.nom || '—')}</td>
            <td>${row.capacite || 0} places</td>
        `,
        headExtra: ['Salle', 'Capacité']
    },
    payments: {
        title: "Paiements", desc: "Paiement : élève, montant, mode, n° reçu, statut.",
        api: API.payments,
        fields: [
            { name:'student_id', label:'Élève', type:'select', options:[] },
            { name:'montant', label:'Montant (TND)', type:'number' },
            { name:'mode_paiement', label:'Mode', type:'select', options:['ESPECES','VIREMENT','MOBILE_MONEY','CHEQUE'] }
        ],
        renderRow: (row) => `
            <td><small>${escapeHtml(row.date_paiement || '—')}</small></td>
            <td>${escapeHtml(row.eleve || '—')}</td>
            <td><strong>${fmtTND(row.montant)}</strong></td>
            <td><span class="badge-cat">${escapeHtml(row.mode_paiement || '—')}</span></td>
            <td><small style="color:#94a3b8;">${escapeHtml(row.recu_numero || '—')}</small></td>
            <td>${statusBadge(row.statut || row.status)}</td>
        `,
        headExtra: ['Date', 'Élève', 'Montant', 'Mode', 'Reçu', 'Statut']
    }
};

/* ============================================================
   NAVIGATION
   ============================================================ */
let currentEntity = 'users';
let editingId = null;
const pageTitle = $('#page-title');

function activateView(target) {
    $$('.view-section').forEach(v => v.classList.remove('active'));
    const btnAdd = $('#btn-add');
    if (btnAdd) btnAdd.style.display = 'inline-flex';

    const filterRole = $('#filter-role');
    const filterStatus = $('#filter-status');
    const showFilters = (target === 'users');
    if (filterRole) filterRole.style.display = showFilters ? 'inline-block' : 'none';
    if (filterStatus) filterStatus.style.display = showFilters ? 'inline-block' : 'none';

    if (target === 'dashboard')            { $('#view-dashboard').classList.add('active'); pageTitle.textContent = 'Tableau de bord'; updateDashboardKPIs(); }
    else if (target === 'pending-accounts'){ $('#view-pending-accounts').classList.add('active'); pageTitle.textContent = 'Validation des Comptes'; renderPendingAccounts(); }
    else if (target === 'timetable')       { $('#view-timetable').classList.add('active'); pageTitle.textContent = 'Emploi du temps'; renderTimetable(); }
    else if (target === 'evaluations')     { $('#view-evaluations').classList.add('active'); pageTitle.textContent = 'Évaluations'; renderEvaluations(); }
    else if (target === 'dates')           { $('#view-dates').classList.add('active'); pageTitle.textContent = 'Calendrier scolaire'; renderCalendar(); }
    else if (target === 'report_cards')    { $('#view-report_cards').classList.add('active'); pageTitle.textContent = 'Bulletins'; renderReportCards(); }
    else if (target === 'announcements')   { $('#view-announcements').classList.add('active'); pageTitle.textContent = 'Annonces'; renderAnnouncements(); }
    else if (target === 'messages')        { $('#view-messages').classList.add('active'); pageTitle.textContent = 'Messagerie'; renderInbox(); }
    else if (target === 'reclamations')    { $('#view-reclamations').classList.add('active'); pageTitle.textContent = 'Réclamations'; renderReclamations(); }
    else if (entities[target]) {
        currentEntity = target;
        $('#view-generic').classList.add('active');
        pageTitle.textContent = entities[target].title;
        setupGenericView(target);
    }
}

$$('.nav-item').forEach(item => {
    item.addEventListener('click', (e) => {
        e.preventDefault();
        $$('.nav-item').forEach(n => n.classList.remove('active'));
        item.classList.add('active');
        activateView(item.dataset.target);
        if (window.innerWidth <= 768) $('#sidebar').classList.remove('active');
    });
});
$('#mobile-toggle').addEventListener('click', () => $('#sidebar').classList.toggle('active'));

/* ============================================================
   CRUD GÉNÉRIQUE
   ============================================================ */
const genericModal = $('#generic-modal');
const genericForm  = $('#generic-form');
const formFields   = $('#form-fields');
const tableHead    = $('#table-head');
const tableBody    = $('#table-body');

function closeGenericModal() { genericModal.classList.remove('active'); editingId = null; genericForm.reset(); }

function setupGenericView(entityKey) {
    const config = entities[entityKey];
    $('#generic-title').textContent = config.title;
    $('#generic-desc').textContent  = config.desc;
    const headers = config.headExtra || config.fields.map(f => f.label);
    tableHead.innerHTML = '<tr>' + headers.map(h => `<th>${escapeHtml(h)}</th>`).join('') + '<th>Actions</th></tr>';
    renderTable(entityKey);
}

async function renderTable(entityKey) {
    const config = entities[entityKey];
    const search = ($('#search-input')?.value || '').toLowerCase().trim();
    const filterRole = ($('#filter-role')?.value || '');
    const filterStatus = ($('#filter-status')?.value || '');

    tableBody.innerHTML = '<tr><td colspan="10" style="text-align:center;">Chargement...</td></tr>';

    try {
        const res = await fetch(config.api);
        let data = await res.json();
        if (!Array.isArray(data)) data = [];

        if (entityKey === 'users') data = data.filter(canViewUser);

        if (search) data = data.filter(row => config.fields.some(f => String(row[f.name] ?? '').toLowerCase().includes(search)));
        if (filterRole && entityKey === 'users') data = data.filter(row => row.role === filterRole);
        if (filterStatus && entityKey === 'users') data = data.filter(row => (row.statut || row.status) === filterStatus);

        tableBody.innerHTML = '';
        if (data.length === 0) {
            tableBody.innerHTML = `<tr><td colspan="${(config.headExtra || config.fields).length + 1}" style="text-align:center;color:#94a3b8;">Aucune donnée.</td></tr>`;
            return;
        }

        data.forEach(row => {
            const tr = document.createElement('tr');
            tr.innerHTML = config.renderRow ? config.renderRow(row) : config.fields.map(f => {
                let val = row[f.name];
                if (f.type === 'date' && val) val = new Date(val).toLocaleDateString('fr-FR');
                return `<td>${val !== undefined && val !== null && val !== '' ? escapeHtml(val) : '—'}</td>`;
            }).join('');

            if (entityKey.startsWith('list_')) {
                const type = entityKey.replace('list_', '').replace(/s$/, '');
                tr.innerHTML += `<td class="actions-cell">
                    <button class="icon-btn-sm view" onclick="viewProfile('${type}', ${row.profile_id})" title="Voir"><i data-lucide="eye"></i></button>
                    <button class="icon-btn-sm" onclick="editProfile('${type}', ${row.profile_id}, ${row.user_id})" title="Modifier"><i data-lucide="edit"></i></button>
                    <button class="icon-btn-sm danger" onclick="deleteItem('${entityKey}', ${row.profile_id})" title="Supprimer"><i data-lucide="trash-2"></i></button>
                </td>`;
            } else {
                tr.innerHTML += `<td class="actions-cell">
                    <button class="icon-btn-sm" onclick="editItem('${entityKey}', ${row.id})" title="Modifier"><i data-lucide="edit"></i></button>
                    <button class="icon-btn-sm danger" onclick="deleteItem('${entityKey}', ${row.id})" title="Supprimer"><i data-lucide="trash-2"></i></button>
                </td>`;
            }
            tableBody.appendChild(tr);
        });
        refreshIcons();
    } catch (err) {
        tableBody.innerHTML = `<tr><td colspan="10" style="text-align:center;color:#dc2626;">Erreur : ${escapeHtml(err.message)}</td></tr>`;
    }
}

window.viewProfile = async (type, profileId) => {
    const apiUrl = type === 'student' ? API.list_students : (type === 'teacher' ? API.list_teachers : API.list_parents);
    try {
        const res = await fetch(`${apiUrl}?id=${profileId}`);
        const d = await res.json();
        if (!d || !d.profile_id) throw new Error('Introuvable');
        const fullName = `${d.prenom || ''} ${d.nom || ''}`.trim();
        const color = avatarColor(fullName);
        const roleLabel = type === 'student' ? 'Élève' : (type === 'teacher' ? 'Enseignant' : 'Parent');
        const rows = [];
        const add = (icon, label, value) => { if (value !== undefined && value !== null && value !== '') rows.push(`<div class="detail-item"><label><i data-lucide="${icon}"></i>${label}</label><span>${escapeHtml(value)}</span></div>`); };
        add('mail', 'Email', d.email);
        add('phone', 'Téléphone', d.telephone);
        add('user', 'Rôle', roleLabel);
        add('hash', 'Matricule', d.matricule);
        add('calendar', 'Naissance', d.date_naissance ? new Date(d.date_naissance).toLocaleDateString('fr-FR') : '');
        add('users', 'Sexe', d.sexe);
        add('school', 'Classe', d.classe_nom);
        add('heart', 'Parent', d.parent_nom);
        add('link', 'Lien de parenté', d.lien_parente);
        add('map-pin', 'Adresse', d.adresse);
        add('book-open', 'Spécialité', d.specialite);
        add('shield', 'Statut', d.statut);
        $('#profile-detail-content').innerHTML = `
            <div class="profile-header">
                <div class="avatar-lg ${color}">${initials(d.prenom, d.nom)}</div>
                <div><h2>${escapeHtml(fullName || 'Profil')}</h2><p>${escapeHtml(roleLabel)} · ID #${d.profile_id}</p></div>
            </div>
            <div class="detail-grid">${rows.join('') || '<p style="color:#94a3b8;">Aucune information.</p>'}</div>
            <div class="form-actions" style="margin-top:1.5rem;">
                <button class="btn btn-outline" onclick="document.getElementById('profile-modal').classList.remove('active')">Fermer</button>
                <button class="btn btn-primary" onclick="document.getElementById('profile-modal').classList.remove('active'); editProfile('${type}', ${d.profile_id}, ${d.user_id || 'null'})"><i data-lucide="edit"></i> Modifier</button>
            </div>`;
        $('#profile-modal').classList.add('active');
        refreshIcons();
    } catch (err) { showToast('Erreur : ' + err.message, 'error'); }
};

function buildFieldInput(f, value = '') {
    const safeVal = value ?? '';
    if (f.type === 'select') {
        const opts = (f.options || []).map(o => `<option value="${escapeHtml(o)}" ${o === safeVal ? 'selected' : ''}>${escapeHtml(o)}</option>`).join('');
        return `<select name="${f.name}">${opts}</select>`;
    }
    if (f.type === 'date') return `<input type="date" name="${f.name}" value="${escapeHtml(safeVal)}">`;
    return `<input type="${f.type}" name="${f.name}" value="${escapeHtml(safeVal)}" required>`;
}

/* ============================================================
   AJOUT
   ============================================================ */
$('#btn-add').addEventListener('click', async () => {
    const entity = currentEntity;
    editingId = null;
    $('#modal-title').textContent = `Ajouter - ${entities[entity].title}`;
    genericForm.onsubmit = null;
    formFields.innerHTML = '<p style="text-align:center;color:#94a3b8;padding:2rem;">Chargement...</p>';
    genericModal.classList.add('active');
    refreshIcons();

    try {
        if (entity === 'users') {
            const allowedRoles = CURRENT_USER.isSuperAdmin
                ? ['ADMIN','ENSEIGNANT','COMPTABLE','PARENT','ELEVE']
                : ['ENSEIGNANT','COMPTABLE','PARENT','ELEVE'];
            const roleOptionsHtml = allowedRoles.map(r => `<option value="${r}">${ROLE_LABELS[r] || r}</option>`).join('');

            formFields.innerHTML = `
                <div class="grid-2">
                    <div class="form-group"><label>Prénom *</label><input type="text" name="prenom" required maxlength="80"></div>
                    <div class="form-group"><label>Nom *</label><input type="text" name="nom" required maxlength="80"></div>
                </div>
                <div class="grid-2">
                    <div class="form-group"><label>Email *</label><input type="email" name="email" required maxlength="150"></div>
                    <div class="form-group"><label>Téléphone</label><input type="tel" name="telephone" maxlength="30"></div>
                </div>
                <div class="grid-2">
                    <div class="form-group"><label>Rôle *</label><select name="role" required>${roleOptionsHtml}</select></div>
                    <div class="form-group"><label>Statut *</label>
                        <select name="statut">
                            <option value="ACTIF">Actif</option><option value="EN_ATTENTE">En attente</option><option value="REJETE">Rejeté</option>
                        </select>
                    </div>
                </div>
                <div class="form-group"><label>Mot de passe * (8 car. min)</label><input type="password" name="password" minlength="8" required placeholder="••••••••"></div>
                <div id="dynamic-fields" style="border-top:1px solid rgba(255,255,255,.1); padding-top:16px; margin-top:16px;"></div>
            `;

            const roleSelect = formFields.querySelector('select[name="role"]');
            const dynamicDiv = document.getElementById('dynamic-fields');
            const updateDynamic = () => {
                const role = roleSelect.value;
                if (role === 'ENSEIGNANT') dynamicDiv.innerHTML = `<div class="form-group"><label>Spécialité</label><input type="text" name="specialite" maxlength="100"></div>`;
                else if (role === 'PARENT') dynamicDiv.innerHTML = `<div class="form-group"><label>Lien de parenté</label><select name="lien_parente"><option value="PERE">Père</option><option value="MERE">Mère</option><option value="TUTEUR">Tuteur</option></select></div>`;
                else if (role === 'ELEVE') dynamicDiv.innerHTML = `<div class="grid-2"><div class="form-group"><label>Date naissance</label><input type="date" name="date_naissance"></div><div class="form-group"><label>Sexe</label><select name="sexe"><option value="M">M</option><option value="F">F</option></select></div></div>`;
                else dynamicDiv.innerHTML = '';
            };
            roleSelect.addEventListener('change', updateDynamic);
            updateDynamic();
        }
        else if (entity === 'list_students') {
            let classes = [], parents = [];
            try { const r = await fetch(API.classes); if (r.ok) { const j = await r.json(); if (Array.isArray(j)) classes = j; } } catch (e) {}
            try { const r = await fetch(API.list_parents); if (r.ok) { const j = await r.json(); if (Array.isArray(j)) parents = j; } } catch (e) {}
            const classOptions = classes.map(c => `<option value="${c.id}">${escapeHtml(c.nom || 'Classe ' + c.id)}</option>`).join('');
            const parentOptions = parents.map(p => `<option value="${p.profile_id}">${escapeHtml((p.prenom||'') + ' ' + (p.nom||''))}</option>`).join('');
            formFields.innerHTML = `
                <div class="grid-2">
                    <div class="form-group"><label>Prénom *</label><input type="text" name="prenom" required maxlength="80"></div>
                    <div class="form-group"><label>Nom *</label><input type="text" name="nom" required maxlength="80"></div>
                </div>
                <div class="form-group"><label>Email *</label><input type="email" name="email" required maxlength="150"></div>
                <div class="form-group"><label>Téléphone</label><input type="tel" name="telephone" maxlength="30"></div>
                <div class="grid-2">
                    <div class="form-group"><label>Date de naissance</label><input type="date" name="date_naissance"></div>
                    <div class="form-group"><label>Sexe</label>
                        <select name="sexe"><option value="">—</option><option value="M">Masculin</option><option value="F">Féminin</option></select>
                    </div>
                </div>
                <div class="grid-2">
                    <div class="form-group"><label>Classe</label><select name="class_id"><option value="">-- Aucune --</option>${classOptions}</select></div>
                    <div class="form-group"><label>Parent</label><select name="parent_id"><option value="">-- Aucun --</option>${parentOptions}</select></div>
                </div>
            `;
        }
        else if (entity === 'list_teachers') {
            formFields.innerHTML = `
                <div class="grid-2">
                    <div class="form-group"><label>Prénom *</label><input type="text" name="prenom" required maxlength="80"></div>
                    <div class="form-group"><label>Nom *</label><input type="text" name="nom" required maxlength="80"></div>
                </div>
                <div class="grid-2">
                    <div class="form-group"><label>Email *</label><input type="email" name="email" required maxlength="150"></div>
                    <div class="form-group"><label>Téléphone</label><input type="tel" name="telephone" maxlength="30"></div>
                </div>
                <div class="form-group"><label>Spécialité</label><input type="text" name="specialite" maxlength="100"></div>
            `;
        }
        else if (entity === 'list_parents') {
            formFields.innerHTML = `
                <div class="grid-2">
                    <div class="form-group"><label>Prénom *</label><input type="text" name="prenom" required maxlength="80"></div>
                    <div class="form-group"><label>Nom *</label><input type="text" name="nom" required maxlength="80"></div>
                </div>
                <div class="grid-2">
                    <div class="form-group"><label>Email *</label><input type="email" name="email" required maxlength="150"></div>
                    <div class="form-group"><label>Téléphone</label><input type="tel" name="telephone" maxlength="30"></div>
                </div>
                <div class="form-group"><label>Lien de parenté</label>
                    <select name="lien_parente"><option value="PERE">Père</option><option value="MERE">Mère</option><option value="TUTEUR">Tuteur</option></select>
                </div>
            `;
        }
        else if (entity === 'classes') {
            formFields.innerHTML = `
                <div class="form-group"><label>Nom de la classe *</label><input type="text" name="nom" required maxlength="80" placeholder="CP-A"></div>
                <div class="form-group"><label>Capacité *</label><input type="number" name="capacite" required min="1" max="60" value="30"></div>
            `;
        }
        else if (entity === 'subjects') {
            formFields.innerHTML = `
                <div class="form-group"><label>Nom de la matière *</label><input type="text" name="nom" required maxlength="100"></div>
                <div class="form-group"><label>Coefficient *</label><input type="number" name="coefficient" required min="0.5" max="10" step="0.5" value="1"></div>
            `;
        }
        else if (entity === 'rooms') {
            formFields.innerHTML = `
                <div class="form-group"><label>Nom de la salle *</label><input type="text" name="nom" required maxlength="60" placeholder="Salle 101"></div>
                <div class="form-group"><label>Capacité *</label><input type="number" name="capacite" required min="1" max="100" value="30"></div>
            `;
        }
        else if (entity === 'payments') {
            let students = [];
            try { const r = await fetch(API.list_students); if (r.ok) { const j = await r.json(); if (Array.isArray(j)) students = j; } } catch (e) {}
            const studentOptions = students.map(s => `<option value="${s.profile_id}">${escapeHtml((s.prenom||'') + ' ' + (s.nom||''))} (${escapeHtml(s.classe_nom || 'Sans classe')})</option>`).join('');
            formFields.innerHTML = `
                <div class="form-group"><label>Élève *</label><select name="student_id" required><option value="">-- Choisir un élève --</option>${studentOptions}</select></div>
                <div class="grid-2">
                    <div class="form-group"><label>Montant (TND) *</label><input type="number" name="montant" required min="0" step="0.01" placeholder="400.00"></div>
                    <div class="form-group"><label>Mode *</label>
                        <select name="mode_paiement">
                            <option value="ESPECES">Espèces</option>
                            <option value="VIREMENT">Virement</option>
                            <option value="MOBILE_MONEY">Mobile Money</option>
                            <option value="CHEQUE">Chèque</option>
                        </select>
                    </div>
                </div>
            `;
        }
        else {
            formFields.innerHTML = entities[entity].fields.map(f => `<div class="form-group"><label>${escapeHtml(f.label)}</label>${buildFieldInput(f)}</div>`).join('');
        }
        refreshIcons();
    } catch (err) {
        formFields.innerHTML = `<p style="color:#f87171;padding:1rem;">Erreur : ${escapeHtml(err.message)}</p>`;
        console.error(err);
    }
});

$('#close-generic-modal').addEventListener('click', closeGenericModal);

genericForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(genericForm).entries());
    const config = entities[currentEntity];
    const method = editingId ? 'PUT' : 'POST';
    if (editingId) data.id = editingId;
    try {
        const res = await fetch(config.api, { method, headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
        const result = await res.json();
        if (!result.success) throw new Error(result.error || 'Erreur serveur');
        showToast(editingId ? 'Modifié !' : 'Ajouté !', 'success');
        closeGenericModal();
        renderTable(currentEntity);
        updateDashboardKPIs();
    } catch (err) { showToast('Erreur : ' + err.message, 'error'); }
});

window.editItem = async (entityKey, id) => {
    try {
        const res = await fetch(`${entities[entityKey].api}?id=${id}`);
        const item = await res.json();
        if (!item || !item.id) throw new Error('Introuvable');
        editingId = item.id;
        $('#modal-title').textContent = `Modifier - ${entities[entityKey].title}`;
        genericForm.onsubmit = null;

        if (entityKey === 'users') {
            const allowedRoles = CURRENT_USER.isSuperAdmin
                ? ['ADMIN','ENSEIGNANT','COMPTABLE','PARENT','ELEVE']
                : ['ENSEIGNANT','COMPTABLE','PARENT','ELEVE'];
            const roleOptions = allowedRoles.map(r => `<option value="${r}" ${item.role === r ? 'selected' : ''}>${ROLE_LABELS[r] || r}</option>`).join('');

            formFields.innerHTML = `
                <div class="grid-2">
                    <div class="form-group"><label>Prénom *</label><input type="text" name="prenom" value="${escapeHtml(item.prenom || '')}" required></div>
                    <div class="form-group"><label>Nom *</label><input type="text" name="nom" value="${escapeHtml(item.nom || '')}" required></div>
                </div>
                <div class="grid-2">
                    <div class="form-group"><label>Email *</label><input type="email" name="email" value="${escapeHtml(item.email || '')}" required></div>
                    <div class="form-group"><label>Téléphone</label><input type="tel" name="telephone" value="${escapeHtml(item.telephone || '')}"></div>
                </div>
                <div class="grid-2">
                    <div class="form-group"><label>Rôle *</label><select name="role" required>${roleOptions}</select></div>
                    <div class="form-group"><label>Statut *</label>
                        <select name="statut">
                            <option value="ACTIF" ${item.statut === 'ACTIF' ? 'selected' : ''}>Actif</option>
                            <option value="EN_ATTENTE" ${item.statut === 'EN_ATTENTE' ? 'selected' : ''}>En attente</option>
                            <option value="REJETE" ${item.statut === 'REJETE' ? 'selected' : ''}>Rejeté</option>
                        </select>
                    </div>
                </div>
                <div class="form-group"><label>Nouveau mot de passe (vide = inchangé)</label><input type="password" name="password" minlength="8" placeholder="••••••••"></div>
            `;
        }
        else if (entityKey === 'classes') {
            formFields.innerHTML = `
                <div class="form-group"><label>Nom de la classe *</label><input type="text" name="nom" value="${escapeHtml(item.nom || '')}" required></div>
                <div class="form-group"><label>Capacité *</label><input type="number" name="capacite" value="${item.capacite || 30}" required min="1" max="60"></div>
            `;
        }
        else if (entityKey === 'subjects') {
            formFields.innerHTML = `
                <div class="form-group"><label>Nom *</label><input type="text" name="nom" value="${escapeHtml(item.nom || '')}" required></div>
                <div class="form-group"><label>Coefficient *</label><input type="number" name="coefficient" value="${item.coefficient || 1}" required min="0.5" max="10" step="0.5"></div>
            `;
        }
        else if (entityKey === 'rooms') {
            formFields.innerHTML = `
                <div class="form-group"><label>Nom *</label><input type="text" name="nom" value="${escapeHtml(item.nom || '')}" required></div>
                <div class="form-group"><label>Capacité *</label><input type="number" name="capacite" value="${item.capacite || 30}" required min="1" max="100"></div>
            `;
        }
        else {
            formFields.innerHTML = entities[entityKey].fields.map(f => `<div class="form-group"><label>${escapeHtml(f.label)}</label>${buildFieldInput(f, item[f.name])}</div>`).join('');
        }
        genericModal.classList.add('active');
        refreshIcons();
    } catch (err) { showToast('Erreur : ' + err.message, 'error'); }
};

window.editProfile = async (type, profileId, userId) => {
    const apiUrl = type === 'student' ? API.list_students : (type === 'teacher' ? API.list_teachers : API.list_parents);
    try {
        const res = await fetch(`${apiUrl}?id=${profileId}`);
        const data = await res.json();
        let formHTML = '';

        if (type === 'student') {
            let classes = [], parents = [];
            try { const r = await fetch(API.classes); if (r.ok) { const j = await r.json(); if (Array.isArray(j)) classes = j; } } catch (e) {}
            try { const r = await fetch(API.list_parents); if (r.ok) { const j = await r.json(); if (Array.isArray(j)) parents = j; } } catch (e) {}
            const classOptions = classes.map(c => `<option value="${c.id}" ${data.class_id == c.id ? 'selected' : ''}>${escapeHtml(c.nom || 'Classe ' + c.id)}</option>`).join('');
            const parentOptions = parents.map(p => `<option value="${p.profile_id}" ${data.parent_id == p.profile_id ? 'selected' : ''}>${escapeHtml((p.prenom||'') + ' ' + (p.nom||''))}</option>`).join('');
            formHTML = `
                <div class="grid-2">
                    <div class="form-group"><label>Prénom *</label><input type="text" name="prenom" value="${escapeHtml(data.prenom || '')}" required></div>
                    <div class="form-group"><label>Nom *</label><input type="text" name="nom" value="${escapeHtml(data.nom || '')}" required></div>
                </div>
                <div class="form-group"><label>Email *</label><input type="email" name="email" value="${escapeHtml(data.email || '')}" required></div>
                <div class="form-group"><label>Téléphone</label><input type="tel" name="telephone" value="${escapeHtml(data.telephone || '')}"></div>
                <div class="grid-2">
                    <div class="form-group"><label>Date de naissance</label><input type="date" name="date_naissance" value="${escapeHtml(data.date_naissance || '')}"></div>
                    <div class="form-group"><label>Sexe</label>
                        <select name="sexe">
                            <option value="M" ${data.sexe === 'M' ? 'selected' : ''}>Masculin</option>
                            <option value="F" ${data.sexe === 'F' ? 'selected' : ''}>Féminin</option>
                        </select>
                    </div>
                </div>
                <div class="grid-2">
                    <div class="form-group"><label>Classe</label><select name="class_id"><option value="">-- Aucune --</option>${classOptions}</select></div>
                    <div class="form-group"><label>Parent</label><select name="parent_id"><option value="">-- Aucun --</option>${parentOptions}</select></div>
                </div>
            `;
        }
        else if (type === 'teacher') {
            formHTML = `
                <div class="grid-2">
                    <div class="form-group"><label>Prénom *</label><input type="text" name="prenom" value="${escapeHtml(data.prenom || '')}" required></div>
                    <div class="form-group"><label>Nom *</label><input type="text" name="nom" value="${escapeHtml(data.nom || '')}" required></div>
                </div>
                <div class="grid-2">
                    <div class="form-group"><label>Email *</label><input type="email" name="email" value="${escapeHtml(data.email || '')}" required></div>
                    <div class="form-group"><label>Téléphone</label><input type="tel" name="telephone" value="${escapeHtml(data.telephone || '')}"></div>
                </div>
                <div class="form-group"><label>Spécialité</label><input type="text" name="specialite" value="${escapeHtml(data.specialite || '')}"></div>
            `;
        }
        else {
            const relLabels = { PERE: 'Père', MERE: 'Mère', TUTEUR: 'Tuteur' };
            const relOptions = ['PERE','MERE','TUTEUR'].map(r =>
                `<option value="${r}" ${data.lien_parente === r ? 'selected' : ''}>${relLabels[r]}</option>`).join('');
            formHTML = `
                <div class="grid-2">
                    <div class="form-group"><label>Prénom *</label><input type="text" name="prenom" value="${escapeHtml(data.prenom || '')}" required></div>
                    <div class="form-group"><label>Nom *</label><input type="text" name="nom" value="${escapeHtml(data.nom || '')}" required></div>
                </div>
                <div class="grid-2">
                    <div class="form-group"><label>Email *</label><input type="email" name="email" value="${escapeHtml(data.email || '')}" required></div>
                    <div class="form-group"><label>Téléphone</label><input type="tel" name="telephone" value="${escapeHtml(data.telephone || '')}"></div>
                </div>
                <div class="form-group"><label>Lien de parenté</label><select name="lien_parente">${relOptions}</select></div>
            `;
        }

        formFields.innerHTML = formHTML;
        $('#modal-title').textContent = `Modifier - ${data.prenom || ''} ${data.nom || ''}`;
        genericModal.classList.add('active');
        refreshIcons();

        genericForm.onsubmit = async (e) => {
            e.preventDefault();
            const formData = Object.fromEntries(new FormData(genericForm).entries());
            formData.profile_id = profileId;
            formData.user_id = userId;
            try {
                const res = await fetch(apiUrl, { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(formData) });
                const r = await res.json();
                if (r.success) { showToast('Mis à jour.', 'success'); closeGenericModal(); renderTable(`list_${type}s`); }
                else showToast(r.error || 'Erreur', 'error');
            } catch (err) { showToast('Erreur : ' + err.message, 'error'); }
        };
    } catch (err) { showToast('Erreur : ' + err.message, 'error'); }
};

window.deleteItem = async (entityKey, id) => {
    if (!confirm('Confirmer la suppression ?')) return;
    try {
        const api = entities[entityKey].api;
        const res = await fetch(`${api}?id=${id}`, { method: 'DELETE' });
        const r = await res.json();
        if (!r.success) throw new Error(r.error || 'Erreur');
        showToast('Supprimé.', 'warning');
        renderTable(entityKey);
        updateDashboardKPIs();
    } catch (err) { showToast('Erreur : ' + err.message, 'error'); }
};

$('#search-input')?.addEventListener('input', () => renderTable(currentEntity));
$('#filter-role')?.addEventListener('change', () => renderTable(currentEntity));
$('#filter-status')?.addEventListener('change', () => renderTable(currentEntity));

/* ============================================================
   DASHBOARD
   ============================================================ */
async function updateDashboardKPIs() {
    try {
        const res = await fetch(API.dashboard);
        const r = await res.json();
        if (!r.success) throw new Error(r.error);
        const k = r.kpis;
        $('#kpi-students').textContent = k.total_eleves;
        $('#kpi-teachers').textContent = k.total_enseignants;
        $('#kpi-classes').textContent  = k.total_classes;
        $('#kpi-revenue').textContent  = fmtTND(k.total_encaisse);
        $('#kpi-fees-expected').textContent  = fmtTND(k.total_attendu);
        $('#kpi-fees-collected').textContent = fmtTND(k.total_encaisse);
        $('#kpi-fees-outstanding').textContent = fmtTND(k.reste_a_payer);

        if (k.eleves_par_classe && k.eleves_par_classe.length) {
            const maxEff = Math.max(...k.eleves_par_classe.map(c => c.effectif)) || 1;
            $('#students-chart').innerHTML = k.eleves_par_classe.slice(0, 8).map(c => `
                <div class="bar-wrap">
                    <div class="bar-fill" style="height:${Math.max(8, (c.effectif / maxEff) * 70)}px;" title="${c.effectif} élèves"></div>
                    <span class="bar-label">${escapeHtml(c.classe)}</span>
                </div>`).join('');
        }
        $('#students-per-class-list').innerHTML = k.eleves_par_classe.map(c => `<div class="dash-row"><span>${escapeHtml(c.classe)}</span><strong>${c.effectif}</strong></div>`).join('') || '<p style="padding:1rem;color:#94a3b8;">Aucun élève.</p>';

        if (k.derniers_paiements) {
            $('#recent-payments-list').innerHTML = k.derniers_paiements.map(p => `<div class="dash-row"><span>${escapeHtml(p.eleve)}</span><strong>${fmtTND(p.montant)}</strong></div>`).join('') || '<p style="padding:1rem;color:#94a3b8;">Aucun paiement.</p>';
        }
        refreshIcons();
    } catch (err) { console.error(err); showToast('Impossible de charger le dashboard.', 'error'); }
}

/* ============================================================
   COMPTES EN ATTENTE
   ============================================================ */
async function renderPendingAccounts() {
    const tbody = $('#pending-accounts-body');
    if (!tbody) return;
    try {
        const res = await fetch(API.pending);
        let list = await res.json();
        if (!Array.isArray(list)) list = [];
        if (!CURRENT_USER.isSuperAdmin) list = list.filter(a => MANAGED_SCHOOL_IDS.includes(Number(a.school_id)));

        const badge = $('#pending-count');
        if (badge) { badge.textContent = list.length; badge.style.display = list.length > 0 ? 'inline-block' : 'none'; }
        if (list.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:#94a3b8;">Aucun compte en attente.</td></tr>';
            return;
        }
        tbody.innerHTML = list.map(a => `
            <tr>
                <td><small style="color:#94a3b8;">${new Date(a.date).toLocaleDateString('fr-FR')}</small></td>
                <td>${profileCell(a.prenom, a.nom, null)}</td>
                <td><div class="cell-stack"><span>${escapeHtml(a.email)}</span><small>${escapeHtml(a.telephone || '—')}</small></div></td>
                <td>${roleBadge(a.role)}</td>
                <td>${statusBadge(a.statut || 'EN_ATTENTE')}</td>
                <td class="actions-cell">
                    <button class="icon-btn-sm" onclick="handleAccount(${a.id}, 'approve')" title="Approuver"><i data-lucide="check"></i></button>
                    <button class="icon-btn-sm danger" onclick="handleAccount(${a.id}, 'reject')" title="Refuser"><i data-lucide="x"></i></button>
                </td>
            </tr>`).join('');
        refreshIcons();
    } catch (err) { tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:red;">Erreur API</td></tr>'; }
}

window.handleAccount = async (id, action) => {
    try {
        const res = await fetch(API.pending, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id, action }) });
        const r = await res.json();
        if (r.success) { renderPendingAccounts(); showToast(action === 'approve' ? 'Compte approuvé.' : 'Compte refusé.', 'success'); }
        else showToast(r.error, 'error');
    } catch (err) { showToast('Erreur', 'error'); }
};

/* ============================================================
   EMPLOI DU TEMPS
   ============================================================ */
async function renderTimetable() {
    const tbody = $('#timetable-body');
    if (!tbody) return;
    try {
        const res = await fetch(API.timetable);
        const list = await res.json();
        if (!Array.isArray(list) || list.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:#94a3b8;">Aucun créneau.</td></tr>';
            return;
        }
        tbody.innerHTML = list.map(t => `
            <tr>
                <td><span class="badge-cat">${escapeHtml(t.jour)}</span></td>
                <td><small>${escapeHtml(t.heure_debut)} → ${escapeHtml(t.heure_fin)}</small></td>
                <td>${escapeHtml(t.classe || '—')}</td>
                <td>${escapeHtml(t.matiere || '—')}</td>
                <td><small>${escapeHtml(t.enseignant || '—')}</small></td>
                <td>${escapeHtml(t.salle || '—')}</td>
                <td class="actions-cell">
                    <button class="icon-btn-sm danger" onclick="deleteTimetable(${t.id})" title="Supprimer"><i data-lucide="trash-2"></i></button>
                </td>
            </tr>`).join('');
        refreshIcons();
    } catch (err) { tbody.innerHTML = `<tr><td colspan="7" style="text-align:center;color:#f87171;">Erreur : ${escapeHtml(err.message)}</td></tr>`; }
}

window.deleteTimetable = async function(id) {
    if (!confirm('Supprimer ce créneau ?')) return;
    try {
        const res = await fetch(`${API.timetable}?id=${id}`, { method: 'DELETE' });
        const r = await res.json();
        if (r.success) { showToast('Supprimé.', 'warning'); renderTimetable(); }
        else showToast(r.error, 'error');
    } catch (err) { showToast('Erreur', 'error'); }
};

async function populateSlotSelects() {
    try {
        const [cls, sub, tea, roo] = await Promise.all([
            fetch(API.classes).then(r => r.json()).catch(() => []),
            fetch(API.subjects).then(r => r.json()).catch(() => []),
            fetch(API.list_teachers).then(r => r.json()).catch(() => []),
            fetch(API.rooms).then(r => r.json()).catch(() => [])
        ]);
        $('#slot-class').innerHTML = (Array.isArray(cls) ? cls : []).map(c => `<option value="${c.id}">${escapeHtml(c.nom)}</option>`).join('');
        $('#slot-subject').innerHTML = (Array.isArray(sub) ? sub : []).map(s => `<option value="${s.id}">${escapeHtml(s.nom)}</option>`).join('');
        $('#slot-teacher').innerHTML = (Array.isArray(tea) ? tea : []).map(t => `<option value="${t.profile_id}">${escapeHtml((t.prenom||'') + ' ' + (t.nom||''))}</option>`).join('');
        $('#slot-room').innerHTML = (Array.isArray(roo) ? roo : []).map(r => `<option value="${r.id}">${escapeHtml(r.nom)}</option>`).join('');
    } catch (e) { console.error(e); }
}

$('#slot-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
        jour: $('#slot-day').value,
        heure_debut: $('#slot-start').value,
        heure_fin: $('#slot-end').value,
        class_id: $('#slot-class').value,
        subject_id: $('#slot-subject').value,
        teacher_id: $('#slot-teacher').value,
        room_id: $('#slot-room').value
    };
    try {
        const res = await fetch(API.timetable, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
        const r = await res.json();
        if (!r.success) throw new Error(r.error);
        $('#slot-modal').classList.remove('active');
        renderTimetable();
        showToast('Créneau ajouté.', 'success');
    } catch (err) { showToast('Erreur : ' + err.message, 'error'); }
});

/* ============================================================
   ÉVALUATIONS
   ============================================================ */
async function renderEvaluations() {
    const tbody = $('#evaluations-body');
    tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;">Chargement...</td></tr>';
    const search = ($('#search-eval')?.value || '').toLowerCase();
    const trim = $('#filter-eval-trimester')?.value || '';
    try {
        const res = await fetch(API.evaluations);
        let list = await res.json();
        if (!Array.isArray(list)) list = [];
        if (trim) list = list.filter(e => e.trimestre === trim);
        if (search) list = list.filter(e => (e.titre || '').toLowerCase().includes(search) || (e.classe_nom || '').toLowerCase().includes(search) || (e.matiere_nom || '').toLowerCase().includes(search));
        if (list.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;color:#94a3b8;">Aucune évaluation.</td></tr>';
            return;
        }
        tbody.innerHTML = list.map(e => `
            <tr>
                <td><strong>${escapeHtml(e.titre)}</strong></td>
                <td>${escapeHtml(e.classe_nom || '—')}</td>
                <td>${escapeHtml(e.matiere_nom || '—')}</td>
                <td><small>${escapeHtml(e.enseignant_nom || '—')}</small></td>
                <td><span class="badge-cat">${escapeHtml(e.type)}</span></td>
                <td><span class="badge-cat" style="background:rgba(168,85,247,.15);color:#c084fc;">${escapeHtml(e.trimestre)}</span></td>
                <td><small>${e.date_eval ? new Date(e.date_eval).toLocaleDateString('fr-FR') : '—'}</small></td>
                <td class="actions-cell">
                    <button class="icon-btn-sm view" onclick="openGradesModal(${e.id}, '${escapeHtml(e.titre)}')" title="Saisir notes"><i data-lucide="edit-3"></i></button>
                    <button class="icon-btn-sm" onclick="editEvaluation(${e.id})" title="Modifier"><i data-lucide="pencil"></i></button>
                    <button class="icon-btn-sm danger" onclick="deleteEvaluation(${e.id})" title="Supprimer"><i data-lucide="trash-2"></i></button>
                </td>
            </tr>`).join('');
        refreshIcons();
    } catch (err) { tbody.innerHTML = `<tr><td colspan="8" style="text-align:center;color:#f87171;">Erreur : ${escapeHtml(err.message)}</td></tr>`; }
}

async function populateEvalSelects() {
    try {
        const [cls, sub, tea] = await Promise.all([
            fetch(API.classes).then(r => r.json()).catch(() => []),
            fetch(API.subjects).then(r => r.json()).catch(() => []),
            fetch(API.list_teachers).then(r => r.json()).catch(() => [])
        ]);
        $('#eval-class').innerHTML = (Array.isArray(cls) ? cls : []).map(c => `<option value="${c.id}">${escapeHtml(c.nom)}</option>`).join('');
        $('#eval-subject').innerHTML = (Array.isArray(sub) ? sub : []).map(s => `<option value="${s.id}">${escapeHtml(s.nom)}</option>`).join('');
        $('#eval-teacher').innerHTML = '<option value="">-- Aucun --</option>' + (Array.isArray(tea) ? tea : []).map(t => `<option value="${t.profile_id}">${escapeHtml((t.prenom||'') + ' ' + (t.nom||''))}</option>`).join('');
    } catch (e) { console.error(e); }
}

window.openEvaluationModal = async function() {
    $('#eval-id').value = '';
    $('#eval-modal-title').textContent = 'Nouvelle évaluation';
    $('#evaluation-form').reset();
    $('#eval-date').value = new Date().toISOString().slice(0, 10);
    await populateEvalSelects();
    $('#evaluation-modal').classList.add('active');
    refreshIcons();
};

window.editEvaluation = async function(id) {
    try {
        const res = await fetch(`${API.evaluations}?id=${id}`);
        const e = await res.json();
        if (!e || !e.id) throw new Error('Introuvable');
        await populateEvalSelects();
        $('#eval-id').value = e.id;
        $('#eval-modal-title').textContent = 'Modifier l\'évaluation';
        $('#eval-titre').value = e.titre || '';
        $('#eval-class').value = e.class_id || '';
        $('#eval-subject').value = e.subject_id || '';
        $('#eval-teacher').value = e.teacher_id || '';
        $('#eval-type').value = e.type || 'CONTINU';
        $('#eval-trimestre').value = e.trimestre || 'T1';
        $('#eval-date').value = e.date_eval ? e.date_eval.slice(0,10) : '';
        $('#eval-note-max').value = e.bareme || 20;
        $('#eval-coef').value = 1;
        $('#evaluation-modal').classList.add('active');
        refreshIcons();
    } catch (err) { showToast('Erreur : ' + err.message, 'error'); }
};

window.deleteEvaluation = async function(id) {
    if (!confirm('Supprimer cette évaluation ?')) return;
    try {
        const res = await fetch(`${API.evaluations}?id=${id}`, { method: 'DELETE' });
        const r = await res.json();
        if (r.success) { showToast('Supprimée.', 'warning'); renderEvaluations(); }
        else showToast(r.error, 'error');
    } catch (err) { showToast('Erreur', 'error'); }
};

$('#evaluation-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = $('#eval-id').value;
    const payload = {
        titre: $('#eval-titre').value.trim(),
        class_id: $('#eval-class').value,
        subject_id: $('#eval-subject').value,
        teacher_id: $('#eval-teacher').value || null,
        type: $('#eval-type').value,
        trimestre: $('#eval-trimestre').value,
        date_eval: $('#eval-date').value,
        bareme: parseFloat($('#eval-note-max').value) || 20,
        coefficient: parseFloat($('#eval-coef').value) || 1
    };
    if (id) payload.id = parseInt(id);
    try {
        const res = await fetch(API.evaluations, { method: id ? 'PUT' : 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
        const r = await res.json();
        if (!r.success) throw new Error(r.error);
        $('#evaluation-modal').classList.remove('active');
        renderEvaluations();
        showToast(id ? 'Modifiée.' : 'Évaluation créée.', 'success');
    } catch (err) { showToast('Erreur : ' + err.message, 'error'); }
});

/* ============================================================
   SAISIE DES NOTES
   ============================================================ */
window.openGradesModal = async function(evaluationId, titre) {
    $('#grades-modal-title').textContent = `Notes — ${titre}`;
    $('#grades-modal-subtitle').textContent = 'Saisissez les notes puis cliquez sur 💾 pour enregistrer chaque ligne.';
    $('#grades-list').innerHTML = '<p style="text-align:center;color:#94a3b8;padding:1rem;">Chargement...</p>';
    $('#grades-modal').classList.add('active');
    refreshIcons();

    try {
        const evalRes = await fetch(`${API.evaluations}?id=${evaluationId}`);
        const evalData = await evalRes.json();

        const gradesRes = await fetch(`${API.grades}?evaluation_id=${evaluationId}`);
        const existing = await gradesRes.json();
        const existingMap = {};
        if (Array.isArray(existing)) existing.forEach(g => { existingMap[g.student_id] = g; });

        const studentsRes = await fetch(API.list_students);
        const allStudents = await studentsRes.json();
        const students = (Array.isArray(allStudents) ? allStudents : []).filter(s => s.class_id == evalData.class_id);

        if (students.length === 0) {
            $('#grades-list').innerHTML = '<p style="text-align:center;color:#94a3b8;padding:1rem;">Aucun élève dans cette classe.</p>';
            return;
        }

        $('#grades-list').innerHTML = students.map(s => {
            const g = existingMap[s.profile_id];
            return `
                <div class="grade-row" data-student-id="${s.profile_id}">
                    <div class="grade-name">${escapeHtml((s.prenom||'') + ' ' + (s.nom||''))}</div>
                    <div class="grade-input"><input type="number" class="grade-note" value="${g && g.note !== null ? g.note : ''}" min="0" max="${evalData.bareme || 20}" step="0.5" placeholder="/${evalData.bareme || 20}"></div>
                    <div class="grade-comment"><input type="text" class="grade-comment-field" value="${escapeHtml(g?.commentaire || '')}" placeholder="Commentaire..."></div>
                    <button class="icon-btn-sm" onclick="saveGrade(${evaluationId}, ${s.profile_id}, this)" title="Enregistrer"><i data-lucide="save"></i></button>
                </div>`;
        }).join('');
        refreshIcons();
    } catch (err) {
        $('#grades-list').innerHTML = `<p style="color:#f87171;padding:1rem;">Erreur : ${escapeHtml(err.message)}</p>`;
    }
};

window.saveGrade = async function(evaluationId, studentId, btn) {
    const row = btn.closest('.grade-row');
    const note = row.querySelector('.grade-note').value;
    const commentaire = row.querySelector('.grade-comment-field').value;
    if (note === '' || note === null) { showToast('Note vide', 'warning'); return; }
    try {
        const res = await fetch(API.grades, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ evaluation_id: evaluationId, student_id: studentId, note: parseFloat(note), commentaire }) });
        const r = await res.json();
        if (!r.success) throw new Error(r.error);
        showToast('Note enregistrée.', 'success');
    } catch (err) { showToast('Erreur : ' + err.message, 'error'); }
};

/* ============================================================
   CALENDRIER
   ============================================================ */
let calendarDate = new Date();

window.changeMonth = function(delta) {
    calendarDate.setMonth(calendarDate.getMonth() + delta);
    renderCalendar();
};

async function renderCalendar() {
    const grid = $('#calendar-grid');
    const eventsBox = $('#calendar-events');
    const title = $('#calendar-month-title');
    const monthNames = ['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
    const year = calendarDate.getFullYear();
    const month = calendarDate.getMonth();
    title.textContent = `${monthNames[month]} ${year}`;

    grid.innerHTML = '';
    const days = ['Lun','Mar','Mer','Jeu','Ven','Sam','Dim'];
    days.forEach(d => { const h = document.createElement('div'); h.className = 'calendar-head'; h.textContent = d; grid.appendChild(h); });

    const firstDay = new Date(year, month, 1);
    const lastDay = new Date(year, month + 1, 0);
    const startWeekday = (firstDay.getDay() + 6) % 7;
    const totalDays = lastDay.getDate();
    const today = new Date();

    let events = [];
    try {
        const res = await fetch(API.evaluations);
        const all = await res.json();
        if (Array.isArray(all)) {
            events = all.filter(e => {
                if (!e.date_eval) return false;
                const d = new Date(e.date_eval);
                return d.getFullYear() === year && d.getMonth() === month;
            });
        }
    } catch (e) { console.warn(e); }

    const eventsByDay = {};
    events.forEach(e => {
        const day = new Date(e.date_eval).getDate();
        if (!eventsByDay[day]) eventsByDay[day] = [];
        eventsByDay[day].push(e);
    });

    for (let i = 0; i < startWeekday; i++) {
        const c = document.createElement('div');
        c.className = 'calendar-cell empty';
        grid.appendChild(c);
    }

    for (let d = 1; d <= totalDays; d++) {
        const c = document.createElement('div');
        c.className = 'calendar-cell';
        if (d === today.getDate() && month === today.getMonth() && year === today.getFullYear()) c.classList.add('today');
        if (eventsByDay[d]) c.classList.add('has-event');
        let html = `<span class="day-num">${d}</span>`;
        if (eventsByDay[d]) {
            eventsByDay[d].slice(0,2).forEach(e => {
                html += `<span class="event-dot" title="${escapeHtml(e.titre)}">${escapeHtml(e.titre)}</span>`;
            });
            if (eventsByDay[d].length > 2) html += `<span class="event-dot" style="background:rgba(99,102,241,.15);color:#a5b4fc;">+${eventsByDay[d].length - 2}</span>`;
        }
        c.innerHTML = html;
        grid.appendChild(c);
    }

    if (events.length === 0) {
        eventsBox.innerHTML = '<p style="color:#94a3b8;">Aucun événement ce mois-ci.</p>';
    } else {
        eventsBox.innerHTML = events.map(e => `
            <div style="display:flex; align-items:center; gap:.75rem; padding:.65rem 0; border-bottom:1px solid rgba(255,255,255,.06);">
                <div style="min-width:60px; text-align:center; padding:.4rem; background:rgba(168,85,247,.15); border-radius:8px;">
                    <div style="font-size:1.1rem; font-weight:700; color:#c084fc;">${new Date(e.date_eval).getDate()}</div>
                    <div style="font-size:.65rem; color:#94a3b8; text-transform:uppercase;">${monthNames[new Date(e.date_eval).getMonth()].slice(0,3)}</div>
                </div>
                <div style="flex:1;">
                    <div style="font-weight:600;">${escapeHtml(e.titre)}</div>
                    <div style="font-size:.8rem; color:#94a3b8;">${escapeHtml(e.classe_nom || '')} · ${escapeHtml(e.matiere_nom || '')} · ${escapeHtml(e.type || '')}</div>
                </div>
                <span class="badge-cat">${escapeHtml(e.trimestre)}</span>
            </div>
        `).join('');
    }
}

/* ============================================================
   BULLETINS
   ============================================================ */
async function renderReportCards() {
    const tbody = $('#report-cards-body');
    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;">Chargement...</td></tr>';
    const search = ($('#search-rc')?.value || '').toLowerCase();
    const trim = $('#filter-rc-trimester')?.value || '';
    try {
        const res = await fetch(API.report_cards);
        let list = await res.json();
        if (!Array.isArray(list)) list = [];
        if (trim) list = list.filter(r => r.trimestre === trim);
        if (search) list = list.filter(r => (r.eleve_nom || '').toLowerCase().includes(search) || (r.matricule || '').toLowerCase().includes(search));
        if (list.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:#94a3b8;">Aucun bulletin.</td></tr>';
            return;
        }
        tbody.innerHTML = list.map(r => {
            const cls = moyClass(r.moyenne_generale);
            const parts = (r.eleve_nom || '').split(' ');
            const nom = parts.pop() || '';
            const prenom = parts.join(' ');
            return `<tr>
                <td>${profileCell(prenom, nom, null)}</td>
                <td><small>${escapeHtml(r.matricule || '—')}</small></td>
                <td>${escapeHtml(r.classe_nom || '—')}</td>
                <td><span class="badge-cat" style="background:rgba(168,85,247,.15);color:#c084fc;">${escapeHtml(r.trimestre)}</span></td>
                <td><span class="moy-badge ${cls}">${r.moyenne_generale !== null ? parseFloat(r.moyenne_generale).toFixed(2) + '/20' : '—'}</span></td>
                <td><small>${r.date_generation ? new Date(r.date_generation).toLocaleDateString('fr-FR') : '—'}</small></td>
                <td class="actions-cell">
                    <button class="icon-btn-sm view" onclick="viewReportCard(${r.id})" title="Voir bulletin"><i data-lucide="eye"></i></button>
                    <button class="icon-btn-sm danger" onclick="deleteReportCard(${r.id})" title="Supprimer"><i data-lucide="trash-2"></i></button>
                </td>
            </tr>`;
        }).join('');
        refreshIcons();
    } catch (err) { tbody.innerHTML = `<tr><td colspan="7" style="text-align:center;color:#f87171;">Erreur : ${escapeHtml(err.message)}</td></tr>`; }
}

window.openReportCardModal = async function() {
    $('#report-card-form').reset();
    $('#rc-modal-title').textContent = 'Générer un bulletin';
    let students = [];
    try { const r = await fetch(API.list_students); if (r.ok) { const j = await r.json(); if (Array.isArray(j)) students = j; } } catch (e) {}
    $('#rc-student').innerHTML = students.map(s => `<option value="${s.profile_id}">${escapeHtml((s.prenom||'') + ' ' + (s.nom||''))} (${escapeHtml(s.classe_nom || 'Sans classe')})</option>`).join('');
    $('#report-card-modal').classList.add('active');
    refreshIcons();
};

$('#report-card-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
        student_id: parseInt($('#rc-student').value),
        trimestre: $('#rc-trimestre').value,
        commentaire_general: $('#rc-commentaire').value.trim() || null
    };
    try {
        const res = await fetch(API.report_cards, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
        const r = await res.json();
        if (!r.success) throw new Error(r.error);
        $('#report-card-modal').classList.remove('active');
        renderReportCards();
        showToast('Bulletin généré.', 'success');
    } catch (err) { showToast('Erreur : ' + err.message, 'error'); }
});

window.viewReportCard = async function(id) {
    $('#rc-detail-content').innerHTML = '<p style="text-align:center;color:#94a3b8;padding:1rem;">Chargement...</p>';
    $('#rc-detail-modal').classList.add('active');
    refreshIcons();
    try {
        const res = await fetch(`${API.report_cards}?id=${id}`);
        const r = await res.json();
        if (!r || !r.id) throw new Error('Introuvable');
        $('#rc-detail-content').innerHTML = `
            <div class="profile-header">
                <div class="avatar-lg ${avatarColor(r.eleve_nom || '')}">${initials(r.eleve_nom || '?', '')}</div>
                <div>
                    <h2>${escapeHtml(r.eleve_nom || 'Bulletin')}</h2>
                    <p>${escapeHtml(r.classe_nom || '—')} · ${escapeHtml(r.trimestre || '—')} · ${escapeHtml(r.matricule || '')}</p>
                </div>
            </div>
            <div class="detail-grid">
                <div class="detail-item"><label>Moyenne</label><span>${r.moyenne_generale !== null ? parseFloat(r.moyenne_generale).toFixed(2) + '/20' : '—'}</span></div>
                <div class="detail-item"><label>Date</label><span>${r.date_generation ? new Date(r.date_generation).toLocaleDateString('fr-FR') : '—'}</span></div>
                <div class="detail-item" style="grid-column:1/-1;"><label>Commentaire</label><span>${escapeHtml(r.commentaire_general || '—')}</span></div>
            </div>
            <div class="form-actions" style="margin-top:1.5rem;">
                <button class="btn btn-outline" onclick="document.getElementById('rc-detail-modal').classList.remove('active')">Fermer</button>
            </div>`;
        refreshIcons();
    } catch (err) {
        $('#rc-detail-content').innerHTML = `<p style="color:#f87171;">Erreur : ${escapeHtml(err.message)}</p>`;
    }
};

window.deleteReportCard = async function(id) {
    if (!confirm('Supprimer ce bulletin ?')) return;
    try {
        const res = await fetch(`${API.report_cards}?id=${id}`, { method: 'DELETE' });
        const r = await res.json();
        if (r.success) { showToast('Bulletin supprimé.', 'warning'); renderReportCards(); }
        else showToast(r.error, 'error');
    } catch (err) { showToast('Erreur', 'error'); }
};

/* ============================================================
   ANNONCES
   ============================================================ */
function renderAnnouncements() {
    const list = $('#announcements-list');
    if (!list) return;
    if (!MOCK.announcements.length) {
        list.innerHTML = '<p style="color:#94a3b8;padding:1rem;">Aucune annonce.</p>';
        return;
    }
    const typeColors = { INFORMATION:'#3b82f6', URGENT:'#ef4444', EVENEMENT:'#a855f7' };
    const typeIcons  = { INFORMATION:'info', URGENT:'alert-triangle', EVENEMENT:'party-popper' };
    list.innerHTML = MOCK.announcements.map(a => `
        <div class="announcement-card" style="border-left:4px solid ${typeColors[a.type] || '#6366f1'};">
            <div class="announcement-header">
                <span class="badge-cat" style="background:${typeColors[a.type]}22;color:${typeColors[a.type]};">
                    <i data-lucide="${typeIcons[a.type] || 'info'}" style="width:12px;height:12px;"></i>
                    ${escapeHtml(a.type)}
                </span>
                <small>${escapeHtml(a.created_at || '')}</small>
            </div>
            <h3>${escapeHtml(a.title)}</h3>
            <p>${escapeHtml(a.content)}</p>
            <div class="announcement-footer">
                <span class="badge-cat">Audience : ${escapeHtml(a.audience)}</span>
            </div>
        </div>`).join('');
    refreshIcons();
}

document.getElementById('btn-add-announcement')?.addEventListener('click', () => {
    document.getElementById('announcement-modal').classList.add('active');
    refreshIcons();
});

document.getElementById('close-announcement-modal')?.addEventListener('click', () => {
    document.getElementById('announcement-modal').classList.remove('active');
});

document.getElementById('announcement-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
        title: $('#ann-title').value.trim(),
        content: $('#ann-content').value.trim(),
        type: $('#ann-type').value,
        audience: $('#ann-audience').value
    };
    try {
        const res = await fetch(API.announcements, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
        const r = await res.json();
        if (!r.success) throw new Error(r.error);
        $('#announcement-modal').classList.remove('active');
        document.getElementById('announcement-form').reset();
        renderAnnouncements();
        showToast('Annonce publiée.', 'success');
    } catch (err) { showToast('Erreur : ' + err.message, 'error'); }
});

/* ============================================================
   MESSAGERIE
   ============================================================ */
let currentChat = null;

function renderInbox() {
    const inbox = $('#inbox-list');
    if (!inbox) return;
    if (!MOCK.messages.length) {
        inbox.innerHTML = '<p style="padding:1rem;color:#94a3b8;">Aucun message.</p>';
        return;
    }
    inbox.innerHTML = MOCK.messages.map(m => `
        <div class="inbox-item" onclick="openChat(${m.id})" style="cursor:pointer; padding:.75rem 1rem; border-bottom:1px solid rgba(255,255,255,.06);">
            <div style="display:flex; align-items:center; gap:.75rem;">
                <div class="avatar-sm ${avatarColor(m.contact)}">${initials(m.contact, '')}</div>
                <div style="flex:1;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <strong>${escapeHtml(m.contact)}</strong>
                        ${m.unread > 0 ? `<span class="badge-count">${m.unread}</span>` : ''}
                    </div>
                    <small style="color:#94a3b8;">${escapeHtml(m.lastMessage)}</small>
                </div>
            </div>
        </div>`).join('');
    refreshIcons();
}

window.openChat = function(id) {
    const m = MOCK.messages.find(x => x.id === id);
    if (!m) return;
    currentChat = m;
    $('#chat-name').textContent = m.contact;
    $('#chat-messages').innerHTML = `<p style="color:#94a3b8;padding:1rem;">Aucun message dans cette conversation (démo).</p>`;
    if (m.unread > 0) { m.unread = 0; renderInbox(); }
};

document.getElementById('btn-send-msg')?.addEventListener('click', () => {
    const input = document.getElementById('chat-input-field');
    if (!input.value.trim() || !currentChat) return;
    const msgs = document.getElementById('chat-messages');
    msgs.innerHTML += `<div style="text-align:right; margin:.5rem 1rem;"><span style="background:#6366f1; color:#fff; padding:.5rem .75rem; border-radius:12px; display:inline-block; max-width:70%;">${escapeHtml(input.value)}</span></div>`;
    currentChat.lastMessage = input.value;
    input.value = '';
    renderInbox();
});

/* ============================================================
   RÉCLAMATIONS
   ============================================================ */
function renderReclamations() {
    const tbody = $('#reclamations-body');
    if (!tbody) return;
    if (!MOCK.reclamations.length) {
        tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;color:#94a3b8;">Aucune réclamation.</td></tr>';
        return;
    }
    tbody.innerHTML = MOCK.reclamations.map(r => `
        <tr>
            <td><small>${escapeHtml(r.date || '—')}</small></td>
            <td>${escapeHtml(r.user || '—')}</td>
            <td>${escapeHtml(r.sujet || '—')}</td>
            <td>${statusBadge(r.statut)}</td>
            <td class="actions-cell">
                <button class="icon-btn-sm" onclick="markReclamationDone(${r.id})" title="Marquer comme résolue"><i data-lucide="check"></i></button>
            </td>
        </tr>`).join('');
    refreshIcons();
}

window.markReclamationDone = async function(id) {
    try {
        const res = await fetch(API.reclamations, { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id, statut: 'RESOLUE' }) });
        const r = await res.json();
        if (r.success) { renderReclamations(); showToast('Marquée résolue.', 'success'); }
        else showToast(r.error, 'error');
    } catch (err) { showToast('Erreur', 'error'); }
};

/* ============================================================
   INIT
   ============================================================ */
activateView('dashboard');
refreshIcons();
</script>
</body>
</html>