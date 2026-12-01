<?php
require_once __DIR__ . '/../includes/auth.php';
protegerPage('PARENT'); 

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
    <title>Espace Parent - École Habib Bourguiba</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="../assets/css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<?php require_once __DIR__ . '/../includes/password_widget.php'; ?>
<body class="admin-body parent-theme">

    <div class="admin-layout">
        <!-- ============ SIDEBAR ============ -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <a href="#" class="logo">
                    <div class="logo-icon bg-cyan"><i data-lucide="users"></i></div>
                    <span class="logo-text">Espace Parent</span>
                </a>
            </div>

            <div class="child-selector">
                <label>Enfant suivi :</label>
                <select id="child-selector">
                    <option value="1">Youssef Ben Ali (CP-A)</option>
                    <option value="2">Lina Ben Ali (CE1-B)</option>
                </select>
            </div>

            <nav class="sidebar-nav">
                <a href="#" class="nav-item active" data-target="dashboard"><i data-lucide="layout-dashboard"></i> Tableau de bord</a>
                <a href="#" class="nav-item" data-target="grades"><i data-lucide="award"></i> Notes & Bulletins</a>
                <a href="#" class="nav-item" data-target="homework"><i data-lucide="book-marked"></i> Devoirs</a>
                <a href="#" class="nav-item" data-target="absences"><i data-lucide="calendar-x"></i> Absences</a>
                <a href="#" class="nav-item" data-target="payments"><i data-lucide="wallet"></i> Paiements & Reçus</a>
                <a href="#" class="nav-item" data-target="timetable"><i data-lucide="clock"></i> Emploi du temps</a>
                <a href="#" class="nav-item" data-target="messages"><i data-lucide="message-square"></i> Messagerie</a>

                <div class="nav-divider">Services</div>
                <a href="#" class="nav-item" data-target="pre-registration"><i data-lucide="user-plus"></i> Pré-inscription</a>
            </nav>

            <div class="sidebar-footer">
                <div class="user-mini">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($fullName ?: 'Parent') ?>&background=06b6d4&color=fff" alt="Parent">
                    <div>
                        <strong><?= $fullName ?: 'Parent' ?></strong>
                        <span>Parent d'élève</span>
                    </div>
                </div>
                <a href="../api/auth/logout.php" class="logout-btn"><i data-lucide="log-out"></i> Déconnexion</a>
            </div>
        </aside>

        <!-- ============ MAIN CONTENT ============ -->
        <main class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="mobile-toggle" id="mobile-toggle"><i data-lucide="menu"></i></button>
                    <h2 id="page-title">Tableau de bord</h2>
                </div>
                <div class="topbar-right">
                    <div class="notification-bell" id="notif-bell">
                        <i data-lucide="bell"></i>
                        <span class="dot"></span>
                    </div>
                </div>
            </header>

            <div class="content-wrapper" id="content-wrapper">
                
                <!-- VUE 1 : DASHBOARD -->
                <div class="view-section active" id="view-dashboard">
                    <div class="welcome-banner bg-gradient-cyan">
                        <div>
                            <h2>Bonjour, M. Ahmed 👋</h2>
                            <p>Voici le résumé de la scolarité de <strong id="dash-child-name">Youssef</strong>.</p>
                        </div>
                        <img src="https://cdn-icons-png.flaticon.com/512/3135/3135755.png" alt="Parent" class="banner-img">
                    </div>

                    <div class="kpi-grid">
                        <div class="kpi-card">
                            <div class="kpi-icon bg-blue"><i data-lucide="award"></i></div>
                            <h3>14.5<span class="kpi-sub">/20</span></h3>
                            <p>Moyenne Générale</p>
                        </div>
                        <div class="kpi-card">
                            <div class="kpi-icon bg-orange"><i data-lucide="wallet"></i></div>
                            <h3 class="text-red">500 TND</h3>
                            <p>Solde restant</p>
                        </div>
                        <div class="kpi-card">
                            <div class="kpi-icon bg-red"><i data-lucide="calendar-x"></i></div>
                            <h3>2</h3>
                            <p>Absences ce mois</p>
                        </div>
                        <div class="kpi-card">
                            <div class="kpi-icon bg-purple"><i data-lucide="book-marked"></i></div>
                            <h3>1</h3>
                            <p>Devoir à faire</p>
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="card">
                            <div class="card-header-fun">
                                <h3>Dernières notes</h3>
                                <a href="#" class="link-sm" onclick="document.querySelector('[data-target=grades]').click(); return false;">Tout voir</a>
                            </div>
                            <table class="data-table">
                                <thead><tr><th>Matière</th><th>Note</th><th>Date</th></tr></thead>
                                <tbody id="dash-grades-body"></tbody>
                            </table>
                        </div>
                        <div class="card">
                            <div class="card-header-fun">
                                <h3>Prochains devoirs</h3>
                                <a href="#" class="link-sm" onclick="document.querySelector('[data-target=homework]').click(); return false;">Tout voir</a>
                            </div>
                            <div class="dash-list" id="dash-homework-list"></div>
                        </div>
                    </div>
                </div>

                <!-- VUE 2 : NOTES -->
                <div class="view-section" id="view-grades">
                    <div class="page-header">
                        <div>
                            <h1>Notes & Bulletins</h1>
                            <p>Suivi des résultats scolaires de votre enfant.</p>
                        </div>
                        <button class="btn btn-primary" onclick="showToast('Téléchargement du bulletin PDF...', 'success')">
                            <i data-lucide="download"></i> Télécharger le Bulletin
                        </button>
                    </div>
                    <div class="card table-card">
                        <table class="data-table">
                            <thead>
                                <tr><th>Matière</th><th>Coefficient</th><th>Notes</th><th>Moyenne</th><th>Appréciation</th></tr>
                            </thead>
                            <tbody id="grades-table-body"></tbody>
                        </table>
                    </div>
                </div>

                <!-- VUE 3 : DEVOIRS -->
                <div class="view-section" id="view-homework">
                    <div class="page-header">
                        <div><h1>Devoirs</h1><p>Suivez les devoirs et les corrections.</p></div>
                    </div>
                    <div class="grid-2" id="homework-list"></div>
                </div>

                <!-- VUE 4 : ABSENCES -->
                <div class="view-section" id="view-absences">
                    <div class="page-header">
                        <div><h1>Absences</h1><p>Historique et justification des absences.</p></div>
                        <button class="btn btn-primary" onclick="document.getElementById('absence-modal').classList.add('active')"><i data-lucide="file-text"></i> Justifier une absence</button>
                    </div>
                    <div class="card table-card">
                        <table class="data-table">
                            <thead><tr><th>Date</th><th>Matière</th><th>Statut</th><th>Justificatif</th></tr></thead>
                            <tbody id="absences-table-body"></tbody>
                        </table>
                    </div>
                </div>

                <!-- VUE 5 : PAIEMENTS -->
                <div class="view-section" id="view-payments">
                    <div class="page-header">
                        <div><h1>Paiements & Reçus</h1><p>Gérez les frais de scolarité.</p></div>
                    </div>
                    <div class="card balance-card">
                        <div>
                            <p class="text-muted">Solde restant à payer</p>
                            <h2 class="text-red">500.000 TND</h2>
                            <p class="text-muted small">Prochaine échéance : 30 Nov 2026</p>
                        </div>
                        <button class="btn btn-primary" onclick="document.getElementById('online-payment-modal').classList.add('active')">
                            <i data-lucide="credit-card"></i> Payer en ligne
                        </button>
                    </div>
                    <div class="card table-card">
                        <div class="table-toolbar"><h3>Historique des paiements</h3></div>
                        <table class="data-table">
                            <thead><tr><th>Date</th><th>N° Reçu</th><th>Montant</th><th>Mode</th><th>Statut</th><th>Reçu PDF</th></tr></thead>
                            <tbody id="payments-table-body"></tbody>
                        </table>
                    </div>
                </div>

                <!-- VUE 6 : EMPLOI DU TEMPS -->
                <div class="view-section" id="view-timetable">
                    <div class="page-header">
                        <div><h1>Emploi du temps</h1><p>Le planning de la semaine.</p></div>
                    </div>
                    <div class="timeline-container">
                        <div class="timeline-day">
                            <div class="timeline-day-header">Lundi</div>
                            <div class="timeline-courses">
                                <div class="course-card bg-cyan-light">
                                    <div class="course-time">08:00 - 09:00</div>
                                    <div class="course-info"><h4>Mathématiques</h4><p>Salle 101 • M. Ali</p></div>
                                </div>
                                <div class="course-card bg-purple-light">
                                    <div class="course-time">10:00 - 11:00</div>
                                    <div class="course-info"><h4>Sciences</h4><p>Laboratoire</p></div>
                                </div>
                            </div>
                        </div>
                        <div class="timeline-day">
                            <div class="timeline-day-header">Mardi</div>
                            <div class="timeline-courses">
                                <div class="course-card bg-orange-light">
                                    <div class="course-time">09:00 - 10:00</div>
                                    <div class="course-info"><h4>Sport</h4><p>Gymnase</p></div>
                                </div>
                            </div>
                        </div>
                        <div class="timeline-day">
                            <div class="timeline-day-header">Mercredi</div>
                            <div class="timeline-courses">
                                <div class="course-card bg-blue-light">
                                    <div class="course-time">08:00 - 09:00</div>
                                    <div class="course-info"><h4>Français</h4><p>Salle 102 • Mme Sarah</p></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- VUE 7 : MESSAGERIE -->
                <div class="view-section" id="view-messages">
                    <div class="page-header"><h1>Messagerie</h1><p>Communiquez avec les enseignants.</p></div>
                    <div class="messaging-layout">
                        <div class="inbox">
                            <div class="inbox-header"><input type="text" placeholder="Rechercher un contact..."></div>
                            <div class="inbox-list" id="inbox-list">
                                <div class="inbox-item active" onclick="openChat('M. Mohamed Ali (Prof Maths)')">
                                    <h4>M. Mohamed Ali (Prof Maths)</h4>
                                    <p>Bonjour, concernant Youssef...</p>
                                </div>
                                <div class="inbox-item" onclick="openChat('Administration')">
                                    <h4>Administration</h4>
                                    <p>Votre reçu est disponible...</p>
                                </div>
                            </div>
                        </div>
                        <div class="chat-area">
                            <div class="chat-header"><h3 id="chat-name">Sélectionnez un contact</h3></div>
                            <div class="chat-messages" id="chat-messages"></div>
                            <div class="chat-input">
                                <input type="text" id="chat-input-field" placeholder="Écrivez un message...">
                                <button class="btn btn-primary" onclick="sendMessage()"><i data-lucide="send"></i></button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- VUE 8 : PRÉ-INSCRIPTION -->
                <div class="view-section" id="view-pre-registration">
                    <div class="page-header"><div><h1>Pré-inscription en ligne</h1><p>Inscrivez un nouvel enfant à l'école.</p></div></div>
                    <div class="card max-w-600">
                        <form onsubmit="event.preventDefault(); showToast('Demande de pré-inscription envoyée avec succès !', 'success'); this.reset();">
                            <div class="form-row">
                                <div class="form-group"><label>Nom de l'enfant</label><input type="text" required placeholder="Ex: Ali"></div>
                                <div class="form-group"><label>Prénom de l'enfant</label><input type="text" required placeholder="Ex: Mohamed"></div>
                            </div>
                            <div class="form-row">
                                <div class="form-group"><label>Date de naissance</label><input type="date" required></div>
                                <div class="form-group"><label>Niveau souhaité</label><select required><option value="">Sélectionner...</option><option value="CP">CP</option><option value="CE1">CE1</option></select></div>
                            </div>
                            <div class="form-group"><label>Antécédents médicaux / Allergies</label><textarea rows="3" placeholder="Ex: Allergie aux arachides..."></textarea></div>
                            <button type="submit" class="btn btn-primary btn-block mt-2">Soumettre la demande</button>
                        </form>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- =========================================
         MODALES
    ========================================= -->
    
    <!-- Modale : Justifier une absence -->
    <div class="modal-overlay" id="absence-modal">
        <div class="modal-content">
            <button class="modal-close" onclick="document.getElementById('absence-modal').classList.remove('active')"><i data-lucide="x"></i></button>
            <h2>Justifier une absence</h2>
            <form onsubmit="event.preventDefault(); showToast('Justificatif envoyé ! En attente de validation.', 'success'); document.getElementById('absence-modal').classList.remove('active'); this.reset();">
                <div class="form-group">
                    <label>Date de l'absence</label>
                    <input type="date" required>
                </div>
                <div class="form-group">
                    <label>Motif (Texte)</label>
                    <textarea rows="3" required placeholder="Ex: Maladie, rendez-vous médical..."></textarea>
                </div>
                <div class="form-group">
                    <label>Pièce jointe (Certificat médical, etc.)</label>
                    <input type="file" class="form-file" accept=".pdf,image/*">
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('absence-modal').classList.remove('active')">Annuler</button>
                    <button type="submit" class="btn btn-primary">Envoyer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modale : Détail du devoir -->
    <div class="modal-overlay" id="hw-detail-modal">
        <div class="modal-content">
            <button class="modal-close" onclick="document.getElementById('hw-detail-modal').classList.remove('active')"><i data-lucide="x"></i></button>
            <h2>Détails du devoir</h2>
            <div class="hw-meta">
                <span class="badge-cat Administratif">Mathématiques</span>
                <span class="text-muted small">À rendre le 15 Nov 2026</span>
            </div>
            <p class="mb-2">Faire les exercices 1 à 5 page 42.</p>
            
            <div class="hw-box">
                <h4>Statut de dépôt</h4>
                <span class="status-badge success">Rendu le 14 Nov 2026</span>
            </div>

            <div class="hw-box">
                <h4>Correction de l'enseignant</h4>
                <div class="grid-2">
                    <div>
                        <p class="text-muted small">Note obtenue</p>
                        <h3 class="text-green">16 / 20</h3>
                    </div>
                    <div>
                        <p class="text-muted small">Commentaire</p>
                        <p>Très bon travail !</p>
                    </div>
                </div>
                <button class="btn btn-outline btn-sm mt-1" onclick="showToast('Téléchargement du corrigé...', 'success')"><i data-lucide="eye"></i> Télécharger le corrigé</button>
            </div>
            
            <button class="btn btn-outline btn-block mt-2" onclick="document.getElementById('hw-detail-modal').classList.remove('active')">Fermer</button>
        </div>
    </div>

    <!-- Modale : PAIEMENT EN LIGNE -->
    <div class="modal-overlay" id="online-payment-modal">
        <div class="modal-content">
            <button class="modal-close" onclick="document.getElementById('online-payment-modal').classList.remove('active')"><i data-lucide="x"></i></button>
            <h2>Paiement en ligne sécurisé</h2>
            <p style="color:var(--text-muted); font-size:.9rem; margin-bottom:20px;">
                <i data-lucide="lock" style="width:14px; height:14px; display:inline; color:#10b981;"></i> 
                Transaction cryptée et sécurisée.
            </p>
            
            <form onsubmit="event.preventDefault(); document.getElementById('online-payment-modal').classList.remove('active'); document.getElementById('payment-success-modal').classList.add('active'); this.reset();">
                <div class="form-group">
                    <label>Montant à payer (TND)</label>
                    <input type="number" value="500" readonly style="background:rgba(255,255,255,0.05); color:var(--text-muted); font-weight:bold; cursor:not-allowed;">
                </div>
                <div class="form-group">
                    <label>Nom sur la carte</label>
                    <input type="text" required placeholder="Ex: AHMED BEN ALI" style="text-transform:uppercase;">
                </div>
                <div class="form-group">
                    <label>Numéro de carte</label>
                    <div class="input-wrapper">
                        <i data-lucide="credit-card"></i>
                        <input type="text" required placeholder="0000 0000 0000 0000" maxlength="19">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Date d'expiration</label>
                        <input type="text" required placeholder="MM/AA" maxlength="5">
                    </div>
                    <div class="form-group">
                        <label>CVC</label>
                        <input type="text" required placeholder="123" maxlength="4">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('online-payment-modal').classList.remove('active')">Annuler</button>
                    <button type="submit" class="btn btn-primary">Payer 500 TND</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modale : SUCCÈS DU PAIEMENT -->
    <div class="modal-overlay" id="payment-success-modal">
        <div class="modal-content" style="text-align: center;">
            <div class="kpi-icon bg-green" style="width:64px; height:64px; margin:0 auto 20px; border-radius:50%;">
                <i data-lucide="check-circle" style="width:32px; height:32px;"></i>
            </div>
            <h2>Paiement réussi !</h2>
            <p style="color:var(--text-muted); margin-bottom:24px;">Votre paiement de 500 TND a bien été pris en compte. Un reçu vous a été envoyé par email.</p>
            
            <button class="btn btn-primary btn-block" onclick="showToast('Téléchargement du reçu PDF...', 'success')" style="margin-bottom:12px;">
                <i data-lucide="download"></i> Télécharger le reçu
            </button>
            <button class="btn btn-outline btn-block" onclick="document.getElementById('payment-success-modal').classList.remove('active')">Fermer</button>
        </div>
    </div>

    <!-- SCRIPT -->
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) lucide.createIcons();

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

        const demoData = {
            child1: {
                name: "Youssef",
                grades: [
                    { mat: 'Mathématiques', coef: 3, notes: '15, 14.5', moy: 14.75, app: 'Très bien' },
                    { mat: 'Français', coef: 4, notes: '13, 14', moy: 13.50, app: 'Bien' },
                    { mat: 'Sciences', coef: 2, notes: '16, 15', moy: 15.50, app: 'Excellent' }
                ],
                payments: [
                    { date: '12/09/2026', recu: 'REC-2026-001', montant: '500 TND', mode: 'Espèces', statut: 'Validé' },
                    { date: '10/10/2026', recu: 'REC-2026-045', montant: '300 TND', mode: 'Virement', statut: 'Validé' }
                ],
                absences: [
                    { date: '05/10/2026', mat: 'Maths', statut: 'Justifiée' },
                    { date: '12/10/2026', mat: 'Français', statut: 'Non justifiée' }
                ],
                homeworks: [
                    { id: 1, mat: 'Mathématiques', titre: 'Exercices sur les fractions', date: '15 Nov 2026', desc: 'Faire les exercices 1 à 5 page 42.', submitted: true, note: '16/20', comment: 'Très bon travail.' }
                ]
            }
        };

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
                    'dashboard': 'Tableau de bord', 'grades': 'Notes & Bulletins', 'homework': 'Devoirs',
                    'absences': 'Absences', 'payments': 'Paiements', 'timetable': 'Emploi du temps',
                    'messages': 'Messagerie', 'pre-registration': 'Pré-inscription'
                };

                document.getElementById(`view-${target}`).classList.add('active');
                pageTitle.textContent = titleMap[target];

                if (window.innerWidth <= 768) document.getElementById('sidebar').classList.remove('active');
            });
        });

        document.getElementById('mobile-toggle').addEventListener('click', () => {
            document.getElementById('sidebar').classList.toggle('active');
        });

        function renderDashboard() {
            document.getElementById('dash-child-name').textContent = demoData.child1.name;
            
            const tbody = document.getElementById('dash-grades-body');
            if (tbody) {
                tbody.innerHTML = demoData.child1.grades.map(g => `
                    <tr><td>${g.mat}</td><td><strong>${g.moy}/20</strong></td><td>Récemment</td></tr>
                `).join('');
            }

            const hwList = document.getElementById('dash-homework-list');
            if (hwList) {
                hwList.innerHTML = demoData.child1.homeworks.map(hw => `
                    <div class="dash-item">
                        <div class="dash-icon bg-blue"><i data-lucide="book"></i></div>
                        <div class="dash-info">
                            <h4>${hw.titre}</h4>
                            <p>${hw.mat} • À rendre le ${hw.date}</p>
                        </div>
                        <button class="btn btn-primary btn-sm" onclick="openHwDetail(${hw.id})">Voir</button>
                    </div>
                `).join('');
                if (window.lucide) lucide.createIcons();
            }
        }

        function renderGrades() {
            const tbody = document.getElementById('grades-table-body');
            if (!tbody) return;
            tbody.innerHTML = demoData.child1.grades.map(g => `
                <tr>
                    <td><strong>${g.mat}</strong></td>
                    <td>${g.coef}</td>
                    <td>${g.notes}</td>
                    <td><strong>${g.moy}/20</strong></td>
                    <td><span class="status-badge ${g.moy >= 14 ? 'success' : 'warning'}">${g.app}</span></td>
                </tr>
            `).join('');
        }

        function renderHomeworks() {
            const container = document.getElementById('homework-list');
            if (!container) return;
            container.innerHTML = demoData.child1.homeworks.map(hw => `
                <div class="card hw-card">
                    <div class="hw-status ${hw.submitted ? 'success' : 'warning'}">${hw.submitted ? 'Rendu' : 'À faire'}</div>
                    <h3>${hw.titre}</h3>
                    <p class="text-muted small"><i data-lucide="book"></i> ${hw.mat}</p>
                    <p class="text-muted small"><i data-lucide="calendar"></i> Remise : ${hw.date}</p>
                    <div class="hw-actions">
                        <button class="btn btn-primary btn-sm" onclick="openHwDetail(${hw.id})">Voir détails & Correction</button>
                    </div>
                </div>
            `).join('');
            if (window.lucide) lucide.createIcons();
        }

        function renderAbsences() {
            const tbody = document.getElementById('absences-table-body');
            if (!tbody) return;
            tbody.innerHTML = demoData.child1.absences.map(a => `
                <tr>
                    <td>${a.date}</td>
                    <td>${a.mat}</td>
                    <td><span class="status-badge ${a.statut === 'Justifiée' ? 'success' : 'danger'}">${a.statut}</span></td>
                    <td>${a.statut === 'Justifiée' ? '<i data-lucide="check-circle" class="text-green"></i>' : '<button class="btn btn-outline btn-sm" onclick="document.getElementById(\'absence-modal\').classList.add(\'active\')">Justifier</button>'}</td>
                </tr>
            `).join('');
            if (window.lucide) lucide.createIcons();
        }

        function renderPayments() {
            const tbody = document.getElementById('payments-table-body');
            if (!tbody) return;
            tbody.innerHTML = demoData.child1.payments.map(p => `
                <tr>
                    <td>${p.date}</td>
                    <td><strong>${p.recu}</strong></td>
                    <td>${p.montant}</td>
                    <td>${p.mode}</td>
                    <td><span class="status-badge success">${p.statut}</span></td>
                    <td><button class="btn btn-outline btn-sm" onclick="showToast('Téléchargement du reçu PDF...', 'success')"><i data-lucide="download"></i> PDF</button></td>
                </tr>
            `).join('');
            if (window.lucide) lucide.createIcons();
        }

        window.openHwDetail = (id) => {
            document.getElementById('hw-detail-modal').classList.add('active');
        };

        window.openChat = (name) => {
            document.getElementById('chat-name').textContent = name;
            document.querySelectorAll('.inbox-item').forEach(item => {
                item.classList.remove('active');
                if (item.querySelector('h4').textContent === name) item.classList.add('active');
            });
            document.getElementById('chat-messages').innerHTML = `
                <div class="message received">Bonjour, comment se comporte Youssef ?</div>
                <div class="message sent">Bonjour, il participe très bien en classe !</div>
            `;
        };

        window.sendMessage = () => {
            const input = document.getElementById('chat-input-field');
            const text = input.value.trim();
            if (!text) return;
            const msgContainer = document.getElementById('chat-messages');
            msgContainer.innerHTML += `<div class="message sent">${text}</div>`;
            msgContainer.scrollTop = msgContainer.scrollHeight;
            input.value = '';
            showToast('Message envoyé !', 'success');
        };

        document.getElementById('chat-input-field')?.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); window.sendMessage(); }
        });

        renderDashboard();
        renderGrades();
        renderHomeworks();
        renderAbsences();
        renderPayments();
    });
    </script>
</body>
</html>