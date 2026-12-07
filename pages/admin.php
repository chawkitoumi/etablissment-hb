<?php
require_once __DIR__ . '/../includes/auth.php';
protegerPage('ADMIN');

$isSuper  = ($_SESSION['role'] ?? '') === 'SUPER_ADMIN';
$fullName = htmlspecialchars(trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? '')), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - École Habib Bourguiba</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/themes.css">
    <link rel="stylesheet" href="../assets/css/components.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="admin-body">
<?php require_once __DIR__ . '/../includes/password_widget.php'; ?>

<!-- PALETTE DE RECHERCHE GLOBALE (Ctrl+K) -->
<div class="global-search-overlay" id="global-search-overlay">
    <div class="global-search-box">
        <div class="gs-input-wrap">
            <i data-lucide="search"></i>
            <input type="text" id="global-search-input" placeholder="Rechercher élève, classe, paiement, action…" autocomplete="off">
            <kbd>ESC</kbd>
        </div>
        <div class="gs-results" id="gs-results">
            <div class="gs-empty"><i data-lucide="sparkles"></i> Tapez pour rechercher dans toute la plateforme…</div>
        </div>
        <div class="gs-footer">
            <span><kbd>↑↓</kbd> Naviguer</span><span><kbd>↵</kbd> Ouvrir</span><span><kbd>ESC</kbd> Fermer</span>
        </div>
    </div>
</div>

<!-- PANNEAU NOTIFICATIONS -->
<div class="notif-panel" id="notif-panel">
    <div class="notif-header">
        <h3>Notifications</h3>
        <button class="btn-icon" onclick="Notif.markAllRead()"><i data-lucide="check-check"></i></button>
    </div>
    <div class="notif-list" id="notif-list"></div>
</div>

<div class="admin-layout">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="#" class="logo">
                <div class="logo-icon"><i data-lucide="graduation-cap"></i></div>
                <span class="logo-text">École Habib Bourguiba</span>
            </a>
        </div>
        <div class="sidebar-nav">
            <a href="#" class="nav-item active" data-target="dashboard"><i data-lucide="layout-dashboard"></i> Tableau de bord</a>
            <a href="#" class="nav-item" data-target="pending"><i data-lucide="shield-check"></i> Comptes en attente <span class="badge-count" id="b-pending" style="display:none">0</span></a>
            <a href="#" class="nav-item" data-target="prereg"><i data-lucide="user-plus"></i> Pré-inscriptions <span class="badge-count" id="b-prereg" style="display:none">0</span></a>
            <a href="#" class="nav-item" data-target="alerts"><i data-lucide="bell-ring"></i> Alertes <span class="badge-count" id="b-alerts" style="display:none">0</span></a>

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
            <a href="#" class="nav-item" data-target="timetable_grid"><i data-lucide="grid-3x3"></i> Vue grille EDT</a>

            <div class="nav-divider">Pédagogie</div>
            <a href="#" class="nav-item" data-target="evaluations"><i data-lucide="clipboard-check"></i> Évaluations</a>
            <a href="#" class="nav-item" data-target="report_cards"><i data-lucide="file-text"></i> Bulletins</a>
            <a href="#" class="nav-item" data-target="attendance"><i data-lucide="user-x"></i> Absences &amp; retards</a>
            <a href="#" class="nav-item" data-target="certificates"><i data-lucide="award"></i> Certificats</a>
            <a href="#" class="nav-item" data-target="stats"><i data-lucide="trending-up"></i> Statistiques avancées</a>

            <div class="nav-divider">Finances</div>
            <a href="#" class="nav-item" data-target="payments"><i data-lucide="wallet"></i> Paiements</a>
            <a href="#" class="nav-item" data-target="add_payment"><i data-lucide="plus-circle"></i> Nouveau paiement</a>
            <a href="#" class="nav-item" data-target="fees"><i data-lucide="receipt"></i> Frais de scolarité</a>
            <a href="#" class="nav-item" data-target="unpaid"><i data-lucide="alert-triangle"></i> Impayés <span class="badge-count" id="b-unpaid" style="display:none">0</span></a>

            <div class="nav-divider">Administration</div>
            <a href="#" class="nav-item" data-target="announcements"><i data-lucide="megaphone"></i> Annonces</a>
            <a href="#" class="nav-item" data-target="messages"><i data-lucide="message-square"></i> Messagerie <span class="badge-count" data-unread-badge style="display:none">0</span></a>
            <a href="#" class="nav-item" data-target="reclamations"><i data-lucide="clipboard-list"></i> Réclamations</a>
            <a href="#" class="nav-item" data-target="contact"><i data-lucide="inbox"></i> Messages du site <span class="badge-count" id="b-contact" style="display:none">0</span></a>
            <a href="#" class="nav-item" data-target="emails"><i data-lucide="mail"></i> Notifications e-mail</a>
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
            <div class="topbar-left">
                <button class="mobile-toggle" id="mobile-toggle"><i data-lucide="menu"></i></button>
                <h2 id="page-title">Tableau de bord</h2>
            </div>
            <div class="topbar-right">
                <button class="btn-icon topbar-search-btn" onclick="GlobalSearch.open()" title="Rechercher (Ctrl+K)">
                    <i data-lucide="search"></i>
                </button>
                <button class="btn-icon" onclick="Theme.toggle()" title="Changer thème">
                    <i data-lucide="sun-moon" id="theme-icon"></i>
                </button>
                <button class="btn-icon notif-bell" onclick="Notif.toggle()" title="Notifications">
                    <i data-lucide="bell"></i>
                    <span class="notif-dot" id="notif-dot" style="display:none"></span>
                </button>
                <?php if ($isSuper): ?><select id="school-select" title="École cible" style="min-width:190px"></select><?php endif; ?>
                <div class="user-profile">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($fullName ?: 'Admin') ?>&background=7c3aed&color=fff" alt="">
                    <span><?= $fullName ?: 'Direction' ?></span>
                </div>
            </div>
        </header>

        <div class="content-wrapper">

            <!-- ============ DASHBOARD AMÉLIORÉ ============ -->
            <div class="view-section active" id="view-dashboard">
                <div class="hero">
                    <div>
                        <h1 id="dash-hello">Centre de commande</h1>
                        <p>Pilotez votre établissement en un coup d'œil.</p>
                    </div>
                    <div id="dash-chips" style="display:flex;gap:10px;flex-wrap:wrap"></div>
                </div>
                <div class="kpi-grid" id="dash-kpis"></div>

                <div class="grid-2-1">
                    <div class="card">
                        <div class="panel-title">
                            <h3>Trésorerie mensuelle</h3>
                            <small id="dash-year"></small>
                        </div>
                        <div id="dash-cash"></div>
                    </div>
                    <div class="card">
                        <div class="panel-title"><h3>À traiter</h3></div>
                        <div class="todo-list" id="dash-todo"></div>
                    </div>
                </div>

                <div class="grid-3">
                    <div class="card">
                        <div class="panel-title"><h3>Moyenne par classe</h3><small>/ 20</small></div>
                        <div id="dash-avg"></div>
                    </div>
                    <div class="card">
                        <div class="panel-title"><h3>Répartition des comptes</h3></div>
                        <div id="dash-roles"></div>
                    </div>
                    <div class="card">
                        <div class="panel-title"><h3>Réussite &amp; recouvrement</h3></div>
                        <div id="dash-rings" style="display:flex;gap:22px;justify-content:center;flex-wrap:wrap"></div>
                    </div>
                </div>

                <div class="grid-3">
                    <div class="card">
                        <div class="panel-title"><h3>Absences &amp; retards</h3><small>6 mois</small></div>
                        <div id="dash-abs"></div>
                    </div>
                    <div class="card">
                        <div class="panel-title"><h3>Élèves par classe</h3></div>
                        <div id="dash-classes"></div>
                    </div>
                    <div class="card">
                        <div class="panel-title"><h3>Garçons / filles</h3></div>
                        <div id="dash-sex"></div>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="card">
                        <div class="panel-title">
                            <h3>Dernières actions</h3>
                            <a href="#" class="link-sm" onclick="goTo('audit');return false;">Journal complet</a>
                        </div>
                        <div class="timeline" id="dash-activity"></div>
                    </div>
                    <div class="card">
                        <div class="panel-title">
                            <h3>Derniers paiements</h3>
                            <a href="#" class="link-sm" onclick="goTo('payments');return false;">Tout voir</a>
                        </div>
                        <div class="dash-list" id="dash-payments"></div>
                    </div>
                </div>
            </div>

            <!-- ============ ALERTES ============ -->
            <div class="view-section" id="view-alerts">
                <div class="page-header">
                    <div>
                        <h1>Alertes intelligentes</h1>
                        <p>Détection automatique des situations à surveiller.</p>
                    </div>
                    <button class="btn btn-outline" onclick="loadAlerts()"><i data-lucide="refresh-cw"></i> Actualiser</button>
                </div>
                <div class="kpi-grid" id="alerts-kpis"></div>
                <div id="alerts-content"></div>
            </div>

            <!-- ============ COMPTES EN ATTENTE ============ -->
            <div class="view-section" id="view-pending">
                <div class="page-header">
                    <div>
                        <h1>Comptes en attente</h1>
                        <p>Demandes d'inscription à valider (enseignants, parents, élèves, comptables).</p>
                    </div>
                    <button class="btn btn-primary" onclick="bulkDecide('approve')"><i data-lucide="check-check"></i> Approuver la sélection</button>
                </div>
                <div class="card table-card" id="pending-table"></div>
            </div>

            <!-- ============ PRÉ-INSCRIPTIONS ============ -->
            <div class="view-section" id="view-prereg">
                <div class="page-header">
                    <div>
                        <h1>Pré-inscriptions</h1>
                        <p>Demandes d'inscription d'enfants déposées par les parents.</p>
                    </div>
                </div>
                <div class="card table-card" id="prereg-table"></div>
            </div>

            <!-- ============ VUE GÉNÉRIQUE CRUD ============ -->
            <div class="view-section" id="view-generic">
                <div class="page-header">
                    <div><h1 id="g-title"></h1><p id="g-sub"></p></div>
                    <div style="display:flex;gap:10px">
                        <button class="btn btn-outline" id="g-export"><i data-lucide="download"></i> CSV</button>
                        <button class="btn btn-primary" id="g-add"><i data-lucide="plus"></i> Ajouter</button>
                    </div>
                </div>
                <div class="toolbar">
                    <input type="search" id="g-search" placeholder="Rechercher…">
                    <select id="g-filter" style="display:none"></select>
                </div>
                <div class="card table-card" id="g-table"></div>
            </div>

            <!-- ============ NOUVEAU PAIEMENT ============ -->
            <div class="view-section" id="view-add_payment">
                <div class="page-header">
                    <div>
                        <h1>Enregistrer un paiement</h1>
                        <p>Saisie rapide d'un encaissement avec génération du reçu.</p>
                    </div>
                </div>
                <div class="grid-2">
                    <div class="card" style="padding:20px">
                        <form id="add-payment-form">
                            <div class="form-group">
                                <label>Élève <span class="req">*</span></label>
                                <select id="ap-student" required></select>
                            </div>
                            <div class="grid-2" style="gap:12px">
                                <div class="form-group">
                                    <label>Montant (TND) <span class="req">*</span></label>
                                    <input type="number" id="ap-amount" step="0.001" min="0" required placeholder="0.000">
                                </div>
                                <div class="form-group">
                                    <label>Mode de paiement <span class="req">*</span></label>
                                    <select id="ap-mode" required>
                                        <option value="ESPECES">Espèces</option>
                                        <option value="CHEQUE">Chèque</option>
                                        <option value="VIREMENT">Virement</option>
                                        <option value="MOBILE_MONEY">Mobile money (D17, Flouci…)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="grid-2" style="gap:12px">
                                <div class="form-group">
                                    <label>Date de paiement</label>
                                    <input type="date" id="ap-date" required>
                                </div>
                                <div class="form-group">
                                    <label>Référence (chèque/virement)</label>
                                    <input type="text" id="ap-ref" placeholder="N° chèque, référence…">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Type de frais</label>
                                <select id="ap-type">
                                    <option value="SCOLARITE">Scolarité</option>
                                    <option value="INSCRIPTION">Inscription</option>
                                    <option value="CANTINE">Cantine</option>
                                    <option value="TRANSPORT">Transport</option>
                                    <option value="AUTRE">Autre</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Note (optionnel)</label>
                                <textarea id="ap-note" rows="2" placeholder="Commentaire…"></textarea>
                            </div>
                            <div class="form-actions">
                                <button type="button" class="btn btn-outline" onclick="goTo('payments')">Annuler</button>
                                <button type="submit" class="btn btn-primary"><i data-lucide="save"></i> Enregistrer & générer reçu</button>
                            </div>
                        </form>
                    </div>
                    <div class="card" style="padding:20px">
                        <div class="panel-title"><h3>Solde de l'élève</h3></div>
                        <div id="ap-solde" class="solde-panel">
                            <div class="chart-empty">Sélectionnez un élève pour voir son solde.</div>
                        </div>
                        <div class="panel-title" style="margin-top:20px"><h3>Derniers paiements</h3></div>
                        <div id="ap-history" class="dash-list"><div class="chart-empty">—</div></div>
                    </div>
                </div>
            </div>

            <!-- ============ FRAIS DE SCOLARITÉ ============ -->
            <div class="view-section" id="view-fees">
                <div class="page-header">
                    <div>
                        <h1>Frais de scolarité</h1>
                        <p>Configuration des frais par niveau et par année scolaire.</p>
                    </div>
                    <button class="btn btn-primary" onclick="openFeeForm(null)"><i data-lucide="plus"></i> Nouveau frais</button>
                </div>
                <div class="card table-card" id="fees-table"></div>
            </div>

            <!-- ============ IMPAYÉS ============ -->
            <div class="view-section" id="view-unpaid">
                <div class="page-header">
                    <div>
                        <h1>Élèves avec impayés</h1>
                        <p>Suivi des soldes non réglés, relances et échéanciers.</p>
                    </div>
                    <button class="btn btn-outline" onclick="exportUnpaid()"><i data-lucide="download"></i> Exporter CSV</button>
                </div>
                <div class="kpi-grid" id="unpaid-kpis"></div>
                <div class="toolbar">
                    <input type="search" id="unpaid-search" placeholder="Rechercher élève…" oninput="renderUnpaid()">
                    <select id="unpaid-class" onchange="renderUnpaid()"><option value="">Toutes classes</option></select>
                </div>
                <div class="card table-card" id="unpaid-table"></div>
            </div>

            <!-- ============ VUE GRILLE EDT ============ -->
            <div class="view-section" id="view-timetable_grid">
                <div class="page-header">
                    <div>
                        <h1>Emploi du temps — Vue grille</h1>
                        <p>Planning hebdomadaire par classe, détection automatique des conflits.</p>
                    </div>
                    <select id="ttg-class" onchange="loadTimetableGrid()"></select>
                </div>
                <div class="card" style="padding:16px">
                    <div id="ttg-grid"></div>
                </div>
            </div>

            <!-- ============ STATISTIQUES AVANCÉES ============ -->
            <div class="view-section" id="view-stats">
                <div class="page-header">
                    <div>
                        <h1>Statistiques avancées</h1>
                        <p>Analyses comparatives, prévisions et indicateurs de performance.</p>
                    </div>
                    <select id="stats-period" onchange="loadStats()">
                        <option value="">Toute l'année</option>
                        <option value="T1">1er trimestre</option>
                        <option value="T2">2ème trimestre</option>
                        <option value="T3">3ème trimestre</option>
                    </select>
                </div>
                <div class="kpi-grid" id="stats-kpis"></div>
                <div class="grid-2">
                    <div class="card"><div class="panel-title"><h3>Évolution des inscriptions</h3></div><div id="stats-enroll"></div></div>
                    <div class="card"><div class="panel-title"><h3>Recouvrement par mois</h3></div><div id="stats-recovery"></div></div>
                </div>
                <div class="grid-2">
                    <div class="card"><div class="panel-title"><h3>Performance par matière</h3></div><div id="stats-subjects"></div></div>
                    <div class="card"><div class="panel-title"><h3>Top / Flop classes</h3></div><div id="stats-classes"></div></div>
                </div>
                <div class="card">
                    <div class="panel-title"><h3>⚠️ Élèves à risque de décrochage</h3></div>
                    <div id="stats-risk"></div>
                </div>
            </div>

            <!-- ============ ÉVALUATIONS ============ -->
            <div class="view-section" id="view-evaluations">
                <div class="page-header">
                    <div>
                        <h1>Évaluations</h1>
                        <p>Toutes les évaluations de l'établissement (créées par les enseignants).</p>
                    </div>
                </div>
                <div class="card table-card" id="eval-table"></div>
            </div>

            <!-- ============ BULLETINS ============ -->
            <div class="view-section" id="view-report_cards">
                <div class="page-header">
                    <div>
                        <h1>Bulletins</h1>
                        <p>Génération automatique à partir des notes, avec classement et mention.</p>
                    </div>
                </div>
                <div class="card" style="padding:16px;margin-bottom:16px">
                    <div class="toolbar" style="margin:0">
                        <strong>Générer les bulletins d'une classe :</strong>
                        <select id="rc-class"></select>
                        <select id="rc-tri"><option>T1</option><option>T2</option><option>T3</option></select>
                        <button class="btn btn-primary btn-sm" onclick="generateClass()"><i data-lucide="wand-2"></i> Générer</button>
                    </div>
                </div>
                <div class="toolbar">
                    <select id="rc-filter-class" onchange="loadReportCards()"></select>
                    <select id="rc-filter-tri" onchange="loadReportCards()">
                        <option value="">Tous trimestres</option><option>T1</option><option>T2</option><option>T3</option>
                    </select>
                </div>
                <div class="card table-card" id="rc-table"></div>
                <div id="rc-detail" style="margin-top:16px"></div>
            </div>

            <!-- ============ PAIEMENTS ============ -->
            <div class="view-section" id="view-payments">
                <div class="page-header">
                    <div>
                        <h1>Paiements</h1>
                        <p>Suivi des encaissements, reçus et historique complet.</p>
                    </div>
                    <div style="display:flex;gap:10px">
                        <button class="btn btn-outline" onclick="exportPayments()"><i data-lucide="download"></i> CSV</button>
                        <button class="btn btn-primary" onclick="goTo('add_payment')"><i data-lucide="plus"></i> Nouveau paiement</button>
                    </div>
                </div>
                <div class="toolbar">
                    <input type="search" id="pay-search" placeholder="Rechercher élève, reçu…" oninput="renderPayments()">
                    <select id="pay-mode" onchange="renderPayments()">
                        <option value="">Tous modes</option>
                        <option value="ESPECES">Espèces</option>
                        <option value="CHEQUE">Chèque</option>
                        <option value="VIREMENT">Virement</option>
                        <option value="CARTE">Carte</option>
                    </select>
                    <select id="pay-status" onchange="renderPayments()">
                        <option value="">Tous statuts</option>
                        <option value="VALIDE">Validé</option>
                        <option value="ANNULE">Annulé</option>
                    </select>
                </div>
                <div class="card table-card" id="pay-table"></div>
            </div>

            <!-- ============ MESSAGERIE ============ -->
            <div class="view-section" id="view-messages">
                <div class="page-header"><div><h1>Messagerie</h1></div></div>
                <div id="msg-root"></div>
            </div>

            <!-- ============ E-MAILS ============ -->
            <div class="view-section" id="view-emails">
                <div class="page-header">
                    <div>
                        <h1>Notifications e-mail</h1>
                        <p>Chaque événement important (compte approuvé, paiement, absence, note, bulletin, annonce…) envoie automatiquement un e-mail.</p>
                    </div>
                </div>
                <div class="kpi-grid" id="em-kpis"></div>
                <div class="card" style="padding:16px;margin-bottom:16px">
                    <div class="toolbar" style="margin:0">
                        <strong>Envoyer un e-mail de test :</strong>
                        <input type="email" id="em-test" placeholder="votre@email.com" style="min-width:240px">
                        <button class="btn btn-primary btn-sm" onclick="sendTestMail()"><i data-lucide="send"></i> Envoyer</button>
                    </div>
                    <p id="em-hint" style="margin:10px 0 0;font-size:13px;color:var(--text-2)"></p>
                </div>
                <div class="toolbar">
                    <input type="search" id="em-q" placeholder="Rechercher destinataire / objet…" oninput="loadEmails()">
                    <select id="em-status" onchange="loadEmails()">
                        <option value="">Tous statuts</option><option value="SENT">Envoyés</option><option value="FAILED">Échecs</option>
                        <option value="SIMULE">Simulés</option><option value="PENDING">En attente</option>
                    </select>
                </div>
                <div class="card table-card" id="em-table"></div>
            </div>

            <!-- ============ ABSENCES & RETARDS ============ -->
            <div class="view-section" id="view-attendance">
                <div class="page-header">
                    <div>
                        <h1>Absences &amp; retards</h1>
                        <p>Suivi de l'assiduité de toute l'école : filtrer, justifier, saisir une absence.</p>
                    </div>
                    <div style="display:flex;gap:10px">
                        <button class="btn btn-outline" onclick="exportAttendance()"><i data-lucide="download"></i> CSV</button>
                        <button class="btn btn-primary" onclick="openAttForm()"><i data-lucide="plus"></i> Saisir une absence</button>
                    </div>
                </div>
                <div class="kpi-grid" id="att-kpis"></div>
                <div class="toolbar">
                    <select id="att-class" onchange="loadAttendance()"><option value="">Toutes classes</option></select>
                    <select id="att-type" onchange="loadAttendance()"><option value="">Absences + retards</option><option value="ABSENT">Absences</option><option value="RETARD">Retards</option></select>
                    <select id="att-just" onchange="loadAttendance()"><option value="">Justifiées ou non</option><option value="0">Non justifiées</option><option value="1">Justifiées</option></select>
                    <input type="date" id="att-from" onchange="loadAttendance()" title="Du">
                    <input type="date" id="att-to" onchange="loadAttendance()" title="Au">
                </div>
                <div class="grid-2-1">
                    <div class="card table-card" id="att-table"></div>
                    <div class="card"><div class="panel-title"><h3>Élèves les plus absents</h3></div><div id="att-top"></div></div>
                </div>
            </div>

            <!-- ============ CERTIFICATS ============ -->
            <div class="view-section" id="view-certificates">
                <div class="page-header">
                    <div>
                        <h1>Certificats &amp; attestations</h1>
                        <p>Délivrez des documents officiels numérotés (scolarité, inscription, réussite, assiduité, conduite) et imprimez-les.</p>
                    </div>
                    <button class="btn btn-primary" onclick="openCertForm()"><i data-lucide="file-plus"></i> Nouveau certificat</button>
                </div>
                <div class="kpi-grid" id="cert-kpis"></div>
                <div class="toolbar">
                    <input type="search" id="cert-search" placeholder="Rechercher élève, numéro…" oninput="renderCerts()">
                    <select id="cert-type-filter" onchange="renderCerts()"><option value="">Tous les types</option></select>
                    <select id="cert-status-filter" onchange="renderCerts()"><option value="">Tous statuts</option><option value="VALIDE">Valides</option><option value="ANNULE">Annulés</option></select>
                </div>
                <div class="card table-card" id="cert-table"></div>
            </div>

            <!-- ============ MESSAGES DU SITE ============ -->
            <div class="view-section" id="view-contact">
                <div class="page-header">
                    <div>
                        <h1>Messages du site</h1>
                        <p>Demandes envoyées depuis le formulaire de contact de la page d'accueil.</p>
                    </div>
                </div>
                <div class="card table-card" id="contact-table"></div>
            </div>

            <!-- ============ JOURNAL ============ -->
            <div class="view-section" id="view-audit">
                <div class="page-header">
                    <div>
                        <h1>Journal d'activité</h1>
                        <p>Toutes les actions effectuées sur la plateforme (création, modification, suppression, validation…).</p>
                    </div>
                    <button class="btn btn-outline" onclick="exportAudit()"><i data-lucide="download"></i> Exporter CSV</button>
                </div>
                <div class="toolbar">
                    <input type="search" id="au-q" placeholder="Rechercher…">
                    <select id="au-action">
                        <option value="">Toutes actions</option><option value="CREATE">Création</option><option value="UPDATE">Modification</option>
                        <option value="DELETE">Suppression</option><option value="APPROVE">Validation</option><option value="REJECT">Rejet</option>
                        <option value="GENERATE">Génération</option><option value="CANCEL">Annulation</option>
                        <option value="LOGIN">Connexion</option><option value="REGISTER">Inscription</option>
                        <option value="PAYMENT">Paiement</option>
                    </select>
                    <select id="au-role">
                        <option value="">Tous rôles</option><option value="ADMIN">Admin</option><option value="COMPTABLE">Comptable</option>
                        <option value="ENSEIGNANT">Enseignant</option><option value="PARENT">Parent</option><option value="ELEVE">Élève</option>
                    </select>
                    <input type="date" id="au-from" title="Du">
                    <input type="date" id="au-to" title="Au">
                    <button class="btn btn-primary btn-sm" onclick="loadAudit(0)">Filtrer</button>
                </div>
                <div class="card table-card" id="au-table"></div>
                <div class="toolbar" style="justify-content:center;margin-top:12px">
                    <button class="btn btn-outline btn-sm" id="au-prev">← Précédent</button>
                    <span id="au-page"></span>
                    <button class="btn btn-outline btn-sm" id="au-next">Suivant →</button>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- ============ MODALES ============ -->
