<?php
require_once __DIR__ . '/../includes/auth.php';
protegerPage('COMPTABLE');

$currentUser = [
    'id'     => $_SESSION['user_id'] ?? 0,
    'nom'    => $_SESSION['nom'] ?? '',
    'prenom' => $_SESSION['prenom'] ?? '',
    'email'  => $_SESSION['email'] ?? '',
    'role'   => $_SESSION['role'] ?? '',
];
$fullName = htmlspecialchars(trim($currentUser['prenom'] . ' ' . $currentUser['nom']), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Comptable - École Habib Bourguiba</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="admin-body accountant-theme">

    <div class="admin-layout">
        <!-- SIDEBAR -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <a href="#" class="logo">
                    <div class="logo-icon"><i data-lucide="calculator"></i></div>
                    <span class="logo-text">Espace Comptable</span>
                </a>
            </div>
            
            <div class="sidebar-nav">
                <a href="#" class="nav-item active" data-target="dashboard"><i data-lucide="layout-dashboard"></i> Tableau de bord</a>
                
                <div class="nav-divider">Recettes</div>
                <a href="#" class="nav-item" data-target="payments"><i data-lucide="wallet"></i> Paiements Élèves</a>
                <a href="#" class="nav-item" data-target="unpaid"><i data-lucide="alert-circle"></i> Suivi des Impayés <span class="badge-count">2</span></a>
                <a href="#" class="nav-item" data-target="fees"><i data-lucide="tag"></i> Grille Tarifaire</a>
                
                <div class="nav-divider">Dépenses</div>
                <a href="#" class="nav-item" data-target="expenses"><i data-lucide="receipt"></i> Gestion des Charges</a>
                <a href="#" class="nav-item" data-target="suppliers"><i data-lucide="truck"></i> Fournisseurs</a>

                <div class="nav-divider">Administratif</div>
                <a href="#" class="nav-item" data-target="registrations"><i data-lucide="user-plus"></i> Inscriptions</a>
            </div>
            
            <div class="sidebar-footer">
                <div class="user-mini">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($fullName ?: 'Comptable') ?>&background=10b981&color=fff" alt="Comptable">
                    <div>
                        <strong><?= $fullName ?: 'Comptable' ?></strong>
                        <span>Comptable</span>
                    </div>
                </div>
             
                  <a href="../api/auth/logout.php" class="logout-btn"><i data-lucide="log-out"></i> Déconnexion</a>
            </div>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="mobile-toggle" id="mobile-toggle"><i data-lucide="menu"></i></button>
                    <h2 id="page-title">Tableau de bord</h2>
                </div>
                <div class="topbar-right">
                    <button class="btn btn-primary btn-sm" onclick="document.getElementById('payment-modal').classList.add('active')">
                        <i data-lucide="plus"></i> Encaisser
                    </button>
                </div>
            </header>

            <div class="content-wrapper" id="content-wrapper">
                
                <!-- VUE 1 : DASHBOARD -->
                <div class="view-section active" id="view-dashboard">
                    <div class="page-header">
                        <div>
                            <h1>Bilan Financier</h1>
                            <p>Vue d'ensemble de la trésorerie et des prévisions.</p>
                        </div>
                        <div class="header-actions">
                            <button class="btn btn-outline" onclick="showToast('Rapport financier exporté en PDF', 'success')"><i data-lucide="download"></i> Exporter</button>
                        </div>
                    </div>

                    <div class="kpi-grid">
                        <div class="kpi-card">
                            <div class="kpi-icon bg-green"><i data-lucide="trending-up"></i></div>
                            <h3>12,500 TND</h3><p>Recettes (Octobre)</p>
                            <span class="trend up">+15% vs Sept</span>
                        </div>
                        <div class="kpi-card">
                            <div class="kpi-icon bg-red"><i data-lucide="trending-down"></i></div>
                            <h3>4,200 TND</h3><p>Dépenses (Octobre)</p>
                            <span class="trend down">+5% vs Sept</span>
                        </div>
                        <div class="kpi-card">
                            <div class="kpi-icon bg-blue"><i data-lucide="wallet"></i></div>
                            <h3>8,300 TND</h3><p>Solde Net (Mois)</p>
                            <span class="trend up">Bénéfice</span>
                        </div>
                        <div class="kpi-card">
                            <div class="kpi-icon bg-orange"><i data-lucide="percent"></i></div>
                            <h3>78%</h3><p>Taux de recouvrement</p>
                            <span class="trend down">-2% vs objectif</span>
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="card">
                            <div class="card-header-fun"><h3>Évolution des recettes</h3></div>
                            <div class="chart-container">
                                <div class="chart-bars">
                                    <div class="chart-bar-wrap"><div class="chart-bar" style="height: 60%;"><span class="chart-bar-value">8k</span></div><span class="chart-bar-label">Sep</span></div>
                                    <div class="chart-bar-wrap"><div class="chart-bar" style="height: 80%;"><span class="chart-bar-value">12k</span></div><span class="chart-bar-label">Oct</span></div>
                                    <div class="chart-bar-wrap"><div class="chart-bar" style="height: 75%;"><span class="chart-bar-value">11k</span></div><span class="chart-bar-label">Nov</span></div>
                                    <div class="chart-bar-wrap"><div class="chart-bar" style="height: 90%;"><span class="chart-bar-value">14k</span></div><span class="chart-bar-label">Déc</span></div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header-fun">
                                <h3><i data-lucide="alert-triangle" style="width:16px; display:inline; color:#ef4444;"></i> Alertes Impayés</h3>
                                <a href="#" class="link-sm" onclick="document.querySelector('[data-target=unpaid]').click(); return false;">Tout voir</a>
                            </div>
                            <div class="dash-list">
                                <div class="dash-item" style="border-left: 3px solid #ef4444;">
                                    <div class="dash-icon bg-red"><i data-lucide="user"></i></div>
                                    <div class="dash-info">
                                        <h4>Adam Ben Salah (CP-A)</h4>
                                        <p>Solde impayé : <strong class="text-red">-400 TND</strong></p>
                                    </div>
                                    <button class="btn btn-outline btn-sm" onclick="openRelanceModal('Adam Ben Salah')">Relancer</button>
                                </div>
                                <div class="dash-item" style="border-left: 3px solid #ef4444;">
                                    <div class="dash-icon bg-red"><i data-lucide="user"></i></div>
                                    <div class="dash-info">
                                        <h4>Sami Trabelsi (CE1-B)</h4>
                                        <p>Solde impayé : <strong class="text-red">-500 TND</strong></p>
                                    </div>
                                    <button class="btn btn-outline btn-sm" onclick="openRelanceModal('Sami Trabelsi')">Relancer</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- VUE 2 : PAIEMENTS -->
                <div class="view-section" id="view-payments">
                    <div class="page-header">
                        <div><h1>Paiements Élèves</h1><p>Historique des encaissements et reçus.</p></div>
                        <button class="btn btn-primary" onclick="document.getElementById('payment-modal').classList.add('active')"><i data-lucide="plus"></i> Nouveau Paiement</button>
                    </div>
                    <div class="card table-card">
                        <table class="data-table">
                            <thead><tr><th>N° Reçu</th><th>Élève</th><th>Montant</th><th>Date</th><th>Mode</th><th>Statut</th><th>Actions</th></tr></thead>
                            <tbody>
                                <tr>
                                    <td><strong>REC-2026-045</strong></td>
                                    <td>Youssef Ben Ali</td>
                                    <td class="text-green">400 TND</td>
                                    <td>12/10/2026</td>
                                    <td>Espèces</td>
                                    <td><span class="status-badge success">Validé</span></td>
                                    <td><button class="btn btn-outline btn-sm" onclick="showToast('Téléchargement du PDF...', 'success')"><i data-lucide="download"></i> PDF</button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- VUE 3 : IMPAYÉS -->
                <div class="view-section" id="view-unpaid">
                    <div class="page-header">
                        <div><h1>Suivi des Impayés</h1><p>Identifiez les soldes négatifs et lancez les relances.</p></div>
                        <button class="btn btn-outline" onclick="showToast('Export Excel généré !', 'success')"><i data-lucide="download"></i> Exporter Excel</button>
                    </div>
                    <div class="card table-card">
                        <table class="data-table">
                            <thead><tr><th>Élève</th><th>Classe</th><th>Total Dû</th><th>Total Payé</th><th>Solde</th><th>Actions</th></tr></thead>
                            <tbody>
                                <tr>
                                    <td><strong>Adam Ben Salah</strong></td>
                                    <td>CP-A</td>
                                    <td>800 TND</td>
                                    <td>400 TND</td>
                                    <td class="text-red" style="font-weight:700;">-400 TND</td>
                                    <td><button class="btn btn-outline btn-sm" onclick="openRelanceModal('Adam Ben Salah')"><i data-lucide="mail"></i> Relancer</button></td>
                                </tr>
                                <tr>
                                    <td><strong>Sami Trabelsi</strong></td>
                                    <td>CE1-B</td>
                                    <td>800 TND</td>
                                    <td>300 TND</td>
                                    <td class="text-red" style="font-weight:700;">-500 TND</td>
                                    <td><button class="btn btn-outline btn-sm" onclick="openRelanceModal('Sami Trabelsi')"><i data-lucide="mail"></i> Relancer</button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- VUE 4 : GRILLE TARIFAIRE -->
                <div class="view-section" id="view-fees">
                    <div class="page-header">
                        <div><h1>Grille Tarifaire</h1><p>Définissez les frais par niveau et par échéance.</p></div>
                        <button class="btn btn-primary" onclick="showToast('Formulaire d\'ajout de tarif ouvert', 'success')"><i data-lucide="plus"></i> Nouveau Tarif</button>
                    </div>
                    <div class="card table-card">
                        <table class="data-table">
                            <thead><tr><th>Type de frais</th><th>Niveau</th><th>Montant</th><th>Échéance</th><th>Actions</th></tr></thead>
                            <tbody>
                                <tr><td><strong>Frais d'inscription</strong></td><td>Tous</td><td class="text-green">150 TND</td><td>01 Sept</td><td><button class="icon-btn-sm"><i data-lucide="edit"></i></button></td></tr>
                                <tr><td><strong>Scolarité (Tranche 1)</strong></td><td>CP</td><td class="text-green">400 TND</td><td>15 Oct</td><td><button class="icon-btn-sm"><i data-lucide="edit"></i></button></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- VUE 5 : CHARGES -->
                <div class="view-section" id="view-expenses">
                    <div class="page-header">
                        <div><h1>Gestion des Charges</h1><p>Suivi des factures (Eau, Électricité, Loyer...).</p></div>
                        <button class="btn btn-primary" onclick="document.getElementById('expense-modal').classList.add('active')"><i data-lucide="plus"></i> Enregistrer une charge</button>
                    </div>
                    <div class="card table-card">
                        <table class="data-table">
                            <thead><tr><th>Date</th><th>Type</th><th>Fournisseur</th><th>Montant</th><th>Statut</th><th>Actions</th></tr></thead>
                            <tbody>
                                <tr><td>05/10/2026</td><td><span class="dash-badge warning">Variable</span></td><td><strong>STEG</strong></td><td class="text-red">-350 TND</td><td><span class="status-badge success">Payé</span></td><td><button class="icon-btn-sm"><i data-lucide="edit"></i></button></td></tr>
                                <tr><td>01/10/2026</td><td><span class="dash-badge info">Fixe</span></td><td><strong>Loyer</strong></td><td class="text-red">-1,500 TND</td><td><span class="status-badge success">Payé</span></td><td><button class="icon-btn-sm"><i data-lucide="edit"></i></button></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- VUE 6 : FOURNISSEURS -->
                <div class="view-section" id="view-suppliers">
                    <div class="page-header">
                        <div><h1>Fournisseurs</h1><p>Contacts et factures en attente.</p></div>
                        <button class="btn btn-primary" onclick="document.getElementById('supplier-modal').classList.add('active')">
                            <i data-lucide="plus"></i> Nouveau Fournisseur
                        </button>
                    </div>
                    
                    <div class="supplier-grid">
                        <div class="supplier-card">
                            <div class="kpi-icon bg-blue"><i data-lucide="zap"></i></div>
                            <h3>STEG (Électricité)</h3>
                            <p>Facture en attente : <strong class="text-red">350 TND</strong></p>
                            <button class="btn btn-outline btn-sm btn-block" onclick="showToast('Affichage de la facture STEG', 'success')">Voir la facture</button>
                        </div>
                        
                        <div class="supplier-card">
                            <div class="kpi-icon bg-cyan"><i data-lucide="droplet"></i></div>
                            <h3>SONEDE (Eau)</h3>
                            <p>Facture en attente : <strong class="text-red">120 TND</strong></p>
                            <button class="btn btn-outline btn-sm btn-block" onclick="showToast('Affichage de la facture SONEDE', 'success')">Voir la facture</button>
                        </div>
                        
                        <div class="supplier-card">
                            <div class="kpi-icon bg-orange"><i data-lucide="wifi"></i></div>
                            <h3>Orange (Internet)</h3>
                            <p>Payé le 01 Nov 2026</p>
                            <button class="btn btn-outline btn-sm btn-block" onclick="showToast('Affichage de l\'historique Orange', 'success')">Historique</button>
                        </div>
                    </div>
                </div>

                <!-- VUE 7 : INSCRIPTIONS -->
                <div class="view-section" id="view-registrations">
                    <div class="page-header">
                        <div><h1>Inscriptions</h1><p>Vérifiez les dossiers et les frais d'inscription.</p></div>
                        <button class="btn btn-primary" onclick="document.getElementById('student-modal').classList.add('active')"><i data-lucide="user-plus"></i> Nouvel Élève</button>
                    </div>
                    <div class="card table-card">
                        <table class="data-table">
                            <thead><tr><th>Matricule</th><th>Nom</th><th>Classe</th><th>Parent</th><th>Frais Inscription</th><th>Statut</th></tr></thead>
                            <tbody>
                                <tr><td>2026-001</td><td><strong>Youssef Ben Ali</strong></td><td>CP-A</td><td>Ahmed Ben Ali</td><td><span class="status-badge success">Payé</span></td><td><span class="status-badge success">Inscrit</span></td></tr>
                                <tr><td>2026-045</td><td><strong>Nouvel Élève</strong></td><td>-</td><td>M. X</td><td><span class="status-badge warning">En attente</span></td><td><span class="status-badge warning">En cours</span></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- =========================================
         MODALES
    ========================================= -->
    
    <!-- Modale Paiement -->
    <div class="modal-overlay" id="payment-modal">
        <div class="modal-content">
            <button class="modal-close" onclick="document.getElementById('payment-modal').classList.remove('active')"><i data-lucide="x"></i></button>
            <h2>Enregistrer un paiement</h2>
            <form onsubmit="event.preventDefault(); document.getElementById('payment-modal').classList.remove('active'); document.getElementById('receipt-modal').classList.add('active'); this.reset();">
                <div class="form-group"><label>Élève</label><select required><option value="">Sélectionner...</option><option>Youssef Ben Ali</option><option>Lina Trabelsi</option></select></div>
                <div class="form-row">
                    <div class="form-group"><label>Type de frais</label><select required><option>Scolarité</option><option>Inscription</option></select></div>
                    <div class="form-group"><label>Montant (TND)</label><input type="number" required placeholder="400" min="0"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Mode</label><select required><option>Espèces</option><option>Virement</option></select></div>
                    <div class="form-group"><label>Date</label><input type="date" required></div>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('payment-modal').classList.remove('active')">Annuler</button>
                    <button type="submit" class="btn btn-primary">Valider et générer le reçu</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modale Charge -->
    <div class="modal-overlay" id="expense-modal">
        <div class="modal-content">
            <button class="modal-close" onclick="document.getElementById('expense-modal').classList.remove('active')"><i data-lucide="x"></i></button>
            <h2>Enregistrer une charge</h2>
            <form onsubmit="event.preventDefault(); showToast('Charge enregistrée !', 'success'); document.getElementById('expense-modal').classList.remove('active'); this.reset();">
                <div class="form-row">
                    <div class="form-group"><label>Type</label><select required><option>Électricité (STEG)</option><option>Eau (SONEDE)</option><option>Loyer</option></select></div>
                    <div class="form-group"><label>Fournisseur</label><input type="text" required placeholder="Ex: STEG"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Montant (TND)</label><input type="number" required step="0.001"></div>
                    <div class="form-group"><label>Date</label><input type="date" required></div>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('expense-modal').classList.remove('active')">Annuler</button>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modale Fournisseur -->
    <div class="modal-overlay" id="supplier-modal">
        <div class="modal-content">
            <button class="modal-close" onclick="document.getElementById('supplier-modal').classList.remove('active')"><i data-lucide="x"></i></button>
            <h2>Ajouter un fournisseur</h2>
            <form onsubmit="event.preventDefault(); showToast('Fournisseur ajouté avec succès !', 'success'); document.getElementById('supplier-modal').classList.remove('active'); this.reset();">
                <div class="form-group">
                    <label>Nom du fournisseur</label>
                    <input type="text" required placeholder="Ex: STEG, SONEDE, Orange...">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Catégorie</label>
                        <select required>
                            <option>Électricité</option>
                            <option>Eau</option>
                            <option>Internet / Téléphone</option>
                            <option>Maintenance</option>
                            <option>Autre</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Téléphone</label>
                        <input type="tel" placeholder="Ex: 71 000 000">
                    </div>
                </div>
                <div class="form-group">
                    <label>Email de contact</label>
                    <input type="email" placeholder="contact@fournisseur.com">
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('supplier-modal').classList.remove('active')">Annuler</button>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODALE RELANCE -->
    <div class="modal-overlay" id="relance-modal">
        <div class="modal-content">
            <button class="modal-close" onclick="document.getElementById('relance-modal').classList.remove('active')"><i data-lucide="x"></i></button>
            <h2>Envoyer une relance</h2>
            <p style="color:var(--text-muted); margin-bottom:16px;">À l'attention de la famille de <strong id="relance-student-name" style="color:white;"></strong></p>
            
            <form onsubmit="event.preventDefault(); sendRelance();">
                <div class="form-group">
                    <label>Motif de la relance</label>
                    <select id="relance-type" required>
                        <option value="Impayé scolaire">Impayé scolaire</option>
                        <option value="Retard de paiement">Retard de paiement</option>
                        <option value="Autre">Autre</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Message personnalisé (Optionnel)</label>
                    <textarea id="relance-message" rows="4" placeholder="Ex: Nous vous rappelons que la tranche 1 est due..."></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('relance-modal').classList.remove('active')">Annuler</button>
                    <button type="submit" class="btn btn-primary"><i data-lucide="send"></i> Envoyer la relance</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODALE NOUVEL ÉLÈVE -->
    <div class="modal-overlay" id="student-modal">
        <div class="modal-content">
            <button class="modal-close" onclick="document.getElementById('student-modal').classList.remove('active')"><i data-lucide="x"></i></button>
            <h2>Inscrire un nouvel élève</h2>
            <form onsubmit="event.preventDefault(); showToast('Élève inscrit avec succès !', 'success'); document.getElementById('student-modal').classList.remove('active'); this.reset();">
                <div class="form-row">
                    <div class="form-group"><label>Nom</label><input type="text" required placeholder="Ex: Ben Ali"></div>
                    <div class="form-group"><label>Prénom</label><input type="text" required placeholder="Ex: Youssef"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Date de naissance</label><input type="date" required></div>
                    <div class="form-group"><label>Classe</label><select required><option value="">Sélectionner...</option><option>CP-A</option><option>CE1-B</option></select></div>
                </div>
                <div class="form-group">
                    <label>Parent / Tuteur</label>
                    <input type="text" required placeholder="Nom complet du parent">
                </div>
                <div class="form-group">
                    <label>Frais d'inscription</label>
                    <select required>
                        <option value="Payé">Payé (150 TND)</option>
                        <option value="En attente">En attente</option>
                    </select>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('student-modal').classList.remove('active')">Annuler</button>
                    <button type="submit" class="btn btn-primary">Inscrire l'élève</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modale Reçu -->
    <div class="modal-overlay" id="receipt-modal">
        <div class="modal-content" style="text-align: center;">
            <div class="kpi-icon bg-green" style="width:64px; height:64px; margin:0 auto 20px; border-radius:50%;">
                <i data-lucide="check-circle" style="width:32px; height:32px;"></i>
            </div>
            <h2>Paiement enregistré !</h2>
            <p style="color:var(--text-muted); margin-bottom:24px;">Le reçu a été généré et envoyé aux parents.</p>
            
            <div class="receipt-box">
                <p><strong>N° Reçu :</strong> REC-2026-089</p>
                <p><strong>Élève :</strong> Youssef Ben Ali</p>
                <p><strong>Montant :</strong> <span class="text-green" style="font-weight:700;">400 TND</span></p>
            </div>
            <button class="btn btn-primary btn-block" onclick="showToast('Téléchargement du PDF...', 'success')" style="margin-bottom:12px;"><i data-lucide="download"></i> Télécharger le PDF</button>
            <button class="btn btn-outline btn-block" onclick="document.getElementById('receipt-modal').classList.remove('active')">Fermer</button>
        </div>
    </div>

    <!-- SCRIPT -->
    <script>
        // --- FONCTIONS GLOBALES ---
        
        window.showToast = function(message, type = 'success') {
            let container = document.querySelector('.toast-container');
            if (!container) { container = document.createElement('div'); container.className = 'toast-container'; document.body.appendChild(container); }
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            let icon = type === 'success' ? 'check-circle' : (type === 'warning' ? 'alert-triangle' : 'alert-circle');
            toast.innerHTML = `<i data-lucide="${icon}"></i> <span>${message}</span>`;
            container.appendChild(toast);
            if (window.lucide) lucide.createIcons();
            setTimeout(() => toast.classList.add('show'), 10);
            setTimeout(() => { toast.classList.remove('show'); setTimeout(() => toast.remove(), 300); }, 3500);
        };

        // Relance
        window.openRelanceModal = function(studentName) {
            document.getElementById('relance-student-name').textContent = studentName;
            document.getElementById('relance-message').value = '';
            document.getElementById('relance-modal').classList.add('active');
        };

        window.sendRelance = function() {
            const studentName = document.getElementById('relance-student-name').textContent;
            const type = document.getElementById('relance-type').value;
            
            document.getElementById('relance-modal').classList.remove('active');
            window.showToast(`Relance "${type}" envoyée aux parents de ${studentName} !`, 'success');
        };

        // Init
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();

            const navItems = document.querySelectorAll('.nav-item');
            const views = document.querySelectorAll('.view-section');
            const pageTitle = document.getElementById('page-title');

            navItems.forEach(item => {
                item.addEventListener('click', (e) => {
                    e.preventDefault();
                    const target = item.dataset.target;
                    
                    navItems.forEach(n => n.classList.remove('active'));
                    item.classList.add('active');
                    views.forEach(v => v.classList.remove('active'));
                    
                    const titleMap = {
                        dashboard: 'Tableau de bord', payments: 'Paiements Élèves', unpaid: 'Suivi des Impayés',
                        fees: 'Grille Tarifaire', expenses: 'Gestion des Charges', suppliers: 'Fournisseurs', registrations: 'Inscriptions'
                    };
                    
                    document.getElementById(`view-${target}`).classList.add('active');
                    pageTitle.textContent = titleMap[target];
                    if (window.innerWidth <= 768) document.getElementById('sidebar').classList.remove('active');
                });
            });

            document.getElementById('mobile-toggle').addEventListener('click', () => document.getElementById('sidebar').classList.toggle('active'));
        });
    </script>
</body>
</html>