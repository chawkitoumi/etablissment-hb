<?php
require_once __DIR__ . '/../includes/auth.php';
protegerPage('COMPTABLE');
$fullName = htmlspecialchars(trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? '')), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Comptable - École Habib Bourguiba</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/restore.css">
    <link rel="stylesheet" href="../assets/css/themes.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="../assets/css/motion.css">
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600&family=Source+Sans+3:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/redesign.css">
<link rel="stylesheet" href="../assets/css/midnight.css">
    <link rel="stylesheet" href="../assets/css/cahier.css">
</head>
<body class="admin-body accountant-theme">
<div class="admin-layout">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="#" class="logo">
                <div class="logo-icon"><i data-lucide="calculator"></i></div>
                <span class="logo-text">Espace Comptable</span>
            </a>
        </div>
        <div class="sidebar-nav">
            <a href="#" class="nav-item active" data-target="dashboard"><i data-lucide="layout-dashboard"></i> Bilan financier</a>
            <div class="nav-divider">Recettes</div>
            <a href="#" class="nav-item" data-target="payments"><i data-lucide="wallet"></i> Paiements élèves</a>
            <a href="#" class="nav-item" data-target="unpaid"><i data-lucide="alert-circle"></i> Suivi des impayés <span class="badge-count" id="unpaid-count" style="display:none">0</span></a>
            <a href="#" class="nav-item" data-target="fees"><i data-lucide="tag"></i> Grille tarifaire</a>
            <div class="nav-divider">Dépenses</div>
            <a href="#" class="nav-item" data-target="expenses"><i data-lucide="receipt"></i> Gestion des charges</a>
            <a href="#" class="nav-item" data-target="suppliers"><i data-lucide="truck"></i> Fournisseurs</a>
            <div class="nav-divider">Administratif</div>
            <a href="#" class="nav-item" data-target="registrations"><i data-lucide="user-plus"></i> Inscriptions</a>
        </div>
        <div class="sidebar-footer">
            <div class="user-mini">
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($fullName ?: 'Comptable') ?>&background=159b72&color=fff" alt="">
                <div><strong><?= $fullName ?: 'Comptable' ?></strong><span>Comptable</span></div>
            </div>
            <a href="../api/auth/logout.php" class="logout-btn"><i data-lucide="log-out"></i> Déconnexion</a>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div class="topbar-left">
                <button class="mobile-toggle" id="mobile-toggle"><i data-lucide="menu"></i></button>
                <h2 id="page-title">Bilan financier</h2>
            </div>
            <div class="topbar-right">
                <button class="btn btn-primary btn-sm" onclick="openPayment()"><i data-lucide="plus"></i> Encaisser</button>
                <div class="user-profile">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($fullName ?: 'Comptable') ?>&background=159b72&color=fff" alt="">
                    <span><?= $fullName ?: 'Comptable' ?></span>
                </div>
            </div>
        </header>

        <div class="content-wrapper">
            <!-- BILAN -->
            <div class="view-section active" id="view-dashboard">
                <div class="hero">
                    <div><h1>Bilan financier</h1><p id="bilan-sub">Vue d'ensemble de la trésorerie.</p></div>
                    <div class="header-actions">
                        <button class="btn" style="background:rgba(255,255,255,.18);color:#fff" onclick="exportBilan()"><i data-lucide="download"></i> CSV</button>
                        <button class="btn" style="background:#fff;color:#0b6b55" onclick="printBilan()"><i data-lucide="printer"></i> PDF</button>
                    </div>
                </div>
                <div class="kpi-grid" id="bilan-kpis"></div>
                <div class="grid-2">
                    <div class="card">
                        <div class="card-header-fun"><h3>Recettes vs dépenses (par mois)</h3></div>
                        <div id="bilan-chart"></div>
                    </div>
                    <div class="card">
                        <div class="card-header-fun">
                            <h3><i data-lucide="alert-triangle" style="width:16px;display:inline;color:#ef4444"></i> Plus gros impayés</h3>
                            <a href="#" class="link-sm" onclick="goTo('unpaid');return false;">Tout voir</a>
                        </div>
                        <div class="dash-list" id="bilan-unpaid"></div>
                    </div>
                </div>
                <div class="grid-2">
                    <div class="card"><div class="card-header-fun"><h3>Recettes par mode de paiement</h3></div><div id="bilan-modes" style="padding:6px 4px"></div></div>
                    <div class="card"><div class="card-header-fun"><h3>Dépenses par catégorie</h3></div><div id="bilan-cats" style="padding:6px 4px"></div></div>
                </div>
                <div class="card table-card">
                    <div class="card-header-fun"><h3>Détail mensuel</h3></div>
                    <div id="bilan-table"></div>
                </div>
            </div>

            <!-- PAIEMENTS -->
            <div class="view-section" id="view-payments">
                <div class="page-header">
                    <div><h1>Paiements élèves</h1><p>Historique des encaissements et reçus.</p></div>
                    <button class="btn btn-primary" onclick="openPayment()"><i data-lucide="plus"></i> Nouveau paiement</button>
                </div>
                <div class="toolbar">
                    <input type="search" id="pay-search" placeholder="Rechercher élève / reçu…" oninput="renderPayments()">
                    <select id="pay-filter" onchange="renderPayments()">
                        <option value="">Tous statuts</option>
                        <option value="VALIDE">Validés</option>
                        <option value="ANNULE">Annulés</option>
                    </select>
                </div>
                <div class="card table-card" id="payments-table"></div>
            </div>

            <!-- IMPAYÉS -->
            <div class="view-section" id="view-unpaid">
                <div class="page-header">
                    <div><h1>Suivi des impayés</h1><p>Élèves ayant un solde restant dû pour l'année en cours.</p></div>
                    <button class="btn btn-primary" onclick="relanceAll()"><i data-lucide="send"></i> Relancer tous (e-mail)</button>
                </div>
                <div class="card table-card" id="unpaid-table"></div>
            </div>

            <!-- TARIFS -->
            <div class="view-section" id="view-fees">
                <div class="page-header">
                    <div><h1>Grille tarifaire</h1><p>Frais de scolarité attendus par niveau.</p></div>
                    <button class="btn btn-primary" onclick="openFee()"><i data-lucide="plus"></i> Ajouter / modifier un tarif</button>
                </div>
                <div class="card table-card" id="fees-table"></div>
            </div>

            <!-- CHARGES -->
            <div class="view-section" id="view-expenses">
                <div class="page-header">
                    <div><h1>Gestion des charges</h1><p>Dépenses de l'établissement.</p></div>
                    <button class="btn btn-primary" onclick="openExpense()"><i data-lucide="plus"></i> Nouvelle charge</button>
                </div>
                <div class="card table-card" id="expenses-table"></div>
            </div>

            <!-- FOURNISSEURS -->
            <div class="view-section" id="view-suppliers">
                <div class="page-header">
                    <div><h1>Fournisseurs</h1><p>Prestataires et fournisseurs de l'école.</p></div>
                    <button class="btn btn-primary" onclick="openSupplier()"><i data-lucide="plus"></i> Ajouter</button>
                </div>
                <div class="card table-card" id="suppliers-table"></div>
            </div>

            <!-- INSCRIPTIONS -->
            <div class="view-section" id="view-registrations">
                <div class="page-header"><div><h1>Inscriptions</h1><p>Demandes d'inscription déposées par les parents.</p></div></div>
                <div class="card table-card" id="registrations-table"></div>
            </div>
        </div>
    </main>