<div class="modal-overlay" id="g-modal">
    <div class="modal-content">
        <button class="modal-close" onclick="UI.closeModal('g-modal')"><i data-lucide="x"></i></button>
        <h2 id="g-modal-title"></h2>
        <form id="g-form">
            <div id="g-fields"></div>
            <div class="form-actions">
                <button type="button" class="btn btn-outline" onclick="UI.closeModal('g-modal')">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="pre-modal">
    <div class="modal-content">
        <button class="modal-close" onclick="UI.closeModal('pre-modal')"><i data-lucide="x"></i></button>
        <h2>Accepter l'inscription</h2>
        <p style="margin-bottom:12px">Enfant : <strong id="pre-name"></strong></p>
        <div class="form-group"><label>Classe d'affectation</label><select id="pre-class"></select></div>
        <div class="form-actions">
            <button class="btn btn-outline" onclick="UI.closeModal('pre-modal')">Annuler</button>
            <button class="btn btn-primary" onclick="confirmPre()">Accepter et créer le dossier</button>
        </div>
    </div>
</div>

<!-- Modale frais -->
<div class="modal-overlay" id="fee-modal">
    <div class="modal-content">
        <button class="modal-close" onclick="UI.closeModal('fee-modal')"><i data-lucide="x"></i></button>
        <h2 id="fee-modal-title">Nouveau frais</h2>
        <form id="fee-form">
            <div class="form-group"><label>Niveau <span class="req">*</span></label><select id="fee-niveau" required></select></div>
            <div class="form-group"><label>Année scolaire <span class="req">*</span></label><input type="text" id="fee-annee" placeholder="2024-2025" required></div>
            <div class="grid-2" style="gap:12px">
                <div class="form-group"><label>Frais inscription (TND)</label><input type="number" id="fee-inscription" step="0.001" min="0" value="0"></div>
                <div class="form-group"><label>Frais scolarité annuel (TND)</label><input type="number" id="fee-scolarite" step="0.001" min="0" value="0"></div>
            </div>
            <div class="form-group"><label>Nombre d'échéances</label>
                <select id="fee-echeances">
                    <option value="1">1 (paiement annuel)</option>
                    <option value="3" selected>3 (trimestres)</option>
                    <option value="10">10 (mensuel)</option>
                </select>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-outline" onclick="UI.closeModal('fee-modal')">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- Modale reçu -->
<!-- ============ MODALE : FICHE ÉLÈVE ============ -->
<div class="modal-overlay" id="profile-modal">
    <div class="modal-content modal-lg">
        <button class="modal-close" onclick="UI.closeModal('profile-modal')"><i data-lucide="x"></i></button>
        <div id="profile-content"></div>
        <div class="form-actions">
            <button class="btn btn-outline" onclick="UI.closeModal('profile-modal')">Fermer</button>
            <button class="btn btn-primary" id="profile-cert-btn"><i data-lucide="file-plus"></i> Délivrer un certificat</button>
        </div>
    </div>
</div>

<!-- ============ MODALE : NOUVEAU CERTIFICAT ============ -->
<div class="modal-overlay" id="cert-modal">
    <div class="modal-content">
        <button class="modal-close" onclick="UI.closeModal('cert-modal')"><i data-lucide="x"></i></button>
        <h2 style="margin-bottom:16px">Délivrer un certificat</h2>
        <form id="cert-form">
            <div class="form-group"><label>Élève <span class="req">*</span></label><select id="cert-student" required></select></div>
            <div class="form-group"><label>Type de document <span class="req">*</span></label><div class="cert-type-grid" id="cert-types"></div></div>
            <div class="grid-2" style="gap:12px">
                <div class="form-group"><label>Date d'émission</label><input type="date" id="cert-date"></div>
                <div class="form-group"><label>Motif / destinataire</label><input type="text" id="cert-motif" maxlength="200" placeholder="Ex. dossier de bourse, CNAM…"></div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-outline" onclick="UI.closeModal('cert-modal')">Annuler</button>
                <button type="submit" class="btn btn-primary"><i data-lucide="check"></i> Émettre et aperçu</button>
            </div>
        </form>
    </div>
</div>

<!-- ============ MODALE : APERÇU CERTIFICAT ============ -->
<div class="modal-overlay" id="cert-preview-modal">
    <div class="modal-content modal-lg">
        <button class="modal-close" onclick="UI.closeModal('cert-preview-modal')"><i data-lucide="x"></i></button>
        <div id="cert-preview"></div>
        <div class="form-actions">
            <button class="btn btn-outline" onclick="UI.closeModal('cert-preview-modal')">Fermer</button>
            <button class="btn btn-primary" onclick="printCert()"><i data-lucide="printer"></i> Imprimer</button>
        </div>
    </div>
</div>

<!-- ============ MODALE : SAISIE D'ABSENCE ============ -->
<div class="modal-overlay" id="att-modal">
    <div class="modal-content">
        <button class="modal-close" onclick="UI.closeModal('att-modal')"><i data-lucide="x"></i></button>
        <h2 style="margin-bottom:16px">Saisir une absence / un retard</h2>
        <form id="att-form">
            <div class="form-group"><label>Élève <span class="req">*</span></label><select id="att-student" required></select></div>
            <div class="grid-2" style="gap:12px">
                <div class="form-group"><label>Date</label><input type="date" id="att-date" required></div>
                <div class="form-group"><label>Type</label><select id="att-kind"><option value="ABSENT">Absence</option><option value="RETARD">Retard</option></select></div>
            </div>
            <div class="form-group"><label>Motif</label><input type="text" id="att-motif" maxlength="200" placeholder="Facultatif"></div>
            <label class="checkbox-label"><input type="checkbox" id="att-justified"> Déjà justifiée</label>
            <div class="form-actions"><button type="button" class="btn btn-outline" onclick="UI.closeModal('att-modal')">Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="receipt-modal">
    <div class="modal-content modal-receipt">
        <button class="modal-close" onclick="UI.closeModal('receipt-modal')"><i data-lucide="x"></i></button>
        <div id="receipt-content"></div>
        <div class="form-actions" style="margin-top:16px">
            <button class="btn btn-outline" onclick="UI.closeModal('receipt-modal')">Fermer</button>
            <button class="btn btn-primary" onclick="window.print()"><i data-lucide="printer"></i> Imprimer</button>
        </div>
    </div>
