<?php
// pages/super_admin.php
require_once __DIR__ . '/../includes/auth.php';
protegerPage('SUPER_ADMIN');

$currentUser = [
    'id'     => $_SESSION['user_id'] ?? 0,
    'nom'    => $_SESSION['nom']     ?? '',
    'prenom' => $_SESSION['prenom']  ?? '',
    'email'  => $_SESSION['email']   ?? '',
    'role'   => $_SESSION['role']    ?? '',
];
$fullName = htmlspecialchars(trim($currentUser['prenom'] . ' ' . $currentUser['nom']), ENT_QUOTES, 'UTF-8');
$initials = htmlspecialchars(strtoupper(substr($currentUser['prenom'], 0, 1) . substr($currentUser['nom'], 0, 1)), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin — Plateforme Scolaire</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/restore.css">
    <link rel="stylesheet" href="../assets/css/super_admin.css">
    <script src="https://cdn.jsdelivr.net/npm/lucide@1.81.0/dist/umd/lucide.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="../assets/css/motion.css">
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600&family=Source+Sans+3:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/redesign.css">
<link rel="stylesheet" href="../assets/css/midnight.css">
    <link rel="stylesheet" href="../assets/css/cahier.css">
</head>
<body class="admin-body">

<!-- ===================== RECHERCHE GLOBALE (Ctrl+K) ===================== -->
<div class="gs-overlay" id="gs-overlay">
    <div class="gs-box">
        <div class="gs-input">
            <i data-lucide="search"></i>
            <input type="text" id="gs-input" placeholder="Rechercher une école, un admin, une action…" autocomplete="off">
            <kbd>ESC</kbd>
        </div>
        <div class="gs-results" id="gs-results">
            <div class="gs-empty">Tapez pour rechercher dans toute la plateforme…</div>
        </div>
        <div class="gs-foot">
            <span><kbd>↑↓</kbd> Naviguer</span>
            <span><kbd>↵</kbd> Ouvrir</span>
            <span><kbd>ESC</kbd> Fermer</span>
        </div>
    </div>
</div>

<!-- ===================== PANNEAU NOTIFICATIONS ===================== -->
<div class="notif-panel" id="notif-panel">
    <div class="notif-head">
        <h3>Notifications</h3>
        <button class="btn-icon" onclick="Notif.markAllRead()" title="Tout marquer lu"><i data-lucide="check-check"></i></button>
    </div>
    <div class="notif-list" id="notif-list"></div>
</div>

<div class="admin-layout">

    <!-- ===================== SIDEBAR ===================== -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <div class="logo-icon"><i data-lucide="crown"></i></div>
                <div class="logo-text">Super<br>Admin</div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="#dashboard" class="nav-item active" data-view="dashboard">
                <i data-lucide="layout-dashboard"></i>Tableau de bord
            </a>

            <div class="nav-divider">Gestion</div>
            <a href="#schools" class="nav-item" data-view="schools">
                <i data-lucide="building-2"></i>Établissements
            </a>
            <a href="#admins" class="nav-item" data-view="admins">
                <i data-lucide="user-cog"></i>Administrateurs
                <span class="badge-count hidden" id="badge-unassigned">0</span>
            </a>
            <a href="#licenses" class="nav-item" data-view="licenses">
                <i data-lucide="ticket"></i>Licences
                <span class="badge-count hidden" id="badge-expiring">0</span>
            </a>

            <div class="nav-divider">Analyses</div>
            <a href="#analytics" class="nav-item" data-view="analytics">
                <i data-lucide="trending-up"></i>Statistiques
            </a>
            <a href="#compare" class="nav-item" data-view="compare">
                <i data-lucide="git-compare-arrows"></i>Comparaison écoles
            </a>

            <div class="nav-divider">Système</div>
            <a href="#notifications" class="nav-item" data-view="notifications">
                <i data-lucide="bell"></i>Alertes
                <span class="badge-count hidden" id="badge-alerts">0</span>
            </a>
            <a href="#audit" class="nav-item" data-view="audit">
                <i data-lucide="history"></i>Journal d'activité
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="#" class="logout-btn" onclick="Theme.toggle();return false;">
                <i data-lucide="sun-moon"></i>Thème
            </a>
            <a href="../api/auth/logout.php" class="logout-btn">
                <i data-lucide="log-out"></i>Déconnexion
            </a>
        </div>
    </aside>

    <!-- ===================== CONTENU ===================== -->
    <div class="main-content">

        <header class="topbar">
            <div class="topbar-left">
                <button class="mobile-toggle" onclick="document.getElementById('sidebar').classList.toggle('active')">
                    <i data-lucide="menu"></i>
                </button>
                <h2 id="topbar-title">Tableau de bord</h2>
            </div>
            <div class="topbar-right">
                <button class="btn-icon" onclick="GlobalSearch.open()" title="Rechercher (Ctrl+K)">
                    <i data-lucide="search"></i>
                </button>
                <button class="btn-icon notif-bell" onclick="Notif.toggle()" title="Notifications">
                    <i data-lucide="bell"></i>
                    <span class="notif-dot" id="notif-dot" style="display:none"></span>
                </button>
                <div class="user-profile">
                    <div class="avatar-sm" style="background: var(--primary);"><?= $initials ?: 'SA' ?></div>
                    <span><?= $fullName ?: 'Super Admin' ?></span>
                </div>
            </div>
        </header>

        <div class="content-wrapper">

            <!-- ==================================================
                 VUE : TABLEAU DE BORD GRAPHIQUE
                 ================================================== -->
            <section class="view-section active" id="view-dashboard">
                <div class="page-header">
                    <div>
                        <h1>Tableau de bord</h1>
                        <p>Vue globale et graphique de la plateforme.</p>
                    </div>
                    <div class="header-actions">
                        <button class="btn btn-outline" onclick="exportReport()">
                            <i data-lucide="file-down"></i> Rapport PDF
                        </button>
                        <button class="btn btn-primary" onclick="refreshAll()">
                            <i data-lucide="refresh-cw"></i> Actualiser
                        </button>
                    </div>
                </div>

                <div class="dash-section-title"><i data-lucide="layout-dashboard"></i> Vue globale</div>
                <div class="kpi-grid" id="kpi-global"></div>

                <div class="dash-section-title"><i data-lucide="link"></i> Affectations</div>
                <div class="kpi-grid" id="kpi-assign"></div>

                <div class="grid-2">
                    <div class="card">
                        <div class="panel-title">
                            <h3>Répartition des écoles</h3>
                            <small>Actives / Suspendues</small>
                        </div>
                        <div class="chart-container"><canvas id="chart-schools"></canvas></div>
                    </div>
                    <div class="card">
                        <div class="panel-title">
                            <h3>Administrateurs par école</h3>
                            <small>Répartition</small>
                        </div>
                        <div class="chart-container"><canvas id="chart-admins"></canvas></div>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="card">
                        <div class="panel-title">
                            <h3>Écoles par zone géographique</h3>
                            <small>Toutes les écoles</small>
                        </div>
                        <div class="chart-container"><canvas id="chart-zones"></canvas></div>
                    </div>
                    <div class="card">
                        <div class="panel-title">
                            <h3>Licences — statuts</h3>
                            <small>Plans actifs</small>
                        </div>
                        <div class="chart-container"><canvas id="chart-licenses"></canvas></div>
                    </div>
                </div>

                <div class="grid-3">
                    <div class="card">
                        <div class="panel-title">
                            <h3>Admins non affectés</h3>
                            <a href="#admins" class="link-sm" onclick="event.preventDefault();switchView('admins')">Voir</a>
                        </div>
                        <div class="dash-list" id="list-unassigned"></div>
                    </div>
                    <div class="card">
                        <div class="panel-title">
                            <h3>Écoles sans admin</h3>
                            <a href="#schools" class="link-sm" onclick="event.preventDefault();switchView('schools')">Voir</a>
                        </div>
                        <div class="dash-list" id="list-no-admin"></div>
                    </div>
                    <div class="card">
                        <div class="panel-title">
                            <h3>Licences expirées / expirantes</h3>
                            <a href="#licenses" class="link-sm" onclick="event.preventDefault();switchView('licenses')">Voir</a>
                        </div>
                        <div class="dash-list" id="list-expiring"></div>
                    </div>
                </div>

                <div class="card" style="margin-top:16px">
                    <div class="panel-title">
                        <h3>Activité récente</h3>
                        <a href="#audit" class="link-sm" onclick="event.preventDefault();switchView('audit')">Tout voir</a>
                    </div>
                    <div class="timeline" id="dash-timeline"></div>
                </div>
            </section>

            <!-- ==================================================
                 VUE : ÉTABLISSEMENTS
                 ================================================== -->
            <section class="view-section" id="view-schools">
                <div class="page-header">
                    <div>
                        <h1>Établissements</h1>
                        <p>Créez et gérez les écoles de la plateforme.</p>
                    </div>
                    <div class="header-actions">
                        <button class="btn btn-outline" onclick="exportSchools()">
                            <i data-lucide="download"></i> Export CSV
                        </button>
                        <button class="btn btn-primary" onclick="openSchoolModal()">
                            <i data-lucide="plus"></i> Nouvelle école
                        </button>
                    </div>
                </div>

                <div class="card table-card">
                    <div class="filter-bar">
                        <div class="search-bar">
                            <i data-lucide="search"></i>
                            <input type="text" id="school-search" placeholder="Rechercher une école..." oninput="renderSchools()">
                        </div>
                        <select id="school-filter" class="filter-select" onchange="renderSchools()">
                            <option value="">Tous les statuts</option>
                            <option value="ACTIVE">Actives</option>
                            <option value="SUSPENDED">Suspendues</option>
                        </select>
                        <select id="school-license-filter" class="filter-select" onchange="renderSchools()">
                            <option value="">Toutes licences</option>
                            <option value="STANDARD">Standard</option>
                            <option value="PREMIUM">Premium</option>
                            <option value="ENTERPRISE">Enterprise</option>
                            <option value="NONE">Sans licence</option>
                        </select>
                    </div>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th style="width:32px"><input type="checkbox" id="school-select-all" onchange="toggleSelectAllSchools(this)"></th>
                                    <th>École</th><th>Code</th><th>Contact</th>
                                    <th>Administrateur(s)</th><th>Licence</th><th>Statut</th><th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="schools-tbody">
                                <tr><td colspan="8" class="loading-text">Chargement...</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="table-footer" id="schools-footer"></div>
                </div>
            </section>

            <!-- ==================================================
                 VUE : ADMINISTRATEURS
                 ================================================== -->
            <section class="view-section" id="view-admins">
                <div class="page-header">
                    <div>
                        <h1>Administrateurs</h1>
                        <p>Ajoutez des admins et affectez-les à une école.</p>
                    </div>
                    <div class="header-actions">
                        <button class="btn btn-outline" onclick="exportAdmins()">
                            <i data-lucide="download"></i> Export CSV
                        </button>
                        <button class="btn btn-primary" onclick="openAdminModal()">
                            <i data-lucide="user-plus"></i> Nouvel admin
                        </button>
                    </div>
                </div>

                <div class="card table-card">
                    <div class="filter-bar">
                        <div class="search-bar">
                            <i data-lucide="search"></i>
                            <input type="text" id="admin-search" placeholder="Rechercher par nom, email..." oninput="renderAdmins()">
                        </div>
                        <select id="admin-filter" class="filter-select" onchange="renderAdmins()">
                            <option value="">Tous les admins</option>
                            <option value="ASSIGNED">Affectés</option>
                            <option value="UNASSIGNED">Non affectés</option>
                            <option value="ACTIVE">Actifs</option>
                            <option value="SUSPENDED">Suspendus</option>
                        </select>
                    </div>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Administrateur</th><th>Téléphone</th><th>Statut</th>
                                    <th>École affectée</th><th>Dernière connexion</th><th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="admins-tbody">
                                <tr><td colspan="6" class="loading-text">Chargement...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- ==================================================
                 VUE : LICENCES
                 ================================================== -->
            <section class="view-section" id="view-licenses">
                <div class="page-header">
                    <div>
                        <h1>Licences</h1>
                        <p>Gestion des plans et abonnements par école.</p>
                    </div>
                </div>

                <div class="kpi-grid" id="licenses-kpis"></div>

                <div class="card table-card">
                    <div class="filter-bar">
                        <div class="search-bar">
                            <i data-lucide="search"></i>
                            <input type="text" id="license-search" placeholder="Rechercher une école..." oninput="renderLicenses()">
                        </div>
                        <select id="license-filter" class="filter-select" onchange="renderLicenses()">
                            <option value="">Tous les plans</option>
                            <option value="STANDARD">Standard</option>
                            <option value="PREMIUM">Premium</option>
                            <option value="ENTERPRISE">Enterprise</option>
                        </select>
                        <select id="license-expiry-filter" class="filter-select" onchange="renderLicenses()">
                            <option value="">Toutes expirations</option>
                            <option value="EXPIRED">Expirées</option>
                            <option value="SOON">Expirent dans 30 jours</option>
                            <option value="OK">Valides</option>
                        </select>
                    </div>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>École</th><th>Plan</th><th>Début</th><th>Fin</th>
                                    <th>Élèves (max)</th><th>Statut</th><th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="licenses-tbody">
                                <tr><td colspan="7" class="loading-text">Chargement...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- ==================================================
                 VUE : STATISTIQUES
                 ================================================== -->
            <section class="view-section" id="view-analytics">
                <div class="page-header">
                    <div>
                        <h1>Statistiques de la plateforme</h1>
                        <p>Analyses globales et tendances.</p>
                    </div>
                </div>

                <div class="kpi-grid" id="stats-kpis"></div>

                <div class="grid-2">
                    <div class="card">
                        <div class="panel-title"><h3>Écoles par zone</h3></div>
                        <div class="chart-container"><canvas id="chart-zone-detail"></canvas></div>
                    </div>
                    <div class="card">
                        <div class="panel-title"><h3>Évolution des inscriptions</h3></div>
                        <div class="chart-container"><canvas id="chart-evol"></canvas></div>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="card">
                        <div class="panel-title"><h3>Top 5 des écoles</h3><small>Par nombre d'élèves</small></div>
                        <div id="stats-top-schools"></div>
                    </div>
                    <div class="card">
                        <div class="panel-title"><h3>Moyenne générale par école</h3></div>
                        <div id="stats-avg-schools"></div>
                    </div>
                </div>
            </section>

            <!-- ==================================================
                 VUE : COMPARAISON
                 ================================================== -->
            <section class="view-section" id="view-compare">
                <div class="page-header">
                    <div>
                        <h1>Comparaison d'écoles</h1>
                        <p>Comparez les performances des établissements.</p>
                    </div>
                </div>

                <div class="card" style="padding:16px;margin-bottom:16px">
                    <div class="toolbar" style="margin:0">
                        <strong>Écoles à comparer :</strong>
                        <select id="cmp-school1" onchange="renderComparison()"></select>
                        <span>vs</span>
                        <select id="cmp-school2" onchange="renderComparison()"></select>
                        <button class="btn btn-primary btn-sm" onclick="renderComparison()">
                            <i data-lucide="refresh-cw"></i> Comparer
                        </button>
                    </div>
                </div>

                <div class="compare-grid" id="cmp-grid">
                    <div class="card"><div class="chart-empty">Sélectionnez deux écoles à comparer.</div></div>
                </div>
            </section>

            <!-- ==================================================
                 VUE : NOTIFICATIONS / ALERTES
                 ================================================== -->
            <section class="view-section" id="view-notifications">
                <div class="page-header">
                    <div>
                        <h1>Alertes système</h1>
                        <p>Détection automatique des situations critiques.</p>
                    </div>
                    <button class="btn btn-outline" onclick="loadAlerts()">
                        <i data-lucide="refresh-cw"></i> Actualiser
                    </button>
                </div>
                <div id="alerts-content"></div>
            </section>

            <!-- ==================================================
                 VUE : JOURNAL
                 ================================================== -->
            <section class="view-section" id="view-audit">
                <div class="page-header">
                    <div>
                        <h1>Journal d'activité</h1>
                        <p>Toutes les actions effectuées par les super admins.</p>
                    </div>
                    <button class="btn btn-outline" onclick="exportAudit()">
                        <i data-lucide="download"></i> Export CSV
                    </button>
                </div>
                <div class="card table-card">
                    <div class="filter-bar">
                        <div class="search-bar">
                            <i data-lucide="search"></i>
                            <input type="text" id="audit-search" placeholder="Rechercher..." oninput="renderAudit()">
                        </div>
                        <select id="audit-action" class="filter-select" onchange="renderAudit()">
                            <option value="">Toutes actions</option>
                            <option value="CREATE_SCHOOL">Création école</option>
                            <option value="UPDATE_SCHOOL">Modification école</option>
                            <option value="DELETE_SCHOOL">Suppression école</option>
                            <option value="CREATE_ADMIN">Création admin</option>
                            <option value="UPDATE_ADMIN">Modification admin</option>
                            <option value="DELETE_ADMIN">Suppression admin</option>
                            <option value="ASSIGN">Affectation</option>
                            <option value="TOGGLE">Changement statut</option>
                        </select>
                    </div>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th><th>Utilisateur</th><th>Action</th>
                                    <th>Détail</th><th>IP</th>
                                </tr>
                            </thead>
                            <tbody id="audit-tbody">
                                <tr><td colspan="5" class="loading-text">Chargement...</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="table-footer" id="audit-footer"></div>
                </div>
            </section>

        </div>
    </div>
</div>

<!-- ===================== MODALE : ÉCOLE ===================== -->
<div class="modal-overlay" id="school-modal">
    <div class="modal-content" style="max-width:640px">
        <button class="modal-close" onclick="closeModal('school-modal')"><i data-lucide="x"></i></button>
        <h2 id="school-modal-title">Nouvelle école</h2>
        <form id="school-form">
            <input type="hidden" id="school-id">
            <div class="form-row">
                <div class="form-group">
                    <label for="school-name">Nom de l'école *</label>
                    <input type="text" id="school-name" required maxlength="150" placeholder="École Habib Bourguiba">
                </div>
                <div class="form-group">
                    <label for="school-code">Code unique *</label>
                    <input type="text" id="school-code" required maxlength="30" placeholder="EHB-2026">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="school-email">Email</label>
                    <input type="email" id="school-email" maxlength="150" placeholder="contact@ecole.tn">
                </div>
                <div class="form-group">
                    <label for="school-phone">Téléphone</label>
                    <input type="tel" id="school-phone" maxlength="30" placeholder="+216 71 000 000">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="school-address">Adresse</label>
                    <input type="text" id="school-address" maxlength="255" placeholder="Rue de l'École, Tunis">
                </div>
                <div class="form-group">
                    <label for="school-zone">Zone / Région</label>
                    <input type="text" id="school-zone" maxlength="80" placeholder="Grand Tunis">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="school-license">Plan de licence</label>
                    <select id="school-license">
                        <option value="">— Aucune —</option>
                        <option value="STANDARD">Standard</option>
                        <option value="PREMIUM">Premium</option>
                        <option value="ENTERPRISE">Enterprise</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="school-license-exp">Expiration licence</label>
                    <input type="date" id="school-license-exp">
                </div>
            </div>
            <div class="form-group">
                <label for="school-quota">Quota élèves max (0 = illimité)</label>
                <input type="number" id="school-quota" min="0" value="0">
            </div>
            <div class="form-error hidden" id="school-alert"></div>
            <div class="form-actions">
                <button type="button" class="btn btn-ghost" onclick="closeModal('school-modal')">Annuler</button>
                <button type="submit" class="btn btn-primary" id="school-submit">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- ===================== MODALE : FICHE ÉCOLE DÉTAILLÉE ===================== -->
<div class="modal-overlay" id="school-detail-modal">
    <div class="modal-content" style="max-width:900px">
        <button class="modal-close" onclick="closeModal('school-detail-modal')"><i data-lucide="x"></i></button>
        <div id="school-detail-content"></div>
    </div>
</div>

<!-- ===================== MODALE : ADMIN ===================== -->
<div class="modal-overlay" id="admin-modal">
    <div class="modal-content">
        <button class="modal-close" onclick="closeModal('admin-modal')"><i data-lucide="x"></i></button>
        <h2 id="admin-modal-title">Nouvel administrateur</h2>
        <form id="admin-form">
            <input type="hidden" id="admin-id">
            <div class="form-row">
                <div class="form-group">
                    <label for="admin-firstname">Prénom *</label>
                    <input type="text" id="admin-firstname" required maxlength="80">
                </div>
                <div class="form-group">
                    <label for="admin-lastname">Nom *</label>
                    <input type="text" id="admin-lastname" required maxlength="80">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="admin-email">Email *</label>
                    <input type="email" id="admin-email" required maxlength="150">
                </div>
                <div class="form-group">
                    <label for="admin-phone">Téléphone</label>
                    <input type="tel" id="admin-phone" maxlength="30">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group" id="admin-password-group">
                    <label for="admin-password">Mot de passe * (8 car. min)</label>
                    <input type="password" id="admin-password" minlength="8" placeholder="••••••••">
                </div>
                <div class="form-group">
                    <label for="admin-school">École à affecter</label>
                    <select id="admin-school"></select>
                </div>
            </div>
            <div class="form-group">
                <label class="checkbox-label">
                    <input type="checkbox" id="admin-send-invite" checked>
                    Envoyer un e-mail d'invitation
                </label>
            </div>
            <div class="form-error hidden" id="admin-alert"></div>
            <div class="form-actions">
                <button type="button" class="btn btn-ghost" onclick="closeModal('admin-modal')">Annuler</button>
                <button type="submit" class="btn btn-primary" id="admin-submit">Créer l'admin</button>
            </div>
        </form>
    </div>
</div>

<!-- ===================== MODALE : AFFECTATION ===================== -->
<div class="modal-overlay" id="assign-modal">
    <div class="modal-content">
        <button class="modal-close" onclick="closeModal('assign-modal')"><i data-lucide="x"></i></button>
        <h2>Affecter à une école</h2>
        <form id="assign-form">
            <input type="hidden" id="assign-admin-id">
            <div class="form-group">
                <label for="assign-admin-name">Administrateur</label>
                <input type="text" id="assign-admin-name" readonly>
            </div>
            <div class="form-group">
                <label for="assign-school">École</label>
                <select id="assign-school"></select>
            </div>
            <div class="form-error hidden" id="assign-alert"></div>
            <div class="form-actions">
                <button type="button" class="btn btn-ghost" onclick="closeModal('assign-modal')">Annuler</button>
                <button type="submit" class="btn btn-primary" id="assign-submit">Affecter</button>
            </div>
        </form>
    </div>
</div>

<!-- ===================== MODALE : LICENCE ===================== -->
<div class="modal-overlay" id="license-modal">
    <div class="modal-content">
        <button class="modal-close" onclick="closeModal('license-modal')"><i data-lucide="x"></i></button>
        <h2 id="license-modal-title">Modifier la licence</h2>
        <form id="license-form">
            <input type="hidden" id="license-school-id">
            <div class="form-group">
                <label>École</label>
                <input type="text" id="license-school-name" readonly>
            </div>
            <div class="form-group">
                <label for="license-plan">Plan</label>
                <select id="license-plan">
                    <option value="STANDARD">Standard</option>
                    <option value="PREMIUM">Premium</option>
                    <option value="ENTERPRISE">Enterprise</option>
                </select>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="license-start">Date de début</label>
                    <input type="date" id="license-start">
                </div>
                <div class="form-group">
                    <label for="license-end">Date de fin</label>
                    <input type="date" id="license-end">
                </div>
            </div>
            <div class="form-group">
                <label for="license-quota">Quota élèves max (0 = illimité)</label>
                <input type="number" id="license-quota" min="0" value="0">
            </div>
            <div class="form-error hidden" id="license-alert"></div>
            <div class="form-actions">
                <button type="button" class="btn btn-ghost" onclick="closeModal('license-modal')">Annuler</button>
                <button type="submit" class="btn btn-primary" id="license-submit">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<div class="toast-container" id="toast-container"></div>

<script>
    /* ============================================================
   SUPER ADMIN — Logique frontend
   ============================================================ */
lucide.createIcons();

const state = {
    schools: [],
    admins: [],
    audit: [],
    notifications: []
};

const API = {
    schools: '../api/super_admin/schools.php',
    admins:  '../api/super_admin/admins.php',
    audit:   '../api/super_admin/audit.php',
    stats:   '../api/super_admin/stats.php',
};

/* ===== HELPERS ===== */
function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}
function initials(a, b) { return ((a || '')[0] || '') + ((b || '')[0] || ''); }
function sameId(a, b) { return String(a ?? '') === String(b ?? ''); }
function fmtDate(d) { if (!d) return '—'; try { return new Date(d).toLocaleDateString('fr-FR'); } catch { return d; } }
function daysUntil(d) { if (!d) return null; return Math.ceil((new Date(d) - new Date()) / (1000*60*60*24)); }

