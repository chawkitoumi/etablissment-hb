<?php
// pages/reset.php — choisir un nouveau mot de passe (lien reçu par e-mail)
$token = preg_match('/^[0-9a-f]{64}$/', $_GET['token'] ?? '') ? $_GET['token'] : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouveau mot de passe — Établissement Habib Bourguiba</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="../assets/css/themes.css">
    <link rel="stylesheet" href="../assets/css/components.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px;
               background: radial-gradient(circle at 15% 10%, #ede4ff 0, transparent 45%), radial-gradient(circle at 90% 90%, #f5d9ff 0, transparent 40%), #f7f4ff; }
        .reset-card { width: 100%; max-width: 440px; background: #fff; border-radius: 22px; padding: 34px; box-shadow: 0 24px 60px rgba(76,29,149,.18); }
        .reset-logo { width: 54px; height: 54px; border-radius: 16px; background: var(--primary-grad); color: #fff; display: flex; align-items: center; justify-content: center; margin-bottom: 16px; }
        .reset-card h1 { margin: 0 0 6px; font-size: 24px; } .reset-card p.sub { margin: 0 0 22px; color: var(--text-2); font-size: 14px; }
        .reset-card input { width: 100%; padding: 12px 14px; border: 1px solid var(--border-strong); border-radius: 12px; font-size: 15px; }
        .reset-card .form-group { margin-bottom: 14px; } .reset-card label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; }
        #msg { margin-top: 14px; padding: 10px 12px; border-radius: 10px; font-size: 13px; display: none; }
        #msg.ok { display: block; background: var(--success-soft); color: #0f7a5a; } #msg.err { display: block; background: var(--danger-soft); color: #c0424d; }
    </style>
</head>
<body>
    <div class="reset-card">
        <div class="reset-logo"><i data-lucide="key-round"></i></div>
        <h1>Nouveau mot de passe</h1>
        <?php if ($token === ''): ?>
            <p class="sub">Ce lien est invalide. Refaites une demande depuis la page de connexion.</p>
            <a class="btn btn-primary" href="welcome.php" style="display:inline-block">Retour à l'accueil</a>
        <?php else: ?>
            <p class="sub">Choisissez un mot de passe d'au moins 8 caractères.</p>
            <form id="f" novalidate>
                <div class="form-group"><label for="p1">Nouveau mot de passe</label><input type="password" id="p1" minlength="8" autocomplete="new-password" required></div>
                <div class="form-group"><label for="p2">Confirmer</label><input type="password" id="p2" minlength="8" autocomplete="new-password" required></div>
                <button class="btn btn-primary" type="submit" style="width:100%">Enregistrer</button>
                <div id="msg"></div>
            </form>
            <script>
                document.getElementById('f').addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const m = document.getElementById('msg'), p1 = document.getElementById('p1').value, p2 = document.getElementById('p2').value;
                    const show = (ok, t) => { m.className = ok ? 'ok' : 'err'; m.textContent = t; };
                    if (p1.length < 8) return show(false, 'Au moins 8 caractères.');
                    if (p1 !== p2) return show(false, 'Les deux mots de passe ne correspondent pas.');
                    try {
                        const r = await fetch('../api/auth/reset_password.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ token: <?= json_encode($token) ?>, password: p1 }) });
                        const d = await r.json();
                        show(!!d.success, d.success ? 'Mot de passe modifié. Redirection…' : (d.error || 'Erreur.'));
                        if (d.success) setTimeout(() => location.href = 'welcome.php', 1600);
                    } catch (err) { show(false, 'Connexion impossible.'); }
                });
            </script>
        <?php endif; ?>
    </div>
    <script>lucide.createIcons();</script>
</body>
</html>