</div>

<script src="../assets/js/common.js"></script>
<script src="../assets/js/charts.js"></script>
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

/* ============================================================
   THÈME CLAIR/SOMBRE
   ============================================================ */
const Theme = {
    init() {
        const saved = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-theme', saved);
        this.updateIcon(saved);
    },
    toggle() {
        const cur = document.documentElement.getAttribute('data-theme');
        const next = cur === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        localStorage.setItem('theme', next);
        this.updateIcon(next);
    },
    updateIcon(t) {
        const i = document.getElementById('theme-icon');
        if (i) { i.setAttribute('data-lucide', t === 'dark' ? 'sun' : 'moon'); UI.icons(); }
    }
};

/* ============================================================
   NOTIFICATIONS
   ============================================================ */
const Notif = {
    items: [],
    async load() {
        try {
            const k = (await api(A + 'dashboard.php')).kpis;
            this.items = [];
            if (k.comptes_en_attente > 0) this.items.push({ icon: 'shield-check', title: 'Comptes à valider', desc: k.comptes_en_attente + ' demande(s) en attente', target: 'pending', color: '#7c3aed' });
            if (k.preinscriptions_en_attente > 0) this.items.push({ icon: 'user-plus', title: 'Pré-inscriptions', desc: k.preinscriptions_en_attente + ' demande(s) à traiter', target: 'prereg', color: '#f59e0b' });
            if (k.absences_semaine > 0) this.items.push({ icon: 'user-x', title: 'Absences cette semaine', desc: k.absences_semaine + ' absence(s) non justifiée(s)', target: 'alerts', color: '#ef4444' });
            if (k.reclamations_ouvertes > 0) this.items.push({ icon: 'clipboard-list', title: 'Réclamations ouvertes', desc: k.reclamations_ouvertes + ' réclamation(s)', target: 'reclamations', color: '#a78bfa' });
            this.render();
            document.getElementById('notif-dot').style.display = this.items.length ? '' : 'none';
            document.getElementById('b-alerts').style.display = this.items.length ? '' : 'none';
            document.getElementById('b-alerts').textContent = this.items.length;
        } catch (e) {}
    },
    render() {
        const el = document.getElementById('notif-list');
        if (!this.items.length) { el.innerHTML = '<div class="chart-empty">Aucune nouvelle notification.</div>'; return; }
        el.innerHTML = this.items.map(n => `
            <div class="notif-item" onclick="Notif.goto('${n.target}')">
                <div class="notif-icon" style="background:${n.color}20;color:${n.color}"><i data-lucide="${n.icon}"></i></div>
                <div class="notif-body"><h4>${esc(n.title)}</h4><p>${esc(n.desc)}</p></div>
            </div>`).join('');
        UI.icons();
    },
    toggle() { document.getElementById('notif-panel').classList.toggle('open'); },
    goto(t) { document.getElementById('notif-panel').classList.remove('open'); goTo(t); },
    markAllRead() { this.items = []; this.render(); document.getElementById('notif-dot').style.display = 'none'; }
};

/* ============================================================
   RECHERCHE GLOBALE
   ============================================================ */
const GlobalSearch = {
    open() {
        document.getElementById('global-search-overlay').classList.add('open');
        setTimeout(() => document.getElementById('global-search-input').focus(), 100);
    },
    close() { document.getElementById('global-search-overlay').classList.remove('open'); },
    async search(q) {
        if (!q || q.length < 2) return;
        const el = document.getElementById('gs-results');
        el.innerHTML = '<div class="gs-empty">Recherche…</div>';
        try {
            const [students, classes, payments] = await Promise.all([
                api(A + 'list_students.php').catch(() => []),
                api(A + 'classes.php').catch(() => []),
                api(A + 'payments.php').catch(() => [])
            ]);
            const ql = q.toLowerCase();
            const res = [];
            students.filter(s => (s.prenom + ' ' + s.nom + ' ' + (s.matricule || '')).toLowerCase().includes(ql))
                .slice(0, 5).forEach(s => res.push({ icon: 'graduation-cap', title: `${s.prenom} ${s.nom}`, desc: `Élève · ${s.classe_nom || 'Sans classe'}`, target: 'list_students' }));
            classes.filter(c => c.nom.toLowerCase().includes(ql))
                .slice(0, 3).forEach(c => res.push({ icon: 'school', title: c.nom, desc: `Classe · ${c.effectif || 0} élèves`, target: 'classes' }));
            payments.filter(p => (p.eleve + ' ' + p.recu_numero).toLowerCase().includes(ql))
                .slice(0, 3).forEach(p => res.push({ icon: 'wallet', title: p.recu_numero, desc: `${p.eleve} · ${fmtTND(p.montant)}`, target: 'payments' }));
            if (!res.length) { el.innerHTML = '<div class="gs-empty">Aucun résultat.</div>'; return; }
            el.innerHTML = res.map(r => `
                <div class="gs-item" onclick="GlobalSearch.goto('${r.target}')">
                    <i data-lucide="${r.icon}"></i>
                    <div><strong>${esc(r.title)}</strong><br><small>${esc(r.desc)}</small></div>
                </div>`).join('');
            UI.icons();
        } catch (e) { el.innerHTML = '<div class="gs-empty">Erreur de recherche.</div>'; }
    },
    goto(t) { this.close(); goTo(t); }
};

/* ============================================================
   LISTES DE RÉFÉRENCE
   ============================================================ */
const REF = {
    classes: async () => (await api(A + 'classes.php')).map(c => ({ v: c.id, l: c.nom })),
    parents: async () => (await api(A + 'users.php?action=get_parents')).map(p => ({ v: p.id, l: `${p.prenom} ${p.nom}` })),
    niveaux: async () => (await api(A + 'accounting.php?action=niveaux')).map(n => ({ v: n.id, l: n.libelle })),
    subjects: async () => (await api(A + 'subjects.php')).map(s => ({ v: s.id, l: s.nom })),
    rooms: async () => (await api(A + 'rooms.php')).map(r => ({ v: r.id, l: r.nom })),
    teachers: async () => (await api(A + 'list_teachers.php')).map(t => ({ v: t.profile_id, l: `${t.prenom} ${t.nom}` })),
    students: async () => (await api(A + 'list_students.php')).map(s => ({ v: s.profile_id, l: `${s.prenom} ${s.nom}` + (s.classe_nom ? ' — ' + s.classe_nom : '') })),
};
async function ref(name) { return REF[name](); }

/* ============================================================
   ENTITÉS CRUD
   ============================================================ */
const avatar = (p, n, sub) => `<div style="display:flex;align-items:center;gap:10px"><img src="https://ui-avatars.com/api/?name=${encodeURIComponent((p || '') + ' ' + (n || ''))}&background=7c3aed&color=fff&size=36" style="width:36px;height:36px;border-radius:50%" alt=""><div><strong>${esc((p || '') + ' ' + (n || ''))}</strong>${sub ? `<br><small style="color:var(--text-muted)">${esc(sub)}</small>` : ''}</div></div>`;

const ENT = {
    users: {
        title: 'Utilisateurs', sub: 'Tous les comptes de la plateforme.', api: 'users.php', idKey: 'id',
        filter: { k: 'role', opts: Object.entries(ROLES).filter(([k]) => k !== 'SUPER_ADMIN') },
        cols: [
            { h: 'Utilisateur', r: u => avatar(u.prenom, u.nom, u.email) },
            { h: 'Rôle', r: u => `<span class="badge-cat">${esc(ROLES[u.role] || u.role)}</span>` },
            { h: 'Téléphone', r: u => esc(u.telephone || '—') },
            { h: 'Statut', r: u => badge(u.statut) }
        ],
        fields: () => [
            { k: 'nom', l: 'Nom', req: 1 }, { k: 'prenom', l: 'Prénom' },
            { k: 'email', l: 'Email', t: 'email', req: 1 }, { k: 'telephone', l: 'Téléphone', t: 'tel' },
            { k: 'role', l: 'Rôle', t: 'select', req: 1, createOnly: 1, opts: Object.entries(ROLES).filter(([k]) => !['SUPER_ADMIN', ...(IS_SUPER ? [] : ['ADMIN'])].includes(k)).map(([v, l]) => ({ v, l })) },
            { k: 'statut', l: 'Statut', t: 'select', opts: STATUTS.map(v => ({ v, l: v })) },
            { k: 'password', l: 'Mot de passe (vide = auto)', t: 'password', createOnly: 1 },
            { k: 'specialite', l: 'Spécialité', showIf: f => f.role === 'ENSEIGNANT', createOnly: 1 },
            { k: 'class_id', l: 'Classe (élève)', t: 'select', ref: 'classes', showIf: f => f.role === 'ELEVE', createOnly: 1 },
            { k: 'parent_id', l: 'Parent (élève)', t: 'select', ref: 'parents', showIf: f => f.role === 'ELEVE', createOnly: 1 },
        ],
        editBody: (r, b) => ({ ...b, id: r.id })
    },
    list_students: {
        title: 'Dossiers élèves', sub: 'Chaque élève avec sa classe et son parent.', api: 'list_students.php', idKey: 'profile_id',
        filter: { k: 'class_id', ref: 'classes', label: 'Toutes les classes' },
        cols: [
            { h: 'Élève', r: s => avatar(s.prenom, s.nom, s.matricule) },
            { h: 'Classe', r: s => esc(s.classe_nom || '—') },
            { h: 'Parent', r: s => esc(s.parent_nom || '—') },
            { h: 'Naissance', r: s => fmtDate(s.date_naissance) },
            { h: 'Statut', r: s => badge(s.statut) }
        ],
        fields: () => [
            { k: 'nom', l: 'Nom', req: 1 }, { k: 'prenom', l: 'Prénom', req: 1 },
            { k: 'email', l: 'Email de connexion (facultatif)', t: 'email' }, { k: 'telephone', l: 'Téléphone', t: 'tel' },
            { k: 'date_naissance', l: 'Date de naissance', t: 'date' }, { k: 'lieu_naissance', l: 'Lieu de naissance' },
            { k: 'sexe', l: 'Sexe', t: 'select', opts: [{ v: 'M', l: 'Garçon' }, { v: 'F', l: 'Fille' }] },
            { k: 'class_id', l: 'Classe', t: 'select', ref: 'classes' },
            { k: 'parent_id', l: 'Parent', t: 'select', ref: 'parents' },
            { k: 'statut', l: 'Statut', t: 'select', opts: [{ v: 'ACTIF', l: 'Actif' }, { v: 'TRANSFERE', l: 'Transféré' }, { v: 'ABANDON', l: 'Abandon' }] },
            { k: 'medical_info', l: 'Informations médicales (allergies…)' }
        ],
        extra: s => `<button class="btn btn-outline btn-sm" title="Fiche complète" onclick="openStudentProfile(${s.profile_id})"><i data-lucide="id-card"></i> Fiche</button>
                     <button class="btn btn-outline btn-sm" title="Certificat" onclick="openCertForm(${s.profile_id})"><i data-lucide="award"></i></button>`,
        editBody: (r, b) => ({ ...b, profile_id: r.profile_id })
    },
    list_teachers: {
        title: 'Dossiers enseignants', sub: 'Enseignants et leur spécialité.', api: 'list_teachers.php', idKey: 'profile_id',
        cols: [
            { h: 'Enseignant', r: t => avatar(t.prenom, t.nom, t.email) },
            { h: 'Matricule', r: t => esc(t.matricule || '—') },
            { h: 'Spécialité', r: t => esc(t.specialite || '—') },
            { h: 'Téléphone', r: t => esc(t.telephone || '—') }
        ],
        fields: () => [
            { k: 'nom', l: 'Nom', req: 1 }, { k: 'prenom', l: 'Prénom', req: 1 },
            { k: 'email', l: 'Email', t: 'email', req: 1 }, { k: 'telephone', l: 'Téléphone', t: 'tel' },
            { k: 'specialite', l: 'Spécialité' }
        ],
        editBody: (r, b) => ({ ...b, profile_id: r.profile_id, user_id: r.user_id })
    },
    list_parents: {
        title: 'Dossiers parents', sub: 'Parents et tuteurs.', api: 'list_parents.php', idKey: 'profile_id',
        cols: [
            { h: 'Parent', r: p => avatar(p.prenom, p.nom, p.email) },
            { h: 'Lien', r: p => esc(p.lien_parente || '—') },
            { h: 'Téléphone', r: p => esc(p.telephone || '—') }
        ],
        fields: () => [
            { k: 'nom', l: 'Nom', req: 1 }, { k: 'prenom', l: 'Prénom', req: 1 },
            { k: 'email', l: 'Email', t: 'email', req: 1 }, { k: 'telephone', l: 'Téléphone', t: 'tel' },
            { k: 'lien_parente', l: 'Lien de parenté', t: 'select', opts: [{ v: 'PERE', l: 'Père' }, { v: 'MERE', l: 'Mère' }, { v: 'TUTEUR', l: 'Tuteur' }] }
        ],
        editBody: (r, b) => ({ ...b, profile_id: r.profile_id, user_id: r.user_id })
    },
    classes: {
        title: 'Classes', sub: "Classes de l'année scolaire.", api: 'classes.php', idKey: 'id',
        cols: [
            { h: 'Classe', r: c => `<strong>${esc(c.nom)}</strong>` },
            { h: 'Niveau', r: c => esc(c.niveau_libelle || '—') },
            { h: 'Effectif', r: c => `${c.effectif ?? 0} / ${c.capacite}` },
            { h: 'Année', r: c => esc(c.annee_scolaire) }
        ],
        fields: () => [
            { k: 'nom', l: 'Nom de la classe', req: 1 },
            { k: 'niveau_id', l: 'Niveau', t: 'select', ref: 'niveaux', req: 1 },
            { k: 'capacite', l: 'Capacité', t: 'number', def: 30 }
        ],
        editBody: (r, b) => ({ ...b, id: r.id })
    },
    subjects: {
        title: 'Matières', sub: 'Matières enseignées et coefficients.', api: 'subjects.php', idKey: 'id',
        cols: [
            { h: 'Matière', r: s => `<strong>${esc(s.nom)}</strong>` },
            { h: 'Coefficient', r: s => s.coefficient }
        ],
        fields: () => [
            { k: 'nom', l: 'Nom', req: 1 },
            { k: 'coefficient', l: 'Coefficient', t: 'number', step: '1', def: 1 }
        ],
        editBody: (r, b) => ({ ...b, id: r.id })
    },
    rooms: {
        title: 'Salles', sub: 'Salles de classe et capacités.', api: 'rooms.php', idKey: 'id',
        cols: [
            { h: 'Salle', r: s => `<strong>${esc(s.nom)}</strong>` },
            { h: 'Capacité', r: s => s.capacite }
        ],
        fields: () => [
            { k: 'nom', l: 'Nom', req: 1 },
            { k: 'capacite', l: 'Capacité', t: 'number', def: 30 }
        ],
        editBody: (r, b) => ({ ...b, id: r.id })
    },
    assignments: {
        title: 'Affectations enseignants', sub: 'Détermine quelles classes et matières chaque enseignant peut gérer.', api: 'assignments.php', idKey: 'id', noEdit: 1,
        cols: [
            { h: 'Enseignant', r: a => `<strong>${esc(a.enseignant_nom)}</strong>` },
            { h: 'Classe', r: a => esc(a.classe_nom) },
            { h: 'Matière', r: a => esc(a.matiere_nom) }
        ],
        fields: () => [
            { k: 'teacher_id', l: 'Enseignant', t: 'select', ref: 'teachers', req: 1 },
            { k: 'class_id', l: 'Classe', t: 'select', ref: 'classes', req: 1 },
            { k: 'subject_id', l: 'Matière', t: 'select', ref: 'subjects', req: 1 }
        ]
    },
    timetable: {
        title: 'Emploi du temps', sub: 'Planning hebdomadaire des cours.', api: 'timetable.php', idKey: 'id', editBody: (r, b) => ({ ...b, id: r.id }),
        cols: [
            { h: 'Jour', r: t => `<strong>${esc(t.jour)}</strong>` },
            { h: 'Horaire', r: t => `${esc(String(t.heure_debut).slice(0, 5))} – ${esc(String(t.heure_fin).slice(0, 5))}` },
            { h: 'Classe', r: t => esc(t.classe || '—') },
            { h: 'Matière', r: t => esc(t.matiere || '—') },
            { h: 'Enseignant', r: t => esc(t.enseignant || '—') },
            { h: 'Salle', r: t => esc(t.salle || '—') }
        ],
        fields: () => [
            { k: 'class_id', l: 'Classe', t: 'select', ref: 'classes', req: 1 },
            { k: 'subject_id', l: 'Matière', t: 'select', ref: 'subjects', req: 1 },
            { k: 'teacher_id', l: 'Enseignant', t: 'select', ref: 'teachers', req: 1 },
            { k: 'room_id', l: 'Salle', t: 'select', ref: 'rooms', req: 1 },
            { k: 'jour', l: 'Jour', t: 'select', opts: JOURS.map(v => ({ v, l: v })), req: 1 },
            { k: 'heure_debut', l: 'Début', t: 'time', req: 1, def: '08:00' },
            { k: 'heure_fin', l: 'Fin', t: 'time', req: 1, def: '09:00' }
        ]
    },
    announcements: {
        title: 'Annonces', sub: 'Communications destinées aux parents, enseignants et élèves.', api: 'announcements.php', idKey: 'id', noEdit: 1,
        cols: [
            { h: 'Titre', r: a => `<strong>${esc(a.title)}</strong><br><small>${esc(String(a.content).slice(0, 90))}</small>` },
            { h: 'Type', r: a => `<span class="badge-cat">${esc(a.type)}</span>` },
            { h: 'Public', r: a => esc(a.audience) },
            { h: 'Date', r: a => fmtDate(a.created_at) }
        ],
        fields: () => [
            { k: 'title', l: 'Titre', req: 1 },
            { k: 'content', l: 'Contenu', t: 'textarea', req: 1 },
            { k: 'type', l: 'Type', t: 'select', opts: ['INFORMATION', 'URGENT', 'EVENEMENT'].map(v => ({ v, l: v })) },
            { k: 'audience', l: 'Public', t: 'select', opts: ['TOUS', 'PARENTS', 'ENSEIGNANTS', 'ELEVES'].map(v => ({ v, l: v })) }
        ]
    },
    reclamations: {
        title: 'Réclamations', sub: 'Demandes et réclamations reçues.', api: 'reclamations.php', idKey: 'id', noAdd: 1, noEdit: 1,
        cols: [
            { h: 'Date', r: r => fmtDate(r.date) },
            { h: 'Auteur', r: r => esc(r.user || '—') },
            { h: 'Sujet', r: r => `<strong>${esc(r.sujet)}</strong><br><small>${esc(r.description)}</small>` },
            { h: 'Statut', r: r => `<select onchange="setReclamation(${r.id}, this.value)">${['OUVERTE', 'EN_COURS', 'RESOLUE', 'FERMEE'].map(s => `<option value="${s}" ${r.statut === s ? 'selected' : ''}>${s}</option>`).join('')}</select>` }
        ]
    },
};