</div>

<!-- Modales -->
<div class="modal-overlay" id="payment-modal"><div class="modal-content">
    <button class="modal-close" onclick="UI.closeModal('payment-modal')"><i data-lucide="x"></i></button>
    <h2>Enregistrer un paiement</h2>
    <form id="payment-form">
        <div class="form-group"><label>Élève</label><select id="pay-student" required></select></div>
        <div id="pay-hint" style="margin:-6px 0 12px;font-size:13px;color:var(--text-muted)"></div>
        <div class="form-row">
            <div class="form-group"><label>Montant (TND)</label><input type="number" id="pay-amount" required min="0.001" step="0.001"></div>
            <div class="form-group"><label>Mode</label>
                <select id="pay-mode">
                    <option value="ESPECES">Espèces</option>
                    <option value="VIREMENT">Virement</option>
                    <option value="MOBILE_MONEY">Mobile money</option>
                    <option value="CHEQUE">Chèque</option>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <button type="button" class="btn btn-outline" onclick="UI.closeModal('payment-modal')">Annuler</button>
            <button type="submit" class="btn btn-primary">Valider et générer le reçu</button>
        </div>
    </form>
</div></div>

<div class="modal-overlay" id="receipt-modal"><div class="modal-content" style="text-align:center">
    <div class="kpi-icon bg-green" style="width:64px;height:64px;margin:0 auto 20px;border-radius:50%"><i data-lucide="check-circle" style="width:32px;height:32px"></i></div>
    <h2>Paiement enregistré</h2>
    <div class="receipt-box" id="receipt-box" style="margin:18px 0;text-align:left"></div>
    <button class="btn btn-primary btn-block" style="margin-bottom:10px" onclick="printReceipt()"><i data-lucide="printer"></i> Imprimer / PDF</button>
    <button class="btn btn-outline btn-block" onclick="UI.closeModal('receipt-modal')">Fermer</button>
</div></div>

