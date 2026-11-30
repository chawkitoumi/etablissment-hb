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
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin — Plateforme Scolaire</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <script src="https://cdn.jsdelivr.net/npm/lucide@1.81.0/dist/umd/lucide.min.js"></script>
</head>
<body class="admin-body">
<div class="admin-layout">

    <!-- ===================== SIDEBAR ===================== -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <div class="logo-icon"><i data-lucide="graduation-cap"></i></div>
                <div class="logo-text">Plateforme<br>SaaS École</div>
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
        </nav>

        <div class="sidebar-footer">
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
                <div class="user-profile">
                    <div class="avatar-sm" style="background: var(--primary);"><?= $initials ?: 'SA' ?></div>
                    <span><?= $fullName ?: 'Super Admin' ?></span>
                </div>
            </div>
        </header>

        <div class="content-wrapper">

            <!-- ============ VUE : TABLEAU DE BORD ============ -->
            <section class="view-section active" id="view-dashboard">
                <div class="page-header">
                    <div>
                        <h1>Tableau de bord</h1>
                        <p>Vue globale de la plateforme — Année scolaire 2026-2027</p>
                    </div>
                    <div class="header-actions">
                        <button class="btn btn-outline" onclick="refreshAll()">
                            <i data-lucide="refresh-cw"></i> Actualiser
                        </button>
                    </div>
                </div>

                <div class="dash-section-title"><i data-lucide="layout-dashboard"></i> Vue globale</div>
                <div class="kpi-grid" id="kpi-global"></div>

                <div class="dash-section-title"><i data-lucide="link"></i> Affectations</div>
                <div class="kpi-grid" id="kpi-assign"></div>

                <div class="dash-section-title"><i data-lucide="activity"></i> Suivi</div>
                <div class="grid-3">
                    <div class="card">
                        <div class="card-header-fun"><h3>Administrateurs par école</h3></div>
                        <div class="mini-bars" id="bars-admins"></div>
                    </div>
                    <div class="card">
                        <div class="card-header-fun">
                            <h3>Admins non affectés</h3>
                            <a href="#admins" class="btn btn-ghost btn-sm" onclick="event.preventDefault(); switchView('admins')">Voir</a>
                        </div>
                        <div class="dash-list" id="list-unassigned"></div>
                    </div>
                    <div class="card">
                        <div class="card-header-fun">
                            <h3>Écoles sans administrateur</h3>
                            <a href="#schools" class="btn btn-ghost btn-sm" onclick="event.preventDefault(); switchView('schools')">Voir</a>
                        </div>
                        <div class="dash-list" id="list-no-admin"></div>
                    </div>
                </div>
            </section>

            <!-- ============ VUE : ÉTABLISSEMENTS ============ -->
            <section class="view-section" id="view-schools">
                <div class="page-header">
                    <div>
                        <h1>Établissements</h1>
                        <p>Créez et gérez les écoles de la plateforme.</p>
                    </div>
                    <div class="header-actions">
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
                    </div>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>École</th><th>Code</th><th>Contact</th>
                                    <th>Administrateur</th><th>Statut</th><th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="schools-tbody">
                                <tr><td colspan="6" class="loading-text">Chargement...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- ============ VUE : ADMINISTRATEURS ============ -->
            <section class="view-section" id="view-admins">
                <div class="page-header">
                    <div>
                        <h1>Administrateurs</h1>
                        <p>Ajoutez des admins et affectez-les à une école.</p>
                    </div>
                    <div class="header-actions">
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
                        </select>
                    </div>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr><th>Administrateur</th><th>Téléphone</th><th>Statut</th><th>École affectée</th><th>Actions</th></tr>
                            </thead>
                            <tbody id="admins-tbody">
                                <tr><td colspan="5" class="loading-text">Chargement...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

        </div>
    </div>
</div>

<!-- ===================== MODALE : ÉCOLE ===================== -->
<div class="modal-overlay" id="school-modal">
    <div class="modal-content">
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
            <div class="form-group">
                <label for="school-address">Adresse</label>
                <input type="text" id="school-address" maxlength="255" placeholder="Rue de l'École, Tunis">
            </div>
            <div class="form-error hidden" id="school-alert"></div>
            <div class="form-actions">
                <button type="button" class="btn btn-ghost" onclick="closeModal('school-modal')">Annuler</button>
                <button type="submit" class="btn btn-primary" id="school-submit">Enregistrer</button>
            </div>
        </form>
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

<div class="toast-container" id="toast-container"></div>

<script>
/* ============================================================
   SUPER ADMIN — Front
   ============================================================ */
lucide.createIcons();