let G = { key: null, rows: [], editing: null, fields: [] };

async function openEntity(key) {
    const e = ENT[key]; G.key = key; G.editing = null; G.after = null;
    document.getElementById('g-title').textContent = e.title;
    document.getElementById('g-sub').textContent = e.sub;
    document.getElementById('g-add').style.display = e.noAdd ? 'none' : '';
    document.getElementById('g-search').value = '';
    const f = document.getElementById('g-filter');
    if (e.filter) {
        const opts = e.filter.opts ? e.filter.opts.map(([v, l]) => ({ v, l })) : await ref(e.filter.ref);
        f.innerHTML = `<option value="">${esc(e.filter.label || 'Tous')}</option>` + opts.map(o => `<option value="${esc(o.v)}">${esc(o.l)}</option>`).join('');
        f.style.display = '';
    } else f.style.display = 'none';
    await reloadEntity();
}

async function reloadEntity() { const e = ENT[G.key]; G.rows = await api(A + e.api); renderEntity(); }

function renderEntity() {
    const e = ENT[G.key], q = document.getElementById('g-search').value.toLowerCase(), fv = document.getElementById('g-filter').value;
    const rows = G.rows.filter(r => (!q || JSON.stringify(r).toLowerCase().includes(q)) && (!fv || !e.filter || String(r[e.filter.k]) === fv));
    const cols = [...e.cols, { h: 'Actions', r: r => `
        ${e.extra ? e.extra(r) : ''}
        ${e.noEdit ? '' : `<button class="btn btn-outline btn-sm" onclick="editRow('${esc(r[e.idKey])}')"><i data-lucide="pencil"></i> Modifier</button>`}
        <button class="btn btn-outline btn-sm" onclick="deleteRow('${esc(r[e.idKey])}')"><i data-lucide="trash-2"></i></button>` }];
    document.getElementById('g-table').innerHTML = UI.table(cols, rows, 'Aucun enregistrement.');
    UI.icons();
}

document.getElementById('g-search').addEventListener('input', renderEntity);
document.getElementById('g-filter').addEventListener('change', renderEntity);
document.getElementById('g-add').addEventListener('click', () => openForm(null));
document.getElementById('g-export').addEventListener('click', () => {
    const e = ENT[G.key], keys = G.rows.length ? Object.keys(G.rows[0]).filter(k => !/password|token/i.test(k)) : [];
    UI.downloadCSV(G.key + '.csv', keys, G.rows.map(r => keys.map(k => r[k])));
});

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
    G.fields.forEach(f => {
        const el = document.getElementById('gf-' + f.k);
        if (el) el.addEventListener('input', () => {
            G.vals[f.k] = el.value;
            if (G.fields.some(x => x.showIf)) { if (f.k === 'role') drawFields(); }
        });
    });
}

document.getElementById('g-form').addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const e = ENT[G.key], body = {};
    G.fields.forEach(f => {
        if (G.editing && f.createOnly) return;
        if (f.showIf && !f.showIf(G.vals)) return;
        const v = G.vals[f.k];
        if (v !== '' && v !== undefined) body[f.k] = f.t === 'number' ? +v : v;
    });
    try {
        const r = G.editing ? await put(A + e.api, e.editBody ? e.editBody(G.editing, body) : body) : await post(A + e.api, withSchool(body));
        UI.closeModal('g-modal');
        const tmp = r.mot_de_passe_temporaire || r.temp_password;
        showToast(tmp ? `Créé. Mot de passe temporaire : ${tmp}` : (r.message || 'Enregistré.'));
        if (tmp) window.prompt('Mot de passe temporaire :', tmp);
        await reloadEntity(); refreshBadges();
        if (G.after) { const f = G.after; G.after = null; f(); }
    } catch (err) { fail(err); }
});

async function deleteRow(id) {
    if (!UI.confirmAction('Confirmer la suppression ? Cette action sera enregistrée dans le journal.')) return;
    try { const r = await del(A + ENT[G.key].api + '?id=' + encodeURIComponent(id)); showToast(r.message || 'Supprimé.'); await reloadEntity(); refreshBadges(); }
    catch (e) { fail(e); }
}

async function setReclamation(id, statut) {
    try { await put(A + 'reclamations.php', { id, statut }); showToast('Statut mis à jour.'); } catch (e) { fail(e); }
}

/* ============================================================
   DASHBOARD
   ============================================================ */
const ROLE_COLORS = { ELEVE: '#7c3aed', PARENT: '#f59e0b', ENSEIGNANT: '#10b981', COMPTABLE: '#a78bfa', ADMIN: '#ec4899' };

async function loadDashboard() {
    const [dash, bilan] = await Promise.all([api(A + 'dashboard.php'), api(A + 'accounting.php?action=bilan').catch(() => null)]);
    const k = dash.kpis;
    document.getElementById('dash-hello').textContent = 'Bonjour, ' + <?= json_encode($_SESSION['prenom'] ?? 'Direction', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> + ' 👋';
    document.getElementById('dash-chips').innerHTML =
        `<span class="pill"><i data-lucide="calendar"></i> ${new Date().toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' })}</span>` +
        (k.comptes_en_attente ? `<span class="pill" style="background:rgba(255,255,255,.32)"><i data-lucide="shield-check"></i> ${k.comptes_en_attente} compte(s) à valider</span>` : '') +
        (k.taux_recouvrement !== null ? `<span class="pill"><i data-lucide="percent"></i> ${k.taux_recouvrement}% recouvré</span>` : '');
    const cash = bilan ? bilan.mensuel : [];
    const sp = (key, col) => Charts.spark(cash.map(m => m[key]), col);
    const card = (icon, cls, val, label, extra = '') => `<div class="kpi-card"><div class="kpi-top"><div class="kpi-icon ${cls}"><i data-lucide="${icon}"></i></div>${extra}</div><h3>${esc(val)}</h3><p>${esc(label)}</p></div>`;
    document.getElementById('dash-kpis').innerHTML =
        card('graduation-cap', 'bg-blue', k.total_eleves, 'Élèves inscrits') +
        card('presentation', 'bg-green', k.total_enseignants, 'Enseignants') +
        card('wallet', 'bg-green', fmtTND(k.total_encaisse), 'Encaissé cette année', sp('recettes', '#10b981')) +
        card('alert-circle', 'bg-red', fmtTND(k.reste_a_payer), 'Reste à encaisser', k.taux_recouvrement !== null ? `<span class="delta ${k.taux_recouvrement >= 70 ? 'up' : 'down'}">${k.taux_recouvrement}%</span>` : '') +
        card('user-check', 'bg-orange', k.total_parents, 'Parents') +
        card('school', 'bg-blue', k.total_classes, 'Classes') +
        card('award', 'bg-green', k.moyenne_generale === null ? '—' : k.moyenne_generale + ' / 20', 'Moyenne générale') +
        card('user-x', 'bg-red', k.absences_semaine, 'Absences non justifiées (7 j)');

    document.getElementById('dash-year').textContent = bilan ? 'Année ' + bilan.annee_scolaire : '';
    document.getElementById('dash-cash').innerHTML = Charts.area(cash.map(m => UI.monthLabel(m.mois)),
        [{ name: 'Recettes', color: '#10b981', data: cash.map(m => m.recettes) }, { name: 'Dépenses', color: '#f59e0b', data: cash.map(m => m.depenses) }],
        { unit: 'TND', empty: 'Aucune opération financière.' });

    const todo = [
        ['shield-check', 'Comptes à valider', k.comptes_en_attente, 'pending', 1],
        ['user-plus', 'Pré-inscriptions à traiter', k.preinscriptions_en_attente, 'prereg', 1],
        ['clipboard-list', 'Réclamations ouvertes', k.reclamations_ouvertes, 'reclamations', 0],
        ['alert-circle', 'Élèves avec solde impayé', bilan ? bilan.kpis.nb_impayes : 0, 'unpaid', 0]
    ];
    document.getElementById('dash-todo').innerHTML = todo.map(([i, l, n, t, al]) =>
        `<div class="todo ${n && al ? 'alert' : ''}" onclick="gotoSection('${t}')"><i data-lucide="${i}" style="width:17px"></i>${esc(l)}<b>${n || 0}</b></div>`).join('');

    document.getElementById('dash-avg').innerHTML = Charts.hbars(k.moyennes_par_classe.map(c => ({
        label: c.classe, value: +c.moyenne, sub: c.nb_eleves + ' élève(s) noté(s)',
        color: +c.moyenne >= 10 ? '#10b981' : '#ef4444'
    })), { max: 20, format: v => v.toFixed(1), empty: 'Aucune note saisie.' });

    document.getElementById('dash-roles').innerHTML = Charts.donut(k.repartition_roles.map(r => ({
        label: ROLES[r.role] || r.role, value: +r.n, color: ROLE_COLORS[r.role]
    })), { centerLabel: 'comptes actifs' });

    document.getElementById('dash-rings').innerHTML =
        (k.taux_reussite === null ? '' : Charts.ring(k.taux_reussite, 100, { color: '#10b981', sub: 'réussite' })) +
        (k.taux_recouvrement === null ? '' : Charts.ring(k.taux_recouvrement, 100, { color: '#7c3aed', sub: 'recouvré' })) ||
        '<div class="chart-empty">Pas encore de données.</div>';

    const ab = k.absences_par_mois;
    document.getElementById('dash-abs').innerHTML = Charts.bars(ab.map(m => UI.monthLabel(m.mois)),
        [{ name: 'Absences', color: '#ef4444', data: ab.map(m => +m.absences) }, { name: 'Retards', color: '#f59e0b', data: ab.map(m => +m.retards) }],
        { empty: 'Aucune absence enregistrée.' });

    document.getElementById('dash-classes').innerHTML = Charts.bars(k.eleves_par_classe.map(c => c.classe),
        [{ name: 'Effectif', color: '#7c3aed', data: k.eleves_par_classe.map(c => +c.effectif) }]);

    const SX = { M: 'Garçons', F: 'Filles', N: 'Non précisé' };
    document.getElementById('dash-sex').innerHTML = Charts.donut(k.repartition_sexe.map(r => ({
        label: SX[r.sexe] || r.sexe, value: +r.n,
        color: r.sexe === 'F' ? '#ec4899' : r.sexe === 'M' ? '#a78bfa' : '#a79fc4'
    })), { centerLabel: 'élèves' });

    document.getElementById('dash-activity').innerHTML = k.activite_recente.length ?
        k.activite_recente.map(a => `<div class="tl-item"><h4>${esc(a.description || a.action)}</h4><p>${esc(a.user_nom || 'Système')} · ${fmtDate(a.created_at)}</p></div>`).join('') :
        '<div class="chart-empty">Aucune activité.</div>';

    document.getElementById('dash-payments').innerHTML = k.derniers_paiements.length ?
        k.derniers_paiements.map(p => `<div class="dash-item"><div class="dash-info"><h4>${esc(p.eleve)}</h4><p>${fmtDate(p.date_paiement)}</p></div><strong class="text-green">${fmtTND(p.montant)}</strong></div>`).join('') :
        '<div class="chart-empty">Aucun paiement.</div>';

    setBadge('b-pending', k.comptes_en_attente);
    setBadge('b-prereg', k.preinscriptions_en_attente);
    UI.icons();
    Notif.load();
}

function gotoSection(t) { const el = document.querySelector(`.nav-item[data-target="${t}"]`); if (el) el.click(); }
function goTo(t) { const el = document.querySelector(`.nav-item[data-target="${t}"]`); if (el) el.click(); }

/* ============================================================
   ALERTES INTELLIGENTES
   ============================================================ */
async function loadAlerts() {
    const [dash, unpaid] = await Promise.all([
        api(A + 'dashboard.php'),
        api(A + 'accounting.php?action=unpaid').catch(() => [])
    ]);
    const k = dash.kpis;
    const unpaidRows = Array.isArray(unpaid) ? unpaid : (unpaid.rows || []);
    let risk = [];
    try { risk = (await api(A + 'stats.php')).eleves_risque || []; } catch (e) {}
    document.getElementById('alerts-kpis').innerHTML = [
        ['alert-triangle', 'bg-red', unpaidRows.length, 'Impayés'],
        ['user-x', 'bg-orange', k.absences_semaine, 'Absences 7j'],
        ['trending-down', 'bg-blue', risk.length, 'Élèves à risque'],
        ['clipboard-list', 'bg-green', k.reclamations_ouvertes, 'Réclamations']
    ].map(([i, cl, v, l]) => `<div class="kpi-card"><div class="kpi-icon ${cl}"><i data-lucide="${i}"></i></div><h3>${v}</h3><p>${l}</p></div>`).join('');

    let html = '';
    if (unpaidRows.length) {
        html += `<div class="card alert-card" style="margin-bottom:16px">
            <div class="panel-title"><h3><i data-lucide="alert-triangle" style="color:#ef4444"></i> ${unpaidRows.length} élèves avec impayés</h3></div>
            ${unpaidRows.slice(0, 5).map(r => `<div class="alert-row"><strong>${esc(r.eleve)}</strong> — ${esc(r.classe || '')} — reste ${fmtTND(r.reste)}</div>`).join('')}
            <button class="btn btn-outline btn-sm" onclick="goTo('unpaid')" style="margin-top:10px">Voir tout</button>
        </div>`;
    }
    if (k.absences_semaine > 0) {
        html += `<div class="card alert-card" style="margin-bottom:16px">
            <div class="panel-title"><h3><i data-lucide="user-x" style="color:#f59e0b"></i> ${k.absences_semaine} absences cette semaine</h3></div>
            <button class="btn btn-outline btn-sm" onclick="goTo('attendance')" style="margin-top:10px">Ouvrir le suivi des absences</button>
        </div>`;
    }
    if (risk.length) {
        html += `<div class="card alert-card" style="margin-bottom:16px">
            <div class="panel-title"><h3><i data-lucide="trending-down" style="color:#7c3aed"></i> ${risk.length} élèves à risque de décrochage</h3></div>
            ${risk.slice(0, 5).map(r => `<div class="alert-row"><strong>${esc(r.eleve)}</strong> — ${esc(r.classe || '')} <span class="risk-badge risk-${r.niveau_risque}">${esc(r.motifs.join(' · '))}</span></div>`).join('')}
            <button class="btn btn-outline btn-sm" onclick="goTo('stats')" style="margin-top:10px">Voir l'analyse</button>
        </div>`;
    }
    if (!html) html = '<div class="card"><div class="chart-empty">✅ Aucune alerte en cours. Tout est sous contrôle !</div></div>';
    document.getElementById('alerts-content').innerHTML = html;
    UI.icons();
}

/* ============================================================
   PAIEMENTS — MODULE COMPLET
   ============================================================ */
let PAYMENTS = [];
let PAY_FILTER = { q: '', mode: '', status: '' };

async function loadAddPayment() {
    const students = await REF.students();
    document.getElementById('ap-student').innerHTML = '<option value="">— Sélectionner un élève —</option>' +
        students.map(s => `<option value="${s.v}">${esc(s.l)}</option>`).join('');
    document.getElementById('ap-date').value = new Date().toISOString().slice(0, 10);

    document.getElementById('ap-student').onchange = loadStudentSolde;
}

async function loadStudentSolde() {
    const id = document.getElementById('ap-student').value;
    if (!id) {
        document.getElementById('ap-solde').innerHTML = '<div class="chart-empty">Sélectionnez un élève.</div>';
        document.getElementById('ap-history').innerHTML = '<div class="chart-empty">—</div>';
        return;
    }
    try {
        const data = await api(A + 'accounting.php?action=solde_eleve&student_id=' + id);
        document.getElementById('ap-solde').innerHTML = `
            <div class="solde-row"><span>Total dû</span><strong>${fmtTND(data.total_du || 0)}</strong></div>
            <div class="solde-row"><span>Total payé</span><strong class="text-green">${fmtTND(data.total_paye || 0)}</strong></div>
            <div class="solde-row ${data.reste > 0 ? 'danger' : 'success'}"><span>Reste à payer</span><strong>${fmtTND(data.reste || 0)}</strong></div>`;
        document.getElementById('ap-history').innerHTML = (data.paiements || []).slice(0, 5).map(p =>
            `<div class="dash-item"><div class="dash-info"><h4>${esc(p.recu_numero)}</h4><p>${fmtDate(p.date_paiement)}</p></div><strong>${fmtTND(p.montant)}</strong></div>`
        ).join('') || '<div class="chart-empty">Aucun paiement.</div>';
    } catch (e) {
        document.getElementById('ap-solde').innerHTML = '<div class="chart-empty">Solde indisponible.</div>';
    }
}

document.getElementById('add-payment-form').addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const body = {
        student_id: +document.getElementById('ap-student').value,
        montant: +document.getElementById('ap-amount').value,
        mode_paiement: document.getElementById('ap-mode').value,
        date_paiement: document.getElementById('ap-date').value,
        reference: document.getElementById('ap-ref').value,
        type_frais: document.getElementById('ap-type').value,
        note: document.getElementById('ap-note').value,
    };
    if (!body.student_id || !body.montant) return showToast('Élève et montant requis.', 'warning');
    try {
        const r = await post(A + 'payments.php', withSchool(body));
        showToast('Paiement enregistré.');
        showReceipt(r);
        document.getElementById('add-payment-form').reset();
        document.getElementById('ap-solde').innerHTML = '<div class="chart-empty">Sélectionnez un élève.</div>';
        loadPayments().catch(() => {});
    } catch (e) { fail(e); }
});