<div class="modal-overlay" id="fee-modal"><div class="modal-content">
    <button class="modal-close" onclick="UI.closeModal('fee-modal')"><i data-lucide="x"></i></button>
    <h2>Tarif de scolarité</h2>
    <form id="fee-form">
        <div class="form-group"><label>Niveau</label><select id="fee-niveau"></select></div>
        <div class="form-group"><label>Libellé</label><input type="text" id="fee-libelle" placeholder="Frais de scolarité annuels"></div>
        <div class="form-group"><label>Montant annuel (TND)</label><input type="number" id="fee-montant" required min="0" step="0.001"></div>
        <div class="form-actions">
            <button type="button" class="btn btn-outline" onclick="UI.closeModal('fee-modal')">Annuler</button>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
        </div>
    </form>
</div></div>

<div class="modal-overlay" id="expense-modal"><div class="modal-content">
    <button class="modal-close" onclick="UI.closeModal('expense-modal')"><i data-lucide="x"></i></button>
    <h2 id="expense-title">Enregistrer une charge</h2>
    <form id="expense-form">
        <input type="hidden" id="exp-id">
        <div class="form-group"><label>Libellé</label><input type="text" id="exp-libelle" required></div>
        <div class="form-row">
            <div class="form-group"><label>Catégorie</label><select id="exp-cat"></select></div>
            <div class="form-group"><label>Fournisseur</label><select id="exp-supplier"></select></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Montant (TND)</label><input type="number" id="exp-montant" required min="0.001" step="0.001"></div>
            <div class="form-group"><label>Date</label><input type="date" id="exp-date" required></div>
        </div>
        <div class="form-actions">
            <button type="button" class="btn btn-outline" onclick="UI.closeModal('expense-modal')">Annuler</button>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
        </div>
    </form>
</div></div>

<div class="modal-overlay" id="supplier-modal"><div class="modal-content">
    <button class="modal-close" onclick="UI.closeModal('supplier-modal')"><i data-lucide="x"></i></button>
    <h2 id="supplier-title">Fournisseur</h2>
    <form id="supplier-form">
        <input type="hidden" id="sup-id">
        <div class="form-group"><label>Nom</label><input type="text" id="sup-nom" required></div>
        <div class="form-row">
            <div class="form-group"><label>Catégorie</label><input type="text" id="sup-cat" placeholder="Électricité, Fournitures…"></div>
            <div class="form-group"><label>Téléphone</label><input type="tel" id="sup-tel"></div>
        </div>
        <div class="form-group"><label>Email</label><input type="email" id="sup-email"></div>
        <div class="form-actions">
            <button type="button" class="btn btn-outline" onclick="UI.closeModal('supplier-modal')">Annuler</button>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
        </div>
    </form>
</div></div>

<div class="modal-overlay" id="relance-modal"><div class="modal-content">
    <button class="modal-close" onclick="UI.closeModal('relance-modal')"><i data-lucide="x"></i></button>
    <h2>Envoyer une relance</h2>
    <p style="color:var(--text-muted);margin-bottom:12px">Famille de <strong id="relance-name"></strong></p>
    <form id="relance-form">
        <div class="form-group"><label>Message</label><textarea id="relance-msg" rows="5" required></textarea></div>
        <div class="form-actions">
            <button type="button" class="btn btn-outline" onclick="UI.closeModal('relance-modal')">Annuler</button>
            <button type="submit" class="btn btn-primary"><i data-lucide="send"></i> Envoyer</button>
        </div>
    </form>
</div></div>

<script src="../assets/js/common.js"></script>
<script src="../assets/js/charts.js"></script>
<script>
const { esc, fmtTND, fmtDate, api, post, put, del, fail, showToast, badge, MODES, CATS } = UI;
const A = '../api/';
let ST = { payments: [], students: [], unpaid: [], fees: [], niveaux: [], expenses: [], suppliers: [], bilan: null, lastReceipt: null, relanceTarget: null };