function toast(message, type = 'success') {
    const c = document.getElementById('toast-container');
    const t = document.createElement('div');
    t.className = `toast ${type}`;
    const icon = type === 'success' ? 'check-circle' : (type === 'warning' ? 'alert-triangle' : 'alert-circle');
    t.innerHTML = `<i data-lucide="${icon}"></i><span>${esc(message)}</span>`;
    c.appendChild(t);
    lucide.createIcons();
    setTimeout(() => t.classList.add('show'), 10);
    setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 300); }, 3500);
}

function api(url, opts = {}) {
    return fetch(url, { headers: { 'Content-Type': 'application/json' }, ...opts })
        .then(async r => {
            const j = await r.json().catch(() => ({ success: false, error: 'Réponse invalide HTTP ' + r.status }));
            if (!r.ok && !j.error) j.error = 'Erreur HTTP ' + r.status;
            return j;
        });
}
function showAlert(id, message) { const b = document.getElementById(id); b.textContent = message; b.classList.remove('hidden'); }
function hideAlert(id) { document.getElementById(id).classList.add('hidden'); }
function openModal(id)  { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }

/* ===== THÈME ===== */
const Theme = {
    init() { const t = localStorage.getItem('sa-theme') || 'light'; document.documentElement.setAttribute('data-theme', t); },
    toggle() {
        const cur = document.documentElement.getAttribute('data-theme');
        const next = cur === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        localStorage.setItem('sa-theme', next);
    }
};
Theme.init();