function showReceipt(payment) {
    const html = `
        <div class="receipt">
            <div class="receipt-head">
                <div class="logo-icon" style="width:48px;height:48px"><i data-lucide="graduation-cap"></i></div>
                <div><h2>École Habib Bourguiba</h2><p>Reçu de paiement</p></div>
            </div>
            <div class="receipt-meta">
                <div><small>N° Reçu</small><strong>${esc(payment.recu_numero || '—')}</strong></div>
                <div><small>Date</small><strong>${fmtDate(payment.date_paiement || new Date())}</strong></div>
            </div>
            <div class="receipt-body">
                <p><strong>Élève :</strong> ${esc(payment.eleve || payment.eleve_nom || '')}</p>
                <p><strong>Type :</strong> ${esc(payment.type_frais || 'SCOLARITE')}${payment.reference ? ' — Réf. ' + esc(payment.reference) : ''}</p>
                <p><strong>Mode :</strong> ${esc(MODES[payment.mode_paiement] || payment.mode_paiement || '')}</p>
                <p><strong>Montant :</strong> <span style="font-size:22px;color:#10b981">${fmtTND(payment.montant || 0)}</span></p>
            </div>
            ${payment.reste !== undefined ? `<div class="receipt-body"><div><span>Total payé à ce jour</span><strong>${fmtTND(payment.total_paye || 0)}</strong></div><div><span>Reste à payer</span><strong>${fmtTND(payment.reste || 0)}</strong></div></div>` : ''}
            <div class="receipt-foot"><p>Merci pour votre paiement.</p></div>
        </div>`;
    document.getElementById('receipt-content').innerHTML = html;
    UI.openModal('receipt-modal');
    UI.icons();
}

async function loadPayments() {
    PAYMENTS = await api(A + 'payments.php');
    const classes = await REF.classes().catch(() => []);
    document.getElementById('unpaid-class').innerHTML = '<option value="">Toutes classes</option>' +
        classes.map(c => `<option value="${c.v}">${esc(c.l)}</option>`).join('');
    renderPayments();
}

function renderPayments() {
    const q = (document.getElementById('pay-search').value || '').toLowerCase();
    const mode = document.getElementById('pay-mode').value;
    const status = document.getElementById('pay-status').value;
    const rows = PAYMENTS.filter(p =>
        (!q || (p.eleve + ' ' + p.recu_numero).toLowerCase().includes(q)) &&
        (!mode || p.mode_paiement === mode) &&
        (!status || p.statut === status)
    );
    document.getElementById('pay-table').innerHTML = UI.table([
        { h: 'N° reçu', r: p => `<strong>${esc(p.recu_numero)}</strong>` },
        { h: 'Élève', r: p => esc(p.eleve) },
        { h: 'Montant', r: p => `<strong>${fmtTND(p.montant)}</strong>` },
        { h: 'Date', r: p => fmtDate(p.date_paiement) },
        { h: 'Mode', r: p => esc(MODES[p.mode_paiement] || p.mode_paiement) },
        { h: 'Statut', r: p => badge(p.statut) },
        {
            h: 'Actions', r: p => `
            <button class="btn btn-outline btn-sm" onclick="viewReceipt(${p.id})"><i data-lucide="receipt"></i></button>
            ${p.statut === 'VALIDE' ? `<button class="btn btn-outline btn-sm" onclick="cancelPay(${p.id})"><i data-lucide="x-circle"></i></button>` : ''}`
        },
    ], rows, 'Aucun paiement.');
    UI.icons();
}

async function viewReceipt(id) {
    try {
        const p = await api(A + 'payments.php?id=' + id);
        showReceipt(p);
    } catch (e) { fail(e); }
}

async function cancelPay(id) {
    if (!UI.confirmAction('Annuler ce paiement ?')) return;
    try { await put(A + 'payments.php', { id }); showToast('Paiement annulé.'); loadPayments(); } catch (e) { fail(e); }
}

function exportPayments() {
    UI.downloadCSV('paiements.csv',
        ['Reçu', 'Élève', 'Montant', 'Date', 'Mode', 'Statut'],
        PAYMENTS.map(p => [p.recu_numero, p.eleve, p.montant, p.date_paiement, p.mode_paiement, p.statut]));
}

/* ============================================================
   IMPAYÉS
   ============================================================ */
let UNPAID = [];
async function loadUnpaid() {
    try {
        const data = await api(A + 'accounting.php?action=unpaid');
        UNPAID = Array.isArray(data) ? data : (data.rows || []);
    } catch (e) { UNPAID = []; }
    let totalEleves = 0;
    try { totalEleves = (await api(A + 'dashboard.php')).kpis.total_eleves || 0; } catch (e) {}
    const total = UNPAID.reduce((s, r) => s + (+r.reste || 0), 0);
    document.getElementById('unpaid-kpis').innerHTML = [
        ['users', 'bg-red', UNPAID.length, 'Élèves concernés'],
        ['alert-triangle', 'bg-orange', fmtTND(total), 'Total impayé'],
        ['trending-down', 'bg-blue', (UNPAID.length ? (total / UNPAID.length).toFixed(0) : 0) + ' TND', 'Moyenne par élève'],
        ['percent', 'bg-green', totalEleves ? Math.round(UNPAID.length / totalEleves * 100) + '%' : '—', 'Taux impayés'],
    ].map(([i, cl, v, l]) => `<div class="kpi-card"><div class="kpi-icon ${cl}"><i data-lucide="${i}"></i></div><h3>${esc(v)}</h3><p>${esc(l)}</p></div>`).join('');
    renderUnpaid();
    setBadge('b-unpaid', UNPAID.length);
    UI.icons();
}

function renderUnpaid() {
    const q = (document.getElementById('unpaid-search').value || '').toLowerCase();
    const cls = document.getElementById('unpaid-class').value;
    const rows = UNPAID.filter(r =>
        (!q || (r.eleve || '').toLowerCase().includes(q)) &&
        (!cls || String(r.class_id) === cls)
    );
    document.getElementById('unpaid-table').innerHTML = UI.table([
        { h: 'Élève', r: r => `<strong>${esc(r.eleve)}</strong>` },
        { h: 'Classe', r: r => esc(r.classe || '—') },
        { h: 'Total dû', r: r => fmtTND(r.total_du || 0) },
        { h: 'Payé', r: r => `<span class="text-green">${fmtTND(r.total_paye || 0)}</span>` },
        { h: 'Reste', r: r => `<strong class="text-red">${fmtTND(r.reste || 0)}</strong>` },
        {
            h: 'Action', r: r => `<button class="btn btn-primary btn-sm" onclick="goTo('add_payment');setTimeout(()=>{const s=document.getElementById('ap-student');for(const o of s.options){if(o.text.startsWith('${esc(r.eleve)}')){s.value=o.value;s.dispatchEvent(new Event('change'));break;}}},300)">Encaisser</button>`
        },
    ], rows, 'Aucun impayé 🎉');
    UI.icons();
}

function exportUnpaid() {
    UI.downloadCSV('impayes.csv', ['Élève', 'Classe', 'Total dû', 'Payé', 'Reste'],
        UNPAID.map(r => [r.eleve, r.classe, r.total_du, r.total_paye, r.reste]));
}

/* ============================================================
   FRAIS DE SCOLARITÉ
   ============================================================ */
let FEES = [];
let FEES_EDITING = null;
async function loadFees() {
    try { FEES = await api(A + 'fees.php') || []; } catch (e) { FEES = []; }
    document.getElementById('fees-table').innerHTML = UI.table([
        { h: 'Niveau', r: f => `<strong>${esc(f.niveau_libelle || f.niveau_id)}</strong>` },
        { h: 'Année', r: f => esc(f.annee_scolaire) },
        { h: 'Inscription', r: f => fmtTND(f.frais_inscription || 0) },
        { h: 'Scolarité annuelle', r: f => fmtTND(f.frais_scolarite || 0) },
        { h: 'Échéances', r: f => f.nb_echeances || 1 },
        {
            h: 'Actions', r: f => `
            <button class="btn btn-outline btn-sm" onclick='openFeeForm(${JSON.stringify(f)})'><i data-lucide="pencil"></i></button>
            <button class="btn btn-outline btn-sm" onclick="deleteFee(${f.id})"><i data-lucide="trash-2"></i></button>`
        },
    ], FEES, 'Aucun frais configuré.');
    UI.icons();
}

async function openFeeForm(fee) {
    FEES_EDITING = fee;
    document.getElementById('fee-modal-title').textContent = fee ? 'Modifier le frais' : 'Nouveau frais';
    const niveaux = await REF.niveaux();
    document.getElementById('fee-niveau').innerHTML = '<option value="">Tous niveaux (tarif par défaut)</option>' + niveaux.map(n => `<option value="${n.v}">${esc(n.l)}</option>`).join('');
    const y0 = new Date().getMonth() >= 8 ? new Date().getFullYear() : new Date().getFullYear() - 1;
    document.getElementById('fee-annee').value = fee?.annee_scolaire || (y0 + '-' + (y0 + 1));
    document.getElementById('fee-inscription').value = fee?.frais_inscription || 0;
    document.getElementById('fee-scolarite').value = fee?.frais_scolarite || 0;
    document.getElementById('fee-echeances').value = fee?.nb_echeances || 3;
    if (fee && fee.niveau_id) document.getElementById('fee-niveau').value = fee.niveau_id;
    UI.openModal('fee-modal');
}

