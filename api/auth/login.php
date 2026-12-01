<?php
// api/auth/login.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';

$input    = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$email    = trim(strtolower($input['email'] ?? ''));
$password = $input['password'] ?? '';

if ($email === '' || $password === '') {
    echo json_encode(['success' => false, 'error' => 'Email et mot de passe requis.']);
    exit;
}

// AJOUT : school_id est maintenant sélectionné
$stmt = $pdo->prepare("
    SELECT id, nom, prenom, email, password, role, statut, school_id
    FROM users
    WHERE LOWER(email) = ? AND deleted_at IS NULL
    LIMIT 1
");
$stmt->execute([$email]);
$user = $stmt->fetch();

$motDePasseValide = $user && (
    password_verify($password, $user['password']) ||
    hash_equals((string)$user['password'], (string)$password)
);

if (!$motDePasseValide) {
    echo json_encode(['success' => false, 'error' => 'Email ou mot de passe incorrect.']);
    exit;
}

if ($user['statut'] !== 'ACTIF') {
    echo json_encode(['success' => false, 'error' => 'Compte en attente de validation ou rejeté.']);
    exit;
}

// AJOUT : un ADMIN doit obligatoirement être rattaché à une école
// (sinon il ne verrait rien, autant bloquer tout de suite)
if ($user['role'] === 'ADMIN' && empty($user['school_id'])) {
    echo json_encode([
        'success' => false,
        'error'   => 'Ce compte administrateur n\'est rattaché à aucune école. Contactez le super-administrateur.'
    ]);
    exit;
}

session_regenerate_id(true);

$_SESSION['user_id']   = (int)$user['id'];
$_SESSION['role']      = $user['role'];
$_SESSION['nom']       = $user['nom'];
$_SESSION['prenom']    = $user['prenom'];
$_SESSION['email']     = $user['email'];
$_SESSION['school_id'] = $user['school_id'] !== null ? (int)$user['school_id'] : null;   // AJOUT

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