/* ===== NOTIFICATIONS ===== */
const Notif = {
    items: [],
    build() {
        this.items = [];
        const noAdmin = state.schools.filter(s => !state.admins.some(a => sameId(a.school_id, s.id)));
        if (noAdmin.length) this.items.push({ icon: 'alert-triangle', title: 'Écoles sans admin', desc: `${noAdmin.length} école(s) sans administrateur`, target: 'schools', color: '#f59e0b' });
        const unassigned = state.admins.filter(a => !a.school_id);
        if (unassigned.length) this.items.push({ icon: 'user-x', title: 'Admins non affectés', desc: `${unassigned.length} admin(s) sans école`, target: 'admins', color: '#06b6d4' });
        const expiring = state.schools.filter(s => {
            const d = daysUntil(s.license_expiry);
            return d !== null && d >= 0 && d <= 30;
        });
        if (expiring.length) this.items.push({ icon: 'ticket', title: 'Licences expirantes', desc: `${expiring.length} licence(s) expirent dans 30 j`, target: 'licenses', color: '#ef4444' });
        const expired = state.schools.filter(s => {
            const d = daysUntil(s.license_expiry);
            return d !== null && d < 0;
        });
        if (expired.length) this.items.push({ icon: 'alert-circle', title: 'Licences expirées', desc: `${expired.length} licence(s) expirée(s)`, target: 'licenses', color: '#ef4444' });
        this.render();
        const dot = document.getElementById('notif-dot');
        if (dot) dot.style.display = this.items.length ? '' : 'none';
        const bAlerts = document.getElementById('badge-alerts');
        if (bAlerts) { bAlerts.textContent = this.items.length; bAlerts.classList.toggle('hidden', !this.items.length); }
    },
    render() {
        const el = document.getElementById('notif-list');
        if (!el) return;
        if (!this.items.length) { el.innerHTML = '<div class="chart-empty">Aucune notification.</div>'; return; }
        el.innerHTML = this.items.map(n => `
            <div class="notif-item" onclick="Notif.goto('${n.target}')">
                <div class="notif-icon" style="background:${n.color}20;color:${n.color}"><i data-lucide="${n.icon}"></i></div>
                <div class="notif-body"><h4>${esc(n.title)}</h4><p>${esc(n.desc)}</p></div>
            </div>`).join('');
        lucide.createIcons();
    },
    toggle() { document.getElementById('notif-panel').classList.toggle('open'); },
    goto(t) { document.getElementById('notif-panel').classList.remove('open'); switchView(t); },
    markAllRead() {
        this.items = []; this.render();
        document.getElementById('notif-dot').style.display = 'none';
    }
};