document.getElementById('fee-form').addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const body = {
        niveau_id: +document.getElementById('fee-niveau').value || null,
        annee_scolaire: document.getElementById('fee-annee').value,
        frais_inscription: +document.getElementById('fee-inscription').value,
        frais_scolarite: +document.getElementById('fee-scolarite').value,
        nb_echeances: +document.getElementById('fee-echeances').value,
    };
    if (FEES_EDITING) body.id = FEES_EDITING.id;
    try {
        await (FEES_EDITING ? put(A + 'fees.php', body) : post(A + 'fees.php', withSchool(body)));
        UI.closeModal('fee-modal');
        showToast('Frais enregistré.');
        loadFees();
    } catch (e) { fail(e); }
});

async function deleteFee(id) {
    if (!UI.confirmAction('Supprimer ce frais ?')) return;
    try { await del(A + 'fees.php?id=' + id); showToast('Supprimé.'); loadFees(); } catch (e) { fail(e); }
}

/* ============================================================
   ABSENCES & RETARDS (admin)
   ============================================================ */
let ATT = [];
async function loadAttendance() {
    const sel = document.getElementById('att-class');
    if (sel.options.length <= 1) {
        const cl = await REF.classes().catch(() => []);
        sel.innerHTML = '<option value="">Toutes classes</option>' + cl.map(c => `<option value="${c.v}">${esc(c.l)}</option>`).join('');
    }
    const qs = new URLSearchParams();
    for (const [k, id] of [['class_id', 'att-class'], ['type', 'att-type'], ['justifie', 'att-just'], ['from', 'att-from'], ['to', 'att-to']]) {
        const v = document.getElementById(id).value; if (v !== '') qs.set(k, v);
    }
    let d;
    try { d = await api(A + 'attendance.php?' + qs.toString()); } catch (e) { return fail(e); }
    ATT = d.rows || [];
    const k = d.kpi;
    document.getElementById('att-kpis').innerHTML = [
        ['user-x', 'bg-red', k.absences, 'Absences'], ['clock', 'bg-orange', k.retards, 'Retards'],
        ['alert-circle', 'bg-red', k.non_justifiees, 'Non justifiées'], ['check-circle', 'bg-green', k.justifiees, 'Justifiées']
    ].map(([i, cl, v, l]) => `<div class="kpi-card"><div class="kpi-icon ${cl}"><i data-lucide="${i}"></i></div><h3>${v}</h3><p>${l}</p></div>`).join('');
    document.getElementById('att-table').innerHTML = UI.table([
        { h: 'Date', r: a => fmtDate(a.date_abs) },
        { h: 'Élève', r: a => `<strong>${esc(a.prenom)} ${esc(a.nom)}</strong><br><small class="text-muted">${esc(a.classe_nom || '')}</small>` },
        { h: 'Type', r: a => badge(a.type) },
        { h: 'Justification', r: a => (+a.justifie ? '<span class="status-badge success">Justifiée</span>' : '<span class="status-badge warning">Non justifiée</span>') + (a.motif ? `<br><small class="text-muted">${esc(a.motif)}</small>` : '') },
        { h: 'Actions', r: a => `<button class="btn btn-outline btn-sm" onclick="toggleJustif(${a.id}, ${+a.justifie ? 0 : 1})">${+a.justifie ? 'Retirer' : 'Justifier'}</button>
                                  <button class="btn btn-outline btn-sm" onclick="deleteAtt(${a.id})"><i data-lucide="trash-2"></i></button>` }
    ], ATT, "Aucune absence pour ces filtres.");
    document.getElementById('att-top').innerHTML = (d.top_absents || []).length
        ? d.top_absents.map(t => `<div class="dash-item"><div class="dash-info"><h4>${esc(t.eleve)}</h4><p>${esc(t.classe || '')}</p></div><span class="status-badge danger">${t.nb} abs.</span></div>`).join('')
        : '<div class="chart-empty">Aucune donnée.</div>';
    UI.icons();
}
async function toggleJustif(id, v) { try { await put(A + 'attendance.php', { id, justifie: v }); showToast('Mis à jour.'); loadAttendance(); } catch (e) { fail(e); } }
async function deleteAtt(id) { if (!UI.confirmAction('Supprimer cette ligne ?')) return; try { await del(A + 'attendance.php?id=' + id); showToast('Supprimé.'); loadAttendance(); } catch (e) { fail(e); } }
async function openAttForm() {
    const st = await REF.students();
    document.getElementById('att-student').innerHTML = '<option value="">— Élève —</option>' + st.map(s => `<option value="${s.v}">${esc(s.l)}</option>`).join('');
    document.getElementById('att-date').value = UI.todayISO(); document.getElementById('att-date').max = UI.todayISO();
    document.getElementById('att-motif').value = ''; document.getElementById('att-justified').checked = false;
    UI.openModal('att-modal');
}
document.getElementById('att-form').addEventListener('submit', async (ev) => {
    ev.preventDefault();
    try {
        await post(A + 'attendance.php', { student_id: +document.getElementById('att-student').value, date_abs: document.getElementById('att-date').value,
            type: document.getElementById('att-kind').value, motif: document.getElementById('att-motif').value, justifie: document.getElementById('att-justified').checked });
        UI.closeModal('att-modal'); showToast('Absence enregistrée.'); loadAttendance();
    } catch (e) { fail(e); }
});
function exportAttendance() {
    UI.downloadCSV('absences.csv', ['Date', 'Élève', 'Classe', 'Type', 'Justifiée', 'Motif'], ATT.map(a => [a.date_abs, a.prenom + ' ' + a.nom, a.classe_nom, a.type, +a.justifie ? 'Oui' : 'Non', a.motif]));
}

/* ============================================================
   CERTIFICATS (admin)
   ============================================================ */
const CERT_TYPES = {
    SCOLARITE: ['Certificat de scolarité', 'school', "Atteste que l'élève est inscrit dans l'établissement"],
    INSCRIPTION: ["Attestation d'inscription", 'clipboard-check', "Confirme l'inscription pour l'année en cours"],
    REUSSITE: ['Certificat de réussite', 'trophy', 'Résultats et mention du dernier bulletin'],
    ASSIDUITE: ["Attestation d'assiduité", 'calendar-check', 'Absences et retards cumulés'],
    CONDUITE: ['Certificat de bonne conduite', 'badge-check', 'Comportement exemplaire'],
    RADIATION: ['Certificat de radiation / sortie', 'log-out', "Quitte l'établissement, libre de tout engagement"]
};
let CERTS = [], CERT_SEL = 'SCOLARITE', CERT_CUR = null;
async function loadCertificates() {
    const tf = document.getElementById('cert-type-filter');
    if (tf.options.length <= 1) tf.innerHTML = '<option value="">Tous les types</option>' + Object.entries(CERT_TYPES).map(([k, v]) => `<option value="${k}">${esc(v[0])}</option>`).join('');
    try { CERTS = await api(A + 'certificates.php'); } catch (e) { CERTS = []; fail(e); }
    const valid = CERTS.filter(c => c.statut === 'VALIDE');
    const mois = new Date().toISOString().slice(0, 7);
    document.getElementById('cert-kpis').innerHTML = [
        ['award', 'bg-blue', valid.length, 'Certificats valides'],
        ['calendar', 'bg-green', valid.filter(c => String(c.date_emission).startsWith(mois)).length, 'Émis ce mois'],
        ['school', 'bg-orange', valid.filter(c => c.type === 'SCOLARITE').length, 'Certificats de scolarité'],
        ['x-circle', 'bg-red', CERTS.length - valid.length, 'Annulés']
    ].map(([i, cl, v, l]) => `<div class="kpi-card"><div class="kpi-icon ${cl}"><i data-lucide="${i}"></i></div><h3>${v}</h3><p>${l}</p></div>`).join('');
    renderCerts();
}
function renderCerts() {
    const q = (document.getElementById('cert-search').value || '').toLowerCase(), ty = document.getElementById('cert-type-filter').value, st = document.getElementById('cert-status-filter').value;
    const rows = CERTS.filter(c => (!q || (c.prenom + ' ' + c.nom + ' ' + c.numero + ' ' + (c.motif || '')).toLowerCase().includes(q)) && (!ty || c.type === ty) && (!st || c.statut === st));
    document.getElementById('cert-table').innerHTML = UI.table([
        { h: 'Numéro', r: c => `<strong>${esc(c.numero)}</strong>` },
        { h: 'Document', r: c => esc(c.type_libelle) },
        { h: 'Élève', r: c => `${esc(c.prenom)} ${esc(c.nom)}<br><small class="text-muted">${esc(c.classe_nom || '')}</small>` },
        { h: 'Date', r: c => fmtDate(c.date_emission) },
        { h: 'Motif', r: c => esc(c.motif || '—') },
        { h: 'Statut', r: c => badge(c.statut) },
        { h: 'Actions', r: c => `<button class="btn btn-outline btn-sm" onclick="previewCert(${c.id})"><i data-lucide="eye"></i> Aperçu</button>
                                 ${c.statut === 'VALIDE' ? `<button class="btn btn-outline btn-sm" onclick="cancelCert(${c.id})"><i data-lucide="x-circle"></i></button>` : ''}` }
    ], rows, 'Aucun certificat émis.');
    UI.icons();
}
async function openCertForm(studentId) {
    const st = await REF.students();
    document.getElementById('cert-student').innerHTML = '<option value="">— Élève —</option>' + st.map(s => `<option value="${s.v}">${esc(s.l)}</option>`).join('');
    if (studentId) document.getElementById('cert-student').value = studentId;
    document.getElementById('cert-date').value = UI.todayISO(); document.getElementById('cert-motif').value = '';
    CERT_SEL = 'SCOLARITE'; drawCertTypes();
    UI.closeModal('profile-modal'); UI.openModal('cert-modal');
}
function drawCertTypes() {
    document.getElementById('cert-types').innerHTML = Object.entries(CERT_TYPES).map(([k, v]) =>
        `<div class="cert-type-card ${k === CERT_SEL ? 'active' : ''}" onclick="CERT_SEL='${k}';drawCertTypes()"><i data-lucide="${v[1]}"></i><div><strong style="font-size:13px">${esc(v[0])}</strong><br><small class="text-muted">${esc(v[2])}</small></div></div>`).join('');
    UI.icons();
}
document.getElementById('cert-form').addEventListener('submit', async (ev) => {
    ev.preventDefault();
    try {
        const r = await post(A + 'certificates.php', { student_id: +document.getElementById('cert-student').value, type: CERT_SEL, date_emission: document.getElementById('cert-date').value, motif: document.getElementById('cert-motif').value });
        UI.closeModal('cert-modal'); showToast(r.message || 'Certificat émis.');
        loadCertificates(); previewCert(r.id);
    } catch (e) { fail(e); }
});
async function cancelCert(id) { if (!UI.confirmAction('Annuler ce certificat ? Il restera visible dans l\'historique comme annulé.')) return; try { await del(A + 'certificates.php?id=' + id); showToast('Certificat annulé.'); loadCertificates(); } catch (e) { fail(e); } }

function certHtml(c) {
    const F = c.sexe === 'F', ne = F ? 'née' : 'né', ins = F ? 'inscrite' : 'inscrit', adm = F ? 'admise' : 'admis';
    const d = (x) => x ? new Date(String(x).slice(0, 10) + 'T00:00:00').toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' }) : '—';
    const nom = `<strong>${esc(c.prenom)} ${esc(c.nom.toUpperCase())}</strong>`;
    const ident = `${nom}, ${ne} le <strong>${d(c.date_naissance)}</strong>${c.lieu_naissance ? ' à <strong>' + esc(c.lieu_naissance) + '</strong>' : ''}, matricule <strong>${esc(c.matricule || '—')}</strong>`;
    const classe = `<strong>${esc(c.classe_nom || '—')}</strong>${c.niveau ? ' (' + esc(c.niveau) + ')' : ''}`;
    const annee = `<strong>${esc(c.annee_scolaire)}</strong>`;
    let corps = '';
    switch (c.type) {
        case 'SCOLARITE': corps = `Le Directeur de l'établissement <strong>${esc(c.ecole)}</strong> certifie que l'élève ${ident}, est régulièrement ${ins} en classe de ${classe} au titre de l'année scolaire ${annee}.<br><br>Le présent certificat est délivré à l'intéressé(e) pour servir et valoir ce que de droit.`; break;
        case 'INSCRIPTION': corps = `Le Directeur de l'établissement <strong>${esc(c.ecole)}</strong> atteste que l'inscription de l'élève ${ident}, a bien été enregistrée en classe de ${classe} pour l'année scolaire ${annee}.<br><br>Cette attestation est établie à la demande des parents pour servir et valoir ce que de droit.`; break;
        case 'REUSSITE': {
            const b = c.dernier_bulletin;
            corps = `Le Directeur de l'établissement <strong>${esc(c.ecole)}</strong> certifie que l'élève ${ident}, ${ins} en classe de ${classe}, ` +
                (b ? `a obtenu au cours du <strong>${esc(b.trimestre)}</strong> de l'année scolaire ${annee} une moyenne générale de <strong>${(+b.moyenne_generale).toFixed(2)}/20</strong>, avec la mention <strong>${esc(b.mention || '—')}</strong>${b.rang ? ', classé' + (F ? 'e' : '') + ' <strong>' + b.rang + (b.rang === 1 ? 'er' : 'ème') + '</strong> de sa classe' : ''}.`
                    : `a validé ses résultats de l'année scolaire ${annee} et est ${adm} à poursuivre sa scolarité.`) + `<br><br>Certificat délivré pour servir et valoir ce que de droit.`; break;
        }
        case 'ASSIDUITE': {
            const a = c.assiduite || {};
            corps = `Le Directeur de l'établissement <strong>${esc(c.ecole)}</strong> atteste que l'élève ${ident}, ${ins} en classe de ${classe} (année ${annee}), totalise à ce jour <strong>${+a.absences || 0} absence(s)</strong> dont <strong>${+a.non_justifiees || 0} non justifiée(s)</strong> et <strong>${+a.retards || 0} retard(s)</strong>.<br><br>Attestation délivrée pour servir et valoir ce que de droit.`; break;
        }
        case 'CONDUITE': corps = `Le Directeur de l'établissement <strong>${esc(c.ecole)}</strong> certifie que l'élève ${ident}, ${ins} en classe de ${classe} (année ${annee}), a fait preuve d'une <strong>conduite exemplaire</strong> et d'un comportement respectueux envers ses camarades et le personnel.<br><br>Certificat délivré pour servir et valoir ce que de droit.`; break;
        case 'RADIATION': corps = `Le Directeur de l'établissement <strong>${esc(c.ecole)}</strong> certifie que l'élève ${ident}, ${F ? 'était inscrite' : 'était inscrit'} en classe de ${classe} (année ${annee}) et est <strong>radié${F ? 'e' : ''} de nos effectifs</strong> à la date du ${d(c.date_emission)}, libre de tout engagement envers l'établissement.`; break;
    }
    return `<div class="certificate-sheet">
        <div class="cert-number">N° ${esc(c.numero)}</div>
        ${c.statut === 'ANNULE' ? '<div class="cert-void">ANNULÉ</div>' : ''}
        <div class="cert-head"><div class="cert-school">${esc(c.ecole)}</div><small>${esc(c.ecole_adresse || '')}</small><small>${esc([c.ecole_tel, c.ecole_email].filter(Boolean).join(' — '))}</small></div>
        <div class="cert-title">${esc(c.type_libelle)}</div>
        <div class="cert-body">${corps}</div>
        ${c.motif ? `<p style="margin-top:14px;font-size:13px;color:#4a3f6b;font-family:var(--font)">Motif de la demande : ${esc(c.motif)}</p>` : ''}
        <div class="cert-meta"><span>Délivré le ${d(c.date_emission)}</span><span>Année scolaire ${esc(c.annee_scolaire)}</span></div>
        <div class="cert-sign">Le Directeur<div></div><small>Cachet et signature</small></div>
    </div>`;
}
async function previewCert(id) {
    try { CERT_CUR = await api(A + 'certificates.php?id=' + id); } catch (e) { return fail(e); }
    document.getElementById('cert-preview').innerHTML = certHtml(CERT_CUR);
    UI.openModal('cert-preview-modal'); UI.icons();
}
function printCert() { if (CERT_CUR) UI.printHtml(certHtml(CERT_CUR)); }

