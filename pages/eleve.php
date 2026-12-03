<?php
require_once __DIR__ . '/../includes/auth.php';
protegerPage('ELEVE'); 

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
    <title>Espace Élève - École Habib Bourguiba</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<?php require_once __DIR__ . '/../includes/password_widget.php'; ?>
<body class="admin-body student-theme">

    <div class="admin-layout">
        <!-- SIDEBAR -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <a href="#" class="logo">
                    <div class="logo-icon bg-indigo"><i data-lucide="backpack"></i></div>
                    <span class="logo-text">Mon Espace</span>
                </a>
            </div>
            
            <div class="user-mini">
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($fullName ?: 'Élève') ?>&background=6366f1&color=fff" alt="Élève">
                <div>
                    <strong><?= $fullName ?: 'Élève' ?></strong>
                    <span>Classe : CP-A</span>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="#" class="nav-item active" data-target="dashboard"><i data-lucide="home"></i> Mon Accueil</a>
                <a href="#" class="nav-item" data-target="homework"><i data-lucide="book-open"></i> Mes Devoirs <span class="badge-count">2</span></a>
                <a href="#" class="nav-item" data-target="grades"><i data-lucide="award"></i> Mes Notes</a>
                <a href="#" class="nav-item" data-target="timetable"><i data-lucide="calendar"></i> Emploi du temps</a>
                <a href="#" class="nav-item" data-target="resources"><i data-lucide="folder"></i> Ressources</a>
                <a href="#" class="nav-item" data-target="messages"><i data-lucide="message-circle"></i> Messagerie</a>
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
                    <h2 id="page-title">Mon Accueil</h2>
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
                    <div class="welcome-banner bg-gradient-indigo">
                        <div>
                            <h2>Bonjour Youssef 👋</h2>
                            <p>Voici ce qui t'attend aujourd'hui.</p>
                        </div>
                        <div class="next-deadline-widget">
                            <p class="widget-label"><i data-lucide="clock"></i> Prochaine échéance</p>
                            <h3>Exercices sur les fractions</h3>
                            <div class="widget-countdown text-orange">Dans 2 jours</div>
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="card">
                            <div class="card-header-fun">
                                <h3>📚 Devoirs à faire</h3>
                                <a href="#" class="link-sm" onclick="document.querySelector('[data-target=homework]').click(); return false;">Tout voir</a>
                            </div>
                            <div class="dash-list">
                                <div class="dash-item">
                                    <div class="dash-icon bg-blue"><i data-lucide="book"></i></div>
                                    <div class="dash-info">
                                        <h4>Exercices sur les fractions</h4>
                                        <p>Mathématiques • À rendre dans 2 jours</p>
                                    </div>
                                    <button class="btn btn-primary btn-sm" onclick="openSubmitModal()">Déposer</button>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header-fun">
                                <h3>📝 Dernières corrections</h3>
                                <a href="#" class="link-sm" onclick="document.querySelector('[data-target=grades]').click(); return false;">Tout voir</a>
                            </div>
                            <div class="dash-list">
                                <div class="dash-item">
                                    <div class="dash-icon bg-green"><i data-lucide="award"></i></div>
                                    <div class="dash-info">
                                        <h4>Rédaction : Mon animal préféré</h4>
                                        <p>Français • Note : <strong class="text-green">16/20</strong></p>
                                    </div>
                                    <button class="btn btn-outline btn-sm" onclick="openCorrectionModal()">Voir</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- VUE 2 : DEVOIRS -->
                <div class="view-section" id="view-homework">
                    <div class="page-header">
                        <div><h1>Mes Devoirs</h1><p>Consulte et dépose tes travaux avant la date limite.</p></div>
                    </div>

                    <div class="grid-2">
                        <div class="card hw-card">
                            <div class="hw-status warning">À faire</div>
                            <span class="badge-cat Administratif" style="width:fit-content; margin-bottom:12px;">Mathématiques</span>
                            <h3>Exercices sur les fractions</h3>
                            <p class="text-muted small">Faire les exercices 1 à 5 page 42.</p>
                            <div class="mt-2" style="margin-top:12px; color:#f59e0b; font-weight:600; font-size:0.85rem;"><i data-lucide="clock" style="width:14px; display:inline;"></i> À rendre dans 2 jours</div>
                            <div class="hw-actions" style="margin-top:16px;">
                                <button class="btn btn-primary btn-sm" onclick="openSubmitModal()">Déposer mon travail</button>
                            </div>
                        </div>

                        <div class="card hw-card">
                            <div class="hw-status success">Noté</div>
                            <span class="badge-cat Pédagogique" style="width:fit-content; margin-bottom:12px;">Français</span>
                            <h3>Rédaction : Mon animal préféré</h3>
                            <p class="text-muted small">Écrire un texte de 10 lignes.</p>
                            <div class="mt-2" style="margin-top:12px; color:#10b981; font-weight:600; font-size:0.85rem;"><i data-lucide="check-circle" style="width:14px; display:inline;"></i> Rendu le 10 Nov 2026</div>
                            <div class="hw-actions" style="margin-top:16px;">
                                <button class="btn btn-outline btn-sm" onclick="openCorrectionModal()">Voir la correction</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- VUE 3 : NOTES -->
                <div class="view-section" id="view-grades">
                    <div class="page-header">
                        <div><h1>Mes Notes</h1><p>Suivi de tes résultats scolaires.</p></div>
                    </div>
                    <div class="card table-card">
                        <table class="data-table">
                            <thead><tr><th>Matière</th><th>Coefficient</th><th>Notes</th><th>Moyenne</th><th>Appréciation</th></tr></thead>
                            <tbody>
                                <tr>
                                    <td><strong>Mathématiques</strong></td>
                                    <td>3</td>
                                    <td>15, 14.5</td>
                                    <td><strong>14.75/20</strong></td>
                                    <td><span class="status-badge success">Très bien</span></td>
                                </tr>
                                <tr>
                                    <td><strong>Français</strong></td>
                                    <td>4</td>
                                    <td>13, 14</td>
                                    <td><strong>13.50/20</strong></td>
                                    <td><span class="status-badge success">Bien</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- VUE 4 : EMPLOI DU TEMPS -->
                <div class="view-section" id="view-timetable">
                    <div class="page-header">
                        <div><h1>Emploi du temps</h1><p>Ton planning pour la semaine.</p></div>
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

                <!-- VUE 5 : RESSOURCES -->
                <div class="view-section" id="view-resources">
                    <div class="page-header">
                        <div><h1>Ressources</h1><p>Documents et liens partagés par tes professeurs.</p></div>
                    </div>
                    <div class="grid-3">
                        <div class="card service-card">
                            <div class="kpi-icon bg-blue"><i data-lucide="file-text"></i></div>
                            <h3>Fiche de révision - Fractions</h3>
                            <p class="text-muted small">PDF • 2.4 MB</p>
                            <button class="btn btn-outline btn-sm" style="margin-top:12px;" onclick="openResourceModal('Fiche de révision - Fractions', 'Une fiche complète avec les règles de calcul et des exercices corrigés pour bien comprendre les fractions.', 'PDF')">Consulter</button>
                        </div>
                        <div class="card service-card">
                            <div class="kpi-icon bg-purple"><i data-lucide="youtube"></i></div>
                            <h3>Vidéo explicative</h3>
                            <p class="text-muted small">Lien externe</p>
                            <button class="btn btn-outline btn-sm" style="margin-top:12px;" onclick="openResourceModal('Vidéo explicative', 'Une vidéo créée par Mme Sarah pour expliquer la méthode de la division à deux chiffres.', 'Vidéo')">Ouvrir</button>
                        </div>
                    </div>
                </div>

                <!-- VUE 6 : MESSAGERIE -->
                <div class="view-section" id="view-messages">
                    <div class="page-header"><h1>Messagerie</h1><p>Communique avec tes professeurs.</p></div>
                    <div class="messaging-layout">
                        <div class="inbox">
                            <div class="inbox-header"><input type="text" placeholder="Rechercher..."></div>
                            <div class="inbox-list" id="inbox-list">
                                <div class="inbox-item active" onclick="openChat('M. Mohamed Ali')">
                                    <h4>M. Mohamed Ali</h4>
                                    <p>Bonjour Youssef, as-tu des questions...</p>
                                </div>
                            </div>
                        </div>
                        <div class="chat-area">
                            <div class="chat-header"><h3 id="chat-name">M. Mohamed Ali</h3></div>
                            <div class="chat-messages" id="chat-messages">
                                <div class="message received">Bonjour Youssef, as-tu des questions sur le devoir ?</div>
                                <div class="message sent">Oui, je ne comprends pas l'exercice 3.</div>
                            </div>
                            <div class="chat-input">
                                <input type="text" id="chat-input-field" placeholder="Écris ton message...">
                                <button class="btn btn-primary" onclick="sendMessage()"><i data-lucide="send"></i></button>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- =========================================
         MODALE : DÉPÔT DE DEVOIR
    ========================================= -->
    <div class="modal-overlay" id="submit-modal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeSubmitModal()"><i data-lucide="x"></i></button>
            <h2>Déposer mon travail</h2>
            
            <div class="alert-banner warning" style="background:rgba(245,158,11,.15); color:#fcd34d; border:1px solid rgba(245,158,11,.3); margin-bottom:20px; display:flex; align-items:center; gap:10px; padding:12px; border-radius:8px;">
                <i data-lucide="clock" style="color:#f59e0b;"></i> 
                <span>Temps restant : <strong>2 jours</strong></span>
            </div>

            <div class="upload-zone" id="drop-zone" onclick="document.getElementById('file-input').click()" style="border:2px dashed var(--border); border-radius:12px; padding:32px; text-align:center; cursor:pointer; transition:all .2s;">
                <i data-lucide="cloud-upload" style="width:48px; height:48px; color:#6366f1; margin-bottom:12px;"></i>
                <h3 style="color:white; margin-bottom:8px;">Glisse ton fichier ici</h3>
                <p style="color:var(--text-muted); font-size:.85rem;">ou clique pour parcourir (PDF, Image - Max 10Mo)</p>
                <input type="file" id="file-input" accept=".pdf,image/*" hidden>
            </div>
            
            <div id="file-preview" class="hw-box hidden" style="display:none; align-items:center; gap:12px; margin-top:16px; padding:14px; border:1px solid #10b981; border-radius:10px; background:rgba(16,185,129,.08);">
                <i data-lucide="file" style="color:#10b981;"></i>
                <span id="file-name" style="flex:1; color:white; font-weight:600;">mon-devoir.pdf</span>
                <button class="icon-btn-sm danger" onclick="event.stopPropagation(); removeFile()" style="background:none; border:none; color:#ef4444; cursor:pointer; padding:4px;"><i data-lucide="trash-2"></i></button>
            </div>

            <button class="btn btn-primary btn-block" id="btn-confirm-submit" style="margin-top:24px; width:100%;" disabled onclick="submitHomework()">
                <i data-lucide="check"></i> Envoyer le fichier
            </button>
        </div>
    </div>

    <!-- =========================================
         MODALE : VOIR LA CORRECTION
    ========================================= -->
    <div class="modal-overlay" id="correction-modal">
        <div class="modal-content" style="text-align: center;">
            <button class="modal-close" onclick="document.getElementById('correction-modal').classList.remove('active')"><i data-lucide="x"></i></button>
            <h2>Ma correction</h2>
            
            <div class="hw-box" style="padding: 32px 20px; margin-top: 20px;">
                <div style="width: 80px; height: 80px; background: rgba(16,185,129,.15); border: 4px solid #10b981; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                    <span style="font-size: 2rem; font-weight: 800; color: white;">16</span>
                    <span style="font-size: 1rem; color: #10b981; margin-top: 6px;">/20</span>
                </div>
                
                <p style="color:var(--text-muted); font-size:.85rem; text-transform:uppercase; font-weight:700; margin-bottom:8px;">Appréciation</p>
                <p style="color:white; font-size:1rem; margin-bottom:24px;">Très bon travail, attention aux erreurs d'orthographe.</p>
                
                <button class="btn btn-primary btn-block" onclick="showToast('Téléchargement du corrigé PDF...', 'success'); document.getElementById('correction-modal').classList.remove('active');">
                    <i data-lucide="download"></i> Télécharger le corrigé PDF
                </button>
            </div>

            <button class="btn btn-outline btn-block" style="margin-top:16px;" onclick="markAsViewed(this)">
                <i data-lucide="eye"></i> Marquer comme vu
            </button>
        </div>
    </div>

    <!-- =========================================
         MODALE : DÉTAILS RESSOURCE
    ========================================= -->
    <div class="modal-overlay" id="resource-detail-modal">
        <div class="modal-content">
            <button class="modal-close" onclick="document.getElementById('resource-detail-modal').classList.remove('active')"><i data-lucide="x"></i></button>
            
            <div class="kpi-icon bg-blue" style="width: 64px; height: 64px; margin-bottom: 16px; border-radius: 50%; display:flex; align-items:center; justify-content:center;">
                <i data-lucide="file-text" style="width: 32px; height: 32px;"></i>
            </div>
            
            <h2 id="resource-modal-title">Titre de la ressource</h2>
            <p class="text-muted small" style="margin-bottom: 24px;">Partagé par ton professeur</p>
            
            <div class="hw-box" style="background: rgba(255,255,255,.02); border: 1px solid var(--border); border-radius: 12px; padding: 16px; margin-bottom: 24px;">
                <p style="color: white; font-size: 0.95rem; margin-bottom: 8px;">Description :</p>
                <p class="text-muted" id="resource-modal-desc" style="font-size: 0.9rem;">Description de la ressource...</p>
            </div>

            <button class="btn btn-primary btn-block" onclick="showToast('Téléchargement du document en cours...', 'success'); document.getElementById('resource-detail-modal').classList.remove('active');">
                <i data-lucide="download"></i> Télécharger le document
            </button>
            <button class="btn btn-outline btn-block mt-2" style="margin-top:12px;" onclick="document.getElementById('resource-detail-modal').classList.remove('active')">Fermer</button>
        </div>
    </div>

    <!-- SCRIPT -->
    <script>
    // =========================================
    // FONCTIONS GLOBALES
    // =========================================
    
    window.showToast = function(message, type = 'success') {
        let container = document.querySelector('.toast-container');
        if (!container) { 
            container = document.createElement('div'); 
            container.className = 'toast-container'; 
            container.style.cssText = 'position:fixed; top:20px; right:20px; z-index:9999; display:flex; flex-direction:column; gap:10px;';
            document.body.appendChild(container); 
        }
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.style.cssText = 'background:#1e293b; color:white; padding:14px 18px; border-radius:10px; display:flex; align-items:center; gap:10px; box-shadow:0 8px 24px rgba(0,0,0,.3); transform:translateX(400px); transition:transform .3s; border-left:4px solid ' + (type === 'success' ? '#10b981' : '#ef4444') + ';';
        let icon = type === 'success' ? 'check-circle' : 'alert-circle';
        toast.innerHTML = `<i data-lucide="${icon}" style="color:${type === 'success' ? '#10b981' : '#ef4444'};"></i> <span>${message}</span>`;
        container.appendChild(toast);
        if (window.lucide) lucide.createIcons();
        setTimeout(() => toast.style.transform = 'translateX(0)', 10);
        setTimeout(() => { 
            toast.style.transform = 'translateX(400px)'; 
            setTimeout(() => toast.remove(), 300); 
        }, 3500);
    };

    window.openChat = function(name) {
        document.getElementById('chat-name').textContent = name;
    };

    window.sendMessage = function() {
        const input = document.getElementById('chat-input-field');
        const text = input.value.trim();
        if (!text) return;
        const msgContainer = document.getElementById('chat-messages');
        msgContainer.innerHTML += `<div class="message sent">${text}</div>`;
        msgContainer.scrollTop = msgContainer.scrollHeight;
        input.value = '';
        window.showToast('Message envoyé !', 'success');
    };

    // =========================================
    // LOGIQUE DÉPÔT DEVOIR (CORRIGÉE)
    // =========================================
    let dropZone, fileInput, filePreview, btnConfirmSubmit;

    function initUploadRefs() {
        dropZone = document.getElementById('drop-zone');
        fileInput = document.getElementById('file-input');
        filePreview = document.getElementById('file-preview');
        btnConfirmSubmit = document.getElementById('btn-confirm-submit');
    }

    window.openSubmitModal = function() {
        if (!fileInput) initUploadRefs();
        resetUpload();
        document.getElementById('submit-modal').classList.add('active');
        if (window.lucide) lucide.createIcons();
    };

    window.closeSubmitModal = function() {
        document.getElementById('submit-modal').classList.remove('active');
        resetUpload();
    };

    function handleFileSelect() {
        if (!fileInput || fileInput.files.length === 0) return;
        
        const file = fileInput.files[0];
        const maxSize = 10 * 1024 * 1024;
        
        if (file.size > maxSize) {
            window.showToast('Fichier trop volumineux (max 10 Mo)', 'error');
            fileInput.value = '';
            return;
        }
        
        document.getElementById('file-name').textContent = file.name;
        filePreview.classList.remove('hidden');
        filePreview.style.display = 'flex';
        dropZone.style.display = 'none';
        btnConfirmSubmit.disabled = false;
    }

    window.removeFile = function() {
        if (!fileInput) return;
        fileInput.value = '';
        if (filePreview) {
            filePreview.classList.add('hidden');
            filePreview.style.display = 'none';
        }
        if (dropZone) dropZone.style.display = 'block';
        if (btnConfirmSubmit) {
            btnConfirmSubmit.disabled = true;
            btnConfirmSubmit.innerHTML = '<i data-lucide="check"></i> Envoyer le fichier';
            if (window.lucide) lucide.createIcons();
        }
    };

    function resetUpload() { 
        if (fileInput) removeFile();
    }

    window.submitHomework = function() {
        if (!fileInput || fileInput.files.length === 0) {
            window.showToast('Veuillez sélectionner un fichier', 'error');
            return;
        }
        
        btnConfirmSubmit.innerHTML = '<span class="loader" style="display:inline-block; width:16px; height:16px; border:2px solid rgba(255,255,255,.3); border-top-color:white; border-radius:50%; animation:spin 0.8s linear infinite; margin-right:8px;"></span> Envoi...';
        btnConfirmSubmit.disabled = true;
        
        // Simulation d'envoi (interface non fonctionnelle)
        setTimeout(() => {
            document.getElementById('submit-modal').classList.remove('active');
            window.showToast('Ton travail a bien été déposé !', 'success');
            resetUpload();
            btnConfirmSubmit.innerHTML = '<i data-lucide="check"></i> Envoyer le fichier';
            if (window.lucide) lucide.createIcons();
        }, 1500);
    };

    // =========================================
    // LOGIQUE CORRECTION
    // =========================================
    window.openCorrectionModal = function() {
        document.getElementById('correction-modal').classList.add('active');
    };

    window.markAsViewed = function(btn) {
        btn.innerHTML = '<i data-lucide="check-circle"></i> Marqué comme vu';
        btn.style.color = '#10b981';
        btn.style.borderColor = 'rgba(16,185,129,.3)';
        btn.disabled = true;
        if (window.lucide) lucide.createIcons();
        window.showToast('Correction marquée comme vue. Ton professeur est notifié.', 'success');
    };

    // =========================================
    // LOGIQUE RESSOURCES
    // =========================================
    window.openResourceModal = function(title, description, type) {
        document.getElementById('resource-modal-title').textContent = title;
        document.getElementById('resource-modal-desc').textContent = description;
        document.getElementById('resource-detail-modal').classList.add('active');
    };

    // =========================================
    // INITIALISATION
    // =========================================
    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) lucide.createIcons();

        initUploadRefs();

        // Drag & Drop
        if (dropZone) {
            dropZone.addEventListener('dragover', (e) => { 
                e.preventDefault(); 
                dropZone.style.borderColor = '#6366f1';
                dropZone.style.background = 'rgba(99,102,241,.05)';
            });
            dropZone.addEventListener('dragleave', () => {
                dropZone.style.borderColor = 'var(--border)';
                dropZone.style.background = 'transparent';
            });
            dropZone.addEventListener('drop', (e) => {
                e.preventDefault();
                dropZone.style.borderColor = 'var(--border)';
                dropZone.style.background = 'transparent';
                if (e.dataTransfer.files.length) {
                    fileInput.files = e.dataTransfer.files;
                    handleFileSelect();
                }
            });
        }

        if (fileInput) fileInput.addEventListener('change', handleFileSelect);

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
                    'dashboard': 'Mon Accueil', 'homework': 'Mes Devoirs', 'grades': 'Mes Notes',
                    'timetable': 'Emploi du temps', 'resources': 'Ressources', 'messages': 'Messagerie'
                };

                document.getElementById(`view-${target}`).classList.add('active');
                pageTitle.textContent = titleMap[target];
            });
        });

        document.getElementById('mobile-toggle').addEventListener('click', () => {
            document.getElementById('sidebar').classList.toggle('active');
        });

        document.getElementById('chat-input-field')?.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); window.sendMessage(); }
        });
    });
    </script>

    <style>
    @keyframes spin {
        to { transform: rotate(360deg); }
    }
    </style>
</body>
</html>