/* ---------- BILAN ---------- */
async function loadBilan() {
    const d = await api(A + 'accounting.php?action=bilan');
    ST.bilan = d;
    const k = d.kpis;
    document.getElementById('bilan-sub').textContent = `Année scolaire ${d.annee_scolaire}`;
    const trend = (v) => v === null ? '' : `<span class="trend ${v >= 0 ? 'up' : 'down'}">${v >= 0 ? '+' : ''}${v}% vs mois préc.</span>`;
    document.getElementById('bilan-kpis').innerHTML = `
        <div class="kpi-card"><div class="kpi-icon bg-green"><i data-lucide="trending-up"></i></div><h3>${fmtTND(k.recettes_annee)}</h3><p>Recettes (année)</p>${trend(k.evolution_recettes_mois)}</div>
        <div class="kpi-card"><div class="kpi-icon bg-red"><i data-lucide="trending-down"></i></div><h3>${fmtTND(k.depenses_annee)}</h3><p>Dépenses (année)</p>${trend(k.evolution_depenses_mois)}</div>
        <div class="kpi-card"><div class="kpi-icon bg-blue"><i data-lucide="wallet"></i></div><h3 class="${k.solde_net < 0 ? 'text-red' : ''}">${fmtTND(k.solde_net)}</h3><p>Solde net</p><span class="trend ${k.solde_net >= 0 ? 'up' : 'down'}">${k.solde_net >= 0 ? 'Bénéfice' : 'Déficit'}</span></div>
        <div class="kpi-card"><div class="kpi-icon bg-orange"><i data-lucide="percent"></i></div><h3>${k.taux_recouvrement === null ? '—' : k.taux_recouvrement + '%'}</h3><p>Taux de recouvrement</p><span class="trend down">Reste ${fmtTND(k.reste_a_encaisser)} (${k.nb_impayes} élève(s))</span></div>`;

    document.getElementById('bilan-chart').innerHTML = Charts.area(
        d.mensuel.map(m => UI.monthLabel(m.mois)),
        [
            { name: 'Recettes', color: '#159b72', data: d.mensuel.map(m => m.recettes) },
            { name: 'Dépenses', color: '#d4a017', data: d.mensuel.map(m => m.depenses) },
            { name: 'Solde', color: '#6366f1', data: d.mensuel.map(m => m.solde) }
        ],
        { unit: 'TND', empty: 'Aucune opération enregistrée.' }
    );

    document.getElementById('bilan-unpaid').innerHTML = d.top_impayes.length
        ? d.top_impayes.map(s => `
            <div class="dash-item" style="border-left:3px solid #ef4444">
                <div class="dash-icon bg-red"><i data-lucide="user"></i></div>
                <div class="dash-info">
                    <h4>${esc(s.prenom + ' ' + s.nom)} ${s.classe_nom ? '(' + esc(s.classe_nom) + ')' : ''}</h4>
                    <p>Reste à payer : <strong class="text-red">${fmtTND(s.reste)}</strong></p>
                </div>
                <button class="btn btn-outline btn-sm" onclick="openRelance(${s.id})">Relancer</button>
            </div>`).join('')
        : '<div class="chart-empty">Aucun impayé</div>';

    document.getElementById('bilan-modes').innerHTML = Charts.donut(
        d.par_mode.map(r => ({ label: MODES[r.label] || r.label, value: +r.total })),
        { center: fmtTND(k.recettes_annee).replace(' TND', ''), centerLabel: 'TND encaissés' }
    );
    document.getElementById('bilan-cats').innerHTML = Charts.donut(
        d.par_categorie.map(r => ({ label: CATS[r.label] || r.label, value: +r.total })),
        { center: fmtTND(k.depenses_annee).replace(' TND', ''), centerLabel: 'TND dépensés' }
    );

    document.getElementById('bilan-table').innerHTML = UI.table([
        { h: 'Mois', r: m => esc(UI.monthLabel(m.mois)) },
        { h: 'Recettes', r: m => `<span class="text-green">${fmtTND(m.recettes)}</span>` },
        { h: 'Dépenses', r: m => `<span class="text-red">${fmtTND(m.depenses)}</span>` },
        { h: 'Solde', r: m => `<strong class="${m.solde < 0 ? 'text-red' : 'text-green'}">${fmtTND(m.solde)}</strong>` },
    ], d.mensuel);
    UI.icons();
    const nb = document.getElementById('unpaid-count');
    nb.textContent = k.nb_impayes; nb.style.display = k.nb_impayes ? '' : 'none';
}

function exportBilan() {
    if (!ST.bilan) return;
    UI.downloadCSV(`bilan-${ST.bilan.annee_scolaire}.csv`,
        ['Mois', 'Recettes', 'Dépenses', 'Solde'],
        ST.bilan.mensuel.map(m => [m.mois, m.recettes, m.depenses, m.solde]));
}

function printBilan() {
    const d = ST.bilan; if (!d) return;
    const k = d.kpis;
    UI.printHtml(`<div class="bulletin-sheet">
        <h2>Bilan financier — ${esc(d.annee_scolaire)}</h2>
        <div class="summary">
            <div>Recettes<b>${fmtTND(k.recettes_annee)}</b></div>
            <div>Dépenses<b>${fmtTND(k.depenses_annee)}</b></div>
            <div>Solde net<b>${fmtTND(k.solde_net)}</b></div>
            <div>Recouvrement<b>${k.taux_recouvrement ?? '—'}%</b></div>
        </div>
        <table>
            <tr><th>Mois</th><th>Recettes</th><th>Dépenses</th><th>Solde</th></tr>
            ${d.mensuel.map(m => `<tr><td>${esc(UI.monthLabel(m.mois))}</td><td>${fmtTND(m.recettes)}</td><td>${fmtTND(m.depenses)}</td><td>${fmtTND(m.solde)}</td></tr>`).join('')}
        </table>
        <p style="color:#777;font-size:12px">Édité le ${new Date().toLocaleDateString('fr-FR')}</p>
    </div>`);
}