/* ============================================================
   MESSAGES DU SITE (formulaire de contact)
   ============================================================ */
async function loadContact() {
    let rows = [];
    try { rows = await api(A + 'contact_messages.php'); } catch (e) { fail(e); }
    setBadge('b-contact', rows.filter(r => !+r.traite).length);
    document.getElementById('contact-table').innerHTML = UI.table([
        { h: 'Reçu le', r: m => fmtDate(m.created_at) },
        { h: 'De', r: m => `<strong>${esc(m.nom)}</strong><br><a href="mailto:${esc(m.email)}">${esc(m.email)}</a>` },
        { h: 'Message', r: m => `<div style="max-width:420px;white-space:normal">${esc(m.message)}</div>` },
        { h: 'Statut', r: m => +m.traite ? '<span class="status-badge success">Traité</span>' : '<span class="status-badge warning">À traiter</span>' },
        { h: 'Actions', r: m => `<button class="btn btn-outline btn-sm" onclick="markContact(${m.id}, ${+m.traite ? 0 : 1})">${+m.traite ? 'Rouvrir' : 'Marquer traité'}</button>
                                 <button class="btn btn-outline btn-sm" onclick="deleteContact(${m.id})"><i data-lucide="trash-2"></i></button>` }
    ], rows, 'Aucun message reçu.');
    UI.icons();
}
async function markContact(id, v) { try { await put(A + 'contact_messages.php', { id, traite: v }); loadContact(); } catch (e) { fail(e); } }
async function deleteContact(id) { if (!UI.confirmAction('Supprimer ce message ?')) return; try { await del(A + 'contact_messages.php?id=' + id); loadContact(); } catch (e) { fail(e); } }

/* ============================================================
   FICHE ÉLÈVE COMPLÈTE
   ============================================================ */
async function openStudentProfile(id) {
    let d;
    try { d = await api(A + 'student_profile.php?id=' + id); } catch (e) { return fail(e); }
    const s = d.eleve, f = d.finances, a = d.absences_total || {};
    document.getElementById('profile-cert-btn').onclick = () => openCertForm(s.id);
    document.getElementById('profile-content').innerHTML = `
        <div class="profile-hero"><div class="profile-avatar">${esc((s.prenom[0] || '') + (s.nom[0] || ''))}</div>
            <div><h2 style="margin:0">${esc(s.prenom)} ${esc(s.nom)}</h2><p style="margin:2px 0">${esc(s.matricule || '')} — ${esc(s.classe_nom || 'Sans classe')} ${s.niveau ? '(' + esc(s.niveau) + ')' : ''} ${badge(s.statut)}</p></div></div>
        <div class="profile-grid">
            <div class="profile-box"><h4>Identité</h4><p>Né(e) le ${fmtDate(s.date_naissance)}${s.lieu_naissance ? ' à ' + esc(s.lieu_naissance) : ''}</p><p>Sexe : ${s.sexe === 'F' ? 'Fille' : s.sexe === 'M' ? 'Garçon' : '—'}</p><p>Compte élève : ${esc(s.email_eleve || 'aucun')}</p><p>Médical : ${esc(s.medical_info || '—')}</p></div>
            <div class="profile-box"><h4>Parent / tuteur</h4><p><strong>${esc(s.parent_nom || '—')}</strong> ${s.lien_parente ? '(' + esc(s.lien_parente.toLowerCase()) + ')' : ''}</p><p>${esc(s.parent_email || '')}</p><p>${esc(s.parent_tel || '')}</p></div>
            <div class="profile-box"><h4>Assiduité</h4><p>${+a.absences || 0} absence(s) dont ${+a.non_justifiees || 0} non justifiée(s)</p><p>${+a.retards || 0} retard(s)</p></div>
            <div class="profile-box"><h4>Finances ${esc(d.annee_scolaire)}</h4><p>Dû : <strong>${fmtTND(f.total_du)}</strong></p><p>Payé : <strong class="text-green">${fmtTND(f.total_paye)}</strong></p><p>Reste : <strong class="${f.reste > 0 ? 'text-red' : 'text-green'}">${fmtTND(f.reste)}</strong></p></div>
        </div>
        <h3 style="margin:18px 0 8px">Bulletins</h3>
        ${UI.table([{ h: 'Trimestre', r: b => esc(b.trimestre) }, { h: 'Moyenne', r: b => b.moyenne_generale === null ? '—' : `<strong>${(+b.moyenne_generale).toFixed(2)}/20</strong>` }, { h: 'Rang', r: b => b.rang || '—' }, { h: 'Mention', r: b => esc(b.mention || '—') }, { h: 'Absences', r: b => b.nb_absences }], d.bulletins, 'Aucun bulletin généré.')}
        <h3 style="margin:18px 0 8px">Dernières notes</h3>
        ${UI.table([{ h: 'Matière', r: n => esc(n.matiere) }, { h: 'Évaluation', r: n => esc(n.titre) }, { h: 'Date', r: n => fmtDate(n.date_eval) }, { h: 'Note', r: n => `<strong>${n.note}/${+n.bareme}</strong>` }], d.notes, 'Aucune note.')}
        <h3 style="margin:18px 0 8px">Certificats délivrés</h3>
        ${UI.table([{ h: 'N°', r: c => esc(c.numero) }, { h: 'Type', r: c => esc((CERT_TYPES[c.type] || [c.type])[0]) }, { h: 'Date', r: c => fmtDate(c.date_emission) }, { h: 'Statut', r: c => badge(c.statut) }], d.certificats, 'Aucun certificat.')}`;
    UI.openModal('profile-modal'); UI.icons();
}

/* ============================================================
   EMPLOI DU TEMPS — VUE GRILLE (filtre par classe, édition, conflits gérés par l'API)
   ============================================================ */
async function loadTimetableGrid() {
    const classes = await REF.classes();
    const sel = document.getElementById('ttg-class');
    if (!sel.value) sel.innerHTML = classes.map(c => `<option value="${c.v}">${esc(c.l)}</option>`).join('');
    const classId = +sel.value;
    if (!classId) { document.getElementById('ttg-grid').innerHTML = '<div class="chart-empty">Créez d\'abord une classe.</div>'; return; }
    let rows = [];
    try { rows = await api(A + 'timetable.php?class_id=' + classId); } catch (e) { fail(e); }
    const hh = (r) => String(r.heure_debut).slice(0, 5);
    const slots = [...new Map(rows.map(r => [hh(r), String(r.heure_fin).slice(0, 5)])).entries()];
    ['08:00', '09:00', '10:15', '11:15', '14:00', '15:00'].forEach(h => { if (!slots.find(s => s[0] === h)) slots.push([h, '']); });
    slots.sort((a, b) => a[0].localeCompare(b[0]));
    const shown = JOURS.filter(d => d !== 'Samedi' || rows.some(r => r.jour === 'Samedi'));
    let html = `<div class="tt-wrap"><div class="tt-grid" style="grid-template-columns:90px repeat(${shown.length},minmax(130px,1fr))"><div class="tt-corner"></div>`;
    shown.forEach(d => html += `<div class="tt-day">${d}</div>`);
    slots.forEach(([h, fin]) => {
        html += `<div class="tt-hour">${h}${fin ? '<br>' + fin : ''}</div>`;
        shown.forEach(d => {
            const c = rows.find(r => r.jour === d && hh(r) === h);
            html += c
                ? `<div class="tt-cell filled" onclick="editSlot(${c.id})" title="Modifier"><strong>${esc(c.matiere || '')}</strong><small>${esc(c.enseignant || '')}</small><small>${esc(c.salle || '')}</small></div>`
                : `<div class="tt-cell" style="cursor:pointer" onclick="addSlot('${d}','${h}')" title="Ajouter un cours"></div>`;
        });
    });
    html += '</div></div><p class="text-muted" style="margin-top:10px;font-size:12px">Cliquez sur un cours pour le modifier, sur une case vide pour en ajouter un. Les conflits (classe, enseignant, salle) sont détectés automatiquement.</p>';
    document.getElementById('ttg-grid').innerHTML = html;
}
async function editSlot(id) {
    G.key = 'timetable'; G.rows = await api(A + 'timetable.php'); G.after = loadTimetableGrid;
    const row = G.rows.find(r => +r.id === +id); if (!row) return;
    await openForm(row);
    const delBtn = document.createElement('button'); delBtn.type = 'button'; delBtn.className = 'btn btn-outline'; delBtn.innerHTML = 'Supprimer ce créneau';
    delBtn.onclick = async () => { if (!UI.confirmAction('Supprimer ce créneau ?')) return; try { await del(A + 'timetable.php?id=' + id); UI.closeModal('g-modal'); showToast('Créneau supprimé.'); loadTimetableGrid(); } catch (e) { fail(e); } };
    document.querySelector('#g-form .form-actions')?.prepend(delBtn);
}
async function addSlot(jour, h) {
    G.key = 'timetable'; G.after = loadTimetableGrid; G.rows = [];
    await openForm(null);
    const set = (k, v) => { G.vals[k] = v; const el = document.getElementById('gf-' + k); if (el) el.value = v; };
    set('class_id', document.getElementById('ttg-class').value); set('jour', jour); set('heure_debut', h);
    const [H, M] = h.split(':').map(Number); set('heure_fin', String(H + 1).padStart(2, '0') + ':' + String(M).padStart(2, '0'));
}

/* ============================================================
   STATISTIQUES AVANCÉES (données réelles : api/stats.php)
   ============================================================ */
async function loadStats() {
    try {
        const tri = document.getElementById('stats-period').value;
        const [dash, bilan, st] = await Promise.all([
            api(A + 'dashboard.php'), api(A + 'accounting.php?action=bilan').catch(() => null), api(A + 'stats.php' + (tri ? '?trimestre=' + tri : ''))
        ]);
        const k = dash.kpis;
        document.getElementById('stats-kpis').innerHTML = [
            ['users', 'bg-blue', k.total_eleves, 'Élèves'],
            ['award', 'bg-green', (k.moyenne_generale || 0) + '/20', 'Moyenne générale'],
            ['percent', 'bg-orange', (k.taux_reussite || 0) + '%', 'Taux de réussite'],
            ['trending-down', 'bg-red', st.eleves_risque.length, 'Élèves à risque'],
        ].map(([i, cl, v, l]) => `<div class="kpi-card"><div class="kpi-icon ${cl}"><i data-lucide="${i}"></i></div><h3>${esc(v)}</h3><p>${esc(l)}</p></div>`).join('');

        document.getElementById('stats-enroll').innerHTML = Charts.bars((k.eleves_par_classe || []).map(c => c.classe),
            [{ name: 'Effectif', color: '#7c3aed', data: (k.eleves_par_classe || []).map(c => +c.effectif) }], { empty: 'Aucune donnée.' });
        const mensuel = bilan?.mensuel || [];
        document.getElementById('stats-recovery').innerHTML = Charts.area(mensuel.map(m => UI.monthLabel(m.mois)),
            [{ name: 'Recettes', color: '#7c3aed', data: mensuel.map(m => +m.recettes) }, { name: 'Dépenses', color: '#f59e0b', data: mensuel.map(m => +m.depenses) }], { unit: 'TND', empty: 'Aucune donnée.' });
        document.getElementById('stats-subjects').innerHTML = Charts.hbars(st.par_matiere.map(m => ({ label: m.matiere, value: +m.moyenne, color: +m.moyenne >= 10 ? '#7c3aed' : '#ef4444' })),
            { max: 20, format: v => v.toFixed(1), empty: 'Aucune note.' });
        const cl = st.par_classe;
        document.getElementById('stats-classes').innerHTML = cl.length ? `
            <div style="margin-bottom:12px"><strong>🏆 Meilleures classes :</strong> ${cl.slice(0, 3).map(c => `${esc(c.classe)} (${(+c.moyenne).toFixed(2)})`).join(' · ')}</div>
            <div style="margin-bottom:12px"><strong>⚠️ À accompagner :</strong> ${cl.slice(-3).reverse().map(c => `${esc(c.classe)} (${(+c.moyenne).toFixed(2)})`).join(' · ')}</div>
            ${Charts.donut(st.mentions.map(m => ({ label: m.mention, value: +m.nb })), { empty: 'Aucune mention.' })}` : '<div class="chart-empty">Aucun bulletin généré.</div>';
        document.getElementById('stats-risk').innerHTML = UI.table([
            { h: 'Élève', r: r => `<strong>${esc(r.eleve)}</strong>` }, { h: 'Classe', r: r => esc(r.classe || '—') },
            { h: 'Niveau de risque', r: r => `<span class="risk-badge risk-${r.niveau_risque}">${r.niveau_risque === 'ELEVE' ? 'Élevé' : 'Moyen'}</span>` },
            { h: 'Motifs', r: r => esc(r.motifs.join(' · ')) },
            { h: '', r: r => `<button class="btn btn-outline btn-sm" onclick="openStudentProfile(${r.id})">Fiche</button>` }
        ], st.eleves_risque, '✅ Aucun élève à risque détecté.');
        UI.icons();
    } catch (e) { fail(e); }
}

/* ============================================================
   E-MAILS
   ============================================================ */
async function loadEmailsView() {
    const c = await api(A + 'email_logs.php?config=1');
    const DR = { log: 'Mode test (aucun envoi réel)', smtp: 'SMTP', brevo: 'Brevo (API)', resend: 'Resend (API)' };
    document.getElementById('em-kpis').innerHTML = [
        ['mail', 'bg-blue', DR[c.driver] || c.driver, "Mode d'envoi"],
        ['check-circle', 'bg-green', c.counts.SENT, 'Envoyés'],
        ['alert-triangle', 'bg-red', c.counts.FAILED, 'Échecs'],
        ['flask-conical', 'bg-orange', c.counts.SIMULE, 'Simulés (mode test)']
    ].map(([i, cl, v, l]) => `<div class="kpi-card"><div class="kpi-icon ${cl}"><i data-lucide="${i}"></i></div><h3 style="font-size:${String(v).length > 8 ? 16 : 25}px">${esc(v)}</h3><p>${esc(l)}</p></div>`).join('');
    document.getElementById('em-hint').innerHTML = c.driver === 'log'
        ? '⚠️ Aucun e-mail réel n\'est envoyé : définissez <code>MAIL_DRIVER</code> (brevo / resend / smtp) dans les variables d\'environnement.'
        : `Expéditeur : <strong>${esc(c.from)}</strong>`;
    await loadEmails();
    UI.icons();
}