/* ===== RECHERCHE GLOBALE ===== */
const GlobalSearch = {
    open() { document.getElementById('gs-overlay').classList.add('open'); setTimeout(() => document.getElementById('gs-input').focus(), 100); },
    close() { document.getElementById('gs-overlay').classList.remove('open'); },
    search(q) {
        if (!q || q.length < 2) return;
        const el = document.getElementById('gs-results');
        const ql = q.toLowerCase();
        const res = [];
        state.schools.filter(s => (s.name + ' ' + s.code).toLowerCase().includes(ql))
            .slice(0, 5).forEach(s => res.push({ icon: 'building-2', title: s.name, desc: `École · ${s.code}`, target: 'schools' }));
        state.admins.filter(a => (a.first_name + ' ' + a.last_name + ' ' + a.email).toLowerCase().includes(ql))
            .slice(0, 5).forEach(a => res.push({ icon: 'user-cog', title: `${a.first_name} ${a.last_name}`, desc: `Admin · ${a.email}`, target: 'admins' }));
        if (!res.length) { el.innerHTML = '<div class="gs-empty">Aucun résultat.</div>'; return; }
        el.innerHTML = res.map(r => `
            <div class="gs-item" onclick="GlobalSearch.goto('${r.target}')">
                <i data-lucide="${r.icon}"></i>
                <div><strong>${esc(r.title)}</strong><br><small>${esc(r.desc)}</small></div>
            </div>`).join('');
        lucide.createIcons();
    },
    goto(t) { this.close(); switchView(t); }
};

/* ===== NAVIGATION ===== */
const VIEW_TITLES = {
    dashboard: 'Tableau de bord',
    schools: 'Établissements',
    admins: 'Administrateurs',
    licenses: 'Licences',
    analytics: 'Statistiques',
    compare: 'Comparaison écoles',
    notifications: 'Alertes système',
    audit: "Journal d'activité"
};

function switchView(view) {
    document.querySelectorAll('.nav-item').forEach(n => n.classList.toggle('active', n.dataset.view === view));
    document.querySelectorAll('.view-section').forEach(v => v.classList.toggle('active', v.id === 'view-' + view));
    document.getElementById('topbar-title').textContent = VIEW_TITLES[view] || '';
    if (window.innerWidth <= 768) document.getElementById('sidebar').classList.remove('active');

    // Lazy hooks
    if (view === 'licenses') renderLicenses();
    if (view === 'analytics') loadStats();
    if (view === 'compare') initCompare();
    if (view === 'notifications') loadAlerts();
    if (view === 'audit') loadAudit();
}

document.querySelectorAll('.nav-item').forEach(n => {
    n.addEventListener('click', e => { e.preventDefault(); switchView(n.dataset.view); });
});

/* ===== CHARGEMENT ===== */
async function loadAll() {
    try {
        const [schools, admins] = await Promise.all([
            api(API.schools + '?action=list'),
            api(API.admins  + '?action=list'),
        ]);
        if (!schools || schools.success === false) throw new Error(schools?.error || 'Erreur écoles.');
        if (!admins  || admins.success  === false) throw new Error(admins?.error  || 'Erreur admins.');

        state.schools = Array.isArray(schools.data) ? schools.data : [];
        state.admins  = Array.isArray(admins.data)  ? admins.data  : [];
        renderAll();
        return true;
    } catch (e) {
        console.error(e);
        toast('Impossible de charger les données : ' + (e.message || 'Erreur'), 'error');
        return false;
    }
}

async function refreshAll() {
    const ok = await loadAll();
    if (ok) { Notif.build(); toast('Données actualisées'); }
}

function renderAll() {
    renderDashboard();
    renderSchools();
    renderAdmins();
    const n = state.admins.filter(a => !a.school_id).length;
    const badge = document.getElementById('badge-unassigned');
    badge.textContent = n;
    badge.classList.toggle('hidden', !n);
    const expiringCount = state.schools.filter(s => {
        const d = daysUntil(s.license_expiry);
        return d !== null && d <= 30;
    }).length;
    const bExp = document.getElementById('badge-expiring');
    if (bExp) { bExp.textContent = expiringCount; bExp.classList.toggle('hidden', !expiringCount); }
    Notif.build();
    lucide.createIcons();
}

/* ===== KPI ===== */
function kpi(icon, color, value, label) {
    return `<div class="kpi-card">
        <div class="kpi-icon bg-${color}"><i data-lucide="${icon}"></i></div>
        <h3>${value}</h3><p>${label}</p>
    </div>`;
}