/* ---------- PAIEMENTS ---------- */
async function loadPayments() {
    ST.payments = await api(A + 'payments.php');
    renderPayments();
}

function renderPayments() {
    const q = document.getElementById('pay-search').value.toLowerCase();
    const f = document.getElementById('pay-filter').value;
    const rows = ST.payments.filter(p => (!f || p.statut === f) && (!q || (p.eleve + ' ' + p.recu_numero).toLowerCase().includes(q)));
    document.getElementById('payments-table').innerHTML = UI.table([
        { h: 'N° reçu', r: p => `<strong>${esc(p.recu_numero)}</strong>` },
        { h: 'Élève', r: p => esc(p.eleve) },
        { h: 'Montant', r: p => `<span class="text-green">${fmtTND(p.montant)}</span>` },
        { h: 'Date', r: p => fmtDate(p.date_paiement) },
        { h: 'Mode', r: p => esc(MODES[p.mode_paiement] || p.mode_paiement) },
        { h: 'Statut', r: p => badge(p.statut) },
        { h: 'Actions', r: p => `<div class="actions-cell">
            <button class="btn btn-outline btn-sm" onclick="showReceipt(${p.id})"><i data-lucide="printer"></i> Reçu</button>
            ${p.statut === 'VALIDE' ? `<button class="btn btn-outline btn-sm" onclick="cancelPayment(${p.id})">Annuler</button>` : ''}
        </div>` },
    ], rows, 'Aucun paiement.');
    UI.icons();
}

async function openPayment() {
    ST.students = await api(A + 'accounting.php?action=students');
    document.getElementById('pay-student').innerHTML = '<option value="">Sélectionner…</option>' +
        ST.students.map(s => `<option value="${s.id}">${esc(s.prenom + ' ' + s.nom)}${s.classe_nom ? ' — ' + esc(s.classe_nom) : ''}</option>`).join('');
    document.getElementById('pay-hint').textContent = '';
    document.getElementById('payment-form').reset();
    UI.openModal('payment-modal');
}

document.getElementById('pay-student').addEventListener('change', (e) => {
    const s = ST.students.find(x => x.id == e.target.value);
    document.getElementById('pay-hint').textContent = s
        ? `Attendu : ${fmtTND(s.attendu)} · Déjà payé : ${fmtTND(s.paye)} · Reste : ${fmtTND(s.reste)}`
        : '';
    if (s && s.reste > 0) document.getElementById('pay-amount').value = s.reste;
});

document.getElementById('payment-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const s = ST.students.find(x => x.id == document.getElementById('pay-student').value);
    try {
        const r = await post(A + 'payments.php', {
            student_id: +s.id,
            montant: +document.getElementById('pay-amount').value,
            mode_paiement: document.getElementById('pay-mode').value
        });
        UI.closeModal('payment-modal');
        ST.lastReceipt = {
            recu: r.recu_numero,
            eleve: s.prenom + ' ' + s.nom,
            montant: +document.getElementById('pay-amount').value,
            mode: document.getElementById('pay-mode').value,
            date: new Date()
        };
        fillReceipt();
        UI.openModal('receipt-modal');
        loadPayments();
        loadBilan();
    } catch (err) { fail(err); }
});

function fillReceipt() {
    const r = ST.lastReceipt;
    document.getElementById('receipt-box').innerHTML = `
        <p><strong>N° reçu :</strong> ${esc(r.recu)}</p>
        <p><strong>Élève :</strong> ${esc(r.eleve)}</p>
        <p><strong>Montant :</strong> <span class="text-green" style="font-weight:700">${fmtTND(r.montant)}</span></p>
        <p><strong>Mode :</strong> ${esc(MODES[r.mode] || r.mode)}</p>
        <p><strong>Date :</strong> ${r.date.toLocaleDateString('fr-FR')}</p>`;
}

function showReceipt(id) {
    const p = ST.payments.find(x => x.id == id); if (!p) return;
    ST.lastReceipt = {
        recu: p.recu_numero, eleve: p.eleve, montant: +p.montant,
        mode: p.mode_paiement, date: new Date(String(p.date_paiement).replace(' ', 'T'))
    };
    fillReceipt();
    UI.openModal('receipt-modal');
}