const state = { schools: [], admins: [] };

const API = {
    schools: '../api/super_admin/schools.php',
    admins:  '../api/super_admin/admins.php',
};

/* ===== HELPERS ===== */
function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}
function initials(a, b) { return ((a || '')[0] || '') + ((b || '')[0] || ''); }
function sameId(a, b) { return String(a ?? '') === String(b ?? ''); }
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
            const j = await r.json().catch(() => ({
                success: false,
                error: 'Réponse invalide du serveur (HTTP ' + r.status + ').'
            }));
            if (!r.ok && !j.error) j.error = 'Erreur HTTP ' + r.status;
            return j;
        });
}
function showAlert(id, message) {
    const box = document.getElementById(id);
    box.textContent = message;
    box.classList.remove('hidden');
}
function hideAlert(id) { document.getElementById(id).classList.add('hidden'); }
function openModal(id)  { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }

/* ===== NAVIGATION ===== */
const VIEW_TITLES = { dashboard: 'Tableau de bord', schools: 'Établissements', admins: 'Administrateurs' };
function switchView(view) {
    document.querySelectorAll('.nav-item').forEach(n => n.classList.toggle('active', n.dataset.view === view));
    document.querySelectorAll('.view-section').forEach(v => v.classList.toggle('active', v.id === 'view-' + view));
    document.getElementById('topbar-title').textContent = VIEW_TITLES[view] || '';
    if (window.innerWidth <= 768) document.getElementById('sidebar').classList.remove('active');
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
        if (!schools || schools.success === false) {
            throw new Error(schools?.error || 'Erreur lors du chargement des écoles.');
        }
        if (!admins || admins.success === false) {
            throw new Error(admins?.error || 'Erreur lors du chargement des administrateurs.');
        }

        state.schools = Array.isArray(schools.data) ? schools.data : [];
        state.admins  = Array.isArray(admins.data) ? admins.data : [];
        renderAll();
        return true;
    } catch (e) {
        console.error(e);
        toast('Impossible de charger les données : ' + (e.message || 'Erreur inconnue'), 'error');
        return false;
    }
}
async function refreshAll() {
    const ok = await loadAll();
    if (ok) toast('Données actualisées');
}

function renderAll() {
    renderDashboard();
    renderSchools();
    renderAdmins();
    const n = state.admins.filter(a => !a.school_id).length;
    const badge = document.getElementById('badge-unassigned');
    badge.textContent = n;
    badge.classList.toggle('hidden', !n);
    lucide.createIcons();
}

/* ===== RENDER : TABLEAU DE BORD ===== */
function kpi(icon, color, value, label) {
    return `<div class="kpi-card">
        <div class="kpi-icon bg-${color}"><i data-lucide="${icon}"></i></div>
        <h3>${value}</h3><p>${label}</p>
    </div>`;
}

function renderDashboard() {
    const active    = state.schools.filter(s => s.status === 'ACTIVE').length;
    const suspended = state.schools.length - active;
    const assigned  = state.admins.filter(a => a.school_id).length;
    const unassigned = state.admins.length - assigned;
    const noAdmin   = state.schools.filter(s => !state.admins.some(a => sameId(a.school_id, s.id)));

    document.getElementById('kpi-global').innerHTML =
        kpi('building-2',   'blue',   state.schools.length, 'Écoles') +
        kpi('circle-check', 'green',  active,               'Écoles actives') +
        kpi('pause-circle', 'orange', suspended,            'Écoles suspendues') +
        kpi('user-cog',     'purple', state.admins.length,  'Administrateurs');

    document.getElementById('kpi-assign').innerHTML =
        kpi('link',         'green',  assigned,        'Admins affectés') +
        kpi('user-x',       'orange', unassigned,      'Admins non affectés') +
        kpi('alert-circle', 'red',    noAdmin.length,  'Écoles sans admin');

    const counts = state.schools.map(s => ({ code: s.code, n: state.admins.filter(a => sameId(a.school_id, s.id)).length }));
    const max = Math.max(1, ...counts.map(c => c.n));
    document.getElementById('bars-admins').innerHTML = counts.length
        ? counts.map(c => `
            <div class="bar-wrap">
                <span class="bar-label">${c.n}</span>
                <div class="bar-fill" style="height:${8 + Math.round(c.n / max * 60)}px"></div>
                <span class="bar-label">${esc(c.code.split('-')[0])}</span>
            </div>`).join('')
        : '<p class="text-muted">Aucune école</p>';

    const un = state.admins.filter(a => !a.school_id);
    document.getElementById('list-unassigned').innerHTML = un.length
        ? un.map(a => `
            <div class="dash-row">
                <div class="cell-stack"><strong>${esc(a.first_name)} ${esc(a.last_name)}</strong><small>${esc(a.email)}</small></div>
                <button class="btn btn-outline btn-sm" onclick="openAssignModal(${a.id})">Affecter</button>
            </div>`).join('')
        : '<div class="empty-state"><h3>Tout est en ordre</h3><p>Tous les admins sont affectés.</p></div>';

    document.getElementById('list-no-admin').innerHTML = noAdmin.length
        ? noAdmin.map(s => `
            <div class="dash-row">
                <div class="cell-stack"><strong>${esc(s.name)}</strong><small>${esc(s.code)}</small></div>
                <button class="btn btn-outline btn-sm" onclick="openAdminModal(null, ${s.id})">Ajouter</button>
            </div>`).join('')
        : '<div class="empty-state"><h3>Tout est en ordre</h3><p>Chaque école a un admin.</p></div>';
}

