<?php
// api/auth/reset_password.php — définit un nouveau mot de passe à partir du jeton reçu par e-mail
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/mailer.php';

$in = jsonInput();
$token = (string)($in['token'] ?? '');
$pwd   = (string)($in['password'] ?? '');
if (!preg_match('/^[0-9a-f]{64}$/', $token)) jsonOut(['success' => false, 'error' => 'Lien invalide.'], 400);
if (strlen($pwd) < 8) jsonOut(['success' => false, 'error' => 'Le mot de passe doit contenir au moins 8 caractères.'], 400);

try {
    $st = $pdo->prepare("SELECT id, user_id FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1");
    $st->execute([hash('sha256', $token)]);
    $r = $st->fetch();
    if (!$r) jsonOut(['success' => false, 'error' => 'Lien expiré ou déjà utilisé. Refaites une demande.'], 400);

    $pdo->beginTransaction();
    $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($pwd, PASSWORD_DEFAULT), (int)$r['user_id']]);
    $pdo->prepare("UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL")->execute([(int)$r['user_id']]);
    $pdo->commit();
    $pdo->prepare("DELETE FROM login_attempts WHERE email = (SELECT email FROM users WHERE id = ?)")->execute([(int)$r['user_id']]);

    notifyUser($pdo, (int)$r['user_id'], 'Votre mot de passe a été modifié', 'Mot de passe modifié',
        '<p>Le mot de passe de votre compte vient d\'être modifié. Si ce n\'était pas vous, contactez immédiatement l\'établissement.</p>', [], null, null, 'password_changed');
    jsonOut(['success' => true, 'message' => 'Mot de passe modifié. Vous pouvez vous connecter.']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[reset_password] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur serveur.'], 500);
}