function printReceipt() {
    const r = ST.lastReceipt;
    UI.printHtml(`<div class="bulletin-sheet">
        <h2>Reçu de paiement</h2>
        <p>École Habib Bourguiba</p>
        <table>
            <tr><th>N° reçu</th><td>${esc(r.recu)}</td></tr>
            <tr><th>Élève</th><td>${esc(r.eleve)}</td></tr>
            <tr><th>Montant</th><td><b>${fmtTND(r.montant)}</b></td></tr>
            <tr><th>Mode</th><td>${esc(MODES[r.mode] || r.mode)}</td></tr>
            <tr><th>Date</th><td>${r.date.toLocaleDateString('fr-FR')}</td></tr>
        </table>
        <p style="color:#777;font-size:12px">Signature et cachet de l'établissement</p>
    </div>`);
}

async function cancelPayment(id) {
    if (!UI.confirmAction('Annuler ce paiement ? Cette action est enregistrée dans le journal.')) return;
    try {
        await put(A + 'payments.php', { id });
        showToast('Paiement annulé.');
        loadPayments();
        loadBilan();
    } catch (e) { fail(e); }
}

/* ---------- IMPAYÉS ---------- */
async function loadUnpaid() {
    ST.unpaid = await api(A + 'accounting.php?action=unpaid');
    document.getElementById('unpaid-table').innerHTML = UI.table([
        { h: 'Élève', r: s => `<strong>${esc(s.prenom + ' ' + s.nom)}</strong><br><small>${esc(s.classe_nom || '')}</small>` },
        { h: 'Parent', r: s => esc(s.parent_nom || '—') + (s.parent_telephone ? `<br><small>${esc(s.parent_telephone)}</small>` : '') },
        { h: 'Attendu', r: s => fmtTND(s.attendu) },
        { h: 'Payé', r: s => fmtTND(s.paye) },
        { h: 'Reste', r: s => `<strong class="text-red">${fmtTND(s.reste)}</strong>` },
        { h: 'Actions', r: s => `<div class="actions-cell">
            <button class="btn btn-outline btn-sm" onclick="openRelance(${s.id})" ${s.parent_user_id ? '' : 'disabled title="Aucun compte parent"'}>Relancer</button>
            <button class="btn btn-primary btn-sm" onclick="payFor(${s.id})">Encaisser</button>
        </div>` },
    ], ST.unpaid, 'Aucun impayé.');
    UI.icons();
}

async function relanceAll() {
    const list = ST.unpaid.filter(s => s.parent_user_id);
    if (!list.length) return showToast('Aucun parent à relancer.', 'warning');
    if (!UI.confirmAction(`Envoyer une relance (message + e-mail) à ${list.length} famille(s) ?`)) return;
    let ok = 0;
    for (const s of list) {
        try {
            await post(A + 'messages.php', {
                receiver_id: +s.parent_user_id,
                subject: 'Relance — solde de scolarité',
                body: `Bonjour, nous vous rappelons qu'un solde de ${fmtTND(s.reste)} reste dû pour la scolarité de ${s.prenom} ${s.nom}. Merci de régulariser votre situation.`
            });
            ok++;
        } catch (e) { /* continue */ }
    }
    showToast(`${ok} relance(s) envoyée(s).`);
}

async function payFor(id) {
    await openPayment();
    document.getElementById('pay-student').value = id;
    document.getElementById('pay-student').dispatchEvent(new Event('change'));
}

async function openRelance(id) {
    if (!ST.unpaid.length) ST.unpaid = await api(A + 'accounting.php?action=unpaid');
    const s = ST.unpaid.find(x => x.id == id); if (!s) return;
    if (!s.parent_user_id) return showToast("Cet élève n'a pas de compte parent.", 'warning');
    ST.relanceTarget = s;
    document.getElementById('relance-name').textContent = s.prenom + ' ' + s.nom;
    document.getElementById('relance-msg').value = `Bonjour, nous vous rappelons qu'un solde de ${fmtTND(s.reste)} reste dû pour la scolarité de ${s.prenom} ${s.nom}. Merci de régulariser votre situation.`;
    UI.openModal('relance-modal');
}

document.getElementById('relance-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const s = ST.relanceTarget;
    try {
        await post(A + 'messages.php', {
            receiver_id: +s.parent_user_id,
            subject: 'Relance — solde de scolarité',
            body: document.getElementById('relance-msg').value
        });
        UI.closeModal('relance-modal');
        showToast('Relance envoyée au parent.');
    } catch (err) { fail(err); }
});

/* ---------- TARIFS ---------- */
async function loadFees() {
    [ST.fees, ST.niveaux] = await Promise.all([api(A + 'fees.php'), api(A + 'accounting.php?action=niveaux')]);
    document.getElementById('fees-table').innerHTML = UI.table([
        { h: 'Niveau', r: f => esc(f.niveau_libelle) },
        { h: 'Libellé', r: f => esc(f.libelle) },
        { h: 'Année', r: f => esc(f.annee_scolaire) },
        { h: 'Montant', r: f => `<strong>${fmtTND(f.montant)}</strong>` },
        { h: 'Actions', r: f => `<div class="actions-cell">
            <button class="btn btn-outline btn-sm" onclick="openFee(${f.id})">Modifier</button>
            <button class="btn btn-outline btn-sm" onclick="deleteFee(${f.id})">Supprimer</button>
        </div>` },
    ], ST.fees, 'Aucun tarif défini : les montants attendus seront à 0.');
}

