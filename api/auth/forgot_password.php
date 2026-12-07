<?php
// api/auth/forgot_password.php — demande de réinitialisation (envoie un lien par e-mail)
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/mailer.php';

$in = jsonInput() ?: $_POST;
$email = strtolower(trim((string)($in['email'] ?? '')));
// Réponse identique que le compte existe ou non (pas d'énumération d'e-mails)
$generic = ['success' => true, 'message' => 'Si un compte correspond à cette adresse, un lien de réinitialisation vient d\'être envoyé.'];
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonOut(['success' => false, 'error' => 'Adresse e-mail invalide.'], 400);

try {
    $st = $pdo->prepare("SELECT id, prenom, nom, school_id FROM users WHERE LOWER(email) = ? AND statut = 'ACTIF' AND deleted_at IS NULL LIMIT 1");
    $st->execute([$email]);
    $u = $st->fetch();
    if ($u) {
        // 3 demandes max / heure / compte
        $c = $pdo->prepare("SELECT COUNT(*) FROM password_resets WHERE user_id = ? AND created_at >= (NOW() - INTERVAL 1 HOUR)");
        $c->execute([(int)$u['id']]);
        if ((int)$c->fetchColumn() < 3) {
            $token = bin2hex(random_bytes(32));
            $pdo->prepare("INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, (NOW() + INTERVAL 1 HOUR))")
                ->execute([(int)$u['id'], hash('sha256', $token)]);
            notifyUser($pdo, (int)$u['id'], 'Réinitialisation de votre mot de passe', 'Mot de passe oublié',
                '<p>Vous avez demandé à réinitialiser votre mot de passe. Ce lien est valable <strong>1 heure</strong>. Si vous n\'êtes pas à l\'origine de cette demande, ignorez ce message.</p>',
                [], 'Choisir un nouveau mot de passe', '/pages/reset.php?token=' . $token, 'password_reset');
        }
    }
} catch (Throwable $e) {
    error_log('[forgot_password] ' . $e->getMessage());
}
jsonOut($generic);
