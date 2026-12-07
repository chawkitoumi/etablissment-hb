<?php
// api/auth/login.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/audit.php';

$input    = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$email    = trim(strtolower($input['email'] ?? ''));
$password = $input['password'] ?? '';

if ($email === '' || $password === '') {
    echo json_encode(['success' => false, 'error' => 'Email et mot de passe requis.']);
    exit;
}

// Anti force brute : 6 échecs max par e-mail ou par IP sur 10 minutes
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
try {
    $thr = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE created_at >= (NOW() - INTERVAL 10 MINUTE) AND (email = ? OR ip_address = ?)");
    $thr->execute([$email, $ip]);
    if ((int)$thr->fetchColumn() >= 6) {
        http_response_code(429);
        echo json_encode(['success' => false, 'error' => 'Trop de tentatives. Réessayez dans 10 minutes.']);
        exit;
    }
} catch (Throwable $e) { /* table absente : on ne bloque pas */ }

$stmt = $pdo->prepare("
    SELECT id, nom, prenom, email, password, role, statut, school_id
    FROM users
    WHERE LOWER(email) = ? AND deleted_at IS NULL
    LIMIT 1
");
$stmt->execute([$email]);
$user = $stmt->fetch();

$hashOk   = $user && password_verify($password, $user['password']);
// Ancien mot de passe en clair (jeu de données initial) : accepté UNE fois puis converti en hash
$clairOk  = $user && !$hashOk && !preg_match('/^\$2[ayb]\$|^\$argon2/', (string)$user['password'])
            && hash_equals((string)$user['password'], (string)$password);
$motDePasseValide = $hashOk || $clairOk;

if (!$motDePasseValide) {
    try { $pdo->prepare("INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)")->execute([$email, $ip]); } catch (Throwable $e) {}
    echo json_encode(['success' => false, 'error' => 'Email ou mot de passe incorrect.']);
    exit;
}

if ($user['statut'] !== 'ACTIF') {
    echo json_encode(['success' => false, 'error' => 'Compte en attente de validation ou rejeté.']);
    exit;
}

// Une école suspendue ou supprimée bloque l'accès de ses utilisateurs
if ($user['role'] !== 'SUPER_ADMIN' && !empty($user['school_id'])) {
    $sc = $pdo->prepare("SELECT status, deleted_at FROM schools WHERE id = ?");
    $sc->execute([(int)$user['school_id']]);
    $s = $sc->fetch();
    if ($s && ($s['status'] !== 'ACTIVE' || $s['deleted_at'] !== null)) {
        echo json_encode(['success' => false, 'error' => "L'établissement est suspendu. Contactez le support."]);
        exit;
    }
}

// Un ADMIN doit obligatoirement être rattaché à une école
// (sinon il ne verrait rien, autant bloquer tout de suite)
if ($user['role'] === 'ADMIN' && empty($user['school_id'])) {
    echo json_encode([
        'success' => false,
        'error'   => 'Ce compte administrateur n\'est rattaché à aucune école. Contactez le super-administrateur.'
    ]);
    exit;
}

if ($clairOk || ($hashOk && password_needs_rehash($user['password'], PASSWORD_DEFAULT))) {
    $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($password, PASSWORD_DEFAULT), (int)$user['id']]);
}
$pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([(int)$user['id']]);

session_regenerate_id(true);

$_SESSION['user_id']   = (int)$user['id'];
$_SESSION['role']      = $user['role'];
$_SESSION['nom']       = $user['nom'];
$_SESSION['prenom']    = $user['prenom'];
$_SESSION['email']     = $user['email'];
$_SESSION['school_id'] = $user['school_id'] !== null ? (int)$user['school_id'] : null;
// Périmètre multi-écoles d'un ADMIN (table admin_schools)
$_SESSION['school_ids'] = [];
if ($user['role'] === 'ADMIN') {
    $as = $pdo->prepare("SELECT school_id FROM admin_schools WHERE admin_id = ? ORDER BY is_primary DESC");
    $as->execute([(int)$user['id']]);
    $_SESSION['school_ids'] = array_map('intval', $as->fetchAll(PDO::FETCH_COLUMN));
    if ($user['school_id'] !== null && !in_array((int)$user['school_id'], $_SESSION['school_ids'], true)) {
        $_SESSION['school_ids'][] = (int)$user['school_id'];
    }
}
try { $pdo->prepare("DELETE FROM login_attempts WHERE email = ?")->execute([$email]); } catch (Throwable $e) {}

auditLog($pdo, 'LOGIN', 'auth', (int)$user['id'], 'Connexion — ' . $user['prenom'] . ' ' . $user['nom'] . ' (' . $user['role'] . ')', null, $user['school_id'] !== null ? (int)$user['school_id'] : null);

$redirects = [
    'SUPER_ADMIN' => 'pages/super_admin.php',
    'ADMIN'       => 'pages/admin.php',
    'ENSEIGNANT'  => 'pages/enseignant.php',
    'PARENT'      => 'pages/parent.php',
    'COMPTABLE'   => 'pages/comptable.php',
    'ELEVE'       => 'pages/eleve.php',
];

echo json_encode([
    'success'  => true,
    'redirect' => $redirects[$user['role']] ?? 'pages/welcome.php',
    'user'     => [
        'id'        => (int)$user['id'],
        'role'      => $user['role'],
        'school_id' => $user['school_id'] !== null ? (int)$user['school_id'] : null,
        'nom'       => $user['nom'],
        'prenom'    => $user['prenom'],
    ]
]);