async function openFee(id) {
    if (!ST.niveaux.length) ST.niveaux = await api(A + 'accounting.php?action=niveaux');
    document.getElementById('fee-niveau').innerHTML = '<option value="">Tous niveaux (tarif par défaut)</option>' +
        ST.niveaux.map(n => `<option value="${n.id}">${esc(n.libelle)}</option>`).join('');
    const f = id ? ST.fees.find(x => x.id == id) : null;
    document.getElementById('fee-niveau').value = f && f.niveau_id ? f.niveau_id : '';
    document.getElementById('fee-niveau').disabled = !!f;
    document.getElementById('fee-libelle').value = f ? f.libelle : '';
    document.getElementById('fee-montant').value = f ? f.montant : '';
    document.getElementById('fee-form').dataset.id = f ? f.id : '';
    UI.openModal('fee-modal');
}

document.getElementById('fee-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = e.target.dataset.id;
    const body = {
        niveau_id: document.getElementById('fee-niveau').value || null,
        libelle: document.getElementById('fee-libelle').value,
        montant: +document.getElementById('fee-montant').value
    };
    try {
        id ? await put(A + 'fees.php', { ...body, id: +id }) : await post(A + 'fees.php', body);
        UI.closeModal('fee-modal');
        showToast('Tarif enregistré.');
        loadFees();
        loadBilan();
    } catch (err) { fail(err); }
});

async function deleteFee(id) {
    const url = A + 'fees.php?id=' + id;
    Motion.remove('Tarif supprimé.', () => del(url), () => { loadFees(); loadBilan(); });
}

/* ---------- CHARGES ---------- */
async function loadExpenses() {
    [ST.expenses, ST.suppliers] = await Promise.all([api(A + 'expenses.php'), api(A + 'suppliers.php')]);
    const total = ST.expenses.reduce((s, e) => s + +e.montant, 0);
    document.getElementById('expenses-table').innerHTML = UI.table([
        { h: 'Date', r: e => fmtDate(e.date_depense) },
        { h: 'Libellé', r: e => esc(e.libelle) },
        { h: 'Catégorie', r: e => `<span class="badge-cat">${esc(CATS[e.categorie] || e.categorie)}</span>` },
        { h: 'Fournisseur', r: e => esc(e.fournisseur || '—') },
        { h: 'Montant', r: e => `<strong class="text-red">${fmtTND(e.montant)}</strong>` },
        { h: 'Actions', r: e => `<div class="actions-cell">
            <button class="btn btn-outline btn-sm" onclick="openExpense(${e.id})">Modifier</button>
            <button class="btn btn-outline btn-sm" onclick="deleteExpense(${e.id})">Supprimer</button>
        </div>` },
    ], ST.expenses, 'Aucune charge enregistrée.') +
    (ST.expenses.length ? `<div style="padding:12px 16px;text-align:right">Total : <strong>${fmtTND(total)}</strong></div>` : '');
    UI.icons();
}

async function openExpense(id) {
    if (!ST.suppliers.length) ST.suppliers = await api(A + 'suppliers.php');
    document.getElementById('exp-cat').innerHTML = Object.entries(CATS).map(([k, v]) => `<option value="${k}">${esc(v)}</option>`).join('');
    document.getElementById('exp-supplier').innerHTML = '<option value="">— Aucun —</option>' +
        ST.suppliers.map(s => `<option value="${s.id}">${esc(s.nom)}</option>`).join('');
    const e = id ? ST.expenses.find(x => x.id == id) : null;
    document.getElementById('expense-title').textContent = e ? 'Modifier la charge' : 'Enregistrer une charge';
    document.getElementById('exp-id').value = e ? e.id : '';
    document.getElementById('exp-libelle').value = e ? e.libelle : '';
    document.getElementById('exp-cat').value = e ? e.categorie : 'AUTRE';
    document.getElementById('exp-supplier').value = e && e.supplier_id ? e.supplier_id : '';
    document.getElementById('exp-montant').value = e ? e.montant : '';
    document.getElementById('exp-date').value = e ? e.date_depense : UI.todayISO();
    UI.openModal('expense-modal');
}

document.getElementById('expense-form').addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const id = document.getElementById('exp-id').value;
    const body = {
        libelle: document.getElementById('exp-libelle').value,
        categorie: document.getElementById('exp-cat').value,
        supplier_id: document.getElementById('exp-supplier').value || null,
        montant: +document.getElementById('exp-montant').value,
        date_depense: document.getElementById('exp-date').value
    };
    try {
        id ? await put(A + 'expenses.php', { ...body, id: +id }) : await post(A + 'expenses.php', body);
        UI.closeModal('expense-modal');
        showToast('Charge enregistrée.');
        loadExpenses();
        loadBilan();
    } catch (err) { fail(err); }
});