/* ===== RENDER : ÉCOLES ===== */
function renderSchools() {
    const q  = (document.getElementById('school-search')?.value || '').toLowerCase();
    const st = document.getElementById('school-filter')?.value || '';
    const rows = state.schools.filter(s =>
        (!q || String(s.name || '').toLowerCase().includes(q) || String(s.code || '').toLowerCase().includes(q)) &&
        (!st || s.status === st)
    );
    const tbody = document.getElementById('schools-tbody');
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="6" class="loading-text">Aucune école trouvée</td></tr>';
        return;
    }
    tbody.innerHTML = rows.map(s => {
        const admins = state.admins.filter(a => sameId(a.school_id, s.id));
        const adminCell = admins.length
            ? admins.map(a => `<div>${esc(a.first_name)} ${esc(a.last_name)}</div>`).join('')
            : '<span class="badge-cat orange">Aucun admin</span>';
        const active = s.status === 'ACTIVE';
        return `
        <tr>
            <td><div class="profile-cell">
                <div class="avatar-sm bg-blue">${esc(s.code.slice(0, 2).toUpperCase())}</div>
                <div class="cell-stack"><strong>${esc(s.name)}</strong><small>${esc(s.address || '')}</small></div>
            </div></td>
            <td><span class="badge-cat">${esc(s.code)}</span></td>
            <td><div class="cell-stack"><span>${esc(s.email || '—')}</span><small>${esc(s.phone || '')}</small></div></td>
            <td>${adminCell}</td>
            <td><span class="status-dot-badge ${active ? 'status-ACTIF' : 'status-REJETE'}">${active ? 'Active' : 'Suspendue'}</span></td>
            <td><div class="actions-cell">
                <button class="icon-btn-sm" onclick="openSchoolModal(${s.id})" title="Modifier"><i data-lucide="edit-2"></i></button>
                <button class="icon-btn-sm ${active ? 'danger' : 'view'}" onclick="toggleSchool(${s.id})" title="${active ? 'Suspendre' : 'Activer'}">
                    <i data-lucide="${active ? 'pause' : 'play'}"></i>
                </button>
                <button class="icon-btn-sm danger" onclick="deleteSchool(${s.id})" title="Supprimer"><i data-lucide="trash-2"></i></button>
            </div></td>
        </tr>`;
    }).join('');
    lucide.createIcons();
}

/* ===== RENDER : ADMINS ===== */
function renderAdmins() {
    const q = (document.getElementById('admin-search')?.value || '').toLowerCase();
    const f = document.getElementById('admin-filter')?.value || '';
    const rows = state.admins.filter(a =>
        (!q || (String(a.first_name || '') + ' ' + String(a.last_name || '') + ' ' + String(a.email || '')).toLowerCase().includes(q)) &&
        (!f || (f === 'ASSIGNED' ? a.school_id : !a.school_id))
    );
    const tbody = document.getElementById('admins-tbody');
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="loading-text">Aucun administrateur trouvé</td></tr>';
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

/* ===== ÉCOLES : MODALE + ACTIONS ===== */
function openSchoolModal(schoolId) {
    document.getElementById('school-form').reset();
    hideAlert('school-alert');
    const school = schoolId ? state.schools.find(s => sameId(s.id, schoolId)) : null;
    const code = document.getElementById('school-code');
    if (school) {
        document.getElementById('school-modal-title').textContent = "Modifier l'école";
        document.getElementById('school-id').value = school.id;
        document.getElementById('school-name').value = school.name;
        code.value = school.code;
        code.readOnly = true;
        document.getElementById('school-email').value = school.email || '';
        document.getElementById('school-phone').value = school.phone || '';
        document.getElementById('school-address').value = school.address || '';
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
    };
    if (!payload.name || !payload.code) return showAlert('school-alert', 'Nom et code sont requis.');
    btn.disabled = true; btn.textContent = 'Enregistrement...';
    try {
        const r = await api(API.schools, { method: 'POST', body: JSON.stringify(payload) });
        if (!r.success) throw new Error(r.error);
        toast(id ? 'École modifiée' : 'École créée');
        closeModal('school-modal');
        await loadAll();
    } catch (err) {
        showAlert('school-alert', err.message);
    } finally {
        btn.disabled = false; btn.textContent = 'Enregistrer';
    }
});

