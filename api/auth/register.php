<?php
// api/auth/register.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/audit.php';
require_once __DIR__ . '/../../includes/mailer.php';

$input     = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$nom       = trim($input['nom'] ?? '');
$prenom    = trim($input['prenom'] ?? '');
$email     = trim(strtolower($input['email'] ?? ''));
$telephone = trim($input['telephone'] ?? '');
$password  = $input['password'] ?? '';
$role      = strtoupper(trim($input['role'] ?? 'ELEVE'));

if ($nom === '' || $prenom === '' || $email === '' || $password === '') {
    echo json_encode(['success' => false, 'error' => 'Veuillez remplir tous les champs obligatoires.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'error' => 'Adresse email invalide.']);
    exit;
}

// ADMIN / SUPER_ADMIN ne peuvent jamais être créés via l'inscription publique
$rolesAutorises = ['COMPTABLE', 'ENSEIGNANT', 'PARENT', 'ELEVE'];
if (!in_array($role, $rolesAutorises, true)) {
    echo json_encode(['success' => false, 'error' => 'Rôle invalide.']);
    exit;
}

// École cible (obligatoire en base pour tous les rôles sauf SUPER_ADMIN)
$schoolId = (int)($input['school_id'] ?? 1);
$stmtSchool = $pdo->prepare("SELECT id FROM schools WHERE id = ? LIMIT 1");
$stmtSchool->execute([$schoolId]);
if (!$stmtSchool->fetch()) {
    echo json_encode(['success' => false, 'error' => 'École invalide.']);
    exit;
}

// Vérifier si l'email existe déjà
$stmtCheck = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = ? AND deleted_at IS NULL LIMIT 1");
$stmtCheck->execute([$email]);
if ($stmtCheck->fetch()) {
    echo json_encode(['success' => false, 'error' => 'Cet email est déjà utilisé.']);
    exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        INSERT INTO users (nom, prenom, email, password, role, statut, telephone, school_id, created_at)
        VALUES (?, ?, ?, ?, ?, 'EN_ATTENTE', ?, ?, NOW())
    ");
    $stmt->execute([$nom, $prenom, $email, $hash, $role, $telephone !== '' ? $telephone : null, $schoolId]);
    $userId = (int)$pdo->lastInsertId();

    // Création automatique de la fiche liée selon le rôle
    if ($role === 'ENSEIGNANT') {
        $matricule = 'ENS-' . str_pad((string)$userId, 4, '0', STR_PAD_LEFT);
        $specialite = trim($input['specialty'] ?? $input['specialite'] ?? '');
        $pdo->prepare("INSERT INTO teachers (school_id, user_id, specialite, matricule) VALUES (?, ?, ?, ?)")
            ->execute([$schoolId, $userId, $specialite !== '' ? $specialite : null, $matricule]);
    } elseif ($role === 'PARENT') {
        $lien = strtoupper(trim($input['relationship'] ?? $input['lien_parente'] ?? 'TUTEUR'));
        if (!in_array($lien, ['PERE', 'MERE', 'TUTEUR'], true)) {
            $lien = 'TUTEUR';
        }
        $pdo->prepare("INSERT INTO parents (school_id, user_id, telephone, lien_parente) VALUES (?, ?, ?, ?)")
            ->execute([$schoolId, $userId, $telephone !== '' ? $telephone : null, $lien]);
        $parentId = (int)$pdo->lastInsertId();

        // Le parent inscrit également son enfant : création de la fiche élève
        $eleveNom    = trim($input['eleve_nom'] ?? '');
        $elevePrenom = trim($input['eleve_prenom'] ?? '');
        if ($eleveNom !== '' && $elevePrenom !== '') {
            $dateNaissance = !empty($input['date_naissance']) ? $input['date_naissance'] : null;
            $sexe = strtoupper(trim($input['sexe'] ?? ''));
            if (!in_array($sexe, ['M', 'F'], true)) {
                $sexe = null;
            }

            // Rattachement automatique à une classe existante selon le niveau demandé (si disponible)
            $classId = null;
            $niveauCode = strtoupper(trim($input['niveau'] ?? ''));
            $niveauCode = preg_replace('/^PRIMAIRE_/', '', $niveauCode); // PRIMAIRE_CP => CP
            if ($niveauCode !== '') {
                $stmtClass = $pdo->prepare("
                    SELECT c.id FROM school_classes c
                    JOIN niveaux n ON c.niveau_id = n.id
                    WHERE n.code = ? AND c.school_id = ? AND c.deleted_at IS NULL
                    ORDER BY c.id ASC LIMIT 1
                ");
                $stmtClass->execute([$niveauCode, $schoolId]);
                $foundClass = $stmtClass->fetchColumn();
                if ($foundClass) {
                    $classId = (int)$foundClass;
                }
            }

            $matricule = 'ELV-' . str_pad((string)$userId, 4, '0', STR_PAD_LEFT);
            $pdo->prepare("INSERT INTO students (school_id, user_id, matricule, nom, prenom, date_naissance, sexe, class_id, parent_id, statut) VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, 'ACTIF')")
                ->execute([$schoolId, $matricule, $eleveNom, $elevePrenom, $dateNaissance, $sexe, $classId, $parentId]);
        }
    } elseif ($role === 'COMPTABLE') {
        $matricule = 'COMP-' . str_pad((string)$userId, 4, '0', STR_PAD_LEFT);
        $pdo->prepare("INSERT INTO comptables (school_id, user_id, matricule) VALUES (?, ?, ?)")->execute([$schoolId, $userId, $matricule]);
    } elseif ($role === 'ELEVE') {
        $matricule = 'ELV-' . str_pad((string)$userId, 4, '0', STR_PAD_LEFT);
        $pdo->prepare("INSERT INTO students (school_id, user_id, matricule, nom, prenom, statut) VALUES (?, ?, ?, ?, ?, 'ACTIF')")
            ->execute([$schoolId, $userId, $matricule, $nom, $prenom]);
    }

    $pdo->commit();
    notifyUser($pdo, $userId, "Demande d'inscription reçue", 'Demande bien reçue',
        '<p>Nous avons bien reçu votre demande d\'inscription en tant que <strong>' . mh($role) . '</strong>.</p><p>Elle sera examinée par l\'administration ; vous recevrez un e-mail dès qu\'elle sera traitée.</p>',
        ['Statut' => 'En attente de validation'], null, null, 'register', true);
    notifyAdmins($pdo, $schoolId, "Nouvelle demande d'inscription", 'Une demande attend votre validation',
        '<p><strong>' . mh("$prenom $nom") . '</strong> (' . mh($role) . ') vient de demander la création d\'un compte.</p>',
        ['E-mail' => $email], 'Traiter la demande', '/pages/admin.php', 'register_admin');
    auditLog($pdo, 'REGISTER', 'users', $userId, "Demande d'inscription — $prenom $nom ($role) en attente de validation", ['email' => $email, 'role' => $role], $schoolId);

    echo json_encode([
        'success' => true,
        'message' => 'Inscription enregistrée. Votre compte est en attente de validation.'
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'error' => "Erreur lors de l'inscription."]);
}