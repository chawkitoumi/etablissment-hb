<?php
// includes/password_widget.php
// À inclure dans les pages acteur (enseignant, parent, eleve)
// Condition : $_SESSION['role'] doit être ENSEIGNANT, PARENT ou ELEVE.

$roleActuel = $_SESSION['role'] ?? '';
$peutChangerMdp = in_array($roleActuel, ['ENSEIGNANT', 'PARENT', 'ELEVE'], true);

if (!$peutChangerMdp) return; // sécurité : ne rien afficher si non autorisé
?>

<!-- Bouton flottant / topbar -->
<style>
    .pwd-fab {
        position: fixed;
        bottom: 24px;
        right: 24px;
        z-index: 9998;
        background: var(--primary, #6366f1);
        color: #fff;
        border: none;
        border-radius: 50%;
        width: 56px;
        height: 56px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        box-shadow: 0 6px 20px rgba(99, 102, 241, .4);
        transition: transform .15s ease, box-shadow .15s ease;
    }
    .pwd-fab:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px rgba(99, 102, 241, .5);
    }
    .pwd-modal-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,.55);
        z-index: 9999;
        align-items: center;
        justify-content: center;
    }
    .pwd-modal-overlay.active { display: flex; }
    .pwd-modal {
        background: var(--card-bg, #1e1e2e);
        color: inherit;
        width: 100%;
        max-width: 420px;
        border-radius: 14px;
        padding: 1.75rem;
        box-shadow: 0 20px 60px rgba(0,0,0,.4);
        position: relative;
    }
    .pwd-modal h2 { margin: 0 0 1rem; font-size: 1.25rem; }
    .pwd-modal .form-group { margin-bottom: .9rem; }
    .pwd-modal label { display: block; margin-bottom: .35rem; font-size: .9rem; opacity: .8; }
    .pwd-modal input {
        width: 100%;
        padding: .65rem .8rem;
        border-radius: 8px;
        border: 1px solid rgba(255,255,255,.15);
        background: rgba(255,255,255,.04);
        color: inherit;
        font-family: inherit;
        font-size: .95rem;
    }
    .pwd-modal input:focus { outline: 2px solid var(--primary, #6366f1); }
    .pwd-modal .pwd-actions {
        display: flex; gap: .6rem; justify-content: flex-end; margin-top: 1rem;
    }
    .pwd-modal .pwd-msg {
        margin-top: .75rem; padding: .6rem .8rem; border-radius: 8px; font-size: .9rem;
        display: none;
    }
    .pwd-modal .pwd-msg.ok   { display: block; background: rgba(34,197,94,.15);  color: #4ade80; }
    .pwd-modal .pwd-msg.ko   { display: block; background: rgba(239,68,68,.15); color: #f87171; }
    .pwd-modal .pwd-close {
        position: absolute; top: 12px; right: 12px;
        background: transparent; border: none; cursor: pointer; opacity: .6;
        font-size: 1.2rem; color: inherit;
    }
    .pwd-modal .pwd-close:hover { opacity: 1; }
</style>

<!-- Bouton flottant -->
<button class="pwd-fab" type="button" title="Changer mon mot de passe" onclick="openPwdModal()">
    <i data-lucide="key-round" style="width:24px;height:24px;"></i>
</button>

<!-- Modale -->
<div class="pwd-modal-overlay" id="pwd-modal-overlay">
    <div class="pwd-modal">
        <button class="pwd-close" type="button" onclick="closePwdModal()" title="Fermer">✕</button>
        <h2>Changer mon mot de passe</h2>
        <form id="pwd-form" autocomplete="off">
            <div class="form-group">
                <label for="pwd-ancien">Mot de passe actuel *</label>
                <input type="password" id="pwd-ancien" required autocomplete="current-password">
            </div>
            <div class="form-group">
                <label for="pwd-nouveau">Nouveau mot de passe * (8 car. min)</label>
                <input type="password" id="pwd-nouveau" required minlength="8" autocomplete="new-password">
            </div>
            <div class="form-group">
                <label for="pwd-confirme">Confirmer le nouveau mot de passe *</label>
                <input type="password" id="pwd-confirme" required minlength="8" autocomplete="new-password">
            </div>
            <div class="pwd-msg" id="pwd-msg"></div>
            <div class="pwd-actions">
                <button type="button" class="btn btn-outline" onclick="closePwdModal()">Annuler</button>
                <button type="submit" class="btn btn-primary" id="pwd-submit">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
function openPwdModal() {
    document.getElementById('pwd-form').reset();
    const msg = document.getElementById('pwd-msg');
    msg.className = 'pwd-msg';
    msg.textContent = '';
    document.getElementById('pwd-modal-overlay').classList.add('active');
    setTimeout(() => document.getElementById('pwd-ancien').focus(), 50);
    if (window.lucide) lucide.createIcons();
}
function closePwdModal() {
    document.getElementById('pwd-modal-overlay').classList.remove('active');
}

document.getElementById('pwd-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const ancien   = document.getElementById('pwd-ancien').value;
    const nouveau  = document.getElementById('pwd-nouveau').value;
    const confirme = document.getElementById('pwd-confirme').value;
    const msg      = document.getElementById('pwd-msg');
    const btn      = document.getElementById('pwd-submit');

    msg.className = 'pwd-msg';
    msg.textContent = '';

    if (nouveau !== confirme) {
        msg.classList.add('ko');
        msg.textContent = 'Les deux nouveaux mots de passe ne correspondent pas.';
        return;
    }
    if (nouveau.length < 8) {
        msg.classList.add('ko');
        msg.textContent = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        return;
    }

    btn.disabled = true;
    btn.textContent = 'Enregistrement...';

    try {
        const res = await fetch('../api/auth/change_password.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                ancien_mdp:   ancien,
                nouveau_mdp:  nouveau,
                confirme_mdp: confirme
            })
        });
        const data = await res.json();

        if (!data.success) throw new Error(data.error || 'Erreur inconnue.');

        msg.classList.add('ok');
        msg.textContent = data.message || 'Mot de passe modifié avec succès.';
        document.getElementById('pwd-form').reset();
        setTimeout(closePwdModal, 1800);

    } catch (err) {
        msg.classList.add('ko');
        msg.textContent = err.message;
    } finally {
        btn.disabled = false;
        btn.textContent = 'Enregistrer';
    }
});
</script>