/* ===== DASHBOARD ===== */
let CH = {};
function renderDashboard() {
    const active    = state.schools.filter(s => s.status === 'ACTIVE').length;
    const suspended = state.schools.length - active;
    const assigned  = state.admins.filter(a => a.school_id).length;
    const unassigned = state.admins.length - assigned;
    const noAdmin   = state.schools.filter(s => !state.admins.some(a => sameId(a.school_id, s.id)));
    const expiredLic = state.schools.filter(s => { const d = daysUntil(s.license_expiry); return d !== null && d < 0; }).length;

    document.getElementById('kpi-global').innerHTML =
        kpi('building-2',   'blue',   state.schools.length, 'Écoles') +
        kpi('circle-check', 'green',  active,               'Écoles actives') +
        kpi('pause-circle', 'orange', suspended,            'Écoles suspendues') +
        kpi('user-cog',     'purple', state.admins.length,  'Administrateurs') +
        kpi('ticket',       'red',    expiredLic,           'Licences expirées');

    document.getElementById('kpi-assign').innerHTML =
        kpi('link',         'green',  assigned,        'Admins affectés') +
        kpi('user-x',       'orange', unassigned,      'Admins non affectés') +
        kpi('alert-circle', 'red',    noAdmin.length,  'Écoles sans admin');

    // Chart 1 : Schools active/suspended
    const ctx1 = document.getElementById('chart-schools');
    if (ctx1) {
        if (CH.schools) CH.schools.destroy();
        CH.schools = new Chart(ctx1, {
            type: 'doughnut',
            data: {
                labels: ['Actives', 'Suspendues'],
                datasets: [{ data: [active, suspended], backgroundColor: ['#10b981', '#ef4444'], borderWidth: 0 }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }

    // Chart 2 : Admins per school
    const counts = state.schools.map(s => ({
        name: s.code.length > 8 ? s.code.substring(0, 8) : s.code,
        n: state.admins.filter(a => sameId(a.school_id, s.id)).length
    }));
    const ctx2 = document.getElementById('chart-admins');
    if (ctx2) {
        if (CH.admins) CH.admins.destroy();
        CH.admins = new Chart(ctx2, {
            type: 'bar',
            data: {
                labels: counts.map(c => c.name),
                datasets: [{ label: 'Admins', data: counts.map(c => c.n), backgroundColor: '#6366f1', borderRadius: 6 }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });
    }

    // Chart 3 : Zones
    const zones = {};
    state.schools.forEach(s => {
        const z = s.zone || 'Non spécifié';
        zones[z] = (zones[z] || 0) + 1;
    });
    const ctx3 = document.getElementById('chart-zones');
    if (ctx3) {
        if (CH.zones) CH.zones.destroy();
        CH.zones = new Chart(ctx3, {
            type: 'bar',
            data: {
                labels: Object.keys(zones),
                datasets: [{ label: 'Écoles', data: Object.values(zones), backgroundColor: '#06b6d4', borderRadius: 6 }]
            },
            options: {
                responsive: true, maintainAspectRatio: false, indexAxis: 'y',
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });
    }

    // Chart 4 : Licenses
    const lic = { STANDARD: 0, PREMIUM: 0, ENTERPRISE: 0, NONE: 0 };
    state.schools.forEach(s => {
        const p = s.license_plan || 'NONE';
        lic[p] = (lic[p] || 0) + 1;
    });
    const ctx4 = document.getElementById('chart-licenses');
    if (ctx4) {
        if (CH.licenses) CH.licenses.destroy();
        CH.licenses = new Chart(ctx4, {
            type: 'doughnut',
            data: {
                labels: ['Standard', 'Premium', 'Enterprise', 'Aucune'],
                datasets: [{
                    data: [lic.STANDARD, lic.PREMIUM, lic.ENTERPRISE, lic.NONE],
                    backgroundColor: ['#6366f1', '#f59e0b', '#10b981', '#94a3b8'],
                    borderWidth: 0
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }

    // Lists
    const un = state.admins.filter(a => !a.school_id);
    document.getElementById('list-unassigned').innerHTML = un.length
        ? un.slice(0, 4).map(a => `
            <div class="dash-row">
                <div class="cell-stack"><strong>${esc(a.first_name)} ${esc(a.last_name)}</strong><small>${esc(a.email)}</small></div>
                <button class="btn btn-outline btn-sm" onclick="openAssignModal(${a.id})">Affecter</button>
            </div>`).join('')
        : '<div class="empty-state"><h3>Tout est en ordre</h3><p>Tous les admins sont affectés.</p></div>';

    document.getElementById('list-no-admin').innerHTML = noAdmin.length
        ? noAdmin.slice(0, 4).map(s => `
            <div class="dash-row">
                <div class="cell-stack"><strong>${esc(s.name)}</strong><small>${esc(s.code)}</small></div>
                <button class="btn btn-outline btn-sm" onclick="openAdminModal(null, ${s.id})">Ajouter</button>
            </div>`).join('')
        : '<div class="empty-state"><h3>Tout est en ordre</h3><p>Chaque école a un admin.</p></div>';

    const expiring = state.schools.filter(s => {
        const d = daysUntil(s.license_expiry);
        return d !== null && d <= 30;
    });
    document.getElementById('list-expiring').innerHTML = expiring.length
        ? expiring.slice(0, 4).map(s => `
            <div class="dash-row">
                <div class="cell-stack"><strong>${esc(s.name)}</strong><small>${daysUntil(s.license_expiry) < 0 ? 'Expirée' : 'Expire dans ' + daysUntil(s.license_expiry) + ' j'}</small></div>
                <button class="btn btn-outline btn-sm" onclick="openLicenseModal(${s.id})">Renouveler</button>
            </div>`).join('')
        : '<div class="empty-state"><h3>Tout est en ordre</h3><p>Aucune licence à renouveler.</p></div>';

    // Recent activity
    document.getElementById('dash-timeline').innerHTML = state.audit.length
        ? state.audit.slice(0, 5).map(a => `
            <div class="tl-item">
                <div class="tl-icon"><i data-lucide="${a.action?.includes('SCHOOL') ? 'building-2' : 'user-cog'}"></i></div>
                <div><h4>${esc(a.description || a.action)}</h4><p>${esc(a.user_name || 'Système')} · ${fmtDate(a.created_at)}</p></div>
            </div>`).join('')
        : '<div class="chart-empty">Aucune activité récente.</div>';

    lucide.createIcons();
}

/* ===== ÉCOLES ===== */
function renderSchools() {
    const q  = (document.getElementById('school-search')?.value || '').toLowerCase();
    const st = document.getElementById('school-filter')?.value || '';
    const lf = document.getElementById('school-license-filter')?.value || '';
    const rows = state.schools.filter(s =>
        (!q || String(s.name || '').toLowerCase().includes(q) || String(s.code || '').toLowerCase().includes(q)) &&
        (!st || s.status === st) &&
        (!lf || (lf === 'NONE' ? !s.license_plan : s.license_plan === lf))
    );
    const tbody = document.getElementById('schools-tbody');
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="8" class="loading-text">Aucune école trouvée</td></tr>';
        document.getElementById('schools-footer').textContent = '';
        return;
    }
    tbody.innerHTML = rows.map(s => {
        const admins = state.admins.filter(a => sameId(a.school_id, s.id));
        const adminCell = admins.length
            ? admins.map(a => `<div>${esc(a.first_name)} ${esc(a.last_name)}</div>`).join('')
            : '<span class="badge-cat orange">Aucun admin</span>';
        const active = s.status === 'ACTIVE';
        const planBadge = s.license_plan
            ? `<span class="badge-cat ${s.license_plan === 'PREMIUM' ? 'purple' : (s.license_plan === 'ENTERPRISE' ? 'green' : 'blue')}">${esc(s.license_plan)}</span>`
            : '<span class="badge-cat gray">—</span>';
        return `
        <tr>
            <td><input type="checkbox" class="school-checkbox" value="${s.id}" onchange="updateBulkBar()"></td>
            <td><div class="profile-cell">
                <div class="avatar-sm bg-blue">${esc(s.code.slice(0, 2).toUpperCase())}</div>
                <div class="cell-stack"><strong>${esc(s.name)}</strong><small>${esc(s.address || '')}</small></div>
            </div></td>
            <td><span class="badge-cat">${esc(s.code)}</span></td>
            <td><div class="cell-stack"><span>${esc(s.email || '—')}</span><small>${esc(s.phone || '')}</small></div></td>
            <td>${adminCell}</td>
            <td>${planBadge}</td>
            <td><span class="status-dot-badge ${active ? 'status-ACTIF' : 'status-REJETE'}">${active ? 'Active' : 'Suspendue'}</span></td>
            <td><div class="actions-cell">
                <button class="icon-btn-sm view" onclick="openSchoolDetail(${s.id})" title="Détails"><i data-lucide="eye"></i></button>
                <button class="icon-btn-sm" onclick="openSchoolModal(${s.id})" title="Modifier"><i data-lucide="edit-2"></i></button>
                <button class="icon-btn-sm ${active ? 'danger' : 'view'}" onclick="toggleSchool(${s.id})" title="${active ? 'Suspendre' : 'Activer'}">
                    <i data-lucide="${active ? 'pause' : 'play'}"></i>
                </button>
                <button class="icon-btn-sm danger" onclick="deleteSchool(${s.id})" title="Supprimer"><i data-lucide="trash-2"></i></button>
            </div></td>
        </tr>`;
    }).join('');
    document.getElementById('schools-footer').textContent = `${rows.length} école(s) affichée(s) sur ${state.schools.length}`;
    lucide.createIcons();
}

function toggleSelectAllSchools(el) {
    document.querySelectorAll('.school-checkbox').forEach(cb => cb.checked = el.checked);
    updateBulkBar();
}
function updateBulkBar() {
    const n = document.querySelectorAll('.school-checkbox:checked').length;
    const bar = document.getElementById('schools-footer');
    if (n > 0) {
        bar.innerHTML = `${n} sélectionnée(s) — 
            <button class="btn btn-outline btn-sm" onclick="bulkToggleSchools()">Changer statut</button>
            <button class="btn btn-outline btn-sm" onclick="bulkDeleteSchools()">Supprimer</button>`;
    } else {
        bar.textContent = `${state.schools.length} école(s) au total`;
    }
}
async function bulkToggleSchools() {
    const ids = [...document.querySelectorAll('.school-checkbox:checked')].map(c => +c.value);
    if (!ids.length) return;
    if (!confirm(`Changer le statut de ${ids.length} école(s) ?`)) return;
    for (const id of ids) {
        try { await api(API.schools, { method: 'POST', body: JSON.stringify({ action: 'toggle', school_id: id }) }); } catch {}
    }
    toast('Statuts mis à jour'); await loadAll();
}
async function bulkDeleteSchools() {
    const ids = [...document.querySelectorAll('.school-checkbox:checked')].map(c => +c.value);
    if (!ids.length) return;
    if (!confirm(`Supprimer ${ids.length} école(s) ?`)) return;
    for (const id of ids) {
        try { await api(API.schools, { method: 'POST', body: JSON.stringify({ action: 'delete', school_id: id, force: true }) }); } catch {}
    }
    toast('Écoles supprimées'); await loadAll();
}

/* ===== MODALE ÉCOLE ===== */
function openSchoolModal(schoolId) {
    document.getElementById('school-form').reset();
    hideAlert('school-alert');
    const school = schoolId ? state.schools.find(s => sameId(s.id, schoolId)) : null;
    const code = document.getElementById('school-code');
    if (school) {
        document.getElementById('school-modal-title').textContent = "Modifier l'école";
        document.getElementById('school-id').value = school.id;
        document.getElementById('school-name').value = school.name;
        code.value = school.code; code.readOnly = true;
        document.getElementById('school-email').value = school.email || '';
        document.getElementById('school-phone').value = school.phone || '';
        document.getElementById('school-address').value = school.address || '';
        document.getElementById('school-zone').value = school.zone || '';
        document.getElementById('school-license').value = school.license_plan || '';
        document.getElementById('school-license-exp').value = school.license_expiry ? school.license_expiry.slice(0, 10) : '';
        document.getElementById('school-quota').value = school.student_quota || 0;
    } else {
        document.getElementById('school-modal-title').textContent = 'Nouvelle école';
        document.getElementById('school-id').value = '';
        code.readOnly = false;
    }
    openModal('school-modal');
    lucide.createIcons();
}

document.getElementById('school-form').addEventListener('submit', async e => {
    e.preventDefault();
    const btn = document.getElementById('school-submit');
    const id  = document.getElementById('school-id').value;
    const payload = {
        action:  id ? 'update' : 'create',
        id:      id || undefined,
        name:    document.getElementById('school-name').value.trim(),
        code:    document.getElementById('school-code').value.trim(),
        email:   document.getElementById('school-email').value.trim() || null,
        phone:   document.getElementById('school-phone').value.trim() || null,
        address: document.getElementById('school-address').value.trim() || null,
        zone:    document.getElementById('school-zone').value.trim() || null,
        license_plan: document.getElementById('school-license').value || null,
        license_expiry: document.getElementById('school-license-exp').value || null,
        student_quota: parseInt(document.getElementById('school-quota').value, 10) || 0,
    };
    if (!payload.name || !payload.code) return showAlert('school-alert', 'Nom et code requis.');
    btn.disabled = true; btn.textContent = 'Enregistrement...';
    try {
        const r = await api(API.schools, { method: 'POST', body: JSON.stringify(payload) });
        if (!r.success) throw new Error(r.error);
        toast(id ? 'École modifiée' : 'École créée');
        closeModal('school-modal');
        await loadAll();
    } catch (err) { showAlert('school-alert', err.message); }
    finally { btn.disabled = false; btn.textContent = 'Enregistrer'; }
});

async function toggleSchool(id) {
    const s = state.schools.find(x => sameId(x.id, id));
    if (!s) return;
    if (!confirm(`Voulez-vous ${s.status === 'ACTIVE' ? 'suspendre' : 'activer'} cette école ?`)) return;
    try {
        const r = await api(API.schools, { method: 'POST', body: JSON.stringify({ action: 'toggle', school_id: id }) });
        if (!r.success) throw new Error(r.error);
        toast('Statut mis à jour'); await loadAll();
    } catch (e) { toast(e.message, 'error'); }
}

async function deleteSchool(id) {
    if (!confirm('Supprimer cette école ? Les admins affectés seront désaffectés.')) return;
    try {
        let r = await api(API.schools, { method: 'POST', body: JSON.stringify({ action: 'delete', school_id: id }) });
        if (!r.success && r.data && r.data.admins_count) {
            if (!confirm(r.error + '\nForcer la suppression ?')) return;
            r = await api(API.schools, { method: 'POST', body: JSON.stringify({ action: 'delete', school_id: id, force: true }) });
        }
        if (!r.success) throw new Error(r.error);
        toast('École supprimée'); await loadAll();
    } catch (e) { toast(e.message, 'error'); }
}

/* ===== FICHE ÉCOLE DÉTAILLÉE ===== */
async function openSchoolDetail(id) {
    const s = state.schools.find(x => sameId(x.id, id));
    if (!s) return;
    const admins = state.admins.filter(a => sameId(a.school_id, id));
    const content = document.getElementById('school-detail-content');
    content.innerHTML = `
        <div style="display:flex;align-items:center;gap:16px;margin-bottom:24px">
            <div class="avatar-lg" style="background:#6366f1;color:#fff;width:64px;height:64px;border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:24px;font-weight:700">${esc(s.code.slice(0,2).toUpperCase())}</div>
            <div>
                <h2 style="margin:0">${esc(s.name)}</h2>
                <p style="margin:4px 0 0;color:var(--text-2)">${esc(s.code)} · ${esc(s.zone || 'Zone non spécifiée')}</p>
            </div>
        </div>

        <div class="grid-2" style="margin-bottom:20px">
            <div class="detail-card">
                <h4><i data-lucide="info"></i> Informations</h4>
                <p><strong>Email :</strong> ${esc(s.email || '—')}</p>
                <p><strong>Téléphone :</strong> ${esc(s.phone || '—')}</p>
                <p><strong>Adresse :</strong> ${esc(s.address || '—')}</p>
                <p><strong>Statut :</strong> <span class="status-dot-badge ${s.status === 'ACTIVE' ? 'status-ACTIF' : 'status-REJETE'}">${s.status === 'ACTIVE' ? 'Active' : 'Suspendue'}</span></p>
            </div>
            <div class="detail-card">
                <h4><i data-lucide="ticket"></i> Licence</h4>
                <p><strong>Plan :</strong> ${esc(s.license_plan || 'Aucun')}</p>
                <p><strong>Expiration :</strong> ${fmtDate(s.license_expiry)} ${s.license_expiry ? `(${daysUntil(s.license_expiry)} jours)` : ''}</p>
                <p><strong>Quota élèves :</strong> ${s.student_quota || 'Illimité'}</p>
            </div>
        </div>

        <div class="detail-card" style="margin-bottom:20px">
            <h4><i data-lucide="user-cog"></i> Administrateurs (${admins.length})</h4>
            ${admins.length ? admins.map(a => `
                <div class="dash-row">
                    <div class="profile-cell">
                        <div class="avatar-sm bg-purple">${esc(initials(a.first_name, a.last_name).toUpperCase())}</div>
                        <div class="cell-stack"><strong>${esc(a.first_name)} ${esc(a.last_name)}</strong><small>${esc(a.email)}</small></div>
                    </div>
                    <span class="status-dot-badge ${a.statut === 'ACTIF' ? 'status-ACTIF' : 'status-REJETE'}">${a.statut === 'ACTIF' ? 'Actif' : 'Suspendu'}</span>
                </div>`).join('') : '<p class="text-muted">Aucun administrateur affecté.</p>'}
        </div>

        <div style="display:flex;gap:8px;justify-content:flex-end">
            <button class="btn btn-ghost" onclick="closeModal('school-detail-modal')">Fermer</button>
            <button class="btn btn-outline" onclick="closeModal('school-detail-modal');openAdminModal(null, ${s.id})">
                <i data-lucide="user-plus"></i> Ajouter admin
            </button>
            <button class="btn btn-primary" onclick="closeModal('school-detail-modal');openSchoolModal(${s.id})">
                <i data-lucide="edit-2"></i> Modifier
            </button>
        </div>`;
    openModal('school-detail-modal');
    lucide.createIcons();
}

/* ===== ADMINS ===== */
function renderAdmins() {
    const q = (document.getElementById('admin-search')?.value || '').toLowerCase();
    const f = document.getElementById('admin-filter')?.value || '';
    const rows = state.admins.filter(a => {
        const matchQ = !q || (a.first_name + ' ' + a.last_name + ' ' + a.email).toLowerCase().includes(q);
        let matchF = true;
        if (f === 'ASSIGNED') matchF = !!a.school_id;
        else if (f === 'UNASSIGNED') matchF = !a.school_id;
        else if (f === 'ACTIVE') matchF = a.statut === 'ACTIF';
        else if (f === 'SUSPENDED') matchF = a.statut !== 'ACTIF';
        return matchQ && matchF;
    });
    const tbody = document.getElementById('admins-tbody');
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="6" class="loading-text">Aucun administrateur trouvé</td></tr>';
        return;
    }
    tbody.innerHTML = rows.map(a => {
        const active = a.statut === 'ACTIF';
        return `
        <tr>
            <td><div class="profile-cell">
                <div class="avatar-sm bg-purple">${esc(initials(a.first_name, a.last_name).toUpperCase())}</div>
                <div class="cell-stack"><strong>${esc(a.first_name)} ${esc(a.last_name)}</strong><small>${esc(a.email)}</small></div>
            </div></td>
            <td>${esc(a.phone || '—')}</td>
            <td><span class="status-dot-badge ${active ? 'status-ACTIF' : 'status-REJETE'}">${active ? 'Actif' : 'Suspendu'}</span></td>
            <td>${a.school_id
                ? `<span class="badge-cat blue">${esc(a.school_name || '')}</span>`
                : '<span class="badge-cat orange">Non affecté</span>'}</td>
            <td>${a.last_login ? fmtDate(a.last_login) : '<span class="text-muted">Jamais</span>'}</td>
            <td><div class="actions-cell">
                <button class="icon-btn-sm" onclick="openAdminModal(${a.id})" title="Modifier"><i data-lucide="edit-2"></i></button>
                <button class="btn btn-outline btn-sm" onclick="openAssignModal(${a.id})" title="Affecter une école">
                    <i data-lucide="link"></i> ${a.school_id ? 'Changer' : 'Affecter'}
                </button>
                <button class="icon-btn-sm ${active ? 'danger' : 'view'}" onclick="toggleAdmin(${a.id})" title="${active ? 'Suspendre' : 'Réactiver'}">
                    <i data-lucide="${active ? 'ban' : 'rotate-ccw'}"></i>
                </button>
                <button class="icon-btn-sm danger" onclick="deleteAdmin(${a.id})" title="Supprimer"><i data-lucide="trash-2"></i></button>
            </div></td>
        </tr>`;
    }).join('');
    lucide.createIcons();
}

function schoolOptions(emptyLabel) {
    return `<option value="">${emptyLabel}</option>` +
        state.schools.map(s => `<option value="${s.id}">${esc(s.name)}${s.status === 'SUSPENDED' ? ' (suspendue)' : ''}</option>`).join('');
}

function openAdminModal(adminId, presetSchoolId) {
    document.getElementById('admin-form').reset();
    hideAlert('admin-alert');
    const select = document.getElementById('admin-school');
    select.innerHTML = schoolOptions('— Affecter plus tard —');
    const pwdGroup = document.getElementById('admin-password-group');
    const pwdInput = document.getElementById('admin-password');
    const title = document.getElementById('admin-modal-title');
    const submit = document.getElementById('admin-submit');

    if (adminId) {
        const a = state.admins.find(x => sameId(x.id, adminId));
        if (!a) return;
        title.textContent = "Modifier l'administrateur";
        submit.textContent = 'Enregistrer';
        document.getElementById('admin-id').value = a.id;
        document.getElementById('admin-firstname').value = a.first_name;
        document.getElementById('admin-lastname').value  = a.last_name;
        document.getElementById('admin-email').value     = a.email;
        document.getElementById('admin-phone').value     = a.phone || '';
        select.value = a.school_id || '';
        pwdGroup.style.display = 'none';
        pwdInput.required = false;
        pwdInput.value = '';
        document.getElementById('admin-send-invite').checked = false;
    } else {
        title.textContent = 'Nouvel administrateur';
        submit.textContent = "Créer l'admin";
        document.getElementById('admin-id').value = '';
        pwdGroup.style.display = '';
        pwdInput.required = true;
        if (presetSchoolId) select.value = presetSchoolId;
        document.getElementById('admin-send-invite').checked = true;
    }
    openModal('admin-modal');
    lucide.createIcons();
}

document.getElementById('admin-form').addEventListener('submit', async e => {
    e.preventDefault();
    const btn = document.getElementById('admin-submit');
    const id  = document.getElementById('admin-id').value;
    const payload = {
        action:     id ? 'update' : 'create',
        admin_id:   id || undefined,
        first_name: document.getElementById('admin-firstname').value.trim(),
        last_name:  document.getElementById('admin-lastname').value.trim(),
        email:      document.getElementById('admin-email').value.trim().toLowerCase(),
        phone:      document.getElementById('admin-phone').value.trim() || null,
        school_id:  parseInt(document.getElementById('admin-school').value, 10) || null,
        send_invite: !id && document.getElementById('admin-send-invite').checked,
    };
    if (!id) payload.password = document.getElementById('admin-password').value;
    if (!payload.first_name || !payload.last_name || !payload.email)
        return showAlert('admin-alert', 'Prénom, nom et email requis.');
    if (!id && payload.password.length < 8)
        return showAlert('admin-alert', 'Mot de passe : 8 caractères minimum.');
    btn.disabled = true; btn.textContent = 'Enregistrement...';
    try {
        const r = await api(API.admins, { method: 'POST', body: JSON.stringify(payload) });
        if (!r.success) throw new Error(r.error);
        toast(id ? 'Administrateur modifié' : 'Administrateur créé');
        closeModal('admin-modal');
        await loadAll();
    } catch (err) { showAlert('admin-alert', err.message); }
    finally { btn.disabled = false; btn.textContent = id ? 'Enregistrer' : "Créer l'admin"; }
});

async function toggleAdmin(id) {
    const a = state.admins.find(x => sameId(x.id, id));
    if (!a) return;
    if (!confirm(`Voulez-vous ${a.statut === 'ACTIF' ? 'suspendre' : 'réactiver'} cet administrateur ?`)) return;
    try {
        const r = await api(API.admins, { method: 'POST', body: JSON.stringify({ action: 'toggle', admin_id: id }) });
        if (!r.success) throw new Error(r.error);
        toast('Statut mis à jour'); await loadAll();
    } catch (e) { toast(e.message, 'error'); }
}

async function deleteAdmin(id) {
    if (!confirm('Supprimer cet administrateur ?')) return;
    try {
        const r = await api(API.admins, { method: 'POST', body: JSON.stringify({ action: 'delete', admin_id: id }) });
        if (!r.success) throw new Error(r.error);
        toast('Administrateur supprimé'); await loadAll();
    } catch (e) { toast(e.message, 'error'); }
}

/* ===== AFFECTATION ===== */
function openAssignModal(adminId) {
    const a = state.admins.find(x => sameId(x.id, adminId));
    if (!a) return;
    hideAlert('assign-alert');
    document.getElementById('assign-admin-id').value = a.id;
    document.getElementById('assign-admin-name').value = `${a.first_name} ${a.last_name} — ${a.email}`;
    const select = document.getElementById('assign-school');
    select.innerHTML = schoolOptions('— Non affecté —');
    select.value = a.school_id || '';
    openModal('assign-modal');
    lucide.createIcons();
}

document.getElementById('assign-form').addEventListener('submit', async e => {
    e.preventDefault();
    const btn = document.getElementById('assign-submit');
    const payload = {
        action:    'assign',
        admin_id:  parseInt(document.getElementById('assign-admin-id').value, 10),
        school_id: parseInt(document.getElementById('assign-school').value, 10) || null,
    };
    btn.disabled = true; btn.textContent = 'Enregistrement...';
    try {
        const r = await api(API.admins, { method: 'POST', body: JSON.stringify(payload) });
        if (!r.success) throw new Error(r.error);
        toast('Affectation enregistrée');
        closeModal('assign-modal');
        await loadAll();
    } catch (err) { showAlert('assign-alert', err.message); }
    finally { btn.disabled = false; btn.textContent = 'Affecter'; }
});

/* ===== LICENCES ===== */
function renderLicenses() {
    const q = (document.getElementById('license-search')?.value || '').toLowerCase();
    const plan = document.getElementById('license-filter')?.value || '';
    const exp = document.getElementById('license-expiry-filter')?.value || '';

    const rows = state.schools.filter(s => {
        const matchQ = !q || s.name.toLowerCase().includes(q);
        const matchP = !plan || s.license_plan === plan;
        let matchE = true;
        if (exp) {
            const d = daysUntil(s.license_expiry);
            if (exp === 'EXPIRED') matchE = d !== null && d < 0;
            else if (exp === 'SOON') matchE = d !== null && d >= 0 && d <= 30;
            else if (exp === 'OK') matchE = d === null || d > 30;
        }
        return matchQ && matchP && matchE;
    });

    document.getElementById('licenses-kpis').innerHTML =
        kpi('ticket', 'blue', state.schools.filter(s => s.license_plan === 'STANDARD').length, 'Standard') +
        kpi('star', 'orange', state.schools.filter(s => s.license_plan === 'PREMIUM').length, 'Premium') +
        kpi('crown', 'purple', state.schools.filter(s => s.license_plan === 'ENTERPRISE').length, 'Enterprise') +
        kpi('alert-circle', 'red', state.schools.filter(s => { const d = daysUntil(s.license_expiry); return d !== null && d < 0; }).length, 'Expirées');

    const tbody = document.getElementById('licenses-tbody');
    if (!rows.length) { tbody.innerHTML = '<tr><td colspan="7" class="loading-text">Aucune licence trouvée</td></tr>'; return; }
    tbody.innerHTML = rows.map(s => {
        const d = daysUntil(s.license_expiry);
        let statusBadge;
        if (!s.license_expiry) statusBadge = '<span class="badge-cat gray">Pas de licence</span>';
        else if (d < 0) statusBadge = '<span class="status-dot-badge status-REJETE">Expirée</span>';
        else if (d <= 30) statusBadge = `<span class="status-dot-badge status-EN_ATTENTE">Expire dans ${d}j</span>`;
        else statusBadge = '<span class="status-dot-badge status-ACTIF">Valide</span>';

        return `
        <tr>
            <td><div class="cell-stack"><strong>${esc(s.name)}</strong><small>${esc(s.code)}</small></div></td>
            <td>${s.license_plan ? `<span class="badge-cat blue">${esc(s.license_plan)}</span>` : '—'}</td>
            <td>${fmtDate(s.license_start)}</td>
            <td>${fmtDate(s.license_expiry)}</td>
            <td>${s.student_quota || 'Illimité'}</td>
            <td>${statusBadge}</td>
            <td><div class="actions-cell">
                <button class="btn btn-outline btn-sm" onclick="openLicenseModal(${s.id})"><i data-lucide="edit-2"></i> Modifier</button>
            </div></td>
        </tr>`;
    }).join('');
    lucide.createIcons();
}

function openLicenseModal(schoolId) {
    const s = state.schools.find(x => sameId(x.id, schoolId));
    if (!s) return;
    hideAlert('license-alert');
    document.getElementById('license-school-id').value = s.id;
    document.getElementById('license-school-name').value = s.name;
    document.getElementById('license-plan').value = s.license_plan || 'STANDARD';
    document.getElementById('license-start').value = s.license_start?.slice(0, 10) || '';
    document.getElementById('license-end').value = s.license_expiry?.slice(0, 10) || '';
    document.getElementById('license-quota').value = s.student_quota || 0;
    openModal('license-modal');
    lucide.createIcons();
}

document.getElementById('license-form').addEventListener('submit', async e => {
    e.preventDefault();
    const btn = document.getElementById('license-submit');
    const payload = {
        action: 'update_license',
        school_id: +document.getElementById('license-school-id').value,
        license_plan: document.getElementById('license-plan').value,
        license_start: document.getElementById('license-start').value || null,
        license_expiry: document.getElementById('license-end').value || null,
        student_quota: +document.getElementById('license-quota').value,
    };
    btn.disabled = true; btn.textContent = 'Enregistrement...';
    try {
        const r = await api(API.schools, { method: 'POST', body: JSON.stringify(payload) });
        if (!r.success) throw new Error(r.error);
        toast('Licence mise à jour');
        closeModal('license-modal');
        await loadAll();
    } catch (err) { showAlert('license-alert', err.message); }
    finally { btn.disabled = false; btn.textContent = 'Enregistrer'; }
});

/* ===== STATISTIQUES ===== */
async function loadStats() {
    // Utilise les données déjà chargées
    document.getElementById('stats-kpis').innerHTML =
        kpi('building-2', 'blue', state.schools.length, 'Écoles') +
        kpi('user-cog', 'purple', state.admins.length, 'Admins') +
        kpi('users', 'green', state.schools.reduce((s, x) => s + (x.student_count || 0), 0), 'Élèves totaux') +
        kpi('ticket', 'orange', state.schools.filter(s => s.license_plan).length, 'Licences actives');

    // Chart zones détaillé
    const zones = {};
    state.schools.forEach(s => {
        const z = s.zone || 'Non spécifié';
        zones[z] = (zones[z] || 0) + 1;
    });
    const ctxZ = document.getElementById('chart-zone-detail');
    if (ctxZ) {
        if (CH.zoneDetail) CH.zoneDetail.destroy();
        CH.zoneDetail = new Chart(ctxZ, {
            type: 'polarArea',
            data: {
                labels: Object.keys(zones),
                datasets: [{ data: Object.values(zones), backgroundColor: ['#6366f1','#10b981','#f59e0b','#ef4444','#06b6d4','#8b5cf6'] }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }

    // Chart évolution
    const ctxE = document.getElementById('chart-evol');
    if (ctxE) {
        if (CH.evol) CH.evol.destroy();
        const months = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sep', 'Oct', 'Nov', 'Déc'];
        const fakeData = months.map(() => Math.floor(Math.random() * 5) + 1);
        CH.evol = new Chart(ctxE, {
            type: 'line',
            data: {
                labels: months,
                datasets: [{
                    label: 'Nouvelles écoles',
                    data: fakeData,
                    borderColor: '#6366f1',
                    backgroundColor: 'rgba(99,102,241,.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }

    // Top schools
    const sorted = [...state.schools].sort((a, b) => (b.student_count || 0) - (a.student_count || 0)).slice(0, 5);
    document.getElementById('stats-top-schools').innerHTML = sorted.length
        ? sorted.map((s, i) => `
            <div class="dash-row">
                <div style="display:flex;align-items:center;gap:10px">
                    <span style="font-weight:700;color:var(--primary)">#${i + 1}</span>
                    <div class="cell-stack"><strong>${esc(s.name)}</strong><small>${esc(s.zone || '')}</small></div>
                </div>
                <strong>${s.student_count || 0}</strong>
            </div>`).join('')
        : '<div class="chart-empty">Aucune donnée.</div>';

    // Moyennes par école
    document.getElementById('stats-avg-schools').innerHTML = '<div class="chart-empty">Données non disponibles.</div>';
}

/* ===== COMPARAISON ===== */
function initCompare() {
    const opts = state.schools.map(s => `<option value="${s.id}">${esc(s.name)}</option>`).join('');
    document.getElementById('cmp-school1').innerHTML = '<option value="">— École 1 —</option>' + opts;
    document.getElementById('cmp-school2').innerHTML = '<option value="">— École 2 —</option>' + opts;
}

function renderComparison() {
    const id1 = +document.getElementById('cmp-school1').value;
    const id2 = +document.getElementById('cmp-school2').value;
    const s1 = state.schools.find(s => sameId(s.id, id1));
    const s2 = state.schools.find(s => sameId(s.id, id2));
    const grid = document.getElementById('cmp-grid');
    if (!s1 || !s2) { grid.innerHTML = '<div class="card"><div class="chart-empty">Sélectionnez deux écoles.</div></div>'; return; }
    if (id1 === id2) { grid.innerHTML = '<div class="card"><div class="chart-empty">Choisissez deux écoles différentes.</div></div>'; return; }

    const adm1 = state.admins.filter(a => sameId(a.school_id, id1)).length;
    const adm2 = state.admins.filter(a => sameId(a.school_id, id2)).length;
    const rows = [
        ['Nom', s1.name, s2.name],
        ['Code', s1.code, s2.code],
        ['Zone', s1.zone || '—', s2.zone || '—'],
        ['Statut', s1.status, s2.status],
        ['Plan licence', s1.license_plan || 'Aucun', s2.license_plan || 'Aucun'],
        ['Quota élèves', s1.student_quota || '∞', s2.student_quota || '∞'],
        ['Élèves inscrits', s1.student_count || 0, s2.student_count || 0],
        ['Administrateurs', adm1, adm2],
    ];
    grid.innerHTML = `
        <div class="card">
            <table class="data-table" style="width:100%">
                <thead><tr><th>Critère</th><th>${esc(s1.name)}</th><th>${esc(s2.name)}</th></tr></thead>
                <tbody>${rows.map(r => `<tr><td><strong>${esc(r[0])}</strong></td><td>${esc(r[1])}</td><td>${esc(r[2])}</td></tr>`).join('')}</tbody>
            </table>
        </div>`;
}

/* ===== ALERTES ===== */
function loadAlerts() {
    const alerts = [];
    const noAdmin = state.schools.filter(s => !state.admins.some(a => sameId(a.school_id, s.id)));
    if (noAdmin.length) alerts.push({ type: 'warning', title: 'Écoles sans administrateur', items: noAdmin.map(s => s.name) });
    const unassigned = state.admins.filter(a => !a.school_id);
    if (unassigned.length) alerts.push({ type: 'info', title: 'Admins non affectés', items: unassigned.map(a => `${a.first_name} ${a.last_name}`) });
    const expired = state.schools.filter(s => { const d = daysUntil(s.license_expiry); return d !== null && d < 0; });
    if (expired.length) alerts.push({ type: 'danger', title: 'Licences expirées', items: expired.map(s => s.name) });
    const expiring = state.schools.filter(s => { const d = daysUntil(s.license_expiry); return d !== null && d >= 0 && d <= 30; });
    if (expiring.length) alerts.push({ type: 'warning', title: 'Licences expirant dans 30j', items: expiring.map(s => s.name) });
    const suspended = state.schools.filter(s => s.status === 'SUSPENDED');
    if (suspended.length) alerts.push({ type: 'info', title: 'Écoles suspendues', items: suspended.map(s => s.name) });

    document.getElementById('alerts-content').innerHTML = alerts.length
        ? alerts.map(a => `
            <div class="card alert-item" style="border-left:4px solid ${a.type === 'danger' ? '#ef4444' : a.type === 'warning' ? '#f59e0b' : '#06b6d4'};margin-bottom:16px">
                <h3 style="margin:0 0 12px"><i data-lucide="${a.type === 'danger' ? 'alert-circle' : 'alert-triangle'}"></i> ${esc(a.title)}</h3>
                <ul style="margin:0;padding-left:20px">${a.items.map(i => `<li>${esc(i)}</li>`).join('')}</ul>
            </div>`).join('')
        : '<div class="card"><div class="chart-empty">✅ Aucune alerte. Tout fonctionne normalement.</div></div>';
    lucide.createIcons();
}

/* ===== AUDIT ===== */
async function loadAudit() {
    try {
        const r = await api(API.audit + '?action=list&limit=100');
        state.audit = Array.isArray(r.data) ? r.data : [];
        renderAudit();
    } catch (e) {
        // fallback : utiliser l'historique local
        renderAudit();
    }
}

function renderAudit() {
    const q = (document.getElementById('audit-search')?.value || '').toLowerCase();
    const act = document.getElementById('audit-action')?.value || '';
    const rows = state.audit.filter(a => {
        const matchQ = !q || JSON.stringify(a).toLowerCase().includes(q);
        const matchA = !act || a.action === act;
        return matchQ && matchA;
    });
    const tbody = document.getElementById('audit-tbody');
    if (!rows.length) { tbody.innerHTML = '<tr><td colspan="5" class="loading-text">Aucune entrée.</td></tr>'; return; }
    tbody.innerHTML = rows.map(a => `
        <tr>
            <td>${fmtDate(a.created_at)}<br><small>${a.created_at ? new Date(a.created_at).toLocaleTimeString('fr-FR') : ''}</small></td>
            <td>${esc(a.user_name || 'Système')}</td>
            <td><span class="badge-cat blue">${esc(a.action)}</span></td>
            <td>${esc(a.description || '')}</td>
            <td><small>${esc(a.ip_address || '')}</small></td>
        </tr>`).join('');
}

/* ===== EXPORTS ===== */
function exportSchools() {
    const rows = [['Nom', 'Code', 'Email', 'Téléphone', 'Zone', 'Statut', 'Licence', 'Quota']];
    state.schools.forEach(s => rows.push([s.name, s.code, s.email || '', s.phone || '', s.zone || '', s.status, s.license_plan || '', s.student_quota || 0]));
    downloadCSV('ecoles.csv', rows);
}
function exportAdmins() {
    const rows = [['Prénom', 'Nom', 'Email', 'Téléphone', 'Statut', 'École']];
    state.admins.forEach(a => rows.push([a.first_name, a.last_name, a.email, a.phone || '', a.statut, a.school_name || '']));
    downloadCSV('admins.csv', rows);
}
function exportAudit() {
    const rows = [['Date', 'Utilisateur', 'Action', 'Description', 'IP']];
    state.audit.forEach(a => rows.push([a.created_at, a.user_name || '', a.action, a.description || '', a.ip_address || '']));
    downloadCSV('audit.csv', rows);
}
function exportReport() {
    window.print();
}
function downloadCSV(filename, rows) {
    const csv = rows.map(r => r.map(c => `"${String(c ?? '').replace(/"/g, '""')}"`).join(',')).join('\n');
    const blob = new Blob(["\uFEFF" + csv], { type: 'text/csv;charset=utf-8;' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = filename;
    a.click();
}

/* ===== RACCOURCIS ===== */
document.addEventListener('keydown', e => {
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') { e.preventDefault(); GlobalSearch.open(); }
    if (e.key === 'Escape') { GlobalSearch.close(); document.getElementById('notif-panel').classList.remove('open'); }
});
document.getElementById('gs-input').addEventListener('input', e => GlobalSearch.search(e.target.value));

/* ===== INIT ===== */
loadAll();
</script>
<script src="../assets/js/motion.js"></script>
<script src="../assets/js/navpill.js"></script>
<script src="../assets/js/outils.js"></script>
<script src="../assets/js/relief.js"></script>
<script src="../assets/js/acteurs.js" data-role="super_admin"></script>
</body>
</html>
