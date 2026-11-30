<?php
require_once __DIR__ . '/../includes/auth.php';
protegerPage('ENSEIGNANT'); 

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
    <title>Espace Enseignant - École Habib Bourguiba</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<?php require_once __DIR__ . '/../includes/password_widget.php'; ?>
<body class="admin-body teacher-theme">

    <div class="admin-layout">
        <!-- SIDEBAR -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <a href="#" class="logo">
                    <div class="logo-icon bg-green"><i data-lucide="presentation"></i></div>
                    <span class="logo-text">Espace Prof</span>
                </a>
            </div>
            
            <div class="user-mini">
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($fullName ?: 'Prof') ?>&background=10b981&color=fff" alt="Prof">
                <div>
                    <strong><?= $fullName ?: 'Enseignant' ?></strong>
                    <span>Enseignant</span>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="#" class="nav-item active" data-target="dashboard"><i data-lucide="layout-dashboard"></i> Vue d'ensemble</a>
                <a href="#" class="nav-item" data-target="grades"><i data-lucide="award"></i> Notes & Classes</a>
                <a href="#" class="nav-item" data-target="homework"><i data-lucide="book-marked"></i> Devoirs & Corrections</a>
                <a href="#" class="nav-item" data-target="absences"><i data-lucide="user-x"></i> Faire l'appel</a>
                <a href="#" class="nav-item" data-target="messages"><i data-lucide="message-square"></i> Messagerie</a>
            </nav>
            
            <div class="sidebar-footer">
                <a href="../api/auth/logout.php" class="logout-btn"><i data-lucide="log-out"></i> Déconnexion</a>
            </div>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="mobile-toggle" id="mobile-toggle"><i data-lucide="menu"></i></button>
                    <h2 id="page-title">Vue d'ensemble</h2>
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
                    <div class="welcome-banner bg-gradient-green" style="padding: 32px; border-radius: 16px; margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <h2 style="font-size: 1.8rem; color: white; margin-bottom: 8px;">Bonjour, M. Mohamed 👋</h2>
                            <p style="color: rgba(255,255,255,0.8);">Voici le résumé de vos classes et de vos actions du jour.</p>
                        </div>
                        <div class="kpi-icon bg-green" style="width: 80px; height: 80px; border-radius: 50%; margin: 0;">
                            <i data-lucide="graduation-cap" style="width: 40px; height: 40px;"></i>
                        </div>
                    </div>

                    <div class="kpi-grid">
                        <div class="kpi-card">
                            <div class="kpi-icon bg-blue"><i data-lucide="users"></i></div>
                            <h3>3</h3><p>Classes affectées</p>
                        </div>
                        <div class="kpi-card">
                            <div class="kpi-icon bg-orange"><i data-lucide="inbox"></i></div>
                            <h3>5</h3><p>Travaux à corriger</p>
                        </div>
                        <div class="kpi-card">
                            <div class="kpi-icon bg-green"><i data-lucide="bar-chart-2"></i></div>
                            <h3>13.5<span class="kpi-sub">/20</span></h3><p>Moyenne générale</p>
                        </div>
                        <div class="kpi-card">
                            <div class="kpi-icon bg-red"><i data-lucide="alert-triangle"></i></div>
                            <h3>4</h3><p>Élèves en difficulté</p>
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="card">
                            <div class="card-header-fun"><h3>Emploi du temps du jour</h3></div>
                            <div class="dash-list">
                                <div class="dash-item" style="border-left: 3px solid #3b82f6;">
                                    <div class="dash-icon bg-blue"><i data-lucide="clock"></i></div>
                                    <div class="dash-info">
                                        <h4>08:00 - 09:00 • Mathématiques</h4>
                                        <p>Classe CP-A • Salle 101</p>
                                    </div>
                                    <span class="status-badge success">Terminé</span>
                                </div>
                                <div class="dash-item" style="border-left: 3px solid #10b981;">
                                    <div class="dash-icon bg-green"><i data-lucide="clock"></i></div>
                                    <div class="dash-info">
                                        <h4>10:00 - 11:00 • Mathématiques</h4>
                                        <p>Classe CE1-B • Salle 102</p>
                                    </div>
                                    <span class="status-badge warning">En cours</span>
                                </div>
                            </div>
                        </div>
                        <div class="card">
                            <div class="card-header-fun"><h3>Alertes & Actions rapides</h3></div>
                            <div class="dash-list">
                                <div class="dash-item" style="border-left: 3px solid #ef4444;">
                                    <div class="dash-icon bg-red"><i data-lucide="user-x"></i></div>
                                    <div class="dash-info">
                                        <h4>Absence répétée</h4>
                                        <p>Lina Trabelsi a 3 absences non justifiées.</p>
                                    </div>
                                    <button class="btn btn-outline btn-sm" onclick="openRelanceModal('Lina Trabelsi')">Relancer</button>
                                </div>
                                <div class="dash-item" style="border-left: 3px solid #f59e0b;">
                                    <div class="dash-icon bg-orange"><i data-lucide="inbox"></i></div>
                                    <div class="dash-info">
                                        <h4>5 copies à corriger</h4>
                                        <p>Pour le Devoir Maison n°1.</p>
                                    </div>
                                    <button class="btn btn-primary btn-sm" onclick="document.querySelector('[data-target=homework]').click();">Corriger</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- VUE 2 : SAISIE DES NOTES -->
                <div class="view-section" id="view-grades">
                    <div class="page-header">
                        <div><h1>Notes & Classes</h1><p>Sélectionnez une classe pour saisir les notes.</p></div>
                    </div>

                    <div style="display: grid; grid-template-columns: 280px 1fr; gap: 24px;">
                        <div class="card" style="height: fit-content;">
                            <h3 style="margin-bottom: 16px;">Mes Classes</h3>
                            <div class="dash-list">
                                <div class="dash-item class-selector active" onclick="selectClass('CP-A', this)">
                                    <div class="dash-icon bg-blue"><i data-lucide="school"></i></div>
                                    <div class="dash-info"><h4>CP-A</h4><p>15 élèves</p></div>
                                </div>
                                <div class="dash-item class-selector" onclick="selectClass('CE1-B', this)">
                                    <div class="dash-icon bg-purple"><i data-lucide="school"></i></div>
                                    <div class="dash-info"><h4>CE1-B</h4><p>18 élèves</p></div>
                                </div>
                            </div>
                        </div>

                        <div>
                            <div id="class-content">
                                <div class="card table-card">
                                    <div class="table-toolbar">
                                        <div>
                                            <h3 id="current-class-title">Notes - CP-A</h3>
                                            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 4px;">Évaluation : Contrôle Continu 1</p>
                                        </div>
                                        <div style="display: flex; gap: 12px;">
                                            <button class="btn btn-primary btn-sm" onclick="showToast('Toutes les notes ont été enregistrées !', 'success')"><i data-lucide="save"></i> Enregistrer</button>
                                        </div>
                                    </div>
                                    <table class="data-table">
                                        <thead><tr><th>Élève</th><th>Note /20</th><th>Commentaire</th></tr></thead>
                                        <tbody id="grades-table-body">
                                            <!-- Rempli par JS -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- VUE 3 : DEVOIRS & CORRECTIONS -->
                <div class="view-section" id="view-homework">
                    <div class="page-header">
                        <div><h1>Devoirs & Corrections</h1><p>Gérez vos devoirs et corrigez les copies.</p></div>
                        <button class="btn btn-primary" onclick="document.getElementById('hw-modal').classList.add('active')"><i data-lucide="plus"></i> Nouveau Devoir</button>
                    </div>
                    
                    <div class="grid-2">
                        <!-- Colonne de gauche : Liste des devoirs -->
                        <div>
                            <div class="card">
                                <div class="card-header-fun"><h3>Devoirs en cours</h3></div>
                                <div class="dash-list" id="homework-list-sidebar">
                                    <div class="dash-item hw-sidebar-item active" onclick="openHwDetailModal('Exercices sur les fractions', 'CP-A', '15 Nov 2026', 'Faire les exercices 1 à 5 page 42.', 'exercices.pdf')">
                                        <div class="dash-info">
                                            <h4>Exercices sur les fractions</h4>
                                            <p>CP-A • Remise : 15 Nov 2026</p>
                                        </div>
                                        <span class="badge-count">2</span>
                                    </div>
                                    <div class="dash-item hw-sidebar-item" onclick="openHwDetailModal('Révision pour le contrôle', 'CE1-B', '20 Nov 2026', 'Relire le chapitre 2 et faire le résumé.', 'lien-video.html')">
                                        <div class="dash-info">
                                            <h4>Révision pour le contrôle</h4>
                                            <p>CE1-B • Remise : 20 Nov 2026</p>
                                        </div>
                                        <span class="badge-count">0</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Colonne de droite : Dépôts des élèves -->
                        <div>
                            <div class="card table-card" id="submissions-container">
                                <div class="table-toolbar">
                                    <h3 id="submission-title">Copies rendues (Exercices sur les fractions)</h3>
                                </div>
                                <table class="data-table">
                                    <thead><tr><th>Élève</th><th>Date Dépôt</th><th>Fichier/Lien</th><th>Statut</th><th>Actions</th></tr></thead>
                                    <tbody id="submissions-table-body">
                                        <tr>
                                            <td><strong>Youssef Ben Ali</strong></td>
                                            <td>14/11/2026</td>
                                            <td><a href="#" style="color:#3b82f6;" onclick="event.preventDefault(); showToast('Ouverture du fichier PDF de l\'élève...', 'success')"><i data-lucide="file-text" style="width:14px; display:inline;"></i> exercices.pdf</a></td>
                                            <td><span class="status-badge warning">À corriger</span></td>
                                            <td><button class="btn btn-primary btn-sm" onclick="openCorrectionModal('Youssef Ben Ali')">Corriger</button></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Adam Ben Salah</strong></td>
                                            <td>14/11/2026</td>
                                            <td><a href="https://docs.google.com" target="_blank" style="color:#3b82f6;"><i data-lucide="link" style="width:14px; display:inline;"></i> Lien Google Docs</a></td>
                                            <td><span class="status-badge warning">À corriger</span></td>
                                            <td><button class="btn btn-primary btn-sm" onclick="openCorrectionModal('Adam Ben Salah')">Corriger</button></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Lina Trabelsi</strong></td>
                                            <td>-</td>
                                            <td>-</td>
                                            <td><span class="status-badge danger">Non rendu</span></td>
                                            <td><button class="btn btn-outline btn-sm text-red" onclick="openRelanceModal('Lina Trabelsi')">Relancer</button></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- VUE 4 : FAIRE L'APPEL -->
                <div class="view-section" id="view-absences">
                    <div class="page-header">
                        <div><h1>Faire l'Appel</h1><p>Enregistrez les présences et absences du jour.</p></div>
                    </div>
                    <div class="card">
                        <div class="grid-2" style="margin-bottom:24px;">
                            <div class="form-group">
                                <label>Date</label>
                                <input type="date" id="attendance-date">
                            </div>
                            <div class="form-group">
                                <label>Classe</label>
                                <select>
                                    <option>CP-A</option>
                                    <option>CE1-B</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="dash-list">
                            <div class="attendance-row">
                                <div class="attendance-info">
                                    <img src="https://ui-avatars.com/api/?name=Youssef+Ben+Ali&background=random" alt="">
                                    <span><strong>Youssef Ben Ali</strong></span>
                                </div>
                                <div class="attendance-actions">
                                    <button class="btn-presence active" onclick="setAttendance(this)"><i data-lucide="check"></i> Présent</button>
                                    <button class="btn-presence absent" onclick="setAttendance(this)"><i data-lucide="x"></i> Absent</button>
                                </div>
                            </div>
                            <div class="attendance-row">
                                <div class="attendance-info">
                                    <img src="https://ui-avatars.com/api/?name=Lina+Trabelsi&background=random" alt="">
                                    <span><strong>Lina Trabelsi</strong></span>
                                </div>
                                <div class="attendance-actions">
                                    <button class="btn-presence active" onclick="setAttendance(this)"><i data-lucide="check"></i> Présent</button>
                                    <button class="btn-presence absent" onclick="setAttendance(this)"><i data-lucide="x"></i> Absent</button>
                                </div>
                            </div>
                        </div>
                        
                        <button class="btn btn-primary btn-block" style="margin-top:24px;" onclick="showToast('Appel enregistré avec succès !', 'success')">Enregistrer l'appel</button>
                    </div>
                </div>

                <!-- VUE 5 : MESSAGERIE -->
                <div class="view-section" id="view-messages">
                    <div class="page-header"><h1>Messagerie Parents</h1><p>Communiquez avec les familles.</p></div>
                    <div class="messaging-layout">
                        <div class="inbox">
                            <div class="inbox-header"><input type="text" placeholder="Rechercher..."></div>
                            <div class="inbox-list" id="inbox-list">
                                <div class="inbox-item active" onclick="openChat('M. Ahmed Ben Ali')">
                                    <h4>M. Ahmed Ben Ali</h4>
                                    <p>Parent de Youssef (CP-A)</p>
                                </div>
                            </div>
                        </div>
                        <div class="chat-area">
                            <div class="chat-header"><h3 id="chat-name">M. Ahmed Ben Ali</h3></div>
                            <div class="chat-messages" id="chat-messages">
                                <div class="message received">Bonjour, comment se comporte Youssef en classe ?</div>
                            </div>
                            <div class="chat-input">
                                <input type="text" id="chat-input-field" placeholder="Écrivez votre message...">
                                <button class="btn btn-primary" onclick="sendMessage()"><i data-lucide="send"></i></button>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- =========================================
         MODALES
    ========================================= -->
    
    <!-- Modale Création Devoir -->
    <div class="modal-overlay" id="hw-modal">
        <div class="modal-content">
            <button class="modal-close" onclick="document.getElementById('hw-modal').classList.remove('active')"><i data-lucide="x"></i></button>
            <h2>Créer un Devoir</h2>
            <form onsubmit="event.preventDefault(); addHomework(); document.getElementById('hw-modal').classList.remove('active'); this.reset();">
                <div class="form-group"><label>Titre</label><input type="text" id="hw-title" required placeholder="Ex: Exercices sur les fractions"></div>
                <div class="grid-2">
                    <div class="form-group"><label>Classe</label><select id="hw-class" required><option>CP-A</option><option>CE1-B</option></select></div>
                    <div class="form-group"><label>Date de remise</label><input type="date" id="hw-date" required></div>
                </div>
                <div class="form-group"><label>Description</label><textarea rows="3" id="hw-desc" placeholder="Consignes..."></textarea></div>
                
                <div class="form-group">
                    <label>Pièce jointe (Optionnel)</label>
                    <input type="file" class="form-file" accept=".pdf,image/*">
                </div>
                <div class="form-group">
                    <label>Ou Lien externe (Optionnel)</label>
                    <input type="url" placeholder="https://...">
                </div>

                <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('hw-modal').classList.remove('active')">Annuler</button>
                    <button type="submit" class="btn btn-primary">Publier le devoir</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modale Détails du Devoir -->
    <div class="modal-overlay" id="hw-detail-modal">
        <div class="modal-content">
            <button class="modal-close" onclick="document.getElementById('hw-detail-modal').classList.remove('active')"><i data-lucide="x"></i></button>
            <h2 id="detail-hw-title">Détails du devoir</h2>
            
            <div class="hw-meta" style="display:flex; justify-content:space-between; margin-bottom:16px;">
                <span class="badge-cat Administratif" id="detail-hw-class">CP-A</span>
                <span class="text-muted small" id="detail-hw-date">Remise : 15 Nov 2026</span>
            </div>
            
            <p id="detail-hw-desc" style="color:#e2e8f0; margin-bottom:24px; line-height:1.6;">Description...</p>
            
            <div class="hw-box" style="background:rgba(255,255,255,.02); border:1px solid var(--border); border-radius:12px; padding:16px; margin-bottom:24px;">
                <h4 style="color:white; margin-bottom:12px; font-size:.95rem;">Fichier / Lien fourni par le professeur</h4>
                <a href="#" id="detail-hw-file" onclick="event.preventDefault(); showToast('Ouverture du fichier joint...', 'success')" style="display:inline-flex; align-items:center; gap:8px; color:#3b82f6; text-decoration:underline;">
                    <i data-lucide="paperclip"></i> Télécharger la pièce jointe
                </a>
            </div>

            <button class="btn btn-outline btn-block" onclick="document.getElementById('hw-detail-modal').classList.remove('active')">Fermer</button>
        </div>
    </div>

    <!-- Modale Correction -->
    <div class="modal-overlay" id="correction-modal">
        <div class="modal-content">
            <button class="modal-close" onclick="document.getElementById('correction-modal').classList.remove('active')"><i data-lucide="x"></i></button>
            <h2>Corriger le travail</h2>
            <p style="color:var(--text-muted); margin-bottom:16px;">Élève : <strong id="correction-student-name" style="color:white;">Youssef Ben Ali</strong></p>
            
            <div class="alert-banner warning" style="background:rgba(59,130,246,.1); border:1px solid rgba(59,130,246,.3); color:#93c5fd; margin-bottom:16px;">
                <i data-lucide="file-text" style="color:#3b82f6;"></i>
                <a href="#" onclick="event.preventDefault(); showToast('Ouverture du fichier...', 'success')" style="color:#93c5fd; text-decoration:underline;">exercices.pdf</a>
            </div>

            <form onsubmit="event.preventDefault(); showToast('Note enregistrée et élève notifié !', 'success'); document.getElementById('correction-modal').classList.remove('active'); this.reset();">
                <div class="form-group">
                    <label>Note /20</label>
                    <input type="number" min="0" max="20" step="0.5" required placeholder="16">
                </div>
                <div class="form-group">
                    <label>Appréciation / Commentaire</label>
                    <textarea rows="3" placeholder="Ex: Très bon travail, attention aux erreurs d'orthographe..."></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('correction-modal').classList.remove('active')">Annuler</button>
                    <button type="submit" class="btn btn-primary">Enregistrer la note</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modale Relance -->
    <div class="modal-overlay" id="relance-modal">
        <div class="modal-content">
            <button class="modal-close" onclick="document.getElementById('relance-modal').classList.remove('active')"><i data-lucide="x"></i></button>
            <h2>Envoyer une relance</h2>
            <p style="color:var(--text-muted); margin-bottom:16px;">À l'attention de la famille de <strong id="relance-student-name" style="color:white;"></strong></p>
            
            <form onsubmit="event.preventDefault(); sendRelance();">
                <div class="form-group">
                    <label>Motif de la relance</label>
                    <select id="relance-type" required>
                        <option value="Absences répétées">Absences répétées</option>
                        <option value="Devoir non rendu">Devoir non rendu</option>
                        <option value="Comportement en classe">Comportement en classe</option>
                        <option value="Autre">Autre</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Message personnalisé (Optionnel)</label>
                    <textarea id="relance-message" rows="4" placeholder="Ex: Nous avons remarqué que l'élève a manqué plusieurs cours ces derniers temps..."></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('relance-modal').classList.remove('active')">Annuler</button>
                    <button type="submit" class="btn btn-primary"><i data-lucide="send"></i> Envoyer au parent</button>
                </div>
            </form>
        </div>
    </div>

    <!-- SCRIPT -->
    <script>
    // --- FONCTIONS GLOBALES (Hors DOMContentLoaded pour être accessibles partout) ---
    
    // 1. Toast System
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

    // 2. Ouvrir la modale de relance
    window.openRelanceModal = function(studentName) {
        document.getElementById('relance-student-name').textContent = studentName;
        document.getElementById('relance-message').value = '';
        document.getElementById('relance-modal').classList.add('active');
    };

    // 3. Envoyer la relance
    window.sendRelance = function() {
        const studentName = document.getElementById('relance-student-name').textContent;
        const type = document.getElementById('relance-type').value;
        
        document.getElementById('relance-modal').classList.remove('active');
        window.showToast(`Relance "${type}" envoyée aux parents de ${studentName} !`, 'success');
    };

    // 4. Ouvrir les détails du devoir
    window.openHwDetailModal = function(title, classe, date, desc, fileName) {
        document.getElementById('detail-hw-title').textContent = title;
        document.getElementById('detail-hw-class').textContent = classe;
        document.getElementById('detail-hw-date').textContent = `Remise : ${date}`;
        document.getElementById('detail-hw-desc').textContent = desc;
        document.getElementById('detail-hw-file').innerHTML = `<i data-lucide="paperclip"></i> ${fileName}`;
        
        document.getElementById('hw-detail-modal').classList.add('active');
        if (window.lucide) lucide.createIcons();
    };

    // 5. Ouvrir la modale de correction
    window.openCorrectionModal = function(studentName) {
        document.getElementById('correction-student-name').textContent = studentName;
        document.getElementById('correction-modal').classList.add('active');
    };

    // 6. Enregistrer un appel
    window.setAttendance = function(btn) {
        const row = btn.closest('.attendance-actions');
        row.querySelectorAll('.btn-presence').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
    };

    // 7. Ouvrir le chat
    window.openChat = function(name) {
        document.getElementById('chat-name').textContent = name;
        document.querySelectorAll('.inbox-item').forEach(item => {
            item.classList.remove('active');
            if (item.querySelector('h4').textContent === name) item.classList.add('active');
        });
        document.getElementById('chat-messages').innerHTML = `<div class="message received">Bonjour M. Ali, je souhaite avoir des nouvelles de mon enfant.</div>`;
    };

    // 8. Envoyer un message
    window.sendMessage = function() {
        const input = document.getElementById('chat-input-field');
        const text = input.value.trim();
        if (!text) return;
        const msgContainer = document.getElementById('chat-messages');
        msgContainer.innerHTML += `<div class="message sent">${text}</div>`;
        msgContainer.scrollTop = msgContainer.scrollHeight;
        input.value = '';
        window.showToast('Message envoyé avec succès !', 'success');
    };

    // 9. Sélectionner une classe
    window.selectClass = function(classe, element) {
        document.querySelectorAll('.class-selector').forEach(el => el.classList.remove('active'));
        element.classList.add('active');
        document.getElementById('current-class-title').textContent = `Notes - ${classe}`;
        
        const studentsData = {
            'CP-A': [{ id: 1, name: 'Youssef Ben Ali' }, { id: 2, name: 'Adam Ben Salah' }, { id: 3, name: 'Sami Trabelsi' }],
            'CE1-B': [{ id: 4, name: 'Lina Trabelsi' }, { id: 5, name: 'Nour Ben Ali' }]
        };
        const tbody = document.getElementById('grades-table-body');
        const students = studentsData[classe] || [];
        
        tbody.innerHTML = students.map(s => `
            <tr>
                <td><strong>${s.name}</strong></td>
                <td><input type="number" min="0" max="20" step="0.5" class="form-input-sm grade-input" style="width: 100px;" placeholder="/20"></td>
                <td><input type="text" class="form-input-sm grade-comment" placeholder="Appréciation..."></td>
            </tr>
        `).join('');
    };

    // 10. Ajouter un devoir
    window.addHomework = function() {
        const title = document.getElementById('hw-title').value;
        const classe = document.getElementById('hw-class').value;
        const date = document.getElementById('hw-date').value;
        const desc = document.getElementById('hw-desc').value;
        if (!title || !date) return;

        const list = document.getElementById('homework-list-sidebar');
        const newCard = document.createElement('div');
        newCard.className = 'dash-item hw-sidebar-item';
        newCard.setAttribute('onclick', `openHwDetailModal('${title}', '${classe}', '${date}', '${desc}', 'nouveau-fichier.pdf')`);
        newCard.innerHTML = `
            <div class="dash-info">
                <h4>${title}</h4>
                <p>${classe} • Remise : ${date}</p>
            </div>
            <span class="badge-count">0</span>
        `;
        list.prepend(newCard);
        if (window.lucide) lucide.createIcons();
        window.showToast('Devoir publié avec succès !', 'success');
    };

    // --- INITIALISATION ---
    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) lucide.createIcons();

        // Navigation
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
                    'dashboard': "Vue d'ensemble", 'grades': 'Notes & Classes', 'homework': 'Devoirs & Corrections',
                    'absences': "Faire l'appel", 'messages': 'Messagerie'
                };

                document.getElementById(`view-${target}`).classList.add('active');
                pageTitle.textContent = titleMap[target];
            });
        });

        document.getElementById('mobile-toggle').addEventListener('click', () => {
            document.getElementById('sidebar').classList.toggle('active');
        });

        // Initialiser avec CP-A
        setTimeout(() => {
            const firstClass = document.querySelector('.class-selector');
            if (firstClass) firstClass.click();
        }, 100);

        // Date par défaut
        const dateInput = document.getElementById('attendance-date');
        if (dateInput) dateInput.valueAsDate = new Date();

        // Entrée pour envoyer un message
        document.getElementById('chat-input-field')?.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); window.sendMessage(); }
        });
    });
    </script>
</body>
</html>