async function loadEmails() {
    const p = new URLSearchParams({ limit: 60 });
    const q = document.getElementById('em-q').value, s = document.getElementById('em-status').value;
    if (q) p.set('q', q);
    if (s) p.set('status', s);
    const d = await api(A + 'email_logs.php?' + p);
    const ST = { SENT: ['success', 'Envoyé'], FAILED: ['danger', 'Échec'], SIMULE: ['info', 'Simulé'], PENDING: ['warning', 'En attente'] };
    document.getElementById('em-table').innerHTML = UI.table([
        { h: 'Date', r: m => fmtDate(m.created_at) },
        { h: 'Destinataire', r: m => `<strong>${esc(m.to_name || '')}</strong><br><small>${esc(m.to_email)}</small>` },
        { h: 'Objet', r: m => esc(m.subject) },
        { h: 'Événement', r: m => `<span class="badge-cat">${esc(m.event || '—')}</span>` },
        { h: 'Statut', r: m => { const [c, l] = ST[m.status] || ['muted', m.status]; return `<span class="status-badge ${c}" title="${esc(m.error || '')}">${l}</span>`; } },
        { h: '', r: m => m.status === 'FAILED' ? `<button class="btn btn-outline btn-sm" onclick="resendMail(${m.id})">Renvoyer</button>` : '' },
    ], d.rows, 'Aucun e-mail pour le moment.');
}

async function sendTestMail() {
    const to = document.getElementById('em-test').value;
    if (!to) return showToast('Saisissez une adresse e-mail.', 'warning');
    try { const r = await post(A + 'email_logs.php', { action: 'test', to }); showToast(r.message); loadEmailsView(); }
    catch (e) { fail(e); loadEmailsView(); }
}

async function resendMail(id) {
    try { const r = await post(A + 'email_logs.php', { action: 'resend', id }); showToast(r.message); }
    catch (e) { fail(e); }
    loadEmailsView();
}

/* ============================================================
   COMPTES EN ATTENTE
   ============================================================ */
let PENDING = [];
async function loadPending() {
    PENDING = await api(A + 'pending_accounts.php');
    document.getElementById('pending-table').innerHTML = UI.table([
        { h: 'Utilisateur', r: u => avatar(u.prenom, u.nom, u.email) },
        { h: 'Rôle', r: u => `<span class="badge-cat">${esc(ROLES[u.role] || u.role)}</span>` },
        { h: 'Téléphone', r: u => esc(u.telephone || '—') },
        { h: 'Demande du', r: u => fmtDate(u.date) },
        {
            h: 'Décision', r: u => `
            <button class="btn btn-primary btn-sm" onclick="decide(${u.id},'approve')">Approuver</button>
            <button class="btn btn-outline btn-sm" onclick="decide(${u.id},'reject')">Refuser</button>`
        },
    ], PENDING, 'Aucune demande en attente.');
}

async function decide(id, action) {
    if (action === 'reject' && !UI.confirmAction('Refuser ce compte ?')) return;
    try { const r = await post(A + 'pending_accounts.php', { id, action }); showToast(r.message); loadPending(); refreshBadges(); }
    catch (e) { fail(e); }
}

async function bulkDecide(action) {
    if (!PENDING.length) return showToast('Rien à traiter.', 'info');
    if (!UI.confirmAction(`Approuver les ${PENDING.length} comptes en attente ?`)) return;
    for (const u of PENDING) { try { await post(A + 'pending_accounts.php', { id: u.id, action }); } catch (e) {} }
    showToast('Traitement terminé.');
    loadPending(); refreshBadges();
}

/* ============================================================
   PRÉ-INSCRIPTIONS
   ============================================================ */
let PRE = [], PRE_ID = null;
async function loadPrereg() {
    PRE = await api(A + 'pre_registrations.php');
    document.getElementById('prereg-table').innerHTML = UI.table([
        { h: 'Enfant', r: r => `<strong>${esc(r.prenom + ' ' + r.nom)}</strong><br><small>${fmtDate(r.date_naissance)}</small>` },
        { h: 'Niveau', r: r => esc(r.niveau_libelle || '—') },
        { h: 'Parent', r: r => esc(r.parent_nom) + (r.parent_telephone ? `<br><small>${esc(r.parent_telephone)}</small>` : '') },
        { h: 'Déposée le', r: r => fmtDate(r.created_at) },
        { h: 'Statut', r: r => badge(r.statut) },
        {
            h: 'Décision', r: r => r.statut === 'EN_ATTENTE' ? `
            <button class="btn btn-primary btn-sm" onclick="openPre(${r.id})">Accepter</button>
            <button class="btn btn-outline btn-sm" onclick="rejectPre(${r.id})">Refuser</button>` : ''
        },
    ], PRE, "Aucune demande d'inscription.");
}

async function openPre(id) {
    const r = PRE.find(x => x.id == id);
    PRE_ID = id;
    document.getElementById('pre-name').textContent = `${r.prenom} ${r.nom}`;
    const cl = await api(A + 'classes.php');
    document.getElementById('pre-class').innerHTML = '<option value="">Automatique (selon le niveau)</option>' +
        cl.map(c => `<option value="${c.id}" ${r.niveau_id && c.niveau_id == r.niveau_id ? 'selected' : ''}>${esc(c.nom)}</option>`).join('');
    UI.openModal('pre-modal');
}

async function confirmPre() {
    try {
        const r = await post(A + 'pre_registrations.php', { id: PRE_ID, action: 'approve', class_id: document.getElementById('pre-class').value || null });
        UI.closeModal('pre-modal'); showToast(r.message); loadPrereg(); refreshBadges();
    } catch (e) { fail(e); }
}

async function rejectPre(id) {
    if (!UI.confirmAction('Refuser cette demande ?')) return;
    try { await post(A + 'pre_registrations.php', { id, action: 'reject' }); showToast('Demande refusée.'); loadPrereg(); refreshBadges(); }
    catch (e) { fail(e); }
}

/* ============================================================
   ÉVALUATIONS
   ============================================================ */
async function loadEvaluations() {
    const rows = await api(A + 'evaluations.php');
    document.getElementById('eval-table').innerHTML = UI.table([
        { h: 'Date', r: e => fmtDate(e.date_eval) },
        { h: 'Évaluation', r: e => `<strong>${esc(e.titre)}</strong>` },
        { h: 'Classe', r: e => esc(e.classe_nom || '—') },
        { h: 'Matière', r: e => esc(e.matiere_nom || '—') },
        { h: 'Enseignant', r: e => esc(e.enseignant_nom || '—') },
        { h: 'Trim.', r: e => esc(e.trimestre) },
        { h: 'Barème / coef.', r: e => `${e.bareme} / ${e.coefficient}` },
        { h: '', r: e => `<button class="btn btn-outline btn-sm" onclick="deleteEvaluation(${e.id})"><i data-lucide="trash-2"></i> Supprimer</button>` },
    ], rows, 'Aucune évaluation.');
    UI.icons();
}

async function deleteEvaluation(id) {
    if (!UI.confirmAction('Supprimer cette évaluation et ses notes ?')) return;
    try { await del(A + 'evaluations.php?id=' + id); showToast('Évaluation supprimée.'); loadEvaluations(); }
    catch (e) { fail(e); }
}

/* ============================================================
   BULLETINS
   ============================================================ */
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
        { h: 'Élève', r: b => `<strong>${esc(b.eleve_nom)}</strong>` },
        { h: 'Classe', r: b => esc(b.classe_nom || '—') },
        { h: 'Trim.', r: b => esc(b.trimestre) },
        { h: 'Moyenne', r: b => `<strong class="${UI.noteClass(b.moyenne_generale)}">${fmtNote(b.moyenne_generale)}</strong>` },
        { h: 'Rang', r: b => b.rang ? `${b.rang} / ${b.effectif_classe}` : '—' },
        { h: 'Mention', r: b => esc(b.mention || '—') },
        {
            h: 'Actions', r: b => `
            <button class="btn btn-primary btn-sm" onclick="openRc(${b.id})">Voir</button>
            <button class="btn btn-outline btn-sm" onclick="deleteRc(${b.id})"><i data-lucide="trash-2"></i></button>`
        },
    ], RC, 'Aucun bulletin. Générez ceux d\'une classe ci-dessus.');
    UI.icons();
}

async function generateClass() {
    const class_id = +document.getElementById('rc-class').value, trimestre = document.getElementById('rc-tri').value;
    if (!class_id) return showToast('Choisissez une classe.', 'warning');
    try { const r = await post(A + 'report_cards.php', { action: 'generate_class', class_id, trimestre }); showToast(r.message); loadReportCards(); }
    catch (e) { fail(e); }
}

async function openRc(id) {
    const b = await api(A + 'report_cards.php?id=' + id);
    window._rc = b;
    document.getElementById('rc-detail').innerHTML = Bulletin.html(b, b.eleve_nom) + `
        <div class="card" style="margin-top:12px;padding:14px">
            <div class="form-group"><label>Appréciation du conseil de classe</label><textarea id="rc-appr" rows="3">${esc(b.appreciation || '')}</textarea></div>
            <div class="form-actions">
                <button class="btn btn-outline" onclick="Bulletin.print(window._rc)"><i data-lucide="printer"></i> Imprimer / PDF</button>
                <button class="btn btn-primary" onclick="saveAppr(${b.id})">Enregistrer l'appréciation</button>
            </div>
        </div>`;
    UI.icons();
    document.getElementById('rc-detail').scrollIntoView({ behavior: 'smooth' });
}

async function saveAppr(id) {
    try { await put(A + 'report_cards.php', { id, appreciation: document.getElementById('rc-appr').value }); showToast('Appréciation enregistrée.'); loadReportCards(); }
    catch (e) { fail(e); }
}

async function deleteRc(id) {
    if (!UI.confirmAction('Supprimer ce bulletin ?')) return;
    try { await del(A + 'report_cards.php?id=' + id); showToast('Bulletin supprimé.'); loadReportCards(); }
    catch (e) { fail(e); }
}

/* ============================================================
   JOURNAL D'ACTIVITÉ
   ============================================================ */
let AU = { offset: 0, limit: 25, total: 0, rows: [] };
async function loadAudit(offset = AU.offset) {
    AU.offset = offset;
    const p = new URLSearchParams({ limit: AU.limit, offset });
    [['au-q', 'q'], ['au-action', 'action'], ['au-role', 'role'], ['au-from', 'date_from'], ['au-to', 'date_to']]
        .forEach(([id, k]) => { const v = document.getElementById(id).value; if (v) p.set(k, v); });
    const d = await api(A + 'audit_logs.php?' + p);
    AU.rows = d.rows; AU.total = d.total;
    document.getElementById('au-table').innerHTML = UI.table([
        { h: 'Date', r: l => `${fmtDate(l.created_at)}<br><small>${esc(String(l.created_at).slice(11, 19))}</small>` },
        { h: 'Utilisateur', r: l => `<strong>${esc(l.user_nom || 'Système')}</strong><br><small>${esc(ROLES[l.user_role] || l.user_role || '')}</small>` },
        { h: 'Action', r: l => `<span class="action-pill action-${esc(l.action)}">${esc(l.action)}</span>` },
        { h: 'Détail', r: l => esc(l.description || l.entity) },
        { h: 'IP', r: l => `<small>${esc(l.ip_address || '')}</small>` },
    ], d.rows, 'Aucune entrée dans le journal.');
    const pages = Math.max(1, Math.ceil(AU.total / AU.limit));
    document.getElementById('au-page').textContent = `Page ${Math.floor(offset / AU.limit) + 1} / ${pages} — ${AU.total} entrée(s)`;
    document.getElementById('au-prev').disabled = offset <= 0;
    document.getElementById('au-next').disabled = offset + AU.limit >= AU.total;
}
document.getElementById('au-prev').addEventListener('click', () => loadAudit(Math.max(0, AU.offset - AU.limit)).catch(fail));
document.getElementById('au-next').addEventListener('click', () => loadAudit(AU.offset + AU.limit).catch(fail));
document.getElementById('au-q').addEventListener('keydown', (e) => { if (e.key === 'Enter') loadAudit(0).catch(fail); });
function exportAudit() {
    UI.downloadCSV('journal-activite.csv',
        ['Date', 'Utilisateur', 'Rôle', 'Action', 'Détail', 'IP'],
        AU.rows.map(l => [l.created_at, l.user_nom, l.user_role, l.action, l.description, l.ip_address]));
}

/* ============================================================
   BADGES
   ============================================================ */
function setBadge(id, n) {
    const b = document.getElementById(id);
    if (!b) return;
    b.textContent = n;
    b.style.display = n ? '' : 'none';
}
async function refreshBadges() {
    try {
        const k = (await api(A + 'dashboard.php')).kpis;
        setBadge('b-pending', k.comptes_en_attente);
        setBadge('b-prereg', k.preinscriptions_en_attente);
        try { setBadge('b-contact', (await api(A + 'contact_messages.php')).filter(r => !+r.traite).length); } catch (e2) {}
    } catch (e) {}
}

/* ============================================================
   NAVIGATION
   ============================================================ */
const TITLES = {
    dashboard: 'Tableau de bord',
    alerts: 'Alertes',
    emails: 'Notifications e-mail',
    pending: 'Comptes en attente',
    prereg: 'Pré-inscriptions',
    evaluations: 'Évaluations',
    report_cards: 'Bulletins',
    payments: 'Paiements',
    add_payment: 'Nouveau paiement',
    fees: 'Frais de scolarité',
    unpaid: 'Impayés',
    stats: 'Statistiques avancées',
    attendance: 'Absences & retards',
    certificates: 'Certificats',
    contact: 'Messages du site',
    timetable_grid: 'Emploi du temps — grille',
    messages: 'Messagerie',
    audit: "Journal d'activité"
};
const hooks = {
    dashboard: loadDashboard,
    alerts: loadAlerts,
    emails: loadEmailsView,
    pending: loadPending,
    prereg: loadPrereg,
    evaluations: loadEvaluations,
    report_cards: loadRcView,
    payments: loadPayments,
    add_payment: loadAddPayment,
    fees: loadFees,
    unpaid: loadUnpaid,
    stats: loadStats,
    attendance: loadAttendance,
    certificates: loadCertificates,
    contact: loadContact,
    timetable_grid: loadTimetableGrid,
    messages: () => Messenger.init('msg-root'),
    audit: () => loadAudit(0)
};
Object.keys(ENT).forEach(k => { TITLES[k] = ENT[k].title; });

const show = UI.setupNav(TITLES, hooks);

// Entités CRUD partagent la vue générique
document.querySelectorAll('.nav-item[data-target]').forEach(it => {
    const k = it.dataset.target;
    if (ENT[k]) {
        it.addEventListener('click', () => {
            document.querySelectorAll('.view-section').forEach(v => v.classList.remove('active'));
            document.getElementById('view-generic').classList.add('active');
            openEntity(k).catch(fail);
        });
    }
});

/* ============================================================
   RACCOURCIS CLAVIER
   ============================================================ */
document.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') { e.preventDefault(); GlobalSearch.open(); }
    if (e.key === 'Escape') { GlobalSearch.close(); document.getElementById('notif-panel').classList.remove('open'); }
});
document.getElementById('global-search-input').addEventListener('input', (e) => GlobalSearch.search(e.target.value));

/* ============================================================
   INITIALISATION
   ============================================================ */
document.addEventListener('DOMContentLoaded', async () => {
    Theme.init();
    UI.icons();

    if (IS_SUPER) {
        try {
            const s = await api(A + 'super_admin/schools.php?action=list');
            document.getElementById('school-select').innerHTML = '<option value="">École : (choisir)</option>' +
                s.data.map(x => `<option value="${x.id}">${esc(x.name)}</option>`).join('');
        } catch (e) {}
    }

    loadDashboard().catch(fail);
    Messenger.refreshBadge();
    Notif.load();
});
</script>
</body>
</html>
