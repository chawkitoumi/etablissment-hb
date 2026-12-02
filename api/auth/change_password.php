<?php
// api/auth/change_password.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';

// Tout utilisateur connecté peut appeler cet endpoint
protegerApi();

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'POST') {
    jsonOut(['success' => false, 'error' => 'Méthode non autorisée.'], 405);
}

// Rôles autorisés à changer leur mot de passe
$rolesAutorises = ['ENSEIGNANT', 'PARENT', 'ELEVE'];
$role = $_SESSION['role'] ?? '';

if (!in_array($role, $rolesAutorises, true)) {
    jsonOut([
        'success' => false,
        'error'   => 'Le changement de mot de passe en libre-service n\'est pas autorisé pour votre rôle. Contactez votre administrateur.'
    ], 403);
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];

$ancien    = $input['ancien_mdp']     ?? '';
$nouveau   = $input['nouveau_mdp']    ?? '';
$confirme  = $input['confirme_mdp']   ?? '';

if ($ancien === '' || $nouveau === '' || $confirme === '') {
    jsonOut(['success' => false, 'error' => 'Tous les champs sont requis.'], 400);
}
if ($nouveau !== $confirme) {
    jsonOut(['success' => false, 'error' => 'Les deux nouveaux mots de passe ne correspondent pas.'], 400);
}
if (strlen($nouveau) < 8) {
    jsonOut(['success' => false, 'error' => 'Le nouveau mot de passe doit contenir au moins 8 caractères.'], 400);
}
if ($nouveau === $ancien) {
    jsonOut(['success' => false, 'error' => 'Le nouveau mot de passe doit être différent de l\'ancien.'], 400);
}

$userId = (int)($_SESSION['user_id'] ?? 0);
if (!$userId) {
    jsonOut(['success' => false, 'error' => 'Session invalide.'], 401);
}

try {
    $stmt = $pdo->prepare("SELECT id, password FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        jsonOut(['success' => false, 'error' => 'Utilisateur introuvable.'], 404);
    }

    // Vérification : supporte les mots de passe hashés ET en clair (base de test)
    $estHash = (bool)preg_match('/^\$2[ayb]\$|^\$argon2/', (string)$user['password']);
    $ok = password_verify($ancien, $user['password'])
       || (!$estHash && hash_equals((string)$user['password'], (string)$ancien));

    if (!$ok) {
        jsonOut(['success' => false, 'error' => 'Mot de passe actuel incorrect.'], 401);
    }

    // ⚠️ On hash le nouveau mot de passe (bonne pratique)
    $hash = password_hash($nouveau, PASSWORD_BCRYPT);

    $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
    $upd->execute([$hash, $userId]);

    jsonOut(['success' => true, 'message' => 'Mot de passe modifié avec succès.']);

} catch (PDOException $e) {
    error_log('[api/auth/change_password.php] ' . $e->getMessage());
    jsonOut(['success' => false, 'error' => 'Erreur base de données.'], 500);
}