async function deleteExpense(id) {
    const url = A + 'expenses.php?id=' + id;
    Motion.remove('Charge supprimée.', () => del(url), () => { loadExpenses(); loadBilan(); });
}

/* ---------- FOURNISSEURS ---------- */
async function loadSuppliers() {
    ST.suppliers = await api(A + 'suppliers.php');
    document.getElementById('suppliers-table').innerHTML = UI.table([
        { h: 'Nom', r: s => `<strong>${esc(s.nom)}</strong>` },
        { h: 'Catégorie', r: s => esc(s.categorie || '—') },
        { h: 'Téléphone', r: s => esc(s.telephone || '—') },
        { h: 'Email', r: s => esc(s.email || '—') },
        { h: 'Total dépensé', r: s => fmtTND(s.total_depense) },
        { h: 'Actions', r: s => `<div class="actions-cell">
            <button class="btn btn-outline btn-sm" onclick="openSupplier(${s.id})">Modifier</button>
            <button class="btn btn-outline btn-sm" onclick="deleteSupplier(${s.id})">Supprimer</button>
        </div>` },
    ], ST.suppliers, 'Aucun fournisseur.');
}

function openSupplier(id) {
    const s = id ? ST.suppliers.find(x => x.id == id) : null;
    document.getElementById('supplier-title').textContent = s ? 'Modifier le fournisseur' : 'Ajouter un fournisseur';
    document.getElementById('sup-id').value = s ? s.id : '';
    document.getElementById('sup-nom').value = s ? s.nom : '';
    document.getElementById('sup-cat').value = s ? (s.categorie || '') : '';
    document.getElementById('sup-tel').value = s ? (s.telephone || '') : '';
    document.getElementById('sup-email').value = s ? (s.email || '') : '';
    UI.openModal('supplier-modal');
}

document.getElementById('supplier-form').addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const id = document.getElementById('sup-id').value;
    const body = {
        nom: document.getElementById('sup-nom').value,
        categorie: document.getElementById('sup-cat').value,
        telephone: document.getElementById('sup-tel').value,
        email: document.getElementById('sup-email').value
    };
    try {
        id ? await put(A + 'suppliers.php', { ...body, id: +id }) : await post(A + 'suppliers.php', body);
        UI.closeModal('supplier-modal');
        showToast('Fournisseur enregistré.');
        loadSuppliers();
    } catch (err) { fail(err); }
});

async function deleteSupplier(id) {
    const url = A + 'suppliers.php?id=' + id;
    Motion.remove('Fournisseur supprimé.', () => del(url), () => { loadSuppliers(); });
}

/* ---------- INSCRIPTIONS ---------- */
async function loadRegistrations() {
    const rows = await api(A + 'pre_registrations.php');
    document.getElementById('registrations-table').innerHTML = UI.table([
        { h: 'Enfant', r: r => `<strong>${esc(r.prenom + ' ' + r.nom)}</strong>` },
        { h: 'Niveau', r: r => esc(r.niveau_libelle || '—') },
        { h: 'Naissance', r: r => fmtDate(r.date_naissance) },
        { h: 'Parent', r: r => esc(r.parent_nom) + (r.parent_telephone ? `<br><small>${esc(r.parent_telephone)}</small>` : '') },
        { h: 'Déposée le', r: r => fmtDate(r.created_at) },
        { h: 'Statut', r: r => badge(r.statut) },
    ], rows, "Aucune demande d'inscription.");
}

/* ---------- INIT ---------- */
UI.setupNav(
    { dashboard: 'Bilan financier', payments: 'Paiements élèves', unpaid: 'Suivi des impayés', fees: 'Grille tarifaire', expenses: 'Gestion des charges', suppliers: 'Fournisseurs', registrations: 'Inscriptions' },
    { dashboard: loadBilan, payments: loadPayments, unpaid: loadUnpaid, fees: loadFees, expenses: loadExpenses, suppliers: loadSuppliers, registrations: loadRegistrations }
);
document.addEventListener('DOMContentLoaded', () => {
    UI.icons();
    loadBilan().catch(fail);
    loadPayments().catch(() => {});
});
</script>
<script src="../assets/js/motion.js"></script>
<script src="../assets/js/navpill.js"></script>
<script src="../assets/js/scolarite.js" data-role="comptable"></script>
<script src="../assets/js/outils.js"></script>
<script src="../assets/js/relief.js"></script>
<script src="../assets/js/acteurs.js" data-role="comptable"></script>
</body>
</html>