async function toggleSchool(id) {
    const s = state.schools.find(x => sameId(x.id, id));
    if (!s) return;
    if (!confirm(`Voulez-vous ${s.status === 'ACTIVE' ? 'suspendre' : 'activer'} cette école ?`)) return;
    try {
        const r = await api(API.schools, {
            method: 'POST',
            body: JSON.stringify({ action: 'toggle', school_id: id })
        });
        if (!r.success) throw new Error(r.error);
        toast('Statut mis à jour');
        await loadAll();
    } catch (e) { toast(e.message, 'error'); }
}

async function deleteSchool(id) {
    if (!confirm('Supprimer cette école ? Les admins affectés seront désaffectés.')) return;
    try {
        let r = await api(API.schools, {
            method: 'POST',
            body: JSON.stringify({ action: 'delete', school_id: id })
        });
        if (!r.success && r.data && r.data.admins_count) {
            if (!confirm(r.error + '\nForcer la suppression ?')) return;
            r = await api(API.schools, {
                method: 'POST',
                body: JSON.stringify({ action: 'delete', school_id: id, force: true })
            });
        }
        if (!r.success) throw new Error(r.error);
        toast('École supprimée');
        await loadAll();
    } catch (e) { toast(e.message, 'error'); }
}

/* ===== ADMINS : CRÉATION / ÉDITION ===== */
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
    const title    = document.getElementById('admin-modal-title');
    const submit   = document.getElementById('admin-submit');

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
    } else {
        title.textContent = 'Nouvel administrateur';
        submit.textContent = "Créer l'admin";
        document.getElementById('admin-id').value = '';
        pwdGroup.style.display = '';
        pwdInput.required = true;
        if (presetSchoolId) select.value = presetSchoolId;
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
    };
    if (!id) payload.password = document.getElementById('admin-password').value;

    if (!payload.first_name || !payload.last_name || !payload.email)
        return showAlert('admin-alert', 'Prénom, nom et email sont requis.');
    if (!id && payload.password.length < 8)
        return showAlert('admin-alert', 'Mot de passe : 8 caractères minimum.');

    btn.disabled = true; btn.textContent = 'Enregistrement...';
    try {
        const r = await api(API.admins, { method: 'POST', body: JSON.stringify(payload) });
        if (!r.success) throw new Error(r.error);
        toast(id ? 'Administrateur modifié' : 'Administrateur créé');
        closeModal('admin-modal');
        await loadAll();
    } catch (err) {
        showAlert('admin-alert', err.message);
    } finally {
        btn.disabled = false;
        btn.textContent = id ? 'Enregistrer' : "Créer l'admin";
    }
});

async function toggleAdmin(id) {
    const a = state.admins.find(x => sameId(x.id, id));
    if (!a) return;
    if (!confirm(`Voulez-vous ${a.statut === 'ACTIF' ? 'suspendre' : 'réactiver'} cet administrateur ?`)) return;
    try {
        const r = await api(API.admins, {
            method: 'POST',
            body: JSON.stringify({ action: 'toggle', admin_id: id })
        });
        if (!r.success) throw new Error(r.error);
        toast('Statut administrateur mis à jour');
        await loadAll();
    } catch (e) { toast(e.message, 'error'); }
}

async function deleteAdmin(id) {
    if (!confirm('Supprimer cet administrateur ?')) return;
    try {
        const r = await api(API.admins, {
            method: 'POST',
            body: JSON.stringify({ action: 'delete', admin_id: id })
        });
        if (!r.success) throw new Error(r.error);
        toast('Administrateur supprimé');
        await loadAll();
    } catch (e) { toast(e.message, 'error'); }
}

/* ===== ADMINS : AFFECTATION ===== */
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
    } catch (err) {
        showAlert('assign-alert', err.message);
    } finally {
        btn.disabled = false; btn.textContent = 'Affecter';
    }
});

/* ===== INIT ===== */
loadAll();
</script>
</body>
</html>